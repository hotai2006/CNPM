@extends('layouts.customer')

@section('title', 'Tìm rạp & So sánh suất chiếu — CGV Cinemas')

@section('content')
@php
    $selectedFormatted = \Carbon\Carbon::parse($selectedDate, 'Asia/Ho_Chi_Minh')->format('d/m/Y');
    $baseFilterParams = [
        'city' => $cityFilter,
        'cinema_q' => $cinemaSearch,
        'date' => $selectedDate,
        'movie' => $movieFilter,
        'format' => $formatFilter,
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <span class="inline-flex rounded-full bg-[#1B1D27] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
                TÌM RẠP & MUA VÉ THEO RẠP
            </span>
            <h1 class="mt-2 text-2xl sm:text-[30px] font-bold tracking-tight text-white">
                @if ($compareAllCinemas)
                    So sánh suất chiếu {{ $cityFilter !== 'ALL' ? 'tại '.$cityFilter : 'toàn hệ thống' }}
                @elseif ($selectedCinemaObj)
                    Lịch chiếu tại {{ $selectedCinemaObj->ten_rap }}
                @else
                    Danh sách cụm rạp CGV
                @endif
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">
                @if ($selectedCinemaObj && ! $compareAllCinemas)
                    {{ $selectedCinemaObj->thanh_pho }} · {{ $selectedCinemaObj->dia_chi }}
                @else
                    Chọn khu vực, tìm tên rạp và so sánh giờ chiếu theo từng rạp và định dạng.
                @endif
            </p>
        </div>

        <a href="{{ route('home', ['cinema' => $compareAllCinemas ? session('selected_cinema', 'CGV Hùng Vương Plaza') : ($selectedCinema ?: 'CGV Hùng Vương Plaza'), 'date' => $selectedDate]) }}" class="h-10 px-4 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-xs font-semibold text-white inline-flex items-center self-start sm:self-auto shrink-0">
            <x-icon name="film" class="size-3.5 mr-1.5" />
            Xem theo danh sách phim
        </a>
    </div>

    {{-- RP01: Bộ lọc khu vực, tìm tên rạp, chọn phim/định dạng/ngày --}}
    <form id="schedule-filter-form" method="GET" action="{{ route('customer.schedule') }}" class="rounded-2xl bg-[#141620] p-4 sm:p-5 space-y-4 border border-white/[0.05]">
        <input type="hidden" name="date" id="schedule-date-input" value="{{ $selectedDate }}" />
        <input type="hidden" name="cinema" id="schedule-cinema-input" value="{{ $selectedCinema }}" />

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="space-y-1">
                <label for="sched-city" class="text-[11px] font-medium text-slate-400 block">Khu vực</label>
                <select id="sched-city" name="city" onchange="document.getElementById('schedule-cinema-input').value = ''; this.form.submit()" class="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs px-3 outline-none cursor-pointer">
                    <option value="ALL" {{ $cityFilter === 'ALL' ? 'selected' : '' }}>Tất cả khu vực</option>
                    @foreach ($citiesList as $city)
                        <option value="{{ $city }}" {{ $cityFilter === $city ? 'selected' : '' }}>
                            {{ $city }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1">
                <label for="sched-cinema-search" class="text-[11px] font-medium text-slate-400 block">Tìm rạp hoặc địa chỉ</label>
                <div class="relative">
                    <input id="sched-cinema-search" name="cinema_q" value="{{ $cinemaSearch }}" placeholder="VD: Vincom, Hùng Vương, Quận 7..." class="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs pl-3 pr-9 placeholder:text-slate-500 outline-none focus:ring-2 focus:ring-[#D92D43]/40" />
                    <button type="submit" aria-label="Tìm rạp" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white cursor-pointer">
                        <x-icon name="search" class="size-3.5" />
                    </button>
                </div>
            </div>

            <div class="space-y-1">
                <label for="sched-movie" class="text-[11px] font-medium text-slate-400 block">Phim</label>
                <select id="sched-movie" name="movie" onchange="this.form.submit()" class="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs px-3 outline-none cursor-pointer">
                    <option value="ALL" {{ $movieFilter === 'ALL' ? 'selected' : '' }}>Tất cả phim tại rạp</option>
                    @foreach ($moviesList as $mv)
                        <option value="{{ $mv->ma_phim }}" {{ $movieFilter === $mv->ma_phim ? 'selected' : '' }}>
                            {{ $mv->ten_phim }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1">
                <label for="sched-format" class="text-[11px] font-medium text-slate-400 block">Định dạng</label>
                <select id="sched-format" name="format" onchange="this.form.submit()" class="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs px-3 outline-none cursor-pointer">
                    <option value="ALL" {{ $formatFilter === 'ALL' ? 'selected' : '' }}>Tất cả định dạng</option>
                    <option value="2D" {{ $formatFilter === '2D' ? 'selected' : '' }}>2D (Phụ đề & Lồng tiếng)</option>
                    <option value="2D Phụ đề" {{ $formatFilter === '2D Phụ đề' ? 'selected' : '' }}>2D Phụ đề</option>
                    <option value="2D Lồng tiếng" {{ $formatFilter === '2D Lồng tiếng' ? 'selected' : '' }}>2D Lồng tiếng</option>
                    <option value="3D" {{ $formatFilter === '3D' ? 'selected' : '' }}>3D</option>
                    <option value="IMAX" {{ $formatFilter === 'IMAX' ? 'selected' : '' }}>IMAX</option>
                    <option value="4DX" {{ $formatFilter === '4DX' ? 'selected' : '' }}>4DX</option>
                </select>
            </div>
        </div>

        {{-- Thanh chọn 7 ngày theo giờ Việt Nam --}}
        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-white/[0.06]">
            @foreach ($dateOptions as $d)
                <button type="button" onclick="document.getElementById('schedule-date-input').value='{{ $d['key'] }}'; document.getElementById('schedule-filter-form').submit();" class="h-8 rounded-full px-3.5 text-xs transition-colors cursor-pointer {{ $selectedDate === $d['key'] ? 'bg-[#D92D43] text-white font-semibold' : 'bg-[#1B1D27] text-slate-400 hover:text-white font-medium' }}">
                    {{ $d['label'] }}
                </button>
            @endforeach
        </div>
    </form>

    {{-- RP01: Danh sách rạp (Tên rạp, Khu vực, Địa chỉ, số suất mở bán) + nút So sánh tất cả rạp --}}
    <section id="cinema-directory" aria-label="Danh sách rạp" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-bold text-white uppercase tracking-wide">Danh sách rạp CGV</h2>
                <span class="text-xs text-slate-400">({{ $filteredCinemas->count() }} cụm rạp)</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($cityFilter !== 'ALL' || $cinemaSearch !== '')
                    <a href="{{ route('customer.schedule', ['date' => $selectedDate]) }}" class="h-8 px-3 rounded-lg bg-[#1B1D27] hover:bg-[#242733] text-xs font-semibold text-slate-300 inline-flex items-center">
                        Xóa lọc rạp
                    </a>
                @endif

                @if ($filteredCinemas->count() > 1)
                    <a href="{{ route('customer.schedule', array_merge($baseFilterParams, ['cinema' => 'ALL'])) }}" class="h-8 px-3.5 rounded-lg text-xs font-semibold inline-flex items-center transition-colors {{ $compareAllCinemas ? 'bg-[#D92D43] text-white' : 'bg-[#1B1D27] hover:bg-[#242733] text-slate-200' }}">
                        So sánh tất cả rạp phù hợp
                    </a>
                @endif
            </div>
        </div>

        @if ($filteredCinemas->isEmpty())
            <div role="status" class="rounded-2xl bg-[#141620] p-7 text-center space-y-2.5 border border-white/[0.05]">
                <p class="text-sm font-bold text-white">Không tìm thấy rạp phù hợp</p>
                <p class="text-xs text-slate-400">
                    Không có cụm rạp nào khớp với khu vực/từ khóa "{{ $cinemaSearch ?: $cityFilter }}".
                </p>
                <a href="{{ route('customer.schedule', ['date' => $selectedDate]) }}" class="inline-flex items-center h-9 px-4 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-xs font-semibold text-white">
                    Xem tất cả rạp
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($filteredCinemas as $rap)
                    @php
                        $isCurrent = ! $compareAllCinemas && $selectedCinema === $rap->ten_rap;
                        $openCnt = (int) ($openCountByCinema[$rap->ma_rap] ?? 0);
                    @endphp
                    <a
                        href="{{ route('customer.schedule', array_merge($baseFilterParams, ['cinema' => $rap->ten_rap])) }}"
                        data-cinema-card="{{ $rap->ma_rap }}"
                        class="rounded-2xl p-4 flex flex-col justify-between gap-2.5 border transition-colors {{ $isCurrent ? 'bg-[#D92D43]/12 border-[#D92D43]' : 'bg-[#141620] border-white/[0.06] hover:border-white/20 hover:bg-[#181B27]' }}"
                    >
                        <div class="space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-sm font-bold text-white leading-snug">{{ $rap->ten_rap }}</span>
                                <span class="inline-flex rounded-full bg-[#1B1D27] px-2 py-0.5 text-[10px] font-semibold text-[#E6B85C] shrink-0">
                                    {{ $rap->thanh_pho }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 leading-relaxed">{{ $rap->dia_chi }}</p>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-white/[0.05] text-[11px]">
                            <span class="{{ $openCnt > 0 ? 'text-emerald-400 font-semibold' : 'text-slate-500' }}">
                                {{ $openCnt > 0 ? $openCnt.' suất mở bán ngày '.$selectedFormatted : 'Chưa có suất mở bán' }}
                            </span>
                            <span class="font-semibold {{ $isCurrent ? 'text-[#FF6B7D]' : 'text-slate-300' }}">
                                {{ $isCurrent ? 'Đang xem' : 'Chọn rạp →' }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- RP01 & RP02: Suất mở bán nhóm theo Rạp -> Phim -> Định dạng (2D / 3D / IMAX / 4DX) --}}
    @if ($filteredCinemas->isNotEmpty() && $groupedByCinema->isEmpty())
        <div role="status" class="rounded-2xl bg-[#141620] p-10 text-center space-y-3 border border-white/[0.05]">
            <p class="text-sm font-semibold text-white">
                Chưa có suất chiếu mở bán vào ngày {{ $selectedFormatted }}
                @if (! $compareAllCinemas && $selectedCinemaObj)
                    tại {{ $selectedCinemaObj->ten_rap }}
                @endif.
            </p>
            <p class="text-xs text-slate-400">Hãy chọn ngày khác (ví dụ Ngày mai) hoặc bấm "So sánh tất cả rạp phù hợp".</p>
            <div class="flex flex-wrap justify-center gap-2.5">
                @if (! empty($dateOptions[1]))
                    <a href="{{ route('customer.schedule', array_merge($baseFilterParams, ['cinema' => $selectedCinema, 'date' => $dateOptions[1]['key']])) }}" class="inline-flex items-center h-9 px-4 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-xs font-semibold text-white">
                        Xem lịch ngày mai ({{ $dateOptions[1]['short'] }})
                    </a>
                @endif
                @if (! $compareAllCinemas && $filteredCinemas->count() > 1)
                    <a href="{{ route('customer.schedule', array_merge($baseFilterParams, ['cinema' => 'ALL'])) }}" class="inline-flex items-center h-9 px-4 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-xs font-semibold text-slate-200">
                        So sánh rạp khác
                    </a>
                @endif
            </div>
        </div>
    @elseif ($groupedByCinema->isNotEmpty())
        <div class="space-y-6">
            @foreach ($groupedByCinema as $cinemaTitle => $cinemaBlock)
                @php $rapInfo = $cinemaBlock['cinema']; @endphp
                <section class="rounded-2xl bg-[#11131B] border border-white/[0.06] p-4 sm:p-5 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3.5 border-b border-white/[0.06]">
                        <div class="space-y-0.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base sm:text-lg font-extrabold text-white">{{ $cinemaTitle }}</h2>
                                @if ($rapInfo?->thanh_pho)
                                    <span class="inline-flex rounded-full bg-[#1B1D27] px-2.5 py-0.5 text-[10px] font-bold text-[#E6B85C]">
                                        {{ $rapInfo->thanh_pho }}
                                    </span>
                                @endif
                            </div>
                            @if ($rapInfo?->dia_chi)
                                <p class="text-xs text-slate-400">{{ $rapInfo->dia_chi }}</p>
                            @endif
                        </div>
                        <span class="text-xs text-slate-400">Ngày {{ $selectedFormatted }}</span>
                    </div>

                    <div class="space-y-5">
                        @foreach ($cinemaBlock['movies'] as $maPhim => $movieBlock)
                            @php $mv = $movieBlock['movie']; @endphp
                            @if ($mv)
                                <div class="rounded-2xl bg-[#141620] p-4 sm:p-5 space-y-4 border border-white/[0.04]">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-white/[0.06] pb-4">
                                        <div class="flex items-start gap-3.5 min-w-0">
                                            <img src="{{ $mv->poster }}" alt="{{ $mv->ten_phim }}" class="w-14 h-20 rounded-xl object-cover shrink-0" />
                                            <div class="space-y-1 min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase {{ \App\Support\CgvFormat::ageBadgeClass($mv->nhan_do_tuoi) }}">
                                                        {{ $mv->nhan_do_tuoi }}
                                                    </span>
                                                    <a href="{{ route('movie.detail', ['id' => $mv->ma_phim, 'cinema' => $cinemaTitle, 'date' => $selectedDate]) }}" class="text-base sm:text-lg font-bold text-white hover:text-slate-200 truncate">
                                                        {{ $mv->ten_phim }}
                                                    </a>
                                                </div>
                                                <p class="text-xs text-slate-400">{{ $mv->the_loai }} · {{ $mv->thoi_luong }} phút · {{ $mv->ngon_ngu }}</p>
                                            </div>
                                        </div>
                                        <a href="{{ route('movie.detail', ['id' => $mv->ma_phim, 'cinema' => $cinemaTitle, 'date' => $selectedDate]) }}" class="text-xs font-semibold text-[#E6495E] hover:underline shrink-0">
                                            Chi tiết phim →
                                        </a>
                                    </div>

                                    {{-- Nhóm theo định dạng như 2D, 3D, IMAX, 4DX (RP02) --}}
                                    <div class="space-y-3.5">
                                        @foreach ($movieBlock['formats'] as $formatLabel => $formatShows)
                                            <div class="space-y-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="inline-flex rounded-lg bg-[#1B1D27] px-2.5 py-1 text-xs font-extrabold tracking-wide text-white border border-white/[0.06]">
                                                        {{ $formatLabel }}
                                                    </span>
                                                    <span class="text-[11px] text-slate-400">{{ $formatShows->count() }} suất mở bán</span>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                                    @foreach ($formatShows as $idx => $st)
                                                        @include('customer.partials.showtime-slot-card', ['st' => $st, 'featured' => $idx === 0])
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</div>
@endsection
