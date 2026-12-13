@extends('layouts.customer')

@section('title', 'Vé của tôi — CGV Cinemas')

@php
    $memberShort = collect(explode(' ', $customer->ho_ten))->slice(-2)->implode(' ');
    $tier = $card?->hang_the ?? 'Gold Member';
    $spend = (int) ($card?->tong_chi_tieu_nam ?? 8200000);
    $threshold = $tier === 'Member' ? 4000000 : (int) ($card?->nguong_vip ?? 10000000);
    $nextTierLabel = $tier === 'Member' ? 'Gold' : 'VIP';
    $vipPercent = min(100, (int) round(($spend / max(1, $threshold)) * 100));
    $remainingVip = max(0, $threshold - $spend);
@endphp

@section('content')
<div class="space-y-6">
    <div class="space-y-2">
        <span class="inline-flex rounded-full bg-[#1B1D27] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
            CGV MEMBERSHIP
        </span>
        <h1 class="text-2xl sm:text-[32px] font-bold tracking-tight text-white">Mọi trải nghiệm, trong tay bạn.</h1>
        <p class="text-xs text-slate-400">Chào {{ $memberShort }}, suất chiếu tiếp theo đang chờ bạn.</p>
    </div>

    {{-- Top Grid: Ticket Card + Gold Card --}}
    <div class="grid grid-cols-1 lg:grid-cols-[1.55fr_0.95fr] gap-5 items-start">
        <div class="space-y-3">
            <form method="GET" action="{{ route('tickets.index') }}" class="grid grid-cols-1 sm:grid-cols-[1.35fr_0.9fr] gap-3">
                <div class="relative">
                    <input name="q" value="{{ $ticketQuery }}" placeholder="Tìm mã đơn / tên phim..." class="w-full h-10 px-3.5 pr-9 bg-[#141620] text-white rounded-xl text-xs placeholder:text-slate-500 outline-none" />
                    <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white cursor-pointer">
                        <x-icon name="search" class="size-3.5" />
                    </button>
                </div>
                <select name="status" onchange="this.form.submit()" class="h-10 px-3 bg-[#141620] text-white rounded-xl text-xs outline-none cursor-pointer">
                    <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Trạng thái: Sắp chiếu &amp; Tất cả</option>
                    <option value="Sắp chiếu" {{ $statusFilter === 'Sắp chiếu' ? 'selected' : '' }}>Sắp chiếu</option>
                    <option value="Đã sử dụng" {{ $statusFilter === 'Đã sử dụng' ? 'selected' : '' }}>Đã sử dụng</option>
                    <option value="Đã hủy" {{ in_array($statusFilter, ['Đã hủy', 'Đã hoàn vé'], true) ? 'selected' : '' }}>Đã hoàn vé</option>
                </select>
            </form>

            @if ($activeTicket)
                @php
                    $suat = $activeTicket->suatChieu;
                    $phim = $suat?->phim;
                    $phong = $suat?->phongChieu;
                    $status = $activeTicket->display_status;
                    $isRefunded = in_array($status, ['Đã hủy', 'Đã hoàn vé'], true);
                    $badgeTone = $status === 'Sắp chiếu'
                        ? 'bg-[#EAF5EE] text-[#1F7A47]'
                        : ($isRefunded ? 'bg-[#FFF1F3] text-[#C6283B]' : 'bg-slate-100 text-slate-600');
                @endphp
                <div class="relative rounded-[20px] bg-[#FAF7F2] text-[#141620] p-6 sm:p-7 shadow-xl overflow-hidden flex flex-col sm:flex-row justify-between gap-6">
                    <div class="space-y-4 flex-1">
                        <span class="inline-flex rounded-full px-3 py-1 text-[10px] font-bold uppercase tracking-wider {{ $badgeTone }}">
                            {{ mb_strtoupper($status) }}
                        </span>

                        <div>
                            <h2 class="text-2xl sm:text-[26px] font-extrabold tracking-tight text-[#141620]">
                                {{ $phim?->ten_phim ?? 'Đơn bắp nước F&B' }}
                            </h2>
                            <p class="text-xs font-semibold text-slate-700 mt-1">{{ $phong?->rapChieu?->ten_rap ?? 'CGV Hùng Vương Plaza' }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $phong?->ten_phong ?? 'Phòng 03' }} · {{ $suat?->dinh_dang_chieu ?? 'IMAX 2D' }} · {{ $phim?->nhan_do_tuoi ?? 'C16' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-4 pt-1">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                    {{ $suat?->ngay_chieu?->format('d \\T\\H\\Á\\N\\G m') ?? '30 THÁNG 11' }}
                                </p>
                                <p class="text-xl font-extrabold text-[#141620] mt-0.5">{{ $suat?->bat_dau?->format('H:i') ?? '19:45' }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                    {{ $activeTicket->hang_ghe_label ?? 'GHẾ VIP' }}
                                </p>
                                <p class="text-xl font-extrabold text-[#141620] mt-0.5">{{ $activeTicket->ghe_tom_tat ?: '—' }}</p>
                            </div>
                        </div>

                        <div class="pt-3 space-y-1 text-xs">
                            <p class="font-medium text-slate-700">
                                {{ $activeTicket->combo_tom_tat ?? 'Không kèm combo' }}{{ $activeTicket->ma_fb_hien_thi ? ' · Phiếu F&B '.$activeTicket->ma_fb_hien_thi : '' }}
                            </p>
                            <p class="text-[11px] text-slate-400">
                                {{ $activeTicket->ma_don }} / Đã thanh toán {{ \App\Support\CgvFormat::vnd($activeTicket->tong_thanh_toan) }}
                            </p>
                        </div>
                    </div>

                    <div class="sm:pl-6 flex flex-col items-center justify-center shrink-0 text-center space-y-1.5">
                        <div class="rounded-lg bg-white p-2">
                            <x-qr-code :value="$activeTicket->ma_ve_hien_thi ?? $activeTicket->ma_don" :size="116" />
                        </div>
                        <p class="text-xs font-extrabold tracking-wider text-[#141620]">{{ $activeTicket->ma_ve_hien_thi ?? $activeTicket->ma_don }}</p>
                        <p class="text-[10px] text-slate-400">Vé điện tử QR</p>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <button type="button" onclick="window.print(); window.cgvToast(@js('Đang xuất vé PDF '.$activeTicket->ma_ve_hien_thi), 'success')" class="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold inline-flex items-center justify-center cursor-pointer">
                        Tải vé PDF
                        <x-icon name="download" class="size-3.5 ml-1.5" />
                    </button>
                    <button type="button" onclick="window.cgvOpenModal('cgv-qr-zoom-modal')" class="h-10 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-white text-xs font-semibold inline-flex items-center justify-center cursor-pointer">
                        <x-icon name="maximize-2" class="size-3.5 mr-1.5" />
                        Phóng to QR
                    </button>
                    <button type="button" onclick="window.cgvOpenSystemModal('cancel-confirm')" class="h-10 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-white text-xs font-semibold cursor-pointer">
                        Yêu cầu hoàn vé
                    </button>
                </div>
            @else
                <div class="rounded-[20px] bg-[#141620] p-8 text-center space-y-2">
                    <p class="text-sm font-semibold text-white">Không tìm thấy vé phù hợp bộ lọc.</p>
                    <p class="text-xs text-slate-400">Thử chọn trạng thái Tất cả hoặc xóa từ khóa tìm kiếm.</p>
                </div>
            @endif
        </div>

        {{-- Gold Card + Progress --}}
        <div class="space-y-4">
            <div class="cgv-gold-card rounded-[20px] p-6 text-[#18140B] shadow-xl flex flex-col justify-between min-h-[188px]">
                <div class="flex items-center justify-between">
                    <span class="text-xl font-extrabold tracking-tight">CGV</span>
                    <span class="text-[11px] font-bold tracking-[0.14em] uppercase opacity-80">{{ strtoupper($tier) }}</span>
                </div>
                <div class="my-3">
                    <p class="text-lg font-bold tracking-tight">{{ $customer->ho_ten }}</p>
                    <p class="text-[11px] font-semibold opacity-75">{{ $card?->ma_the }}</p>
                </div>
                <div class="flex items-baseline justify-between">
                    <span class="text-3xl font-extrabold tracking-tight tabular-nums">{{ number_format((int) ($card?->diem_tich_luy ?? 0), 0, ',', '.') }}</span>
                    <span class="text-[10px] font-bold tracking-[0.12em] uppercase opacity-80">ĐIỂM TÍCH LŨY</span>
                </div>
            </div>

            <div class="rounded-[18px] bg-[#141620] p-5 space-y-3">
                <h3 class="text-sm font-bold text-white">{{ $nextTierLabel }} đang ở rất gần</h3>
                <p class="text-[11px] text-slate-400">Chi tiêu năm 2026</p>
                <p class="text-sm font-bold text-white tabular-nums">
                    {{ number_format($spend, 0, ',', '.') }} / {{ number_format($threshold, 0, ',', '.') }} đ
                </p>
                <div class="h-2 w-full rounded-full bg-[#242733] overflow-hidden">
                    <div class="h-full rounded-full bg-[#D4A853]" style="width: {{ $vipPercent }}%"></div>
                </div>
                <p class="text-[11px] text-slate-400">
                    @if ($tier === 'VIP')
                        Bạn đã đạt hạng thành viên cao nhất (VIP).
                    @else
                        Còn {{ \App\Support\CgvFormat::vnd($remainingVip) }} để lên hạng {{ $nextTierLabel }}.
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- Bottom Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-[1.55fr_0.95fr] gap-5 items-start">
        <div class="rounded-[18px] bg-[#141620] p-5 space-y-3.5">
            <h3 class="text-base font-bold text-white">Lịch sử đặt vé</h3>
            <div class="divide-y divide-white/[0.05]">
                @forelse ($tickets as $t)
                    @php
                        $selected = $activeTicket && $t->ma_don === $activeTicket->ma_don;
                        $st = $t->display_status;
                        $isRefundedRow = in_array($st, ['Đã hủy', 'Đã hoàn vé'], true);
                    @endphp
                    <a href="{{ route('tickets.index', ['ticket' => $t->ma_don, 'q' => $ticketQuery, 'status' => $statusFilter]) }}" class="w-full text-left px-3 py-3 flex items-center justify-between gap-4 transition-colors rounded-lg {{ $selected ? 'bg-white/[0.06]' : 'hover:bg-white/[0.03]' }}">
                        <div>
                            <p class="text-sm font-bold text-white">{{ $t->suatChieu?->phim?->ten_phim ?? 'Đơn F&B' }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $t->ma_don }}</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-xs font-bold text-white tabular-nums">{{ \App\Support\CgvFormat::vnd($t->tong_thanh_toan) }}</span>
                            <span class="rounded-full px-3 py-1 text-[10px] font-bold min-w-[82px] text-center {{ $st === 'Sắp chiếu' ? 'bg-[#1A3326] text-emerald-400' : ($isRefundedRow ? 'bg-[#3A1A22] text-rose-400' : 'bg-[#242733] text-slate-300') }}">
                                {{ $st }}
                            </span>
                        </div>
                    </a>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">Chưa có lịch sử đặt vé phù hợp bộ lọc.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-[18px] bg-[#141620] p-5 space-y-4">
            <h3 class="text-base font-bold text-white">Hoạt động điểm gần đây</h3>
            <div class="space-y-3 text-xs">
                @foreach ($pointActivities->take(4) as $act)
                    <div class="flex items-start justify-between pb-2.5 last:pb-0">
                        <div>
                            <p class="text-slate-300">{{ $act->ngay_giao_dich }} · {{ $act->tieu_de }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">Hết hạn: {{ $act->het_han ?? '31/12/2027' }}</p>
                        </div>
                        <span class="font-bold tabular-nums {{ $act->diem_thay_doi > 0 ? 'text-emerald-400' : 'text-slate-400' }}">
                            {{ $act->diem_thay_doi > 0 ? '+'.$act->diem_thay_doi : $act->diem_thay_doi }} điểm
                        </span>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('promotions.redeem') }}" class="space-y-3">
                @csrf
                <select id="tickets-points-select" name="points_cost" class="w-full h-10 px-3 bg-[#1B1D27] text-white rounded-xl text-xs outline-none cursor-pointer">
                    <option value="500">Voucher 50.000 đ (500 điểm)</option>
                    <option value="1000">Voucher 100.000 đ (1.000 điểm)</option>
                </select>
                <button id="tickets-redeem-btn" type="submit" class="w-full h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer">
                    Đổi 500 điểm
                </button>
            </form>

            <div class="text-center">
                <button type="button" onclick="window.cgvOpenModal('cgv-member-profile-modal')" class="inline-flex items-center gap-1 text-xs text-slate-400 hover:text-white cursor-pointer">
                    Cập nhật hồ sơ hội viên
                    <x-icon name="arrow-right" class="size-3" />
                </button>
            </div>
        </div>
    </div>
</div>

@if ($activeTicket)
<div id="cgv-qr-zoom-modal" data-cgv-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-black/70 backdrop-blur-[2px]">
    <div data-cgv-backdrop class="absolute inset-0"></div>
    <div class="relative z-10 w-full max-w-sm rounded-2xl bg-[#141620] text-white p-6 text-center shadow-2xl">
        <button type="button" onclick="window.cgvCloseModal('cgv-qr-zoom-modal')" class="absolute top-4 right-4 text-slate-400 hover:text-white px-1 cursor-pointer" aria-label="Đóng">✕</button>
        <h3 class="text-base font-bold">{{ $activeTicket->suatChieu?->phim?->ten_phim ?? 'Đơn bắp nước F&B' }}</h3>
        <p class="text-slate-400 text-xs mt-1">Đưa mã QR này cho nhân viên soát vé tại {{ $activeTicket->suatChieu?->phongChieu?->ten_phong ?? 'Phòng 03' }}</p>
        <div class="mt-4 mx-auto rounded-2xl bg-white p-6 inline-flex flex-col items-center gap-2">
            <x-qr-code :value="$activeTicket->ma_ve_hien_thi ?? $activeTicket->ma_don" :size="200" />
            <span class="text-sm font-extrabold text-[#141620]">{{ $activeTicket->ma_ve_hien_thi ?? $activeTicket->ma_don }}</span>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    document.getElementById('tickets-points-select')?.addEventListener('change', (e) => {
        const btn = document.getElementById('tickets-redeem-btn');
        if (btn) btn.textContent = e.target.value === '1000' ? 'Đổi 1.000 điểm' : 'Đổi 500 điểm';
    });
</script>
@endpush
