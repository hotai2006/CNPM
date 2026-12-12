<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Khách hàng có tài khoản trên hệ thống CGV.
 */
class KhachHang extends Model
{
    protected $table = 'khach_hang';

    protected $primaryKey = 'ma_kh';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'ma_kh',
        'ho_ten',
        'so_dien_thoai',
        'email',
        'ngay_sinh',
        'mat_khau_bam',
    ];

    protected $hidden = ['mat_khau_bam'];

    protected $casts = [
        'ngay_sinh' => 'date',
    ];

    public function theHoiVien(): HasOne
    {
        return $this->hasOne(TheHoiVien::class, 'ma_kh', 'ma_kh');
    }

    public function donHangs(): HasMany
    {
        return $this->hasMany(DonHang::class, 'ma_kh', 'ma_kh');
    }
}
