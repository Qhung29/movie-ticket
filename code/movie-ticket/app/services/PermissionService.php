<?php

namespace App\Services;

use App\Core\Database\Database;
use App\Dtos\JsonDataErrorRespose;
use App\Dtos\JsonResponse;





class PermissionService
{
    private static $RESOURCE = [
        "combo" => "Combo",
        "ghe" => "Ghế",
        "hoandon" => "Hóa đơn",
        "khuyenmai" => "Khuyến mãi",
        "loaighe" => "Loại ghế",
        "loaive" => "Loại vé",
        "nguoidung" => "Người dùng",
        "nhomquyen" => "Nhóm quyền",
        "phim" => "Phim",
        "phongchieu" => "Phòng chiếu",
        "quyen" => "Quyền",
        "rapchieu" => "Rạp chiếu",
        "suatchieu" => "Suất chiếu",
        "taikhoan" => "Tài khoản",
        "theloai" => "Thể loại",
        "thucpham" => "Thực phẩm",
        "ve" => "Vé"
    ];
    private static $ACTION = [
        "create" => "Tạo",
        "read" => "Xem",
        "update" => "Sửa",
        "delete" => "Xóa"
    ];
    public static function getAllPermissions()
    {
        $permissions = Database::findAll("Quyen");
        $grouped = [];
        foreach ($permissions as $permission) {
            $split = explode(":", $permission['TenQuyen']);
            if (count($split) != 2) {
                $grouped[$permission['TenQuyen']] = [
                    "permission" => $permission['TenQuyen'],
                    "description" => $permission['MoTa'],
                    "MaQuyen" => $permission['MaQuyen'],
                ];
                continue;
            }
            $resource = $split[1];
            $action = $split[0];
            if (!array_key_exists($resource, $grouped)) {
                $grouped[$resource] = [
                    "resource" => $resource,
                    "resource_name" => self::$RESOURCE[$resource],
                    "actions" => []
                ];
            }
            $grouped[$resource]["actions"][] = [
                "action" => $action,
                "resource" => $resource,
                "MaQuyen" => $permission['MaQuyen'],
                "TenQuyen" => $permission['TenQuyen'],
                "TrangThai" => $permission['TrangThai'],
                "MoTa" => $permission['MoTa'],
                "action_name" => self::$ACTION[$action]
            ];
        }
        return $grouped;
    }
    public static function getPermissionByRole($roleId)
    {
        $permissions = Database::query("SELECT Quyen.MaQuyen, Quyen.TenQuyen
         FROM CT_NhomQuyen_Quyen JOIN Quyen ON CT_NhomQuyen_Quyen.MaQuyen = Quyen.MaQuyen WHERE MaNhomQuyen = ?", [$roleId]);
        return $permissions;
    }
}