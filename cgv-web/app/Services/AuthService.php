<?php

namespace App\Services;

use App\Models\KhachHang;
use App\Models\NhanVien;
use App\Models\ThamSo;
use App\Models\TheHoiVien;
use App\Repositories\KhachHangRepository;
use App\Support\CgvFormat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Tầng nghiệp vụ (BLL / BUS): Xác thực khách hàng/nhân viên, đăng ký hội viên OTP và ngữ cảnh phiên làm việc.
 */
class AuthService
{
    public function __construct(private KhachHangRepository $customerRepo) {}

    /**
     * Đăng nhập thống nhất theo SĐT/Email (Khách hàng) hoặc Mã/Tên đăng nhập NV/QL (Nhân viên).
     *
     * @return array{ok: bool, role: string, redirect: string, message: string}
     */
    public function login(string $identifier, string $password): array
    {
        $clean = trim($identifier);
        $upper = strtoupper($clean);

        $staff = $this->customerRepo->findStaffByUsername($clean)
            ?? ((str_starts_with($upper, 'NV') || str_starts_with($upper, 'QL')) ? NhanVien::with('quyens')->whereRaw('UPPER(ma_nv) = ?', [$upper])->first() : null);

        if ($staff && Hash::check($password, $staff->mat_khau_bam)) {
            $isManager = str_contains($staff->chuc_vu, 'Quản lý')
                || str_contains($staff->chuc_vu, 'Kế toán')
                || str_starts_with($staff->ma_nv, 'QL');
            session([
                'auth_role' => $isManager ? 'manager' : 'staff',
                'auth_staff_id' => $staff->ma_nv,
                'auth_staff_name' => $staff->ho_ten,
                'auth_staff_sub' => $staff->chuc_vu.' · '.$staff->ca_lam_viec,
            ]);

            return [
                'ok' => true,
                'role' => $isManager ? 'manager' : 'staff',
                'redirect' => $isManager ? route('admin.movies') : route('ops.overview'),
                'message' => 'Đã đăng nhập Không gian '.($isManager ? 'quản trị' : 'vận hành')." — {$staff->ho_ten}",
            ];
        }

        $kh = $this->customerRepo->findByPhoneOrEmail($clean);
        if ($kh && $password !== '' && Hash::check($password, $kh->mat_khau_bam)) {
            $card = $kh->theHoiVien;
            session([
                'auth_role' => 'customer',
                'auth_customer_id' => $kh->ma_kh,
            ]);

            return [
                'ok' => true,
                'role' => 'customer',
                'redirect' => route('home'),
                'message' => "Chào mừng {$kh->ho_ten} (".($card?->hang_the ?? 'Member').') quay trở lại!',
            ];
        }

        return [
            'ok' => false,
            'role' => 'customer',
            'redirect' => route('auth.login'),
            'message' => 'Thông tin đăng nhập hoặc mật khẩu chưa chính xác.',
        ];
    }

    public function registerMember(array $input): KhachHang
    {
        $existing = $this->customerRepo->findByPhoneOrEmail($input['so_dien_thoai'])
            ?? $this->customerRepo->findByPhoneOrEmail($input['email']);

        if ($existing) {
            session(['auth_role' => 'customer', 'auth_customer_id' => $existing->ma_kh]);

            return $existing;
        }

        return DB::transaction(function () use ($input) {
            $next = KhachHang::count() + 1;
            $maKh = 'KH'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            while (KhachHang::find($maKh)) {
                $next++;
                $maKh = 'KH'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            }

            $dob = CgvFormat::parseDate($input['ngay_sinh'] ?? null, '2004-08-15') ?? '2004-08-15';

            $kh = KhachHang::create([
                'ma_kh' => $maKh,
                'ho_ten' => $input['ho_ten'],
                'so_dien_thoai' => $input['so_dien_thoai'],
                'email' => $input['email'],
                'ngay_sinh' => $dob,
                'mat_khau_bam' => Hash::make($input['password']),
            ]);

            TheHoiVien::create([
                'ma_the' => 'CGV-HV-'.random_int(100000, 999999),
                'ma_kh' => $kh->ma_kh,
                'hang_the' => 'Member',
                'diem_tich_luy' => 0,
                'tong_chi_tieu_nam' => 0,
                'nguong_vip' => ThamSo::intValue('NGUONG_VIP', 10000000),
                'trang_thai' => 'Hoạt động',
            ]);

            session(['auth_role' => 'customer', 'auth_customer_id' => $kh->ma_kh]);

            return $kh->fresh('theHoiVien');
        });
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function resetPassword(string $account, string $newPassword): array
    {
        $clean = trim($account);
        if ($clean === '') {
            return ['ok' => false, 'message' => 'Vui lòng nhập số điện thoại hoặc email đã đăng ký.'];
        }

        $kh = $this->customerRepo->findByPhoneOrEmail($clean);
        if ($kh) {
            $kh->update(['mat_khau_bam' => Hash::make($newPassword)]);

            return ['ok' => true, 'message' => 'Đã cập nhật mật khẩu mới thành công!'];
        }

        $staff = $this->customerRepo->findStaffByUsername($clean);
        if ($staff) {
            $staff->update(['mat_khau_bam' => Hash::make($newPassword)]);

            return ['ok' => true, 'message' => 'Đã cập nhật mật khẩu nhân viên thành công!'];
        }

        return ['ok' => false, 'message' => 'Không tìm thấy tài khoản khớp với thông tin đã nhập.'];
    }

    public function logout(): void
    {
        session()->forget([
            'auth_role',
            'auth_customer_id',
            'auth_staff_id',
            'auth_staff_name',
            'auth_staff_sub',
            'booking_draft',
        ]);
    }
}
