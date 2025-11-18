<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\UsesTenantConnection;

class ChucVu extends Model
{
    use UsesTenantConnection;
    protected $table = 'chuc_vus';
    protected $fillable = [
        'ten_chuc_vu',
        'tinh_trang',
    ];
}
