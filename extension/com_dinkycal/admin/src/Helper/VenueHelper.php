<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

/**
 * What counts as "the same venue" - for the warning when one is saved that exists already and for
 * "Save as venue" (which reuses an identical one instead of making a second). The import stays stricter
 * on purpose (same name and same address), it runs without anybody looking.
 */
final class VenueHelper
{
    /** The part of a name that is compared: lower case, one space between words, no trailing country code "(NL)". */
    public static function normalizeTitle(string $title): string
    {
        $title = mb_strtolower(trim($title));
        $title = (string) preg_replace('/\s*\([a-z]{2}\)\s*$/u', '', $title);

        return trim((string) preg_replace('/\s+/u', ' ', $title));
    }

    public static function normalizeAddress(string $address): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', mb_strtolower(trim($address))));
    }

    /**
     * Existing venues (not in the trash) that look like the given one.
     *
     * @return array{exact: ?array{id: int, title: string, address: string}, similar: list<array{id: int, title: string, address: string}>}
     *         "exact": same name and same address; "similar": same name with another address, or the same address under another name
     */
    public static function findSimilar(DatabaseInterface $db, string $title, string $address, int $excludeId = 0): array
    {
        $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'title', 'address']))
                ->from($db->quoteName('#__dinkycal_venues'))
                ->where($db->quoteName('published') . ' <> -2')
                ->order($db->quoteName('id') . ' ASC')
        );

        $name = self::normalizeTitle($title);
        $addr = self::normalizeAddress($address);
        $result = ['exact' => null, 'similar' => []];

        if ($name === '') {
            return $result;
        }

        foreach ($db->loadAssocList() ?: [] as $row) {
            if ((int) $row['id'] === $excludeId) {
                continue;
            }

            $row = ['id' => (int) $row['id'], 'title' => (string) $row['title'], 'address' => (string) $row['address']];

            $sameName    = self::normalizeTitle($row['title']) === $name;
            $sameAddress = $addr !== '' && self::normalizeAddress($row['address']) === $addr;

            if ($sameName && self::normalizeAddress($row['address']) === $addr) {
                $result['exact'] ??= $row;
            } elseif ($sameName || $sameAddress) {
                $result['similar'][] = $row;
            }
        }

        return $result;
    }
}
