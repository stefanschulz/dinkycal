<?php

namespace Dinkycal\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** A new installation and an update end up with the same columns for the map picture of a venue. */
final class VenueMapSchemaTest extends TestCase
{
    private const SQL = __DIR__ . '/../../extension/com_dinkycal/admin/sql/';

    private const COLUMNS = [
        '`map_image` VARCHAR(255) NOT NULL DEFAULT \'\'',
        '`lat` DECIMAL(9,6) NULL',
        '`lon` DECIMAL(9,6) NULL',
        '`map_zoom` TINYINT UNSIGNED NULL',
    ];

    public function testInstallAndUpdateDefineTheMapColumns(): void
    {
        preg_match('/CREATE TABLE IF NOT EXISTS `#__dinkycal_venues` \((.*?)\) ENGINE/s', (string) file_get_contents(self::SQL . 'install.mysql.sql'), $table);
        $update = (string) @file_get_contents(self::SQL . 'updates/mysql/1.8.0.sql');

        foreach (self::COLUMNS as $column) {
            $this->assertStringContainsString($column, $table[1] ?? '');
            $this->assertStringContainsString('ADD COLUMN ' . $column, $update);
        }
    }
}
