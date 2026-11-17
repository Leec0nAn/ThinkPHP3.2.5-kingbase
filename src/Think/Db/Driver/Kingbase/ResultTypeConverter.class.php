<?php

namespace Think\Db\Driver\Kingbase;

use PDO;

/**
 * 将 ThinkPHP 3.2.5 关联数组中的标量值还原为原生 PHP5.6 驱动的返回类型。
 * 是否转换由结果列元数据决定，不能仅根据值的外观判断。
 */
class ResultTypeConverter
{
    /**
     * @param array $rows 当前结果集中以 FETCH_ASSOC 获取的各行
     * @param array $metadata 按 PDO 结果列顺序排列的列元数据
     * @param string $mode mysql、oracle 或 sqlserver
     * @param integer $caseMode PDO 连接的 ATTR_CASE 属性值
     * @return array
     */
    public static function convertRows(array $rows, array $metadata, $mode, $caseMode = PDO::CASE_NATURAL, $allowMysqlFloat = true)
    {
        if (empty($rows) || !in_array($mode, array('mysql', 'sqlserver'), true)) {
            return $rows;
        }

        $integerTypes = array('int2', 'int4', 'int8', 'tinyint', 'smallint', 'mediumint',
            'int', 'integer', 'bigint', 'year', 'uint2', 'uint4', 'uint8');
        $rules = array();
        foreach ($metadata as $column) {
            // 字段名缺失时，可能无法发现重复别名；应保留整个结果集原值，
            // 而不是误用其他结果列的转换规则。
            if (!is_array($column) || !isset($column['name'])) {
                return $rows;
            }
            $name = (string) $column['name'];
            if (PDO::CASE_LOWER === $caseMode) {
                $name = strtolower($name);
            } elseif (PDO::CASE_UPPER === $caseMode) {
                $name = strtoupper($name);
            }
            $type = isset($column['native_type']) ? strtolower((string) $column['native_type']) : '';
            // 始终覆盖已有规则：FETCH_ASSOC 对重复别名保留最后一列的值，
            // 即使最后一列不需要转换，也必须采用该列对应的规则。
            $rules[$name] = in_array($type, $integerTypes, true) ? 'integer' : null;
            if ('mysql' === $mode && in_array($type, array('bool', 'boolean'), true)) {
                $rules[$name] = 'boolean';
            }
            if ($allowMysqlFloat && 'mysql' === $mode && 'float4' === $type
                && (!isset($column['precision']) || -1 === (int) $column['precision'])) {
                // 定点形式的 FLOAT(M,D) 有独立的精度元数据，应保留数据库
                // 返回的固定小数位数字符串，不应用此处的 FLOAT 转换规则。
                $rules[$name] = 'float';
            }
        }

        foreach ($rows as &$row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($rules as $name => $rule) {
                if (!array_key_exists($name, $row) || null === $row[$name]) {
                    continue;
                }
                if ('integer' === $rule && is_int($row[$name])) {
                    // 直接转换为字符串，不缩小整数范围，也不经过浮点数转换。
                    $row[$name] = (string) $row[$name];
                } elseif ('boolean' === $rule && is_bool($row[$name])) {
                    $row[$name] = $row[$name] ? '1' : '0';
                } elseif ('float' === $rule) {
                    $row[$name] = self::mysqlFloatString($row[$name]);
                }
            }
        }
        unset($row);
        return $rows;
    }

    /** 对齐普通 MySQL FLOAT 的文本输出，不处理 DOUBLE 和固定小数位数的 FLOAT。 */
    private static function mysqlFloatString($value)
    {
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            return $value;
        }
        $packed = pack('f', (float) $value);
        $single = unpack('fvalue', $packed);
        $number = $single['value'];
        if (!is_finite($number)) {
            return $value;
        }
        if (0.0 == $number) {
            $bits = unpack('Lvalue', $packed);
            return ($bits['value'] & 0x80000000) ? '-0' : '0';
        }
        // PHP5.6 中 E 格式不受区域设置影响。MySQL 保留六位有效数字，
        // 但与 %g 不同，小数点位置不超过 15 时仍采用定点表示。
        $parts = explode('E', sprintf('%.5E', abs($number)));
        $digits = rtrim(str_replace('.', '', $parts[0]), '0');
        $exponent = (int) $parts[1];
        $point = $exponent + 1;
        $sign = $number < 0 ? '-' : '';
        if ($point < -14 || $point > 15) {
            return $sign . $digits[0] . (strlen($digits) > 1 ? '.' . substr($digits, 1) : '')
                . 'e' . $exponent;
        }
        if ($point <= 0) {
            return $sign . '0.' . str_repeat('0', -$point) . $digits;
        }
        if ($point >= strlen($digits)) {
            return $sign . $digits . str_repeat('0', $point - strlen($digits));
        }
        return $sign . substr($digits, 0, $point) . '.' . substr($digits, $point);
    }
}
