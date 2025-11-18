<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaseModel extends Model
{
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        // Nếu bạn đã set database.default = tenant trong middleware thì dòng này không cần
        $this->setConnection(config('database.default'));
    }
}
