<?php

namespace App\Repositories;

use App\Models\Ghe;
use App\Models\SuatChieu;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tầng truy cập dữ liệu (DAL / DB): Suất chiếu và trạng thái ghế theo suất.
 */
class SuatChieuRepository
{
    public function allWithRelations(): Collection
    {
        return SuatChieu::with(['phim', 'phongChieu.rapChieu'])
            ->orderBy('bat_dau')
            ->get()
            ->each(function (SuatChieu $st) {
                $avail = Ve::where('ma_suat', $st->ma_suat)->where('trang_thai', 'Trống')->count();
                $total = $st->phongChieu?->so_ghe ?: Ve::where('ma_suat', $st->ma_suat)->count();
                $st->setAttribute('available_seats', $avail);
                $st->setAttribute('total_seats', $total);
            });
    }

    public function findDetailed(string $maSuat): SuatChieu
    {
        return SuatChieu::with(['phim', 'phongChieu.rapChieu', 'phongChieu.ghes'])
            ->findOrFail($maSuat);
    }

    /**
     * Kiểm tra xung đột lịch chiếu theo RB1 (tính cả suất vắt qua nửa đêm và khoảng nghỉ Δ phút).
     */
    public function findConflictingShowtime(
        string $maPhong,
        Carbon $start,
        Carbon $end,
        int $cleanupMinutes,
        ?string $excludeMaSuat = null
    ): ?SuatChieu {
        $candidates = SuatChieu::with('phim')
            ->where('ma_phong', $maPhong)
            ->when($excludeMaSuat, fn ($q) => $q->where('ma_suat', '!=', $excludeMaSuat))
            ->get();

        foreach ($candidates as $existing) {
            $exStart = $existing->bat_dau;
            $exEndWithClean = $existing->ket_thuc->copy()->addMinutes($cleanupMinutes);
            $newEndWithClean = $end->copy()->addMinutes($cleanupMinutes);

            if ($start->lt($exEndWithClean) && $exStart->lt($newEndWithClean)) {
                return $existing;
            }
        }

        return null;
    }

    public function createWithTickets(array $showtimeData): SuatChieu
    {
        return DB::transaction(function () use ($showtimeData) {
            $suat = SuatChieu::create($showtimeData);
            $seats = Ghe::where('ma_phong', $suat->ma_phong)->get();
            $tickets = [];
            foreach ($seats as $seat) {
                $code = $seat->hang_ghe.$seat->so_thu_tu;
                $tickets[] = [
                    'ma_ve' => $suat->ma_suat.'-'.$code,
                    'ma_suat' => $suat->ma_suat,
                    'ma_ghe' => $seat->ma_ghe,
                    'ma_bang_gia' => $suat->ma_bang_gia,
                    'ma_don' => null,
                    'ma_nv_soat' => null,
                    'trang_thai' => $seat->trang_thai === 'Bảo trì' ? 'Đã hủy' : 'Trống',
                    'gia_ban' => $suat->gia_co_ban,
                    'ma_qr' => null,
                ];
            }
            foreach (array_chunk($tickets, 60) as $chunk) {
                Ve::insert($chunk);
            }

            return $suat;
        });
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function deleteShowtime(string $maSuat): array
    {
        $suat = SuatChieu::find($maSuat);
        if (! $suat) {
            return ['ok' => false, 'message' => 'Không tìm thấy suất chiếu cần xóa.'];
        }
        $hasSold = Ve::where('ma_suat', $maSuat)
            ->whereIn('trang_thai', ['Đã bán', 'Đã sử dụng', 'Đang giữ'])
            ->exists();
        if ($hasSold) {
            return ['ok' => false, 'message' => "Không thể xóa suất {$maSuat} vì đã có vé bán ra."];
        }
        DB::transaction(function () use ($maSuat, $suat) {
            Ve::where('ma_suat', $maSuat)->delete();
            $suat->delete();
        });

        return ['ok' => true, 'message' => "Đã xóa suất chiếu {$maSuat}."];
    }
}
