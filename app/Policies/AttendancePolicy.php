<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isEmployee();
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $attendance->user_id === $user->id;
    }

    /** Karyawan absen lewat tombol clock-in/out, bukan form; koreksi hanya oleh owner. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return false;
    }

    public function delete(User $user, Attendance $attendance): bool
    {
        return false;
    }
}
