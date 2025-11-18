<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use App\Models\Admin;
use App\Models\ChucVu;
use App\Models\ChiTietChucVu;
use App\Models\PhanQuyen;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Info(
 *     title="Hệ Thống Quản Lý Phòng Khám API",
 *     version="1.0.0",
 *     description="Tài liệu API cho hệ thống quản lý phòng khám bao gồm quản lý admin, nhân viên, bác sĩ, bệnh nhân và lịch hẹn",
 *     @OA\Contact(
 *         email="support@phongkham.com"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://127.0.0.1:8000",
 *     description="Local development server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Nhập token xác thực vào đây"
 * )
 *
 * @OA\Tag(
 *     name="1. 📁 ADMIN",
 *     description="Hệ thống quản lý dành cho quản trị viên"
 * )
 * @OA\Tag(
 *     name="1.01. Admin ➤ Xác thực",
 *     description="Đăng nhập, đăng xuất Admin"
 * )
 * @OA\Tag(
 *     name="1.02. Admin ➤ Profile",
 *     description="Quản lý thông tin cá nhân Admin"
 * )
 * @OA\Tag(
 *     name="1.03. Admin ➤ Nhân viên",
 *     description="Quản lý nhân viên trong hệ thống"
 * )
 * @OA\Tag(
 *     name="1.04. Admin ➤ Bác sĩ",
 *     description="Quản lý bác sĩ"
 * )
 * @OA\Tag(
 *     name="1.05. Admin ➤ Bệnh nhân",
 *     description="Quản lý bệnh nhân"
 * )
 * @OA\Tag(
 *     name="1.06. Admin ➤ Chức vụ",
 *     description="Quản lý chức vụ"
 * )
 * @OA\Tag(
 *     name="1.07. Admin ➤ Phân quyền",
 *     description="Quản lý phân quyền"
 * )
 * @OA\Tag(
 *     name="1.08. Admin ➤ Phòng khám",
 *     description="Quản lý phòng khám"
 * )
 * @OA\Tag(
 *     name="1.09. Admin ➤ Chuyên khoa",
 *     description="Quản lý chuyên khoa"
 * )
 * @OA\Tag(
 *     name="1.10. Admin ➤ Lịch hẹn",
 *     description="Quản lý lịch hẹn"
 * )
 * @OA\Tag(
 *     name="1.11. Admin ➤ Lịch làm việc",
 *     description="Quản lý lịch làm việc bác sĩ"
 * )
 * @OA\Tag(
 *     name="1.12. Admin ➤ Slide",
 *     description="Quản lý slide trang chủ"
 * )
 * @OA\Tag(
 *     name="1.13. Admin ➤ Hồ sơ bệnh án",
 *     description="Quản lý hồ sơ bệnh án"
 * )
 * @OA\Tag(
 *     name="1.14. Admin ➤ Thống kê",
 *     description="Thống kê và báo cáo"
 * )
 *
 * @OA\Tag(
 *     name="2. 📁 BÁC SĨ",
 *     description="Hệ thống quản lý dành cho bác sĩ"
 * )
 * @OA\Tag(
 *     name="2.01. Bác sĩ ➤ Xác thực",
 *     description="Đăng nhập, đăng ký, kích hoạt tài khoản"
 * )
 * @OA\Tag(
 *     name="2.02. Bác sĩ ➤ Profile",
 *     description="Quản lý thông tin cá nhân"
 * )
 * @OA\Tag(
 *     name="2.03. Bác sĩ ➤ Bệnh nhân",
 *     description="Xem danh sách bệnh nhân"
 * )
 * @OA\Tag(
 *     name="2.04. Bác sĩ ➤ Lịch hẹn",
 *     description="Quản lý lịch hẹn"
 * )
 * @OA\Tag(
 *     name="2.05. Bác sĩ ➤ Lịch làm việc",
 *     description="Xem lịch làm việc cá nhân"
 * )
 *
 * @OA\Tag(
 *     name="3. 📁 BỆNH NHÂN",
 *     description="Hệ thống quản lý dành cho bệnh nhân"
 * )
 * @OA\Tag(
 *     name="3.01. Bệnh nhân ➤ Xác thực",
 *     description="Đăng nhập, đăng ký, kích hoạt tài khoản"
 * )
 * @OA\Tag(
 *     name="3.02. Bệnh nhân ➤ Profile",
 *     description="Quản lý thông tin cá nhân"
 * )
 * @OA\Tag(
 *     name="3.03. Bệnh nhân ➤ Đặt lịch khám",
 *     description="Đặt lịch và hủy lịch khám"
 * )
 * @OA\Tag(
 *     name="3.04. Bệnh nhân ➤ Lịch hẹn",
 *     description="Xem lịch hẹn của bản thân"
 * )
 *
 * @OA\Tag(
 *     name="4. 🌐 CLIENT",
 *     description="API công khai cho trang web"
 * )
 */
abstract class Controller
{
    public function isAdmin()
    {
        $user = Auth::guard('sanctum')->user();

        if ($user instanceof \App\Models\Admin) {
            return $user;
        }
        return false;
    }
    public function isBacSi()
    {
        $user = Auth::guard('sanctum')->user();
        if ($user instanceof \App\Models\BacSi) {
            return $user;
        }
        return false;
    }
    public function isBenhNhan()
    {
        $user = Auth::guard('sanctum')->user();
        if ($user instanceof \App\Models\BenhNhan) {
            return $user;
        }
        return false;
    }
    public function checkQuyen($id_chuc_nang)
    {
        $user = $this->isAdmin();
        if ($user) {
            if ($user->is_master == 1) {
                return true;
            }

            if ($user->id_chuc_vu) {
                $check = PhanQuyen::where('id_chuc_vu', $user->id_chuc_vu)
                    ->where('id_chuc_nang', $id_chuc_nang)
                    ->first();
                if ($check) {
                    return true;
                }

                return false;
            }
        }

        return false;
    }
}
