<?php

namespace Tests\Feature;

use App\Models\TelegramBot;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class TelegramWebhookTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_telegram_can_send_updates(): void
    {
        // Without a token the bot stops with a logged error before it asks Telegram for anything.
        TelegramBot::create(['id' => 551, 'first_name' => 'Bot', 'username' => 'test_bot', 'token' => 'none']);

        $send = fn (array $headers) => $this->postJson('/api/telegram/551', ['update_id' => 1], $headers);
        $header = 'X-Telegram-Bot-Api-Secret-Token';

        $send([])->assertForbidden();
        $send([$header => 'wrong'])->assertForbidden();
        $send([$header => TelegramBot::webhookSecret(552)])->assertForbidden();
        $this->assertDatabaseMissing('telegram_logs', ['telegram_bot_id' => 551]);

        $send([$header => TelegramBot::webhookSecret(551)])->assertOk();
        $this->assertDatabaseHas('telegram_logs', ['telegram_bot_id' => 551]);
    }

    public function test_schedule_starts_only_with_the_token(): void
    {
        config(['app.cron_token' => null]);
        $this->get('/run-schedule')->assertForbidden();
        $this->get('/run-schedule?token=')->assertForbidden();

        config(['app.cron_token' => 'secret']);
        $this->get('/run-schedule')->assertForbidden();
        $this->get('/run-schedule?token=wrong')->assertForbidden();
        $this->get('/run-schedule?token[]=secret')->assertForbidden();

        Artisan::shouldReceive('call')->once()->with('schedule:run');
        $this->get('/run-schedule?token=secret')->assertOk();
    }
}
