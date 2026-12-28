<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use App\Services\MediaStorage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MediaSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private_media');
        Storage::fake('public');
    }

    private function png(string $name = 'document.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    private function media(User $owner, string $visibility = 'private'): Media
    {
        return app(MediaStorage::class)->store($this->png(), $owner, $visibility);
    }

    public function test_guests_cannot_list_or_upload_files(): void
    {
        $this->get('/media')->assertRedirect('/login');
        $this->post('/media')->assertRedirect('/login');
    }

    public function test_private_upload_uses_generated_name_and_ignores_metadata_input(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->post('/media', [
            'file' => $this->png('../../untrusted.png'), 'visibility' => 'private',
            'user_id' => $other->id, 'disk' => 'public', 'path' => '../../.env',
        ])->assertRedirect('/media');
        $media = Media::where('user_id', $user->id)->sole();
        $this->assertSame('private_media', $media->disk);
        $this->assertMatchesRegularExpression('/\A[0-9a-f-]{36}\.png\z/', $media->path);
        Storage::disk('private_media')->assertExists($media->path);
        Storage::disk('public')->assertMissing($media->path);
    }

    public function test_owner_can_stream_download_with_a_valid_signed_url(): void
    {
        $owner = User::factory()->create();
        $media = $this->media($owner);
        $response = $this->actingAs($owner)->get(URL::temporarySignedRoute('media.download', now()->addMinutes(5), $media));
        $response->assertOk()->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertDownload($media->path);
        $this->assertNotEmpty($response->streamedContent());
    }

    public function test_signed_url_does_not_bypass_authentication_or_ownership(): void
    {
        $owner = User::factory()->create();
        $media = $this->media($owner);
        $url = URL::temporarySignedRoute('media.download', now()->addMinutes(5), $media);
        $this->get($url)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    }

    public function test_unsigned_expired_and_tampered_links_are_rejected(): void
    {
        $owner = User::factory()->create();
        $media = $this->media($owner);
        $this->actingAs($owner)->get(route('media.download', $media))->assertForbidden();
        $this->get(URL::temporarySignedRoute('media.download', now()->subMinute(), $media))->assertForbidden();
        $this->get(URL::temporarySignedRoute('media.download', now()->addMinutes(5), $media).'&other=1')->assertForbidden();
    }

    public function test_private_file_has_no_public_download_or_direct_route(): void
    {
        $media = $this->media(User::factory()->create());
        $this->get(route('media.public', $media))->assertNotFound();
        $this->get('/storage/media/'.$media->path)->assertNotFound();
        $this->get('/storage/private/media/'.$media->path)->assertNotFound();
    }

    public function test_public_files_are_explicit_and_work_without_a_symlink(): void
    {
        $media = $this->media(User::factory()->create(), 'public');
        Storage::disk('public')->assertExists($media->path);
        $this->get(route('media.public', $media))->assertOk()->assertDownload(basename($media->path));
    }

    public function test_dangerous_extensions_and_forged_mime_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $path = tempnam(sys_get_temp_dir(), 'upload-test-');
        file_put_contents($path, '<?php echo "bad";');
        try {
            foreach (['payload.php', 'payload.phtml', 'payload.svg', 'payload.php.png', 'forged.png'] as $name) {
                // The client claims image/png, while server-side fileinfo sees PHP text.
                $file = new UploadedFile($path, $name, 'image/png', test: true);
                $this->post('/media', ['file' => $file, 'visibility' => 'private'])->assertSessionHasErrors('file');
            }
        } finally {
            unlink($path);
        }
        $this->post('/media', ['file' => $this->png('valid.php'), 'visibility' => 'private'])->assertSessionHasErrors('file');
        $this->assertSame(0, Media::count());
    }

    public function test_oversized_missing_file_and_invalid_visibility_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $file = $this->png();
        $file->size(config('media.max_kb') + 1);
        $this->post('/media', ['file' => $file, 'visibility' => 'private'])->assertSessionHasErrors('file');
        $this->post('/media', ['visibility' => 'private'])->assertSessionHasErrors('file');
        $this->post('/media', ['file' => $this->png(), 'visibility' => '../public'])->assertSessionHasErrors('visibility');
    }

    public function test_tampered_database_paths_cannot_traverse_or_select_another_disk(): void
    {
        $owner = User::factory()->create();
        $media = $this->media($owner);
        $media->path = '../../.env';
        $media->save();
        $this->actingAs($owner)->get(URL::temporarySignedRoute('media.download', now()->addMinutes(5), $media))->assertNotFound();
        $media->path = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.png';
        $media->disk = 'local';
        $media->save();
        $this->get(URL::temporarySignedRoute('media.download', now()->addMinutes(5), $media))->assertNotFound();
    }

    public function test_file_list_is_scoped_and_blade_escapes_displayed_values(): void
    {
        $owner = User::factory()->create();
        $mine = $this->media($owner);
        $other = $this->media(User::factory()->create());
        $this->actingAs($owner)->get('/media')->assertOk()->assertSee($mine->path)->assertDontSee($other->path);
        $mine->path = '<script>alert(1)</script>.png';
        $mine->save();
        $this->get('/media')->assertDontSee('<script>alert(1)</script>', false);
    }
}
