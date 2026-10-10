<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Transfer;

defined('_JEXEC') or die;

/**
 * Rules for the image paths that travel with an export/import archive. An event's `image` field
 * holds a Joomla media value such as "images/events/2023/a.jpg#joomlaImage://local-images/…";
 * only the part before "#" is a file path. Archives are untrusted input on import, so one shared
 * definition of "a path we are willing to read or write" keeps export and import consistent.
 */
final class MediaPath
{
    /** SVG is left out on purpose: it can carry script. */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

    /** The path of an event's image field, or null when it is empty or not a portable image path. */
    public static function fromImageField(string $value): ?string
    {
        $hash = strpos($value, '#');
        $path = trim($hash === false ? $value : substr($value, 0, $hash));

        return self::normalize($path);
    }

    /**
     * Returns the path unchanged when it is a plain relative path below "images/" with an allowed
     * file extension and tame file names, otherwise null (absolute paths, "..", backslashes,
     * NUL, other folders, special characters).
     */
    public static function normalize(string $path): ?string
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\') || $path[0] === '/') {
            return null;
        }

        $segments = explode('/', $path);

        if (\count($segments) < 2 || $segments[0] !== 'images') {
            return null;
        }

        // Letters, digits and a few harmless punctuation characters only: no quotes, angle
        // brackets, "#", "?", "%" or "&" (the value ends up in HTML attributes and URLs), no
        // leading dot (hidden files) and, as a side effect, no "." / ".." segments.
        foreach ($segments as $segment) {
            if (!preg_match('/^[\p{L}\p{N}_][\p{L}\p{N}_ .,()+@=-]*$/u', $segment)) {
                return null;
            }
        }

        if (!\in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::ALLOWED_EXTENSIONS, true)) {
            return null;
        }

        return $path;
    }
}
