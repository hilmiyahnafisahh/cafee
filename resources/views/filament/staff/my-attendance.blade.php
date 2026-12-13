<x-filament-panels::page>
    @php($today = $this->getToday())
    <x-filament::section>
        <div class="text-sm text-gray-500">{{ now()->translatedFormat('l, d F Y') }}</div>
        @if (! $today)
            <p class="mt-1 text-lg font-semibold">Kamu belum absen hari ini.</p>
        @else
            <p class="mt-1 text-lg font-semibold">
                Masuk {{ substr($today->clock_in, 0, 5) }} ({{ \App\Models\Attendance::STATUSES[$today->status] }})
                @if ($today->clock_out) · Pulang {{ substr($today->clock_out, 0, 5) }} @endif
            </p>
        @endif
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>
