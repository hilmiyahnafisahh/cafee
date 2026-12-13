<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): User
    {
        $user = User::factory()->employee()->create();
        $user->employee()->create(['position' => 'Barista', 'shift_start' => '08:00', 'shift_end' => '16:00']);

        return $user;
    }

    public function test_on_time_and_late_status(): void
    {
        $service = app(AttendanceService::class);

        $this->assertSame('hadir', $service->clockIn($this->employee(), Carbon::parse('2026-12-14 08:10'))->status);
        $this->assertSame('telat', $service->clockIn($this->employee(), Carbon::parse('2026-12-14 08:20'))->status);
    }

    public function test_cannot_clock_in_twice_a_day(): void
    {
        $user = $this->employee();
        $service = app(AttendanceService::class);
        $service->clockIn($user, Carbon::parse('2026-12-14 08:00'));

        $this->expectException(ValidationException::class);
        $service->clockIn($user, Carbon::parse('2026-12-14 09:00'));
    }

    public function test_clock_out_requires_clock_in_and_only_once(): void
    {
        $user = $this->employee();
        $service = app(AttendanceService::class);

        try {
            $service->clockOut($user, Carbon::parse('2026-12-14 16:00'));
            $this->fail('Clock-out tanpa clock-in harus ditolak');
        } catch (ValidationException) {
        }

        $service->clockIn($user, Carbon::parse('2026-12-14 08:00'));
        $this->assertSame('16:00:00', $service->clockOut($user, Carbon::parse('2026-12-14 16:00'))->clock_out);

        $this->expectException(ValidationException::class);
        $service->clockOut($user, Carbon::parse('2026-12-14 17:00'));
    }
}
