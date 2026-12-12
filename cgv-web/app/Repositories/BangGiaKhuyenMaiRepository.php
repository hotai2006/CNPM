<?php

namespace App\Repositories;

use App\Models\BangGia;
use App\Models\BienBanBanGiaoCa;
use App\Models\Combo;
use App\Models\ThamSo;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tầng truy cập dữ liệu (DAL / DB): Bảng giá, Combo, Voucher, Tham số & Biên bản đối soát ca.
 */
class BangGiaKhuyenMaiRepository
{
    public function allPricingRules(): Collection
    {
        return BangGia::orderBy('ma_bang_gia')->get();
    }

    public function resolveSeatPrice(string $seatType, string $format, string $dayType = 'Cuối tuần', string $timeSlot = 'Sau 17:00', int $fallback = 135000): int
    {
        $shortFmt = str_contains($format, 'IMAX') ? 'IMAX' : (str_contains($format, '4DX') ? '4DX' : (str_contains($format, '3D') ? '3D' : '2D'));

        $exact = BangGia::where('loai_ghe', $seatType)
            ->where('dinh_dang', $shortFmt)
            ->where('loai_ngay', $dayType)
            ->where('khung_gio', $timeSlot)
            ->first();

        if ($exact) {
            return (int) $exact->gia_co_ban;
        }

        $bySeatAndFmt = BangGia::where('loai_ghe', $seatType)
            ->where('dinh_dang', $shortFmt)
            ->first();

        return $bySeatAndFmt ? (int) $bySeatAndFmt->gia_co_ban : $fallback;
    }

    public function upsertPricingRule(array $data): BangGia
    {
        return BangGia::updateOrCreate(['ma_bang_gia' => $data['ma_bang_gia']], $data);
    }

    public function allCombos(?string $search = null): Collection
    {
        return Combo::when($search, function ($q) use ($search) {
            $term = '%'.trim($search).'%';
            $q->where(fn ($sub) => $sub->where('ten_combo', 'like', $term)
                ->orWhere('ma_combo', 'like', $term)
                ->orWhere('mo_ta', 'like', $term));
        })->orderBy('ma_combo')->get();
    }

    public function upsertCombo(array $data): Combo
    {
        return Combo::updateOrCreate(['ma_combo' => $data['ma_combo']], $data);
    }

    public function filterVouchers(?string $search = null, ?string $tier = null, ?string $type = null): Collection
    {
        return Voucher::orderBy('ma_voucher')
            ->get()
            ->filter(function (Voucher $v) use ($search, $tier, $type) {
                $okQ = true;
                if ($search) {
                    $needle = mb_strtolower(trim($search));
                    $okQ = str_contains(mb_strtolower($v->ma_voucher.' '.$v->badge.' '.$v->tieu_de), $needle);
                }
                $okTier = true;
                if ($tier && $tier !== 'ALL') {
                    $okTier = str_contains(strtoupper($v->badge), strtoupper($tier));
                }
                $okType = true;
                if ($type && $type !== 'ALL') {
                    $okType = $v->loai_giam === $type;
                }

                return $okQ && $okTier && $okType;
            })
            ->values();
    }

    public function findVoucher(string $code): ?Voucher
    {
        return Voucher::whereRaw('UPPER(ma_voucher) = ?', [strtoupper(trim($code))])->first();
    }

    public function upsertVoucher(array $data): Voucher
    {
        return Voucher::updateOrCreate(['ma_voucher' => $data['ma_voucher']], $data);
    }

    public function allParameters(): Collection
    {
        return ThamSo::orderBy('ma_tham_so')->get();
    }

    public function allReconciliations(): Collection
    {
        return BienBanBanGiaoCa::with('nhanVienLap')->latest('ngay_doi_soat')->get();
    }

    public function upsertReconciliation(array $data): BienBanBanGiaoCa
    {
        return BienBanBanGiaoCa::updateOrCreate(['ma_bb' => $data['ma_bb']], $data);
    }
}
