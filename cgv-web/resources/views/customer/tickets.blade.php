@extends('layouts.customer')

@section('title', 'Vé của tôi — CGV Cinemas')

@php
    $memberShort = collect(explode(' ', $customer->ho_ten))->slice(-2)->implode(' ');
    $tier = $card?->hang_the ?? 'Member';
    $spend = (int) ($card?->tong_chi_tieu_nam ?? 0);
    $goldMin = (int) ($siteSettings['goldThreshold'] ?? 4000000);
    $vipMin = (int) ($siteSettings['vipThreshold'] ?? ($card?->nguong_vip ?? 10000000));
    $threshold = in_array($tier, ['Member', 'U22'], true) ? $goldMin : $vipMin;
    $nextTierLabel = in_array($tier, ['Member', 'U22'], true) ? 'Gold' : 'VIP';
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
            <form method="GET" action="{{ route('tickets.index') }}" class="grid grid-cols-1 sm:grid-cols-[1.35fr_0.9fr_auto] gap-3">
                <div class="relative">
                    <input name="q" value="{{ $ticketQuery }}" placeholder="Tìm mã đơn, mã hỗ trợ, phim hoặc rạp..." class="w-full h-10 px-3.5 pr-9 bg-[#141620] text-white rounded-xl text-xs placeholder:text-slate-500 outline-none" />
                    <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white cursor-pointer">
                        <x-icon name="search" class="size-3.5" />
                    </button>
                </div>
                <select name="status" onchange="this.form.submit()" class="h-10 px-3 bg-[#141620] text-white rounded-xl text-xs outline-none cursor-pointer">
                    <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Tất cả trạng thái</option>
                    <option value="UPCOMING" {{ $statusFilter === 'UPCOMING' ? 'selected' : '' }}>Vé sắp chiếu</option>
                    <option value="Sắp chiếu" {{ $statusFilter === 'Sắp chiếu' ? 'selected' : '' }}>Sắp chiếu</option>
                    <option value="Chờ thanh toán" {{ $statusFilter === 'Chờ thanh toán' ? 'selected' : '' }}>Chờ thanh toán</option>
                    <option value="Chờ xác nhận cổng" {{ $statusFilter === 'Chờ xác nhận cổng' ? 'selected' : '' }}>Chờ xác nhận cổng</option>
                    <option value="Đã sử dụng" {{ $statusFilter === 'Đã sử dụng' ? 'selected' : '' }}>Đã sử dụng</option>
                    <option value="Đã hủy" {{ in_array($statusFilter, ['Đã hủy', 'Đã hoàn vé'], true) ? 'selected' : '' }}>Đã hủy / Hoàn vé</option>
                    <option value="Hết hạn" {{ $statusFilter === 'Hết hạn' ? 'selected' : '' }}>Hết hạn giữ ghế</option>
                </select>
                @if ($ticketQuery !== '' || $statusFilter !== 'ALL')
                    <a href="{{ route('tickets.index') }}" class="h-10 px-3.5 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-xs font-semibold text-slate-300 inline-flex items-center justify-center">
                        Xóa lọc
                    </a>
                @endif
            </form>

            @if ($activeTicket)
                @php
                    $suat = $activeTicket->suatChieu;
                    $phim = $suat?->phim;
                    $phong = $suat?->phongChieu;
                    $status = $activeTicket->display_status;
                    $isPendingPayment = $status === 'Chờ thanh toán';
                    $isPendingGateway = $status === 'Chờ xác nhận cổng';
                    $isNoQr = in_array($status, ['Chờ thanh toán', 'Chờ xác nhận cổng', 'Đã hủy', 'Đã hoàn vé', 'Hết hạn'], true);
                    $seatTickets = $activeTicket->ves->sortBy(fn ($v) => ($v->ghe?->hang_ghe ?? '').str_pad((string) ($v->ghe?->so_thu_tu ?? 0), 2, '0', STR_PAD_LEFT))->values();
                    $qrItems = $seatTickets->map(function ($v, $idx) use ($activeTicket) {
                        $seatCode = trim(($v->ghe?->hang_ghe ?? '').($v->ghe?->so_thu_tu ?? ''));
                        $qrCode = $v->ma_qr ?: (($activeTicket->ma_ve_hien_thi ?? $activeTicket->ma_don).($seatCode !== '' ? '-'.$seatCode : '-'.($idx + 1)));

                        return [
                            'index' => $idx,
                            'seatCode' => $seatCode !== '' ? $seatCode : 'Ghế '.($idx + 1),
                            'qrCode' => $qrCode,
                            'isUsed' => $v->trang_thai === 'Đã sử dụng',
                            'svg' => \App\Support\CgvFormat::qrSvg($qrCode, 116),
                            'zoomSvg' => \App\Support\CgvFormat::qrSvg($qrCode, 200),
                        ];
                    })->values();
                    if ($qrItems->isEmpty() && ! $isNoQr) {
                        $fallbackQr = $activeTicket->ma_ve_hien_thi ?? $activeTicket->ma_don;
                        $qrItems = collect([[
                            'index' => 0,
                            'seatCode' => $activeTicket->ghe_tom_tat ?: 'Đơn vé',
                            'qrCode' => $fallbackQr,
                            'isUsed' => $status === 'Đã sử dụng',
                            'svg' => \App\Support\CgvFormat::qrSvg($fallbackQr, 116),
                            'zoomSvg' => \App\Support\CgvFormat::qrSvg($fallbackQr, 200),
                        ]]);
                    }
                    $activeQrIndex = 0;
                    if ($selectedQr !== '' && $qrItems->isNotEmpty()) {
                        $matchedIdx = $qrItems->search(fn ($item) => strcasecmp($item['qrCode'], $selectedQr) === 0 || strcasecmp($item['seatCode'], $selectedQr) === 0);
                        if ($matchedIdx !== false) {
                            $activeQrIndex = (int) $matchedIdx;
                        }
                    }
                    $activeQrItem = $qrItems->get($activeQrIndex);
                    $badgeTone = match ($status) {
                        'Sắp chiếu' => 'bg-[#EAF5EE] text-[#1F7A47]',
                        'Chờ thanh toán' => 'bg-amber-100 text-amber-800',
                        'Chờ xác nhận cổng' => 'bg-sky-100 text-sky-800',
                        'Đã hủy', 'Đã hoàn vé', 'Hết hạn' => 'bg-[#FFF1F3] text-[#C6283B]',
                        default => 'bg-slate-100 text-slate-600',
                    };
                @endphp
                <div class="relative rounded-[20px] bg-[#FAF7F2] text-[#141620] p-6 sm:p-7 shadow-xl overflow-hidden space-y-5">
                    <div class="flex flex-col sm:flex-row justify-between gap-6">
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
                                    {{ $phong?->ten_phong ?? 'Phòng 03' }} · {{ $suat?->dinh_dang_chieu ?? 'IMAX 2D' }} · {{ $phim?->nhan_do_tuoi ?? 'T16' }}
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 pt-1">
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

                            <div class="pt-3 space-y-1.5 text-xs">
                                <p class="font-medium text-slate-700">
                                    {{ $activeTicket->combo_tom_tat ?? 'Không kèm combo' }}{{ $activeTicket->ma_fb_hien_thi ? ' · Phiếu F&B '.$activeTicket->ma_fb_hien_thi : '' }}
                                </p>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                                    <span>Vé: <strong class="text-slate-800">{{ \App\Support\CgvFormat::vnd($activeTicket->tong_tien_ve) }}</strong></span>
                                    <span>Combo: <strong class="text-slate-800">{{ \App\Support\CgvFormat::vnd($activeTicket->tong_tien_combo) }}</strong></span>
                                    <span>Giảm giá: <strong class="text-emerald-700">-{{ \App\Support\CgvFormat::vnd($activeTicket->tien_giam_gia) }}</strong></span>
                                </div>
                                <p class="text-[11px] text-slate-500">
                                    {{ $activeTicket->ma_don }} · Tổng đã thanh toán <strong class="text-[#141620]">{{ \App\Support\CgvFormat::vnd($activeTicket->tong_thanh_toan) }}</strong>
                                    @if ((int) $activeTicket->so_tien_da_hoan > 0)
                                        · <span class="font-bold text-[#C6283B]">Đã hoàn {{ \App\Support\CgvFormat::vnd($activeTicket->so_tien_da_hoan) }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="sm:pl-6 flex flex-col items-center justify-center shrink-0 text-center space-y-2 max-w-[230px]">
                            @if ($isNoQr)
                                <div id="ticket-no-qr-notice" class="rounded-xl border p-3.5 text-left space-y-2 {{ $isPendingGateway ? 'bg-sky-50 border-sky-200 text-sky-900' : ($isPendingPayment ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-rose-50 border-rose-200 text-rose-900') }}">
                                    <p class="text-[11px] font-extrabold uppercase tracking-wider">
                                        {{ $isPendingPayment ? 'Chờ thanh toán · Chưa có QR' : ($isPendingGateway ? 'Chờ đối soát cổng · Chưa có QR' : $status.' · Không có QR') }}
                                    </p>
                                    <p class="text-[11px] leading-relaxed">
                                        @if ($isPendingPayment)
                                            Hệ thống chưa xuất mã QR vì đơn đang chờ bạn hoàn tất thanh toán (giữ chỗ tới {{ $activeTicket->han_giu_cho?->format('H:i') ?? 'hết hạn' }}).
                                        @elseif ($isPendingGateway)
                                            Chưa phát hành QR vì giao dịch đang chờ cổng xác nhận kết quả (Mã tra cứu: <strong>{{ $activeTicket->ma_tra_cuu_cong ?? 'Đang đối soát' }}</strong>). Ghế của bạn vẫn được giữ.
                                        @else
                                            Đơn ở trạng thái «{{ $status }}» nên không còn mã QR hiệu lực để vào phòng chiếu.
                                        @endif
                                    </p>
                                    @if ($isPendingPayment && $activeTicket->ma_suat)
                                        <a href="{{ route('booking.payment', $activeTicket->ma_suat) }}" class="inline-flex h-8 px-3 rounded-lg bg-[#D92D43] hover:bg-[#be2438] text-white text-[11px] font-bold items-center">
                                            Tiếp tục thanh toán
                                        </a>
                                    @elseif ($isPendingGateway)
                                        <a href="{{ route('gateway.result', $activeTicket->ma_don) }}" class="inline-flex h-8 px-3 rounded-lg bg-[#141620] hover:bg-slate-800 text-white text-[11px] font-bold items-center">
                                            Kiểm tra đối soát
                                        </a>
                                    @endif
                                </div>
                            @elseif ($activeQrItem)
                                <div id="active-qr-showcase" class="flex flex-col items-center space-y-1.5">
                                    <div id="active-qr-svg-box" class="rounded-lg bg-white p-2 border border-slate-200">
                                        {!! $activeQrItem['svg'] !!}
                                    </div>
                                    <p id="active-qr-seat-label" class="text-[11px] font-bold text-[#D92D43]">Ghế {{ $activeQrItem['seatCode'] }}</p>
                                    <p id="active-qr-code-text" class="text-xs font-extrabold tracking-wider text-[#141620]">{{ $activeQrItem['qrCode'] }}</p>
                                    <p class="text-[10px] text-slate-400">Mã đơn / Vé điện tử</p>
                                </div>
                                @if ($qrItems->count() > 1)
                                    <div id="qr-seat-switcher" class="flex flex-wrap items-center justify-center gap-1 pt-1">
                                        @foreach ($qrItems as $idx => $item)
                                            <a
                                                href="{{ route('tickets.index', ['ticket' => $activeTicket->ma_don, 'q' => $ticketQuery, 'status' => $statusFilter, 'qr' => $item['qrCode']]) }}"
                                                data-qr-switch-index="{{ $idx }}"
                                                onclick="if (window.cgvSelectTicketQr) { event.preventDefault(); window.cgvSelectTicketQr({{ $idx }}); }"
                                                class="px-2 py-1 rounded-lg text-[10px] font-bold transition-colors border {{ $idx === $activeQrIndex ? 'bg-[#141620] text-white border-[#141620]' : 'bg-white text-slate-700 border-slate-300 hover:border-slate-500' }}"
                                            >
                                                Ghế {{ $item['seatCode'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>

                    {{-- VE01 & LS02: Mỗi ghế có vé QR riêng (ẩn khi đơn chưa thanh toán / chờ đối soát) --}}
                    @if (! $isNoQr && $qrItems->isNotEmpty())
                        <div id="per-seat-qr-grid" class="pt-4 border-t border-slate-200 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    Vé điện tử QR từng ghế ({{ $qrItems->count() }} vé)
                                </p>
                                <span class="text-[11px] text-slate-500">Bấm chọn ghế để chuyển đổi QR</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($qrItems as $idx => $item)
                                    <div
                                        data-seat-qr-card="{{ $item['qrCode'] }}"
                                        data-qr-switch-index="{{ $idx }}"
                                        onclick="window.cgvSelectTicketQr && window.cgvSelectTicketQr({{ $idx }})"
                                        class="rounded-xl bg-white border p-3 flex items-center gap-3 cursor-pointer transition-colors {{ $idx === $activeQrIndex ? 'border-[#D92D43] ring-1 ring-[#D92D43]/40' : 'border-slate-200 hover:border-slate-400' }}"
                                    >
                                        <div class="shrink-0 rounded-lg bg-slate-50 p-1.5 border border-slate-100">
                                            <x-qr-code :value="$item['qrCode']" :size="72" />
                                        </div>
                                        <div class="min-w-0 space-y-0.5 text-[11px] text-slate-600">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-extrabold text-xs text-[#141620]">Ghế {{ $item['seatCode'] }}</span>
                                                <span class="rounded-full px-2 py-0.5 text-[9px] font-bold {{ $item['isUsed'] ? 'bg-slate-200 text-slate-700' : 'bg-[#EAF5EE] text-[#1F7A47]' }}">
                                                    {{ $item['isUsed'] ? 'Đã sử dụng' : 'Chưa sử dụng' }}
                                                </span>
                                            </div>
                                            <p class="font-bold text-[#141620] truncate">{{ $phim?->ten_phim }}</p>
                                            <p class="truncate">{{ $phong?->rapChieu?->ten_rap }} · {{ $phong?->ten_phong }}</p>
                                            <p class="truncate">{{ $suat?->bat_dau?->format('H:i') }} · {{ $suat?->ngay_chieu?->format('d/m/Y') }}</p>
                                            <p class="font-bold text-[#D92D43] tracking-wider">{{ $item['qrCode'] }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- VE02 & VE04 & LS03: Email xác nhận + Điều kiện hoàn & Theo dõi yêu cầu hỗ trợ --}}
                    <div class="pt-4 border-t border-slate-200 grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        <div class="rounded-xl bg-white border border-slate-200 p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#141620]">Email xác nhận mua vé</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $activeTicket->email_gui_trang_thai === 'Đã gửi' ? 'bg-[#EAF5EE] text-[#1F7A47]' : 'bg-[#FFF1F3] text-[#C6283B]' }}">
                                    {{ $activeTicket->email_gui_trang_thai ?? 'Chưa gửi' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500">
                                Địa chỉ: <strong class="text-slate-700">{{ $activeTicket->email_nhan_ve ?? $customer->email }}</strong>
                                @if ($activeTicket->email_gui_loi)
                                    <br /><span class="text-[#C6283B]">Lỗi: {{ $activeTicket->email_gui_loi }}</span>
                                @endif
                            </p>
                            @if ($activeTicket->trang_thai === 'Đã thanh toán')
                                <form method="POST" action="{{ route('tickets.resend_email', $activeTicket->ma_don) }}">
                                    @csrf
                                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#141620] hover:bg-slate-800 text-white text-[11px] font-semibold cursor-pointer">
                                        Gửi lại email xác nhận
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div id="ticket-support-policy" class="rounded-xl bg-white border border-slate-200 p-3.5 space-y-2.5">
                            <p class="font-bold text-[#141620]">Hỗ trợ, hủy &amp; theo dõi yêu cầu (Đơn {{ $activeTicket->ma_don }})</p>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                Điều kiện hoàn vé: chưa qua cổng soát QR và gửi trước giờ chiếu tối thiểu <strong>{{ $minRefundHours ?? 2 }} giờ</strong> (phí 0 đ). Hotline hỗ trợ: 1900 6017.
                            </p>

                            @if ($activeTicket->ma_yeu_cau || $activeTicket->yeu_cau_ho_tro)
                                <div id="support-tracking-box" class="rounded-lg bg-slate-50 border border-slate-200 p-2.5 space-y-1 text-[11px]">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-bold text-[#141620]">Mã theo dõi: <span class="text-[#D92D43]">{{ $activeTicket->ma_yeu_cau ?? ('HT-'.$activeTicket->ma_don) }}</span></span>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ ($activeTicket->trang_thai_ho_tro ?? '') === 'Đã hoàn tiền' || ($activeTicket->trang_thai_ho_tro ?? '') === 'Đã giải quyết' ? 'bg-[#EAF5EE] text-[#1F7A47]' : (($activeTicket->trang_thai_ho_tro ?? '') === 'Từ chối' ? 'bg-[#FFF1F3] text-[#C6283B]' : 'bg-amber-100 text-amber-800') }}">
                                            {{ $activeTicket->trang_thai_ho_tro ?? 'Đang chờ xử lý' }}
                                        </span>
                                    </div>
                                    <p class="text-slate-600">Lý do đã gửi: <strong>{{ $activeTicket->yeu_cau_ho_tro }}</strong></p>
                                    @if ($activeTicket->phan_hoi_ho_tro)
                                        <p class="text-slate-700">Phản hồi CGV: <strong>{{ $activeTicket->phan_hoi_ho_tro }}</strong></p>
                                    @endif
                                    @if ((int) $activeTicket->so_tien_da_hoan > 0)
                                        <p class="font-bold text-[#1F7A47]">Số tiền đã hoàn: {{ \App\Support\CgvFormat::vnd($activeTicket->so_tien_da_hoan) }}</p>
                                    @endif
                                </div>
                            @endif

                            @if (! $activeTicket->ma_yeu_cau && ! $activeTicket->yeu_cau_ho_tro && in_array($activeTicket->trang_thai, ['Đã thanh toán', 'Chờ cổng thanh toán', 'Chờ thanh toán'], true))
                                <form method="POST" action="{{ route('tickets.support', $activeTicket->ma_don) }}" class="space-y-2">
                                    @csrf
                                    <select name="support_reason" required class="w-full h-8 px-2.5 rounded-lg bg-slate-100 text-[11px] text-[#141620] outline-none">
                                        @foreach ($supportReasons ?? ['Hủy vé và hoàn tiền trước giờ chiếu', 'Bị trừ tiền nhưng chưa nhận được vé', 'Chưa nhận được email xác nhận vé', 'Sự cố ghế / phòng chiếu / lịch chiếu', 'Khác'] as $reasonOpt)
                                            <option value="{{ $reasonOpt }}">{{ $reasonOpt }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex flex-col sm:flex-row gap-2">
                                        <input name="support_note" placeholder="Mô tả chi tiết (không bắt buộc)..." class="flex-1 min-w-0 h-8 px-2.5 rounded-lg bg-slate-100 text-[11px] text-[#141620] outline-none" />
                                        <button type="submit" class="h-8 px-3 rounded-lg bg-[#D92D43] hover:bg-[#be2438] text-white text-[11px] font-semibold shrink-0 cursor-pointer">
                                            Gửi yêu cầu
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3">
                    <button type="button" {{ $isNoQr ? 'disabled' : '' }} onclick="window.print(); window.cgvToast(@js('Đang xuất vé PDF '.($activeTicket->ma_ve_hien_thi ?? $activeTicket->ma_don)), 'success')" class="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] disabled:opacity-45 text-white text-xs font-semibold inline-flex items-center justify-center cursor-pointer">
                        Tải vé PDF
                        <x-icon name="download" class="size-3.5 ml-1.5" />
                    </button>
                    <button type="button" {{ $isNoQr ? 'disabled' : '' }} onclick="window.cgvOpenModal('cgv-qr-zoom-modal')" class="h-10 rounded-xl bg-[#1B1D27] hover:bg-[#242733] disabled:opacity-45 text-white text-xs font-semibold inline-flex items-center justify-center cursor-pointer">
                        <x-icon name="maximize-2" class="size-3.5 mr-1.5" />
                        Phóng to QR
                    </button>
                    <a href="#ticket-support-policy" class="h-10 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-white text-xs font-semibold inline-flex items-center justify-center">
                        Theo dõi hỗ trợ
                    </a>
                </div>
            @else
                <div class="rounded-[20px] bg-[#141620] p-7 text-center space-y-3 border border-white/[0.05]">
                    <p class="text-sm font-bold text-white">Không tìm thấy vé phù hợp hoặc bạn chưa có vé nào</p>
                    <p class="text-xs text-slate-400">Hãy thử chọn trạng thái Tất cả, xóa từ khóa tìm kiếm hoặc đặt suất chiếu mới.</p>
                    <a href="{{ route('home') }}" class="inline-flex items-center justify-center h-9 px-4 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold">
                        Khám phá phim ngay
                    </a>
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

    {{-- Bottom Row: LS01 Chia Vé sắp chiếu & Lịch sử --}}
    <div class="grid grid-cols-1 lg:grid-cols-[1.55fr_0.95fr] gap-5 items-start">
        <div class="space-y-4">
            @php
                $ticketSections = [
                    [
                        'id' => 'tickets-upcoming-list',
                        'title' => 'Vé sắp chiếu & Đơn đang xử lý',
                        'empty' => 'Không có vé sắp chiếu hoặc đơn đang chờ thanh toán phù hợp bộ lọc.',
                        'items' => $upcomingTickets ?? $tickets->filter(fn ($item) => in_array($item->display_status, ['Sắp chiếu', 'Chờ thanh toán', 'Chờ xác nhận cổng'], true)),
                    ],
                    [
                        'id' => 'tickets-history-list',
                        'title' => 'Lịch sử đặt vé',
                        'empty' => 'Chưa có vé nào trong lịch sử đã sử dụng hoặc đã hủy.',
                        'items' => $historyTickets ?? $tickets->filter(fn ($item) => in_array($item->display_status, ['Đã sử dụng', 'Đã hủy', 'Đã hoàn vé', 'Hết hạn'], true)),
                    ],
                ];
            @endphp

            @foreach ($ticketSections as $section)
                <div id="{{ $section['id'] }}" class="rounded-[18px] bg-[#141620] p-5 space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-base font-bold text-white">{{ $section['title'] }}</h3>
                        <span class="text-[11px] font-semibold text-slate-400">{{ $section['items']->count() }} đơn</span>
                    </div>

                    @if ($section['items']->isEmpty())
                        <p class="text-xs text-slate-500 py-2">{{ $section['empty'] }}</p>
                    @else
                        <div class="divide-y divide-white/[0.05]">
                            @foreach ($section['items'] as $t)
                                @php
                                    $selected = $activeTicket && $t->ma_don === $activeTicket->ma_don;
                                    $st = $t->display_status;
                                    $suatT = $t->suatChieu;
                                    $rapT = $suatT?->phongChieu?->rapChieu?->ten_rap ?? 'CGV Cinemas';
                                    $seatCount = $t->ves->count() ?: ($t->ghe_tom_tat ? count(array_filter(explode(',', $t->ghe_tom_tat))) : 0);
                                    $seatLabel = $seatCount > 0 ? "{$seatCount} ghế ({$t->ghe_tom_tat})" : 'Đơn F&B';
                                    $stBadgeClass = match ($st) {
                                        'Sắp chiếu' => 'bg-[#1A3326] text-emerald-400',
                                        'Chờ thanh toán' => 'bg-amber-500/20 text-amber-300',
                                        'Chờ xác nhận cổng' => 'bg-sky-500/20 text-sky-300',
                                        'Đã hủy', 'Đã hoàn vé', 'Hết hạn' => 'bg-[#3A1A22] text-rose-400',
                                        default => 'bg-[#242733] text-slate-300',
                                    };
                                    $stBadgeText = match ($st) {
                                        'Chờ thanh toán' => 'Chờ thanh toán · Chưa có QR',
                                        'Chờ xác nhận cổng' => 'Chờ đối soát cổng · Chưa có QR',
                                        default => $st,
                                    };
                                @endphp
                                <a href="{{ route('tickets.index', ['ticket' => $t->ma_don, 'q' => $ticketQuery, 'status' => $statusFilter]) }}" class="w-full text-left px-3 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors rounded-lg {{ $selected ? 'bg-white/[0.06]' : 'hover:bg-white/[0.03]' }}">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-bold text-white truncate">{{ $suatT?->phim?->ten_phim ?? 'Đơn F&B' }}</p>
                                            <span class="text-[11px] text-slate-400">{{ $t->ma_don }}</span>
                                        </div>
                                        <p class="text-[11px] text-slate-300 truncate">
                                            {{ $rapT }} · {{ $suatT?->ngay_chieu?->format('d/m/Y') ?? '—' }} · {{ $suatT?->bat_dau?->format('H:i') ?? '—' }} · {{ $seatLabel }}
                                        </p>
                                        @if ($t->ma_yeu_cau)
                                            <p class="text-[11px] text-amber-300">
                                                Hỗ trợ {{ $t->ma_yeu_cau }} · {{ $t->trang_thai_ho_tro ?? 'Đang chờ xử lý' }}
                                                @if ((int) $t->so_tien_da_hoan > 0)
                                                    · Hoàn {{ \App\Support\CgvFormat::vnd($t->so_tien_da_hoan) }}
                                                @endif
                                            </p>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <span class="text-xs font-bold text-white tabular-nums">{{ \App\Support\CgvFormat::vnd($t->tong_thanh_toan) }}</span>
                                        <span class="rounded-full px-3 py-1 text-[10px] font-bold text-center {{ $stBadgeClass }}">
                                            {{ $stBadgeText }}
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="rounded-[18px] bg-[#141620] p-5 space-y-4">
            <h3 class="text-base font-bold text-white">Hoạt động điểm gần đây</h3>
            <div class="space-y-3 text-xs max-h-56 overflow-y-auto pr-1">
                @foreach ($pointActivities->take(10) as $act)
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

            {{-- HV01: Cập nhật hồ sơ & xác thực email mới trực tiếp --}}
            <div id="member-profile-card" class="pt-3 border-t border-white/[0.06] space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-bold text-white">Hồ sơ hội viên</h4>
                    <span class="text-[11px] text-slate-400">{{ $customer->email }}</span>
                </div>

                @if (! empty($customer->pending_email))
                    <div id="pending-email-verification-box" class="rounded-xl bg-amber-500/10 border border-amber-500/30 p-3 space-y-2 text-xs">
                        <p class="font-semibold text-amber-300">Đang chờ xác thực email mới: {{ $customer->pending_email }}</p>
                        <form method="POST" action="{{ route('tickets.profile.verify_email') }}" class="flex gap-2">
                            @csrf
                            <input name="otp" placeholder="Mã OTP 6 số..." maxlength="6" class="flex-1 h-8 px-2.5 rounded-lg bg-[#1B1D27] text-white text-xs outline-none" />
                            <button type="submit" class="h-8 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold cursor-pointer">Xác nhận OTP</button>
                        </form>
                        <div class="flex items-center justify-between text-[11px]">
                            <form method="POST" action="{{ route('tickets.profile.resend_email_otp') }}">
                                @csrf
                                <button type="submit" class="text-slate-300 hover:text-white underline cursor-pointer">Gửi lại mã OTP</button>
                            </form>
                            <form method="POST" action="{{ route('tickets.profile.cancel_email') }}">
                                @csrf
                                <button type="submit" class="text-rose-400 hover:text-rose-300 cursor-pointer">Hủy đổi email</button>
                            </form>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('tickets.profile') }}" class="space-y-2 text-xs">
                    @csrf
                    <input name="ho_ten" value="{{ $customer->ho_ten }}" placeholder="Họ và tên" class="w-full h-9 px-3 rounded-lg bg-[#1B1D27] text-white outline-none" />
                    <input name="so_dien_thoai" value="{{ $customer->so_dien_thoai }}" placeholder="Số điện thoại" class="w-full h-9 px-3 rounded-lg bg-[#1B1D27] text-white outline-none" />
                    <input name="email" value="{{ $customer->email }}" placeholder="Email mới (yêu cầu OTP xác thực)" class="w-full h-9 px-3 rounded-lg bg-[#1B1D27] text-white outline-none" />
                    <button type="submit" class="w-full h-9 rounded-lg bg-[#1B1D27] hover:bg-[#242733] border border-white/10 text-white font-semibold cursor-pointer">
                        Cập nhật hồ sơ &amp; Email
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@if ($activeTicket && ! ($isNoQr ?? false) && ! empty($activeQrItem))
<div id="cgv-qr-zoom-modal" data-cgv-modal class="hidden fixed inset-0 z-50 items-center justify-center p-4 bg-black/70 backdrop-blur-[2px]">
    <div data-cgv-backdrop class="absolute inset-0"></div>
    <div class="relative z-10 w-full max-w-sm max-h-[90vh] overflow-y-auto rounded-2xl bg-[#141620] text-white p-6 text-center shadow-2xl space-y-3">
        <button type="button" onclick="window.cgvCloseModal('cgv-qr-zoom-modal')" class="absolute top-4 right-4 text-slate-400 hover:text-white px-1 cursor-pointer" aria-label="Đóng">✕</button>
        <div>
            <h3 class="text-base font-bold">{{ $activeTicket->suatChieu?->phim?->ten_phim ?? 'Đơn bắp nước F&B' }}</h3>
            <p class="text-slate-400 text-xs mt-1">Đưa mã QR này cho nhân viên soát vé tại {{ $activeTicket->suatChieu?->phongChieu?->ten_phong ?? 'Phòng 03' }}</p>
        </div>
        <div class="mx-auto rounded-2xl bg-white p-6 inline-flex flex-col items-center gap-2">
            <div id="zoom-qr-svg-box">{!! $activeQrItem['zoomSvg'] !!}</div>
            <span id="zoom-qr-seat-label" class="text-xs font-bold text-[#D92D43]">Ghế {{ $activeQrItem['seatCode'] }}</span>
            <span id="zoom-qr-code-text" class="text-sm font-extrabold text-[#141620]">{{ $activeQrItem['qrCode'] }}</span>
        </div>
        @if (($qrItems ?? collect())->count() > 1)
            <div class="flex items-center justify-center gap-2">
                @foreach ($qrItems as $idx => $item)
                    <button type="button" data-zoom-qr-switch="{{ $idx }}" onclick="window.cgvSelectTicketQr && window.cgvSelectTicketQr({{ $idx }})" class="px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer {{ $idx === $activeQrIndex ? 'bg-[#D92D43] text-white' : 'bg-[#1B1D27] text-slate-300 hover:text-white' }}">
                        Ghế {{ $item['seatCode'] }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>
</div>
<script>
    (function () {
        const qrItems = @json($qrItems->values());
        window.cgvSelectTicketQr = function (index) {
            const item = qrItems[index];
            if (!item) return;

            const svgBox = document.getElementById('active-qr-svg-box');
            const seatLabel = document.getElementById('active-qr-seat-label');
            const codeText = document.getElementById('active-qr-code-text');
            if (svgBox) svgBox.innerHTML = item.svg;
            if (seatLabel) seatLabel.textContent = 'Ghế ' + item.seatCode;
            if (codeText) codeText.textContent = item.qrCode;

            const zoomSvg = document.getElementById('zoom-qr-svg-box');
            const zoomSeat = document.getElementById('zoom-qr-seat-label');
            const zoomCode = document.getElementById('zoom-qr-code-text');
            if (zoomSvg) zoomSvg.innerHTML = item.zoomSvg;
            if (zoomSeat) zoomSeat.textContent = 'Ghế ' + item.seatCode;
            if (zoomCode) zoomCode.textContent = item.qrCode;

            document.querySelectorAll('[data-qr-switch-index]').forEach((el) => {
                const isBtn = el.tagName === 'A';
                const active = Number(el.getAttribute('data-qr-switch-index')) === index;
                if (isBtn) {
                    el.className = 'px-2 py-1 rounded-lg text-[10px] font-bold transition-colors border ' +
                        (active ? 'bg-[#141620] text-white border-[#141620]' : 'bg-white text-slate-700 border-slate-300 hover:border-slate-500');
                } else {
                    el.className = 'rounded-xl bg-white border p-3 flex items-center gap-3 cursor-pointer transition-colors ' +
                        (active ? 'border-[#D92D43] ring-1 ring-[#D92D43]/40' : 'border-slate-200 hover:border-slate-400');
                }
            });

            document.querySelectorAll('[data-zoom-qr-switch]').forEach((el) => {
                const active = Number(el.getAttribute('data-zoom-qr-switch')) === index;
                el.className = 'px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer ' +
                    (active ? 'bg-[#D92D43] text-white' : 'bg-[#1B1D27] text-slate-300 hover:text-white');
            });
        };
    })();
</script>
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
