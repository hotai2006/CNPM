@extends('layouts.customer')

@section('title', 'Thanh toán an toàn — CGV Cinemas')

@php
    $methods = ['MoMo / ZaloPay', 'VNPAY-QR', 'ATM / Visa / Mastercard'];
    $activeMethod = $draft['paymentMethod'] ?? 'MoMo / ZaloPay';
@endphp

@section('content')
<div class="space-y-6">
    <x-booking-steps-header title="Thanh toán an toàn" :initialSeconds="492" :currentStep="3" />

    <div class="grid grid-cols-1 lg:grid-cols-[1.6fr_0.9fr] gap-6 items-start">
        <div class="space-y-4">
            <form id="payment-complete-form" method="POST" action="{{ route('booking.complete', $showtime->ma_suat) }}" class="rounded-[18px] bg-[#141620] p-5 sm:p-6 space-y-5">
                @csrf
                <input type="hidden" name="payment_method" id="payment-method-input" value="{{ $activeMethod }}" />
                <input type="hidden" name="voucher_code" id="payment-voucher-hidden" value="{{ $draft['voucherCode'] ?? '' }}" />
                <input type="hidden" name="redeem_points" id="payment-redeem-hidden" value="{{ !empty($draft['redeemPoints']) ? '1' : '0' }}" />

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

                {{-- QR Panel --}}
                <div id="payment-qr-area" class="border-t border-white/[0.06] pt-5 flex flex-col sm:flex-row items-center gap-6 {{ $activeMethod === 'ATM / Visa / Mastercard' ? 'hidden' : '' }}">
                    <div class="flex flex-col items-center gap-2 shrink-0">
                        <div class="rounded-xl bg-white p-2.5">
                            <x-qr-code :value="'CGV-PAY|'.$showtime->ma_suat.'|'.$summary['totalPayable'].'|'.$activeMethod" :size="128" />
                        </div>
                        <p id="qr-total-amount" class="text-sm font-extrabold text-white tabular-nums">{{ \App\Support\CgvFormat::vnd($summary['totalPayable']) }}</p>
                        <p class="text-[10px] text-slate-500">Mã minh họa · Không dùng thanh toán</p>
                    </div>

                    <div class="space-y-3.5 flex-1">
                        <h3 class="text-base font-bold text-white">Quét mã để hoàn tất</h3>
                        <div class="space-y-2.5 text-xs text-slate-300">
                            <div class="flex items-center gap-2.5">
                                <span class="size-5 rounded-full bg-[#242733] flex items-center justify-center text-[11px] font-bold text-white shrink-0">1</span>
                                <span id="qr-step1-text">Mở ứng dụng {{ $activeMethod === 'VNPAY-QR' ? 'ngân hàng VNPAY' : 'MoMo hoặc ngân hàng' }}.</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="size-5 rounded-full bg-[#242733] flex items-center justify-center text-[11px] font-bold text-white shrink-0">2</span>
                                <span>Quét QR và kiểm tra số tiền <span id="qr-step2-amount">{{ \App\Support\CgvFormat::vnd($summary['totalPayable']) }}</span>.</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="size-5 rounded-full bg-[#242733] flex items-center justify-center text-[11px] font-bold text-white shrink-0">3</span>
                                <span>Xác nhận trên điện thoại để nhận vé.</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Waiting Banner --}}
                <div class="border-t border-white/[0.06] pt-4 space-y-1.5">
                    <p class="inline-flex items-center gap-2 text-xs font-bold text-white">
                        <x-icon name="clock" class="size-3.5 text-[#E6B85C]" />
                        Đang chờ xác nhận giao dịch
                    </p>
                    <p class="text-[11px] text-slate-400 leading-relaxed">
                        Vé sẽ được xuất tự động sau khi cổng thanh toán xác nhận. Nếu đã bị trừ tiền, vui lòng không thanh toán lại.
                    </p>
                    <div class="pt-1 flex flex-wrap gap-2">
                        <button type="button" onclick="window.cgvOpenSystemModal('payment-pending')" class="text-[11px] text-[#E6B85C] hover:underline cursor-pointer">
                            Xem trạng thái xử lý
                        </button>
                        <span class="text-slate-600">·</span>
                        <button type="button" onclick="window.cgvOpenSystemModal('payment-error')" class="text-[11px] text-[#E6495E] hover:underline cursor-pointer">
                            Mô phỏng lỗi ERR-PAY-03
                        </button>
                    </div>
                </div>
            </form>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <p class="text-[11px] text-slate-500">Suất {{ $showtime->ma_suat }} · Chờ đối soát giao dịch</p>
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('booking.seats', $showtime->ma_suat) }}" class="h-9 px-4 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-xs text-slate-200 inline-flex items-center">
                        <x-icon name="arrow-left" class="size-3.5 mr-1.5" />
                        Quay lại chọn ghế
                    </a>
                    <button type="button" onclick="window.cgvOpenSystemModal('cancel-confirm')" class="h-9 px-4 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-xs text-slate-200 cursor-pointer">
                        Hủy giữ ghế
                    </button>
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
    const methodBtns = document.querySelectorAll('[data-pay-method]');
    methodBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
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
            if (step1) step1.textContent = `Mở ứng dụng ${m === 'VNPAY-QR' ? 'ngân hàng VNPAY' : 'MoMo hoặc ngân hàng'}.`;

            window.cgvPostJson(@json(route('booking.draft')), { payment_method: m });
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
        });
        if (data?.ok) {
            document.getElementById('summary-discount').textContent = data.summary.discount > 0 ? '-' + window.cgvFormatVnd(data.summary.discount) : '0 đ';
            document.getElementById('summary-total-payable').textContent = window.cgvFormatVnd(data.summary.totalPayable);
            const qrAmt = document.getElementById('qr-total-amount');
            const qrStep2 = document.getElementById('qr-step2-amount');
            if (qrAmt) qrAmt.textContent = window.cgvFormatVnd(data.summary.totalPayable);
            if (qrStep2) qrStep2.textContent = window.cgvFormatVnd(data.summary.totalPayable);
            if (notify) {
                window.cgvToast(data.summary.appliedVoucher ? `Đã áp dụng mã ${data.summary.appliedVoucher.ma_voucher}` : 'Mã ưu đãi chưa đủ điều kiện.', data.summary.appliedVoucher ? 'success' : 'warning');
            }
        }
    }

    document.getElementById('summary-apply-voucher')?.addEventListener('click', () => syncPaymentDiscount(true));
    document.getElementById('summary-redeem-checkbox')?.addEventListener('change', () => syncPaymentDiscount(false));
</script>
@endpush
