@props(['title', 'initialSeconds' => 585, 'currentStep' => 2])

@php
    $steps = [
        ['num' => 1, 'label' => 'Chọn suất chiếu'],
        ['num' => 2, 'label' => 'Ghế & combo'],
        ['num' => 3, 'label' => 'Thanh toán'],
        ['num' => 4, 'label' => 'Nhận vé'],
    ];
    $mins = str_pad((string) floor($initialSeconds / 60), 2, '0', STR_PAD_LEFT);
    $secs = str_pad((string) ($initialSeconds % 60), 2, '0', STR_PAD_LEFT);
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-white">{{ $title }}</h1>
        <div class="rounded-full bg-[#1B1D27] px-4 py-1.5 text-xs font-semibold text-slate-300 tabular-nums">
            Giữ ghế <span id="cgv-seat-countdown" data-seconds="{{ $initialSeconds }}">{{ $mins }}:{{ $secs }}</span>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach ($steps as $st)
            @php
                $done = $st['num'] < $currentStep;
                $active = $st['num'] === $currentStep;
            @endphp
            <div class="h-10 rounded-full px-4 flex items-center gap-2 text-xs font-semibold transition-colors {{ $active ? 'bg-[#D92D43] text-white shadow-sm' : ($done ? 'bg-[#1B1D27] text-emerald-400' : 'bg-[#141620] text-slate-400') }}">
                @if ($done)
                    <x-icon name="check" class="size-3.5 text-emerald-400 shrink-0" />
                @else
                    <span class="font-bold">{{ $st['num'] }}</span>
                @endif
                <span class="truncate">{{ $st['label'] }}</span>
            </div>
        @endforeach
    </div>
</div>

@once
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const el = document.getElementById('cgv-seat-countdown');
        if (!el) return;
        let left = Number(el.dataset.seconds || 585);
        setInterval(() => {
            if (left > 0) left--;
            const m = String(Math.floor(left / 60)).padStart(2, '0');
            const s = String(left % 60).padStart(2, '0');
            el.textContent = `${m}:${s}`;
        }, 1000);
    });
</script>
@endpush
@endonce
