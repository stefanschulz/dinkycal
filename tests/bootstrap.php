<?php

/**
 * The classes under test guard themselves with `defined('_JEXEC') or die`, like every file of a Joomla extension.
 * Unit tests cover what needs nothing else from the CMS - parsing, escaping, path rules, key building. The few
 * Joomla names those classes mention (Text, DatabaseInterface, ...) are stubbed in tests/Stubs. Anything that
 * needs the database, the forms or the router is checked against a real Joomla instance instead.
 */

\defined('_JEXEC') or \define('_JEXEC', 1);

require_once __DIR__ . '/../vendor/autoload.php';
