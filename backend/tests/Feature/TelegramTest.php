<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Setting;
use App\Support\Telegram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class TelegramTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('telegram_enabled', '1');
        Setting::set('telegram_bot_token', '123:ABC');
        Setting::set('telegram_bot_username', 'websams_bot');
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
    }

    public function test_connect_link_and_start_command_link_the_chat(): void
    {
        $student = $this->makeUser('student');
        Sanctum::actingAs($student);

        $link = $this->getJson('/api/telegram')->assertOk()->assertJsonPath('connected', false)->json('link_url');
        $this->assertStringStartsWith('https://t.me/websams_bot?start=', $link);

        $code = substr($link, strpos($link, 'start=') + 6);
        Telegram::handleUpdate(['update_id' => 1, 'message' => ['chat' => ['id' => 555], 'text' => "/start {$code}"]]);

        $this->assertSame('555', $student->fresh()->telegram_chat_id);
        // The code works once
        Telegram::handleUpdate(['update_id' => 2, 'message' => ['chat' => ['id' => 777], 'text' => "/start {$code}"]]);
        $this->assertSame('555', $student->fresh()->telegram_chat_id);
    }

    public function test_notifications_are_sent_to_connected_users(): void
    {
        $student = $this->makeUser('student', ['telegram_chat_id' => '555']);

        Notification::create(['user_id' => $student->id, 'title' => 'Absence Notice', 'message' => 'You were absent.', 'type' => 'absence']);
        Http::assertNothingSent(); // waits until the response has been sent
        app()->terminate();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/sendMessage') && $request['chat_id'] === '555'
            && str_contains($request['text'], 'Absence Notice'));
    }

    public function test_webhook_requires_secret(): void
    {
        Setting::set('telegram_webhook_secret', 'shh');

        $this->postJson('/api/telegram/webhook', ['update_id' => 1])->assertForbidden();
        $this->postJson('/api/telegram/webhook', ['update_id' => 1], ['X-Telegram-Bot-Api-Secret-Token' => 'shh'])->assertOk();
    }

    public function test_stop_disconnects_and_token_is_never_logged(): void
    {
        $student = $this->makeUser('student', ['telegram_chat_id' => '555']);
        Telegram::handleUpdate(['update_id' => 3, 'message' => ['chat' => ['id' => 555], 'text' => '/stop']]);
        $this->assertNull($student->fresh()->telegram_chat_id);

        $this->assertStringNotContainsString('123:ABC', json_encode(AuditLog::pluck('new_values')));
    }

    public function test_bot_username_is_normalized(): void
    {
        Setting::set('telegram_bot_username', ' @websams_bot ');
        $this->assertSame('websams_bot', Telegram::botUsername());

        Setting::set('telegram_bot_username', 'https://t.me/websams_bot?start=old');
        $this->assertSame('websams_bot', Telegram::botUsername());
    }

    public function test_check_polls_telegram_and_connects_user(): void
    {
        $student = $this->makeUser('student');
        Sanctum::actingAs($student);

        $link = $this->getJson('/api/telegram')->assertOk()->json('link_url');
        $code = substr($link, strpos($link, 'start=') + 6);

        Http::fake([
            'api.telegram.org/*/getUpdates*' => Http::response([
                'ok'     => true,
                'result' => [
                    ['update_id' => 10, 'message' => ['chat' => ['id' => 888], 'text' => "/start {$code}"]],
                ],
            ]),
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
        ]);

        $this->getJson('/api/telegram?check=1')
            ->assertOk()
            ->assertJsonPath('connected', true)
            ->assertJsonPath('link_url', null);

        $this->assertSame('888', $student->fresh()->telegram_chat_id);
    }

    public function test_admin_telegram_test_check_and_disconnect(): void
    {
        Setting::set('telegram_bot_username', '');
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);

        Http::fake([
            'api.telegram.org/*/getMe*' => Http::response([
                'ok'     => true,
                'result' => ['id' => 1, 'is_bot' => true, 'username' => 'fresh_websams_bot'],
            ]),
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
        ]);

        $this->post(route('admin.settings.telegram.test'))->assertRedirect()->assertSessionHas('success');
        $this->assertSame('fresh_websams_bot', Setting::get('telegram_bot_username'));

        $link = Telegram::linkUrl($admin);
        $code = substr($link, strpos($link, 'start=') + 6);

        Http::fake([
            'api.telegram.org/*/getUpdates*' => Http::response([
                'ok'     => true,
                'result' => [
                    ['update_id' => 11, 'message' => ['chat' => ['id' => 999], 'text' => "/start {$code}"]],
                ],
            ]),
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
        ]);

        $this->post(route('admin.settings.telegram.check'))->assertRedirect()->assertSessionHas('success');
        $this->assertSame('999', $admin->fresh()->telegram_chat_id);

        $this->delete(route('admin.settings.telegram.disconnect'))->assertRedirect()->assertSessionHas('success');
        $this->assertNull($admin->fresh()->telegram_chat_id);
    }
}
