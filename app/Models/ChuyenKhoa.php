<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\UsesTenantConnection;

class ChuyenKhoa extends Model
{
    use UsesTenantConnection;
    protected $table = 'chuyen_khoas';
    protected $fillable = [
        'ten_chuyen_khoa',
        'mo_ta',
        'tinh_trang',
    ];
}
