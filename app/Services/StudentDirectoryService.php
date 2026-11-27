<?php

namespace App\Services;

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
