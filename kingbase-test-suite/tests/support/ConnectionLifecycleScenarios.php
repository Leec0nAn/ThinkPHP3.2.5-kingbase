<?php
namespace KingbaseTestSuite\Support;

/** 连接测试的公共顺序；框架各自提供连接器断言和实际 PDO 的读取方式。 */
trait ConnectionLifecycleScenarios
{
    final protected function verifyPhysicalDatabaseConnection(callable $verifyConnector = null)
    {
        $context = $this->context();
        $pdo = $context->rawPDO();
        $config = $context->config();
        if ($context->backend() === 'kingbase') {
            if ($verifyConnector !== null) {
                $verifyConnector($context);
            }
            $database = $this->firstValue($context->query('SELECT current_database()'));
            $mode = $this->firstValue($context->query("SELECT current_setting('database_mode', true)"));
            $this->assertSame('kdb', $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
            $this->assertSame($context->mode(), strtolower((string) $mode));
        } else {
            $sql = array('mysql' => 'SELECT DATABASE()', 'oracle' => "SELECT SYS_CONTEXT('USERENV','CON_NAME') FROM dual",
                'sqlserver' => 'SELECT DB_NAME()');
            $database = $this->firstValue($context->query($sql[$context->mode()]));
        }
        $expected = isset($config['database']) ? $config['database'] : (isset($config['DB_NAME']) ? $config['DB_NAME'] : '');
        $this->assertNotEmpty($expected, 'The selected configuration must name a database');
        $this->assertSame(strtolower((string) $expected), strtolower((string) $database));
        $this->log('connected_database', array('database' => $database, 'mode' => $context->mode(),
            'driver' => $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)));
    }

    final protected function verifyConnectionReuse()
    {
        $context = $this->context();
        $firstSession = $this->verifySessionQuery($context, 1);
        $first = $this->activeLifecyclePdo($context->connection()->db());
        $secondSession = $this->verifySessionQuery($context, 2);
        $second = $this->activeLifecyclePdo($context->connection()->db());
        $this->assertSame($first, $second, 'Repeated operations must reuse the original physical connection');
        if ($context->backend() === 'kingbase') {
            $this->assertSame($firstSession, $secondSession, 'Both queries must use the same KingbaseES session');
        }
        $this->log('connection_reuse', array('first' => spl_object_hash($first), 'second' => spl_object_hash($second),
            'server_session' => $secondSession));
    }

    final protected function verifyReopenAfterClose($allowNativePoolReuse = false)
    {
        $context = $this->context();
        $oldSession = $this->verifySessionQuery($context, 1);
        $old = $this->activeLifecyclePdo($context->connection()->db());
        $context->close();
        // 让框架查询触发重连，不提前从测试夹具打开 PDO。
        $newSession = $this->verifySessionQuery($context, 2);
        $new = $this->activeLifecyclePdo($context->connection()->db());
        if ($allowNativePoolReuse && $context->backend() === 'native') {
            $this->log('original_close_pool_identity', array('same_pdo' => $old === $new));
        } else {
            $this->assertFalse($old === $new, 'close() must not return the same old PDO instance');
        }
        if ($context->backend() === 'kingbase') {
            $this->assertTrue($oldSession !== $newSession, 'The reopened connection must use a new KingbaseES session');
            $this->assertSame($context->mode(), $this->readServerMode($new));
        }
        $this->log('connection_reopened', array('before' => spl_object_hash($old), 'after' => spl_object_hash($new)));
    }

    private function verifySessionQuery($context, $probe)
    {
        $kingbase = $context->backend() === 'kingbase';
        $sql = 'SELECT ' . $probe . ' AS probe' . ($kingbase ? ', pg_backend_pid() AS backend_pid' : '')
            . ($context->mode() === 'oracle' ? ' FROM dual' : '');
        try {
            $rows = $context->connection()->query($sql);
        } finally {
            $context->releaseStatement();
        }
        $this->assertTrue(is_array($rows) && count($rows) === 1, 'Connection query must return one row');
        $row = array_change_key_case($rows[0], CASE_LOWER);
        $this->assertTrue(isset($row['probe']) && (int) $row['probe'] === $probe,
            'Connection query must return the requested value');
        if (!$kingbase) {
            return null;
        }
        $pid = isset($row['backend_pid']) ? (int) $row['backend_pid'] : 0;
        $this->assertTrue($pid > 0, 'KingbaseES must return a valid server session ID');
        return $pid;
    }

    private function activeLifecyclePdo($driver)
    {
        // 读取 Driver 上一次实际查询使用的连接；调用 connect() 会改写待验证状态。
        $property = new \ReflectionProperty($driver, '_linkID');
        $property->setAccessible(true);
        $pdo = $property->getValue($driver);
        $this->assertTrue($pdo instanceof \PDO, 'Framework query must have an active PDO connection');
        return $pdo;
    }

    /** 另一个端点只供当前驱动的这一轮连接尝试使用，不改变原配置。 */
    final protected function verifyReconnectRejectsDifferentMode(callable $readConfiguredMode, $message)
    {
        $context = $this->context();
        if ($context->backend() !== 'kingbase') {
            $this->notApplicable('仅验证 KingbaseES 建立新物理连接时的兼容模式校验');
        }

        $expected = $context->mode();
        $alternates = array('mysql' => 'oracle', 'oracle' => 'sqlserver', 'sqlserver' => 'mysql');
        $different = $alternates[$expected];
        $driver = $context->driver();
        $old = $context->rawPDO();
        $this->assertSame($expected, $this->readServerMode($old));
        $this->assertSame($expected, $readConfiguredMode($driver));

        $other = $this->newAlternateKingbaseContext($context->framework(), $different);
        $this->assertSame($different, $this->readServerMode($other->observerPDO()));
        $endpoint = $other->config();
        $replacement = array_intersect_key($endpoint, array_flip(array(
            'hostname', 'hostport', 'database', 'username', 'password',
        )));
        $replacement['dsn'] = $other->dsn();
        unset($endpoint, $other);

        $context->close();
        try {
            $error = $this->assertThrows('UnexpectedValueException', function () use ($driver, $replacement) {
                $driver->connect($replacement);
            }, $message);
            $this->assertSame('KES compatibility mode mismatch: configured ' . $expected . ', server ' . $different,
                $error->getMessage());
        } finally {
            $context->close();
        }

        $new = $context->rawPDO();
        $this->assertFalse($old === $new, '恢复原端点时应建立新的物理连接');
        $this->assertSame($expected, $this->readServerMode($new));
    }

    protected function newAlternateKingbaseContext($framework, $mode)
    {
        return new Context($framework, $mode, 'kingbase');
    }
}
