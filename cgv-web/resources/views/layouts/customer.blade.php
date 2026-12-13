@extends('layouts.base')

@section('body_class', 'dark bg-[#0E0F16] text-slate-100')

@php
    $navActive = $navActive ?? 'explore';
    $memberName = $currentMember?->ho_ten ?? 'Nguyễn Minh Anh';
    $memberShort = collect(explode(' ', $memberName))->slice(-2)->implode(' ');
    $memberCard = $currentMember?->theHoiVien;
    $memberTier = $memberCard?->hang_the ?? 'Gold Member';
    $memberBadge = \App\Support\CgvFormat::tierBadge($memberTier);
    $memberShortTier = \App\Support\CgvFormat::tierShortLabel($memberTier);
    $memberPoints = number_format((int) ($memberCard?->diem_tich_luy ?? 1450), 0, ',', '.');
@endphp

@section('shell')
<div class="dark min-h-screen bg-[#0E0F16] text-slate-100 flex flex-col">
    <header class="sticky top-0 z-30 bg-[#0E0F16]/25 backdrop-blur-lg backdrop-saturate-150 shadow-[0_1px_0_rgba(255,255,255,0.06)]">
        <div class="mx-auto max-w-[1200px] px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-8">
                <a href="{{ route('home') }}"><x-brand-logo :subtitle="$siteSettings['brandSubtitle'] ?? 'CINEMAS'" /></a>
                <nav id="cgv-customer-nav" class="relative hidden md:flex items-center gap-6 h-16">
                    <a href="{{ route('home') }}" data-cgv-nav-active="{{ $navActive === 'explore' ? '1' : '0' }}" class="relative h-full inline-flex items-center text-[13px] transition-colors {{ $navActive === 'explore' ? 'text-white font-semibold' : 'text-slate-400 hover:text-slate-200 font-medium' }}">
                        Khám phá
                    </a>
                    <a href="{{ route('movie.detail', ['id' => 'PH01', 'schedule' => 1]) }}" data-cgv-nav-active="{{ $navActive === 'schedule' ? '1' : '0' }}" class="relative h-full inline-flex items-center text-[13px] transition-colors {{ $navActive === 'schedule' ? 'text-white font-semibold' : 'text-slate-400 hover:text-slate-200 font-medium' }}">
                        Lịch chiếu
                    </a>
                    <a href="{{ route('tickets.index') }}" data-cgv-nav-active="{{ $navActive === 'tickets' ? '1' : '0' }}" class="relative h-full inline-flex items-center text-[13px] transition-colors {{ $navActive === 'tickets' ? 'text-white font-semibold' : 'text-slate-400 hover:text-slate-200 font-medium' }}">
                        Vé của tôi
                    </a>
                    <a href="{{ route('promotions.index') }}" data-cgv-nav-active="{{ $navActive === 'promotions' ? '1' : '0' }}" class="relative h-full inline-flex items-center text-[13px] transition-colors {{ $navActive === 'promotions' ? 'text-white font-semibold' : 'text-slate-400 hover:text-slate-200 font-medium' }}">
                        Ưu đãi
                    </a>
                    <span id="cgv-customer-nav-indicator" class="pointer-events-none absolute bottom-0 h-[2.5px] rounded-full bg-[#D92D43] transition-all duration-300 ease-out opacity-0"></span>
                </nav>
            </div>

            <div class="flex items-center gap-6">
                <button type="button" onclick="window.cgvOpenModal('cgv-city-modal')" class="hidden sm:inline-flex items-center gap-1.5 px-2 py-1.5 text-[13px] font-normal text-[#ADB2C2] hover:text-white transition-colors cursor-pointer">
                    <x-icon name="map-pin" class="size-3.5 text-slate-400" />
                    <span>{{ $selectedCity }}</span>
                    <span class="text-[10px] leading-none text-slate-400">▾</span>
                </button>

                <div class="relative" data-cgv-dropdown>
                    <button type="button" onclick="document.getElementById('cgv-account-dropdown').classList.toggle('hidden')" class="inline-flex items-center gap-5 rounded-full bg-white/[0.08] hover:bg-white/[0.14] backdrop-blur-md h-10 px-4 text-sm transition-colors cursor-pointer">
                        <span class="font-medium text-[#F8F9FC] text-[14px]">{{ $memberShort }}</span>
                        <span class="text-[11px] font-bold tracking-[0.06em] text-[#E8C989] uppercase">{{ $memberBadge }}</span>
                        <span class="text-[10px] leading-none text-[#ADB2C2]">▾</span>
                    </button>

                    <div id="cgv-account-dropdown" data-cgv-dropdown-menu class="hidden absolute right-0 mt-2 w-52 rounded-xl bg-[#141620] p-1.5 shadow-2xl z-50">
                        <button type="button" onclick="document.getElementById('cgv-account-dropdown').classList.add('hidden'); window.cgvOpenModal('cgv-member-profile-modal')" class="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs text-slate-200 hover:bg-white/8 transition-colors cursor-pointer">
                            <x-icon name="user" class="size-3.5 text-slate-400" />
                            Hồ sơ hội viên
                        </button>
                        <a href="{{ route('ops.overview') }}" class="w-full flex items-center justify-between rounded-lg px-3 py-2 text-xs text-slate-200 hover:bg-white/8 transition-colors">
                            <span>Vận hành rạp</span>
                            <x-icon name="arrow-up-right" class="size-3.5 text-slate-400" />
                        </a>
                        <a href="{{ route('admin.movies') }}" class="w-full flex items-center justify-between rounded-lg px-3 py-2 text-xs text-slate-200 hover:bg-white/8 transition-colors">
                            <span>Quản trị hệ thống</span>
                            <x-icon name="arrow-up-right" class="size-3.5 text-slate-400" />
                        </a>
                        <div class="my-1 h-px bg-white/10"></div>
                        <a href="{{ route('auth.logout') }}" class="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs text-[#FF6B7D] hover:bg-white/8 transition-colors">
                            <x-icon name="log-out" class="size-3.5" />
                            Đăng xuất
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    @hasSection('top_banner')
        <div class="-mt-16">
            @yield('top_banner')
        </div>
    @endif

    <main class="flex-1 mx-auto w-full max-w-[1200px] px-4 sm:px-6 pb-20 @hasSection('top_banner') pt-2 @else py-6 @endif">
        @yield('content')
    </main>

    <footer class="bg-[#101117]/80 py-5 px-4 sm:px-6">
        <div class="mx-auto max-w-[1200px] flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
            <div class="flex items-center gap-3">
                <span class="font-extrabold tracking-tight text-white">CGV <span class="font-semibold text-slate-400">{{ $siteSettings['brandSubtitle'] ?? 'CINEMAS' }}</span></span>
                <span>{{ $siteSettings['footerTagline'] ?? 'Điện ảnh kết nối mọi cảm xúc.' }}</span>
            </div>
            <div class="flex items-center gap-4 text-slate-500">
                <span>Ảnh phim mang tính minh họa · Hỗ trợ {{ $siteSettings['hotline'] ?? '1900 6017' }}</span>
                <button type="button" onclick="window.cgvToast(@js('Tổng đài hỗ trợ khách hàng CGV: '.($siteSettings['hotline'] ?? '1900 6017').' ('.($siteSettings['supportHours'] ?? '08:00 – 22:00').')'), 'info')" class="inline-flex items-center gap-1 text-slate-300 hover:text-white transition-colors cursor-pointer">
                    <x-icon name="help-circle" class="size-3.5" />
                    Trợ giúp
                </button>
            </div>
        </div>
    </footer>
</div>

{{-- City Modal --}}
<div id="cgv-city-modal" data-cgv-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-black/60 backdrop-blur-[2px]">
    <div data-cgv-backdrop class="absolute inset-0"></div>
    <div class="relative z-10 w-full max-w-xs rounded-2xl bg-[#141620] text-white p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-2">
            <h3 class="text-base font-bold">Chọn khu vực rạp</h3>
            <button type="button" onclick="window.cgvCloseModal('cgv-city-modal')" class="text-slate-400 hover:text-white text-sm px-1 cursor-pointer" aria-label="Đóng">✕</button>
        </div>
        <p class="text-slate-400 text-xs mt-1">Cụm rạp sẽ hiển thị suất chiếu theo thành phố bạn chọn.</p>
        <form method="POST" action="{{ route('portal.switch') }}" class="grid gap-2 mt-4">
            @csrf
            @foreach (($citiesList ?? collect(['TP. Hồ Chí Minh', 'Hà Nội', 'Đà Nẵng', 'Cần Thơ'])) as $c)
                <button type="submit" name="city" value="{{ $c }}" class="text-left px-3 py-2 rounded-lg text-sm transition-colors cursor-pointer {{ $selectedCity === $c ? 'bg-[#D92D43]/15 text-white font-semibold' : 'bg-[#1B1D27] text-slate-300 hover:bg-[#242733]' }}">
                    {{ $c }}
                </button>
            @endforeach
        </form>
    </div>
</div>

{{-- Member Profile Modal --}}
<div id="cgv-member-profile-modal" data-cgv-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-black/60 backdrop-blur-[2px]">
    <div data-cgv-backdrop class="absolute inset-0"></div>
    <div class="relative z-10 w-full max-w-md rounded-2xl bg-[#141620] text-white p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-2">
            <h3 class="text-lg font-bold">Hồ sơ hội viên</h3>
            <button type="button" onclick="window.cgvCloseModal('cgv-member-profile-modal')" class="text-slate-400 hover:text-white text-sm px-1 cursor-pointer" aria-label="Đóng">✕</button>
        </div>
        <p class="text-slate-400 text-xs mt-1">
            Mã thẻ: {{ $memberCard?->ma_the ?? 'CGV-HV-009182' }} · Hạng {{ $memberTier }} · {{ $memberPoints }} điểm tích lũy
        </p>
        <form method="POST" action="{{ route('tickets.profile') }}" class="space-y-3 mt-4">
            @csrf
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-300 block">Họ và tên</label>
                <input name="ho_ten" value="{{ $memberName }}" class="w-full h-10 px-3 rounded-lg bg-[#1B1D27] text-white text-sm outline-none" />
            </div>
            <div class="space-y-1.5">
                <label class="text-xs font-medium text-slate-300 block">Email</label>
                <input name="email" value="{{ $currentMember?->email ?? 'minhanh@gmail.com' }}" class="w-full h-10 px-3 rounded-lg bg-[#1B1D27] text-white text-sm outline-none" />
            </div>
            <div class="flex gap-2.5 pt-2">
                <button type="submit" class="flex-1 h-10 rounded-lg bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer">
                    Lưu thay đổi
                </button>
                <a href="{{ route('promotions.index') }}" class="inline-flex items-center justify-center px-4 h-10 rounded-lg bg-[#1B1D27] hover:bg-[#242733] text-slate-200 text-xs font-semibold">
                    Đặc quyền {{ $memberShortTier }}
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const nav = document.getElementById('cgv-customer-nav');
    const indicator = document.getElementById('cgv-customer-nav-indicator');
    const active = nav?.querySelector('[data-cgv-nav-active="1"]');
    if (!nav || !indicator || !active) return;

    const target = { left: active.offsetLeft, width: active.offsetWidth };
    const prevRaw = sessionStorage.getItem('cgv_nav_indicator');
    if (prevRaw) {
        try {
            const prev = JSON.parse(prevRaw);
            indicator.style.transition = 'none';
            indicator.style.left = prev.left + 'px';
            indicator.style.width = prev.width + 'px';
            indicator.classList.remove('opacity-0');
            indicator.getBoundingClientRect();
            indicator.style.transition = '';
        } catch (_) {}
    }

    requestAnimationFrame(() => {
        indicator.style.left = target.left + 'px';
        indicator.style.width = target.width + 'px';
        indicator.classList.remove('opacity-0');
    });

    sessionStorage.setItem('cgv_nav_indicator', JSON.stringify(target));
});
</script>
@endsection
