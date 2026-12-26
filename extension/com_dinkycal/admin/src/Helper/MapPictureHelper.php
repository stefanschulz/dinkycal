<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;

/** The map pictures of the venues: files under images/dinkycal/maps, the venue holds the path. */
final class MapPictureHelper
{
    public const FOLDER = 'images/dinkycal/maps';

    private const MAX_BYTES = 1048576;
    private const MAX_SIDE  = 1600;

    /** The JPEG inside a data URL as sent by the venue form, or null when it is not an acceptable picture. */
    public static function decode(string $dataUrl): ?string
    {
        $prefix = 'data:image/jpeg;base64,';

        if (!str_starts_with($dataUrl, $prefix) || \strlen($dataUrl) > self::MAX_BYTES * 2) {
            return null;
        }

        $bytes = base64_decode(substr($dataUrl, \strlen($prefix)), true);

        if ($bytes === false || \strlen($bytes) > self::MAX_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($bytes);

        if (!$info || $info[2] !== \IMAGETYPE_JPEG || max($info[0], $info[1]) > self::MAX_SIDE) {
            return null;
        }

        // Written anew from the pixels, so that nothing else travels along in the file.
        if (\function_exists('imagecreatefromstring')) {
            $image = @imagecreatefromstring($bytes);

            if ($image === false) {
                return null;
            }

            ob_start();
            imagejpeg($image, null, 85);
            $bytes = (string) ob_get_clean();
        }

        return $bytes;
    }

    /** @return string the path relative to the site root; the name changes with the content, so no cache shows the old one */
    public static function store(int $venueId, string $bytes): string
    {
        $path = self::FOLDER . '/venue-' . $venueId . '-' . substr(sha1($bytes), 0, 8) . '.jpg';

        Folder::create(JPATH_ROOT . '/' . self::FOLDER);

        if (file_put_contents(JPATH_ROOT . '/' . $path, $bytes) === false) {
            throw new \RuntimeException('The map picture could not be written to ' . self::FOLDER);
        }

        return $path;
    }

    /** Deletes a picture of ours that no venue uses any more. */
    public static function removeUnused(DatabaseInterface $db, string $path): void
    {
        if (preg_match('#^' . self::FOLDER . '/venue-\d+-[0-9a-f]{8}\.jpg$#D', $path) !== 1) {
            return;
        }

        $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName('#__dinkycal_venues'))
                ->where($db->quoteName('map_image') . ' = :path')
                ->bind(':path', $path)
        );

        if ((int) $db->loadResult() === 0 && is_file(JPATH_ROOT . '/' . $path)) {
            unlink(JPATH_ROOT . '/' . $path);
        }
    }
}
