<?php

namespace App\Services;

use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Models\ThamSo;
use App\Repositories\BangGiaKhuyenMaiRepository;
use App\Repositories\KhachHangRepository;
use App\Repositories\PhimRepository;
use App\Repositories\PhongGheRepository;
use App\Repositories\SuatChieuRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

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

        $normalizedDate = str_contains($ngayChieu, '/')
            ? Carbon::createFromFormat('d/m/Y', trim($ngayChieu))->format('Y-m-d')
            : trim($ngayChieu);

        $start = Carbon::parse($normalizedDate.' '.trim($gioBatDau));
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

            $card->decrement('diem_tich_luy', $pointsCost);
            $discountValue = $pointsCost >= 1000 ? 100000 : 50000;
            $label = $pointsCost >= 1000 ? '100K' : '50K';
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
        $maPhim = $input['ma_phim'] ?: 'PH0'.(Phim::count() + 1);
        $existing = Phim::find($maPhim);
        $release = str_contains($input['ngay_khoi_chieu'], '/')
            ? Carbon::createFromFormat('d/m/Y', trim($input['ngay_khoi_chieu']))->format('Y-m-d')
            : $input['ngay_khoi_chieu'];

        $status = str_contains($input['trang_thai'], 'Sắp')
            ? 'Sắp chiếu'
            : (str_contains($input['trang_thai'], 'Ngừng') ? 'Ngừng chiếu' : 'Đang chiếu');

        return $this->phimRepo->upsert([
            'ma_phim' => $maPhim,
            'ten_phim' => $input['ten_phim'],
            'tagline' => $existing?->tagline ?? 'Trải nghiệm điện ảnh đỉnh cao tại CGV.',
            'tom_tat' => $existing?->tom_tat ?? 'Tác phẩm mới cập nhật trong hệ thống CGV Cinemas.',
            'the_loai' => $input['the_loai'],
            'thoi_luong' => max(1, (int) preg_replace('/\D/', '', (string) $input['thoi_luong'])),
            'nhan_do_tuoi' => $input['nhan_do_tuoi'],
            'ngay_khoi_chieu' => $release,
            'dao_dien' => $existing?->dao_dien ?? 'Đang cập nhật',
            'dien_vien' => $existing?->dien_vien ?? 'Đang cập nhật',
            'dinh_dang_ho_tro' => $existing?->dinh_dang_ho_tro ?? ['2D Phụ đề', 'IMAX'],
            'poster' => $existing?->poster ?? '/images/lat-mat-8-poster.jpg',
            'hero' => $existing?->hero ?? '/images/lat-mat-8-hero.jpg',
            'trailer_duration' => $existing?->trailer_duration ?? '02:00',
            'trang_thai' => $status,
        ]);
    }

    public function paintSeat(string $maPhong, string $seatCode, string $brush): void
    {
        $hang = substr($seatCode, 0, 1);
        $stt = (int) substr($seatCode, 1);
        $seat = PhongChieu::findOrFail($maPhong)->ghes()->where('hang_ghe', $hang)->where('so_thu_tu', $stt)->firstOrFail();

        if ($brush === 'maintenance') {
            $nextStatus = $seat->trang_thai === 'Bảo trì' ? 'Hoạt động' : 'Bảo trì';
            $this->roomRepo->updateSeat($maPhong, $hang, $stt, $seat->loai_ghe, $nextStatus);
        } else {
            $loai = match ($brush) {
                'vip' => 'VIP',
                'sweetbox' => 'Sweetbox',
                default => 'Thường',
            };
            $this->roomRepo->updateSeat($maPhong, $hang, $stt, $loai, 'Hoạt động');
        }
    }

    /**
     * Số liệu báo cáo & tỷ lệ lấp đầy cho trang quản trị báo cáo (UC36, UC37, UC38).
     *
     * @return array<string, mixed>
     */
    public function buildReportAnalytics(): array
    {
        return [
            'chartBars' => [
                ['label' => 'Lật Mặt 8', 'value' => 820, 'color' => 'bg-[#D92D43]'],
                ['label' => 'Dune: P2', 'value' => 590, 'color' => 'bg-[#1F2436]'],
                ['label' => 'Kung Fu 4', 'value' => 440, 'color' => 'bg-[#262B3D]'],
                ['label' => 'Bắp nước', 'value' => 310, 'color' => 'bg-[#A9B2C6]'],
            ],
            'roomOccupancy' => [
                ['name' => 'P03 · IMAX', 'shows' => '90 suất', 'sold' => '8.420', 'percent' => 78.0, 'revenue' => '940.000.000 đ', 'detail' => '8.420 vé / 90 suất', 'highlight' => true],
                ['name' => 'P01 · 2D', 'shows' => '110 suất', 'sold' => '5.120', 'percent' => 69.5, 'revenue' => '485.000.000 đ', 'detail' => '5.120 vé / 110 suất', 'highlight' => false],
                ['name' => 'P04 · 4DX', 'shows' => '65 suất', 'sold' => '2.880', 'percent' => 68.2, 'revenue' => '425.000.000 đ', 'detail' => '2.880 vé / 65 suất', 'highlight' => false],
            ],
        ];
    }
}
