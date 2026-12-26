<?php

namespace Tests\Feature;

use App\Facades\RapidApiTranslator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->app->bind('rapid-api-translator', fn () => new \App\Services\Translators\NlpTranslation\NlpTranslation('test-key'));
    }

    private function fakeEcho(): void
    {
        Http::fake(fn (Request $request) => Http::response([
            'status' => 200,
            'to' => $request['to'],
            'translated_text' => [$request['to'] => $request['to'].':'.$request['text']],
        ]));
    }

    public function test_text_is_translated_with_get_requests(): void
    {
        $this->fakeEcho();

        $this->assertSame(
            ['en' => 'en:Диван & стол', 'ru' => 'ru:Диван & стол', 'cs' => 'cs:Диван & стол'],
            RapidApiTranslator::translateToMultipleLanguages('Диван & стол')
        );

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' && $request->hasHeader('x-rapidapi-key', 'test-key'));
    }

    public function test_long_text_is_sent_in_parts_without_losing_anything(): void
    {
        $this->fakeEcho();
        $text = str_repeat("Продаю диван в хорошем состоянии.\n\n", 80).str_repeat('ы', 2500);

        $translated = RapidApiTranslator::translateToMultipleLanguages($text);

        $this->assertSame($text, str_replace('cs:', '', $translated['cs']));
        Http::assertSent(fn (Request $request) => mb_strlen($request['text']) <= 1000 && strlen($request->url()) < 7000);
        Http::assertNotSent(fn (Request $request) => mb_strlen($request['text']) > 1000);
    }

    public function test_long_text_is_divided_between_sentences_or_lines(): void
    {
        $this->fakeEcho();
        $sentences = str_repeat('Продаю диван за 1.500 крон, состояние хорошее! Самовывоз из Праги. ', 40);
        $lines = str_repeat("Диван синий, 140x90\n", 120);

        foreach ([$sentences => '/[.!]$/u', $lines => '/140x90$/u'] as $text => $ending) {
            $translated = RapidApiTranslator::translateToMultipleLanguages($text);

            $this->assertSame($text, str_replace('cs:', '', $translated['cs']));

            foreach (array_filter(preg_split('/cs:/', $translated['cs'])) as $part) {
                $this->assertMatchesRegularExpression($ending, trim($part));
                $this->assertLessThanOrEqual(1001, mb_strlen($part));
            }
        }
    }

    public function test_error_page_with_status_200_is_not_treated_as_a_translation(): void
    {
        Http::fake(fn () => Http::response('<html>Something went wrong here!</html>'));

        $this->expectException(\RuntimeException::class);

        RapidApiTranslator::translateToMultipleLanguages('Диван');
    }
}
