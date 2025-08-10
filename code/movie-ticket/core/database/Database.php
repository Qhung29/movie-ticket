<?php

namespace App\Core\Database;

use App\Core\Logger;
use mysqli;


class Database
{
    // Biến mysqli tĩnh để lưu trữ kết nối cơ sở dữ liệu
    private static mysqli $mysqli;

    /**
     * Khởi tạo kết nối cơ sở dữ liệu.
     * Phương thức này nên được gọi một lần khi bắt đầu ứng dụng.
     */
    public static function init_db()
    {
        static::$mysqli = Connection::make($GLOBALS['config']['database']);
    }

    /**
     * Thoát các ký tự đặc biệt trong chuỗi để ngăn chặn SQL injection.
     * @param string $string Chuỗi cần được thoát.
     * @return string Chuỗi đã được thoát.
     */
    public static function real_escape_string($string)
    {
        return static::$mysqli->real_escape_string($string);
    }

    /**
     * Chèn một hàng mới vào bảng.
     * @param string $table Tên bảng.
     * @param array $parameters Mảng các tham số dạng key-value.
     * @return int|bool ID của hàng được chèn hoặc false nếu thất bại.
     */
    public static function insert(string $table, array $parameters)
    {
        $sql = sprintf(
            'insert into %s (%s) values (%s)',
            $table,
            implode(', ', array_keys($parameters)),
            '?' . str_repeat(', ?', count($parameters) - 1)
        );
        try {
            $statement = static::$mysqli->prepare($sql);
            $statement->execute(array_values($parameters));
            $lastId = static::$mysqli->insert_id;
            return $lastId;
        } catch (\Exception $e) {
            Logger::error($e->getMessage());
        }
        return false;
    }

    /**
     * Thực thi một truy vấn SQL.
     * @param string $sql Truy vấn SQL.
     * @param array $params Mảng các tham số.
     * @return bool True nếu thành công, false nếu thất bại.
     */
    public static function execute(string $sql, array $params)
    {
        $statement = static::$mysqli->prepare($sql);
        return $statement->execute($params);
    }

    /**
     * Thực hiện truy vấn và trả về tất cả các hàng kết quả.
     * @param string $sql Truy vấn SQL.
     * @param array $params Mảng các tham số.
     * @return array Mảng các hàng kết quả.
     */
    public static function query(string $sql, array $params)
    {
        $statement = static::$mysqli->prepare($sql);
        $statement->execute($params);
        return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Thực hiện truy vấn và trả về hàng đầu tiên.
     * @param string $sql Truy vấn SQL.
     * @param array $params Mảng các tham số.
     * @return array|null Hàng đầu tiên hoặc null nếu không có kết quả.
     */
    public static function queryOne(string $sql, array $params)
    {
        $statement = static::$mysqli->prepare($sql);
        $statement->execute($params);
        return $statement->get_result()->fetch_assoc();
    }


    /**
     * Cập nhật dữ liệu trong bảng.
     * @param string $table Tên bảng.
     * @param array $parameters Mảng các tham số dạng key-value.
     * @param string $condition Điều kiện WHERE.
     * @return bool True nếu thành công, false nếu thất bại.
     */
    public static function update(string $table, array $parameters, string $condition)
    {
        $sql = sprintf(
            'update %s set %s where %s',
            $table,
            implode(', ', array_map(fn($key) => "$key = " . self::getSqlValue($parameters[$key]), array_keys($parameters))),
            $condition
        );
        $statement = static::$mysqli->prepare($sql);
        return $statement->execute();
    }

    /**
     * Lấy giá trị SQL an toàn.
     * @param mixed $value Giá trị.
     * @return string Giá trị SQL an toàn.
     */
    private static function getSqlValue($value)
    {
        if (is_null($value)) {
            return 'NULL';
        }
        if (is_string($value)) {
            // Ngăn chặn SQL injection
            $value = static::$mysqli->real_escape_string($value);
            return "'$value'";
        }
        return $value;
    }

    /**
     * Xóa dữ liệu khỏi bảng.
     * @param string $table Tên bảng.
     * @param string $condition Điều kiện WHERE.
     * @return bool True nếu thành công, false nếu thất bại.
     */
    public static function delete(string $table, string $condition)
    {
        $sql = sprintf(
            'delete from %s where %s',
            $table,
            $condition
        );
        $statement = static::$mysqli->prepare($sql);
        return $statement->execute();
    }

    /**
     * Đếm số lượng hàng trả về từ truy vấn.
     * @param string $query Truy vấn SQL.
     * @param array $params Mảng các tham số.
     * @return int Số lượng hàng.
     */
    public static function count(string $query, array $params)
    {
        $statement = static::$mysqli->prepare($query);
        $statement->execute($params);
        $result = $statement->get_result()->num_rows;
        return $result;
    }

    /**
     * Bắt đầu giao dịch.
     */
    public static function beginTransaction()
    {
        static::$mysqli->begin_transaction();
    }

    /**
     * Lưu giao dịch.
     */
    public static function commit()
    {
        static::$mysqli->commit();
    }

    /**
     * Hoàn tác giao dịch.
     */
    public static function rollback()
    {
        static::$mysqli->rollback();
    }

    /**
     * Đóng kết nối cơ sở dữ liệu.
     */
    public static function close()
    {
        static::$mysqli->close();
    }

    /**
     * Lấy tất cả các hàng từ bảng.
     * @param string $table Tên bảng.
     * @param array $columns Mảng các cột cần lấy. Mặc định là tất cả (*).
     * @return array Mảng các hàng kết quả.
     */
    public static function findAll(string $table, array $columns = ['*'])
    {
        $sql = "SELECT " . implode(',', $columns) . " FROM $table";
        $statement = static::$mysqli->prepare($sql);
        $statement->execute();
        return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Chèn nhiều hàng vào bảng cùng một lúc.
     * @param string $table Tên bảng.
     * @param array $data Mảng dữ liệu, mỗi phần tử là một mảng đại diện cho một hàng.
     * @return int|false Số lượng hàng được chèn hoặc false nếu thất bại.
     */
    public static function insertMany(string $table, array $data)
    {
        if (empty($data)) {
            return false;
        }

        $columns = array_keys($data[0]);
        $placeholders = str_repeat('?,', count($columns) - 1) . '?';
        $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(',', $columns), $placeholders);

        try {
            $stmt = static::$mysqli->prepare($sql);

            $params = array();
            $paramTypes = '';
            foreach ($data as $row) {
                $rowParams = array();
                $rowParamTypes = '';
                foreach ($row as $value) {
                    $rowParams[] = &$value;
                    $rowParamTypes .= self::getParamType($value);
                }
                $params = array_merge($params, $rowParams);
                $paramTypes .= $rowParamTypes;
            }

            $stmt->bind_param($paramTypes, ...$params);
            $stmt->execute();

            return static::$mysqli->affected_rows;
        } catch (\Exception $e) {
            error_log('Error executing SQL: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Xác định kiểu dữ liệu của tham số.
     * @param mixed $value Giá trị.
     * @return string Kiểu dữ liệu.
     */
    private static function getParamType($value)
    {
        $type = gettype($value);
        switch ($type) {
            case 'integer':
                return 'i';
            case 'double':
                return 'd';
            case 'string':
                return 's';
            case 'boolean':
                return 'i';
            default:
                return 'b';
        }
    }
}