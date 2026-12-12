<?php

namespace App\Repositories;

use App\Models\Ghe;
use App\Models\PhongChieu;
use App\Models\RapChieu;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tầng truy cập dữ liệu (DAL / DB): Cụm rạp, phòng chiếu và sơ đồ ghế.
 */
class PhongGheRepository
{
    public function allCinemas(): Collection
    {
        return RapChieu::orderBy('ma_rap')->get();
    }

    public function upsertCinema(array $data): RapChieu
    {
        return RapChieu::updateOrCreate(['ma_rap' => $data['ma_rap']], $data);
    }

    public function allRooms(?string $search = null, ?string $cinemaId = null): Collection
    {
        return PhongChieu::with(['ghes', 'rapChieu'])
            ->when($cinemaId && $cinemaId !== 'ALL', fn ($q) => $q->where('ma_rap', $cinemaId))
            ->when($search, function ($q) use ($search) {
                $term = '%'.trim($search).'%';
                $q->where(fn ($sub) => $sub->where('ma_phong', 'like', $term)
                    ->orWhere('ten_phong', 'like', $term)
                    ->orWhere('dinh_dang_phong', 'like', $term));
            })
            ->orderBy('ma_phong')
            ->get();
    }

    public function findRoomWithSeats(string $maPhong): PhongChieu
    {
        return PhongChieu::with('ghes')->findOrFail($maPhong);
    }

    public function updateRoom(string $maPhong, array $attributes): PhongChieu
    {
        $room = PhongChieu::findOrFail($maPhong);
        $room->fill($attributes);
        $room->save();

        return $room->fresh('ghes');
    }

    public function createRoom(array $attributes): PhongChieu
    {
        $room = PhongChieu::create($attributes);
        $letters = 'ABCDEFGHIJ';
        $rows = [];
        for ($r = 0; $r < $room->so_hang; $r++) {
            $rowChar = $letters[$r];
            $loaiGhe = ($r === 2 || $r === 3) ? 'VIP' : ($r === 4 ? 'Sweetbox' : 'Thường');
            for ($c = 1; $c <= $room->so_cot; $c++) {
                $rows[] = [
                    'ma_ghe' => $room->ma_phong.'-'.$rowChar.$c,
                    'ma_phong' => $room->ma_phong,
                    'hang_ghe' => $rowChar,
                    'so_thu_tu' => $c,
                    'loai_ghe' => $loaiGhe,
                    'trang_thai' => 'Hoạt động',
                ];
            }
        }
        Ghe::insert($rows);

        return $room->fresh('ghes');
    }

    public function updateSeat(string $maPhong, string $hang, int $stt, string $loaiGhe, string $trangThai): Ghe
    {
        $seat = Ghe::where('ma_phong', $maPhong)
            ->where('hang_ghe', $hang)
            ->where('so_thu_tu', $stt)
            ->firstOrFail();

        $seat->update([
            'loai_ghe' => $loaiGhe,
            'trang_thai' => $trangThai,
        ]);

        return $seat;
    }

    public function deleteRoom(string $maPhong): bool
    {
        return (bool) PhongChieu::where('ma_phong', $maPhong)->delete();
    }
}
