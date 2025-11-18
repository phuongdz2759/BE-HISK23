<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\UsesTenantConnection;

class ChucNang extends Model
{
    use UsesTenantConnection;
    protected $table = 'chuc_nangs';
    protected $fillable = [
        'ten_chuc_nang',
    ];
}
