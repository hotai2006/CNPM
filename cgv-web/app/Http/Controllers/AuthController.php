<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tầng giao tiếp / điều phối (PL / Controller): Xác thực & chuyển ngữ cảnh rạp/vai trò.
 */
class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $identifier = (string) $request->input('identifier', '');
        $password = (string) $request->input('password', '');

        if (trim($identifier) === '' || trim($password) === '') {
            return back()->with('toast_error', 'Vui lòng nhập đầy đủ tài khoản và mật khẩu.')->withInput();
        }

        $res = $this->authService->login($identifier, $password);
        if (! $res['ok']) {
            return back()->with('toast_error', $res['message'])->withInput();
        }

        return redirect($res['redirect'])->with('toast_success', $res['message']);
    }

    public function logout(): RedirectResponse
    {
        $this->authService->logout();

        return redirect()->route('auth.login')->with('toast_info', 'Đã đăng xuất khỏi tài khoản.');
    }

    public function showRegister(): View
    {
        return view('auth.register', [
            'step' => session('register_step', 'info'),
            'draft' => session('register_draft', [
                'ho_ten' => 'Nguyễn Minh Anh',
                'so_dien_thoai' => '0909123456',
                'ngay_sinh' => '15/08/2004',
                'email' => 'minhanh@gmail.com',
            ]),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $action = (string) $request->input('action', 'send_otp');

        if ($action === 'back') {
            session()->forget('register_step');

            return redirect()->route('auth.register');
        }

        if ($action === 'send_otp') {
            $name = trim((string) $request->input('ho_ten', ''));
            $phone = trim((string) $request->input('so_dien_thoai', ''));
            $email = trim((string) $request->input('email', ''));
            $dob = trim((string) $request->input('ngay_sinh', '15/08/2004'));
            $password = (string) $request->input('password', 'cgv2026demo');
            $agreed = $request->boolean('agreed');

            session(['register_draft' => [
                'ho_ten' => $name,
                'so_dien_thoai' => $phone,
                'ngay_sinh' => $dob,
                'email' => $email,
                'password' => $password,
            ]]);

            if ($name === '') {
                return back()->with('toast_error', 'Vui lòng nhập họ và tên.');
            }
            if ($phone === '') {
                return back()->with('toast_error', 'Vui lòng kiểm tra lại số điện thoại.');
            }
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return back()->with('active_modal', 'email-invalid');
            }
            if (strlen($password) < 6) {
                return back()->with('toast_error', 'Mật khẩu cần ít nhất 6 ký tự.');
            }
            if (! $agreed) {
                return back()->with('toast_error', 'Bạn cần đồng ý Điều khoản & Chính sách Hội viên CGV.');
            }

            session(['register_step' => 'otp']);

            return redirect()->route('auth.register')->with('toast_success', "Đã gửi mã OTP 6 chữ số đến {$phone}");
        }

        $otp = preg_replace('/\D/', '', (string) $request->input('otp', ''));
        if (strlen($otp) !== 6) {
            return back()->with('toast_error', 'Vui lòng nhập đủ 6 chữ số OTP.');
        }

        $draft = session('register_draft', [
            'ho_ten' => 'Nguyễn Minh Anh',
            'so_dien_thoai' => '0909123456',
            'ngay_sinh' => '15/08/2004',
            'email' => 'minhanh@gmail.com',
            'password' => 'cgv2026demo',
        ]);

        $this->authService->registerMember($draft);
        session()->forget(['register_step', 'register_draft']);

        return redirect()->route('home')->with('toast_success', 'Kích hoạt tài khoản hội viên CGV thành công!');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $action = (string) $request->input('action', 'submit');
        $account = trim((string) $request->input('account', 'minhanh@gmail.com'));

        if ($action === 'send_otp') {
            if ($account === '') {
                return back()->with('toast_error', 'Vui lòng nhập số điện thoại hoặc email đã đăng ký.')->withInput();
            }

            return back()->with('toast_success', "Đã gửi mã OTP khôi phục đến {$account}")->withInput();
        }

        $otp = preg_replace('/\D/', '', (string) $request->input('otp', ''));
        if (strlen($otp) !== 6) {
            return back()->with('toast_error', 'Mã OTP xác nhận cần đủ 6 chữ số.')->withInput();
        }

        $newPw = (string) $request->input('new_password', '');
        $confirm = (string) $request->input('confirm_password', '');
        if (strlen($newPw) < 8) {
            return back()->with('toast_error', 'Mật khẩu mới cần ít nhất 8 ký tự, gồm chữ và số.')->withInput();
        }
        if ($newPw !== $confirm) {
            return back()->with('toast_error', 'Mật khẩu nhập lại chưa khớp.')->withInput();
        }

        $res = $this->authService->resetPassword($account, $newPw);
        if (! $res['ok']) {
            return back()->with('toast_error', $res['message'])->withInput();
        }

        return redirect()->route('auth.login')->with('toast_success', $res['message']);
    }

    public function switchContext(Request $request): RedirectResponse
    {
        if ($request->filled('cinema')) {
            session(['selected_cinema' => $request->input('cinema')]);
        }
        if ($request->filled('city')) {
            session(['selected_city' => $request->input('city')]);
        }
        if ($request->filled('role')) {
            session(['auth_role' => $request->input('role')]);
        }
        if ($request->filled('redirect')) {
            return redirect((string) $request->input('redirect'));
        }

        return back();
    }
}
