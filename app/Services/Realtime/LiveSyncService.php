<?php

namespace App\Services\Realtime;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use App\Services\Users\StudentAvatarService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LiveSyncService
{
    public function __construct(
        private readonly StudentAvatarService $avatarService,
    ) {}

    /**
     * Compute a lightweight change signature for a student's home/skill-map dashboard.
     */
    public function forStudent(User $student): string
    {
        return $this->hashParts([
            'student' => $this->userAndAvatarStamp($student),
            'masteries' => $this->tableStamp('student_skill_masteries', 'student_id', [$student->id]),
            'sessions' => $this->tableStamp('practice_sessions', 'student_id', [$student->id]),
            'attempts' => $this->tableStamp('question_attempts', 'student_id', [$student->id], 'id'),
            'remedials' => $this->tableStamp('remedial_recommendations', 'student_id', [$student->id]),
            'questions' => $this->tableStamp('questions'),
            'settings' => $this->settingsStamp(),
        ]);
    }

    /**
     * Compute a lightweight change signature for a parent's child-progress dashboard.
     */
    public function forParent(User $parent, ?int $activeChildId = null): string
    {
        $children = $parent->children()->orderBy('users.id')->get();
        $childIds = $children->pluck('id')->all();

        $avatarStamps = $children->mapWithKeys(
            fn (User $child): array => [$child->id => $this->userAndAvatarStamp($child)]
        )->all();

        $targetIds = $activeChildId !== null && in_array($activeChildId, $childIds, true)
            ? [$activeChildId]
            : $childIds;

        return $this->hashParts([
            'children' => $childIds,
            'avatars' => $avatarStamps,
            'masteries' => $this->tableStamp('student_skill_masteries', 'student_id', $targetIds),
            'sessions' => $this->tableStamp('practice_sessions', 'student_id', $targetIds),
            'attempts' => $this->tableStamp('question_attempts', 'student_id', $targetIds, 'id'),
            'remedials' => $this->tableStamp('remedial_recommendations', 'student_id', $targetIds),
            'submissions' => $this->tableStamp('assignment_submissions', 'student_id', $targetIds),
            'settings' => $this->settingsStamp(),
        ]);
    }

    /**
     * Compute a lightweight change signature for tutor dashboards (remedial queue & class dashboard).
     */
    public function forTutor(User $tutor, ?int $inspectedStudentId = null): string
    {
        $isAdmin = $tutor->hasRole(UserRole::Admin->value);
        $classroomIds = $isAdmin
            ? Classroom::query()->pluck('id')->all()
            : $tutor->classrooms()->wherePivot('member_type', 'tutor')->pluck('classrooms.id')->all();

        $studentIds = $classroomIds !== []
            ? DB::table('classroom_user')
                ->whereIn('classroom_id', $classroomIds)
                ->where('member_type', 'student')
                ->pluck('user_id')
                ->unique()
                ->values()
                ->all()
            : [];

        $inspectedStamp = null;
        if ($inspectedStudentId !== null) {
            $inspected = User::query()->find($inspectedStudentId);
            if ($inspected !== null) {
                $inspectedStamp = $this->userAndAvatarStamp($inspected);
            }
        }

        return $this->hashParts([
            'classrooms' => $classroomIds,
            'students' => $studentIds,
            'inspected' => $inspectedStamp,
            'masteries' => $this->tableStamp('student_skill_masteries', 'student_id', $studentIds),
            'sessions' => $this->tableStamp('practice_sessions', 'student_id', $studentIds),
            'attempts' => $this->tableStamp('question_attempts', 'student_id', $studentIds, 'id'),
            'remedials' => $this->tableStamp('remedial_recommendations', 'student_id', $studentIds),
            'submissions' => $this->tableStamp('assignment_submissions', 'student_id', $studentIds),
            'settings' => $this->settingsStamp(),
        ]);
    }

    /**
     * Compute a lightweight change signature for admin operational & classroom directory views.
     */
    public function forAdmin(?int $inspectedStudentId = null): string
    {
        $inspectedStamp = null;
        $inspectedMastery = null;
        $inspectedSession = null;

        if ($inspectedStudentId !== null) {
            $inspected = User::query()->find($inspectedStudentId);
            if ($inspected !== null) {
                $inspectedStamp = $this->userAndAvatarStamp($inspected);
                $inspectedMastery = $this->tableStamp('student_skill_masteries', 'student_id', [$inspected->id]);
                $inspectedSession = $this->tableStamp('practice_sessions', 'student_id', [$inspected->id]);
            }
        }

        return $this->hashParts([
            'users' => $this->tableStamp('users'),
            'classrooms' => $this->tableStamp('classrooms'),
            'classroom_user' => $this->tableStamp('classroom_user'),
            'parent_student' => $this->tableStamp('parent_student'),
            'questions' => $this->tableStamp('questions'),
            'settings' => $this->settingsStamp(),
            'inspected' => $inspectedStamp,
            'inspected_mastery' => $inspectedMastery,
            'inspected_session' => $inspectedSession,
        ]);
    }

    /**
     * Compute a lightweight change signature for question catalog views.
     */
    public function forQuestions(): string
    {
        return $this->hashParts([
            'questions' => $this->tableStamp('questions'),
            'skills' => $this->tableStamp('skills'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function userAndAvatarStamp(User $user): array
    {
        $avatar = $this->avatarService->forUser($user);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'updated_at' => (string) ($user->updated_at?->getTimestamp() ?? 0),
            'avatar_url' => $avatar['url'],
            'avatar_frame' => $avatar['frame_style'],
            'avatar_zoom' => $avatar['zoom'],
            'avatar_pos_y' => $avatar['pos_y'],
        ];
    }

    /**
     * @param  list<int>|null  $filterIds
     */
    private function tableStamp(
        string $table,
        ?string $filterColumn = null,
        ?array $filterIds = null,
        string $versionColumn = 'updated_at'
    ): string {
        if ($filterColumn !== null && $filterIds === []) {
            return '0:0';
        }

        try {
            $query = DB::table($table);
            if ($filterColumn !== null && $filterIds !== null) {
                $query->whereIn($filterColumn, $filterIds);
            }

            $safeCol = in_array($versionColumn, ['updated_at', 'created_at', 'id'], true)
                ? $versionColumn
                : 'updated_at';

            $row = $query->selectRaw("COUNT(*) as c, MAX({$safeCol}) as m")->first();

            return ($row->c ?? 0).':'.($row->m ?? '0');
        } catch (\Throwable) {
            return 'err';
        }
    }

    private function settingsStamp(): string
    {
        try {
            if (! Schema::hasTable('lms_settings')) {
                return 'none';
            }

            $row = DB::table('lms_settings')->selectRaw('COUNT(*) as c, MAX(updated_at) as m')->first();

            return ($row->c ?? 0).':'.($row->m ?? '0');
        } catch (\Throwable) {
            return 'none';
        }
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private function hashParts(array $parts): string
    {
        return substr(md5((string) json_encode($parts)), 0, 16);
    }
}
