<?php

namespace Tests\Feature;

use App\Livewire\Actions\LikeDislike;
use App\Livewire\Actions\OpenChat;
use App\Livewire\Actions\SendMessage;
use App\Livewire\Components\Announcement\Create;
use App\Livewire\Components\Profile\UpdateProfileInformationForm;
use App\Models\Announcement;
use App\Models\Attribute\AttributeOption;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MainFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['media-library.disk_name' => 'public']);
        Storage::fake('public');
        Storage::fake('s3');
        Notification::fake();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin'), Role::findOrCreate('super-duper-admin'));

        return $user;
    }

    private function announcement(User $user): Announcement
    {
        return $user->announcements()->create([
            'geo_id' => DB::table('geo')->value('id'),
            'category_id' => Category::value('id'),
        ]);
    }

    public function test_avatar_can_be_uploaded(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(UpdateProfileInformationForm::class)
            ->callAction('editProfile', [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => UploadedFile::fake()->image('avatar.jpg'),
            ])
            ->assertHasNoActionErrors();

        $this->assertCount(1, $user->refresh()->getMedia('avatar'));
        $this->assertStringNotContainsString('avatar.jpg', $user->getFirstMedia('avatar')->file_name);
    }

    public function test_announcement_with_photo_can_be_created_liked_and_discussed(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        Category::query()->update(['is_active' => true]); // the city field comes from the parent category

        [$seller, $buyer] = User::factory()->count(2)->create();

        Livewire::actingAs($seller)->test(Create::class)
            ->set('data.category_id', Category::firstWhere('slug', 'phones')->id)
            ->set('data.geo_id', DB::table('geo')->value('id'))
            ->set('data.attributes.title', 'Test phone')
            ->set('data.attributes.description', 'Test phone description')
            ->set('data.attributes.current_price.amount', 100)
            ->set('data.attributes.current_price.currency', AttributeOption::whereRelation('attribute', 'name', 'current_price')->value('id'))
            ->set('data.attachments', [UploadedFile::fake()->image('photo.jpg')])
            ->call('store')
            ->assertHasNoErrors()
            ->assertRedirect(route('profile.announcement.index'));

        $announcement = $seller->announcements()->firstOrFail();
        $this->assertCount(1, $announcement->getMedia('announcements'));

        Livewire::actingAs($buyer)->test(LikeDislike::class, ['announcement_id' => $announcement->id])->call('like');
        $this->assertTrue($buyer->wishlist()->whereKey($announcement->id)->exists());

        Livewire::test(SendMessage::class, ['announcement_id' => $announcement->id, 'user_id' => $seller->id])
            ->callAction('sendMessage', ['message' => 'Hello'])
            ->assertHasNoActionErrors();

        $thread = $seller->threads()->firstOrFail();
        Livewire::actingAs($seller)->test(OpenChat::class)
            ->mountAction('openChat')
            ->assertSee('Hello');
        Livewire::actingAs($seller)->test(OpenChat::class)
            ->callTableAction('messages', $thread, ['message' => 'Hi']);
        $this->assertSame(['Hello', 'Hi'], $thread->messages()->orderBy('id')->pluck('message')->all());
    }

    public function test_search_link_made_with_another_key_opens_without_filters(): void
    {
        $this->seed(DatabaseSeeder::class);
        $other = new \Illuminate\Encryption\Encrypter(random_bytes(32), config('app.cipher'));
        $link = urlencode($other->encrypt(json_encode(['search' => 'phone']), false));

        $this->get(route('announcement.index', ['data' => $link]))->assertOk();
        $this->get(route('announcement.index', ['data' => 'broken']))->assertOk();
        $this->get(route('announcement.index', ['data' => urlencode(encrypt(json_encode(['search' => 'phone']), false))]))
            ->assertOk()->assertSee('phone');
    }

    public function test_admin_pages_open_and_updates_stop_after_the_role_is_revoked(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->admin();
        $this->announcement($admin);
        $this->actingAs($admin);

        foreach (['admin.dashboard', 'admin.announcement.announcements', 'admin.announcement.moderation', 'admin.announcement.archive', 'admin.announcement.reports', 'admin.setting.categories', 'admin.setting.attributes', 'admin.setting.sections', 'admin.setting.sortings', 'admin.setting.report_options', 'admin.setting.html_layouts', 'admin.users.users', 'admin.users.archive', 'admin.users.roles', 'admin.users.permissions', 'admin.telegram.bots', 'admin.pages'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.announcement.edit', Announcement::first()))->assertOk();
        $this->get(route('admin.setting.categories', ['category' => Category::value('id')]))->assertOk();

        preg_match_all('/wire:snapshot="([^"]+)"/', $this->get(route('admin.users.users'))->getContent(), $matches);
        $snapshot = collect($matches[1])->map(fn ($s) => html_entity_decode($s))->first(fn ($s) => str_contains($s, 'users"'));
        $payload = ['components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => []]]];

        $this->withHeader('X-Livewire', '1')->postJson('/livewire/update', $payload)->assertOk();

        $admin->syncRoles([]);

        $this->withHeader('X-Livewire', '1')->postJson('/livewire/update', $payload)->assertForbidden();
    }
}
