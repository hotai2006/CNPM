@extends('layouts.auth')

@section('title', 'Đăng ký hội viên — CGV Cinemas')

@section('hero_title')
    Bắt đầu hành trình<br />điện ảnh của bạn.
@endsection

@section('hero_subtitle')
    Tích điểm sau mỗi lần xem.<br />Nhận ưu đãi cho những khoảnh khắc đáng nhớ.
@endsection

@section('content')
@if (($step ?? 'info') === 'info')
<form method="POST" action="{{ route('auth.register.post') }}" class="space-y-3.5">
    @csrf
    <input type="hidden" name="action" value="send_otp" />
    <div>
        <span class="inline-flex rounded-full bg-[#1F2230] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
            BƯỚC 01 / 02 · THAM GIA CGV MEMBERSHIP
        </span>
        <h2 class="mt-2.5 text-[26px] font-bold tracking-tight text-white">Tạo tài khoản mới</h2>
        <p class="text-xs text-slate-400">Thông tin của bạn được bảo mật.</p>
    </div>

    <div class="space-y-1.5">
        <label class="text-xs font-medium text-slate-300 block">Họ và tên <span class="text-[#D92D43]">*</span></label>
        <input name="ho_ten" value="{{ $draft['ho_ten'] ?? 'Nguyễn Minh Anh' }}" class="w-full h-10 px-3 bg-[#1B1D27] text-white rounded-xl text-sm outline-none" />
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div class="space-y-1.5">
            <label class="text-xs font-medium text-slate-300 block">Số điện thoại <span class="text-[#D92D43]">*</span></label>
            <input name="so_dien_thoai" value="{{ $draft['so_dien_thoai'] ?? '0909123456' }}" class="w-full h-10 px-3 bg-[#1B1D27] text-white rounded-xl text-sm outline-none" />
        </div>
        <div class="space-y-1.5">
            <label class="text-xs font-medium text-slate-300 block">Ngày sinh <span class="text-[#D92D43]">*</span></label>
            <input name="ngay_sinh" value="{{ $draft['ngay_sinh'] ?? '15/08/2004' }}" class="w-full h-10 px-3 bg-[#1B1D27] text-white rounded-xl text-sm outline-none" />
        </div>
    </div>

    <div class="space-y-1.5">
        <label class="text-xs font-medium text-slate-300 block">Email <span class="text-[#D92D43]">*</span></label>
        <input id="reg-email-input" name="email" value="{{ $draft['email'] ?? 'minhanh@gmail.com' }}" class="w-full h-10 px-3 bg-[#1B1D27] text-white rounded-xl text-sm outline-none" />
        <p id="reg-email-hint" class="text-[11px] text-slate-500">Email dùng để nhận vé điện tử và thông báo.</p>
        <p id="reg-email-error" class="hidden text-[11px] text-[#E6495E]">⚠ Email không đúng định dạng (VD: ten@domain.com)</p>
    </div>

    <div class="space-y-1.5">
        <label class="text-xs font-medium text-slate-300 block">Mật khẩu <span class="text-[#D92D43]">*</span></label>
        <input type="password" name="password" value="{{ old('password', $draft['password'] ?? 'cgv2026demo') }}" class="w-full h-10 px-3 bg-[#1B1D27] text-white rounded-xl text-sm outline-none" />
    </div>

    <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer pt-0.5">
        <input type="checkbox" name="agreed" value="1" checked class="size-4 rounded accent-[#D92D43] cursor-pointer" />
        Đồng ý Điều khoản &amp; Chính sách Hội viên CGV
    </label>

    <button type="submit" class="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-sm inline-flex items-center justify-center cursor-pointer">
        Gửi mã xác thực OTP
        <x-icon name="arrow-right" class="size-4 ml-1.5" />
    </button>

    <p class="text-center text-xs text-slate-400">
        Đã có tài khoản?
        <a href="{{ route('auth.login') }}" class="text-[#E6495E] hover:underline font-semibold">Đăng nhập ngay</a>
    </p>
</form>
@else
<div class="space-y-5">
    <form method="POST" action="{{ route('auth.register.post') }}">
        @csrf
        <input type="hidden" name="action" value="back" />
        <button type="submit" class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-white transition-colors cursor-pointer">
            <x-icon name="arrow-left" class="size-3.5" />
            Quay lại chỉnh sửa thông tin
        </button>
    </form>

    <form method="POST" action="{{ route('auth.register.post') }}" id="otp-verify-form" class="space-y-5">
        @csrf
        <input type="hidden" name="action" value="verify" />
        <input type="hidden" name="otp" id="otp-hidden-value" value="482910" />
        <div>
            <span class="inline-flex rounded-full bg-[#1F2230] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
                BƯỚC 02 / 02 · XÁC THỰC SỐ ĐIỆN THOẠI
            </span>
            <h2 class="mt-3 text-[26px] font-bold tracking-tight text-white">Xác thực số điện thoại</h2>
            <p class="mt-1 text-xs text-slate-400 leading-relaxed">
                Nhập mã OTP gồm 6 chữ số đã được gửi đến <span class="text-white font-medium">{{ $draft['so_dien_thoai'] ?? '0909123456' }}</span>.
            </p>
        </div>

        <div class="grid grid-cols-6 gap-2.5">
            @foreach (str_split('482910') as $idx => $digit)
                <input type="text" maxlength="1" value="{{ $digit }}" data-otp-slot="{{ $idx }}" class="h-12 text-center rounded-xl bg-[#1B1D27] text-white font-bold text-base outline-none focus:ring-2 focus:ring-[#D92D43]" />
            @endforeach
        </div>

        <button type="submit" class="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-sm inline-flex items-center justify-center cursor-pointer">
            Kích hoạt hội viên
            <x-icon name="arrow-right" class="size-4 ml-1.5" />
        </button>

        <p class="text-center text-xs text-slate-400">
            <span id="otp-timer-wrap">Gửi lại mã sau 00:<span id="otp-countdown">45</span></span>
            <button type="button" id="otp-resend-btn" class="hidden text-[#E6495E] hover:underline font-semibold cursor-pointer">
                Gửi lại mã OTP ngay
            </button>
        </p>

        <p class="pt-1 text-center text-xs text-slate-400">
            Đã có tài khoản?
            <a href="{{ route('auth.login') }}" class="text-[#E6495E] hover:underline font-semibold">Đăng nhập ngay</a>
        </p>
    </form>
</div>
@endif
@endsection

@push('scripts')
<script>
    document.getElementById('reg-email-input')?.addEventListener('input', (e) => {
        const val = e.target.value.trim();
        const invalid = val.length > 0 && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
        document.getElementById('reg-email-error')?.classList.toggle('hidden', !invalid);
        document.getElementById('reg-email-hint')?.classList.toggle('hidden', invalid);
    });

    const otpSlots = Array.from(document.querySelectorAll('[data-otp-slot]'));
    if (otpSlots.length) {
        const syncOtp = () => {
            document.getElementById('otp-hidden-value').value = otpSlots.map(s => s.value).join('');
        };
        otpSlots.forEach((slot, idx) => {
            slot.addEventListener('input', () => {
                slot.value = slot.value.replace(/\D/g, '').slice(0, 1);
                syncOtp();
                if (slot.value && otpSlots[idx + 1]) otpSlots[idx + 1].focus();
            });
            slot.addEventListener('paste', (e) => {
                const text = (e.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, otpSlots.length);
                if (!text) return;
                e.preventDefault();
                text.split('').forEach((ch, offset) => {
                    if (otpSlots[idx + offset]) otpSlots[idx + offset].value = ch;
                });
                syncOtp();
                const focusIdx = Math.min(otpSlots.length - 1, idx + text.length - 1);
                otpSlots[focusIdx]?.focus();
            });
            slot.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !slot.value && otpSlots[idx - 1]) otpSlots[idx - 1].focus();
                if (e.key === 'ArrowLeft' && otpSlots[idx - 1]) otpSlots[idx - 1].focus();
                if (e.key === 'ArrowRight' && otpSlots[idx + 1]) otpSlots[idx + 1].focus();
            });
        });

        let c = 45;
        let timer = null;
        const cdEl = document.getElementById('otp-countdown');
        const wrapEl = document.getElementById('otp-timer-wrap');
        const resendBtn = document.getElementById('otp-resend-btn');

        const startCountdown = () => {
            if (timer) clearInterval(timer);
            c = 45;
            if (cdEl) cdEl.textContent = '45';
            wrapEl?.classList.remove('hidden');
            resendBtn?.classList.add('hidden');
            timer = setInterval(() => {
                c = Math.max(0, c - 1);
                if (cdEl) cdEl.textContent = String(c).padStart(2, '0');
                if (c === 0) {
                    clearInterval(timer);
                    wrapEl?.classList.add('hidden');
                    resendBtn?.classList.remove('hidden');
                }
            }, 1000);
        };

        resendBtn?.addEventListener('click', () => {
            window.cgvToast('Đã gửi lại mã OTP 6 chữ số.', 'success');
            startCountdown();
        });

        startCountdown();
    }
</script>
@endpush
