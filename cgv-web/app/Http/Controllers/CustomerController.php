<?php

namespace App\Http\Controllers;

use App\Models\ThamSo;
use App\Repositories\BangGiaKhuyenMaiRepository;
use App\Repositories\DonHangVeRepository;
use App\Repositories\KhachHangRepository;
use App\Repositories\PhimRepository;
use App\Repositories\SuatChieuRepository;
use App\Services\BookingService;
use App\Services\CinemaAdminService;
use App\Services\PayosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Tầng giao tiếp / điều phối (PL / Controller): Luồng Khách hàng (01 KHÁCH HÀNG).
 */
class CustomerController extends Controller
{
    public function __construct(
        private PhimRepository $phimRepo,
        private SuatChieuRepository $showtimeRepo,
        private DonHangVeRepository $orderRepo,
        private KhachHangRepository $customerRepo,
        private BangGiaKhuyenMaiRepository $pricingRepo,
        private BookingService $bookingService,
        private CinemaAdminService $adminService,
        private PayosService $payosService,
    ) {}

    public function explore(Request $request): View
    {
        if ($request->filled('cinema')) {
            session(['selected_cinema' => $request->input('cinema')]);
        }

        $tab = $request->input('tab', 'showing');
        $statusFilter = $tab === 'upcoming' ? 'Sắp chiếu' : 'Đang chiếu';
        $search = $request->input('q');
        $formatFilter = $request->input('format', 'ALL');
        $genreFilter = $request->input('genre', 'ALL');
        $selectedDate = $request->input('date', '30/11');

        $allMovies = $this->phimRepo->allOrdered();
        $maxHeroSlides = max(1, ThamSo::intValue('HERO_MAX_SLIDES', 3));
        $pinnedHeroCode = strtoupper(trim(ThamSo::strValue('HERO_PINNED_MOVIE', 'AUTO')));
        $activeForHero = $allMovies->where('trang_thai', '!=', 'Ngừng chiếu')->values();
        $heroPool = $activeForHero->isNotEmpty() ? $activeForHero : $allMovies->values();
        if ($pinnedHeroCode !== '' && $pinnedHeroCode !== 'AUTO') {
            $pinned = $heroPool->first(fn ($m) => strtoupper((string) $m->ma_phim) === $pinnedHeroCode)
                ?? $allMovies->first(fn ($m) => strtoupper((string) $m->ma_phim) === $pinnedHeroCode);
            if ($pinned) {
                $heroPool = collect([$pinned])
                    ->concat($heroPool->reject(fn ($m) => strtoupper((string) $m->ma_phim) === $pinnedHeroCode))
                    ->values();
            }
        }
        $heroMovies = $heroPool->take($maxHeroSlides)->values();

        $filteredMovies = $allMovies->filter(function ($m) use ($statusFilter, $search, $formatFilter, $genreFilter) {
            if ($m->trang_thai !== $statusFilter) {
                return false;
            }
            if ($search) {
                $needle = mb_strtolower(trim($search));
                $hay = mb_strtolower($m->ten_phim.' '.($m->dien_vien ?? '').' '.($m->dao_dien ?? '').' '.$m->the_loai);
                if (! str_contains($hay, $needle)) {
                    return false;
                }
            }
            if ($formatFilter !== 'ALL') {
                $fmts = implode(' ', $m->dinh_dang_ho_tro ?? []);
                if (! str_contains($fmts, $formatFilter)) {
                    return false;
                }
            }
            if ($genreFilter !== 'ALL' && ! str_contains(mb_strtolower($m->the_loai), mb_strtolower($genreFilter))) {
                return false;
            }

            return true;
        })->values();

        $showtimes = $this->showtimeRepo->allWithRelations();
        $dynamicGenres = $allMovies->where('trang_thai', '!=', 'Ngừng chiếu')
            ->pluck('the_loai')
            ->filter()
            ->flatMap(fn (string $g) => array_map('trim', explode(',', $g)))
            ->filter()
            ->merge(['Tâm lý', 'Hoạt hình', 'Khoa học viễn tưởng'])
            ->unique()
            ->values();

        $baseDates = ['30/11', '01/12', '02/12', '03/12', '04/12'];
        $dbDates = $showtimes->pluck('ngay_chieu')->filter()->map->format('d/m')->all();
        $dateKeys = collect(array_merge($baseDates, $dbDates))->unique()->take(7)->values();

        return view('customer.explore', [
            'heroMovies' => $heroMovies,
            'filteredMovies' => $filteredMovies,
            'showtimes' => $showtimes,
            'dynamicGenres' => $dynamicGenres,
            'dateKeys' => $dateKeys,
            'tab' => $tab,
            'search' => $search ?? '',
            'formatFilter' => $formatFilter,
            'genreFilter' => $genreFilter,
            'selectedDate' => $selectedDate,
            'navActive' => 'explore',
        ]);
    }

    public function movieDetail(Request $request, string $id): View
    {
        if ($request->filled('cinema')) {
            session(['selected_cinema' => $request->input('cinema')]);
        }

        $movie = $this->phimRepo->findOrFirst($id);
        $formatFilter = $request->input('format', 'ALL');
        $selectedDate = $request->input('date', '30/11/2026');
        $selectedCinema = session('selected_cinema', 'CGV Hùng Vương Plaza');

        $allForMovie = $this->showtimeRepo->allWithRelations()
            ->where('ma_phim', $movie->ma_phim)
            ->when($formatFilter !== 'ALL', fn ($c) => $c->where('dinh_dang_chieu', $formatFilter))
            ->values();

        $byCinema = $allForMovie->filter(fn ($st) => ($st->phongChieu?->rapChieu?->ten_rap ?? '') === $selectedCinema)->values();
        $cinemaHasAnyShowtimes = $this->showtimeRepo->allWithRelations()
            ->contains(fn ($st) => ($st->phongChieu?->rapChieu?->ten_rap ?? '') === $selectedCinema);
        $movieShowtimes = $cinemaHasAnyShowtimes ? $byCinema : $allForMovie;

        $dynamicDates = $allForMovie->pluck('ngay_chieu')->filter()->map->format('d/m/Y')
            ->merge(['30/11/2026', '01/12/2026', '02/12/2026', '03/12/2026', '04/12/2026', '05/12/2026'])
            ->unique()
            ->take(7)
            ->values();

        return view('customer.movie-detail', [
            'movie' => $movie,
            'movieShowtimes' => $movieShowtimes,
            'dynamicDates' => $dynamicDates,
            'formatFilter' => $formatFilter,
            'selectedDate' => $selectedDate,
            'navActive' => $request->boolean('schedule') ? 'schedule' : 'explore',
        ]);
    }

    public function seats(string $showtimeId): View
    {
        $showtime = $this->showtimeRepo->findDetailed($showtimeId);
        $combos = $this->pricingRepo->allCombos()->where('trang_thai', 'Đang bán')->values();
        $vouchers = $this->pricingRepo->filterVouchers();
        $customer = $this->customerRepo->findCustomerWithCard(session('auth_customer_id'));
        $seatInventory = $this->bookingService->buildSeatInventory($showtime);

        $draft = session('booking_draft', [
            'showtimeId' => $showtime->ma_suat,
            'selectedSeats' => [],
            'comboQuantities' => ['CB01' => 1, 'CB02' => 0],
            'voucherCode' => 'CGV-GOLD-50K',
            'redeemPoints' => false,
            'paymentMethod' => 'VietQR / Ngân hàng (payOS)',
        ]);

        // Lọc các ghế còn trống hợp lệ; nếu chưa có hoặc ghế mặc định đã bán thì tự chọn cặp ghế trống khả dụng
        $validSelected = array_values(array_filter(
            $draft['selectedSeats'] ?? [],
            fn (string $code) => ($seatInventory[$code]['status'] ?? '') === 'Trống'
                && empty($seatInventory[$code]['roomMaintenance'])
        ));

        if (($draft['showtimeId'] ?? '') !== $showtime->ma_suat || empty($validSelected)) {
            $draft['showtimeId'] = $showtime->ma_suat;
            $draft['selectedSeats'] = $this->bookingService->pickDefaultAvailableSeats($seatInventory);
            session(['booking_draft' => $draft]);
        } elseif (count($validSelected) !== count($draft['selectedSeats'] ?? [])) {
            $draft['selectedSeats'] = $validSelected;
            session(['booking_draft' => $draft]);
        }

        $summary = $this->bookingService->calculateSummary(
            $showtime,
            $draft['selectedSeats'],
            $draft['comboQuantities'],
            $draft['voucherCode'] ?? '',
            (bool) ($draft['redeemPoints'] ?? false),
            $customer
        );

        return view('customer.seats', [
            'showtime' => $showtime,
            'combos' => $combos,
            'vouchers' => $vouchers,
            'seatInventory' => $seatInventory,
            'draft' => $draft,
            'summary' => $summary,
            'maxSeats' => \App\Models\ThamSo::intValue('SO_GHE_TOI_DA', 8),
            'navActive' => 'schedule',
        ]);
    }

    public function saveDraft(Request $request): JsonResponse|RedirectResponse
    {
        $draft = session('booking_draft', [
            'showtimeId' => 'SC-101',
            'selectedSeats' => [],
            'comboQuantities' => ['CB01' => 1, 'CB02' => 0],
            'voucherCode' => 'CGV-GOLD-50K',
            'redeemPoints' => false,
            'paymentMethod' => 'VietQR / Ngân hàng (payOS)',
        ]);

        if ($request->filled('showtime_id')) {
            $draft['showtimeId'] = $request->input('showtime_id');
        }
        if ($request->has('seats')) {
            $draft['selectedSeats'] = is_array($request->input('seats'))
                ? $request->input('seats')
                : array_filter(explode(',', (string) $request->input('seats')));
        }
        if ($request->has('combo_quantities')) {
            $draft['comboQuantities'] = $request->input('combo_quantities');
        }
        if ($request->has('voucher_code')) {
            $draft['voucherCode'] = strtoupper(trim((string) $request->input('voucher_code')));
        }
        if ($request->has('redeem_points')) {
            $draft['redeemPoints'] = $request->boolean('redeem_points');
        }
        if ($request->has('payment_method')) {
            $draft['paymentMethod'] = (string) $request->input('payment_method');
        }

        session(['booking_draft' => $draft]);

        if ($request->expectsJson()) {
            $showtime = $this->showtimeRepo->findDetailed($draft['showtimeId']);
            $customer = $this->customerRepo->findCustomerWithCard(session('auth_customer_id'));
            $summary = $this->bookingService->calculateSummary(
                $showtime,
                $draft['selectedSeats'],
                $draft['comboQuantities'],
                $draft['voucherCode'] ?? '',
                (bool) ($draft['redeemPoints'] ?? false),
                $customer
            );

            $payos = null;
            if ($request->boolean('refresh_payos') && ($draft['paymentMethod'] ?? '') !== 'ATM / Visa / Mastercard') {
                $payos = $this->payosService->getOrCreateForBookingDraft(
                    $showtime->ma_suat,
                    $draft,
                    $summary,
                    session('auth_customer_id', 'KH01')
                );
            }

            return response()->json([
                'ok' => true,
                'draft' => $draft,
                'summary' => $summary,
                'payos' => $payos,
            ]);
        }

        return redirect()->route('booking.seats', $draft['showtimeId']);
    }

    public function payment(string $showtimeId): View
    {
        $showtime = $this->showtimeRepo->findDetailed($showtimeId);
        $combos = $this->pricingRepo->allCombos()->where('trang_thai', 'Đang bán')->values();
        $vouchers = $this->pricingRepo->filterVouchers();
        $customer = $this->customerRepo->findCustomerWithCard(session('auth_customer_id'));
        $seatInventory = $this->bookingService->buildSeatInventory($showtime);

        $draft = session('booking_draft', [
            'showtimeId' => $showtime->ma_suat,
            'selectedSeats' => [],
            'comboQuantities' => ['CB01' => 1, 'CB02' => 0],
            'voucherCode' => 'CGV-GOLD-50K',
            'redeemPoints' => false,
            'paymentMethod' => 'VietQR / Ngân hàng (payOS)',
        ]);
        $validSelected = array_values(array_filter(
            $draft['selectedSeats'] ?? [],
            fn (string $code) => ($seatInventory[$code]['status'] ?? '') === 'Trống'
                && empty($seatInventory[$code]['roomMaintenance'])
        ));
        if (($draft['showtimeId'] ?? '') !== $showtime->ma_suat || empty($validSelected)) {
            $draft['selectedSeats'] = $this->bookingService->pickDefaultAvailableSeats($seatInventory);
        } else {
            $draft['selectedSeats'] = $validSelected;
        }
        $draft['showtimeId'] = $showtime->ma_suat;
        session(['booking_draft' => $draft]);

        $summary = $this->bookingService->calculateSummary(
            $showtime,
            $draft['selectedSeats'],
            $draft['comboQuantities'],
            $draft['voucherCode'] ?? '',
            (bool) ($draft['redeemPoints'] ?? false),
            $customer
        );

        $payos = ($draft['paymentMethod'] ?? '') !== 'ATM / Visa / Mastercard'
            ? $this->payosService->getOrCreateForBookingDraft(
                $showtime->ma_suat,
                $draft,
                $summary,
                session('auth_customer_id', 'KH01')
            )
            : ['ok' => false, 'configured' => $this->payosService->configStatus()['configured']];

        return view('customer.payment', [
            'showtime' => $showtime,
            'combos' => $combos,
            'vouchers' => $vouchers,
            'draft' => $draft,
            'summary' => $summary,
            'payos' => $payos,
            'navActive' => 'schedule',
        ]);
    }

    public function completePayment(Request $request, string $showtimeId): RedirectResponse
    {
        if (! ThamSo::boolValue('ONLINE_BOOKING_ENABLED', true)) {
            return back()->with('toast_error', 'Đặt vé trực tuyến đang tạm bảo trì theo cấu hình quản trị. Vui lòng đặt vé trực tiếp tại quầy rạp.');
        }

        $draft = session('booking_draft', [
            'showtimeId' => $showtimeId,
            'selectedSeats' => ['D4', 'D5'],
            'comboQuantities' => ['CB01' => 1],
            'voucherCode' => '',
            'redeemPoints' => false,
            'paymentMethod' => 'VietQR / Ngân hàng (payOS)',
        ]);

        try {
            $payosOrderCode = trim((string) $request->input('payos_order_code', ''));
            if ($payosOrderCode !== '' && ! $request->boolean('demo_simulate')) {
                $existing = $this->orderRepo->findOrderByPaymentReference('PAYOS-'.$payosOrderCode);
                if ($existing) {
                    return redirect()->route('tickets.index', ['ticket' => $existing->ma_don])
                        ->with('toast_success', 'Thanh toán thành công! Đã xuất vé QR '.$existing->ma_ve_hien_thi.'.')
                        ->with('active_modal', 'payment-success');
                }

                $statusRes = $this->payosService->getPaymentStatus($payosOrderCode);
                $status = strtoupper((string) ($statusRes['data']['status'] ?? 'PENDING'));
                if (($statusRes['ok'] ?? false) && $status === 'PAID') {
                    $don = $this->payosService->finalizePaidOrder($payosOrderCode);

                    return redirect()->route('tickets.index', ['ticket' => $don?->ma_don])
                        ->with('toast_success', 'Thanh toán VietQR payOS thành công! Đã xuất vé QR '.$don?->ma_ve_hien_thi.'.')
                        ->with('active_modal', 'payment-success');
                }

                return back()->with('toast_warning', "Giao dịch payOS #{$payosOrderCode} hiện ở trạng thái {$status}. Vui lòng quét mã VietQR trên app ngân hàng (hoặc bấm Hoàn tất mô phỏng nếu đang test).");
            }

            $seats = $request->filled('seats')
                ? array_filter(explode(',', (string) $request->input('seats')))
                : ($draft['selectedSeats'] ?? []);

            $don = $this->bookingService->completeOrder([
                'ma_suat' => $showtimeId,
                'ma_kh' => session('auth_customer_id', 'KH01'),
                'seats' => $seats,
                'combo_quantities' => $request->input('combo_quantities', $draft['comboQuantities'] ?? []),
                'voucher_code' => $request->input('voucher_code', $draft['voucherCode'] ?? ''),
                'redeem_points' => $request->has('redeem_points') ? $request->boolean('redeem_points') : ($draft['redeemPoints'] ?? false),
                'payment_method' => $request->input('payment_method', $draft['paymentMethod'] ?? 'MoMo / ZaloPay'),
                'is_pos' => false,
            ]);

            session()->forget('booking_draft');

            return redirect()->route('tickets.index', ['ticket' => $don->ma_don])
                ->with('toast_success', 'Thanh toán thành công! Đã xuất vé QR '.$don->ma_ve_hien_thi.'.')
                ->with('active_modal', 'payment-success');
        } catch (Throwable $e) {
            return back()->with('toast_error', $e->getMessage());
        }
    }

    public function tickets(Request $request): View
    {
        $customer = $this->customerRepo->findCustomerWithCard(session('auth_customer_id'));
        $query = $request->input('q');
        $status = $request->input('status', 'ALL');

        $tickets = $this->orderRepo->ordersForMemberOrAll($customer->ma_kh, $query, $status);
        $selectedId = $request->input('ticket');
        $activeTicket = $tickets->firstWhere('ma_don', $selectedId) ?? $tickets->first();

        return view('customer.tickets', [
            'customer' => $customer,
            'card' => $customer->theHoiVien,
            'pointActivities' => $customer->theHoiVien?->lichSuDiems ?? collect(),
            'tickets' => $tickets,
            'activeTicket' => $activeTicket,
            'ticketQuery' => $query ?? '',
            'statusFilter' => $status,
            'navActive' => 'tickets',
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $customerId = session('auth_customer_id', 'KH01');
        $name = trim((string) $request->input('ho_ten', ''));
        $email = trim((string) $request->input('email', ''));

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('active_modal', 'email-invalid');
        }
        if ($email !== '' && $this->customerRepo->findConflictForMember('', $email, $customerId)) {
            return back()->with('toast_error', 'Email này đã được tài khoản hội viên khác sử dụng.');
        }

        $this->customerRepo->updateCustomerAndCard($customerId, array_filter([
            'ho_ten' => $name ?: null,
            'email' => $email ?: null,
        ]));

        return back()->with('toast_success', 'Đã cập nhật hồ sơ hội viên.');
    }

    public function promotions(Request $request): View
    {
        $customer = $this->customerRepo->findCustomerWithCard(session('auth_customer_id'));
        $search = $request->input('q');
        $tierFilter = $request->input('tier', 'ALL');
        $typeFilter = $request->input('type', 'ALL');

        $vouchers = $this->pricingRepo->filterVouchers($search, $tierFilter, $typeFilter)
            ->where('trang_thai', 'Còn hiệu lực')
            ->values();
        $selectedId = $request->input('voucher');
        $featuredVoucher = $vouchers->firstWhere('ma_voucher', $selectedId) ?? $vouchers->first();

        return view('customer.promotions', [
            'customer' => $customer,
            'card' => $customer->theHoiVien,
            'vouchers' => $vouchers,
            'featuredVoucher' => $featuredVoucher,
            'promoSearch' => $search ?? '',
            'tierFilter' => $tierFilter,
            'typeFilter' => $typeFilter,
            'navActive' => 'promotions',
        ]);
    }

    public function toggleVoucher(string $voucherId): RedirectResponse
    {
        $v = $this->pricingRepo->findVoucher($voucherId);
        if ($v) {
            $next = ! $v->da_luu;
            $v->update(['da_luu' => $next]);

            return back()->with('toast_success', $next ? "Đã lưu mã {$v->ma_voucher}" : "Đã bỏ lưu {$v->ma_voucher}");
        }

        return back();
    }

    public function redeemPoints(Request $request): RedirectResponse
    {
        $defaultCost = ThamSo::intValue('REDEEM_POINTS_COST', 500);
        $cost = (int) $request->input('points_cost', $defaultCost);
        $res = $this->adminService->redeemPointsForVoucher(session('auth_customer_id', 'KH01'), $cost);

        return back()->with($res['ok'] ? 'toast_success' : 'toast_error', $res['message']);
    }
}
