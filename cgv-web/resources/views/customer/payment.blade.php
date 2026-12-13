@extends('layouts.customer')

@section('title', 'Thanh toán an toàn — CGV Cinemas')

@php
    $methods = array_values(array_filter([
        ($siteSettings['payPayosEnabled'] ?? true) ? 'VietQR / Ngân hàng (payOS)' : null,
        ($siteSettings['payWalletEnabled'] ?? true) ? 'MoMo / ZaloPay' : null,
        ($siteSettings['payCardEnabled'] ?? true) ? 'ATM / Visa / Mastercard' : null,
    ]));
    if (empty($methods)) {
        $methods = ['VietQR / Ngân hàng (payOS)'];
    }
    $activeMethod = in_array($draft['paymentMethod'] ?? '', $methods, true) ? $draft['paymentMethod'] : $methods[0];
    $payosOk = ! empty($payos['ok']) && ! empty($payos['data']);
    $payosData = $payosOk ? $payos['data'] : [];
    $movie = $showtime->phim;
    $room = $showtime->phongChieu;
    $cinema = $room?->rapChieu;
    $deliveryEmail = $holdOrder->email_nhan_ve ?? $customer?->email ?? $currentMember?->email;
@endphp

@section('content')
<div class="space-y-6">
    <x-booking-steps-header
        title="Xác nhận đơn & Thanh toán"
        :initialSeconds="$remainingSeconds ?? 600"
        :currentStep="3"
        :expiresAt="$holdExpiresAtIso ?? null"
        :hasHold="true"
        :expiredRedirectUrl="route('booking.seats', $showtime->ma_suat)"
    />

    @if (!($siteSettings['onlineBookingEnabled'] ?? true))
        <div class="rounded-2xl bg-amber-500/15 px-5 py-3 text-xs text-amber-200 font-medium">
            Thanh toán trực tuyến đang tạm đóng theo cấu hình quản trị. Vui lòng hoàn tất giao dịch trực tiếp tại quầy rạp.
        </div>
    @endif

    @if (! empty($holdOrder?->ly_do_cong))
        <div id="gateway-cancel-banner" role="status" class="rounded-2xl bg-amber-500/12 border border-amber-500/35 px-4 py-3 text-xs text-amber-200 flex flex-wrap items-center justify-between gap-2">
            <span>{{ $holdOrder->ly_do_cong }}</span>
            <span class="font-bold text-white">Đơn {{ $holdOrder->ma_don }} · Tiếp tục chọn phương thức bên dưới</span>
        </div>
    @endif

    {{-- GH06: Kiểm tra đầy đủ thông tin trước khi thanh toán --}}
    <section id="checkout-review-card" class="rounded-[18px] bg-[#141620] p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex rounded-full bg-[#D92D43]/15 px-2.5 py-0.5 text-[10px] font-bold text-[#FF6B7D] uppercase">
                    Kiểm tra trước khi trả
                </span>
                <span class="text-xs text-slate-400">Mã đơn giữ chỗ: <strong class="text-white">{{ $holdOrder->ma_don ?? 'Đang tạo' }}</strong></span>
            </div>
            @if (! empty($holdOrder?->han_giu_cho))
                <span class="text-[11px] text-[#E6B85C] font-medium">
                    Hạn giữ ghế: {{ $holdOrder->han_giu_cho->format('H:i:s · d/m/Y') }}
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="rounded-xl bg-[#11131B] p-3 space-y-1">
                <span class="text-[10px] uppercase tracking-wider text-slate-400">Phim &amp; Nhãn tuổi</span>
                <p class="font-bold text-white">{{ $movie?->ten_phim }}</p>
                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ \App\Support\CgvFormat::ageBadgeClass($movie?->nhan_do_tuoi ?? 'P') }}">
                    {{ $movie?->nhan_do_tuoi }}
                </span>
                <span class="text-[11px] text-slate-300 ml-1">{{ $showtime->dinh_dang_chieu }}</span>
            </div>

            <div class="rounded-xl bg-[#11131B] p-3 space-y-1">
                <span class="text-[10px] uppercase tracking-wider text-slate-400">Rạp &amp; Phòng chiếu</span>
                <p class="font-bold text-white">{{ $cinema?->ten_rap }}</p>
                <p class="text-[11px] text-slate-300">{{ $room?->ten_phong }} · {{ $showtime->ngay_chieu->format('d/m/Y') }} · {{ $showtime->bat_dau->format('H:i') }} ~ {{ $showtime->ket_thuc->format('H:i') }}</p>
            </div>

            <div class="rounded-xl bg-[#11131B] p-3 space-y-1">
                <span class="text-[10px] uppercase tracking-wider text-slate-400">Ghế &amp; Email nhận vé</span>
                <p class="font-bold text-white">Ghế: {{ implode(', ', $summary['seats']) }}</p>
                <p class="text-[11px] text-slate-300">Email nhận vé: <strong class="text-white">{{ $deliveryEmail ?: '—' }}</strong></p>
            </div>

            <div class="rounded-xl bg-[#11131B] p-3 space-y-1">
                <span class="text-[10px] uppercase tracking-wider text-slate-400">Chi tiết tổng tiền</span>
                <p class="text-[11px] text-slate-300">Vé: <strong class="text-white">{{ \App\Support\CgvFormat::vnd($summary['ticketSubtotal']) }}</strong> · Combo: <strong class="text-white">{{ \App\Support\CgvFormat::vnd($summary['comboSubtotal']) }}</strong></p>
                <p class="text-[11px] text-emerald-400">Giảm giá: <strong id="review-discount">{{ $summary['discount'] > 0 ? '-'.\App\Support\CgvFormat::vnd($summary['discount']) : '0 đ' }}</strong></p>
                <p class="text-sm font-extrabold text-[#E6B85C] tabular-nums">
                    Tổng trả: <span id="review-total-payable">{{ \App\Support\CgvFormat::vnd($summary['totalPayable']) }}</span>
                </p>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-[1.6fr_0.9fr] gap-6 items-start">
        <div class="space-y-4">
            <form id="payment-complete-form" method="POST" action="{{ route('booking.complete', $showtime->ma_suat) }}" class="rounded-[18px] bg-[#141620] p-5 sm:p-6 space-y-5">
                @csrf
                <input type="hidden" name="payment_method" id="payment-method-input" value="{{ $activeMethod }}" />
                <input type="hidden" name="seats" value="{{ implode(',', $summary['seats']) }}" />
                <input type="hidden" name="voucher_code" id="payment-voucher-hidden" value="{{ $draft['voucherCode'] ?? '' }}" />
                <input type="hidden" name="redeem_points" id="payment-redeem-hidden" value="{{ !empty($draft['redeemPoints']) ? '1' : '0' }}" />
                <input type="hidden" name="payos_order_code" id="payos-order-code-input" value="{{ $payosData['orderCode'] ?? '' }}" />

                <h2 class="text-base font-bold text-white">Chọn cách thanh toán</h2>

                {{-- Method Pills --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    @foreach ($methods as $method)
                        @php $selected = $activeMethod === $method; @endphp
                        <button type="button" data-pay-method="{{ $method }}" class="h-10 rounded-full px-4 text-xs font-semibold flex items-center gap-2 transition-colors cursor-pointer {{ $selected ? 'bg-[#D92D43] text-white' : 'bg-[#1B1D27] text-slate-300' }}">
                            <span data-pay-dot class="size-2.5 rounded-full shrink-0 {{ $selected ? 'bg-white' : 'bg-transparent' }}"></span>
                            <span class="truncate">{{ $method }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- Card Panel --}}
                @if ($siteSettings['payCardEnabled'] ?? true)
                <div id="payment-card-area" class="border-t border-white/[0.06] pt-5 space-y-4 {{ $activeMethod === 'ATM / Visa / Mastercard' ? '' : 'hidden' }}">
                    <h3 class="text-sm font-bold text-white">Thông tin thẻ thanh toán</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="text-xs text-slate-400 block">Số thẻ</label>
                            <input type="text" value="4214 •••• •••• 8819" class="w-full h-10 px-3 rounded-lg bg-[#1B1D27] text-white text-xs outline-none" />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs text-slate-400 block">Tên chủ thẻ</label>
                            <input type="text" value="{{ strtoupper($currentMember?->ho_ten ?? 'NGUYEN MINH ANH') }}" class="w-full h-10 px-3 rounded-lg bg-[#1B1D27] text-white text-xs outline-none" />
                        </div>
                    </div>
                </div>
                @endif

                {{-- PayOS VietQR Panel --}}
                <div id="payment-qr-area" class="border-t border-white/[0.06] pt-5 flex flex-col sm:flex-row items-center gap-6 {{ $activeMethod === 'ATM / Visa / Mastercard' ? 'hidden' : '' }}">
                    <div class="flex flex-col items-center gap-2 shrink-0">
                        <div id="payos-qr-svg-wrap" class="rounded-xl bg-white p-2.5 w-[176px] h-[176px] flex items-center justify-center [&_svg]:w-full [&_svg]:h-full">
                            @if ($payosOk && ! empty($payosData['qrSvg']))
                                {!! $payosData['qrSvg'] !!}
                            @else
                                <x-qr-code :value="'CGV-PAY|'.$showtime->ma_suat.'|'.$summary['totalPayable'].'|'.$activeMethod" :size="156" />
                            @endif
                        </div>
                        <p id="qr-total-amount" class="text-sm font-extrabold text-white tabular-nums">{{ \App\Support\CgvFormat::vnd($payosData['amount'] ?? $summary['totalPayable']) }}</p>
                        <p id="payos-qr-status-label" class="text-[10px] text-center max-w-[200px] {{ $payosOk ? 'text-emerald-400 font-semibold' : 'text-amber-400' }}">
                            @if ($payosOk)
                                VietQR payOS · {{ $payosData['bankName'] ?? 'Ngân hàng' }}
                            @else
                                {{ $payos['message'] ?? 'Chưa cấu hình đầy đủ Checksum Key payOS' }}
                            @endif
                        </p>
                    </div>

                    <div class="space-y-3.5 flex-1 w-full">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-base font-bold text-white">Quét VietQR để chuyển khoản</h3>
                            <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-[10px] font-bold text-emerald-300">
                                payOS Bank QR
                            </span>
                        </div>

                        <div class="rounded-xl bg-[#1B1D27] p-3.5 space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-400">Ngân hàng</span>
                                <span id="payos-bank-name" class="font-semibold text-white">{{ $payosData['bankName'] ?? 'Chưa kích hoạt payOS' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-400">Số tài khoản</span>
                                <span id="payos-account-number" class="font-bold text-white tabular-nums">{{ $payosData['accountNumber'] ?? '—' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-400">Chủ tài khoản</span>
                                <span id="payos-account-name" class="font-semibold text-white">{{ $payosData['accountName'] ?? '—' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-400">Nội dung CK</span>
                                <span id="payos-description" class="font-bold text-[#E6B85C] tabular-nums">{{ $payosData['description'] ?? '—' }}</span>
                            </div>
                        </div>

                        <div class="space-y-2 text-xs text-slate-300">
                            <div class="flex items-center gap-2.5">
                                <span class="size-5 rounded-full bg-[#242733] flex items-center justify-center text-[11px] font-bold text-white shrink-0">1</span>
                                <span id="qr-step1-text">Mở ứng dụng ngân hàng hoặc ví hỗ trợ VietQR ({{ $activeMethod }}).</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="size-5 rounded-full bg-[#242733] flex items-center justify-center text-[11px] font-bold text-white shrink-0">2</span>
                                <span>Quét QR và kiểm tra đúng số tiền <span id="qr-step2-amount">{{ \App\Support\CgvFormat::vnd($payosData['amount'] ?? $summary['totalPayable']) }}</span>.</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="size-5 rounded-full bg-[#242733] flex items-center justify-center text-[11px] font-bold text-white shrink-0">3</span>
                                <span>Hệ thống tự động đối soát qua payOS và xuất vé trong vài giây.</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <a id="payos-checkout-link" href="{{ $payosData['checkoutUrl'] ?? '#' }}" target="_blank" rel="noopener" class="h-8 px-3 rounded-lg bg-[#242733] hover:bg-[#2f3344] text-[11px] font-semibold text-white inline-flex items-center gap-1.5 {{ ! empty($payosData['checkoutUrl']) ? '' : 'hidden' }}">
                                <x-icon name="arrow-up-right" class="size-3.5" />
                                Mở trang payOS
                            </a>
                            <button type="button" id="payos-refresh-qr-btn" class="h-8 px-3 rounded-lg bg-[#1B1D27] hover:bg-[#242733] text-[11px] font-semibold text-slate-300 inline-flex items-center gap-1.5 cursor-pointer">
                                <x-icon name="refresh-cw" class="size-3" />
                                Tạo lại mã QR
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Waiting Banner & Sandbox Gateway Trigger (TT01-TT03) --}}
                <div class="border-t border-white/[0.06] pt-4 space-y-3">
                    <div class="rounded-xl bg-[#11131B] border border-white/[0.06] p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-0.5 text-xs">
                            <p class="font-bold text-white">Cổng thanh toán thử nghiệm (Sandbox)</p>
                            <p class="text-[11px] text-slate-400">
                                Phương thức: <strong id="gateway-preview-method" class="text-slate-200">{{ $activeMethod }}</strong> · Mã đơn: <strong class="text-white">{{ $holdOrder->ma_don ?? '' }}</strong> · Số tiền: <strong id="gateway-preview-amount" class="text-[#E6B85C]">{{ \App\Support\CgvFormat::vnd($summary['totalPayable']) }}</strong>
                            </p>
                        </div>
                        <button
                            type="submit"
                            formaction="{{ route('booking.gateway', $showtime->ma_suat) }}"
                            class="h-10 px-4 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-bold inline-flex items-center justify-center shrink-0 cursor-pointer"
                        >
                            Trả tiền qua cổng thử nghiệm
                            <x-icon name="arrow-right" class="size-3.5 ml-1.5" />
                        </button>
                    </div>

                    <p class="inline-flex items-center gap-2 text-xs font-bold text-white">
                        <x-icon name="clock" class="size-3.5 text-[#E6B85C]" />
                        Đang chờ xác nhận giao dịch payOS
                    </p>
                    <p class="text-[11px] text-slate-400 leading-relaxed">
                        Vé sẽ được xuất tự động sau khi tài khoản ngân hàng nhận tiền qua payOS. Nếu đã chuyển khoản, bấm <strong>Kiểm tra giao dịch</strong> bên phải.
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-2">
                        <button type="button" onclick="window.cgvOpenSystemModal('payment-pending')" class="text-[11px] text-[#E6B85C] hover:underline cursor-pointer">
                            Xem trạng thái xử lý
                        </button>
                        <span class="text-slate-600">·</span>
                        <button type="button" onclick="window.cgvOpenSystemModal('payment-error')" class="text-[11px] text-[#E6495E] hover:underline cursor-pointer">
                            Mô phỏng lỗi ERR-PAY-03
                        </button>
                        <span class="text-slate-600">·</span>
                        <button type="submit" name="demo_simulate" value="1" class="text-[11px] text-emerald-400 hover:underline cursor-pointer">
                            Hoàn tất mô phỏng (Demo)
                        </button>
                    </div>
                </div>
            </form>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <p class="text-[11px] text-slate-500">Suất {{ $showtime->ma_suat }} · Đơn chờ {{ $holdOrder->ma_don ?? '' }}</p>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('booking.seats', $showtime->ma_suat) }}" class="h-9 px-4 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-xs text-slate-200 inline-flex items-center">
                        <x-icon name="arrow-left" class="size-3.5 mr-1.5" />
                        Quay lại sửa ghế &amp; combo
                    </a>
                    <form method="POST" action="{{ route('booking.release', $showtime->ma_suat) }}">
                        @csrf
                        <button type="submit" class="h-9 px-4 rounded-xl bg-[#1B1D27] hover:bg-rose-500/20 text-xs text-rose-300 cursor-pointer">
                            Hủy giữ ghế
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <x-booking-summary-sidebar
            :showtime="$showtime"
            :summary="$summary"
            :draft="$draft"
            ctaLabel="Kiểm tra giao dịch"
            ctaIcon="refresh-cw"
            ctaFormId="payment-complete-form"
            footerNote="Thanh toán thành công được cộng điểm hội viên tự động."
        />
    </div>
</div>
@endsection

@push('scripts')
<script>
    const payosStatusUrlTemplate = @json(route('payos.status', ['orderCode' => '__ORDER__']));

    function applyPayosResponse(payos) {
        const orderInput = document.getElementById('payos-order-code-input');
        const qrWrap = document.getElementById('payos-qr-svg-wrap');
        const statusLabel = document.getElementById('payos-qr-status-label');
        const bankEl = document.getElementById('payos-bank-name');
        const accNumEl = document.getElementById('payos-account-number');
        const accNameEl = document.getElementById('payos-account-name');
        const descEl = document.getElementById('payos-description');
        const linkEl = document.getElementById('payos-checkout-link');

        if (payos?.ok && payos.data) {
            const d = payos.data;
            if (orderInput) orderInput.value = String(d.orderCode || '');
            if (qrWrap && d.qrSvg) qrWrap.innerHTML = d.qrSvg;
            if (bankEl) bankEl.textContent = d.bankName || 'Ngân hàng payOS';
            if (accNumEl) accNumEl.textContent = d.accountNumber || '—';
            if (accNameEl) accNameEl.textContent = d.accountName || '—';
            if (descEl) descEl.textContent = d.description || '—';
            if (statusLabel) {
                statusLabel.textContent = `VietQR payOS · ${d.bankName || 'Ngân hàng'}`;
                statusLabel.className = 'text-[10px] text-center max-w-[200px] text-emerald-400 font-semibold';
            }
            if (linkEl && d.checkoutUrl) {
                linkEl.href = d.checkoutUrl;
                linkEl.classList.remove('hidden');
            }
            window.cgvStartPayosPoll(d.orderCode, payosStatusUrlTemplate, (res) => {
                window.cgvToast('Đã nhận chuyển khoản qua payOS! Đang xuất vé...', 'success');
                if (res.redirectUrl) window.location.href = res.redirectUrl;
            });
        } else if (payos) {
            if (orderInput) orderInput.value = '';
            window.cgvStopPayosPoll();
            if (statusLabel) {
                statusLabel.textContent = payos.message || 'Chưa tạo được mã VietQR payOS';
                statusLabel.className = 'text-[10px] text-center max-w-[200px] text-amber-400';
            }
            if (linkEl) linkEl.classList.add('hidden');
        }
    }

    const methodBtns = document.querySelectorAll('[data-pay-method]');
    methodBtns.forEach((btn) => {
        btn.addEventListener('click', async () => {
            const m = btn.dataset.payMethod;
            document.getElementById('payment-method-input').value = m;
            methodBtns.forEach((b) => {
                const active = b.dataset.payMethod === m;
                b.classList.toggle('bg-[#D92D43]', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('bg-[#1B1D27]', !active);
                b.classList.toggle('text-slate-300', !active);
                const dot = b.querySelector('[data-pay-dot]');
                if (dot) {
                    dot.classList.toggle('bg-white', active);
                    dot.classList.toggle('bg-transparent', !active);
                }
            });

            const isCard = m === 'ATM / Visa / Mastercard';
            document.getElementById('payment-card-area')?.classList.toggle('hidden', !isCard);
            document.getElementById('payment-qr-area')?.classList.toggle('hidden', isCard);
            const step1 = document.getElementById('qr-step1-text');
            if (step1) step1.textContent = `Mở ứng dụng ngân hàng hoặc ví hỗ trợ VietQR (${m}).`;

            const data = await window.cgvPostJson(@json(route('booking.draft')), {
                payment_method: m,
                refresh_payos: !isCard,
            });
            if (isCard) {
                window.cgvStopPayosPoll();
                document.getElementById('payos-order-code-input').value = '';
            } else if (data?.payos) {
                applyPayosResponse(data.payos);
            }
        });
    });

    async function syncPaymentDiscount(notify) {
        const voucherCode = document.getElementById('summary-voucher-input')?.value || '';
        const redeemPoints = document.getElementById('summary-redeem-checkbox')?.checked || false;
        document.getElementById('payment-voucher-hidden').value = voucherCode;
        document.getElementById('payment-redeem-hidden').value = redeemPoints ? '1' : '0';

        const data = await window.cgvPostJson(@json(route('booking.draft')), {
            showtime_id: @json($showtime->ma_suat),
            voucher_code: voucherCode,
            redeem_points: redeemPoints,
            refresh_payos: true,
        });
        if (data?.ok) {
            const ticketLabel = document.getElementById('summary-ticket-label');
            if (ticketLabel) ticketLabel.textContent = data.summary.unitPriceLabel || `${data.summary.seats.length} vé`;
            document.getElementById('summary-discount').textContent = data.summary.discount > 0 ? '-' + window.cgvFormatVnd(data.summary.discount) : '0 đ';
            document.getElementById('summary-total-payable').textContent = window.cgvFormatVnd(data.summary.totalPayable);
            const revDisc = document.getElementById('review-discount');
            const revTot = document.getElementById('review-total-payable');
            if (revDisc) revDisc.textContent = data.summary.discount > 0 ? '-' + window.cgvFormatVnd(data.summary.discount) : '0 đ';
            if (revTot) revTot.textContent = window.cgvFormatVnd(data.summary.totalPayable);
            const errEl = document.getElementById('summary-voucher-error');
            const badge = document.getElementById('summary-voucher-badge');
            const badgeText = document.getElementById('summary-voucher-text');
            const removeBtn = document.getElementById('summary-remove-voucher');
            if (removeBtn) removeBtn.classList.toggle('hidden', voucherCode.trim() === '');
            if (badge && badgeText) {
                if (data.summary.appliedVoucher) {
                    badge.classList.remove('hidden');
                    badgeText.textContent = `Đã giảm ${data.summary.appliedVoucher.hien_thi_giam} cho hội viên`;
                } else {
                    badge.classList.add('hidden');
                }
            }
            if (errEl) {
                if (data.summary.voucherError) {
                    errEl.textContent = data.summary.voucherError;
                    errEl.classList.remove('hidden');
                } else {
                    errEl.textContent = '';
                    errEl.classList.add('hidden');
                }
            }
            const qrAmt = document.getElementById('qr-total-amount');
            const qrStep2 = document.getElementById('qr-step2-amount');
            if (qrAmt) qrAmt.textContent = window.cgvFormatVnd(data.summary.totalPayable);
            if (qrStep2) qrStep2.textContent = window.cgvFormatVnd(data.summary.totalPayable);
            if (data.payos) applyPayosResponse(data.payos);
            if (notify) {
                window.cgvToast(
                    data.summary.appliedVoucher ? (data.summary.voucherMessage || `Đã áp dụng mã ${data.summary.appliedVoucher.ma_voucher}`) : (data.summary.voucherError || 'Mã ưu đãi chưa đủ điều kiện.'),
                    data.summary.appliedVoucher ? 'success' : 'warning'
                );
            }
        }
    }

    document.getElementById('summary-apply-voucher')?.addEventListener('click', () => syncPaymentDiscount(true));
    document.getElementById('summary-remove-voucher')?.addEventListener('click', () => {
        const inp = document.getElementById('summary-voucher-input');
        if (inp) inp.value = '';
        syncPaymentDiscount(false);
    });
    document.getElementById('summary-redeem-checkbox')?.addEventListener('change', () => syncPaymentDiscount(false));
    document.getElementById('payos-refresh-qr-btn')?.addEventListener('click', async () => {
        const res = await window.cgvPostJson(@json(route('payos.create')), {
            flow: 'booking',
            showtime_id: @json($showtime->ma_suat),
            force_new: true,
        });
        applyPayosResponse(res);
        window.cgvToast(res?.ok ? 'Đã tạo mã VietQR payOS mới.' : (res?.message || 'Chưa tạo được mã QR.'), res?.ok ? 'success' : 'warning');
    });

    @if ($payosOk && ! empty($payosData['orderCode']) && $activeMethod !== 'ATM / Visa / Mastercard')
        window.cgvStartPayosPoll(@json($payosData['orderCode']), payosStatusUrlTemplate, (res) => {
            window.cgvToast('Đã nhận chuyển khoản qua payOS! Đang xuất vé...', 'success');
            if (res.redirectUrl) window.location.href = res.redirectUrl;
        });
    @endif
</script>
@endpush
