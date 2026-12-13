<?php

namespace App\Repositories;

use App\Models\ChiTietCombo;
use App\Models\DonHang;
use App\Models\GiaoDichThanhToan;
use App\Models\NhatKySoatVe;
use App\Models\Ve;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tầng truy cập dữ liệu (DAL / DB): Vé, Đơn hàng, Chi tiết combo, Giao dịch thanh toán & Soát vé.
 */
class DonHangVeRepository
{
    public function ticketsForShowtime(string $maSuat): Collection
    {
        return Ve::with('ghe')->where('ma_suat', $maSuat)->get();
    }

    public function ordersForMemberOrAll(?string $maKh = null, ?string $query = null, ?string $status = null): Collection
    {
        return DonHang::with(['suatChieu.phim', 'suatChieu.phongChieu.rapChieu', 'chiTietCombos.combo'])
            ->when($maKh, fn ($q) => $q->where('ma_kh', $maKh))
            ->orderByDesc('thoi_gian_tao')
            ->get()
            ->filter(function (DonHang $don) use ($query, $status) {
                $displayStatus = $this->resolveTicketDisplayStatus($don);
                $don->setAttribute('display_status', $displayStatus);

                $okQ = true;
                if ($query) {
                    $needle = mb_strtolower(trim($query));
                    $title = $don->suatChieu?->phim?->ten_phim ?? 'Đơn F&B';
                    $hay = mb_strtolower($don->ma_don.' '.($don->ma_ve_hien_thi ?? '').' '.$title);
                    $okQ = str_contains($hay, $needle);
                }
                $okSt = true;
                if ($status && $status !== 'ALL') {
                    $normalized = $status === 'Đã hủy' ? 'Đã hoàn vé' : $status;
                    $okSt = $displayStatus === $normalized;
                }

                return $okQ && $okSt;
            })
            ->values();
    }

    public function findOrderByTicketOrOrderCode(string $code): ?DonHang
    {
        $clean = strtoupper(trim($code));
        if ($clean === '') {
            return null;
        }

        return DonHang::with(['suatChieu.phim', 'suatChieu.phongChieu.rapChieu', 'chiTietCombos.combo', 'khachHang.theHoiVien', 'ves'])
            ->where(function ($q) use ($clean) {
                $q->whereRaw('UPPER(ma_don) = ?', [$clean])
                    ->orWhereRaw('UPPER(ma_ve_hien_thi) = ?', [$clean])
                    ->orWhereRaw('UPPER(ma_fb_hien_thi) = ?', [$clean])
                    ->orWhereHas('ves', fn ($vq) => $vq->whereRaw('UPPER(ma_qr) = ?', [$clean]));
            })
            ->first();
    }

    public function resolveTicketDisplayStatus(DonHang $don): string
    {
        if ($don->trang_thai === 'Đã hủy') {
            return 'Đã hoàn vé';
        }
        if ($don->gio_checkin_cuoi) {
            return 'Đã sử dụng';
        }
        if ($don->trang_thai === 'Chờ thanh toán') {
            return 'Chờ thanh toán';
        }

        return 'Sắp chiếu';
    }

    public function recentCheckInLogs(?string $statusFilter = null): Collection
    {
        return NhatKySoatVe::latest('id')
            ->get()
            ->filter(function (NhatKySoatVe $log) use ($statusFilter) {
                if ($statusFilter === 'Đã vào phòng') {
                    return $log->cho_phep;
                }
                if ($statusFilter === 'Từ chối') {
                    return ! $log->cho_phep;
                }

                return true;
            })
            ->values();
    }

    public function createOrderRecord(array $orderData, array $comboLines = []): DonHang
    {
        $don = DonHang::create($orderData);
        foreach ($comboLines as $line) {
            ChiTietCombo::create([
                'ma_don' => $don->ma_don,
                'ma_combo' => $line['ma_combo'],
                'so_luong' => $line['so_luong'],
                'don_gia' => $line['don_gia'],
                'thanh_tien' => $line['thanh_tien'],
            ]);
        }

        return $don;
    }

    public function recordPaymentTransaction(array $txData): GiaoDichThanhToan
    {
        return GiaoDichThanhToan::create($txData);
    }

    public function findOrderByPaymentReference(string $reference): ?DonHang
    {
        $maDon = GiaoDichThanhToan::where('ma_tham_chieu', $reference)->value('ma_don');

        return $maDon ? DonHang::with(['suatChieu.phim', 'suatChieu.phongChieu.rapChieu'])->find($maDon) : null;
    }

    public function appendCheckInLog(array $logData): NhatKySoatVe
    {
        return NhatKySoatVe::create($logData);
    }
}
