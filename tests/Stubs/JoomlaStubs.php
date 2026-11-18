<?php

// Minimal stand-ins for the Joomla classes the tested code names. Test doubles only - not part of the package.

namespace Joomla\CMS\Language {
    final class Text
    {
        /** The key itself: enough to see that the code asked for the right language key. */
        public static function _(string $key): string
        {
            return $key;
        }

        public static function sprintf(string $key, mixed ...$args): string
        {
            return $key . ':' . implode(',', array_map('strval', $args));
        }
    }
}

namespace Joomla\Database {
    interface DatabaseInterface
    {
    }
}

namespace Joomla\CMS\MVC\Factory {
    interface MVCFactoryInterface
    {
    }
}
