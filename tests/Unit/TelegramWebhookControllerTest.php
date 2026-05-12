<?php

namespace Tests\Unit;

use App\Http\Controllers\TelegramWebhookController;
use App\Services\TelegramService;
use PHPUnit\Framework\TestCase;

class TelegramWebhookControllerTest extends TestCase
{
    public function test_it_builds_formatted_html_from_telegram_bold_entities(): void
    {
        $controller = new TelegramWebhookController($this->createMock(TelegramService::class));

        $method = new \ReflectionMethod($controller, 'extractFormattedHtml');
        $method->setAccessible(true);

        $html = $method->invoke($controller, [
            'text' => 'hello world',
            'entities' => [
                ['type' => 'bold', 'offset' => 6, 'length' => 5],
            ],
        ]);

        $this->assertSame('hello <strong>world</strong>', $html);
    }

    public function test_it_uses_caption_entities_for_media_messages(): void
    {
        $controller = new TelegramWebhookController($this->createMock(TelegramService::class));

        $method = new \ReflectionMethod($controller, 'extractFormattedHtml');
        $method->setAccessible(true);

        $html = $method->invoke($controller, [
            'caption' => 'photo text',
            'caption_entities' => [
                ['type' => 'italic', 'offset' => 6, 'length' => 4],
            ],
        ]);

        $this->assertSame('photo <em>text</em>', $html);
    }
}
