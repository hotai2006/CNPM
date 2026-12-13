<?php

namespace App\Services;

use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\RapChieu;
use App\Models\SuatChieu;
use App\Models\ThamSo;
use App\Models\TheHoiVien;
use App\Repositories\BangGiaKhuyenMaiRepository;
use App\Repositories\KhachHangRepository;
use App\Repositories\PhimRepository;
use App\Repositories\PhongGheRepository;
use App\Repositories\SuatChieuRepository;
use App\Support\CgvFormat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Tầng nghiệp vụ (BLL / BUS): PhimBUS, PhongBUS, LichChieuBUS, BangGiaBUS, HoiVienBUS, BaoCaoBUS.
 */
class CinemaAdminService
{
    public function __construct(
        private PhimRepository $phimRepo,
        private PhongGheRepository $roomRepo,
        private SuatChieuRepository $showtimeRepo,
        private BangGiaKhuyenMaiRepository $pricingRepo,
        private KhachHangRepository $customerRepo,
    ) {}

    /**
     * Kiểm tra xung đột lịch chiếu theo RB1 & tương thích định dạng thiết bị phòng (UC24, UC25).
     *
     * @return array{ok: bool, message: string, conflict: ?SuatChieu, start: Carbon, end: Carbon}
     */
    public function validateSchedule(string $maPhim, string $maPhong, string $ngayChieu, string $gioBatDau): array
    {
        $movie = $this->phimRepo->findOrFail($maPhim);
        $room = $this->roomRepo->findRoomWithSeats($maPhong);

        $adMinutes = ThamSo::intValue('SO_PHUT_QUANG_CAO', 10);
        $cleanupMinutes = ThamSo::intValue('KHOANG_DON_PHONG', 15);

        $normalizedDate = CgvFormat::parseDate($ngayChieu);
        if (! $normalizedDate || ! preg_match('/^\d{1,2}:\d{2}$/', trim($gioBatDau))) {
            return [
                'ok' => false,
                'message' => 'Ngày hoặc giờ chiếu chưa đúng định dạng (VD: 30/11/2026 và 19:45).',
                'conflict' => null,
                'start' => now(),
                'end' => now(),
            ];
        }

        try {
            $start = Carbon::parse($normalizedDate.' '.trim($gioBatDau));
        } catch (Throwable) {
            return [
                'ok' => false,
                'message' => 'Giờ bắt đầu không hợp lệ.',
                'conflict' => null,
                'start' => now(),
                'end' => now(),
            ];
        }
        $end = $start->copy()->addMinutes((int) $movie->thoi_luong + $adMinutes);

        // Kiểm tra tương thích định dạng phòng (Bảng 2.18)
        $supported = implode(' ', $movie->dinh_dang_ho_tro ?? []);
        if (! str_contains($supported, $room->dinh_dang_phong)) {
            return [
                'ok' => false,
                'message' => "Phim {$movie->ten_phim} chưa hỗ trợ định dạng {$room->dinh_dang_phong} của {$room->ten_phong}.",
                'conflict' => null,
                'start' => $start,
                'end' => $end,
            ];
        }

        $conflict = $this->showtimeRepo->findConflictingShowtime($room->ma_phong, $start, $end, $cleanupMinutes);
        if ($conflict) {
            $cTitle = $conflict->phim?->ten_phim ?? 'suất khác';

            return [
                'ok' => false,
                'message' => "{$room->ma_phong} {$room->dinh_dang_phong} · Suất {$start->format('H:i')} – {$end->format('H:i')} trùng với {$cTitle} ({$conflict->bat_dau->format('H:i')} – {$conflict->ket_thuc->format('H:i')} + {$cleanupMinutes}p dọn phòng).",
                'conflict' => $conflict,
                'start' => $start,
                'end' => $end,
            ];
        }

        return [
            'ok' => true,
            'message' => "✓ Không trùng giờ · Đúng định dạng {$room->dinh_dang_phong}",
            'conflict' => null,
            'start' => $start,
            'end' => $end,
        ];
    }

    public function publishShowtime(string $maPhim, string $maPhong, string $ngayChieu, string $gioBatDau): SuatChieu
    {
        $check = $this->validateSchedule($maPhim, $maPhong, $ngayChieu, $gioBatDau);
        if (! $check['ok']) {
            throw new RuntimeException($check['message']);
        }

        $room = $this->roomRepo->findRoomWithSeats($maPhong);
        $fmt = $room->dinh_dang_phong === '2D' ? '2D Phụ đề' : $room->dinh_dang_phong;
        $basePrice = $this->pricingRepo->resolveSeatPrice('VIP', $room->dinh_dang_phong, 'Cuối tuần', 'Sau 17:00', 135000);
        $nextNum = SuatChieu::count() + 101;
        $code = 'SC-'.$nextNum;
        while (SuatChieu::find($code)) {
            $nextNum++;
            $code = 'SC-'.$nextNum;
        }

        return $this->showtimeRepo->createWithTickets([
            'ma_suat' => $code,
            'ma_phim' => $maPhim,
            'ma_phong' => $maPhong,
            'ma_bang_gia' => 'BG03',
            'ngay_chieu' => $check['start']->format('Y-m-d'),
            'bat_dau' => $check['start'],
            'ket_thuc' => $check['end'],
            'dinh_dang_chieu' => $fmt,
            'gia_co_ban' => $basePrice,
            'trang_thai' => 'Mở bán',
        ]);
    }

    public function redeemPointsForVoucher(string $maKh, int $pointsCost = 500): array
    {
        return DB::transaction(function () use ($maKh, $pointsCost) {
            $kh = $this->customerRepo->findCustomerWithCard($maKh);
            $card = $kh->theHoiVien;
            if (! $card || $card->diem_tich_luy < $pointsCost) {
                return ['ok' => false, 'message' => "Điểm tích lũy chưa đủ {$pointsCost} điểm."];
            }

            $baseCost = max(50, ThamSo::intValue('REDEEM_POINTS_COST', 500));
            $baseDiscount = max(5000, ThamSo::intValue('REDEEM_DISCOUNT_AMOUNT', 50000));
            $card->decrement('diem_tich_luy', $pointsCost);
            $discountValue = $pointsCost >= ($baseCost * 2) ? ($baseDiscount * 2) : $baseDiscount;
            $label = $discountValue >= 1000 ? ((int) round($discountValue / 1000)).'K' : ((string) $discountValue);
            $code = "CGV-{$label}-".random_int(100, 899);

            $this->pricingRepo->upsertVoucher([
                'ma_voucher' => $code,
                'tieu_de' => "VOUCHER ĐỔI ĐIỂM {$label}",
                'badge' => 'ĐỔI ĐIỂM',
                'hien_thi_giam' => number_format($discountValue, 0, ',', '.').' đ',
                'loai_giam' => 'fixed',
                'gia_tri_giam' => $discountValue,
                'don_toi_thieu' => $discountValue * 3,
                'han_su_dung' => '2026-12-31',
                'so_luot_con_lai' => 1,
                'quy_tac' => ['Áp dụng cho mọi suất chiếu 2D, 3D, IMAX, 4DX.'],
                'trang_thai' => 'Còn hiệu lực',
                'da_luu' => true,
            ]);

            $this->customerRepo->addPointActivity($card->ma_the, "Đổi voucher {$label}", -$pointsCost, '30/11/2026');

            return ['ok' => true, 'message' => "Đổi {$pointsCost} điểm lấy Voucher {$code} thành công!", 'code' => $code];
        });
    }

    public function saveMovie(array $input): Phim
    {
        $maPhim = $input['ma_phim'] ?: $this->nextMovieCode();
        $existing = Phim::find($maPhim);
        $release = CgvFormat::parseDate($input['ngay_khoi_chieu'] ?? null, $existing?->ngay_khoi_chieu?->format('Y-m-d') ?? '2026-12-01')
            ?? '2026-12-01';

        $statusRaw = (string) ($input['trang_thai'] ?? $existing?->trang_thai ?? 'Đang chiếu');
        $status = str_contains($statusRaw, 'Sắp')
            ? 'Sắp chiếu'
            : (str_contains($statusRaw, 'Ngừng') ? 'Ngừng chiếu' : 'Đang chiếu');

        $trailerUrl = array_key_exists('trailer_url', $input)
            ? (trim((string) ($input['trailer_url'] ?? '')) ?: null)
            : $existing?->trailer_url;
        if ($trailerUrl && CgvFormat::trailerEmbed($trailerUrl)['kind'] !== 'video') {
            $trailerUrl = null;
        }

        $requestedMode = (string) ($input['hero_media_mode'] ?? $existing?->hero_media_mode ?? 'image');
        $heroMediaMode = ($requestedMode === 'video' && $trailerUrl) ? 'video' : 'image';

        $formats = $existing?->dinh_dang_ho_tro ?? ['2D Phụ đề', 'IMAX'];
        if (array_key_exists('dinh_dang_ho_tro', $input) && is_array($input['dinh_dang_ho_tro'])) {
            $cleanedFormats = array_values(array_filter(array_map('trim', $input['dinh_dang_ho_tro'])));
            if (! empty($cleanedFormats)) {
                $formats = $cleanedFormats;
            }
        }

        $tagline = array_key_exists('tagline', $input)
            ? (trim((string) $input['tagline']) ?: ($existing?->tagline ?? 'Trải nghiệm điện ảnh đỉnh cao tại CGV.'))
            : ($existing?->tagline ?? 'Trải nghiệm điện ảnh đỉnh cao tại CGV.');
        $tomTat = array_key_exists('tom_tat', $input)
            ? (trim((string) $input['tom_tat']) ?: ($existing?->tom_tat ?? 'Tác phẩm mới cập nhật trong hệ thống CGV Cinemas.'))
            : ($existing?->tom_tat ?? 'Tác phẩm mới cập nhật trong hệ thống CGV Cinemas.');
        $daoDien = array_key_exists('dao_dien', $input)
            ? (trim((string) $input['dao_dien']) ?: 'Đang cập nhật')
            : ($existing?->dao_dien ?? 'Đang cập nhật');
        $dienVien = array_key_exists('dien_vien', $input)
            ? (trim((string) $input['dien_vien']) ?: 'Đang cập nhật')
            : ($existing?->dien_vien ?? 'Đang cập nhật');
        $poster = ! empty($input['poster']) ? trim((string) $input['poster']) : ($existing?->poster ?? '/images/lat-mat-8-poster.jpg');
        $hero = ! empty($input['hero']) ? trim((string) $input['hero']) : ($existing?->hero ?? '/images/lat-mat-8-hero.jpg');

        return $this->phimRepo->upsert([
            'ma_phim' => $maPhim,
            'ten_phim' => $input['ten_phim'],
            'tagline' => $tagline,
            'tom_tat' => $tomTat,
            'the_loai' => $input['the_loai'],
            'thoi_luong' => max(1, (int) preg_replace('/\D/', '', (string) $input['thoi_luong'])),
            'nhan_do_tuoi' => $input['nhan_do_tuoi'],
            'ngay_khoi_chieu' => $release,
            'dao_dien' => $daoDien,
            'dien_vien' => $dienVien,
            'dinh_dang_ho_tro' => $formats,
            'poster' => $poster,
            'hero' => $hero,
            'trailer_duration' => $existing?->trailer_duration ?? '02:00',
            'trailer_url' => $trailerUrl,
            'hero_media_mode' => $heroMediaMode,
            'trang_thai' => $status,
        ]);
    }

    public function nextCinemaCode(): string
    {
        $next = RapChieu::count() + 1;
        $code = 'RAP'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        while (RapChieu::find($code)) {
            $next++;
            $code = 'RAP'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    public function nextMemberCode(): string
    {
        $next = KhachHang::count() + 1;
        $code = 'KH'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        while (KhachHang::find($code)) {
            $next++;
            $code = 'KH'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    /**
     * Xét nâng hạng thẻ hội viên dựa trên tổng chi tiêu năm và ngưỡng THAM_SO (NGUONG_GOLD / NGUONG_VIP).
     *
     * @return array{ok: bool, tier: string, message: string}
     */
    public function recalculateMemberTier(string $maKh): array
    {
        $kh = $this->customerRepo->findCustomerWithCard($maKh);
        $card = $kh->theHoiVien;
        if (! $card) {
            return ['ok' => false, 'tier' => 'Member', 'message' => 'Hội viên chưa có thẻ tích điểm.'];
        }

        $goldMin = ThamSo::intValue('NGUONG_GOLD', 4000000);
        $vipMin = ThamSo::intValue('NGUONG_VIP', 10000000);
        $spend = (int) $card->tong_chi_tieu_nam;
        $newTier = $spend >= $vipMin ? 'VIP' : ($spend >= $goldMin ? 'Gold Member' : ($card->hang_the === 'U22' ? 'U22' : 'Member'));

        $card->update([
            'hang_the' => $newTier,
            'nguong_vip' => $vipMin,
        ]);

        return [
            'ok' => true,
            'tier' => $newTier,
            'message' => "Đã xét hạng thẻ {$kh->ho_ten}: {$newTier} (chi tiêu ".CgvFormat::vnd($spend).').',
        ];
    }

    public function nextMovieCode(): string
    {
        $next = Phim::count() + 1;
        $code = 'PH'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        while (Phim::find($code)) {
            $next++;
            $code = 'PH'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    public function nextRoomCode(): string
    {
        $next = PhongChieu::count() + 1;
        $code = 'P'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        while (PhongChieu::find($code)) {
            $next++;
            $code = 'P'.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function deleteRoom(string $maPhong): array
    {
        if (PhongChieu::count() <= 1) {
            return ['ok' => false, 'message' => 'Cần giữ lại ít nhất 1 phòng chiếu trong rạp.'];
        }
        $room = PhongChieu::find($maPhong);
        if (! $room) {
            return ['ok' => false, 'message' => 'Không tìm thấy phòng chiếu cần xóa.'];
        }
        if (SuatChieu::where('ma_phong', $maPhong)->exists()) {
            return ['ok' => false, 'message' => "Không thể xóa {$room->ten_phong} vì vẫn còn suất chiếu đang mở."];
        }

        $this->roomRepo->deleteRoom($maPhong);

        return ['ok' => true, 'message' => "Đã xóa {$room->ten_phong} ({$room->ma_phong})."];
    }

    public function paintSeat(string $maPhong, string $seatCode, string $brush): void
    {
        $clean = strtoupper(trim($seatCode));
        $hang = substr($clean, 0, 1);
        $room = PhongChieu::findOrFail($maPhong);

        // Nếu chỉ truyền ký tự hàng (VD: "C"), áp dụng cọ cho toàn bộ hàng đó
        if (strlen($clean) === 1) {
            $seats = $room->ghes()->where('hang_ghe', $hang)->get();
            foreach ($seats as $seat) {
                $this->applyBrushToSeat($maPhong, $hang, (int) $seat->so_thu_tu, $seat->loai_ghe, $seat->trang_thai, $brush);
            }

            return;
        }

        $stt = (int) substr($clean, 1);
        $seat = $room->ghes()->where('hang_ghe', $hang)->where('so_thu_tu', $stt)->firstOrFail();
        $this->applyBrushToSeat($maPhong, $hang, $stt, $seat->loai_ghe, $seat->trang_thai, $brush);
    }

    private function applyBrushToSeat(
        string $maPhong,
        string $hang,
        int $stt,
        string $currentType,
        string $currentStatus,
        string $brush
    ): void {
        if ($brush === 'maintenance') {
            $nextStatus = $currentStatus === 'Bảo trì' ? 'Hoạt động' : 'Bảo trì';
            $this->roomRepo->updateSeat($maPhong, $hang, $stt, $currentType, $nextStatus);

            return;
        }

        $loai = match ($brush) {
            'vip' => 'VIP',
            'sweetbox' => 'Sweetbox',
            default => 'Thường',
        };
        $this->roomRepo->updateSeat($maPhong, $hang, $stt, $loai, 'Hoạt động');
    }

    /**
     * Số liệu báo cáo & tỷ lệ lấp đầy cho trang quản trị báo cáo (UC36, UC37, UC38).
     *
     * @return array<string, mixed>
     */
    public function buildReportAnalytics(
        string $dateRange = '01/11 – 30/11/2026',
        string $shiftFilter = 'Ca tối',
        string $cinemaFilter = 'CGV Hùng Vương Plaza'
    ): array {
        $factor = 1.0;
        if (str_contains($dateRange, '10/2026')) {
            $factor *= 0.86;
        }
        if ($shiftFilter === 'Ca sáng') {
            $factor *= 0.62;
        } elseif ($shiftFilter === 'Tất cả các ca') {
            $factor *= 1.48;
        }
        if ($cinemaFilter === 'CGV Crescent Mall') {
            $factor *= 0.82;
        }

        $scaleInt = fn (int $base): int => (int) round($base * $factor);
        $p03Shows = $scaleInt(90);
        $p03Sold = $scaleInt(8420);
        $p03Rev = $scaleInt(940000000);
        $p01Shows = $scaleInt(110);
        $p01Sold = $scaleInt(5120);
        $p01Rev = $scaleInt(485000000);
        $p04Shows = $scaleInt(65);
        $p04Sold = $scaleInt(2880);
        $p04Rev = $scaleInt(425000000);

        $totalShows = $p03Shows + $p01Shows + $p04Shows;
        $totalSold = $p03Sold + $p01Sold + $p04Sold;
        $totalRevenue = $p03Rev + $p01Rev + $p04Rev;

        $activeOrders = DonHang::where('trang_thai', '!=', 'Đã hủy')->get();
        $liveTicketRevenue = (int) $activeOrders->sum('tong_tien_ve');
        $liveFbRevenue = (int) $activeOrders->sum('tong_tien_combo');
        $liveOrderCount = $activeOrders->count();

        return [
            'liveBreakdown' => [
                'ticketRevenue' => CgvFormat::vnd($liveTicketRevenue),
                'fbRevenue' => CgvFormat::vnd($liveFbRevenue),
                'orderCount' => $liveOrderCount,
                'showtimesCount' => SuatChieu::count(),
            ],
            'kpis' => [
                'totalRevenue' => CgvFormat::vnd($totalRevenue),
                'totalShows' => number_format($totalShows, 0, ',', '.').' suất chiếu',
                'totalSold' => number_format($totalSold, 0, ',', '.').' vé',
                'avgOccupancy' => $shiftFilter === 'Ca sáng' ? '64,2%' : ($shiftFilter === 'Tất cả các ca' ? '74,8%' : '72,5%'),
            ],
            'totalsRow' => [
                'shows' => number_format($totalShows, 0, ',', '.').' suất',
                'sold' => number_format($totalSold, 0, ',', '.'),
                'occupancy' => $shiftFilter === 'Ca sáng' ? '64,2%' : ($shiftFilter === 'Tất cả các ca' ? '74,8%' : '72,5%'),
                'revenue' => CgvFormat::vnd($totalRevenue),
            ],
            'chartBars' => [
                ['label' => 'Lật Mặt 8', 'value' => $scaleInt(820), 'color' => 'bg-[#D92D43]'],
                ['label' => 'Dune: P2', 'value' => $scaleInt(590), 'color' => 'bg-[#1F2436]'],
                ['label' => 'Kung Fu 4', 'value' => $scaleInt(440), 'color' => 'bg-[#262B3D]'],
                ['label' => 'Bắp nước', 'value' => $scaleInt(310), 'color' => 'bg-[#A9B2C6]'],
            ],
            'roomOccupancy' => [
                [
                    'name' => 'P03 · IMAX',
                    'shows' => $p03Shows.' suất',
                    'sold' => number_format($p03Sold, 0, ',', '.'),
                    'percent' => 78.0,
                    'revenue' => CgvFormat::vnd($p03Rev),
                    'detail' => number_format($p03Sold, 0, ',', '.').' vé / '.$p03Shows.' suất',
                    'highlight' => true,
                ],
                [
                    'name' => 'P01 · 2D',
                    'shows' => $p01Shows.' suất',
                    'sold' => number_format($p01Sold, 0, ',', '.'),
                    'percent' => 69.5,
                    'revenue' => CgvFormat::vnd($p01Rev),
                    'detail' => number_format($p01Sold, 0, ',', '.').' vé / '.$p01Shows.' suất',
                    'highlight' => false,
                ],
                [
                    'name' => 'P04 · 4DX',
                    'shows' => $p04Shows.' suất',
                    'sold' => number_format($p04Sold, 0, ',', '.'),
                    'percent' => 68.2,
                    'revenue' => CgvFormat::vnd($p04Rev),
                    'detail' => number_format($p04Sold, 0, ',', '.').' vé / '.$p04Shows.' suất',
                    'highlight' => false,
                ],
            ],
        ];
    }
}
