<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_signed_in_user_can_upload_replace_and_remove_a_picture(): void
    {
        $disk = Storage::fake('avatars');
        $user = User::factory()->create(['name' => 'Mining Operator']);

        $this->actingAs($user)->get(route('account.profile'))->assertOk()
            ->assertSee('Profile picture')->assertSee('MO');

        $this->put(route('account.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('rig.png', 800, 400),
        ])->assertRedirect(route('account.profile'));

        $original = $user->refresh()->avatar_path;
        $this->assertMatchesRegularExpression('/\A[0-9a-f-]+\.jpg\z/', $original);
        $disk->assertExists($original);

        $jpeg = $disk->get($original);
        $decoded = imagecreatefromstring($jpeg);
        $this->assertSame(512, imagesx($decoded));
        $this->assertSame(256, imagesy($decoded));
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($jpeg)[2]);
        $this->assertArrayNotHasKey('avatar_path', $user->toArray());

        $response = $this->get(route('account.avatar.show'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame($jpeg, $response->getContent());
        $this->get(route('account.profile'))->assertSee(route('account.avatar.show'));

        $this->put(route('account.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('replacement.jpg', 80, 80),
        ])->assertRedirect(route('account.profile'));
        $replacement = $user->refresh()->avatar_path;
        $this->assertNotSame($original, $replacement);
        $disk->assertMissing($original)->assertExists($replacement);

        $this->delete(route('account.avatar.destroy'))->assertRedirect(route('account.profile'));
        $this->assertNull($user->refresh()->avatar_path);
        $disk->assertMissing($replacement);
        $this->get(route('account.avatar.show'))->assertNotFound();
    }

    public function test_a_fake_jpg_is_rejected_and_the_existing_picture_stays_in_place(): void
    {
        $disk = Storage::fake('avatars');
        $user = User::factory()->create();
        $this->actingAs($user)->put(route('account.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('current.jpg'),
        ])->assertRedirect(route('account.profile'));

        $original = $user->refresh()->avatar_path;
        $originalBytes = $disk->get($original);

        $this->from(route('account.profile'))->put(route('account.avatar.update'), [
            'avatar' => UploadedFile::fake()->createWithContent('pretend.jpg', 'Inert non-image upload fixture.')
                ->mimeType('image/jpeg'),
        ])->assertRedirect(route('account.profile'))->assertSessionHasErrors('avatar');

        $this->assertSame($original, $user->refresh()->avatar_path);
        $this->assertSame([$original], $disk->allFiles());
        $this->assertSame($originalBytes, $disk->get($original));
    }

    public function test_a_valid_jpeg_is_reencoded_without_appended_bytes(): void
    {
        $disk = Storage::fake('avatars');
        $user = User::factory()->create();
        $jpeg = UploadedFile::fake()->image('photo.jpg')->get();
        $marker = 'INERT_TRAILING_BYTES_FOR_AVATAR_TEST';

        $this->actingAs($user)->put(route('account.avatar.update'), [
            'avatar' => UploadedFile::fake()->createWithContent('photo.jpg', $jpeg.$marker),
        ])->assertRedirect(route('account.profile'));

        $result = $disk->get($user->refresh()->avatar_path);
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($result)[2]);
        $this->assertNotFalse(imagecreatefromstring($result));
        $this->assertStringNotContainsString($marker, $result);
    }

    public function test_avatar_size_and_dimension_limits_are_enforced(): void
    {
        $disk = Storage::fake('avatars');
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([
            UploadedFile::fake()->image('oversize.jpg')->size(4097),
            UploadedFile::fake()->image('too-wide.png', 2049, 32),
        ] as $upload) {
            $this->from(route('account.profile'))->put(route('account.avatar.update'), [
                'avatar' => $upload,
            ])->assertSessionHasErrors('avatar');
        }

        $this->assertNull($user->refresh()->avatar_path);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_avatar_access_uses_the_signed_in_account(): void
    {
        Storage::fake('avatars');
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->get(route('account.profile'))->assertRedirect(route('login'));
        $this->get(route('account.avatar.show'))->assertRedirect(route('login'));
        $this->put(route('account.avatar.update'))->assertRedirect(route('login'));

        $this->actingAs($owner)->put(route('account.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('owner.jpg'),
        ])->assertRedirect(route('account.profile'));

        $this->actingAs($other)->get(route('account.avatar.show', ['user_id' => $owner->id]))
            ->assertNotFound();
        $this->assertNotNull($owner->refresh()->avatar_path);
    }
}
