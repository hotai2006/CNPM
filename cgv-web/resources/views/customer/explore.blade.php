@extends('layouts.customer')

@section('title', 'Khám phá phim — CGV Cinemas')

@php
    $dateChips = [
        ['key' => '30/11', 'label' => '30 / 11 · Hôm nay'],
        ['key' => '01/12', 'label' => '01/12'],
        ['key' => '02/12', 'label' => '02/12'],
        ['key' => '03/12', 'label' => '03/12'],
        ['key' => '04/12', 'label' => '04/12'],
    ];
    $formatOptions = [
        ['value' => 'ALL', 'label' => 'Tất cả'],
        ['value' => '2D', 'label' => '2D Phụ đề'],
        ['value' => '3D', 'label' => '3D'],
        ['value' => 'IMAX', 'label' => 'IMAX'],
        ['value' => '4DX', 'label' => '4DX'],
    ];
    $genreOptions = [
        ['value' => 'ALL', 'label' => 'Tất cả'],
        ['value' => 'Tâm lý', 'label' => 'Tâm lý, Hành động'],
        ['value' => 'Hoạt hình', 'label' => 'Hoạt hình, Gia đình'],
        ['value' => 'Khoa học', 'label' => 'Khoa học viễn tưởng'],
    ];
    $activeFilterCount = ($formatFilter !== 'ALL' ? 1 : 0) + ($genreFilter !== 'ALL' ? 1 : 0);
@endphp

@section('top_banner')
<section id="cgv-hero-banner" class="relative w-full overflow-hidden bg-[#0E0F16] min-h-[420px] sm:min-h-[490px] flex items-end">
    @foreach ($heroMovies as $idx => $mv)
        <img data-hero-bg="{{ $idx }}" src="{{ $mv->hero }}" alt="{{ $mv->ten_phim }}" class="absolute inset-0 w-full h-full object-cover object-[center_35%] transition-all duration-700 ease-out {{ $idx === 0 ? 'opacity-100 scale-100' : 'opacity-0 scale-105 pointer-events-none' }}" />
    @endforeach

    <div class="absolute inset-0 bg-gradient-to-r from-[#0E0F16] via-[#0E0F16]/80 to-transparent"></div>
    <div class="absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-[#0E0F16]/70 via-[#0E0F16]/25 to-transparent"></div>
    <div class="absolute inset-x-0 bottom-0 h-56 bg-gradient-to-t from-[#0E0F16] via-[#0E0F16]/85 to-transparent"></div>
    <div class="pointer-events-none absolute inset-x-0 -bottom-px h-20 bg-gradient-to-t from-[#0E0F16] to-transparent"></div>

    <div class="relative z-10 mx-auto w-full max-w-[1200px] px-4 sm:px-6 pb-12 pt-16 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        @foreach ($heroMovies as $idx => $mv)
            <div data-hero-slide="{{ $idx }}" class="max-w-lg animate-in fade-in duration-500 {{ $idx === 0 ? '' : 'hidden' }}">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full bg-white/10 backdrop-blur-sm px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-200 uppercase">
                        {{ $mv->trang_thai }}
                    </span>
                    <span class="inline-flex rounded-full border backdrop-blur-md px-2.5 py-0.5 text-[10px] font-bold tracking-[0.06em] uppercase {{ \App\Support\CgvFormat::ageBadgeClass($mv->nhan_do_tuoi) }}">
                        {{ $mv->nhan_do_tuoi }}
                    </span>
                </div>
                <h1 class="mt-3 text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.02] text-white uppercase drop-shadow-sm">
                    {{ $mv->ten_phim }}
                </h1>
                <p class="mt-3 text-sm sm:text-base text-slate-200 font-medium">{{ $mv->tagline }}</p>
                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                    <span class="text-xs text-slate-300">{{ $mv->the_loai }} · {{ $mv->thoi_luong }} phút</span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach (($mv->dinh_dang_ho_tro ?? []) as $fmt)
                            <span class="text-xs px-2 py-0.5 rounded border border-white/15 bg-white/5 text-slate-200 font-medium">{{ $fmt }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ route('movie.detail', $mv->ma_phim) }}" class="h-10 px-5 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs inline-flex items-center shadow-lg shadow-[#D92D43]/25">
                        Đặt vé ngay
                        <x-icon name="arrow-right" class="size-3.5 ml-1.5" />
                    </a>
                    <button type="button" onclick="window.cgvOpenTrailer(@js($mv->ten_phim), @js($mv->the_loai), @js($mv->thoi_luong), @js($mv->nhan_do_tuoi), @js($mv->hero), @js($mv->trailer_duration))" class="h-10 px-5 rounded-xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/20 text-white font-semibold text-xs inline-flex items-center cursor-pointer">
                        <x-icon name="play" class="size-3.5 mr-1.5 fill-white" />
                        Xem trailer · {{ $mv->trailer_duration }}
                    </button>
                </div>
            </div>
        @endforeach

        <div class="self-end inline-flex items-center gap-2 text-white/75 select-none drop-shadow-[0_1px_4px_rgba(0,0,0,0.65)]">
            <button type="button" id="hero-prev-btn" class="p-1 text-white/55 hover:text-white transition-colors cursor-pointer" aria-label="Banner trước">
                <x-icon name="chevron-left" class="size-3.5" />
            </button>
            <span id="hero-counter" class="text-xs font-medium tracking-[0.22em] text-white/85 tabular-nums">
                01/{{ str_pad((string) $heroMovies->count(), 2, '0', STR_PAD_LEFT) }}
            </span>
            <button type="button" id="hero-next-btn" class="p-1 text-white/55 hover:text-white transition-colors cursor-pointer" aria-label="Banner tiếp theo">
                <x-icon name="chevron-right" class="size-3.5" />
            </button>
        </div>
    </div>
</section>
@endsection

@section('content')
<div class="space-y-8">
    <section class="space-y-6">
        <form id="explore-filter-form" method="GET" action="{{ route('home') }}" class="space-y-6">
            <input type="hidden" name="tab" value="{{ $tab }}" id="explore-tab-input" />
            <input type="hidden" name="date" value="{{ $selectedDate }}" id="explore-date-input" />
            <input type="hidden" name="format" value="{{ $formatFilter }}" id="explore-format-input" />
            <input type="hidden" name="genre" value="{{ $genreFilter }}" id="explore-genre-input" />

            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div>
                    <h2 class="text-2xl sm:text-[28px] font-bold tracking-tight text-white">Tối nay, xem gì?</h2>
                    <p class="text-xs text-slate-400 mt-1">Chọn phim. Chọn ghế. Tận hưởng.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-[1.2fr_1fr_auto] gap-3 flex-1 max-w-[640px] items-center">
                    <div class="relative">
                        <input name="q" value="{{ $search }}" placeholder="Tìm phim, diễn viên..." class="w-full h-10 bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-9 placeholder:text-slate-500 outline-none" />
                        <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white cursor-pointer">
                            <x-icon name="search" class="size-3.5" />
                        </button>
                    </div>

                    <select name="cinema" onchange="this.form.submit()" class="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-3 outline-none cursor-pointer">
                        <option value="CGV Hùng Vương Plaza" {{ $selectedCinema === 'CGV Hùng Vương Plaza' ? 'selected' : '' }}>Hùng Vương Plaza</option>
                        <option value="CGV Crescent Mall" {{ $selectedCinema === 'CGV Crescent Mall' ? 'selected' : '' }}>Crescent Mall</option>
                        <option value="CGV Vincom Đồng Khởi" {{ $selectedCinema === 'CGV Vincom Đồng Khởi' ? 'selected' : '' }}>Vincom Đồng Khởi</option>
                    </select>

                    <div class="relative">
                        <button type="button" onclick="document.getElementById('explore-filter-popover').classList.toggle('hidden')" class="h-10 px-4 rounded-xl text-xs font-semibold inline-flex items-center gap-2 cursor-pointer {{ $activeFilterCount > 0 ? 'bg-[#242733] text-white' : 'bg-[#1B1D27] hover:bg-[#242733] text-slate-200' }}">
                            <x-icon name="sliders-horizontal" class="size-3.5" />
                            <span>Bộ lọc</span>
                            @if ($activeFilterCount > 0)
                                <span class="inline-flex items-center justify-center min-w-4 h-4 rounded-full bg-[#D92D43] px-1 text-[10px] font-bold text-white leading-none">{{ $activeFilterCount }}</span>
                            @endif
                        </button>

                        <div id="explore-filter-popover" class="hidden absolute right-0 mt-2 w-80 rounded-2xl bg-[#1B1D27] p-4 text-white shadow-2xl space-y-4 z-40 border border-white/10">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white">Bộ lọc phim</span>
                                <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-400 hover:text-white">
                                    <x-icon name="rotate-ccw" class="size-3" />
                                    Đặt lại
                                </a>
                            </div>

                            <div class="space-y-2">
                                <p class="text-[11px] font-medium text-slate-400">Định dạng</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($formatOptions as $opt)
                                        <button type="button" onclick="document.getElementById('explore-format-input').value='{{ $opt['value'] }}'; document.getElementById('explore-filter-form').submit();" class="h-8 rounded-lg px-2.5 text-xs font-medium transition-colors cursor-pointer {{ $formatFilter === $opt['value'] ? 'bg-[#D92D43] text-white font-semibold' : 'bg-[#242733] text-slate-300 hover:text-white hover:bg-[#2D3140]' }}">
                                            {{ $opt['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="space-y-2">
                                <p class="text-[11px] font-medium text-slate-400">Thể loại</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($genreOptions as $opt)
                                        <button type="button" onclick="document.getElementById('explore-genre-input').value='{{ $opt['value'] }}'; document.getElementById('explore-filter-form').submit();" class="h-8 rounded-lg px-2.5 text-xs font-medium transition-colors cursor-pointer {{ $genreFilter === $opt['value'] ? 'bg-[#D92D43] text-white font-semibold' : 'bg-[#242733] text-slate-300 hover:text-white hover:bg-[#2D3140]' }}">
                                            {{ $opt['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-white/[0.06] pb-3">
                <div class="flex items-center gap-6">
                    <button type="button" onclick="document.getElementById('explore-tab-input').value='showing'; document.getElementById('explore-filter-form').submit();" class="relative pb-3 -mb-3 text-sm font-semibold transition-colors cursor-pointer {{ $tab === 'showing' ? 'text-white' : 'text-slate-400 hover:text-slate-200' }}">
                        Đang chiếu
                        @if ($tab === 'showing')
                            <span class="absolute inset-x-0 bottom-0 h-[2px] rounded-full bg-[#D92D43]"></span>
                        @endif
                    </button>
                    <button type="button" onclick="document.getElementById('explore-tab-input').value='upcoming'; document.getElementById('explore-filter-form').submit();" class="relative pb-3 -mb-3 text-sm font-semibold transition-colors cursor-pointer {{ $tab === 'upcoming' ? 'text-white' : 'text-slate-400 hover:text-slate-200' }}">
                        Sắp chiếu
                        @if ($tab === 'upcoming')
                            <span class="absolute inset-x-0 bottom-0 h-[2px] rounded-full bg-[#D92D43]"></span>
                        @endif
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-1">
                    @foreach ($dateChips as $d)
                        <button type="button" onclick="document.getElementById('explore-date-input').value='{{ $d['key'] }}'; document.getElementById('explore-filter-form').submit();" class="h-8 rounded-full px-3 text-xs transition-colors cursor-pointer {{ $selectedDate === $d['key'] ? 'bg-[#D92D43] text-white font-semibold' : 'bg-transparent text-slate-400 hover:text-white font-medium' }}">
                            {{ $d['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </form>

        @if ($filteredMovies->isEmpty())
            <div class="rounded-2xl bg-[#141620] p-10 text-center space-y-2">
                <p class="text-sm font-semibold text-white">
                    {{ $tab === 'upcoming' ? 'Hiện chưa có phim sắp chiếu phù hợp bộ lọc.' : 'Không tìm thấy phim phù hợp.' }}
                </p>
                <p class="text-xs text-slate-400">Thử chuyển lại tab Đang chiếu hoặc xóa từ khóa tìm kiếm.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach ($filteredMovies as $movie)
                    @php $mvShowtimes = $showtimes->where('ma_phim', $movie->ma_phim)->values(); @endphp
                    <article class="rounded-2xl bg-[#141620] overflow-hidden flex flex-col justify-between transition-colors">
                        <div>
                            <a href="{{ route('movie.detail', $movie->ma_phim) }}" class="block relative aspect-[16/11] overflow-hidden bg-[#1B1D27] group">
                                <img src="{{ $movie->poster }}" alt="{{ $movie->ten_phim }}" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-300" />
                                <span class="absolute top-3 left-3 rounded-full border backdrop-blur-md px-2.5 py-0.5 text-[10px] font-bold uppercase {{ \App\Support\CgvFormat::ageBadgeClass($movie->nhan_do_tuoi) }}">
                                    {{ $movie->nhan_do_tuoi }}
                                </span>
                            </a>

                            <div class="p-4 space-y-4">
                                <div class="space-y-1">
                                    <a href="{{ route('movie.detail', $movie->ma_phim) }}" class="block text-lg font-bold tracking-tight text-white hover:text-slate-200 transition-colors">
                                        {{ $movie->ten_phim }}
                                    </a>
                                    <p class="text-xs text-slate-400">{{ $movie->thoi_luong }} phút · {{ $movie->the_loai }}</p>
                                    <p class="text-[11px] text-slate-500">Khởi chiếu: {{ $movie->ngay_khoi_chieu->format('d/m/Y') }}</p>
                                </div>

                                <div class="space-y-2">
                                    <p class="text-[10px] font-bold tracking-[0.1em] text-[#E6B85C] uppercase">SUẤT CHIẾU CÒN GHẾ</p>
                                    <div class="flex flex-wrap items-center gap-2">
                                        @foreach ($mvShowtimes->take(4) as $st)
                                            <a href="{{ route('booking.seats', $st->ma_suat) }}" class="rounded-lg bg-[#1B1D27] hover:bg-[#242733] px-2.5 py-1 text-xs font-semibold text-white transition-colors">
                                                {{ $st->bat_dau->format('H:i') }}
                                            </a>
                                        @endforeach
                                    </div>
                                    @if ($mvShowtimes->isNotEmpty())
                                        <p class="text-[10px] text-slate-500">
                                            {{ $mvShowtimes->take(4)->map(fn($st) => ($st->dinh_dang_chieu === '2D Phụ đề' ? '2D' : $st->dinh_dang_chieu).' · '.$st->ma_phong)->implode('  /  ') }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('movie.detail', $movie->ma_phim) }}" class="w-full h-11 rounded-b-2xl rounded-t-none bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs inline-flex items-center justify-center">
                            Chọn suất chiếu
                            <x-icon name="arrow-right" class="size-3.5 ml-1.5" />
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>

{{-- Trailer Modal --}}
<div id="cgv-trailer-modal" data-cgv-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-black/70 backdrop-blur-[2px]">
    <div data-cgv-backdrop class="absolute inset-0"></div>
    <div class="relative z-10 w-full max-w-xl rounded-2xl bg-[#141620] text-white p-6 shadow-2xl border border-white/10">
        <div class="flex items-start justify-between">
            <div>
                <h3 id="trailer-modal-title" class="text-base font-bold">Trailer chính thức</h3>
                <p id="trailer-modal-sub" class="text-xs text-slate-400 mt-0.5"></p>
            </div>
            <button type="button" onclick="window.cgvCloseModal('cgv-trailer-modal')" class="text-slate-400 hover:text-white px-1 cursor-pointer">✕</button>
        </div>
        <div class="mt-4 relative aspect-video rounded-xl overflow-hidden bg-black flex items-center justify-center">
            <img id="trailer-modal-img" src="/images/lat-mat-8-hero.jpg" alt="Trailer" class="absolute inset-0 w-full h-full object-cover opacity-55" />
            <div class="relative z-10 text-center space-y-2 p-6">
                <div class="mx-auto size-14 rounded-full bg-[#D92D43] flex items-center justify-center shadow-lg">
                    <x-icon name="play" class="size-6 fill-white text-white ml-0.5" />
                </div>
                <p id="trailer-modal-caption" class="text-sm font-semibold text-white"></p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const heroSlides = Array.from(document.querySelectorAll('[data-hero-slide]'));
    const heroBgs = Array.from(document.querySelectorAll('[data-hero-bg]'));
    const counterEl = document.getElementById('hero-counter');
    let slideIdx = 0;
    let hovered = false;

    function showHeroSlide(idx) {
        if (!heroSlides.length) return;
        slideIdx = (idx + heroSlides.length) % heroSlides.length;
        heroSlides.forEach((el, i) => el.classList.toggle('hidden', i !== slideIdx));
        heroBgs.forEach((el, i) => {
            el.classList.toggle('opacity-100', i === slideIdx);
            el.classList.toggle('scale-100', i === slideIdx);
            el.classList.toggle('opacity-0', i !== slideIdx);
            el.classList.toggle('scale-105', i !== slideIdx);
            el.classList.toggle('pointer-events-none', i !== slideIdx);
        });
        if (counterEl) {
            counterEl.textContent = String(slideIdx + 1).padStart(2, '0') + '/' + String(heroSlides.length).padStart(2, '0');
        }
    }

    document.getElementById('hero-prev-btn')?.addEventListener('click', () => showHeroSlide(slideIdx - 1));
    document.getElementById('hero-next-btn')?.addEventListener('click', () => showHeroSlide(slideIdx + 1));
    const banner = document.getElementById('cgv-hero-banner');
    banner?.addEventListener('mouseenter', () => { hovered = true; });
    banner?.addEventListener('mouseleave', () => { hovered = false; });
    setInterval(() => { if (!hovered && heroSlides.length > 1) showHeroSlide(slideIdx + 1); }, 5000);

    window.cgvOpenTrailer = function (title, genre, duration, age, imgUrl, trailerDuration) {
        document.getElementById('trailer-modal-title').textContent = `${title} — Trailer chính thức`;
        document.getElementById('trailer-modal-sub').textContent = `${genre} · ${duration} phút · Nhãn ${age}`;
        document.getElementById('trailer-modal-img').src = imgUrl;
        document.getElementById('trailer-modal-caption').textContent = `Trailer (${trailerDuration}) · Bản xem trước giao diện`;
        window.cgvOpenModal('cgv-trailer-modal');
    };
</script>
@endpush
