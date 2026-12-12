<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Suất chiếu phim tại phòng chiếu cụ thể.
 */
class SuatChieu extends Model
{
    protected $table = 'suat_chieu';

    protected $primaryKey = 'ma_suat';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'ma_suat',
        'ma_phim',
        'ma_phong',
        'ma_bang_gia',
        'ngay_chieu',
        'bat_dau',
        'ket_thuc',
        'dinh_dang_chieu',
        'gia_co_ban',
        'trang_thai',
    ];

    protected $casts = [
        'ngay_chieu' => 'date',
        'bat_dau' => 'datetime',
        'ket_thuc' => 'datetime',
    ];

    public function phim(): BelongsTo
    {
        return $this->belongsTo(Phim::class, 'ma_phim', 'ma_phim');
    }

    public function phongChieu(): BelongsTo
    {
        return $this->belongsTo(PhongChieu::class, 'ma_phong', 'ma_phong');
    }

    public function ves(): HasMany
    {
        return $this->hasMany(Ve::class, 'ma_suat', 'ma_suat');
    }
}
