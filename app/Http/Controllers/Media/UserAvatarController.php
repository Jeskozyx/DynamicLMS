<?php

namespace App\Http\Controllers\Media;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Users\StudentAvatarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserAvatarController extends Controller
{
    public function __invoke(Request $request, User $user, StudentAvatarService $avatarService): StreamedResponse
    {
        /** @var User|null $viewer */
        $viewer = $request->user();
        abort_if($viewer === null, 403);
        abort_unless($this->canViewAvatar($viewer, $user), 403);

        $path = $avatarService->resolveFilePath($user);
        abort_if($path === null, 404);

        $disk = Storage::disk('public');
        $mime = $disk->mimeType($path) ?: 'image/jpeg';

        return $disk->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function canViewAvatar(User $viewer, User $target): bool
    {
        if ($viewer->id === $target->id) {
            return true;
        }

        $role = $viewer->primaryRole();

        if ($role === UserRole::Admin) {
            return true;
        }

        if ($role === UserRole::Parent) {
            return $viewer->children()->where('users.id', $target->id)->exists();
        }

        if ($role === UserRole::Tutor) {
            $classroomIds = $viewer->classrooms()->pluck('classrooms.id');

            return $classroomIds->isNotEmpty()
                && $target->classrooms()->whereIn('classrooms.id', $classroomIds)->exists();
        }

        return false;
    }
}
