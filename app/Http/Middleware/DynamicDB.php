<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\TenantService;
use Symfony\Component\HttpFoundation\Response;

class DynamicDB
{
    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Lấy tenant từ request
        $tenant = $this->tenantService->getCurrentTenant();

        if ($tenant) {
            // Thiết lập connection cho tenant
            $this->tenantService->setTenantConnection($tenant);

            // Lưu tenant vào request để sử dụng sau này
            $request->merge(['tenant' => $tenant]);
        } else {
            // Nếu không tìm thấy tenant, có thể throw exception hoặc dùng default connection
            // Tùy vào yêu cầu của bạn, có thể bỏ qua hoặc yêu cầu authentication
            // Ở đây tôi sẽ dùng default connection
        }

        return $next($request);
    }
}
