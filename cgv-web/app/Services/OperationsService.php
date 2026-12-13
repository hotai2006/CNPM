<?php

namespace App\Services;

use App\Models\BienBanBanGiaoCa;
use App\Models\DonHang;
use App\Models\ThamSo;
use App\Models\Ve;
use App\Repositories\BangGiaKhuyenMaiRepository;
use App\Repositories\DonHangVeRepository;
use App\Support\CgvFormat;
use Illuminate\Support\Facades\DB;

/**
 * Tầng nghiệp vụ (BLL / BUS): HoanVeBUS, SoatVeBUS, DoiSoatBUS.
 */
class OperationsService
{
    public function __construct(
        private DonHangVeRepository $orderRepo,
        private BangGiaKhuyenMaiRepository $pricingRepo,
        private BookingService $bookingService,
    ) {}

    /**
     * Hoàn vé hợp lệ: lưu giao dịch hoàn, trả ghế về Trống, vô hiệu QR và hoàn trừ điểm (Bảng 2.15, RB3, RB4).
     *
     * @return array{ok: bool, message: string, order: ?DonHang}
     */
    public function refundTicket(string $code, string $reason, string $refundMethod): array
    {
        $don = $this->orderRepo->findOrderByTicketOrOrderCode($code);
        if (! $don) {
            return ['ok' => false, 'message' => 'Không tìm thấy mã đơn hoặc mã vé phù hợp.', 'order' => null];
        }

        $displayStatus = $this->orderRepo->resolveTicketDisplayStatus($don);
        if ((int) $don->tong_tien_ve <= 0 || ! $don->suatChieu) {
            return ['ok' => false, 'message' => 'Đơn F&B không có vé xem phim để hoàn trả.', 'order' => $don];
        }
        if ($displayStatus === 'Đã hoàn vé' || $displayStatus === 'Đã hủy') {
            return ['ok' => false, 'message' => 'Vé này đã được hoàn trước đó.', 'order' => $don];
        }
        if ($displayStatus === 'Đã sử dụng') {
            return ['ok' => false, 'message' => 'Vé đã qua cổng soát QR, không đủ điều kiện hoàn.', 'order' => $don];
        }

        return DB::transaction(function () use ($don, $reason, $refundMethod) {
            $refundAmount = (int) $don->tong_tien_ve;
            $firstVe = $don->ves()->first();

            // Lưu chứng từ hoàn tiền vào GIAODICHTHANHTOAN trước khi mở ghế (RB4, RB7)
            $this->orderRepo->recordPaymentTransaction([
                'ma_giao_dich' => 'RF-'.now()->format('Ymd').'-'.random_int(1000, 9999),
                'ma_don' => $don->ma_don,
                'ma_ve' => $firstVe?->ma_ve,
                'loai_giao_dich' => 'Hoàn tiền',
                'phuong_thuc' => $refundMethod,
                'so_tien' => $refundAmount,
                'thoi_gian' => now(),
                'ma_tham_chieu' => 'REFUND-'.$don->ma_don.'-'.random_int(10, 99),
                'ly_do' => $reason,
                'trang_thai' => 'Thành công',
            ]);

            // Trả ghế về Trống & vô hiệu hóa mã QR cũ (RB3)
            Ve::where('ma_don', $don->ma_don)->update([
                'ma_don' => null,
                'trang_thai' => 'Trống',
                'ma_qr' => null,
                'thoi_gian_giu_cho' => null,
            ]);

            $don->update(['trang_thai' => 'Đã hủy']);

            // Điều chỉnh điểm & chi tiêu hội viên khi hoàn (Bảng 2.15, Bảng 2.19)
            if ($don->khachHang && $don->khachHang->theHoiVien) {
                $this->bookingService->applyLoyaltyChange(
                    $don->khachHang->theHoiVien,
                    -$refundAmount,
                    0,
                    'Điều chỉnh điểm hoàn vé '.$don->ma_ve_hien_thi
                );
            }

            return [
                'ok' => true,
                'message' => 'Đã hoàn '.CgvFormat::vnd($refundAmount)." và trả ghế {$don->ghe_tom_tat} về sơ đồ!",
                'order' => $don->fresh(['suatChieu.phim', 'suatChieu.phongChieu']),
            ];
        });
    }

    /**
     * Kiểm tra mã QR vé trước khi ghi nhận vào phòng (14b) hoặc xử lý tình huống từ chối tuổi (UC17, UC19).
     *
     * @return array<string, mixed>
     */
    public function inspectTicket(string $code): array
    {
        $clean = strtoupper(trim($code)) ?: 'VE-88412';

        // Case minh họa khách chưa đủ 16 tuổi từ UI & tài liệu Word
        if ($clean === 'VE-88410') {
            $log = $this->orderRepo->appendCheckInLog([
                'ma_ve' => 'VE-88410',
                'phim_va_suat' => 'Lật Mặt 8 / 19:45',
                'ghe' => 'C3',
                'gio_soat' => now()->format('H:i'),
                'ket_qua' => 'Từ chối · Chưa đủ 16 tuổi',
                'cho_phep' => false,
            ]);

            return [
                'stage' => 'denied',
                'ok' => false,
                'reason' => 'Khách chưa đủ 16 tuổi theo quy định nhãn C16.',
                'modal' => 'age-denied',
                'result' => [
                    'code' => 'VE-88410',
                    'movieTitle' => 'Lật Mặt 8',
                    'ageRating' => 'C16',
                    'time' => '19:45',
                    'seats' => 'C3',
                    'room' => 'Phòng 03 IMAX',
                    'holder' => 'Khách kiểm tra độ tuổi',
                    'birthYear' => 2012,
                    'note' => 'Khách chưa đủ 16 tuổi theo quy định nhãn C16.',
                ],
                'log' => $log,
            ];
        }

        $don = $this->orderRepo->findOrderByTicketOrOrderCode($clean);
        if (! $don) {
            $log = $this->orderRepo->appendCheckInLog([
                'ma_ve' => $clean,
                'phim_va_suat' => 'Không xác định',
                'ghe' => '—',
                'gio_soat' => now()->format('H:i'),
                'ket_qua' => 'Từ chối · Mã vé không tồn tại',
                'cho_phep' => false,
            ]);

            return [
                'stage' => 'denied',
                'ok' => false,
                'reason' => "Không tìm thấy mã vé {$clean} trong hệ thống.",
                'modal' => null,
                'result' => [
                    'code' => $clean,
                    'movieTitle' => 'Không tìm thấy vé',
                    'ageRating' => 'C16',
                    'time' => '—',
                    'seats' => '—',
                    'room' => 'Không xác định',
                    'holder' => 'Không xác định',
                    'birthYear' => 2000,
                    'note' => "Mã QR {$clean} không tồn tại hoặc không thuộc suất chiếu.",
                ],
                'log' => $log,
            ];
        }

        $phim = $don->suatChieu?->phim;
        $suat = $don->suatChieu;
        $rating = $phim?->nhan_do_tuoi ?? 'C16';
        $birthYear = (int) ($don->nam_sinh_nguoi_giu ?? 2004);
        $minAge = CgvFormat::requiredMinAge($rating);
        $customerAge = 2026 - $birthYear;

        if ($don->trang_thai === 'Đã hủy') {
            $log = $this->orderRepo->appendCheckInLog([
                'ma_ve' => $don->ma_ve_hien_thi ?? $clean,
                'phim_va_suat' => ($phim?->ten_phim ?? 'Lật Mặt 8').' / '.($suat?->bat_dau?->format('H:i') ?? '19:45'),
                'ghe' => $don->ghe_tom_tat ?? 'D4, D5',
                'gio_soat' => now()->format('H:i'),
                'ket_qua' => 'Từ chối · Vé đã hoàn',
                'cho_phep' => false,
            ]);

            return [
                'stage' => 'denied',
                'ok' => false,
                'reason' => 'Vé đã được hoàn và vô hiệu hóa.',
                'modal' => null,
                'result' => $this->formatCheckInCard($don, 'Vé đã được hoàn và vô hiệu hóa.'),
                'log' => $log,
            ];
        }

        if ($minAge > 0 && $customerAge < $minAge) {
            return [
                'stage' => 'denied',
                'ok' => false,
                'reason' => "Khách sinh năm {$birthYear} chưa đủ {$minAge} tuổi theo nhãn {$rating}.",
                'modal' => 'age-denied',
                'result' => $this->formatCheckInCard($don, "Chưa đủ {$minAge} tuổi theo nhãn {$rating}."),
                'log' => null,
            ];
        }

        return [
            'stage' => 'pending',
            'ok' => true,
            'reason' => 'Vé đang kiểm tra · Chưa ghi nhận vào phòng (14b).',
            'modal' => null,
            'result' => $this->formatCheckInCard($don, 'Vé đang kiểm tra · Chưa ghi nhận vào phòng'),
            'log' => null,
        ];
    }

    /**
     * Ghi nhận lượt vào phòng chiếu nguyên tử (UC16, UC18, RB3).
     */
    public function admitTicket(string $code, string $maNv = 'NV02'): array
    {
        $clean = strtoupper(trim($code));
        if ($clean === 'VE-88410') {
            return $this->inspectTicket('VE-88410');
        }

        $don = $this->orderRepo->findOrderByTicketOrOrderCode($clean);

        if (! $don) {
            return ['stage' => 'denied', 'ok' => false, 'reason' => 'Không tìm thấy vé hợp lệ trong hệ thống.', 'result' => $this->formatCheckInCard(null, 'Không tìm thấy vé hợp lệ trong hệ thống.')];
        }

        $phim = $don->suatChieu?->phim;
        $rating = $phim?->nhan_do_tuoi ?? 'C16';
        $birthYear = (int) ($don->nam_sinh_nguoi_giu ?? 2004);
        $minAge = CgvFormat::requiredMinAge($rating);
        if ($minAge > 0 && (2026 - $birthYear) < $minAge) {
            $this->orderRepo->appendCheckInLog([
                'ma_ve' => $don->ma_ve_hien_thi ?? $clean,
                'phim_va_suat' => ($phim?->ten_phim ?? 'Lật Mặt 8').' / '.($don->suatChieu?->bat_dau?->format('H:i') ?? '19:45'),
                'ghe' => $don->ghe_tom_tat ?? '',
                'gio_soat' => now()->format('H:i'),
                'ket_qua' => "Từ chối · Chưa đủ {$minAge} tuổi",
                'cho_phep' => false,
            ]);

            return [
                'stage' => 'denied',
                'ok' => false,
                'reason' => "Khách sinh năm {$birthYear} chưa đủ {$minAge} tuổi theo nhãn {$rating}.",
                'result' => $this->formatCheckInCard($don, "Chưa đủ {$minAge} tuổi theo nhãn {$rating}."),
            ];
        }

        if ($don->trang_thai === 'Đã hủy') {
            $this->orderRepo->appendCheckInLog([
                'ma_ve' => $don->ma_ve_hien_thi ?? $clean,
                'phim_va_suat' => ($phim?->ten_phim ?? 'Lật Mặt 8').' / '.($don->suatChieu?->bat_dau?->format('H:i') ?? '19:45'),
                'ghe' => $don->ghe_tom_tat ?? '',
                'gio_soat' => now()->format('H:i'),
                'ket_qua' => 'Từ chối · Vé đã hoàn',
                'cho_phep' => false,
            ]);

            return [
                'stage' => 'denied',
                'ok' => false,
                'reason' => 'Vé đã được hoàn và vô hiệu hóa.',
                'result' => $this->formatCheckInCard($don, 'Vé đã được hoàn và vô hiệu hóa.'),
            ];
        }

        $unscannedCount = Ve::where('ma_don', $don->ma_don)->where('trang_thai', 'Đã bán')->count();
        if ($unscannedCount === 0 && $don->gio_checkin_cuoi) {
            $this->orderRepo->appendCheckInLog([
                'ma_ve' => $don->ma_ve_hien_thi ?? $clean,
                'phim_va_suat' => ($phim?->ten_phim ?? 'Lật Mặt 8').' / '.($don->suatChieu?->bat_dau?->format('H:i') ?? '19:45'),
                'ghe' => $don->ghe_tom_tat ?? '',
                'gio_soat' => now()->format('H:i'),
                'ket_qua' => 'Từ chối · Vé đã quét trước đó',
                'cho_phep' => false,
            ]);

            return [
                'stage' => 'denied',
                'ok' => false,
                'reason' => "Vé {$don->ma_ve_hien_thi} đã được ghi nhận vào phòng lúc {$don->gio_checkin_cuoi}.",
                'result' => $this->formatCheckInCard($don, "Vé đã sử dụng lúc {$don->gio_checkin_cuoi} · Không ghi nhận trùng."),
            ];
        }

        $nowTime = now()->format('H:i');
        DB::transaction(function () use ($don, $maNv, $nowTime) {
            Ve::where('ma_don', $don->ma_don)
                ->where('trang_thai', 'Đã bán')
                ->update([
                    'trang_thai' => 'Đã sử dụng',
                    'thoi_gian_checkin' => now(),
                    'ma_nv_soat' => $maNv,
                ]);
            $don->update(['gio_checkin_cuoi' => $nowTime]);
        });

        $this->orderRepo->appendCheckInLog([
            'ma_ve' => $don->ma_ve_hien_thi ?? $clean,
            'phim_va_suat' => ($phim?->ten_phim ?? 'Lật Mặt 8').' / '.($don->suatChieu?->bat_dau?->format('H:i') ?? '19:45'),
            'ghe' => $don->ghe_tom_tat ?? 'D4, D5',
            'gio_soat' => $nowTime,
            'ket_qua' => 'Đã vào phòng',
            'cho_phep' => true,
        ]);

        return [
            'stage' => 'admitted',
            'ok' => true,
            'reason' => "Đã ghi nhận vé {$don->ma_ve_hien_thi} vào phòng!",
            'result' => $this->formatCheckInCard($don, "Đã ghi nhận lúc {$nowTime} · Không ghi nhận trùng lần nữa."),
        ];
    }

    public function saveShiftHandover(array $data): BienBanBanGiaoCa
    {
        $systemRevenue = (int) $data['system_revenue'];
        $actual = (int) $data['actual_counted'];
        $diff = $actual - $systemRevenue;

        return $this->pricingRepo->upsertReconciliation([
            'ma_bb' => $data['ma_bb'] ?? 'BB-3011-C2',
            'ma_nv' => $data['ma_nv'] ?? 'NV01',
            'ngay_doi_soat' => '2026-11-30',
            'ca_lam_viec' => $data['ca_lam_viec'] ?? 'Ca tối · 30/11/2026',
            'doanh_thu_he_thong' => $systemRevenue,
            'tien_mat_thuc_te' => $actual,
            'chenh_lech' => $diff,
            'ghi_chu' => $data['ghi_chu'] ?? ($diff === 0 ? 'Không phát sinh chênh lệch' : 'Chờ giải trình'),
            'trang_thai' => $diff === 0 ? 'Chờ quản lý duyệt' : 'Cần kiểm tra',
        ]);
    }

    public function approveReconciliation(string $maBb, string $maNvDuyet = 'QL01', ?string $note = null): BienBanBanGiaoCa
    {
        $bb = BienBanBanGiaoCa::findOrFail($maBb);
        $bb->update([
            'ma_nv_duyet' => $maNvDuyet,
            'ghi_chu' => $note ?: $bb->ghi_chu,
            'trang_thai' => 'Đã phê duyệt',
        ]);

        return $bb;
    }

    /**
     * Số liệu ca làm việc trực tiếp từ đơn hàng / giao dịch cộng số dư đầu ca chuẩn hóa.
     *
     * @return array<string, mixed>
     */
    public function computeShiftMetrics(string $shiftSelect = 'Ca tối · 30/11/2026'): array
    {
        $isMorning = str_contains($shiftSelect, 'sáng');
        $orders = DonHang::all();
        $extraCash = 0;
        $extraQr = 0;
        $extraRefund = 0;
        $extraTickets = 0;
        $extraFb = 0;

        if (! $isMorning) {
            foreach ($orders as $o) {
                if (in_array($o->ma_don, ['DH20261130-01', 'DH20261015-08', 'DH20260922-03'], true)) {
                    if ($o->trang_thai === 'Đã hủy') {
                        $extraRefund += (int) $o->tong_tien_ve;
                    }
                    continue;
                }
                if ($o->trang_thai === 'Đã hủy') {
                    $extraRefund += (int) $o->tong_tien_ve;
                    continue;
                }
                $amt = (int) $o->tong_thanh_toan;
                if (str_contains((string) $o->phuong_thuc, 'Tiền mặt')) {
                    $extraCash += $amt;
                } else {
                    $extraQr += $amt;
                }
                if ($o->ghe_tom_tat) {
                    $extraTickets += count(explode(',', $o->ghe_tom_tat));
                }
                if ((int) $o->tong_tien_combo > 0) {
                    $extraFb++;
                }
            }
        }

        $cashExpected = ($isMorning ? 18950000 : 28300000) + $extraCash - $extraRefund;
        $qrExpected = ($isMorning ? 9200000 : 14200000) + $extraQr;
        $maBb = $isMorning ? 'BB-3011-C1' : 'BB-3011-C2';
        $savedReport = BienBanBanGiaoCa::find($maBb);

        return [
            'maBb' => $maBb,
            'isMorning' => $isMorning,
            'savedNote' => $savedReport?->ghi_chu ?? 'Không phát sinh chênh lệch',
            'cashExpected' => $cashExpected,
            'qrExpected' => $qrExpected,
            'systemRevenue' => $cashExpected + $qrExpected,
            'totalTicketsToday' => 1420 + $extraTickets,
            'extraCash' => $extraCash,
            'extraQr' => $extraQr,
            'extraRefund' => $extraRefund,
            'extraTickets' => $extraTickets,
            'extraFb' => $extraFb,
            'thamSoHoanToiThieu' => ThamSo::intValue('GIO_HOAN_TOI_THIEU', 2),
        ];
    }

    private function formatCheckInCard(?DonHang $don, string $note): array
    {
        if (! $don) {
            return [
                'code' => 'VE-88412',
                'movieTitle' => 'Lật Mặt 8',
                'ageRating' => 'C16',
                'time' => '19:45',
                'seats' => 'D4 · D5',
                'room' => '2 ghế VIP / Phòng 03 IMAX',
                'holder' => 'Nguyễn Minh Anh',
                'birthYear' => 2004,
                'note' => $note,
            ];
        }

        $phim = $don->suatChieu?->phim;
        $suat = $don->suatChieu;
        $phong = $suat?->phongChieu;
        $seatsFmt = str_replace(', ', ' · ', (string) $don->ghe_tom_tat);

        return [
            'code' => $don->ma_ve_hien_thi ?? $don->ma_don,
            'movieTitle' => $phim?->ten_phim ?? 'Lật Mặt 8',
            'ageRating' => $phim?->nhan_do_tuoi ?? 'C16',
            'time' => $suat?->bat_dau?->format('H:i') ?? '19:45',
            'seats' => $seatsFmt ?: 'D4 · D5',
            'room' => ($phong?->ten_phong ?? 'Phòng 03').' ('.($suat?->dinh_dang_chieu ?? 'IMAX').')',
            'holder' => $don->ten_nguoi_giu ?? 'Nguyễn Minh Anh',
            'birthYear' => (int) ($don->nam_sinh_nguoi_giu ?? 2004),
            'note' => $note,
        ];
    }
}
