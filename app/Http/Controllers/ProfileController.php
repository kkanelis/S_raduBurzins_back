<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }

    public function showUserAvatar(Request $request, User $user)
    {
        if (! $user->is_approved) {
            abort(404);
        }

        return $this->serveProfileMedia($user->avatar_path);
    }

    public function showUserCover(Request $request, User $user)
    {
        if (! $user->is_approved) {
            abort(404);
        }

        return $this->serveProfileMedia($user->cover_path);
    }

    private function serveProfileMedia(?string $path)
    {
        foreach (['private', 'public'] as $disk) {
            if ($path && Storage::disk($disk)->exists($path)) {
                $mimeType = Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream';
                $response = response()->file(Storage::disk($disk)->path($path), [
                    'Content-Type' => $mimeType,
                ]);
                $response->setPrivate();
                $response->setMaxAge(86400);

                return $response;
            }
        }
        abort(404);
    }

    public function showAvatar(Request $request)
    {
        $avatarPath = $request->user()->avatar_path;

        return $this->serveProfileMedia($avatarPath);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $previousAvatarPath = $user->avatar_path;
        $previousCoverPath = $user->cover_path;

        $user->fill($validated);
        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if ($request->hasFile('avatar')) {
            $newPath = $this->replaceAvatar($user, $request);
        }

        if ($request->hasFile('cover')) {
            $newCoverPath = $request->file('cover')->store('covers', 'private');
            if (! $newCoverPath) {
                throw new \RuntimeException('Vāka attēlu nevarēja saglabāt.');
            }
            $user->cover_path = $newCoverPath;
        }

        if ($request->boolean('remove_avatar')) {
            $user->avatar_path = null;
        }

        if ($request->boolean('remove_cover')) {
            $user->cover_path = null;
        }

        try {
            $user->save();
        } catch (\Throwable $e) {
            if (isset($newPath) && Storage::disk('private')->exists($newPath)) {
                Storage::disk('private')->delete($newPath);
            }
            if (isset($newCoverPath) && Storage::disk('private')->exists($newCoverPath)) {
                Storage::disk('private')->delete($newCoverPath);
            }
            throw $e;
        }

        if ($previousAvatarPath && $previousAvatarPath !== $user->avatar_path) {
            $this->deleteProfileMediaFallback($previousAvatarPath);
        }
        if ($previousCoverPath && $previousCoverPath !== $user->cover_path) {
            $this->deleteProfileMediaFallback($previousCoverPath);
        }

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json([
            'message' => 'Profils saglabāts.',
            'user' => $user->fresh(),
        ]);
    }

    // Avatar funkcijas

    public function avatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $user = $request->user();
        $previousAvatarPath = $user->avatar_path;

        if ($request->hasFile('avatar')) {
            $newPath = $this->replaceAvatar($user, $request);

            try {
                $user->save();
            } catch (\Throwable $e) {
                if ($newPath && Storage::disk('private')->exists($newPath)) {
                    Storage::disk('private')->delete($newPath);
                }

                throw $e;
            }

            if ($previousAvatarPath && $previousAvatarPath !== $newPath) {
                $this->deleteProfileMediaFallback($previousAvatarPath);
            }

            return response()->json([
                'message' => 'Avatar updated successfully.',
                'user' => $user->fresh(),
            ]);
        }
        $user->save();

        return response()->json([
            'message' => 'Avatar updated successfully.',
            'user' => $user->fresh(),
        ]);
    }

    private function replaceAvatar(User $user, Request $request): string
    {
        $newPath = $request->file('avatar')->store('avatars', 'private');

        if (! $newPath) {
            throw new \RuntimeException('Avatar file could not be stored.');
        }

        $user->avatar_path = $newPath;

        return $newPath;
    }

    private function deleteProfileMediaFallback(string $path): void
    {
        foreach (['private', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }
    }
}
