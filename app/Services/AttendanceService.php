<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function clockIn(User $user, ?Carbon $at = null): Attendance
    {
        $at ??= now();

        if (Attendance::query()->where('user_id', $user->id)->whereDate('date', $at->toDateString())->exists()) {
            throw ValidationException::withMessages(['attendance' => 'Kamu sudah absen masuk hari ini.']);
        }

        $shiftStart = Carbon::parse($at->toDateString().' '.($user->employee?->shift_start ?? '08:00'));
        $tolerance = (int) Setting::get('late_tolerance_minutes', 15);
        $status = $at->greaterThan($shiftStart->copy()->addMinutes($tolerance)) ? 'telat' : 'hadir';

        return Attendance::create([
            'user_id' => $user->id,
            'date' => $at->toDateString(),
            'clock_in' => $at->format('H:i:s'),
            'status' => $status,
        ]);
    }

    public function clockOut(User $user, ?Carbon $at = null): Attendance
    {
        $at ??= now();

        $attendance = Attendance::query()->where('user_id', $user->id)->whereDate('date', $at->toDateString())->first();

        if (! $attendance || ! $attendance->clock_in) {
            throw ValidationException::withMessages(['attendance' => 'Kamu belum absen masuk hari ini.']);
        }
        if ($attendance->clock_out) {
            throw ValidationException::withMessages(['attendance' => 'Kamu sudah absen pulang hari ini.']);
        }

        $attendance->update(['clock_out' => $at->format('H:i:s')]);

        return $attendance;
    }
}
