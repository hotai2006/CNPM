@php
    $isPast = $st->isPast();
    $isClosed = $st->isClosed();
    $isSoldOut = $st->isSoldOut();
    $isBookable = $st->isBookable();
    $isFeatured = $isBookable && (($featured ?? false) || $st->baseFormatLabel() === 'IMAX');
    $audioLabel = $st->audioLabel();
    $minPrice = (int) ($st->getAttribute('min_price') ?? $st->gia_co_ban);
@endphp

<div class="rounded-2xl bg-[#141620] p-4 sm:p-5 flex flex-col justify-between gap-3.5 border {{ $isBookable ? 'border-white/[0.06] hover:border-white/[0.14]' : 'border-white/[0.04] opacity-75' }} transition-colors">
    <div class="flex items-start justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
            <span class="inline-flex rounded-md bg-[#1B1D27] px-2 py-0.5 text-[11px] font-bold text-white">
                {{ $st->baseFormatLabel() }}
            </span>
            @if ($audioLabel)
                <span class="inline-flex rounded-md bg-[#E6B85C]/12 border border-[#E6B85C]/25 px-2 py-0.5 text-[10px] font-semibold text-[#E6B85C]">
                    {{ $audioLabel }}
                </span>
            @endif
        </div>

        @if ($isPast || $isClosed)
            <span class="inline-flex rounded-full bg-slate-500/15 px-2.5 py-0.5 text-[10px] font-bold text-slate-300 shrink-0">Ngừng nhận đặt</span>
        @elseif ($isSoldOut)
            <span class="inline-flex rounded-full bg-rose-500/15 px-2.5 py-0.5 text-[10px] font-bold text-rose-300 shrink-0">Hết ghế</span>
        @else
            <span class="text-[11px] text-slate-400 text-right">Còn {{ $st->available_seats }}/{{ $st->total_seats }} ghế</span>
        @endif
    </div>

    <div class="space-y-1">
        <div class="flex items-baseline justify-between gap-2">
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-extrabold tracking-tight text-white tabular-nums">{{ $st->bat_dau->format('H:i') }}</span>
                <span class="text-xs font-medium text-slate-400 tabular-nums">~ {{ $st->ket_thuc->format('H:i') }}</span>
            </div>
            <span class="text-[11px] text-slate-400">{{ $st->ngay_chieu->format('d/m/Y') }}</span>
        </div>
        <p class="text-[11px] text-slate-400 truncate">
            {{ $st->phongChieu?->ten_phong }} · {{ $st->dinh_dang_chieu }}
        </p>
    </div>

    <div class="flex items-center justify-between gap-3 pt-1 border-t border-white/[0.05]">
        <span class="text-xs text-slate-400">
            Từ <strong class="font-bold text-white tabular-nums">{{ \App\Support\CgvFormat::vnd($minPrice) }}</strong>
        </span>

        @if ($isBookable)
            <a href="{{ route('booking.seats', $st->ma_suat) }}" class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center shrink-0 {{ $isFeatured ? 'bg-[#D92D43] hover:bg-[#be2438] text-white' : 'bg-[#1B1D27] hover:bg-[#242733] text-white' }}">
                Chọn ghế
                <x-icon name="arrow-right" class="size-3.5 ml-1.5" />
            </a>
        @elseif ($isSoldOut && ! $isPast && ! $isClosed)
            <span class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center bg-[#1B1D27] text-rose-300/80 cursor-not-allowed shrink-0">
                Hết ghế
            </span>
        @else
            <span class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center bg-[#1B1D27] text-slate-500 cursor-not-allowed shrink-0">
                Ngừng nhận đặt
            </span>
        @endif
    </div>
</div>
