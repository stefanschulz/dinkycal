<?php

namespace Dinkycal\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** The permissions screen offers only rights that have an effect. */
final class AccessRightsTest extends TestCase
{
    public function testEveryDeclaredRightIsEvaluated(): void
    {
        $access = simplexml_load_file(__DIR__ . '/../../extension/com_dinkycal/admin/access.xml');
        $declared = array_map(static fn (\SimpleXMLElement $action): string => (string) $action['name'], $access->xpath('//action'));

        // "Edit Own" is missing on purpose: nothing here tells own entries from others.
        $this->assertSame(
            ['core.admin', 'core.manage', 'core.create', 'core.delete', 'core.edit', 'core.edit.state'],
            $declared
        );
    }
}
