<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\UsesTenantConnection;

class PhanQuyen extends Model
{
    use UsesTenantConnection;
    protected $table = 'phan_quyens';
    protected $fillable = [
        'id_chuc_vu',
        'id_chuc_nang',
    ];
}
