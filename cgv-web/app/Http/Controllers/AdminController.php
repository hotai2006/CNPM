<?php

namespace App\Http\Controllers;

use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\Voucher;
use App\Repositories\BangGiaKhuyenMaiRepository;
use App\Repositories\KhachHangRepository;
use App\Repositories\PhimRepository;
use App\Repositories\PhongGheRepository;
use App\Repositories\SuatChieuRepository;
use App\Services\CinemaAdminService;
use App\Services\OperationsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

/**
 * Tầng giao tiếp / điều phối (PL / Controller): Quản trị & Báo cáo (03 QUẢN TRỊ).
 */
class AdminController extends Controller
{
    public function __construct(
        private PhimRepository $phimRepo,
        private PhongGheRepository $roomRepo,
        private SuatChieuRepository $showtimeRepo,
        private BangGiaKhuyenMaiRepository $pricingRepo,
        private KhachHangRepository $customerRepo,
        private CinemaAdminService $adminService,
        private OperationsService $opsService,
    ) {}

    public function movies(Request $request): View
    {
        $search = $request->input('q');
        $statusFilter = $request->input('status', 'Đang chiếu');
        $formatFilter = $request->input('format', 'Tất cả định dạng');

        $movies = $this->phimRepo->filter($search, $statusFilter, $formatFilter);
        $allMovies = $this->phimRepo->allOrdered();
        $selectedMovie = $allMovies->firstWhere('ma_phim', $request->input('movie'))
            ?? $movies->first()
            ?? $allMovies->first();

        $rooms = $this->roomRepo->allRooms();
        $cinemas = $this->roomRepo->allCinemas();
        $showtimes = $this->showtimeRepo->allWithRelations();
        $cinemaFilter = (string) $request->input('cinema', 'ALL');
        $showStatusFilter = (string) $request->input('sched_status_filter', 'ALL');

        $filteredShowtimes = $showtimes->filter(function ($st) use ($cinemaFilter, $showStatusFilter) {
            if ($cinemaFilter !== 'ALL' && $st->phongChieu?->ma_rap !== $cinemaFilter && $st->phongChieu?->rapChieu?->ten_rap !== $cinemaFilter) {
                return false;
            }
            if ($showStatusFilter !== 'ALL' && $st->trang_thai !== $showStatusFilter) {
                return false;
            }

            return true;
        })->values();
        $scheduleRows = $filteredShowtimes->take(15);
        $selectedSchedule = $showtimes->firstWhere('ma_suat', $request->input('schedule')) ?? $scheduleRows->first();

        return view('admin.movies', [
            'movies' => $movies,
            'selectedMovie' => $selectedMovie,
            'cinemas' => $cinemas,
            'cinemaFilter' => $cinemaFilter,
            'showStatusFilter' => $showStatusFilter,
            'rooms' => $rooms,
            'scheduleRows' => $scheduleRows,
            'selectedSchedule' => $selectedSchedule,
            'selectedScheduleId' => $selectedSchedule?->ma_suat,
            'search' => $search ?? '',
            'statusFilter' => $statusFilter,
            'formatFilter' => $formatFilter,
            'conflictStatus' => session('schedule_check'),
            'staffName' => session('auth_staff_name', 'Phạm Tuấn'),
            'staffSub' => session('auth_staff_sub', 'Quản lý rạp'),
        ]);
    }

    public function submitMovies(Request $request): RedirectResponse
    {
        $action = (string) $request->input('action', 'save_movie');

        if ($action === 'add_movie') {
            $next = Phim::count() + 1;
            $code = 'PH'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            while (Phim::find($code)) {
                $next++;
                $code = 'PH'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            }
            $mv = $this->adminService->saveMovie([
                'ma_phim' => $code,
                'ten_phim' => trim((string) $request->input('ten_phim', '')) ?: ('Phim mới '.$code),
                'the_loai' => $request->input('the_loai', 'Tâm lý, Hành động'),
                'thoi_luong' => $request->input('thoi_luong', 120),
                'nhan_do_tuoi' => $request->input('nhan_do_tuoi', 'T16'),
                'ngon_ngu' => $request->input('ngon_ngu', 'Phụ đề Tiếng Việt'),
                'ngay_khoi_chieu' => $request->input('ngay_khoi_chieu', now('Asia/Ho_Chi_Minh')->format('Y-m-d')),
                'dinh_dang_ho_tro' => $request->input('dinh_dang_ho_tro', ['2D Phụ đề', '3D', 'IMAX', '4DX']),
                'trailer_url' => $request->input('trailer_url'),
                'trang_thai' => $request->input('trang_thai', 'Đang chiếu'),
            ]);

            return redirect()->route('admin.movies', ['movie' => $mv->ma_phim, 'status' => 'Tất cả'])
                ->with('toast_success', "Đã thêm phim mới {$mv->ma_phim} ({$mv->ten_phim})");
        }

        if ($action === 'delete_movie') {
            if (Phim::count() <= 1) {
                return back()->with('toast_error', 'Cần giữ lại ít nhất 1 phim trong danh mục.');
            }
            $maPhim = (string) $request->input('ma_phim');
            $this->phimRepo->deleteById($maPhim);

            return redirect()->route('admin.movies')->with('toast_success', "Đã xóa phim {$maPhim}");
        }

        if ($action === 'check_schedule') {
            $check = $this->adminService->validateSchedule(
                (string) $request->input('sched_movie', 'PH01'),
                (string) $request->input('sched_room', 'P03'),
                (string) $request->input('sched_date', '30/11/2026'),
                (string) $request->input('sched_time', '19:45'),
                $request->filled('edit_ma_suat') ? (string) $request->input('edit_ma_suat') : null
            );

            $resp = back()->withInput()->with('schedule_check', ['ok' => $check['ok'], 'message' => $check['message']]);

            return $check['ok']
                ? $resp->with('toast_success', $check['message'])
                : $resp->with('active_modal', 'schedule-conflict')->with('toast_warning', $check['message']);
        }

        if ($action === 'publish_schedule') {
            try {
                $suat = $this->adminService->publishShowtime(
                    (string) $request->input('sched_movie', 'PH01'),
                    (string) $request->input('sched_room', 'P03'),
                    (string) $request->input('sched_date', '30/11/2026'),
                    (string) $request->input('sched_time', '22:15'),
                    $request->input('sched_format'),
                    (string) $request->input('sched_status', 'Mở bán')
                );

                return redirect()->route('admin.movies', ['movie' => $suat->ma_phim, 'schedule' => $suat->ma_suat])
                    ->with('schedule_check', ['ok' => true, 'message' => '✓ Đã công bố '.$suat->ma_suat.' ('.$suat->trang_thai.')'])
                    ->with('toast_success', "Đã lập lịch {$suat->ma_suat} ({$suat->bat_dau->format('H:i d/m')} · {$suat->trang_thai})");
            } catch (Throwable $e) {
                return back()->withInput()
                    ->with('schedule_check', ['ok' => false, 'message' => $e->getMessage()])
                    ->with('active_modal', 'schedule-conflict');
            }
        }

        if ($action === 'update_schedule') {
            try {
                $maSuat = (string) $request->input('edit_ma_suat');
                $suat = $this->adminService->updateShowtime(
                    $maSuat,
                    (string) $request->input('sched_movie', 'PH01'),
                    (string) $request->input('sched_room', 'P03'),
                    (string) $request->input('sched_date', '30/11/2026'),
                    (string) $request->input('sched_time', '22:15'),
                    $request->input('sched_format'),
                    (string) $request->input('sched_status', 'Mở bán')
                );

                return redirect()->route('admin.movies', ['movie' => $suat->ma_phim, 'schedule' => $suat->ma_suat])
                    ->with('toast_success', "Đã cập nhật suất {$suat->ma_suat} ({$suat->trang_thai}).");
            } catch (Throwable $e) {
                return back()->withInput()
                    ->with('schedule_check', ['ok' => false, 'message' => $e->getMessage()])
                    ->with('active_modal', 'schedule-conflict');
            }
        }

        if ($action === 'toggle_showtime_status') {
            $maSuat = (string) $request->input('ma_suat');
            $suat = \App\Models\SuatChieu::findOrFail($maSuat);
            $nextStatus = $suat->trang_thai === 'Mở bán' ? 'Ngừng mở bán' : 'Mở bán';
            $this->showtimeRepo->updateShowtime($maSuat, ['trang_thai' => $nextStatus]);

            return redirect()->route('admin.movies', ['movie' => $suat->ma_phim, 'schedule' => $suat->ma_suat])
                ->with('toast_success', "Đã chuyển trạng thái suất {$maSuat} sang «{$nextStatus}».");
        }

        $mv = $this->adminService->saveMovie($request->only([
            'ma_phim', 'ten_phim', 'the_loai', 'thoi_luong', 'nhan_do_tuoi', 'ngon_ngu', 'ngay_khoi_chieu', 'dinh_dang_ho_tro', 'trailer_url', 'trang_thai',
        ]));

        return redirect()->route('admin.movies', ['movie' => $mv->ma_phim, 'status' => 'Tất cả'])
            ->with('toast_success', "Đã lưu hồ sơ phim {$mv->ten_phim}.");
    }

    public function rooms(Request $request): View
    {
        $search = $request->input('q');
        $cinemaFilter = (string) $request->input('cinema', 'ALL');
        $cinemas = $this->roomRepo->allCinemas();
        $rooms = $this->roomRepo->allRooms($search, $cinemaFilter);
        $activeRoom = $rooms->firstWhere('ma_phong', $request->input('room'))
            ?? $rooms->firstWhere('ma_phong', 'P03')
            ?? $rooms->first();
        $activeCinema = $cinemas->firstWhere('ma_rap', $cinemaFilter !== 'ALL' ? $cinemaFilter : $activeRoom?->ma_rap)
            ?? $cinemas->first();

        $seatMap = [];
        if ($activeRoom) {
            foreach ($activeRoom->ghes as $g) {
                $seatMap[$g->hang_ghe.$g->so_thu_tu] = [
                    'type' => $g->loai_ghe,
                    'status' => $g->trang_thai,
                ];
            }
        }

        return view('admin.rooms', [
            'cinemas' => $cinemas,
            'cinemaFilter' => $cinemaFilter,
            'activeCinema' => $activeCinema,
            'rooms' => $rooms,
            'room' => $activeRoom,
            'seatMap' => $seatMap,
            'roomSearch' => $search ?? '',
            'brush' => session('room_brush', 'vip'),
            'staffName' => session('auth_staff_name', 'Phạm Tuấn'),
            'staffSub' => session('auth_staff_sub', 'Quản lý rạp'),
        ]);
    }

    public function submitRooms(Request $request): RedirectResponse
    {
        $action = (string) $request->input('action', 'save_room');
        $maPhong = (string) $request->input('ma_phong', 'P03');

        if ($action === 'save_cinema' || $action === 'add_cinema') {
            $cinema = $this->adminService->saveCinema([
                'ma_rap' => $action === 'add_cinema' ? '' : $request->input('ma_rap'),
                'ten_rap' => $request->input('ten_rap', 'CGV Rạp Mới'),
                'thanh_pho' => $request->input('thanh_pho', 'TP. Hồ Chí Minh'),
                'dia_chi' => $request->input('dia_chi', 'Đang cập nhật địa chỉ'),
                'so_dien_thoai' => $request->input('so_dien_thoai', '19006017'),
                'phu_thu_rap' => (int) $request->input('phu_thu_rap', 0),
            ]);

            return redirect()->route('admin.rooms', ['cinema' => $cinema->ma_rap])
                ->with('toast_success', "Đã lưu thông tin rạp {$cinema->ten_rap} ({$cinema->ma_rap}).");
        }

        if ($action === 'paint_seat') {
            $brush = (string) $request->input('brush', 'vip');
            session(['room_brush' => $brush]);
            $this->adminService->paintSeat($maPhong, (string) $request->input('seat_code'), $brush);

            return redirect()->route('admin.rooms', ['room' => $maPhong, 'cinema' => $request->input('cinema', 'ALL')]);
        }

        if ($action === 'add_room') {
            $next = PhongChieu::count() + 1;
            $code = 'P'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            while (PhongChieu::find($code)) {
                $next++;
                $code = 'P'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            }
            $rows = max(4, min(10, (int) $request->input('so_hang', 10)));
            $cols = max(4, min(14, (int) $request->input('so_cot', 12)));
            $created = $this->roomRepo->createRoom([
                'ma_phong' => $code,
                'ma_rap' => $request->input('ma_rap', 'RAP01'),
                'ten_phong' => trim((string) $request->input('ten_phong', '')) ?: ('Phòng '.$next),
                'dinh_dang_phong' => $request->input('dinh_dang_phong', '2D'),
                'so_hang' => $rows,
                'so_cot' => $cols,
                'so_ghe' => $rows * $cols,
                'trang_thai' => $request->input('trang_thai', 'Hoạt động'),
            ]);

            return redirect()->route('admin.rooms', ['room' => $created->ma_phong, 'cinema' => $created->ma_rap])
                ->with('toast_success', "Đã tạo phòng chiếu mới {$created->ma_phong} ({$rows}×{$cols})");
        }

        if ($action === 'delete_room') {
            $hasSoldTickets = \App\Models\Ve::whereHas('ghe', fn ($q) => $q->where('ma_phong', $maPhong))
                ->whereIn('trang_thai', ['Đã bán', 'Đã sử dụng', 'Đang giữ'])
                ->exists();
            if ($hasSoldTickets) {
                return back()->with('toast_error', "Không thể xóa phòng {$maPhong} vì đang có vé đã bán hoặc đang giữ.");
            }
            $this->roomRepo->deleteRoom($maPhong);

            return redirect()->route('admin.rooms')->with('toast_success', "Đã xóa phòng {$maPhong}");
        }

        $room = $this->roomRepo->updateRoom($maPhong, [
            'ma_rap' => $request->input('ma_rap', PhongChieu::find($maPhong)?->ma_rap ?? 'RAP01'),
            'ten_phong' => $request->input('ten_phong', 'Phòng '.$maPhong),
            'dinh_dang_phong' => $request->input('dinh_dang_phong', 'IMAX'),
            'trang_thai' => $request->input('trang_thai', 'Hoạt động'),
        ]);

        return redirect()->route('admin.rooms', ['room' => $room->ma_phong, 'cinema' => $request->input('cinema', 'ALL')])
            ->with('toast_success', "Đã lưu thông tin {$room->ten_phong}");
    }

    public function pricing(Request $request): View
    {
        $dayFilter = (string) $request->input('day_type', 'ALL');
        $formatFilter = (string) $request->input('format', 'ALL');
        $seatTypeFilter = (string) $request->input('seat_type', 'ALL');

        $rules = $this->pricingRepo->filterPricingRules($dayFilter, $formatFilter, $seatTypeFilter);
        $combos = $this->pricingRepo->allCombos();
        $vouchers = $this->pricingRepo->filterVouchers();

        return view('admin.pricing', [
            'pricingRules' => $rules,
            'activeRule' => $rules->firstWhere('ma_bang_gia', $request->input('rule')) ?? $rules->first(),
            'dayFilter' => $dayFilter,
            'formatFilter' => $formatFilter,
            'seatTypeFilter' => $seatTypeFilter,
            'combos' => $combos,
            'activeCombo' => $combos->firstWhere('ma_combo', $request->input('combo', 'CB01')) ?? $combos->first(),
            'vouchers' => $vouchers,
            'activeVoucher' => $vouchers->firstWhere('ma_voucher', $request->input('voucher', 'CGV-GOLD-50K')) ?? $vouchers->first(),
            'staffName' => session('auth_staff_name', 'Phạm Tuấn'),
            'staffSub' => session('auth_staff_sub', 'Quản lý rạp'),
        ]);
    }

    public function submitPricing(Request $request): RedirectResponse
    {
        $action = (string) $request->input('action');

        if ($action === 'delete_rule') {
            if (\App\Models\BangGia::count() <= 1) {
                return back()->with('toast_error', 'Cần giữ lại ít nhất 1 quy tắc bảng giá.');
            }
            $code = (string) $request->input('ma_bang_gia');
            $this->pricingRepo->deletePricingRule($code);

            return redirect()->route('admin.pricing')->with('toast_success', "Đã xóa mức giá {$code}");
        }

        if ($action === 'save_rule' || $action === 'add_rule') {
            if ($action === 'add_rule') {
                $nextBg = \App\Models\BangGia::count() + 1;
                $code = 'BG'.str_pad((string) $nextBg, 2, '0', STR_PAD_LEFT);
                while (\App\Models\BangGia::find($code)) {
                    $nextBg++;
                    $code = 'BG'.str_pad((string) $nextBg, 2, '0', STR_PAD_LEFT);
                }
            } else {
                $code = (string) $request->input('ma_bang_gia', 'BG03');
            }

            $price = (int) preg_replace('/\D/', '', (string) $request->input('gia_co_ban', '135000')) ?: 135000;
            $fromDate = $this->showtimeRepo->normalizeDateYmd($request->input('hieu_luc_tu'));
            $toDate = $this->showtimeRepo->normalizeDateYmd($request->input('hieu_luc_den'));

            $this->pricingRepo->upsertPricingRule([
                'ma_bang_gia' => $code,
                'loai_ghe' => $request->input('loai_ghe', 'VIP'),
                'dinh_dang' => $request->input('dinh_dang', 'IMAX'),
                'loai_ngay' => $request->input('loai_ngay', 'Cuối tuần'),
                'khung_gio' => $request->input('khung_gio', 'Sau 17:00'),
                'gia_co_ban' => $price,
                'hieu_luc_tu' => $fromDate,
                'hieu_luc_den' => $toDate,
                'trang_thai' => $request->input('trang_thai_gia', 'Đang áp dụng'),
            ]);

            return redirect()->route('admin.pricing', ['rule' => $code])
                ->with('toast_success', ($action === 'add_rule' ? 'Đã thêm mức giá ' : 'Đã lưu giá vé ').$code.' ('.\App\Support\CgvFormat::vnd($price).' · chỉ áp dụng cho đơn mới)');
        }

        if ($action === 'save_combo') {
            $code = (string) $request->input('ma_combo', 'CB01');
            $existing = \App\Models\Combo::find($code);
            $price = (int) preg_replace('/\D/', '', (string) $request->input('don_gia', '89000')) ?: 89000;
            $this->pricingRepo->upsertCombo([
                'ma_combo' => $code,
                'ten_combo' => $request->input('ten_combo', 'My Combo'),
                'mo_ta' => $request->input('mo_ta', ''),
                'don_gia' => $price,
                'hinh_anh' => $existing?->hinh_anh ?? '/images/combo-my.jpg',
                'trang_thai' => $request->input('trang_thai', 'Đang bán'),
            ]);

            return redirect()->route('admin.pricing', ['combo' => $code])
                ->with('toast_success', 'Đã lưu combo '.$request->input('ten_combo'));
        }

        if ($action === 'save_voucher' || $action === 'add_voucher') {
            $code = $action === 'add_voucher'
                ? 'CGV-NEW-'.random_int(10, 99)
                : strtoupper(trim((string) $request->input('ma_voucher', 'CGV-GOLD-50K')));
            $existing = Voucher::find($code);
            $disp = (string) $request->input('hien_thi_giam', '50.000 đ');
            $isPct = str_contains($disp, '%') || $request->input('loai_giam') === 'percent';
            $val = (int) preg_replace('/\D/', '', $disp) ?: 50000;

            $this->pricingRepo->upsertVoucher([
                'ma_voucher' => $code,
                'tieu_de' => $existing?->tieu_de ?? $code,
                'badge' => $existing?->badge ?? $code,
                'hien_thi_giam' => $disp,
                'loai_giam' => $isPct ? 'percent' : 'fixed',
                'gia_tri_giam' => $val,
                'don_toi_thieu' => $existing?->don_toi_thieu ?? 150000,
                'han_su_dung' => str_contains((string) $request->input('han_su_dung', ''), '/')
                    ? \Carbon\Carbon::createFromFormat('d/m/Y', trim((string) $request->input('han_su_dung')))->format('Y-m-d')
                    : ($existing?->han_su_dung?->format('Y-m-d') ?? '2026-12-31'),
                'so_luot_con_lai' => $existing?->so_luot_con_lai ?? 5,
                'quy_tac' => $existing?->quy_tac ?? ['Áp dụng cho hóa đơn vé CGV.'],
                'trang_thai' => $request->input('trang_thai', 'Còn hiệu lực'),
                'da_luu' => $existing?->da_luu ?? false,
            ]);

            return redirect()->route('admin.pricing', ['voucher' => $code])
                ->with('toast_success', ($action === 'add_voucher' ? 'Đã tạo voucher mới ' : 'Đã lưu voucher ').$code);
        }

        return back();
    }

    public function people(Request $request): View
    {
        $members = $this->customerRepo->filterMembers($request->input('mq'), $request->input('tier'));
        $staff = $this->customerRepo->filterStaff($request->input('sq'), $request->input('role'));

        $activeMember = $members->firstWhere('ma_kh', $request->input('member')) ?? $members->first();
        $activeStaff = $staff->firstWhere('ma_nv', $request->input('staff')) ?? $staff->first();

        return view('admin.people', [
            'members' => $members,
            'activeMember' => $activeMember,
            'staff' => $staff,
            'activeStaff' => $activeStaff,
            'memberSearch' => $request->input('mq', ''),
            'tierFilter' => $request->input('tier', 'ALL'),
            'staffSearch' => $request->input('sq', ''),
            'roleFilter' => $request->input('role', 'ALL'),
            'staffName' => session('auth_staff_name', 'Phạm Tuấn'),
            'staffSub' => session('auth_staff_sub', 'Quản lý rạp'),
        ]);
    }

    public function submitPeople(Request $request): RedirectResponse
    {
        $action = (string) $request->input('action');

        if ($action === 'save_member' || $action === 'toggle_lock_member') {
            $maKh = (string) $request->input('ma_kh', 'KH01');
            $kh = $this->customerRepo->findCustomerWithCard($maKh);

            if ($action === 'toggle_lock_member') {
                $next = $kh->theHoiVien?->trang_thai === 'Đã khóa' ? 'Hoạt động' : 'Đã khóa';
                $this->customerRepo->updateCustomerAndCard($maKh, [], ['trang_thai' => $next]);

                return redirect()->route('admin.people', ['member' => $maKh])
                    ->with('toast_warning', $next === 'Đã khóa' ? "Đã khóa tạm thẻ {$kh->theHoiVien?->ma_the}" : "Đã mở khóa thẻ {$kh->theHoiVien?->ma_the}");
            }

            $dob = str_contains((string) $request->input('ngay_sinh'), '/')
                ? \Carbon\Carbon::createFromFormat('d/m/Y', trim((string) $request->input('ngay_sinh')))->format('Y-m-d')
                : $request->input('ngay_sinh');

            $this->customerRepo->updateCustomerAndCard($maKh, [
                'ho_ten' => $request->input('ho_ten'),
                'so_dien_thoai' => $request->input('so_dien_thoai'),
                'email' => $request->input('email'),
                'ngay_sinh' => $dob,
            ], [
                'hang_the' => $request->input('hang_the', 'VIP'),
                'diem_tich_luy' => max(0, (int) preg_replace('/\D/', '', (string) $request->input('diem_tich_luy'))),
            ]);

            return redirect()->route('admin.people', ['member' => $maKh])
                ->with('toast_success', 'Đã lưu hồ sơ hội viên '.$request->input('ho_ten'));
        }

        if ($action === 'add_staff') {
            $nextCode = 'NV0'.(\App\Models\NhanVien::count() + 1);
            $nv = $this->customerRepo->upsertStaffWithPermissions([
                'ma_nv' => $nextCode,
                'ma_rap' => 'RAP01',
                'ho_ten' => 'Phạm Minh Khoa',
                'chuc_vu' => 'Nhân viên bán vé',
                'ca_lam_viec' => 'Ca sáng',
                'ten_dang_nhap' => $nextCode,
                'mat_khau_bam' => bcrypt('cgv2026demo'),
                'trang_thai' => 'Hoạt động',
            ], ['BAN_VE_HOAN_VE', 'TRA_CUU_HOI_VIEN']);

            return redirect()->route('admin.people', ['staff' => $nv->ma_nv])
                ->with('toast_success', "Đã thêm nhân viên mới {$nextCode}");
        }

        $maNv = (string) $request->input('ma_nv', 'NV01');
        $perms = [];
        if ($request->boolean('perm_pos')) {
            $perms[] = 'BAN_VE_HOAN_VE';
        }
        if ($request->boolean('perm_member')) {
            $perms[] = 'TRA_CUU_HOI_VIEN';
        }
        if ($request->boolean('perm_reconcile')) {
            $perms[] = 'LICH_CHIEU_DOI_SOAT';
        }

        $nv = $this->customerRepo->upsertStaffWithPermissions([
            'ma_nv' => $maNv,
            'ma_rap' => 'RAP01',
            'chuc_vu' => str_replace(' (Box Office)', '', (string) $request->input('chuc_vu', 'Nhân viên bán vé')),
            'ca_lam_viec' => str_contains((string) $request->input('ca_lam_viec'), 'Ca tối') ? 'Ca tối' : (string) $request->input('ca_lam_viec', 'Ca sáng'),
        ], $perms);

        return redirect()->route('admin.people', ['staff' => $nv->ma_nv])
            ->with('toast_success', "Đã cập nhật quyền cho {$nv->ho_ten}");
    }

    public function reports(Request $request): View
    {
        $reconciliations = $this->pricingRepo->allReconciliations();
        $selectedRecon = $reconciliations->firstWhere('ma_bb', $request->input('bb')) ?? $reconciliations->first();

        $filters = [
            'cinema' => $request->input('cinema', 'ALL'),
            'shift' => $request->input('shift', 'Tất cả các ca'),
            'channel' => $request->input('channel', 'ALL'),
            'date_from' => $request->input('date_from', $request->input('date', '')),
            'date_to' => $request->input('date_to', $request->input('date', '')),
            'pending_q' => $request->input('pending_q', ''),
        ];
        $analytics = $this->adminService->buildReportAnalytics($filters);

        return view('admin.reports', [
            'cinemas' => $this->roomRepo->allCinemas(),
            'reconciliations' => $reconciliations,
            'selectedRecon' => $selectedRecon,
            'kpis' => $analytics['kpis'],
            'transactions' => $analytics['transactions'],
            'pendingOrders' => $analytics['pendingOrders'],
            'chartBars' => $analytics['chartBars'],
            'roomOccupancy' => $analytics['roomOccupancy'],
            'dateFrom' => (string) $filters['date_from'],
            'dateTo' => (string) $filters['date_to'],
            'shiftFilter' => (string) $filters['shift'],
            'cinemaFilter' => (string) $filters['cinema'],
            'channelFilter' => (string) $filters['channel'],
            'pendingQuery' => (string) $filters['pending_q'],
            'staffName' => session('auth_staff_name', 'Nguyễn Lan'),
            'staffSub' => session('auth_staff_sub', 'Kế toán'),
        ]);
    }

    public function approveReport(Request $request): RedirectResponse
    {
        $maBb = (string) $request->input('ma_bb', 'BB-3011-C2');
        $note = $request->input('recon_note');
        $this->opsService->approveReconciliation($maBb, session('auth_staff_id', 'QL01'), $note);

        return redirect()->route('admin.reports', ['bb' => $maBb])
            ->with('toast_success', "Đã phê duyệt kết quả đối soát {$maBb}");
    }

    public function exportCsv(Request $request): Response
    {
        $filters = [
            'cinema' => $request->input('cinema', 'ALL'),
            'shift' => $request->input('shift', 'Tất cả các ca'),
            'channel' => $request->input('channel', 'ALL'),
            'date_from' => $request->input('date_from', $request->input('date', '')),
            'date_to' => $request->input('date_to', $request->input('date', '')),
        ];
        $analytics = $this->adminService->buildReportAnalytics($filters);
        $kpis = $analytics['kpis'];

        $csvEscape = static fn (mixed $val): string => '"'.str_replace('"', '""', (string) $val).'"';

        $lines = [
            'Loai,Ma don,Thoi gian,Kenh ban,Rap,Phim,Phuong thuc,Tien ve (VND),Tien combo (VND),Giam gia (VND),Thuc thu (VND),Da hoan (VND),Trang thai',
        ];
        foreach ($analytics['transactions'] as $tx) {
            $rapName = $tx->suatChieu?->phongChieu?->rapChieu?->ten_rap ?? $tx->nhanVien?->rapChieu?->ten_rap ?? 'CGV Hùng Vương Plaza';
            $phimName = $tx->suatChieu?->phim?->ten_phim ?? 'Bắp nước F&B';
            $lines[] = implode(',', [
                $csvEscape($tx->trang_thai === 'Đã hủy' ? 'HOAN_VE' : 'BAN_HANG'),
                $csvEscape($tx->ma_don),
                $csvEscape(($tx->thoi_gian_tao ?? $tx->created_at)?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') ?? ''),
                $csvEscape($tx->kenh_ban),
                $csvEscape($rapName),
                $csvEscape($phimName),
                $csvEscape($tx->phuong_thuc ?? ''),
                (int) $tx->tong_tien_ve,
                (int) $tx->tong_tien_combo,
                (int) $tx->tien_giam_gia,
                (int) $tx->tong_thanh_toan,
                (int) $tx->so_tien_da_hoan,
                $csvEscape($tx->trang_thai),
            ]);
        }
        $lines[] = implode(',', [
            $csvEscape('TONG_HOP'),
            $csvEscape('ALL'),
            $csvEscape(($filters['date_from'] ?: 'Tất cả').' -> '.($filters['date_to'] ?: 'Hôm nay')),
            $csvEscape($filters['channel']),
            $csvEscape($filters['cinema']),
            $csvEscape('Ve='.$kpis['ticketsSold'].' | Online='.$kpis['onlineRevenue'].' | Quay='.$kpis['posRevenue']),
            $csvEscape($filters['shift']),
            (int) $kpis['ticketRevenue'],
            (int) $kpis['comboRevenue'],
            (int) $kpis['discountTotal'],
            (int) $kpis['grossRevenue'],
            (int) $kpis['refundTotal'],
            $csvEscape('Thuần='.$kpis['netRevenue']),
        ]);

        return response("\xEF\xBB\xBF".implode("\n", $lines), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="bao-cao-cgv-doi-soat.csv"',
        ]);
    }

    public function notifications(): View
    {
        return view('admin.notifications', [
            'specs' => \App\Support\CgvFormat::systemModals(),
            'staffName' => session('auth_staff_name', 'Phạm Tuấn'),
            'staffSub' => session('auth_staff_sub', 'Quản lý rạp'),
        ]);
    }
}
