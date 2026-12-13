<?php

namespace App\Http\Controllers;

use App\Repositories\BangGiaKhuyenMaiRepository;
use App\Repositories\DonHangVeRepository;
use App\Repositories\KhachHangRepository;
use App\Repositories\PhimRepository;
use App\Repositories\SuatChieuRepository;
use App\Services\BookingService;
use App\Services\OperationsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Tầng giao tiếp / điều phối (PL / Controller): Vận hành tại rạp (02 VẬN HÀNH).
 */
class OperationsController extends Controller
{
    public function __construct(
        private PhimRepository $phimRepo,
        private SuatChieuRepository $showtimeRepo,
        private DonHangVeRepository $orderRepo,
        private KhachHangRepository $customerRepo,
        private BangGiaKhuyenMaiRepository $pricingRepo,
        private BookingService $bookingService,
        private OperationsService $opsService,
    ) {}

    public function overview(): View
    {
        session(['auth_role' => 'staff']);
        $metrics = $this->opsService->computeShiftMetrics();

        return view('ops.overview', [
            'metrics' => $metrics,
            'staffName' => session('auth_staff_name', 'Phạm Tuấn'),
            'staffSub' => session('auth_staff_sub', 'Quản lý · Ca tối'),
        ]);
    }

    public function pos(Request $request): View
    {
        session(['auth_role' => 'staff']);
        $search = trim((string) $request->input('q', ''));
        $selectedDate = (string) $request->input('date', '30/11/2026');
        $showtimes = $this->showtimeRepo->allWithRelations();

        $featuredIds = ['SC-101', 'SC-202', 'SC-302'];
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $featuredShowtimes = $showtimes->filter(
                fn ($st) => str_contains(mb_strtolower(($st->phim?->ten_phim ?? '').' '.$st->ma_suat.' '.$st->dinh_dang_chieu), $needle)
            )->take(3)->values();
        } else {
            $byDate = $showtimes->filter(fn ($st) => $st->ngay_chieu?->format('d/m/Y') === $selectedDate)->values();
            $featuredShowtimes = $byDate->whereIn('ma_suat', $featuredIds)->values();
            if ($featuredShowtimes->isEmpty()) {
                $featuredShowtimes = ($byDate->isNotEmpty() ? $byDate : $showtimes)->take(3)->values();
            }
        }

        $requestedShowtimeId = (string) $request->input('showtime', $featuredShowtimes->first()?->ma_suat ?? 'SC-101');
        $activeShowtime = $this->showtimeRepo->findDetailed($requestedShowtimeId);
        if (! $featuredShowtimes->contains('ma_suat', $activeShowtime->ma_suat)) {
            $featuredShowtimes->prepend($activeShowtime);
            $featuredShowtimes = $featuredShowtimes->take(3)->values();
        }

        $seatInventory = $this->bookingService->buildSeatInventory($activeShowtime);
        $combos = $this->pricingRepo->allCombos()->where('trang_thai', 'Đang bán')->values();
        $vouchers = $this->pricingRepo->filterVouchers();
        $members = $this->customerRepo->filterMembers(null, null);

        return view('ops.pos', [
            'featuredShowtimes' => $featuredShowtimes,
            'activeShowtime' => $activeShowtime,
            'seatInventory' => $seatInventory,
            'combos' => $combos,
            'vouchers' => $vouchers,
            'members' => $members,
            'search' => $search,
            'selectedDate' => $selectedDate,
            'staffName' => session('auth_staff_name', 'Trần Hùng'),
            'staffSub' => session('auth_staff_sub', 'Ca tối · 14:00 – 22:00'),
        ]);
    }

    public function submitPos(Request $request): RedirectResponse
    {
        try {
            $seats = array_filter(explode(',', (string) $request->input('seats', '')));
            $don = $this->bookingService->completeOrder([
                'ma_suat' => $request->input('ma_suat', 'SC-101'),
                'ma_nv' => session('auth_staff_id', 'NV01'),
                'member_phone' => $request->input('member_phone'),
                'seats' => $seats,
                'combo_quantities' => $request->input('combo_quantities', []),
                'voucher_code' => $request->input('voucher_code', ''),
                'payment_method' => $request->input('payment_method', 'Tiền mặt tại quầy'),
                'is_pos' => true,
            ]);

            return redirect()->route('ops.pos', ['showtime' => $don->ma_suat])
                ->with('toast_success', "Đã xuất vé {$don->ma_ve_hien_thi} ({$don->ghe_tom_tat})");
        } catch (Throwable $e) {
            return back()->with('toast_error', $e->getMessage());
        }
    }

    public function concessions(Request $request): View
    {
        session(['auth_role' => 'staff']);
        $search = (string) $request->input('q', '');
        $combos = $this->pricingRepo->allCombos($search)->where('trang_thai', 'Đang bán')->values();

        return view('ops.concessions', [
            'combos' => $combos,
            'search' => $search,
            'lastFbOrder' => session('last_fb_order'),
            'staffName' => session('auth_staff_name', 'Trần Hùng'),
            'staffSub' => session('auth_staff_sub', 'Ca tối · 14:00 – 22:00'),
        ]);
    }

    public function submitConcessions(Request $request): RedirectResponse
    {
        $action = (string) $request->input('action', 'create');
        if ($action === 'check_pickup' || $action === 'deliver_pickup') {
            $pickupCode = trim((string) $request->input('pickup_code', '')) ?: '#FB019';
            $order = $this->orderRepo->findOrderByTicketOrOrderCode($pickupCode);
            if (! $order || (int) $order->tong_tien_combo <= 0) {
                return back()->with('toast_error', "Không tìm thấy phiếu F&B hợp lệ cho mã {$pickupCode}.");
            }
            $label = $order->ma_fb_hien_thi ?: $order->ma_don;
            if ($action === 'check_pickup') {
                return back()->with('toast_info', "Phiếu {$label} · {$order->combo_tom_tat} · Trạng thái: {$order->trang_thai}");
            }

            return back()->with('toast_success', "Đã xác nhận giao bắp cho phiếu {$label}!");
        }

        try {
            $don = $this->bookingService->createConcessionOrder(
                $request->input('combo_quantities', []),
                (string) $request->input('payment_method', 'Tiền mặt tại quầy F&B'),
                session('auth_staff_id', 'NV01')
            );

            return back()
                ->with('last_fb_order', $don->ma_don)
                ->with('toast_success', "Đã lập hóa đơn {$don->ma_don} (".\App\Support\CgvFormat::vnd($don->tong_thanh_toan).')');
        } catch (Throwable $e) {
            return back()->with('toast_error', $e->getMessage());
        }
    }

    public function refund(Request $request): View
    {
        session(['auth_role' => 'staff']);
        $hasQuery = $request->has('q') && trim((string) $request->input('q')) !== '';
        $query = $hasQuery ? trim((string) $request->input('q')) : 'VE-88412';
        $ticket = $this->orderRepo->findOrderByTicketOrOrderCode($query);

        $status = $ticket ? $this->orderRepo->resolveTicketDisplayStatus($ticket) : 'Không tìm thấy';
        $eligible = $ticket
            && (int) $ticket->tong_tien_ve > 0
            && $status !== 'Đã hoàn vé'
            && $status !== 'Đã hủy'
            && $status !== 'Đã sử dụng';

        return view('ops.refund', [
            'query' => $query,
            'ticket' => $ticket,
            'ticketStatus' => $status,
            'eligible' => $eligible,
            'staffName' => session('auth_staff_name', 'Trần Hùng'),
            'staffSub' => session('auth_staff_sub', 'Ca tối · 14:00 – 22:00'),
        ]);
    }

    public function submitRefund(Request $request): RedirectResponse
    {
        $code = (string) $request->input('ticket_code', 'VE-88412');
        $reason = (string) $request->input('reason', 'Khách đổi lịch / sai suất');
        $method = (string) $request->input('refund_method', 'Tiền mặt tại quầy');

        $res = $this->opsService->refundTicket($code, $reason, $method);

        return redirect()->route('ops.refund', ['q' => $code])
            ->with($res['ok'] ? 'toast_success' : 'toast_error', $res['message']);
    }

    public function shift(Request $request): View
    {
        session(['auth_role' => 'staff']);
        $shiftSelect = (string) $request->input('shift', 'Ca tối · 30/11/2026');
        $metrics = $this->opsService->computeShiftMetrics($shiftSelect);
        $shiftOrders = \App\Models\DonHang::with('suatChieu.phim')->latest('thoi_gian_tao')->take(6)->get();

        return view('ops.shift', [
            'metrics' => $metrics,
            'shiftSelect' => $shiftSelect,
            'shiftOrders' => $shiftOrders,
            'staffName' => session('auth_staff_name', 'Trần Hùng'),
            'staffSub' => session('auth_staff_sub', 'Ca tối · 14:00 – 22:00'),
        ]);
    }

    public function submitShift(Request $request): RedirectResponse
    {
        $shiftSelect = (string) $request->input('shift_select', 'Ca tối · 30/11/2026');
        $metrics = $this->opsService->computeShiftMetrics($shiftSelect);
        $n500 = max(0, (int) $request->input('n500', 42));
        $n200 = max(0, (int) $request->input('n200', 25));
        $n100_50 = max(0, (int) $request->input('n100_50', 38));
        $actualCounted = $n500 * 500000 + $n200 * 200000 + 2300000 + ($n100_50 - 38) * 50000;
        $maBb = $metrics['maBb'] ?? 'BB-3011-C2';

        $this->opsService->saveShiftHandover([
            'ma_bb' => $maBb,
            'ma_nv' => session('auth_staff_id', 'NV01'),
            'ca_lam_viec' => $shiftSelect,
            'system_revenue' => $metrics['cashExpected'],
            'actual_counted' => $actualCounted,
            'ghi_chu' => $request->input('diff_explanation', 'Không phát sinh chênh lệch'),
        ]);

        $manager = $request->input('receiver_manager', 'Lê Thị Mai');

        return redirect()->route('ops.shift', ['shift' => $shiftSelect])
            ->with('toast_success', "Đã chốt ca {$maBb} và gửi kế toán ({$manager})");
    }

    public function checkin(Request $request): View
    {
        session(['auth_role' => 'staff']);
        $statusFilter = $request->input('status', 'Tất cả lượt soát');
        $roomFilter = $request->input('room', 'Phòng 03 (IMAX)');
        $logs = $this->orderRepo->recentCheckInLogs($statusFilter);

        $state = session('checkin_state', [
            'stage' => 'admitted',
            'result' => [
                'code' => 'VE-88412',
                'movieTitle' => 'Lật Mặt 8',
                'ageRating' => 'C16',
                'time' => '19:45',
                'seats' => 'D4 · D5',
                'room' => '2 ghế VIP / Phòng 03 IMAX',
                'holder' => 'Nguyễn Minh Anh',
                'birthYear' => 2004,
                'note' => 'Đã ghi nhận lúc 19:32 · Không ghi nhận trùng lần nữa.',
            ],
        ]);

        if ($request->filled('stage')) {
            $state['stage'] = $request->input('stage');
            session(['checkin_state' => $state]);
        }

        return view('ops.checkin', [
            'scanStage' => $state['stage'],
            'lastResult' => $state['result'],
            'logs' => $logs,
            'roomFilter' => $roomFilter,
            'statusFilter' => $statusFilter,
            'staffName' => session('auth_staff_name', 'Lê Hoàng'),
            'staffSub' => session('auth_staff_sub', 'Ca tối · 14:00 – 22:00'),
        ]);
    }

    public function submitCheckin(Request $request): RedirectResponse
    {
        $action = (string) $request->input('action', 'inspect');
        $code = (string) $request->input('scan_code', 'VE-88412');

        if ($action === 'admit') {
            $res = $this->opsService->admitTicket($code, session('auth_staff_id', 'NV02'));
            session(['checkin_state' => ['stage' => $res['stage'], 'result' => $res['result'] ?? []]]);

            return back()->with($res['ok'] ? 'toast_success' : 'toast_error', $res['reason']);
        }

        if ($action === 'reject') {
            $current = session('checkin_state', []);
            $result = $current['result'] ?? [
                'code' => $code,
                'movieTitle' => 'Lật Mặt 8',
                'ageRating' => 'T16',
                'time' => '19:45',
                'seats' => 'D4 · D5',
                'room' => 'Phòng 03 IMAX',
                'holder' => 'Khách hàng',
                'birthYear' => 2012,
            ];
            $result['note'] = 'Đã từ chối vào phòng · Vui lòng hướng dẫn khách tại quầy hỗ trợ.';
            session(['checkin_state' => ['stage' => 'denied', 'result' => $result]]);

            return back()->with('active_modal', 'age-denied');
        }

        $res = $this->opsService->inspectTicket($code);
        session(['checkin_state' => ['stage' => $res['stage'], 'result' => $res['result']]]);

        $redirect = back()->with($res['ok'] ? 'toast_info' : 'toast_error', $res['reason']);
        if (! empty($res['modal'])) {
            $redirect->with('active_modal', $res['modal']);
        }

        return $redirect;
    }
}
