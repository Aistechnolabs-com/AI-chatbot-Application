<?php

namespace Tests\Unit;

use App\Helpers\SummaryFormatter;
use PHPUnit\Framework\TestCase;

class SummaryFormatterTest extends TestCase
{
    public function test_whatsapp_formatting_uses_single_asterisk_for_bold(): void
    {
        $formatted = SummaryFormatter::formatSummary('Hello *team* and **raw**', 'whatsapp');

        $this->assertStringContainsString('<strong>team</strong>', $formatted);
        $this->assertStringContainsString('**raw**', $formatted);
    }

    public function test_telegram_formatting_uses_double_asterisk_for_bold(): void
    {
        $formatted = SummaryFormatter::formatSummary('Hello **team** and *raw*', 'telegram');

        $this->assertStringContainsString('<strong>team</strong>', $formatted);
        $this->assertStringContainsString('*raw*', $formatted);
    }

    public function test_whatsapp_and_telegram_both_support_underscore_italic(): void
    {
        $whatsAppFormatted = SummaryFormatter::formatSummary('Hello _team_', 'whatsapp');
        $telegramFormatted = SummaryFormatter::formatSummary('Hello _team_', 'telegram');

        $this->assertStringContainsString('<em>team</em>', $whatsAppFormatted);
        $this->assertStringContainsString('<em>team</em>', $telegramFormatted);
    }

    public function test_telegram_editor_html_is_converted_to_bot_api_html(): void
    {
        $formatted = SummaryFormatter::formatEditorHtmlForTelegram('<p><strong>qwert</strong><br><em>test</em></p>');

        $this->assertSame('<b>qwert</b>' . "\n" . '<i>test</i>', $formatted);
    }
}
