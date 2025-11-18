<?php

namespace App\Traits;

trait UsesTenantConnection
{
    /**
     * Get the database connection name for the model.
     * Tự động sử dụng tenant connection nếu có
     */
    public function getConnectionName()
    {
        // Kiểm tra xem có tenant connection không
        if (config('database.default') === 'tenant') {
            return 'tenant';
        }

        // Nếu không có tenant, dùng connection mặc định của model
        return $this->connection ?? config('database.default');
    }
}
