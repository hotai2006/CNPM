@extends('layouts.customer')

@section('title', 'Chọn ghế & combo — CGV Cinemas')

@php
    $room = $showtime->phongChieu;
    $letters = str_split(substr('ABCDEFGHIJ', 0, $room?->so_hang ?? 5));
    $cols = range(1, $room?->so_cot ?? 8);
    // Để giữ bố cục lưới phòng đẹp trên màn hình, dùng đúng cấu trúc hàng/cột của phòng (P03 10x12 hoặc mặc định)
    $selectedSeats = $draft['selectedSeats'] ?? [];
@endphp

@section('content')
<div class="space-y-6">
    <x-booking-steps-header title="Chọn chỗ ngồi yêu thích" :initialSeconds="($siteSettings['holdMinutes'] ?? 10) * 60" :currentStep="2" />

    @if (!($siteSettings['onlineBookingEnabled'] ?? true))
        <div class="rounded-2xl bg-amber-500/15 px-5 py-3 text-xs text-amber-200 font-medium">
            Đặt vé trực tuyến hiện đang tạm bảo trì theo cấu hình quản trị. Bạn vẫn có thể xem sơ đồ ghế, hoặc đặt vé trực tiếp tại quầy rạp.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[1.6fr_0.9fr] gap-6 items-start">
        <div class="space-y-5">
            {{-- Seat Map Panel --}}
            <div class="rounded-[18px] bg-[#141620] p-5 sm:p-6 space-y-6">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-white">{{ $room?->ten_phong }} · {{ $showtime->dinh_dang_chieu }}</span>
                    <span class="text-slate-400">{{ $showtime->bat_dau->format('H:i') }} · {{ $showtime->ngay_chieu->format('d/m/Y') }}</span>
                </div>

                <div class="space-y-1.5 text-center px-6">
                    <div class="h-[3px] w-full rounded-full bg-gradient-to-r from-transparent via-slate-400/60 to-transparent"></div>
                    <p class="text-[10px] font-semibold tracking-[0.25em] text-slate-500 uppercase">MÀN HÌNH</p>
                </div>

                <div class="space-y-2 overflow-x-auto pb-1">
                    @foreach ($letters as $row)
                        <div class="flex items-center justify-center gap-2 min-w-[540px]">
                            <span class="w-5 text-[11px] font-bold text-slate-500 text-center">{{ $row }}</span>
                            <div class="grid gap-1.5 flex-1 max-w-[600px]" style="grid-template-columns: repeat({{ count($cols) }}, minmax(0, 1fr));">
                                @foreach ($cols as $col)
                                    @php
                                        $code = $row.$col;
                                        $info = $seatInventory[$code] ?? ['type' => 'Thường', 'status' => 'Trống', 'roomMaintenance' => false];
                                        $isUnavailable = $info['status'] !== 'Trống' || $info['roomMaintenance'];
                                        $isSelected = in_array($code, $selectedSeats, true) && !$isUnavailable;
                                        $seatType = $info['type'];
                                        $baseClass = $isUnavailable
                                            ? 'bg-[#181A24] text-slate-600 cursor-not-allowed'
                                            : ($isSelected
                                                ? 'bg-[#D92D43] text-white shadow-md shadow-[#D92D43]/30 cursor-pointer'
                                                : ($seatType === 'VIP'
                                                    ? 'bg-[#2C2419] text-[#E8C57B] hover:bg-[#3A2F20] cursor-pointer'
                                                    : ($seatType === 'Sweetbox'
                                                        ? 'bg-[#311B27] text-[#F1A3B8] hover:bg-[#412333] cursor-pointer'
                                                        : 'bg-[#202330] text-slate-300 hover:bg-[#2A2E3F] cursor-pointer')));
                                    @endphp
                                    <button
                                        type="button"
                                        data-seat-btn
                                        data-code="{{ $code }}"
                                        data-type="{{ $seatType }}"
                                        {{ $isUnavailable ? 'disabled' : '' }}
                                        class="h-8 rounded-lg text-[10px] font-semibold transition-all flex items-center justify-center {{ $baseClass }}"
                                    >
                                        {{ $isUnavailable ? '×' : $code }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-center gap-5 text-[11px] text-slate-400">
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-[#202330]"></span>Thường</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-[#2C2419]"></span>VIP</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-[#311B27]"></span>Sweetbox</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-[#D92D43]"></span>Đang chọn</span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-3 rounded bg-[#181A24] inline-flex items-center justify-center text-[9px] text-slate-500">×</span>Đã bán
                    </span>
                </div>
            </div>

            {{-- Combo Card --}}
            <div class="rounded-[18px] bg-[#141620] p-5 sm:p-6 space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-white">Bắp thơm, phim hay.</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Thêm combo để nhận tại quầy trước giờ chiếu.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-1">
                    @foreach ($combos as $idx => $combo)
                        @php
                            $qty = (int) ($draft['comboQuantities'][$combo->ma_combo] ?? 0);
                            $displayTitle = $combo->ma_combo === 'CB02' ? 'CGV Couple Combo' : $combo->ten_combo;
                        @endphp
                        <div class="flex flex-col justify-between gap-4 rounded-xl bg-[#181B26] p-4">
                            <div>
                                <h3 class="text-sm font-bold text-white">{{ $displayTitle }}</h3>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $combo->mo_ta }}</p>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-white">{{ \App\Support\CgvFormat::vnd($combo->don_gia) }}</span>
                                <div class="inline-flex items-center gap-2 rounded-lg bg-[#1B1D27] px-2 py-1">
                                    <button type="button" data-combo-delta="-1" data-combo-id="{{ $combo->ma_combo }}" class="size-5 rounded flex items-center justify-center text-slate-300 hover:text-white cursor-pointer" aria-label="Giảm">
                                        <x-icon name="minus" class="size-3" />
                                    </button>
                                    <span id="combo-qty-{{ $combo->ma_combo }}" class="w-4 text-center text-xs font-bold text-white">{{ $qty }}</span>
                                    <button type="button" data-combo-delta="1" data-combo-id="{{ $combo->ma_combo }}" class="size-5 rounded flex items-center justify-center text-slate-300 hover:text-white cursor-pointer" aria-label="Tăng">
                                        <x-icon name="plus" class="size-3" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <a href="{{ route('movie.detail', $showtime->ma_phim) }}" class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-white">
                <x-icon name="arrow-left" class="size-3.5" />
                Đổi suất chiếu
            </a>
        </div>

        <x-booking-summary-sidebar
            :showtime="$showtime"
            :summary="$summary"
            :draft="$draft"
            ctaLabel="Tiếp tục thanh toán"
            :ctaHref="route('booking.payment', $showtime->ma_suat)"
        />
    </div>
</div>
@endsection

@push('scripts')
<script>
    const maxSeats = {{ (int) $maxSeats }};
    const showtimeId = @json($showtime->ma_suat);
    let selectedSeats = @json($selectedSeats);
    let comboQuantities = @json($draft['comboQuantities'] ?? ['CB01' => 1, 'CB02' => 0]);

    function updateSummaryUi(summary) {
        document.getElementById('summary-seat-tier').textContent = summary.seatTierLabel;
        document.getElementById('summary-seats-list').textContent = summary.seats.length ? summary.seats.join(', ') : 'Chưa chọn ghế';
        document.getElementById('summary-ticket-label').textContent = summary.unitPriceLabel || `${summary.seats.length} vé`;
        document.getElementById('summary-ticket-subtotal').textContent = window.cgvFormatVnd(summary.ticketSubtotal);
        document.getElementById('summary-combo-subtotal').textContent = window.cgvFormatVnd(summary.comboSubtotal);
        document.getElementById('summary-discount').textContent = summary.discount > 0 ? '-' + window.cgvFormatVnd(summary.discount) : '0 đ';
        document.getElementById('summary-total-payable').textContent = window.cgvFormatVnd(summary.totalPayable);

        const comboContainer = document.getElementById('summary-combo-lines');
        if (comboContainer) {
            comboContainer.innerHTML = summary.comboLines.map(l =>
                `<div class="flex items-center justify-between"><span class="text-slate-400">${l.ten_combo}</span><span class="font-semibold text-white">${l.so_luong} phần</span></div>`
            ).join('');
        }

        const badge = document.getElementById('summary-voucher-badge');
        const badgeText = document.getElementById('summary-voucher-text');
        if (badge && badgeText) {
            if (summary.appliedVoucher) {
                badge.classList.remove('hidden');
                badgeText.textContent = `Đã giảm ${summary.appliedVoucher.hien_thi_giam} cho hội viên Gold`;
            } else {
                badge.classList.add('hidden');
            }
        }
    }

    async function syncDraft(notifyVoucher = false) {
        const voucherCode = document.getElementById('summary-voucher-input')?.value || '';
        const redeemPoints = document.getElementById('summary-redeem-checkbox')?.checked || false;
        const data = await window.cgvPostJson(@json(route('booking.draft')), {
            showtime_id: showtimeId,
            seats: selectedSeats,
            combo_quantities: comboQuantities,
            voucher_code: voucherCode,
            redeem_points: redeemPoints,
        });
        if (data?.ok) {
            updateSummaryUi(data.summary);
            if (notifyVoucher) {
                if (data.summary.appliedVoucher) {
                    window.cgvToast(`Đã áp dụng mã ${data.summary.appliedVoucher.ma_voucher}`, 'success');
                } else {
                    window.cgvToast('Mã ưu đãi không hợp lệ hoặc đơn vé chưa đủ điều kiện.', 'warning');
                }
            }
        }
    }

    function refreshSeatClasses(btn, isSelected) {
        const type = btn.dataset.type;
        btn.classList.remove('bg-[#D92D43]','text-white','shadow-md','shadow-[#D92D43]/30','bg-[#2C2419]','text-[#E8C57B]','hover:bg-[#3A2F20]','bg-[#311B27]','text-[#F1A3B8]','hover:bg-[#412333]','bg-[#202330]','text-slate-300','hover:bg-[#2A2E3F]');
        if (isSelected) {
            btn.classList.add('bg-[#D92D43]', 'text-white', 'shadow-md', 'shadow-[#D92D43]/30');
        } else if (type === 'VIP') {
            btn.classList.add('bg-[#2C2419]', 'text-[#E8C57B]', 'hover:bg-[#3A2F20]');
        } else if (type === 'Sweetbox') {
            btn.classList.add('bg-[#311B27]', 'text-[#F1A3B8]', 'hover:bg-[#412333]');
        } else {
            btn.classList.add('bg-[#202330]', 'text-slate-300', 'hover:bg-[#2A2E3F]');
        }
    }

    document.querySelectorAll('[data-seat-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (btn.disabled) return;
            const code = btn.dataset.code;
            if (selectedSeats.includes(code)) {
                selectedSeats = selectedSeats.filter(s => s !== code);
                refreshSeatClasses(btn, false);
            } else {
                if (selectedSeats.length >= maxSeats) {
                    window.cgvToast(`Mỗi lần đặt tối đa ${maxSeats} ghế.`, 'warning');
                    return;
                }
                selectedSeats.push(code);
                refreshSeatClasses(btn, true);
            }
            syncDraft();
        });
    });

    document.querySelectorAll('[data-combo-delta]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.comboId;
            const delta = Number(btn.dataset.comboDelta || 0);
            const curr = Number(comboQuantities[id] || 0);
            const next = Math.max(0, Math.min(10, curr + delta));
            comboQuantities[id] = next;
            const el = document.getElementById(`combo-qty-${id}`);
            if (el) el.textContent = String(next);
            syncDraft();
        });
    });

    document.getElementById('summary-apply-voucher')?.addEventListener('click', () => syncDraft(true));
    document.getElementById('summary-redeem-checkbox')?.addEventListener('change', () => syncDraft());
    document.getElementById('summary-cta-btn')?.addEventListener('click', async (e) => {
        if (selectedSeats.length === 0) {
            window.cgvToast('Vui lòng chọn ít nhất 1 ghế trước khi thanh toán.', 'error');
            return;
        }
        const href = e.currentTarget.dataset.href;
        await syncDraft(false);
        window.location.href = href;
    });
</script>
@endpush
