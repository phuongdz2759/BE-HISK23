<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\UsesTenantConnection;

class LichLamViec extends Model
{
    use UsesTenantConnection;
    protected $table = 'lich_lam_viecs';
    protected $fillable = [
        'id_bac_si',
        'ngay_lam_viec',
        'thoi_gian_bat_dau',
        'thoi_gian_ket_thuc',
    ];
}
