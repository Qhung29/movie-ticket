<?php
namespace App\Core\Database;

use App\Core\Logger;
use mysqli;


class QueryBuilder
{
    // Lưu trữ kết nối MySQLi
    private mysqli $mysqli;
    // Chuỗi SQL đang được xây dựng
    private string $sql = "SELECT ";

    /**
     * Khởi tạo QueryBuilder và kết nối cơ sở dữ liệu.
     */
    public function __construct()
    {
        // Sử dụng toán tử ??= để chỉ khởi tạo kết nối nếu nó chưa tồn tại.
        $this->mysqli ??= Connection::make($GLOBALS['config']['database']);
    }

    /**
     * Thêm DISTINCT vào câu SELECT.
     * @param $columns Các cột cần select.
     * @return $this Cho phép gọi chuỗi phương thức.
     */
    public function selectDistinct($columns)
    {
        $this->sql .= " DISTINCT ";
        return $this->select($columns);
    }

    /**
     * Xây dựng mệnh đề SELECT.
     * @param $columns Mảng các cột hoặc "*" để chọn tất cả.
     * @return $this
     */
    public function select($columns)
    {
        if ($columns == "*") {
            $this->sql .= " * ";
            return $this;
        }
        $sql = " ";
        // Xử lý cả mảng số và mảng kết hợp (cho phép đặt alias).
        foreach ($columns as $key => $value) {
            if (!is_numeric($key)) {
                $sql .= "$key AS `$value`, "; // Sử dụng alias
            } else {
                $sql .= "$value , ";
            }
        }
        $sql = rtrim($sql, ", "); // Loại bỏ dấu phẩy cuối cùng.
        $this->sql .= $sql;
        return $this;
    }

    /**
     * Xây dựng mệnh đề FROM.
     * @param $table Tên bảng.
     * @return $this
     */
    public function from($table)
    {
        $this->sql .= " FROM `$table`"; // Sử dụng backtick để tránh xung đột tên bảng.
        return $this;
    }

    /**
     * Xây dựng mệnh đề JOIN.
     * @param $table Tên bảng cần join.
     * @param $condition Điều kiện join.
     * @param string $type Kiểu join (INNER, LEFT, RIGHT, etc.).
     * @return $this
     */
    public function join($table, $condition, $type = "INNER")
    {
        $this->sql .= " $type JOIN `$table` ON $condition";
        return $this;
    }

    /**
     * Xây dựng mệnh đề WHERE.
     * @param $column Tên cột.
     * @param $operator Toán tử so sánh.
     * @param $value Giá trị so sánh.
     * @return $this
     */
    public function where($column, $operator, $value)
    {
        // Kiểm tra xem đã có WHERE chưa để thêm "WHERE" hoặc "AND".
        $includeWhere = strpos($this->sql, "WHERE") === false;
        $prefix = $includeWhere ? " WHERE " : " ";

        // Xử lý toán tử IN đặc biệt.
        if ($operator === "IN") {
            if (is_array($value)) {
                $value = "(" . implode(",", $value) . ")";
            } else {
                $value = "($value)";
            }
            $this->sql .= "$prefix $column $operator $value";
            return $this;
        }

        $parsedValue = self::parseValue($value); // Xử lý giá trị để an toàn.
        $this->sql .= "$prefix $column $operator $parsedValue";
        return $this;
    }


    /**
     * Xử lý giá trị cho câu truy vấn để tránh SQL Injection.
     * @param $value
     * @return string|int|null
     */
    private static function parseValue($value)
    {
        if (is_null($value) || $value === "NULL") {
            return "NULL";
        }
        if (is_string($value)) {
            return "'$value'"; // Đặt giá trị chuỗi trong dấu nháy đơn.
        }
        return $value;
    }

    /**
     * Thêm điều kiện AND vào WHERE.
     * @param $column
     * @param $operator
     * @param $value
     * @return $this
     */
    public function andWhere($column, $operator, $value)
    {
        $this->and();
        return $this->where($column, $operator, $value);
    }

    /**
     * Thêm "AND" vào câu truy vấn.
     * @return $this
     */
    public function and()
    {
        $this->sql .= " AND ";
        return $this;
    }

    /**
     * Thêm "OR" vào câu truy vấn.
     * @return $this
     */
    public function or()
    {
        $this->sql .= " OR ";
        return $this;
    }


    /**
     * Bắt đầu một nhóm điều kiện.
     * @return $this
     */
    public function startGroup()
    {
        $this->sql .= " ( ";
        return $this;
    }

    /**
     * Kết thúc một nhóm điều kiện.
     * @return $this
     */
    public function endGroup()
    {
        $this->sql .= " ) ";
        return $this;
    }


    /**
     * Thêm điều kiện OR vào WHERE.
     * @param $column
     * @param $operator
     * @param $value
     * @return $this
     */
    public function orWhere($column, $operator, $value)
    {
        $this->or();
        return $this->where($column, $operator, $value);
    }

    /**
     * Xây dựng mệnh đề ORDER BY.
     * @param $column Cột cần sắp xếp.
     * @param string $direction Chiều sắp xếp (ASC hoặc DESC).
     * @return $this
     */
    public function orderBy($column, $direction = "ASC")
    {
        $this->sql .= " ORDER BY $column $direction";
        return $this;
    }

    /**
     * Xây dựng mệnh đề LIMIT.
     * @param $limit Giới hạn số lượng kết quả.
     * @param int $offset Vị trí bắt đầu.
     * @return $this
     */
    public function limit($limit, $offset = 0)
    {
        $this->sql .= " LIMIT $offset, $limit";
        return $this;
    }

    /**
     * Trả về chuỗi SQL đã xây dựng.
     * @return string
     */
    public function __toString()
    {
        return $this->sql;
    }

    /**
     * Thực thi truy vấn và trả về tất cả kết quả.
     * @return array
     */
    public function get()
    {
        $result = $this->mysqli->query($this->sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Đếm số lượng hàng trả về từ truy vấn.
     * @return int
     */
    public function count()
    {
        $result = $this->mysqli->query($this->sql);
        return $result->num_rows;
    }

    /**
     * Thực thi truy vấn và trả về hàng đầu tiên.
     * @return array|null
     */
    public function first()
    {
        $result = $this->mysqli->query($this->sql);
        return $result->fetch_assoc();
    }

    /**
     * Phân tích dữ liệu từ một hàng kết quả của truy vấn JOIN.
     * @param $data Dữ liệu hàng.
     * @param $options Tùy chọn phân tích (root, embed).
     * @return array
     */
    public function parseOne($data, $options)
    {
        $root = $options["root"];
        $embeds = $options["embed"];

        $groups = [];
        foreach ($data as $column => $value) {
            $keyParts = explode(".", $column);
            if (count($keyParts) === 2) {
                $key = $keyParts[0];
                $subKey = $keyParts[1];
                if (!isset($groups[$key])) {
                    $groups[$key] = [];
                }
                $groups[$key][$subKey] = $value;
            }
        }

        $result = $groups[$root];

        foreach ($embeds as $embedKey) {
            $result[$embedKey] = $groups[$embedKey];
        }

        return $result;
    }

    /**
     * Phân tích dữ liệu từ nhiều hàng kết quả của truy vấn JOIN.
     * @param $data Dữ liệu nhiều hàng.
     * @param $options Tùy chọn phân tích (root, embed).
     * @return array
     */
    public function parseMany($data, $options)
    {
        $results = [];
        $parsedData = [];
        foreach ($data as $row) {
            $parsedData[] = $this->parseOne($row, $options);
        }

        return $parsedData;
    }
}