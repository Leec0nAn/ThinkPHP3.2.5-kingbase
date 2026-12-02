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
    private $schema;

    /**
     * 初始化指定兼容模式和 Schema 的元数据读取器。
     *
     * @param string $mode   KingbaseES 兼容模式
     * @param string $schema 元数据查询限定的 Schema
     */
    public function __construct($mode, $schema)
    {
        $this->mode   = strtolower($mode);
        $this->schema = $this->assertSimpleName($schema);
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
        if ('sqlserver' === $this->mode) {
            return $this->getSqlsrvFields($driver, $tableName);
        }

        list($schema, $table) = $this->splitTableName($tableName);
        $schema = $driver->escapeString($schema);
        $table  = $driver->escapeString($table);

        if ('mysql' === $this->mode) {
            $sql = "SELECT c.column_name,c.data_type,c.column_type,c.is_nullable,c.column_default,"
                . "c.column_key,CASE WHEN pk.column_name IS NULL THEN 0 ELSE 1 END AS is_primary,"
                . "CASE WHEN EXISTS (SELECT 1 FROM sys_catalog.sys_attribute a "
                . "JOIN sys_catalog.sys_class cls ON a.attrelid=cls.oid "
                . "JOIN sys_catalog.sys_namespace ns ON cls.relnamespace=ns.oid "
                . "WHERE lower(ns.nspname)=lower(c.table_schema) "
                . "AND lower(cls.relname)=lower(c.table_name) "
                . "AND lower(a.attname)=lower(c.column_name) AND a.attidentity<>'') "
                . "THEN 'auto_increment' ELSE c.extra END AS extra,c.column_comment "
                . "FROM information_schema.columns c LEFT JOIN ("
                . "SELECT kcu.table_schema,kcu.table_name,kcu.column_name "
                . "FROM information_schema.table_constraints tc "
                . "JOIN information_schema.key_column_usage kcu "
                . "ON tc.constraint_catalog=kcu.constraint_catalog "
                . "AND tc.constraint_schema=kcu.constraint_schema "
                . "AND tc.constraint_name=kcu.constraint_name "
                . "AND tc.table_schema=kcu.table_schema AND tc.table_name=kcu.table_name "
                . "WHERE tc.constraint_type='PRIMARY KEY'"
                . ") pk ON lower(c.table_schema)=lower(pk.table_schema) "
                . "AND lower(c.table_name)=lower(pk.table_name) "
                . "AND lower(c.column_name)=lower(pk.column_name) "
                . "WHERE lower(c.table_schema)=lower('" . $schema . "') "
                . "AND lower(c.table_name)=lower('" . $table . "') ORDER BY c.ordinal_position";
        } else {
            $sql = "SELECT c.column_name,c.data_type,c.is_nullable,c.column_default,"
                . "CASE WHEN pk.column_name IS NULL THEN 0 ELSE 1 END AS is_primary "
                . "FROM information_schema.columns c LEFT JOIN ("
                . "SELECT kcu.table_schema,kcu.table_name,kcu.column_name "
                . "FROM information_schema.table_constraints tc "
                . "JOIN information_schema.key_column_usage kcu "
                . "ON tc.constraint_catalog=kcu.constraint_catalog "
                . "AND tc.constraint_schema=kcu.constraint_schema "
                . "AND tc.constraint_name=kcu.constraint_name "
                . "AND tc.table_schema=kcu.table_schema AND tc.table_name=kcu.table_name "
                . "WHERE upper(tc.constraint_type)='PRIMARY KEY'"
                . ") pk ON lower(c.table_schema)=lower(pk.table_schema) "
                . "AND lower(c.table_name)=lower(pk.table_name) "
                . "AND lower(c.column_name)=lower(pk.column_name) "
                . "WHERE lower(c.table_schema)=lower('" . $schema . "') "
                . "AND lower(c.table_name)=lower('" . $table . "') ORDER BY c.ordinal_position";
        }

        $rows = $driver->query($sql);
        $info = array();
        if (!is_array($rows)) {
            return $info;
        }

        foreach ($rows as $row) {
            $row      = array_change_key_case($row, CASE_LOWER);
            // 原 Mysql Driver 保留目录中的字段名；原 Oracle Driver 才统一转小写。
            $name     = 'mysql' === $this->mode ? $row['column_name'] : strtolower($row['column_name']);
            $default  = isset($row['column_default']) ? $row['column_default'] : null;
            $primary  = !empty($row['is_primary']);
            $autoinc  = false;

            // 公开字段标记沿用对应原 Driver 的约定。
            if ('mysql' === $this->mode) {
                $primary = 'pri' === strtolower($row['column_key']) || $primary;
                $autoinc = false !== stripos($row['extra'], 'auto_increment');
                $default = $this->normalizeMysqlDefault($default);
            } elseif ('oracle' === $this->mode) {
                // 原 Oracle Driver 用主键标记同时表示 autoinc。
                $autoinc = $primary;
            }

            $type = 'mysql' === $this->mode && !empty($row['column_type'])
                ? $row['column_type']
                : $row['data_type'];

            $info[$name] = array(
                'name'     => $name,
                'type'     => strtolower($type),
                'notnull'  => 'no' === strtolower($row['is_nullable']),
                'default'  => $default,
                'primary'  => (bool) $primary,
                'autoinc'  => (bool) $autoinc,
                'comment'  => isset($row['column_comment']) ? $row['column_comment'] : '',
            );
        }
        return $info;
    }

    /** 按限定名或本次查询连接实际可见的目标表读取字段，保留原 Sqlsrv 返回结构。 */
    private function getSqlsrvFields($driver, $tableName)
    {
        $identifier = '(?:\[(?:[^\]]|\]\])+\]|"(?:[^"]|"")+"|[\p{L}_#][\p{L}\p{N}_#$@]*)';
        if (!preg_match('/^\s*(' . $identifier . ')(?:\s*\.\s*(' . $identifier . '))?'
            . '(?:\s+(?:AS\s+)?' . $identifier . ')?\s*$/iuD', (string) $tableName, $matches)) {
            return array();
        }

        $sql = 'SELECT c.column_name, c.data_type, c.column_default, c.is_nullable'
            . ' FROM information_schema.tables AS t JOIN information_schema.columns AS c'
            . ' ON t.table_catalog = c.table_catalog AND t.table_schema = c.table_schema'
            . ' AND t.table_name = c.table_name';
        if (isset($matches[2])) {
            $sql .= ' WHERE t.table_schema = :schema_name AND t.table_name = :table_name';
            $parameters = array(':schema_name' => $this->unquoteSqlsrvName($matches[1]),
                ':table_name' => $this->unquoteSqlsrvName($matches[2]));
        } else {
            // 用同一条目录查询的连接解析 search_path，不能用 current_schema() 代替目标表。
            $sql .= ' JOIN pg_catalog.pg_namespace AS ns ON ns.nspname = t.table_schema'
                . ' JOIN pg_catalog.pg_class AS rel ON rel.relnamespace = ns.oid AND rel.relname = t.table_name'
                . ' WHERE rel.oid = pg_catalog.to_regclass(:table_name)';
            $name = $matches[1];
            if ('[' === $name[0] || '"' === $name[0]) {
                // to_regclass 的文本参数用双引号表示精确标识符；该值仍独立绑定。
                $name = '"' . str_replace('"', '""', $this->unquoteSqlsrvName($name)) . '"';
            }
            $parameters = array(':table_name' => $name);
        }

        $rows = $driver->queryBoundMetadata($sql . ' ORDER BY c.ordinal_position', $parameters);
        $info = array();
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $info[$row['column_name']] = array(
                    'name'    => $row['column_name'],
                    'type'    => $row['data_type'],
                    'notnull' => (bool) ('' === $row['is_nullable']),
                    'default' => $row['column_default'],
                    'primary' => false,
                    'autoinc' => false,
                );
            }
        }
        return $info;
    }

    /** 去掉 SQL Server 标识符引用，保留目录中的对象名称和大小写。 */
    private function unquoteSqlsrvName($name)
    {
        if ('[' === $name[0]) {
            return str_replace(']]', ']', substr($name, 1, -1));
        }
        if ('"' === $name[0]) {
            return str_replace('""', '"', substr($name, 1, -1));
        }
        return $name;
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

    /**
     * 拆分并校验表名，返回安全的 Schema 和非限定表名。
     *
     * @param string $tableName 表名、限定表名或带别名的表表达式
     * @return array
     */
    private function splitTableName($tableName)
    {
        $tableName = trim((string) $tableName);
        $tableName = preg_split('/\s+/', $tableName);
        $tableName = $tableName[0];
        $tableName = str_replace(array('`', '"', '[', ']'), '', $tableName);
        $parts     = explode('.', $tableName);
        if (count($parts) > 1) {
            $table  = array_pop($parts);
            $schema = array_pop($parts);
        } else {
            $schema = $this->schema;
            $table  = $parts[0];
        }
        return array($this->assertSimpleName($schema), $this->assertSimpleName($table));
    }

    /**
     * 校验单段数据库对象名，阻止将任意 SQL 片段拼入元数据语句。
     *
     * @param string $name 对象名
     * @return string
     * @throws \InvalidArgumentException 对象名不符合安全规则时抛出
     */
    private function assertSimpleName($name)
    {
        if (!preg_match(self::SIMPLE_NAME_PATTERN, $name)) {
            throw new \InvalidArgumentException('Unsupported database object name: ' . $name);
        }
        return $name;
    }
}
