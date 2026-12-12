@extends('layouts.auth')

@section('title', 'Đặt lại mật khẩu — CGV Cinemas')

@section('hero_title')
    Hẹn bạn ở<br />suất chiếu tiếp theo.
@endsection

@section('hero_subtitle')
    Lấy lại quyền truy cập chỉ trong vài bước.<br />Vé và điểm thưởng của bạn luôn được giữ nguyên.
@endsection

@section('content')
<form method="POST" action="{{ route('auth.forgot.post') }}" class="space-y-4">
    @csrf
    <div>
        <span class="inline-flex rounded-full bg-[#1F2230] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
            KHÔI PHỤC TÀI KHOẢN
        </span>
        <h2 class="mt-3 text-[28px] font-bold tracking-tight text-white">Đặt lại mật khẩu</h2>
        <p class="mt-1 text-xs text-slate-400">Xác thực danh tính để bảo vệ tài khoản của bạn.</p>
    </div>

    <div class="space-y-2">
        <label class="text-xs font-medium text-slate-300 block">Số điện thoại hoặc Email đã đăng ký</label>
        <input name="account" value="{{ old('account', 'minhanh@gmail.com') }}" class="w-full h-11 px-3.5 bg-[#1B1D27] text-white rounded-xl text-sm outline-none" />
    </div>

    <button type="submit" name="action" value="send_otp" class="w-full h-10 rounded-xl bg-[#242733] hover:bg-[#2d3140] text-white text-xs font-semibold cursor-pointer">
        Gửi mã OTP khôi phục
    </button>

    <div class="space-y-2">
        <label class="text-xs font-medium text-slate-300 block">Mã OTP xác nhận</label>
        <input name="otp" value="{{ old('otp', '918273') }}" class="w-full h-11 px-3.5 bg-[#1B1D27] text-white rounded-xl text-sm tracking-widest outline-none" />
    </div>

    <div class="space-y-2">
        <label class="text-xs font-medium text-slate-300 block">Mật khẩu mới</label>
        <input type="password" name="new_password" value="cgvnew2026" class="w-full h-11 px-3.5 bg-[#1B1D27] text-white rounded-xl text-sm outline-none" />
    </div>

    <div class="space-y-1.5">
        <label class="text-xs font-medium text-slate-300 block">Nhập lại mật khẩu mới</label>
        <input type="password" name="confirm_password" value="cgvnew2026" class="w-full h-11 px-3.5 bg-[#1B1D27] text-white rounded-xl text-sm outline-none" />
        <p class="text-[11px] text-slate-500">Sử dụng ít nhất 8 ký tự, gồm chữ và số.</p>
    </div>

    <button type="submit" name="action" value="submit" class="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-sm inline-flex items-center justify-center cursor-pointer">
        Cập nhật mật khẩu
        <x-icon name="arrow-right" class="size-4 ml-1.5" />
    </button>

    <div class="text-center pt-1">
        <a href="{{ route('auth.login') }}" class="inline-flex items-center gap-1.5 text-xs text-[#E6495E] hover:underline font-medium">
            <x-icon name="arrow-left" class="size-3.5" />
            Quay lại đăng nhập
        </a>
    </div>
</form>
@endsection
