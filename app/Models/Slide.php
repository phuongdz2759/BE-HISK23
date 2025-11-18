<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\UsesTenantConnection;

class Slide extends Model
{
    use UsesTenantConnection;
    protected $table = 'slides';
    protected $fillable = [
        'hinh_anh',
        'tinh_trang',
    ];
}
