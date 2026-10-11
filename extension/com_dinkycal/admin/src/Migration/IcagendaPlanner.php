<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Migration;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

/**
 * Read-only first half of the iCagenda migration: reads iCagenda's own tables (#__icagenda_events,
 * #__icagenda_category) from the same database and works out, without writing anything, which
 * DinkyCal categories, venues and events they should become and what gets dropped or needs a
 * human look. IcagendaImporter applies the result.
 *
 * Interpretation rules (derived from real iCagenda 3.9/4.0 data, see .doc/entwicklungsplan.md):
 *
 * - iCagenda keeps dates three times over: startdate/enddate (display fields, whose time part is
 *   just the creation timestamp unless displaytime=1), `period` (one entry per day of a
 *   continuous range) and `dates` (additional single dates), the latter two PHP-serialized.
 *   `period` is authoritative and becomes ONE multi-day event per contiguous run of days;
 *   every `dates` entry not already covered by such a run becomes its own single-day event, like
 *   a tour made of "Save as Copy" events. startdate/enddate are only a fallback.
 * - Times are local times (not UTC) and only meaningful when displaytime=1.
 * - iCagenda has no venue entity, only free text (place + address). A venue is only created when
 *   there is both a real place name and an address; identical place+address pairs share one venue.
 */
final class IcagendaPlanner
{
    public const SOURCE = 'icagenda';

    /**
     * Place names that describe how to attend rather than where - kept as free text, and any
     * address iCagenda geocoded for them (e.g. "Youtube" -> a street in Norfolk) is dropped.
     */
    private const PLACEHOLDER_PLACES = [
        'online', 'diverse', 'youtube', 'twitch', 'stream', 'livestream', 'zoom', 'tba', 'tbd',
        'n/a', 'siehe beschreibung', '(siehe beschreibung)',
    ];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function isAvailable(): bool
    {
        $tables = $this->db->getTableList();

        return \in_array($this->db->replacePrefix('#__icagenda_events'), $tables, true)
            && \in_array($this->db->replacePrefix('#__icagenda_category'), $tables, true);
    }

    /**
     * @return array{
     *     categories: array<string, array<string, mixed>>,
     *     venues: array<string, array<string, mixed>>,
     *     events: list<array<string, mixed>>,
     *     warnings: list<array{source_id: int, title: string, code: string, detail: string}>,
     *     stats: array<string, int>
     * }
     */
    public function plan(): array
    {
        $plan = [
            'categories' => [],
            'venues'     => [],
            'events'     => [],
            'warnings'   => [],
            'stats'      => [
                'source_events'     => 0,
                'source_categories' => 0,
                'multi_day_events'  => 0,
                'extra_date_events' => 0,
                'free_text_places'  => 0,
                'with_link'         => 0,
                'notice_cancelled'  => 0,
                'notice_soldout'    => 0,
                'notice_changed'    => 0,
                'with_geo_dropped'  => 0,
                'skipped_events'    => 0,
            ],
        ];

        foreach ($this->fetchAll('#__icagenda_category') as $row) {
            $key = 'cat:' . (int) $row['id'];

            $plan['categories'][$key] = [
                'key'         => $key,
                'title'       => trim((string) $row['title']),
                'alias'       => trim((string) $row['alias']),
                'description' => (string) ($row['desc'] ?? ''),
                'published'   => (int) $row['state'] === 1 ? 1 : 0,
                'ordering'    => (int) $row['ordering'],
            ];
            ++$plan['stats']['source_categories'];
        }

        foreach ($this->fetchAll('#__icagenda_events') as $row) {
            ++$plan['stats']['source_events'];
            $this->planEvent($row, $plan);
        }

        return $plan;
    }

    /** @return list<array<string, mixed>> */
    private function fetchAll(string $table): array
    {
        $this->db->setQuery(
            $this->db->createQuery()
                ->select('*')
                ->from($this->db->quoteName($table))
                ->order($this->db->quoteName('id'))
        );

        return $this->db->loadAssocList() ?: [];
    }

    private function planEvent(array $row, array &$plan): void
    {
        $sourceId = (int) $row['id'];
        $title    = trim((string) $row['title']);

        $warn = static function (string $code, string $detail = '') use (&$plan, $sourceId, $title): void {
            $plan['warnings'][] = [
                'source_id' => $sourceId,
                'title'     => $title,
                'code'      => $code,
                'detail'    => $detail,
            ];
        };

        if ($title === '') {
            $title = '(untitled #' . $sourceId . ')';
            $warn('empty_title');
        }

        [$runs, $extraDates] = $this->resolveDates($row);

        if ($runs === [] && $extraDates === []) {
            ++$plan['stats']['skipped_events'];
            $warn('no_date');

            return;
        }

        $displayTime = (int) $row['displaytime'] === 1;
        $endTime     = $displayTime ? $this->timePart((string) $row['enddate']) : null;

        // --- category -----------------------------------------------------------------------
        $categoryKey = null;

        if ((int) $row['catid'] > 0) {
            $categoryKey = 'cat:' . (int) $row['catid'];

            if (!isset($plan['categories'][$categoryKey])) {
                $categoryKey = null;
                $warn('unknown_category', (string) $row['catid']);
            }
        }

        // --- location -----------------------------------------------------------------------
        $place   = trim((string) $row['place']);
        $address = trim((string) $row['address']);
        $isPlaceholder = $place === '' || \in_array(mb_strtolower($place), self::PLACEHOLDER_PLACES, true);

        $venueKey = null;
        $location = '';
        $eventAddress = '';

        if (!$isPlaceholder && $address !== '') {
            $venueKey = sha1(mb_strtolower($place) . "\n" . mb_strtolower($address));

            $plan['venues'][$venueKey] ??= [
                'key'     => $venueKey,
                'title'   => mb_substr($place, 0, 255),
                'address' => mb_substr($address, 0, 255),
            ];
        } else {
            ++$plan['stats']['free_text_places'];
            $location = mb_substr($place, 0, 255);

            if ($isPlaceholder && $place !== '' && $address !== '') {
                // The address iCagenda geocoded for a placeholder like "Youtube" is meaningless.
                $warn('placeholder_address_dropped', $place . ' / ' . $address);
            } elseif (!$isPlaceholder) {
                $eventAddress = mb_substr($address, 0, 255);
            } elseif ($place === '' && $address !== '') {
                $eventAddress = mb_substr($address, 0, 255);
            }
        }

        if ((float) $row['lat'] !== 0.0 || (float) $row['lng'] !== 0.0) {
            ++$plan['stats']['with_geo_dropped'];
        }

        // --- description, link, image, state -----------------------------------------------
        $description = $this->buildDescription((string) $row['shortdesc'], (string) $row['desc']);
        $link        = $this->normalizeLink((string) $row['website']);

        if (trim((string) $row['website']) !== '' && $link === '') {
            $warn('link_dropped', (string) $row['website']);
        } elseif ($link !== '') {
            ++$plan['stats']['with_link'];
        }

        $state = (int) $row['state'];

        if (!\in_array($state, [1, 0, -2], true)) {
            $warn('state_unpublished', (string) $state);
            $state = 0;
        }

        [$notice, $noticeText, $noticeKnown] = $this->resolveNotice((string) ($row['params'] ?? ''));

        if ($notice !== '') {
            ++$plan['stats']['notice_' . $notice];

            if (!$noticeKnown) {
                $warn('notice_unmapped', $noticeText);
            }
        }

        $common = [
            'title'           => mb_substr($title, 0, 255),
            'description'     => $description,
            'image'           => trim((string) ($row['image'] ?? '')),
            'location'        => $location,
            'address'         => $eventAddress,
            'link'            => $link,
            'notice'          => $notice,
            'notice_text'     => $noticeText,
            'published'       => $state,
            'created'         => $this->validDateTime((string) $row['created']),
            'created_by'      => (int) $row['created_by'],
            'modified'        => $this->validDateTime((string) $row['modified']),
            'modified_by'     => (int) $row['modified_by'],
        ];

        $occurrences = [];

        foreach ($runs as $run) {
            $occurrences[] = ['from' => $run['from'], 'to' => $run['to'], 'time' => $run['time']];

            if ($run['from'] !== $run['to']) {
                ++$plan['stats']['multi_day_events'];
            }
        }

        foreach ($extraDates as $extra) {
            $occurrences[] = ['from' => $extra['date'], 'to' => $extra['date'], 'time' => $extra['time']];
            ++$plan['stats']['extra_date_events'];
        }

        if (\count($occurrences) > 1 && $extraDates !== []) {
            $warn('multiple_dates', \count($occurrences) . ' events');
        }

        if (\count($runs) > 1) {
            $warn('period_gap', \count($runs) . ' separate date ranges');
        }

        // Several dates of one iCagenda event are a tour (same event, a date per copy). The key is
        // derived from the source id, so repeating the import keeps them together.
        $tour = \count($occurrences) > 1 ? substr(sha1('icagenda:' . $sourceId), 0, 16) : '';

        foreach ($occurrences as $occurrence) {
            $timeFrom = $displayTime ? $occurrence['time'] : null;
            $timeTo   = $endTime;

            if ($timeFrom === null) {
                $timeTo = null;
            }

            if ($timeFrom === '00:00' && ($timeTo === null || $timeTo === '00:00')) {
                $timeFrom = $timeTo = null;
            }

            if ($timeFrom !== null && $timeTo !== null && $occurrence['from'] === $occurrence['to'] && $timeTo <= $timeFrom) {
                // iCagenda stores "no end time" as end == start; only an end that is genuinely
                // earlier than the start (e.g. past midnight) is worth a human look.
                if ($timeTo < $timeFrom) {
                    $warn('time_to_dropped', $occurrence['from'] . ' ' . $timeFrom . '-' . $timeTo);
                }

                $timeTo = null;
            }

            $plan['events'][] = [
                'key'          => $sourceId . ':' . $occurrence['from'],
                'source_id'    => $sourceId,
                'category_key' => $categoryKey,
                'venue_key'    => $venueKey,
                'fields'       => $common + [
                    'tour'      => $tour,
                    'date_from' => $occurrence['from'],
                    'date_to'   => $occurrence['to'],
                    'time_from' => $timeFrom,
                    'time_to'   => $timeTo,
                ],
            ];
        }
    }

    /**
     * @return array{0: list<array{from: string, to: string, time: ?string}>, 1: list<array{date: string, time: ?string}>}
     *         Contiguous day runs from `period`, and `dates` entries not already inside one.
     */
    private function resolveDates(array $row): array
    {
        $periodDays = $this->parseDateList((string) $row['period']);
        $singleDays = $this->parseDateList((string) $row['dates']);

        $runs    = [];
        $covered = [];

        foreach ($periodDays as $day) {
            $last = $runs === [] ? null : $runs[\count($runs) - 1];

            if ($last !== null && (new \DateTimeImmutable($last['to']))->modify('+1 day')->format('Y-m-d') === $day['date']) {
                $runs[\count($runs) - 1]['to'] = $day['date'];
            } else {
                $runs[] = ['from' => $day['date'], 'to' => $day['date'], 'time' => $day['time']];
            }

            $covered[$day['date']] = true;
        }

        $extras = [];

        foreach ($singleDays as $day) {
            if (!isset($covered[$day['date']])) {
                $extras[] = $day;
            }
        }

        if ($runs === [] && $extras === []) {
            $from = $this->datePart((string) $row['startdate']);
            $to   = $this->datePart((string) $row['enddate']) ?? $from;

            if ($from !== null) {
                $runs[] = [
                    'from' => $from,
                    'to'   => $to < $from ? $from : $to,
                    'time' => $this->timePart((string) $row['startdate']),
                ];
            }
        }

        return [$runs, $extras];
    }

    /**
     * The occurrences iCagenda gives an own URL (`<id>-<alias>/<YYYY-MM-DD-HH-MM>`): every entry of `period`
     * and `dates`, stamped with the entry's own time. Used to forward the old URLs, see IcagendaRedirects.
     *
     * @return list<array{date: string, stamp: string}>
     */
    public function urlDates(array $row): array
    {
        $found = [];

        foreach ([(string) ($row['period'] ?? ''), (string) ($row['dates'] ?? '')] as $raw) {
            foreach ($this->parseDateList($raw) as $day) {
                $stamp = $day['date'] . '-' . str_replace(':', '-', $day['time'] ?? '00:00');

                $found[$stamp] = ['date' => $day['date'], 'stamp' => $stamp];
            }
        }

        ksort($found);

        return array_values($found);
    }

    /** @return list<array{date: string, time: ?string}> unique per date, ascending */
    private function parseDateList(string $raw): array
    {
        $raw = trim($raw);

        if ($raw === '') {
            return [];
        }

        // Never unserialize into objects: this is data from a table another extension owns.
        $data = str_starts_with($raw, 'a:') ? unserialize($raw, ['allowed_classes' => false]) : json_decode($raw, true);

        if (!\is_array($data)) {
            return [];
        }

        $days = [];

        foreach ($data as $entry) {
            if (\is_string($entry) && preg_match('/^(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}):(\d{2}))?/', $entry, $m)) {
                $days[$m[1]] ??= ['date' => $m[1], 'time' => isset($m[2]) ? $m[2] . ':' . $m[3] : null];
            }
        }

        ksort($days);

        return array_values($days);
    }

    private function datePart(string $dateTime): ?string
    {
        return preg_match('/^(\d{4}-\d{2}-\d{2})/', $dateTime, $m) && $m[1] !== '0000-00-00' ? $m[1] : null;
    }

    private function timePart(string $dateTime): ?string
    {
        if ($this->datePart($dateTime) === null || !preg_match('/\s(\d{2}):(\d{2})/', $dateTime, $m)) {
            return null;
        }

        return $m[1] . ':' . $m[2];
    }

    private function validDateTime(string $value): ?string
    {
        return $this->datePart($value) === null ? null : $value;
    }

    private function buildDescription(string $short, string $long): string
    {
        $short = trim($short);
        $long  = trim($long);

        $lead = $short === ''
            ? ''
            : (str_contains($short, '<') ? $short : '<p>' . htmlspecialchars($short, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>');

        return $lead === '' ? $long : ($long === '' ? $lead : $lead . "\n" . $long);
    }

    /**
     * iCagenda keeps the "event cancelled" switch in the event's params JSON, and its owners use
     * it as a general status badge: besides "Abgesagt" the real data has "Ausverkauft" and
     * "Programmänderung". The custom label text only takes effect while the event is flagged and
     * "custom label" is on, so a stale label on an unflagged event is ignored (as iCagenda does).
     *
     * The label decides the DinkyCal notice type; it is kept as custom badge text only when it
     * says more than the standard text of that type (e.g. "Abgesagt wg. Krankheit").
     *
     * @return array{0: string, 1: string, 2: bool} Notice type ('' = none), custom badge text ('' = standard)
     *         and whether the label could be recognised (an unknown label is imported as "cancelled").
     */
    private function resolveNotice(string $paramsJson): array
    {
        $params = json_decode($paramsJson, true);

        if (!\is_array($params) || empty($params['event_cancelled'])) {
            return ['', '', true];
        }

        $label = '';

        if (!empty($params['event_cancelled_customlabel'])) {
            $label = mb_substr(trim(strip_tags((string) ($params['event_cancelled_customlabel_text'] ?? ''))), 0, 100);
        }

        if ($label === '') {
            return ['cancelled', '', true];
        }

        $lower = mb_strtolower($label);
        $known = true;

        // Cancellation wins over the rest: "Leider abgesagt / Ersatzprogramm" is a cancellation.
        if (preg_match('/abgesagt|absage|cancel/u', $lower)) {
            $type = 'cancelled';
        } elseif (preg_match('/ausverkauft|sold\s*out/u', $lower)) {
            $type = 'soldout';
        } elseif (preg_match('/änderung|aenderung|ersatz|programm|change/u', $lower)) {
            $type = 'changed';
        } else {
            $type  = 'cancelled';
            $known = false;
        }

        $standard = [
            'cancelled' => ['abgesagt', 'cancelled', 'canceled'],
            'soldout'   => ['ausverkauft', 'sold out'],
            'changed'   => ['programmänderung', 'programme changed', 'program change'],
        ];

        return [$type, \in_array($lower, $standard[$type], true) ? '' : $label, $known];
    }

    /** Only plain http(s) URLs survive; a bare "www.example.org" gets https:// prepended. */
    private function normalizeLink(string $website): string
    {
        $website = trim($website);

        if ($website === '') {
            return '';
        }

        if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $website)) {
            if (!preg_match('#^[\w.-]+\.[a-z]{2,}(/.*)?$#i', $website)) {
                return '';
            }

            $website = 'https://' . $website;
        }

        if (!preg_match('#^https?://#i', $website) || filter_var($website, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        return mb_substr($website, 0, 500);
    }
}
