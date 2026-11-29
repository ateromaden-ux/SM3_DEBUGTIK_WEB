<?php

namespace App\Services;

use App\Models\ApiToken;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;

class StudentDirectoryService
{
    /**
     * @return Collection<int, array{user_key: string, user_id: int, user_type: string, nama: string, kelas: ?string}>
     */
    public function activeAccounts(): Collection
    {
        $students = Student::query()
            ->where('active', true)
            ->get(['id', 'name', 'kelas'])
            ->map(fn ($student) => $this->formatAccount($student, Student::class));

        $users = User::query()
            ->where('active', true)
            ->whereIn('role', ['siswa', 'student'])
            ->get(['id', 'name', 'kelas'])
            ->map(fn ($user) => $this->formatAccount($user, User::class));

        return $students->concat($users)->values();
    }

    public function activeCount(): int
    {
        return Student::query()->where('active', true)->count()
            + User::query()
                ->where('active', true)
                ->whereIn('role', ['siswa', 'student'])
                ->count();
    }

    public function onlineCount(): int
    {
        $recentAccounts = ApiToken::query()
            ->whereIn('tokenable_type', [Student::class, User::class])
            ->where('last_used_at', '>=', now()->subMinutes(5))
            ->select(['tokenable_type', 'tokenable_id'])
            ->distinct()
            ->get();

        $studentIds = $recentAccounts
            ->where('tokenable_type', Student::class)
            ->pluck('tokenable_id');
        $userIds = $recentAccounts
            ->where('tokenable_type', User::class)
            ->pluck('tokenable_id');

        return Student::query()
            ->where('active', true)
            ->whereIn('id', $studentIds)
            ->count()
            + User::query()
                ->where('active', true)
                ->whereIn('role', ['siswa', 'student'])
                ->whereIn('id', $userIds)
                ->count();
    }

    private function formatAccount($account, string $userType): array
    {
        return [
            'user_key' => $userType.':'.$account->id,
            'user_id' => (int) $account->id,
            'user_type' => $userType,
            'nama' => $account->name,
            'kelas' => $account->kelas,
        ];
    }
}
