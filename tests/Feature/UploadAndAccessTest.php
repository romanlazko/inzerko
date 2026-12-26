<?php

namespace Tests\Feature;

use App\Livewire\Actions\SendMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class UploadAndAccessTest extends TestCase
{
    use RefreshDatabase;

    // UploadedFile::fake() reports the type by file name, a real file is needed to check the content
    private function file(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, test: true);
    }

    private function upload(UploadedFile $file)
    {
        FileUploadConfiguration::storage(); // fakes the temporary disk

        return $this->postJson((new GenerateSignedUploadUrl)->forLocal(), ['files' => [$file]]);
    }

    public function test_images_are_accepted(): void
    {
        foreach (['photo.jpg', 'photo.JPG', 'photo.png', 'photo.webp'] as $name) {
            $this->upload(UploadedFile::fake()->image($name))->assertOk();
        }
    }

    public function test_image_content_with_another_extension_is_rejected(): void
    {
        $content = UploadedFile::fake()->image('photo.jpg')->getContent();

        $this->upload($this->file('photo.jpg', $content))->assertOk();

        foreach (['photo.php', 'photo.phtml', 'photo.phar', 'photo.svg', 'photo.html', 'photo.jpg.php'] as $name) {
            $this->upload($this->file($name, $content))
                ->assertStatus(422);
        }
    }

    public function test_non_image_content_with_an_image_extension_is_rejected(): void
    {
        $this->upload($this->file('photo.jpg', '<svg xmlns="http://www.w3.org/2000/svg"/>'))
            ->assertStatus(422);
    }

    public function test_temporary_uploads_are_stored_outside_of_the_public_disk(): void
    {
        $root = config('filesystems.disks.'.config('livewire.temporary_file_upload.disk').'.root');

        $this->assertStringStartsNotWith(config('filesystems.disks.public.root'), $root);
        $this->assertStringStartsNotWith(public_path(), $root);
    }

    public function test_log_viewer_api_is_closed_for_guests_and_regular_users(): void
    {
        $this->getJson('/log-viewer/api/files')->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->getJson('/log-viewer/api/files')
            ->assertForbidden();
    }

    public function test_locked_properties_can_not_be_changed_by_the_client(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(SendMessage::class, ['user_id' => User::factory()->create()->id])->set('user_id', 1);
    }
}
