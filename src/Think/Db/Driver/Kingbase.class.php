<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK IT ]
// +----------------------------------------------------------------------
// | 基于 PDO_KDB 的 KingbaseES 数据库驱动
// +----------------------------------------------------------------------

namespace Think\Db\Driver;

use PDO;
use Think\Db\Driver;
use Think\Db\Driver\Kingbase\DialectInterface;
use Think\Db\Driver\Kingbase\Metadata;
use Think\Db\Driver\Kingbase\ResultTypeConverter;

/**
 * KingbaseES 驱动类。
 * 通用SQL组装沿用原Driver的结构；方言组件处理模式差异。
 */
class Kingbase extends Driver
{
    /** @var DialectInterface */
    protected $dialect;

    /** @var Metadata */
    protected $metadata;

    protected $mode = '';
    protected $autoDetectMode = false;
    protected $schema = '';
    protected $pendingLobFields = array();

    /**
     * 初始化 Kingbase 驱动并选择三模式方言；Schema 从物理连接的会话中发现。
     *
     * @param array|string $config TP3.2 数据库连接配置
     * @throws \InvalidArgumentException 兼容模式配置无效时抛出
     */
    public function __construct($config = '')
    {
        $configArray = is_array($config) ? $config : array();
        $configuredMode = isset($configArray['kdb_mode'])
            ? $configArray['kdb_mode']
            : C('DB_KDB_MODE');
        $modeValue = strtolower(trim((string) $configuredMode));
        $this->autoDetectMode = '' === $modeValue || 'auto' === $modeValue;
        $this->mode = $this->normalizeMode($configuredMode);
        if (!$this->autoDetectMode && '' === $this->mode) {
            throw new \InvalidArgumentException(
                'DB_KDB_MODE must be auto, mysql, oracle or sqlserver'
            );
        }

        parent::__construct($config);

        if ('' !== $this->mode) {
            $this->initializeDialect($this->mode);
        } else {
            // SQL生成前必须先确定方言，因此自动模式在驱动构造阶段建立一次连接。
            // 后续查询和重连仍会校验每个物理连接的实际database_mode。
            $this->connect();
        }
    }

    /**
     * 根据已配置或自动探测到的模式创建方言及元数据读取器。
     *
     * @param string $mode mysql、oracle或sqlserver
     * @return void
     * @throws \UnexpectedValueException 服务端返回未知模式时抛出
     */
    private function initializeDialect($mode)
    {
        $mode = $this->normalizeMode($mode);
        $dialects = array(
            'mysql'     => 'Think\\Db\\Driver\\Kingbase\\Mysql',
            'oracle'    => 'Think\\Db\\Driver\\Kingbase\\Oracle',
            'sqlserver' => 'Think\\Db\\Driver\\Kingbase\\Sqlsrv',
        );
        if (!isset($dialects[$mode])) {
            throw new \UnexpectedValueException('Unsupported KES database_mode: ' . $mode);
        }

        $class = $dialects[$mode];
        $this->mode = $mode;
        $this->dialect = new $class();
        $this->selectSql = $this->dialect->getSelectSql();
    }

    /**
     * 根据主机、端口和数据库名生成 PDO_KDB DSN。
     *
     * @param array $config 数据库连接配置
     * @return string
     * @throws \InvalidArgumentException 缺少主机或数据库名时抛出
     */
    protected function parseDsn($config)
    {
        if (empty($config['hostname']) || empty($config['database'])) {
            throw new \InvalidArgumentException('KDB hostname and database are required');
        }
        $dsn = 'kdb:host=' . $config['hostname'] . ';dbname=' . $config['database'];
        if (!empty($config['hostport'])) {
            $dsn .= ';port=' . $config['hostport'];
        }
        return $dsn;
    }

    /**
     * 建立 PDO_KDB 连接，校验服务端兼容模式，并发现数据库会话的默认 Schema。
     *
     * @param array|string $config         当前连接配置，为空时使用驱动默认配置
     * @param integer      $linkNum        连接编号
     * @param mixed        $autoConnection 失败后的备用连接配置
     * @return PDO
     * @throws \RuntimeException PDO 连接失败且没有可用备用连接时抛出
     * @throws \UnexpectedValueException 驱动或兼容模式不匹配时抛出
     */
    public function connect($config = '', $linkNum = 0, $autoConnection = false)
    {
        if (isset($this->linkID[$linkNum])) {
            return $this->linkID[$linkNum];
        }
        if (empty($config)) {
            $config = $this->config;
        }

        try {
            if (empty($config['dsn'])) {
                $config['dsn'] = $this->parseDsn($config);
            }
            if (version_compare(PHP_VERSION, '5.3.6', '<=')) {
                $this->options[PDO::ATTR_EMULATE_PREPARES] = false;
            }
            $pdo = $this->createPdo($config['dsn'], $config['username'], $config['password'], $this->options);
        } catch (\PDOException $e) {
            $message = $this->formatConnectionFailure($config, $e);
            if ($autoConnection) {
                trace($message, '', 'ERR');
                return $this->connect($autoConnection, $linkNum);
            }
            $password = isset($config['password']) ? (string) $config['password'] : '';
            throw $this->wrapConnectionFailure($message, $e, $password);
        }

        if ('kdb' !== strtolower($pdo->getAttribute(PDO::ATTR_DRIVER_NAME))) {
            throw new \UnexpectedValueException('Think\\Db\\Driver\\Kingbase requires PDO_KDB');
        }

        $serverMode = $this->normalizeMode($this->readSessionValue($pdo,
            "SELECT current_setting('database_mode', true)", 'database_mode'));
        if ('' === $serverMode) {
            throw new \UnexpectedValueException('Unsupported or empty KES database_mode returned by server');
        }
        if (null !== $this->dialect && $serverMode !== $this->dialect->getMode()) {
            throw new \UnexpectedValueException(
                'KES compatibility mode mismatch: configured ' . $this->mode . ', server ' . $serverMode
            );
        }

        // 保留服务端的 search_path；DB_SCHEMA/schema 不再用于切换会话。
        $currentSchema = $this->validateObjectName(
            $this->readSessionValue($pdo, 'SELECT current_schema()', 'current schema'), 'current schema'
        );
        if (null === $this->dialect) {
            $this->initializeDialect($serverMode);
        }
        if ('' === $this->schema) {
            $this->metadata = new Metadata($this->mode, $currentSchema);
            $this->schema = $currentSchema;
        }

        // Issue #13：connect() 初始化校验失败时未清理 $this->linkID[$linkNum]，导致物理连接泄漏与脏连接滞留。
        // 仅缓存完成全部会话校验的物理连接；失败后同一编号可以重新建连。
        // Issue #16：若干健壮性与诊断工具细节问题（%E 区域设置、spl_object_hash 复用、query() 判空与 kingbase-doctor 口令脱敏）。
        // 不再按 spl_object_hash 判断连接初始化状态，避免新连接跳过校验。
        $this->linkID[$linkNum] = $pdo;
        return $pdo;
    }

    /** 创建用于 KingbaseES 会话的物理连接。 */
    protected function createPdo($dsn, $username, $password, array $options)
    {
        return new PDO($dsn, $username, $password, $options);
    }

    private function readSessionValue(PDO $pdo, $sql, $setting)
    {
        // Issue #16（query() 判空）：会话查询返回 false 时明确抛出异常，不继续读取结果。
        $statement = $pdo->query($sql);
        if (false === $statement) {
            throw new \RuntimeException('Unable to read KingbaseES ' . $setting);
        }
        return (string) $statement->fetchColumn();
    }

    /**
     * 返回当前驱动配置的 KingbaseES 兼容模式。
     *
     * @return string
     */
    public function getKdbMode()
    {
        return $this->mode;
    }

    /**
     * 返回从当前 PDO_KDB 会话发现的默认 Schema。
     *
     * @return string
     */
    public function getKdbSchema()
    {
        return $this->schema;
    }

    /**
     * 读取指定表的 TP3.2 字段元数据。
     *
     * @param string $tableName 表名或 Schema 限定表名
     * @return array
     */
    public function getFields($tableName)
    {
        $this->ensureMetadata();
        return $this->metadata->getFields($this, $tableName);
    }

    /**
     * 使用独立绑定执行字段目录查询，不消耗调用方尚未执行的参数。
     *
     * @internal 供 Kingbase 元数据组件使用
     * @param string $sql 带占位符的目录查询
     * @param array $parameters 查询参数
     * @return mixed
     */
    public function queryBoundMetadata($sql, array $parameters)
    {
        $saved = $this->bind;
        try {
            $this->bind = $parameters;
            return $this->query($sql);
        } finally {
            $this->bind = $saved;
        }
    }

    /**
     * 按当前兼容模式沿用相应原 Driver 的表枚举范围。
     *
     * @param string $dbName MySQL 原表列表查询参数；Oracle/Sqlsrv 不使用
     * @return array
     */
    public function getTables($dbName = '')
    {
        $this->ensureMetadata();
        return $this->metadata->getTables($this, $dbName);
    }

    /**
     * 委托当前方言引用字段、表名或别名。
     *
     * @param mixed   $key    标识符或表达式
     * @param boolean $strict 是否启用严格标识符检查
     * @return mixed
     */
    public function parseKey($key, $strict = false)
    {
        return $this->dialect->quoteIdentifier($key, $strict);
    }

    /**
     * 将 TP3.2 分页选项转换为当前兼容模式的分页子句。
     *
     * @param mixed $limit 分页参数
     * @return string
     */
    public function parseLimit($limit)
    {
        return $this->dialect->parseLimit($limit);
    }

    /**
     * 按原 Driver 的模板构造 SQL，避免再次替换已构造的条件、表达式等片段。
     *
     * @param string $sql     SQL 模板
     * @param array  $options 查询选项
     * @return string
     */
    public function parseSql($sql, $options = array())
    {
        return strtr($sql, array(
            '%TABLE%' => $this->parseTable($options['table']),
            '%DISTINCT%' => $this->parseDistinct(isset($options['distinct']) ? $options['distinct'] : false),
            '%FIELD%' => $this->parseField(!empty($options['field']) ? $options['field'] : '*'),
            '%JOIN%' => $this->parseJoin(!empty($options['join']) ? $options['join'] : ''),
            '%WHERE%' => $this->parseWhere(!empty($options['where']) ? $options['where'] : ''),
            '%GROUP%' => $this->parseGroup(!empty($options['group']) ? $options['group'] : ''),
            '%HAVING%' => $this->parseHaving(!empty($options['having']) ? $options['having'] : ''),
            '%ORDER%' => $this->parseOrder(!empty($options['order']) ? $options['order'] : ''),
            '%LIMIT%' => $this->parseLimit(!empty($options['limit']) ? $options['limit'] : ''),
            '%UNION%' => $this->parseUnion(!empty($options['union']) ? $options['union'] : ''),
            '%LOCK%' => $this->parseLock(isset($options['lock']) ? $options['lock'] : false),
            '%COMMENT%' => $this->parseComment(!empty($options['comment']) ? $options['comment'] : ''),
            '%FORCE%' => $this->parseForce(!empty($options['force']) ? $options['force'] : ''),
        ));
    }

    /**
     * SQL Server原Driver使用ROW_NUMBER分页，即使业务未指定排序也需要一个ORDER BY。
     * 其他兼容模式继续使用原Driver的排序解析逻辑。
     *
     * @param mixed $order 排序配置
     * @return string
     */
    protected function parseOrder($order)
    {
        if ('sqlserver' === $this->mode) {
            // 数组遵循原 Driver 的字段与方向解析；排序字段应在派生表的查询结果中可见。
            if (is_array($order)) {
                $orderSql = parent::parseOrder($order);
                return '' !== $orderSql ? $orderSql : ' ORDER BY ' . $this->dialect->parseRand();
            }
            // 原Sqlsrv直接保留排序字符串，不能再按公共Driver的简单字段规则拆解表达式。
            return !empty($order) ? ' ORDER BY ' . $order : ' ORDER BY ' . $this->dialect->parseRand();
        }

        return parent::parseOrder($order);
    }

    /**
     * 返回当前兼容模式的随机排序函数或表达式。
     *
     * @return string
     */
    protected function parseRand()
    {
        return $this->dialect->parseRand();
    }

    /**
     * 仅在 MySQL 兼容模式保留 TP3.2 的索引强制子句。
     *
     * @param mixed $index 索引配置
     * @return string
     */
    protected function parseForce($index)
    {
        return 'mysql' === $this->mode ? parent::parseForce($index) : '';
    }

    /**
     * 转义拼接到元数据 SQL 字符串字面量中的单引号。
     *
     * @param string $str 原始字符串
     * @return string
     */
    public function escapeString($str)
    {
        return str_replace("'", "''", $str);
    }

    /** 普通条件值按 SQL 字面量处理，保留显式绑定、表达式和数组等原有规则。 */
    protected function parseValue($value)
    {
        if (is_string($value)) {
            if (0 === strpos($value, ':') && array_key_exists($value, $this->bind)) {
                return $value;
            }
            return $this->quoteStringLiteral($value);
        }
        return parent::parseValue($value);
    }

    /** 显式转义含反斜杠的字符串，不依赖会话 standard_conforming_strings。 */
    private function quoteStringLiteral($value)
    {
        $escaped = $this->escapeString($value);
        if (false !== strpos($value, '\\')) {
            return "E'" . str_replace('\\', '\\\\', $escaped) . "'";
        }
        return "'" . $escaped . "'";
    }

    /**
     * 执行查询，并对齐已确认的 MySQL BLOB 与基础结果类型差异。
     *
     * SQL及占位符交给原查询流程，不改写函数参数类型；MySQL BLOB 流在交给
     * Model 及查询缓存前读取为字符串。
     *
     * @param string  $str      SQL 语句
     * @param boolean $fetchSql 是否只返回构造后的 SQL
     * @param boolean $master   是否强制使用主连接
     * @return mixed
     */
    public function query($str, $fetchSql = false, $master = false)
    {
        try {
            // SQL 预览可能被调用方作为子查询使用，使用同样的安全字面量规则。
            if ($fetchSql) {
                $this->initConnect($master);
                if (!$this->_linkID) {
                    return false;
                }
                return $this->queryStr = $this->interpolateDebugSql($str, $this->bind, true);
            }
            $result = parent::query($str, false, $master);
        } finally {
            // SQL 预览、建连或预处理失败均可能未经过原 Driver 的参数清理流程。
            $this->bind = array();
        }
        if (!is_array($result)) {
            return $result;
        }
        return $this->normalizeNativeResultTypes($this->readMysqlBlobRows($result),
            $this->isMysqlFieldProjection($str));
    }

    /** PHP5.6 PDO_KDB 不提供结果列来源信息，不对 SQL 表达式结果进行舍入。 */
    protected function isMysqlFieldProjection($sql)
    {
        if ('mysql' !== $this->mode) {
            return false;
        }
        // Issue #15：MySQL 模式下 isMysqlFieldProjection() 正则易误判，带 force()/comment() 或 WHERE 含关键字字面量的单表查询会跳过 FLOAT 对齐。
        // 忽略字面量、引用标识符和普通注释中的结构关键字，并允许 FORCE INDEX，正确识别单表字段投影。
        $tokens = <<<'REGEX'
~'(?:[^']++|'')*'|"(?:[^"]++|"")*"|`(?:[^`]++|``)*`|/\*.*?\*/|--(?=\s|$)[^\r\n]*|['"`]|/\*|\*/~s
REGEX;
        if (false === preg_match_all($tokens, $sql, $matches, PREG_OFFSET_CAPTURE)) {
            return false;
        }
        $projection = $structure = '';
        $start = 0;
        foreach ($matches[0] as $match) {
            list($token, $offset) = $match;
            $quoted = false !== strpos('\'"`', $token[0]);
            // 未闭合的标记、可能执行的注释及有歧义的反斜杠转义不参与转换。
            if (strlen($token) === 1 || '/*' === $token || '*/' === $token
                || preg_match('~^/\*(?:!|M!)~i', $token)
                || ($quoted && '`' !== $token[0] && false !== strpos($token, '\\' . $token[0]))) {
                return false;
            }
            $plain = substr($sql, $start, $offset - $start);
            $projection .= $plain . ($quoted ? $token : ' ');
            $structure .= $plain . ' ';
            $start = $offset + strlen($token);
        }
        $plain = substr($sql, $start);
        $projection .= $plain;
        $structure .= $plain;
        if (0 !== preg_match('/\b(?:UNION|INTERSECT|EXCEPT|JOIN|SELECT)\b/i', preg_replace('/^\s*SELECT\b/i', '', $structure))) {
            return false;
        }
        $name = '(?:`(?:``|[^`])+`|"(?:""|[^"])+"|[a-z_][a-z0-9_$]*)';
        $field = '(?:' . $name . '\\.)?(?:' . $name . '|\\*)(?:\\s+(?:AS\\s+)?' . $name . ')?';
        $force = '(?:\\s+FORCE\\s+INDEX\\s*\\(\\s*' . $name . '(?:\\s*,\\s*' . $name . ')*\\s*\\))?';
        return 1 === preg_match('/^\\s*SELECT\\s+(?:DISTINCT\\s+)?' . $field
            . '(?:\\s*,\\s*' . $field . ')*\\s+FROM\\s+' . $name
            . '(?:\\.' . $name . ')?(?:\\s+(?:AS\\s+)?' . $name . ')?' . $force
            . '(?=\\s*(?:WHERE\\b|ORDER\\b|GROUP\\b|HAVING\\b|LIMIT\\b|FOR\\b|LOCK\\b|;?\\s*$))/i', $projection);
    }

    /**
     * 对齐原生PHP5.6驱动的整数/布尔类型及MySQL FLOAT输出，不额外读取表结构。
     * 仅处理MySQL、SQL Server模式的关联数组结果；NULL和未知列类型保持原值。
     *
     * @param array $rows 当前结果集
     * @return array
     */
    protected function normalizeNativeResultTypes(array $rows, $allowMysqlFloat = false)
    {
        if (empty($rows) || !in_array($this->mode, array('mysql', 'sqlserver'), true)
            || !$this->PDOStatement) {
            return $rows;
        }
        $candidate = false;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($row as $value) {
                if (is_int($value) || ('mysql' === $this->mode && (is_bool($value)
                    || ($allowMysqlFloat && (is_float($value) || (is_string($value) && is_numeric($value))))))) {
                    $candidate = true;
                    break 2;
                }
            }
        }
        if (!$candidate) {
            return $rows;
        }
        $columns = array();
        try {
            for ($i = 0, $count = $this->PDOStatement->columnCount(); $i < $count; $i++) {
                $columns[] = $this->PDOStatement->getColumnMeta($i);
            }
            $case = $this->_linkID ? $this->_linkID->getAttribute(PDO::ATTR_CASE) : PDO::CASE_NATURAL;
        } catch (\PDOException $e) {
            // 即使 PDO 驱动无法说明结果列类型，也不能把原本成功的查询
            // 转换为执行失败。
            return $rows;
        }
        return ResultTypeConverter::convertRows($rows, $columns, $this->mode, $case, $allowMysqlFloat);
    }

    /**
     * 仅将 MySQL BLOB 结果列的流转换为原始字节字符串，不额外查询表结构。
     * 非流结果不读取列元数据，保留 NULL、别名、字段大小写及其他返回类型。
     *
     * @param array $rows PDO 查询结果
     * @return array 转换后的结果
     * @throws \RuntimeException 无法读取 BLOB 流时不返回伪造的空字符串
     */
    protected function readMysqlBlobRows(array $rows)
    {
        if ('mysql' !== $this->mode || empty($rows) || !$this->PDOStatement) {
            return $rows;
        }
        $resources = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($row as $name => $value) {
                if (is_resource($value) && 'stream' === get_resource_type($value)) {
                    $resources[$name] = true;
                }
            }
        }
        if (empty($resources)) {
            return $rows;
        }
        // Issue #14：MySQL 模式下 readMysqlBlobRows() 缺少重复别名覆盖与 getColumnMeta() 异常降级保护。
        // 依据最后一个同名列判断是否读取 BLOB；元数据异常时保留原结果。
        $columns = array();
        try {
            $case = $this->_linkID ? $this->_linkID->getAttribute(PDO::ATTR_CASE) : PDO::CASE_NATURAL;
            for ($i = 0, $count = $this->PDOStatement->columnCount(); $i < $count; $i++) {
                $meta = $this->PDOStatement->getColumnMeta($i);
                if (!is_array($meta) || !isset($meta['name'])) {
                    return $rows;
                }
                $name = PDO::CASE_LOWER === $case ? strtolower($meta['name']) : (PDO::CASE_UPPER === $case ? strtoupper($meta['name']) : $meta['name']);
                // FETCH_ASSOC 只保留最后一个同名列，类型也要以最后一列为准。
                if (isset($resources[$name], $meta['native_type'])
                    && in_array(strtolower((string) $meta['native_type']), array('bytea', 'tinyblob', 'blob', 'mediumblob', 'longblob'), true)) {
                    $columns[$name] = true;
                } else {
                    unset($columns[$name]);
                }
            }
        } catch (\PDOException $e) {
            // 元数据读取失败不改变已取得的结果，也不消费任何流。
            return $rows;
        }
        $read = array();
        foreach ($rows as &$row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($columns as $name => $_) {
                if (isset($row[$name]) && is_resource($row[$name]) && 'stream' === get_resource_type($row[$name])) {
                    $id = (int) $row[$name];
                    if (!array_key_exists($id, $read)) {
                        $read[$id] = stream_get_contents($row[$name]);
                        if (false === $read[$id]) {
                            throw new \RuntimeException('Unable to read KingbaseES MySQL BLOB stream');
                        }
                    }
                    $row[$name] = $read[$id];
                }
            }
        }
        return $rows;
    }

    /**
     * 仅在 MySQL 模式对接 Model::procedure()，实现沿用原 Mysql Driver。
     * 原 Oracle、Sqlsrv Driver 未实现此方法，不额外扩展多结果集读取能力。
     *
     * @param string  $str      存储过程调用或多结果集 SQL
     * @param boolean $fetchSql 是否只返回 SQL
     * @return mixed 沿用原方法的结果、SQL 或失败返回
     * @throws \BadMethodCallException 非 MySQL 模式不提供该接口
     */
    public function procedure($str, $fetchSql = false)
    {
        if ('mysql' !== $this->mode) {
            throw new \BadMethodCallException(
                'Model::procedure() is only available in MySQL compatibility mode; '
                . 'the original Oracle and Sqlsrv Drivers do not implement this method'
            );
        }

        // Issue #7：MySQL 模式下预览 procedure() 会改变同一连接后续的 PDO 错误模式。
        // 预览直接返回 SQL；实际调用通过 finally 恢复 PDO 原有错误模式。
        $this->queryStr = $str;
        if ($fetchSql) {
            return $this->queryStr;
        }

        $this->initConnect(false);
        $pdo = $this->_linkID;
        if (!$pdo) {
            return false;
        }

        $errorMode = $pdo->getAttribute(\PDO::ATTR_ERRMODE);
        try {
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_WARNING);
            if (!empty($this->PDOStatement)) {
                $this->free();
            }
            $this->queryTimes++;
            N('db_query', 1);
            $this->debug(true);
            $this->PDOStatement = $pdo->prepare($str);
            if (false === $this->PDOStatement || false === $this->PDOStatement->execute()) {
                $this->error();
                return false;
            }
            $this->debug(false);
            // 沿用原方法无可读结果时返回 null 的约定。
            $resultArr = null;
            do {
                $result = $this->readMysqlBlobRows($this->PDOStatement->fetchAll(\PDO::FETCH_ASSOC));
                $result = $this->normalizeNativeResultTypes($result);
                if ($result) {
                    $resultArr[] = $result;
                }
            } while ($this->PDOStatement->nextRowset());
            return $resultArr;
        } catch (\PDOException $e) {
            $this->error();
            return false;
        } finally {
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, $errorMode);
        }
    }

    /**
     * 插入单行数据，保留原 Driver 的 INSERT 构造规则并避免绑定参数重名。
     *
     * 仅 MySQL 模式处理二进制字面量并自动识别 LOB 字段；REPLACE 沿用原
     * Driver 的生成规则。主键缺失时与原 Driver 一致，直接按提供的数据构造
     * INSERT，不自动注入序列表达式。
     *
     * @param array   $data    待写入数据
     * @param array   $options TP3.2 查询选项
     * @param boolean $replace 是否生成 REPLACE
     * @return mixed
     */
    public function insert($data, $options = array(), $replace = false)
    {
        $fieldInfo = array();
        if ('mysql' === $this->mode && empty($options['fetch_sql'])) {
            $data = $this->prepareMysqlBinaryLiterals($data, $options, $fieldInfo);
        }
        try {
            $this->pendingLobFields = $this->detectLobFields($data, $options, $fieldInfo);
            $values = $fields = array();
            $this->model = $options['model'];
            $this->parseBind(!empty($options['bind']) ? $options['bind'] : array());
            foreach ($data as $key => $value) {
                if (isset($value[0]) && 'exp' == $value[0]) {
                    $fields[] = $this->parseKey($key);
                    $values[] = $value[1];
                } elseif (is_null($value)) {
                    $fields[] = $this->parseKey($key);
                    $values[] = 'NULL';
                } elseif (is_scalar($value)) {
                    $fields[] = $this->parseKey($key);
                    $values[] = $this->parseWriteScalar($key, $value);
                }
            }
            $replace = (is_numeric($replace) && $replace > 0) ? true : $replace;
            $sql = (true === $replace ? 'REPLACE' : 'INSERT') . ' INTO ' . $this->parseTable($options['table'])
                . ' (' . implode(',', $fields) . ') VALUES (' . implode(',', $values) . ')'
                . $this->parseDuplicate($replace);
            $sql .= $this->parseComment(!empty($options['comment']) ? $options['comment'] : '');
            return $this->execute($sql, !empty($options['fetch_sql']));
        } finally {
            $this->pendingLobFields = array();
            $this->bind = array();
        }
    }

    /** 保留原 Driver 的 SET 构造规则，自动绑定不得覆盖已有参数。 */
    protected function parseSet($data)
    {
        $set = array();
        foreach ($data as $key => $value) {
            if (isset($value[0]) && 'exp' == $value[0]) {
                $set[] = $this->parseKey($key) . '=' . $value[1];
            } elseif (is_null($value)) {
                $set[] = $this->parseKey($key) . '=NULL';
            } elseif (is_scalar($value)) {
                $set[] = $this->parseKey($key) . '=' . $this->parseWriteScalar($key, $value);
            }
        }
        return ' SET ' . implode(',', $set);
    }

    /**
     * 承接原Mysql驱动类的重复键更新规则；其他模式保持公共Driver的空处理。
     *
     * @param mixed $duplicate 指定更新字段、表达式或绑定值
     * @return string MySQL的ON DUPLICATE KEY UPDATE片段
     */
    protected function parseDuplicate($duplicate)
    {
        if ('mysql' !== $this->mode) {
            return parent::parseDuplicate($duplicate);
        }
        if (is_bool($duplicate) || empty($duplicate)) {
            return '';
        }
        if (is_string($duplicate)) {
            $duplicate = explode(',', $duplicate);
        } elseif (is_object($duplicate)) {
            $duplicate = get_class_vars($duplicate);
        }
        $updates = array();
        foreach ((array) $duplicate as $key => $value) {
            if (is_numeric($key)) {
                $updates[] = $this->parseKey($value) . '=VALUES(' . $this->parseKey($value) . ')';
            } else {
                if (is_scalar($value)) {
                    $value = array('value', $value);
                }
                if (!isset($value[1]) && !is_null($value[1])) {
                    continue;
                }
                if ('exp' === $value[0]) {
                    $updates[] = $this->parseKey($key) . '=(' . $value[1] . ')';
                } else {
                    $updates[] = $this->parseKey($key) . '=' . $this->allocateWritePlaceholder($key, $value[1]);
                }
            }
        }
        return empty($updates) ? '' : ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updates);
    }

    /**
     * 按字段名对齐批量写入，并保留各兼容模式的原有 SQL 生成规则。
     *
     * SQL Server 保留公共 Driver 的 SELECT ... UNION ALL 形式。
     * 其他模式保留既有路径，包括 MySQL 二进制字面量及自动 LOB 绑定处理。
     *
     * @param array   $dataSet 多行数据
     * @param array   $options TP3.2 查询选项
     * @param boolean $replace 是否生成 REPLACE
     * @return mixed
     */
    public function insertAll($dataSet, $options = array(), $replace = false)
    {
        if (empty($dataSet) || !is_array($dataSet)) {
            return false;
        }

        $first = reset($dataSet);
        if (!is_array($first) || empty($first)) {
            return false;
        }

        // Issue #2：addAll() 用首行定列名，却按各行自己的键顺序绑定值。
        // 执行前校验各行字段集合，并统一按首行列名顺序取值，避免错列和部分写入。
        $aligned = array();
        foreach ($dataSet as $data) {
            if (!is_array($data) || count($data) !== count($first) || array_diff_key($first, $data)) {
                throw new \InvalidArgumentException('Kingbase batch insert row ' . (count($aligned) + 1)
                    . ' must have the same fields as the first row');
            }
            $row = array();
            foreach ($first as $key => $unused) {
                $row[$key] = $data[$key];
            }
            $aligned[] = $row;
        }
        $dataSet = $aligned;

        $sqlserver = 'sqlserver' === $this->mode;
        $fieldInfo = array();
        if ('mysql' === $this->mode && empty($options['fetch_sql'])) {
            foreach ($dataSet as $index => $data) {
                $dataSet[$index] = $this->prepareMysqlBinaryLiterals($data, $options, $fieldInfo);
            }
        }

        $this->pendingLobFields = $this->detectDataSetLobFields($dataSet, $options, $fieldInfo);
        try {
            $values      = array();
            $this->model = isset($options['model']) ? $options['model'] : '_think_';
            $this->parseBind(!empty($options['bind']) ? $options['bind'] : array());
            $fields = array_map(array($this, 'parseKey'), array_keys($dataSet[0]));
            foreach ($dataSet as $data) {
                $row = array();
                foreach ($data as $key => $value) {
                    if (is_array($value) && isset($value[0])
                        && ($sqlserver ? 'exp' == $value[0] : 'exp' === strtolower($value[0]))) {
                        $row[] = $value[1];
                    } elseif (is_null($value)) {
                        $row[] = 'NULL';
                    } elseif (is_scalar($value)) {
                        $row[] = $this->parseWriteScalar($key, $value, !$sqlserver);
                    }
                }
                $values[] = $sqlserver ? 'SELECT ' . implode(',', $row) : '(' . implode(',', $row) . ')';
            }

            // 原 Mysql Driver 支持批量 REPLACE；Oracle 与 Sqlsrv 继承的基础 Driver
            // 对批量写入始终生成 INSERT。适配层保持这一原有差异。
            $replace = (is_numeric($replace) && $replace > 0) ? true : $replace;
            $verb = 'mysql' === $this->mode && true === $replace
                ? 'REPLACE'
                : 'INSERT';
            $sql  = $verb . ' INTO ' . $this->parseTable($options['table'])
                . ' (' . implode(',', $fields) . ') '
                . ($sqlserver ? implode(' UNION ALL ', $values) : 'VALUES ' . implode(',', $values));
            $sql .= $this->parseDuplicate($replace);
            $sql .= $this->parseComment(!empty($options['comment']) ? $options['comment'] : '');
            return $this->execute($sql, !empty($options['fetch_sql']));
        } finally {
            $this->pendingLobFields = array();
            $this->bind = array();
        }
    }

    /**
     * 预处理并执行写 SQL，完成参数绑定并沿用原 Driver 的新增结果读取。
     *
     * 本方法负责参数绑定和影响行数；INSERT/REPLACE 成功后直接调用
     * PDO::lastInsertId()，不补充生成判断或替代查询。fetchSql 为真时仅返回调试 SQL。
     *
     * @param string  $str      SQL 语句
     * @param boolean $fetchSql 是否只返回构造后的 SQL
     * @return mixed
     */
    public function execute($str, $fetchSql = false)
    {
        try {
            $this->initConnect(true);
            if (!$this->_linkID) {
                return false;
            }

            $this->queryStr = $this->interpolateDebugSql($str, $this->bind);
            if ($fetchSql) {
                return $this->queryStr;
            }
            if (!empty($this->PDOStatement)) {
                $this->free();
            }

            $this->executeTimes++;
            N('db_write', 1);
            $this->debug(true);
            $this->PDOStatement = $this->_linkID->prepare($str);
            if (false === $this->PDOStatement) {
                $this->error();
                return false;
            }

            foreach ($this->bind as $key => $value) {
                if (is_array($value)) {
                    $this->PDOStatement->bindValue($key, $value[0], $value[1]);
                } else {
                    $this->PDOStatement->bindValue($key, $value);
                }
            }
            $this->bind = array();

            try {
                $result = $this->PDOStatement->execute();
                $this->debug(false);
                if (false === $result) {
                    $this->error();
                    return false;
                }
                $this->numRows = $this->PDOStatement->rowCount();
                if (preg_match('/^\s*(INSERT\s+INTO|REPLACE\s+INTO)\s+/i', $str)) {
                    $this->lastInsID = $this->_linkID->lastInsertId();
                }
                return $this->numRows;
            } catch (\PDOException $exception) {
                $this->error();
                return false;
            }
        } finally {
            $this->bind = array();
        }
    }

    /**
     * 开启事务并维护 TP3.2 的嵌套事务层级。
     *
     * SQL Server 模式使用原 Driver 的 PDO 事务流程；其他模式保留既有处理。
     *
     * @return boolean|null 成功时返回 null，失败时返回 false
     */
    public function startTrans()
    {
        if ('sqlserver' === $this->mode) {
            // Issue #10：SQL Server 模式事务未固定连接，读写分离场景下事务内读操作可能路由到从库。
            // 开启事务后固定 PDO，在提交或回滚结束时释放该引用。
            $result = parent::startTrans();
            if ($this->transTimes > 0) {
                $this->transPDO = $this->_linkID;
            }
            return $result;
        }
        $this->initConnect(true);
        if (!$this->_linkID) {
            return false;
        }
        try {
            if (0 === $this->transTimes) {
                $this->_linkID->beginTransaction();
                $this->transPDO = $this->_linkID;
            }
            $this->transTimes++;
            return null;
        } catch (\PDOException $exception) {
            $this->error = $exception->getMessage();
            return false;
        }
    }

    /**
     * 提交最外层事务；嵌套调用只递减 TP3.2 的逻辑事务层级。
     *
     * SQL Server 模式使用原 Driver 方法，其他模式保留既有处理。
     *
     * @return boolean
     */
    public function commit()
    {
        if ('sqlserver' === $this->mode) {
            if ($this->transPDO) {
                $this->_linkID = $this->transPDO;
            }
            try {
                return parent::commit();
            } finally {
                if (0 === $this->transTimes) {
                    $this->transPDO = null;
                }
            }
        }
        if (1 === $this->transTimes) {
            try {
                $result = $this->_linkID->commit();
                $this->transTimes = 0;
                $this->transPDO   = null;
                if (!$result) {
                    return false;
                }
            } catch (\PDOException $exception) {
                $this->error = $exception->getMessage();
                return false;
            }
        } else {
            $this->transTimes = $this->transTimes <= 0 ? 0 : $this->transTimes - 1;
        }
        return true;
    }

    /**
     * 回滚当前物理事务并清空 TP3.2 的逻辑事务层级。
     *
     * @return boolean
     */
    public function rollback()
    {
        if ('sqlserver' === $this->mode) {
            if ($this->transPDO) {
                $this->_linkID = $this->transPDO;
            }
            try {
                return parent::rollback();
            } finally {
                if (0 === $this->transTimes) {
                    $this->transPDO = null;
                }
            }
        }
        if ($this->transTimes > 0) {
            try {
                $result = $this->_linkID->rollBack();
                $this->transTimes = 0;
                $this->transPDO   = null;
                if (!$result) {
                    return false;
                }
            } catch (\PDOException $exception) {
                $this->error = $exception->getMessage();
                return false;
            }
        }
        return true;
    }

    /** 读写接口使用活动 PDO；事务期间必须将它固定到开启事务的连接。 */
    protected function initConnect($master = true)
    {
        // Issue #10：事务内读写统一使用开启事务时的连接，不执行读写分离路由。
        if ($this->transPDO) {
            return $this->_linkID = $this->transPDO;
        }
        return parent::initConnect($master);
    }

    /**
     * 按原Driver行为更新数据，仅 MySQL 模式处理二进制字面量和自动 LOB 绑定。
     *
     * 保持原 Driver 的各模式 SQL 规则，拒绝显式传入但未生成条件的 WHERE。
     *
     * @param array $data    更新数据
     * @param array $options TP3.2 查询选项
     * @return mixed
     */
    public function update($data, $options)
    {
        $fieldInfo = array();
        // Issue #12：MySQL 模式下 update() 漏掉 prepareMysqlBinaryLiterals()，BLOB 列十六进制字面量在新增与更新间行为不一致。
        // 实际更新时与新增一样为 BLOB 十六进制字面量补充类型转换。
        if ('mysql' === $this->mode && empty($options['fetch_sql'])) {
            $data = $this->prepareMysqlBinaryLiterals($data, $options, $fieldInfo);
        }
        try {
            $this->pendingLobFields = $this->detectLobFields($data, $options, $fieldInfo);
            $this->model = $options['model'];
            $this->parseBind(!empty($options['bind']) ? $options['bind'] : array());
            $table = $this->parseTable($options['table']);
            $sql = 'UPDATE ' . $table . $this->parseSet($data);
            if ('sqlserver' !== $this->mode && strpos($table, ',')) {
                $sql .= $this->parseJoin(!empty($options['join']) ? $options['join'] : '');
            }
            $where = $this->parseWriteWhere($options);
            if (false === $where) {
                return false;
            }
            $sql .= $where;
            $sql .= $this->parseWriteTail($options, $table);
            return $this->execute($sql, !empty($options['fetch_sql']));
        } finally {
            $this->pendingLobFields = array();
            $this->bind = array();
        }
    }

    /**
     * 按原Driver行为删除数据。
     *
     * 保持原 Driver 的各模式 SQL 规则，拒绝显式传入但未生成条件的 WHERE。
     *
     * @param array $options TP3.2 查询选项
     * @return mixed
     */
    public function delete($options = array())
    {
        try {
            $this->model = $options['model'];
            $this->parseBind(!empty($options['bind']) ? $options['bind'] : array());
            $table = $this->parseTable($options['table']);
            $sql = 'DELETE FROM ' . $table;
            if ('sqlserver' !== $this->mode && strpos($table, ',')) {
                if (!empty($options['using'])) {
                    $sql .= ' USING ' . $this->parseTable($options['using']) . ' ';
                }
                $sql .= $this->parseJoin(!empty($options['join']) ? $options['join'] : '');
            }
            $where = $this->parseWriteWhere($options);
            if (false === $where) {
                return false;
            }
            $sql .= $where . $this->parseWriteTail($options, $table);
            return $this->execute($sql, !empty($options['fetch_sql']));
        } finally {
            $this->bind = array();
        }
    }

    /** 防止空数组或仅包含逻辑运算符的更新、删除条件退化为整表操作。 */
    private function parseWriteWhere($options)
    {
        $where = $this->parseWhere(!empty($options['where']) ? $options['where'] : '');
        if (array_key_exists('where', $options) && preg_match('/^\s*(?:WHERE[\s()]*)?$/iD', $where)) {
            return false;
        }
        return $where;
    }

    /** 保持原 Driver 对单表排序、条数限制和 SQL Server 锁定片段的处理。 */
    private function parseWriteTail($options, $table)
    {
        $sql = '';
        if ('sqlserver' === $this->mode) {
            $sql .= $this->parseLock(isset($options['lock']) ? $options['lock'] : false);
        } elseif (!strpos($table, ',')) {
            $sql .= $this->parseOrder(!empty($options['order']) ? $options['order'] : '')
                . $this->parseLimit(!empty($options['limit']) ? $options['limit'] : '');
        }
        return $sql . $this->parseComment(!empty($options['comment']) ? $options['comment'] : '');
    }

    /**
     * 关闭全部连接并清理事务和 Schema 推断状态。
     *
     * @return void
     */
    public function close()
    {
        $this->_linkID    = null;
        $this->linkID     = array();
        $this->transPDO   = null;
        // 原 Driver 的事务方法使用 transPdo，关闭时也释放该引用。
        $this->transPdo   = null;
        $this->transTimes = 0;
        $this->schema     = '';
        $this->metadata   = null;
    }

    /**
     * 按本次目录查询使用的连接确认 Schema，必要时重建适配层元数据读取器。
     *
     * 目录读取沿用原 Driver 的读写连接及事务路由，不主动切换会话的 search_path。
     *
     * @return void
     * @throws \InvalidArgumentException 当前 Schema 标识符不合法时抛出
     */
    private function ensureMetadata()
    {
        $this->initConnect(false);
        $currentSchema = $this->validateObjectName(
            $this->readSessionValue($this->_linkID, 'SELECT current_schema()', 'current schema'),
            'current schema'
        );
        if (!$this->metadata || $this->schema !== $currentSchema) {
            $this->schema = $currentSchema;
            $this->metadata = new Metadata($this->mode, $this->schema);
        }
    }

    /**
     * 将 PDO 连接异常转换为包含主机、端口和数据库信息的单行诊断文本。
     *
     * @param array         $config    连接配置
     * @param \PDOException $exception 原始 PDO 异常
     * @return string
     */
    private function formatConnectionFailure($config, \PDOException $exception)
    {
        $password = isset($config['password']) ? (string) $config['password'] : '';
        $details = array();
        $fields = array(
            'hostname' => 'host',
            'hostport' => 'port',
            'database' => 'database',
        );
        foreach ($fields as $key => $label) {
            if (isset($config[$key]) && '' !== (string) $config[$key]) {
                $details[] = $label . '=' . $this->sanitizeDiagnosticValue($config[$key], $password);
            }
        }
        if (empty($details)) {
            $details[] = 'connection parameters unavailable';
        }

        return 'KES connection failed (' . implode(', ', $details) . '): '
            . $this->sanitizeDiagnosticValue($exception->getMessage(), $password);
    }

    /** 保留安全的错误类别和 SQLSTATE，不让 previous 或参数栈绕过口令脱敏。 */
    private function wrapConnectionFailure($message, \PDOException $cause, $password)
    {
        $copy = false;
        for ($item = $cause; null !== $item; $item = $item->getPrevious()) {
            if (('' !== $password && false !== strpos((string) $item, $password))
                || ($item instanceof \PDOException && isset($item->errorInfo)
                    && $item->errorInfo !== $this->redactConnectionValue($item->errorInfo, $password))) {
                $copy = true;
            }
            foreach ($item->getTrace() as $frame) {
                // 参数及对象可能间接持有连接配置或原异常，不能保留这些引用。
                if (isset($frame['args']) || isset($frame['object'])) {
                    $copy = true;
                }
            }
        }
        $previous = $copy ? $this->copyConnectionCause($cause, $password) : $cause;
        $code = is_numeric($cause->getCode()) ? (int) $cause->getCode() : 0;
        $exception = new \RuntimeException($message, $code, $previous);
        $this->sanitizeConnectionTrace($exception, $password);
        return $exception;
    }

    private function copyConnectionCause(\Exception $cause, $password)
    {
        $previous = $cause->getPrevious();
        $previous = null === $previous ? null : $this->copyConnectionCause($previous, $password);
        $message = $this->redactConnectionValue($cause->getMessage(), $password);
        $copy = $cause instanceof \PDOException
            ? new \PDOException($message, 0, $previous)
            : new \RuntimeException($message, 0, $previous);
        // Exception 构造器仅接受整数；PDO 的字符串 SQLSTATE 需原样保留。
        $property = new \ReflectionProperty('Exception', 'code');
        $property->setAccessible(true);
        $property->setValue($copy, $cause->getCode());
        if ($cause instanceof \PDOException && isset($cause->errorInfo)) {
            $copy->errorInfo = $this->redactConnectionValue($cause->errorInfo, $password);
        }
        $this->sanitizeConnectionTrace($copy, $password, $cause->getTrace());
        return $copy;
    }

    /** 只保留定位错误所需的栈字段，去掉参数、对象和新构造栈中的敏感引用。 */
    private function sanitizeConnectionTrace(\Exception $exception, $password, $trace = null)
    {
        $trace = null === $trace ? $exception->getTrace() : $trace;
        $safe = array();
        foreach ($trace as $frame) {
            $safe[] = $this->redactConnectionValue(array_intersect_key($frame,
                array_flip(array('file', 'line', 'class', 'type', 'function'))), $password);
        }
        $property = new \ReflectionProperty('Exception', 'trace');
        $property->setAccessible(true);
        $property->setValue($exception, $safe);
    }

    private function redactConnectionValue($value, $password)
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->redactConnectionValue($item, $password);
            }
            return $value;
        }
        return is_string($value) && '' !== $password ? str_replace($password, '***', $value) : $value;
    }

    /**
     * 遮盖配置口令后清理换行和制表符，并限制最大长度。
     *
     * @param mixed  $value    原始诊断值
     * @param string $password 当前连接配置中的口令
     * @return string
     */
    private function sanitizeDiagnosticValue($value, $password)
    {
        $value = (string) $value;
        if ('' !== $password) {
            $value = str_replace($password, '***', $value);
        }
        $value = trim(str_replace(array("\r", "\n", "\t"), ' ', $value));
        if (strlen($value) > 500) {
            return substr($value, 0, 497) . '...';
        }
        return $value;
    }

    /**
     * 本次写入内按需读取一次字段结构，供表达式处理和LOB检测共用。
     * 快照由insert/insertAll/update各自创建，不保存到对象，不跨操作缓存。
     */
    private function readWriteFields($tableName, array &$fieldInfo)
    {
        if (!array_key_exists('fields', $fieldInfo)) {
            $fieldInfo['fields'] = $this->getFields($tableName);
        }
        return $fieldInfo['fields'];
    }

    /**
     * 对 MySQL 模式写入 BLOB 的十六进制表达式补充显式 BLOB 类型转换。
     *
     * @param array $data    待写入数据
     * @param array $options TP3.2 查询选项
     * @param array $fieldInfo 本次写入的字段结构快照
     * @return array
     */
    private function prepareMysqlBinaryLiterals($data, $options, array &$fieldInfo)
    {
        $literalFields = array();
        foreach ($data as $field => $value) {
            if (is_array($value) && isset($value[0], $value[1])
                && 'exp' === strtolower($value[0])
                && preg_match('/^X\'[0-9A-F]+\'$/i', trim($value[1]))) {
                $literalFields[] = $field;
            }
        }
        if (empty($literalFields) || empty($options['table'])) {
            return $data;
        }

        $fields = array_change_key_case($this->readWriteFields($options['table'], $fieldInfo), CASE_LOWER);
        foreach ($literalFields as $field) {
            $key = strtolower($field);
            if (isset($fields[$key]) && false !== strpos(strtolower($fields[$key]['type']), 'blob')) {
                $data[$field][1] = 'CAST(' . trim($data[$field][1]) . ' AS BLOB)';
            }
        }
        return $data;
    }

    /**
     * 仅识别 MySQL 模式需要自动通过 PDO::PARAM_LOB 绑定的二进制字段。
     *
     * PDO_KDB 在部分 BLOB 路径中会把普通字符串绑定当作 NUL 结尾文本；将目标列为
     * blob、binary、bytea、raw 或 image 的字符串值标记为 LOB，确保零字节及大对象完整传输。
     * Oracle、SQL Server 不自动改变原 Driver 的字符串绑定，也不为此额外查询字段结构。
     *
     * @param array $data    待绑定数据
     * @param array $options TP3.2 查询选项
     * @param array $fieldInfo 本次写入的字段结构快照
     * @return array 字段名到启用状态的映射
     */
    private function detectLobFields($data, $options, array &$fieldInfo)
    {
        if ('mysql' !== $this->mode || empty($options['table']) || !is_array($data)) {
            return array();
        }
        $fields = array_change_key_case($this->readWriteFields($options['table'], $fieldInfo), CASE_LOWER);
        $lobFields = array();
        foreach ($data as $field => $value) {
            if (!is_string($value)) {
                continue;
            }
            $key = strtolower(str_replace(array('`', '"', '[', ']'), '', $field));
            if (!isset($fields[$key])) {
                continue;
            }
            $type = strtolower($fields[$key]['type']);
            if (preg_match('/blob|binary|bytea|\braw\b|\bimage\b/', $type)) {
                $lobFields[$key] = true;
            }
        }
        return $lobFields;
    }

    /**
     * 合并批量数据中所有需要使用 PDO::PARAM_LOB 绑定的字段。
     *
     * @param array $dataSet 多行数据
     * @param array $options TP3.2 查询选项
     * @param array $fieldInfo 本次写入的字段结构快照
     * @return array
     */
    private function detectDataSetLobFields($dataSet, $options, array &$fieldInfo)
    {
        $lobFields = array();
        foreach ($dataSet as $data) {
            $lobFields = array_merge($lobFields, $this->detectLobFields($data, $options, $fieldInfo));
        }
        return $lobFields;
    }

    /** 保留调用方显式指定的命名参数，否则生成新的写入参数。 */
    private function parseWriteScalar($field, $value, $normalizeNull = false)
    {
        // Issue #3：MySQL、Oracle 批写时，显式绑定为 null 的命名参数被当成普通文本。
        // 按键是否存在识别命名参数，批写中的裸 null 转换为 PDO::PARAM_NULL 绑定。
        if (is_string($value) && 0 === strpos($value, ':') && array_key_exists($value, $this->bind)) {
            if ($normalizeNull && null === $this->bind[$value]) {
                $this->bind[$value] = array(null, PDO::PARAM_NULL);
            }
            return $value;
        }
        return $this->allocateWritePlaceholder($field, $value);
    }

    /** 生成尚未使用的参数名，并保留字段名前缀供 LOB 绑定识别。 */
    private function allocateWritePlaceholder($field, $value)
    {
        $index = count($this->bind);
        do {
            $name = $field . '_' . $index++;
        } while (array_key_exists(':' . $name, $this->bind) || array_key_exists($name, $this->bind));
        $this->bindParam($name, $value);
        return ':' . $name;
    }

    /**
     * 记录命名参数；二进制字段强制使用 PDO::PARAM_LOB，其余沿用父类规则。
     *
     * @param string $name  参数名
     * @param mixed  $value 参数值
     * @return void
     */
    protected function bindParam($name, $value)
    {
        foreach (array_keys($this->pendingLobFields) as $field) {
            // 原 Driver 自动参数名为“字段名_数字序号”，不能只比较字段名前缀。
            // 例如 payload_note_1 不属于二进制字段 payload。
            if (0 === strcasecmp($name, $field)
                || preg_match('/^' . preg_quote($field, '/') . '_[0-9]+$/iD', $name)) {
                $this->bind[':' . $name] = array($value, PDO::PARAM_LOB);
                return;
            }
        }
        parent::bindParam($name, $value);
    }

    /**
     * 仅用于调试输出，将绑定值安全替换到 SQL 副本中而不参与真实执行。
     *
     * @param string $sql  带命名占位符的 SQL
     * @param array  $bind 绑定值
     * @return string
     */
    private function interpolateDebugSql($sql, $bind, $quoteScalar = false)
    {
        if (empty($bind)) {
            return $sql;
        }
        $replace = array();
        foreach ($bind as $key => $value) {
            if (is_array($value)) {
                $value = $value[0];
            }
            if ($quoteScalar) {
                // 保持原查询预览中标量带引号的显示习惯。
                $replace[$key] = $this->quoteStringLiteral((string) $value);
            } elseif (is_null($value)) {
                $replace[$key] = 'NULL';
            } elseif (is_bool($value)) {
                $replace[$key] = $value ? '1' : '0';
            } elseif (is_int($value) || is_float($value)) {
                $replace[$key] = (string) $value;
            } else {
                $replace[$key] = $this->quoteStringLiteral((string) $value);
            }
        }
        return strtr($sql, $replace);
    }

    /**
     * 将配置中的连接器别名统一转换为 mysql、oracle 或 sqlserver。
     *
     * @param mixed $mode 用户配置的模式名称
     * @return string 无法识别时返回空字符串
     */
    private function normalizeMode($mode)
    {
        $mode = strtolower(trim((string) $mode));
        $map = array(
            'mysql'           => 'mysql',
            'kingbasemysql'   => 'mysql',
            'oracle'          => 'oracle',
            'kingbaseoracle'  => 'oracle',
            'sqlsrv'          => 'sqlserver',
            'sqlserver'       => 'sqlserver',
            'kingbasesqlsrv'  => 'sqlserver',
            'kingbasesqlserver' => 'sqlserver',
        );
        return isset($map[$mode]) ? $map[$mode] : '';
    }

    /**
     * 校验单段数据库对象名，阻止任意 SQL 片段进入标识符位置。
     *
     * @param mixed  $name  对象名
     * @param string $label 诊断标签
     * @return string
     * @throws \InvalidArgumentException 对象名不符合安全规则时抛出
     */
    private function validateObjectName($name, $label)
    {
        if (!is_string($name) || !preg_match(Metadata::SIMPLE_NAME_PATTERN, $name)) {
            throw new \InvalidArgumentException('Invalid KDB ' . $label . ': ' . $name);
        }
        return $name;
    }
}
