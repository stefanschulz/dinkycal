<?php

namespace Dinkycal\Tests;

use Dinkycal\Component\Dinkycal\Site\Helper\NoticeHelper;
use PHPUnit\Framework\TestCase;

final class NoticeHelperTest extends TestCase
{
    public function testAnEventWithoutNoticeHasNoBadge(): void
    {
        $this->assertNull(NoticeHelper::get((object) ['notice' => '']));
        $this->assertNull(NoticeHelper::get((object) []));
    }

    public function testAnUnknownNoticeTypeHasNoBadge(): void
    {
        $this->assertNull(NoticeHelper::get((object) ['notice' => 'postponed']));
        $this->assertNull(NoticeHelper::get((object) ['notice' => 'CANCELLED']));
    }

    public function testEachKnownTypeUsesItsLanguageKey(): void
    {
        foreach (NoticeHelper::TYPES as $type) {
            $badge = NoticeHelper::get((object) ['notice' => $type, 'notice_text' => '']);

            $this->assertSame($type, $badge['type']);
            $this->assertSame('COM_DINKYCAL_NOTICE_' . strtoupper($type), $badge['text']);
        }
    }

    public function testTheEventsOwnTextWins(): void
    {
        $badge = NoticeHelper::get((object) ['notice' => 'changed', 'notice_text' => '  Neue Startzeit 20 Uhr  ']);

        $this->assertSame(['type' => 'changed', 'text' => 'Neue Startzeit 20 Uhr'], $badge);
    }

    public function testTheTextIsNotEscapedHere(): void
    {
        $badge = NoticeHelper::get((object) ['notice' => 'cancelled', 'notice_text' => 'A & B <b>']);

        $this->assertSame('A & B <b>', $badge['text']);
    }

    public function testTheTypesAreTheOnesTheFormOffers(): void
    {
        $this->assertSame(['cancelled', 'soldout', 'changed'], NoticeHelper::TYPES);
    }
}
