<?php

namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use KingbaseTestSuite\ThinkPHP32\Fixtures\ConnectionStateDriver;
use KingbaseTestSuite\ThinkPHP32\Fixtures\ConnectionStatePdo;
use Think\Db\Driver\Kingbase;

require_once __DIR__ . '/../../support/thinkphp3.2.5/ConnectionStateFixtures.php';

class SqlServerTransactionRoutingTest extends ThinkPHP32TestCase
{
    // Issue #17：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认。
    // 关联 #10：验证读写分离时事务内读写使用主连接，提交或回滚后恢复读连接。
    public function testReadUsesPrimaryUntilCommitOrRollback()
    {
        $primary = new ConnectionStatePdo('sqlserver', 'primary');
        $replica = new ConnectionStatePdo('sqlserver', 'replica');
        $driver = new ConnectionStateDriver(array(
            'kdb_mode' => 'sqlserver',
            'dsn' => 'fixture:primary,fixture:replica',
            'deploy' => 1,
            'rw_separate' => true,
            'master_num' => 1,
            'slave_no' => 1,
        ), array('fixture:primary' => array($primary), 'fixture:replica' => array($replica)));

        $this->assertReadRoute('replica', $driver);
        $this->assertSame(null, $driver->startTrans());
        $this->assertSame(null, $driver->startTrans());
        $this->assertReadRoute('primary', $driver);
        $this->assertTrue($driver->commit());
        $this->assertReadRoute('primary', $driver);
        $this->assertTrue($driver->commit());
        $this->assertReadRoute('replica', $driver);

        $this->assertSame(null, $driver->startTrans());
        $this->assertReadRoute('primary', $driver);
        $this->assertTrue($driver->rollback());
        $this->assertReadRoute('replica', $driver);
        $this->assertSame(array('begin', 'commit', 'begin', 'rollback'), $primary->transactions);
        $this->assertSame(array(), $replica->transactions);

        $context = $this->context();
        $table = $context->uniqueName('transaction_route');
        $quoted = $context->quoteIdentifier($table);
        $context->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $quoted . ' ([id] INT PRIMARY KEY)');
        $config = $context->config();
        $config['dsn'] = $context->dsn();
        $config['deploy'] = 1;
        $config['rw_separate'] = true;
        $config['master_num'] = 1;
        $config['slave_no'] = 1;
        // 两个路由指向同一专用测试库，由 PDO 建立两个独立会话。
        $live = new Kingbase($config);
        try {
            $query = 'SELECT pg_backend_pid() AS [session_id]';
            $replicaSession = (int) $this->firstValue($live->query($query));
            $this->assertTrue($replicaSession > 0);
            $this->assertSame(null, $live->startTrans());
            $this->assertEquals(1, $live->execute('INSERT INTO ' . $quoted . ' ([id]) VALUES (123)'));
            $this->assertTrue((int) $this->firstValue($live->query($query)) !== $replicaSession);
            $this->assertEquals(123, $this->firstValue($live->query('SELECT [id] FROM ' . $quoted)));
            $this->assertTrue($live->rollback());
            $this->assertSame($replicaSession, (int) $this->firstValue($live->query($query)));
            $this->assertSame(array(), $context->observe('SELECT [id] FROM ' . $quoted));
        } finally {
            $live->close();
        }
    }

    private function assertReadRoute($route, ConnectionStateDriver $driver)
    {
        $this->assertSame(array(array('connection' => $route)), $driver->query('SELECT 1'));
    }

    private function firstValue($rows)
    {
        $this->assertTrue(is_array($rows) && isset($rows[0]), '读取应返回一行数据');
        return reset($rows[0]);
    }
}
