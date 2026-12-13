@extends('layouts.customer')

@section('title', $movie->ten_phim.' — CGV Cinemas')

@php
    $dateOptions = collect($dynamicDates ?? ['30/11/2026', '01/12/2026', '02/12/2026', '03/12/2026', '04/12/2026', '05/12/2026'])
        ->map(fn (string $d) => [
            'key' => $d,
            'label' => $d === '30/11/2026' ? '30/11 · Hôm nay' : substr($d, 0, 5),
        ])->all();
@endphp

@section('top_banner')
<section class="relative w-full overflow-hidden bg-[#0E0F16] min-h-[440px] sm:min-h-[490px] flex flex-col justify-between">
    <x-hero-trailer-bg :movie="$movie" :active="true" :index="0" />
    <div class="pointer-events-none absolute inset-0 z-[2] bg-gradient-to-r from-[#0E0F16]/90 via-[#0E0F16]/50 to-transparent"></div>
    <div class="pointer-events-none absolute inset-x-0 top-0 z-[2] h-24 bg-gradient-to-b from-[#0E0F16]/15 to-transparent"></div>
    <div class="pointer-events-none absolute inset-x-0 bottom-0 z-[2] h-40 bg-gradient-to-t from-[#0E0F16] via-[#0E0F16]/55 to-transparent"></div>
    <div class="pointer-events-none absolute inset-x-0 -bottom-px z-[2] h-14 bg-gradient-to-t from-[#0E0F16] to-transparent"></div>

    <div class="relative z-10 mx-auto w-full max-w-[1200px] px-4 sm:px-6 pt-22">
        <div class="flex items-center gap-2 text-xs text-slate-300/80">
            <a href="{{ route('home') }}" class="hover:text-white">Khám phá</a>
            <span>/</span>
            <span>Chi tiết phim</span>
            <span>/</span>
            <span class="text-white font-medium">{{ $movie->ten_phim }}</span>
        </div>
    </div>

    <div class="relative z-10 mx-auto w-full max-w-[1200px] px-4 sm:px-6 pb-12 pt-10">
        <div class="max-w-2xl">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex rounded-full backdrop-blur-md px-2.5 py-0.5 text-[10px] font-bold tracking-[0.06em] uppercase {{ \App\Support\CgvFormat::ageBadgeClass($movie->nhan_do_tuoi) }}">
                    {{ $movie->nhan_do_tuoi }}
                </span>
                <span class="text-[11px] font-semibold tracking-[0.1em] text-slate-300 uppercase">
                    {{ \App\Support\CgvFormat::ageDescription($movie->nhan_do_tuoi) }}
                </span>
            </div>
            <h1 class="mt-3 text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.02] text-white uppercase drop-shadow-sm">
                {{ $movie->ten_phim }}
            </h1>
            <p class="mt-3 text-xs sm:text-sm text-slate-300">
                {{ $movie->the_loai }} · {{ $movie->thoi_luong }} phút · {{ $movie->ngay_khoi_chieu->format('d/m/Y') }}
                @if (!empty($movie->dinh_dang_ho_tro))
                    <span class="text-slate-400">· {{ implode(' / ', $movie->dinh_dang_ho_tro) }}</span>
                @endif
            </p>
            <p class="mt-2.5 text-xs text-slate-400">Đạo diễn {{ $movie->dao_dien }} / {{ $movie->dien_vien }}...</p>
            <p class="mt-2 max-w-xl text-xs leading-relaxed text-slate-300/90">{{ $movie->tom_tat }}</p>
        </div>
    </div>
</section>
@endsection

@section('content')
<div class="space-y-6">
    <section class="space-y-5">
        <form id="movie-detail-filter" method="GET" action="{{ route('movie.detail', $movie->ma_phim) }}" class="space-y-5">
            <input type="hidden" name="date" value="{{ $selectedDate }}" id="movie-date-input" />
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <h2 class="text-2xl font-bold tracking-tight text-white">Chọn suất chiếu của bạn</h2>
                <div class="grid grid-cols-1 sm:grid-cols-[1.3fr_1fr] gap-3 w-full sm:w-auto sm:min-w-[420px]">
                    <select name="cinema" onchange="this.form.submit()" class="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-3 outline-none cursor-pointer">
                        @foreach ($cinemasList as $cn)
                            <option value="{{ $cn->ten_rap }}" {{ $selectedCinema === $cn->ten_rap ? 'selected' : '' }}>Rạp: {{ $cn->ten_rap }}</option>
                        @endforeach
                    </select>
                    <select name="format" onchange="this.form.submit()" class="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-3 outline-none cursor-pointer">
                        <option value="ALL" {{ $formatFilter === 'ALL' ? 'selected' : '' }}>Định dạng: Tất cả</option>
                        <option value="2D Phụ đề" {{ $formatFilter === '2D Phụ đề' ? 'selected' : '' }}>2D Phụ đề</option>
                        <option value="3D" {{ $formatFilter === '3D' ? 'selected' : '' }}>3D</option>
                        <option value="IMAX" {{ $formatFilter === 'IMAX' ? 'selected' : '' }}>IMAX</option>
                        <option value="4DX" {{ $formatFilter === '4DX' ? 'selected' : '' }}>4DX</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1 border-b border-white/[0.06] pb-3">
                @foreach ($dateOptions as $d)
                    <button type="button" onclick="document.getElementById('movie-date-input').value='{{ $d['key'] }}'; document.getElementById('movie-detail-filter').submit();" class="h-8 rounded-full px-3.5 text-xs transition-colors cursor-pointer {{ $selectedDate === $d['key'] ? 'bg-[#D92D43] text-white font-semibold' : 'bg-transparent text-slate-400 hover:text-white font-medium' }}">
                        {{ $d['label'] }}
                    </button>
                @endforeach
            </div>
        </form>

        @if ($movieShowtimes->isEmpty())
            <div class="rounded-2xl bg-[#141620] p-8 text-center space-y-2">
                <p class="text-sm font-semibold text-white">Chưa có suất chiếu phù hợp bộ lọc đã chọn.</p>
                <p class="text-xs text-slate-400">Vui lòng đổi rạp, ngày chiếu hoặc chọn tất cả định dạng.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($movieShowtimes as $idx => $st)
                    @php $isFeatured = $st->dinh_dang_chieu === 'IMAX' || $idx === 1; @endphp
                    <div class="rounded-2xl bg-[#141620] p-5 flex flex-col justify-between gap-4 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-white">{{ $st->dinh_dang_chieu }}</span>
                            <span class="text-[11px] text-slate-400">{{ $st->phongChieu?->ten_phong }} · {{ $st->available_seats }} / {{ $st->total_seats }} ghế</span>
                        </div>

                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl font-extrabold tracking-tight text-white tabular-nums">{{ $st->bat_dau->format('H:i') }}</span>
                            <span class="text-xs font-medium text-slate-400 tabular-nums">~ {{ $st->ket_thuc->format('H:i') }}</span>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1">
                            <span class="text-xs text-slate-400">Từ <span class="font-semibold text-slate-200">{{ \App\Support\CgvFormat::vnd($st->gia_co_ban) }}</span></span>
                            <a href="{{ route('booking.seats', $st->ma_suat) }}" class="h-9 px-4 rounded-xl text-xs font-semibold inline-flex items-center {{ $isFeatured ? 'bg-[#D92D43] hover:bg-[#be2438] text-white' : 'bg-[#1B1D27] hover:bg-[#242733] text-white' }}">
                                Chọn ghế
                                <x-icon name="arrow-right" class="size-3.5 ml-1.5" />
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <p class="text-xs text-slate-400 flex flex-wrap items-center gap-x-2 gap-y-1 pt-1">
            <span class="font-semibold text-[#E6B85C]">
                {{ \App\Support\CgvFormat::ageAudienceSentence($movie->nhan_do_tuoi) }}
            </span>
            <span>· Vui lòng mang giấy tờ xác minh độ tuổi khi đến rạp. Giá vé có thể thay đổi theo loại ghế.</span>
        </p>
    </section>
</div>
@endsection
