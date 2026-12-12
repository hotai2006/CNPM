@extends('layouts.auth')

@section('title', 'Đăng nhập — CGV Cinemas')

@section('hero_title')
    Mỗi bộ phim,<br />một cảm xúc mới.
@endsection

@section('hero_subtitle')
    Đăng nhập bằng tài khoản CGV để đặt vé,<br />xem lịch chiếu và quản lý vé điện tử của bạn.
@endsection

@section('content')
<div class="space-y-5">
    <form method="POST" action="{{ route('auth.login.post') }}" class="space-y-4">
        @csrf
        <div>
            <span class="inline-flex rounded-full bg-[#1F2230] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
                CHÀO MỪNG TRỞ LẠI
            </span>
            <h2 class="mt-3 text-[28px] font-bold tracking-tight text-white">Đăng nhập</h2>
            <p class="mt-1 text-xs text-slate-400">Vui lòng đăng nhập để truy cập hệ thống đặt vé CGV.</p>
        </div>

        <div class="space-y-1.5">
            <label for="login-identifier" class="text-xs font-medium text-slate-300 block">Email hoặc mã nhân viên</label>
            <input
                id="login-identifier"
                name="identifier"
                type="text"
                autocomplete="username"
                value="{{ old('identifier', '') }}"
                placeholder="ten@email.com"
                class="w-full h-11 px-3.5 bg-[#1B1D27] text-white rounded-xl text-sm placeholder:text-slate-500 outline-none focus:ring-2 focus:ring-[#D92D43]/50"
            />
            @error('identifier')
                <p class="text-[11px] text-[#E6495E]">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="login-password-input" class="text-xs font-medium text-slate-300 block">Mật khẩu</label>
            <div class="relative">
                <input
                    id="login-password-input"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    value=""
                    placeholder="Nhập mật khẩu"
                    class="w-full h-11 px-3.5 pr-10 bg-[#1B1D27] text-white rounded-xl text-sm placeholder:text-slate-500 outline-none focus:ring-2 focus:ring-[#D92D43]/50"
                />
                <button type="button" id="toggle-login-pw" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white cursor-pointer">
                    <span id="icon-eye"><x-icon name="eye" class="size-4" /></span>
                    <span id="icon-eye-off" class="hidden"><x-icon name="eye-off" class="size-4" /></span>
                </button>
            </div>
            @error('password')
                <p class="text-[11px] text-[#E6495E]">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between text-xs">
            <label class="inline-flex items-center gap-2 text-slate-300 cursor-pointer">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} class="size-4 rounded accent-[#D92D43] cursor-pointer" />
                Ghi nhớ đăng nhập
            </label>
            <a href="{{ route('auth.forgot') }}" class="text-[#E6495E] hover:underline font-medium">Quên mật khẩu?</a>
        </div>

        <button type="submit" class="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-sm inline-flex items-center justify-center cursor-pointer">
            Đăng nhập
            <x-icon name="arrow-right" class="size-4 ml-1.5" />
        </button>
    </form>

    @if (session('unverified_email'))
        <div class="rounded-xl bg-amber-500/10 border border-amber-500/30 p-3.5 space-y-2.5">
            <p class="text-xs text-amber-200 leading-relaxed">
                Tài khoản <strong class="text-white">{{ session('unverified_email') }}</strong> chưa hoàn tất xác thực OTP qua email.
            </p>
            <form method="POST" action="{{ route('auth.verify.resend') }}">
                @csrf
                <input type="hidden" name="email" value="{{ session('unverified_email') }}" />
                <button type="submit" class="h-9 px-3.5 rounded-lg bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer">
                    Gửi lại email xác thực
                </button>
            </form>
        </div>
    @endif

    <p class="text-center text-xs text-slate-400">
        Chưa có tài khoản?
        <a href="{{ route('auth.register') }}" class="text-[#E6495E] hover:underline font-semibold">Đăng ký bằng email</a>
    </p>

    <p class="pt-1 text-[11px] text-center text-slate-500 leading-relaxed">
        Bằng việc tiếp tục, bạn đồng ý với Điều khoản sử dụng và Chính sách bảo mật của CGV.
    </p>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('toggle-login-pw')?.addEventListener('click', () => {
        const inp = document.getElementById('login-password-input');
        const eye = document.getElementById('icon-eye');
        const eyeOff = document.getElementById('icon-eye-off');
        const show = inp.type === 'password';
        inp.type = show ? 'text' : 'password';
        eye.classList.toggle('hidden', show);
        eyeOff.classList.toggle('hidden', !show);
    });
</script>
@endpush
