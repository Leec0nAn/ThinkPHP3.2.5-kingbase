<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK IT ]
// +----------------------------------------------------------------------
// | 复用原 Driver 查询流程的 KingbaseES 元数据读取器
// +----------------------------------------------------------------------

namespace Think\Db\Driver\Kingbase;

class Metadata
{
    const SIMPLE_NAME_PATTERN = '/^[A-Za-z_][A-Za-z0-9_$#]*$/';

    private $mode;

    /**
     * 初始化指定兼容模式的元数据读取器。
     *
     * @param string $mode   KingbaseES 兼容模式
     * @param string $schema 保留调用约定；字段目录以实际会话解析结果为准
     */
    public function __construct($mode, $schema)
    {
        $this->mode = strtolower($mode);
    }

    /**
     * 按各原生 Driver 的查询方式枚举表；MySQL 沿用 SHOW TABLES。
     *
     * @param object $driver Kingbase 驱动实例，用于执行查询和转义字符串
     * @param string $dbName MySQL 原查询的可选范围参数
     * @return array
     */
    public function getTables($driver, $dbName = '')
    {
        if ('mysql' === $this->mode) {
            $sql    = !empty($dbName) ? 'SHOW TABLES FROM ' . $dbName : 'SHOW TABLES ';
            $result = $driver->query($sql);
            $info   = array();
            foreach ($result as $key => $val) {
                $info[$key] = current($val);
            }
            return $info;
        }

        if ('oracle' === $this->mode) {
            $sql = 'SELECT table_name FROM user_tables';
        } else {
            $sql = "SELECT table_name FROM information_schema.tables WHERE table_type='BASE TABLE'";
        }
        $rows = $driver->query($sql);
        $info = array();
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $info[] = current($row);
            }
        }
        return $info;
    }

    /**
     * 读取表字段并转换为 TP3.2 所需的字段、主键及自增元数据结构。
     *
     * @param object $driver    Kingbase 驱动实例
     * @param string $tableName 表名或 Schema 限定表名
     * @return array
     */
    public function getFields($driver, $tableName)
    {
        // Issue #11：getFields() 未统一按服务端 search_path 与大小写规则解析表名，且 SQL Server 分支在 enable_upper_colname=on 下读取目录行键报错。
        // 由服务端按会话规则定位表，统一目录行键的大小写，不混淆不同 Schema 的字段。
        $target = $this->metadataTarget($tableName);
        if (null === $target) {
            return array();
        }

        // Issue #8：SQL Server 模式下 getFields() 固定返回 primary=false，模型无法自动识别非 id 主键。
        // 按真实主键约束、Identity/序列关联及可空属性读取字段元数据，支持非 id 和复合主键。
        list($lookup, $parameters) = $target;
        $sql = 'SELECT c.column_name, c.data_type, c.is_nullable, c.column_default, CASE WHEN EXISTS ('
            . "SELECT 1 FROM pg_catalog.pg_constraint AS pk WHERE pk.conrelid = rel.oid AND pk.contype = 'p'"
            . ' AND a.attnum = ANY(pk.conkey)) THEN 1 ELSE 0 END AS is_primary';
        if ('mysql' === $this->mode) {
            $sql .= ", c.column_type, c.column_comment, CASE WHEN a.attidentity <> ''"
                . " THEN 'auto_increment' ELSE c.extra END AS extra";
        } elseif ('sqlserver' === $this->mode) {
            $sql .= ", CASE WHEN a.attidentity <> '' OR pg_catalog.pg_get_serial_sequence("
                . "pg_catalog.format('%I.%I', ns.nspname, rel.relname), a.attname"
                . ') IS NOT NULL THEN 1 ELSE 0 END AS is_autoinc';
        }
        // 在执行本次目录语句的 PDO 会话解析表名，不混合不同 Schema 或不同表。
        $sql .= ' FROM pg_catalog.pg_class AS rel'
            . ' JOIN pg_catalog.pg_namespace AS ns ON ns.oid = rel.relnamespace'
            . ' JOIN pg_catalog.pg_attribute AS a ON a.attrelid = rel.oid AND a.attnum > 0 AND NOT a.attisdropped'
            . ' JOIN information_schema.columns AS c ON c.table_schema = ns.nspname'
            . ' AND c.table_name = rel.relname AND c.column_name = a.attname'
            . ' WHERE rel.oid = ' . $lookup . ' ORDER BY c.ordinal_position';

        $rows = $driver->queryBoundMetadata($sql, $parameters);
        $info = array();
        if (!is_array($rows)) {
            return $info;
        }

        foreach ($rows as $row) {
            $row      = array_change_key_case($row, CASE_LOWER);
            // 只归一化目录查询的键；字段名称按各原生 Driver 的返回约定处理。
            $name     = 'oracle' === $this->mode ? strtolower($row['column_name']) : $row['column_name'];
            $default  = isset($row['column_default']) ? $row['column_default'] : null;
            $primary  = !empty($row['is_primary']);
            $autoinc  = false;

            $type = $row['data_type'];
            if ('mysql' === $this->mode) {
                $type    = !empty($row['column_type']) ? $row['column_type'] : $type;
                $autoinc = false !== stripos((string) $row['extra'], 'auto_increment');
                $default = $this->normalizeMysqlDefault($default);
            } elseif ('oracle' === $this->mode) {
                // 原 Oracle Driver 用主键标记同时表示 autoinc。
                $autoinc = $primary;
            } else {
                $autoinc = !empty($row['is_autoinc']);
            }

            $info[$name] = array(
                'name'     => $name,
                'type'     => 'sqlserver' === $this->mode ? $type : strtolower($type),
                'notnull'  => 0 === strcasecmp((string) $row['is_nullable'], 'NO'),
                'default'  => $default,
                'primary'  => $primary,
                'autoinc'  => $autoinc,
            );
            if ('sqlserver' !== $this->mode) {
                $info[$name]['comment'] = isset($row['column_comment']) ? $row['column_comment'] : '';
            }
        }
        return $info;
    }

    /** 仅解析单表引用，保留标识符引号；别名不参与目录定位。 */
    private function metadataTarget($tableName)
    {
        $identifier = '[\p{L}_#][\p{L}\p{M}\p{N}_#$@]*|"(?:[^"]|"")+"';
        if ('mysql' === $this->mode) {
            $identifier .= '|\x60(?:[^\x60]|\x60\x60)+\x60';
        } elseif ('sqlserver' === $this->mode) {
            $identifier .= '|\[(?:[^\]]|\]\])+\]';
        }
        $identifier = '(?:' . $identifier . ')';
        $table = '(' . $identifier . ')(?:\s*\.\s*(' . $identifier . '))?';
        if ('sqlserver' === $this->mode) {
            $table .= '(?:\s*\.\s*(' . $identifier . '))?';
        }
        if (1 !== preg_match('/\A\s*' . $table . '(?:\s+(?:AS\s+)?' . $identifier . ')?\s*\z/iu',
            (string) $tableName, $matches)) {
            return null;
        }

        $lookup = 'pg_catalog.to_regclass(:table_name)';
        $parameters = array();
        if (isset($matches[3]) && '' !== $matches[3]) {
            // 三段表名仅处理当前数据库；跨库名不能误解析为本库同名表。
            $database = $matches[1];
            if ('[' === $database[0]) {
                $database = str_replace(']]', ']', substr($database, 1, -1));
                $sameDatabase = 'pg_catalog.current_database() = :database_name';
            } elseif ('"' === $database[0]) {
                $database = str_replace('""', '"', substr($database, 1, -1));
                $sameDatabase = 'pg_catalog.current_database() = :database_name';
            } else {
                $sameDatabase = 'lower(pg_catalog.current_database()) = lower(CAST(:database_name AS text))';
            }
            $parameters[':database_name'] = $database;
            $lookup = 'CASE WHEN ' . $sameDatabase . ' THEN ' . $lookup . ' ELSE NULL END';
            $parameters[':table_name'] = $matches[2] . '.' . $matches[3];
        } else {
            $parameters[':table_name'] = $matches[1]
                . (isset($matches[2]) && '' !== $matches[2] ? '.' . $matches[2] : '');
        }
        return array($lookup, $parameters);
    }

    /**
     * 将目录中的纯常量默认值还原为原 Mysql Driver 返回的 PHP 值。
     * 仅解析完整常量及已知无修饰符的类型后缀；函数、运算和未知语法原样保留。
     * 不执行默认表达式，避免触发序列、函数或改变会话状态。
     *
     * @param mixed $default 目录中的 column_default
     * @return mixed
     */
    private function normalizeMysqlDefault($default)
    {
        if (!is_string($default)) {
            return $default;
        }
        $source = trim($default);
        $textType = '(?:(?:pg_catalog|sys_catalog)\\.)?(?:character\\s+varying|varchar|nvarchar|text)';
        $numberType = '(?:(?:pg_catalog|sys_catalog)\\.)?(?:tinyint|smallint|integer|int[248]?|bigint|numeric|decimal)';
        $constantType = '(?:' . $textType . '|' . $numberType . '|boolean|bool|date|timestamp|time|jsonb?|bytea|blob)';
        if (preg_match('/^NULL(?:\\s*::\\s*' . $constantType . ')*$/iD', $source)) {
            return null;
        }
        if (preg_match('/^([+-]?(?:[0-9]+(?:\\.[0-9]*)?|\\.[0-9]+)(?:[eE][+-]?[0-9]+)?)((?:\\s*::\\s*' . $numberType . ')*)$/iD', $source, $match)) {
            if (preg_match('/(?:tinyint|smallint|integer|int[248]?|bigint)\\b/i', $match[2])
                && !preg_match('/^[+-]?[0-9]+$/D', $match[1])) {
                return $default;
            }
            return $match[1];
        }

        $escaped = 0 === strcasecmp(substr($source, 0, 2), "E'");
        $pattern = $escaped ? "/^E'((?:''|\\\\.|[^'\\\\])*)'(.*)$/isD" : "/^'((?:''|[^'])*)'(.*)$/sD";
        if (!preg_match($pattern, $source, $match)
            || !preg_match('/^(?:\\s*::\\s*' . $textType . ')*\\s*$/iD', $match[2])) {
            return $default;
        }
        $literal = str_replace("''", "'", $match[1]);
        if (!$escaped) {
            return $literal;
        }
        $value = '';
        $escapes = array('b' => "\x08", 'f' => "\x0c", 'n' => "\n", 'r' => "\r", 't' => "\t", 'v' => "\x0b");
        for ($i = 0, $length = strlen($literal); $i < $length; $i++) {
            if ('\\' !== $literal[$i]) {
                $value .= $literal[$i];
                continue;
            }
            if (++$i >= $length) {
                return $default;
            }
            $char = $literal[$i];
            if (isset($escapes[$char])) {
                $value .= $escapes[$char];
            } elseif ('x' === $char && preg_match('/^[0-9a-fA-F]{1,2}/', substr($literal, $i + 1), $bytes)) {
                $value .= chr(hexdec($bytes[0]));
                $i += strlen($bytes[0]);
            } elseif ($char >= '0' && $char <= '7') {
                preg_match('/^[0-7]{1,3}/', substr($literal, $i), $bytes);
                $value .= chr(octdec($bytes[0]) & 255);
                $i += strlen($bytes[0]) - 1;
            } elseif ('u' === $char || 'U' === $char) {
                // Unicode 转义依赖数据库编码，不能按猜测解码。
                return $default;
            } else {
                $value .= $char;
            }
        }
        return $value;
    }

}
