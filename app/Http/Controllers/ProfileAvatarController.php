<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AvatarImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToReadFile;
use Throwable;

class ProfileAvatarController extends Controller
{
    public function show(Request $request): Response
    {
        $path = $request->user()->avatar_path;
        abort_if($path === null, 404);

        try {
            $jpeg = Storage::disk('avatars')->get($path);
        } catch (UnableToReadFile) {
            abort(404);
        }

        return response($jpeg, 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, AvatarImage $image): RedirectResponse
    {
        $request->validate([
            'avatar' => ['bail', 'required', 'file', 'max:4096', 'mimes:jpeg,png', 'dimensions:max_width=2048,max_height=2048'],
        ]);

        $jpeg = $image->encode($request->file('avatar'));
        $path = Str::uuid().'.jpg';
        $user = $request->user();

        try {
            Storage::disk('avatars')->put($path, $jpeg, 'private');
            $this->updatePath($user, $path);
        } catch (Throwable $exception) {
            $this->deleteImage($path);

            throw $exception;
        }

        $this->deleteImage($user->avatar_path);

        return to_route('account.profile')->with('status', 'Profile picture saved.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path !== null) {
            $this->updatePath($user, null);
            $this->deleteImage($user->avatar_path);
        }

        return to_route('account.profile')->with('status', 'Profile picture removed.');
    }

    private function updatePath(User $user, ?string $path): void
    {
        // Compare against the loaded path so overlapping requests never delete another request's new image.
        $updated = $user->newQuery()->whereKey($user->getKey())
            ->where('avatar_path', $user->avatar_path)
            ->update(['avatar_path' => $path]);

        if ($updated !== 1) {
            throw ValidationException::withMessages(['avatar' => 'Your profile picture changed in another request. Reload and try again.'])
                ->redirectTo(route('account.profile'));
        }
    }

    private function deleteImage(?string $path): void
    {
        if ($path === null) {
            return;
        }

        try {
            Storage::disk('avatars')->delete($path);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
