<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Transfer;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Writes the published events as an iCalendar file (RFC 5545) for calendar apps. Export only - the
 * file is not a backup (use the JSON/ZIP export for that), it carries what a calendar can show:
 * title, dates and times, place, description, the event page and its notice (cancelled etc.).
 *
 * DinkyCal events have no time zone on purpose (a 19:30 concert is at 19:30 wherever you look), which
 * is exactly what iCalendar calls "floating" time: DTSTART without a zone or a trailing Z.
 */
final class IcalExporter
{
    private const EOL = "\r\n";

    /**
     * @param \Closure(int, string): string $eventUrl builds the public (absolute) URL of an event page from its id and alias
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly string $calendarName,
        private readonly string $host,
        private readonly string $componentVersion,
        private readonly \Closure $eventUrl
    ) {
    }

    /**
     * @param bool $upcomingOnly only events that have not ended yet (as the frontend list does)
     * @param int  $categoryId   0 = all categories
     *
     * @return array{events: int}
     *
     * @throws \RuntimeException when the file cannot be written
     */
    public function export(string $targetPath, bool $upcomingOnly, int $categoryId): array
    {
        $handle = @fopen($targetPath, 'wb');

        if ($handle === false) {
            throw new \RuntimeException('The file ' . $targetPath . ' could not be written.');
        }

        $count = 0;

        try {
            $this->write($handle, [
                'BEGIN:VCALENDAR',
                'VERSION:2.0',
                'PRODID:-//DinkyCal//DinkyCal ' . $this->componentVersion . '//EN',
                'CALSCALE:GREGORIAN',
                'METHOD:PUBLISH',
                'X-WR-CALNAME:' . $this->text($this->calendarName),
            ]);

            foreach ($this->fetchEvents($upcomingOnly, $categoryId) as $row) {
                $this->write($handle, $this->event($row));
                ++$count;
            }

            $this->write($handle, ['END:VCALENDAR']);
        } finally {
            fclose($handle);
        }

        return ['events' => $count];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchEvents(bool $upcomingOnly, int $categoryId): array
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->select($db->quoteName([
                'a.id', 'a.alias', 'a.title', 'a.date_from', 'a.date_to', 'a.time_from', 'a.time_to', 'a.description', 'a.location',
                'a.address', 'a.link', 'a.notice', 'a.notice_text', 'a.created', 'a.modified',
            ]))
            ->select($db->quoteName('c.title', 'category_title'))
            ->select($db->quoteName('v.title', 'venue_title'))
            ->select($db->quoteName('v.address', 'venue_address'))
            ->from($db->quoteName('#__dinkycal_events', 'a'))
            ->join('LEFT', $db->quoteName('#__dinkycal_categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.category_id'))
            ->join('LEFT', $db->quoteName('#__dinkycal_venues', 'v'), $db->quoteName('v.id') . ' = ' . $db->quoteName('a.venue_id'))
            ->where($db->quoteName('a.published') . ' = 1')
            ->order($db->quoteName('a.date_from') . ' ASC, ' . $db->quoteName('a.time_from') . ' ASC, ' . $db->quoteName('a.id') . ' ASC');

        if ($upcomingOnly) {
            $query->where($db->quoteName('a.date_to') . ' >= CURRENT_DATE()');
        }

        if ($categoryId > 0) {
            $query->where($db->quoteName('a.category_id') . ' = :categoryId')
                ->bind(':categoryId', $categoryId, ParameterType::INTEGER);
        }

        $db->setQuery($query);

        return $db->loadAssocList() ?: [];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return list<string> unfolded content lines of one VEVENT
     */
    private function event(array $row): array
    {
        $id        = (int) $row['id'];
        $dateFrom  = new \DateTimeImmutable((string) $row['date_from']);
        $dateTo    = new \DateTimeImmutable((string) $row['date_to']);
        $timeFrom  = $this->time($row['time_from']);
        $timeTo    = $this->time($row['time_to']);
        $modified  = $this->utc($row['modified']) ?? $this->utc($row['created']) ?? gmdate('Ymd\THis\Z');
        $notice    = (string) $row['notice'];
        $noticeTxt = $notice === '' ? '' : (trim((string) $row['notice_text']) !== '' ? trim((string) $row['notice_text']) : Text::_('COM_DINKYCAL_NOTICE_' . strtoupper($notice)));

        $lines = [
            'BEGIN:VEVENT',
            'UID:dinkycal-' . $id . '@' . $this->host,
            'DTSTAMP:' . $modified,
            'LAST-MODIFIED:' . $modified,
        ];

        if ($this->utc($row['created']) !== null) {
            $lines[] = 'CREATED:' . $this->utc($row['created']);
        }

        if ($timeFrom === null) {
            // All day (or several days): DTEND is the day after the last one.
            $lines[] = 'DTSTART;VALUE=DATE:' . $dateFrom->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:' . $dateTo->modify('+1 day')->format('Ymd');
        } else {
            $lines[] = 'DTSTART:' . $dateFrom->format('Ymd') . 'T' . $timeFrom;

            if ($timeTo !== null) {
                // Same day with an end that is not after the start has no usable end.
                if ($row['date_from'] !== $row['date_to'] || $timeTo > $timeFrom) {
                    $lines[] = 'DTEND:' . $dateTo->format('Ymd') . 'T' . $timeTo;
                }
            } elseif ($row['date_from'] !== $row['date_to']) {
                // Several days, no end time given: it runs through the last day.
                $lines[] = 'DTEND:' . $dateTo->format('Ymd') . 'T235959';
            }
        }

        $lines[] = 'SUMMARY:' . $this->text((string) $row['title']);

        $place = $this->place($row);

        if ($place !== '') {
            $lines[] = 'LOCATION:' . $this->text($place);
        }

        $description = $this->description($row, $noticeTxt);

        if ($description !== '') {
            $lines[] = 'DESCRIPTION:' . $this->text($description);
        }

        $lines[] = 'URL:' . ($this->eventUrl)($id, (string) $row['alias']);

        if ((string) $row['category_title'] !== '') {
            $lines[] = 'CATEGORIES:' . $this->text((string) $row['category_title']);
        }

        // Only a cancellation has a counterpart in iCalendar; "sold out" etc. go into the description.
        $lines[] = 'STATUS:' . ($notice === 'cancelled' ? 'CANCELLED' : 'CONFIRMED');
        $lines[] = 'END:VEVENT';

        return $lines;
    }

    /** "Venue, address" - the venue (when the event has one) wins over the free-text place, as on the site. */
    private function place(array $row): string
    {
        $title   = trim((string) ($row['venue_title'] ?? '')) !== '' ? (string) $row['venue_title'] : (string) $row['location'];
        $address = trim((string) ($row['venue_address'] ?? '')) !== '' ? (string) $row['venue_address'] : (string) $row['address'];

        return implode(', ', array_filter([trim($title), trim($address)], static fn (string $part): bool => $part !== ''));
    }

    /** A plain-text description: the notice first, then the text of the HTML, then the event's own link. */
    private function description(array $row, string $notice): string
    {
        $parts = [];

        if ($notice !== '') {
            $parts[] = '[' . $notice . ']';
        }

        $text = $this->htmlToText((string) $row['description']);

        if ($text !== '') {
            $parts[] = $text;
        }

        $link = trim((string) $row['link']);

        if ($link !== '' && preg_match('#^https?://#i', $link)) {
            $parts[] = $link;
        }

        return implode("\n\n", $parts);
    }

    private function htmlToText(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $html = preg_replace('#<\s*br\s*/?\s*>#i', "\n", $html) ?? $html;
        $html = preg_replace('#</\s*(p|div|h[1-6]|li|tr)\s*>#i', "\n\n", $html) ?? $html;
        $html = preg_replace('#<\s*li[^>]*>#i', '- ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r", "\xC2\xA0"], ["\n", "\n", ' '], $text);
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n[ \t]+/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /** "HHMMSS" for a MySQL TIME value, or null when there is none. */
    private function time(mixed $value): ?string
    {
        if ($value === null || $value === '' || !preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', (string) $value, $m)) {
            return null;
        }

        return $m[1] . $m[2] . ($m[3] ?? '00');
    }

    /** A UTC DATETIME of the database as "YYYYMMDDTHHMMSSZ", or null for empty/placeholder values. */
    private function utc(mixed $value): ?string
    {
        if (!\is_string($value) || $value === '' || str_starts_with($value, '1000-01-01')) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, new \DateTimeZone('UTC'));

        return $date === false ? null : $date->format('Ymd\THis\Z');
    }

    /** Escapes a TEXT value: backslash, semicolon, comma and line breaks (RFC 5545, 3.3.11). */
    private function text(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", mb_scrub($value));

        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $value);
    }

    /**
     * @param resource     $handle
     * @param list<string> $lines
     */
    private function write($handle, array $lines): void
    {
        foreach ($lines as $line) {
            fwrite($handle, $this->fold($line) . self::EOL);
        }
    }

    /** Lines are limited to 75 octets; longer ones continue on the next line after a space - never inside a UTF-8 character. */
    private function fold(string $line): string
    {
        if (\strlen($line) <= 75) {
            return $line;
        }

        $out   = '';
        $chunk = '';
        $limit = 75;

        foreach (preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $char) {
            if (\strlen($chunk) + \strlen($char) > $limit) {
                $out  .= $chunk . self::EOL . ' ';
                $chunk = '';
                $limit = 74; // the leading space of a continuation line counts as well
            }

            $chunk .= $char;
        }

        return $out . $chunk;
    }
}
