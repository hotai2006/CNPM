<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tham số cấu hình hệ thống (theo chuẩn thiết kế CSDL CNPM).
 */
class ThamSo extends Model
{
    protected $table = 'tham_so';

    protected $primaryKey = 'ma_tham_so';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['ma_tham_so', 'ten_tham_so', 'gia_tri', 'mo_ta'];

    public static function intValue(string $key, int $default): int
    {
        $row = static::find($key);

        return $row ? (int) $row->gia_tri : $default;
    }
}
