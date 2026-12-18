<?php

namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use KingbaseTestSuite\Support\Context;
use KingbaseTestSuite\ThinkPHP32\Fixtures\ConnectionStateDriver;
use KingbaseTestSuite\ThinkPHP32\Fixtures\ConnectionStatePdo;

require_once __DIR__ . '/../../support/thinkphp3.2.5/ConnectionStateFixtures.php';

class ConnectionInitializationStateTest extends ThinkPHP32TestCase
{
    // Issue #17：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认。
    // 关联 #13：验证模式错配、会话查询失败后直接重试，并检查 Schema 查询错误。
    public function testRetryAfterModeMismatchUsesFreshConnection()
    {
        $mismatched = new ConnectionStatePdo('mysql' === $this->mode() ? 'oracle' : 'mysql');
        $first = new ConnectionStatePdo($this->mode());
        $reopened = new ConnectionStatePdo($this->mode());
        $driver = new ConnectionStateDriver(array('kdb_mode' => $this->mode()), array(
            'fixture:wrong' => array($mismatched),
            'fixture:right' => array($first, $reopened),
        ));
        $wrong = $this->config('fixture:wrong');
        $right = $this->config('fixture:right');

        $this->assertThrows(\UnexpectedValueException::class, function () use ($driver, $wrong) {
            $driver->connect($wrong, 4);
        });
        $this->assertSame($first, $driver->connect($right, 4));
        $this->assertSame($first, $driver->connect($right, 4));
        $this->assertCount(2, $first->sessionQueries);

        $driver->close();
        $this->assertSame($reopened, $driver->connect($right, 4));
        $this->assertSame($first->sessionQueries, $reopened->sessionQueries);

        $current = $this->context();
        $other = new Context($this->framework(), 'mysql' === $this->mode() ? 'oracle' : 'mysql', 'kingbase');
        $correct = $current->config();
        $correct['dsn'] = $current->dsn();
        $wrongEndpoint = $other->config();
        $wrongEndpoint['dsn'] = $other->dsn();
        $live = $current->driver();
        $this->assertThrows(\UnexpectedValueException::class, function () use ($live, $wrongEndpoint) {
            $live->connect($wrongEndpoint, 8);
        });
        // 同一个实际驱动、同一个编号，期间不关闭连接或切换驱动实例。
        $recovered = $live->connect($correct, 8);
        $this->assertSame($this->mode(), strtolower((string) $recovered
            ->query("SELECT current_setting('database_mode', true)")->fetchColumn()));
        $this->assertSame($recovered, $live->connect($correct, 8));
    }

    public function testSessionQueryFailureDoesNotCacheConnection()
    {
        $noMode = new ConnectionStatePdo(false);
        $noSchema = new ConnectionStatePdo($this->mode());
        $noSchema->schema = false;
        $valid = new ConnectionStatePdo($this->mode());
        $config = $this->config('fixture:session');
        $driver = new ConnectionStateDriver(array('kdb_mode' => $this->mode()), array(
            'fixture:session' => array($noMode, $noSchema, $valid),
        ));

        foreach (array('database_mode', 'current schema') as $setting) {
            $failure = $this->assertThrows(\RuntimeException::class, function () use ($driver, $config) {
                $driver->connect($config);
            });
            $this->assertSame('Unable to read KingbaseES ' . $setting, $failure->getMessage());
            $this->assertSame('', $driver->getKdbSchema());
        }
        $this->assertSame($valid, $driver->connect($config));
        $this->assertSame('public', $driver->getKdbSchema());
    }

    public function testFieldLookupReportsSchemaQueryFailure()
    {
        $pdo = new ConnectionStatePdo($this->mode());
        $config = $this->config('fixture:fields');
        $config['kdb_mode'] = $this->mode();
        $driver = new ConnectionStateDriver($config, array('fixture:fields' => array($pdo)));
        $driver->connect();
        $pdo->schema = false;

        $failure = $this->assertThrows(\RuntimeException::class, function () use ($driver) {
            $driver->getFields('orders');
        });
        $this->assertSame('Unable to read KingbaseES current schema', $failure->getMessage());
        $this->assertSame('public', $driver->getKdbSchema());
    }

    private function config($dsn)
    {
        return array('dsn' => $dsn, 'username' => '', 'password' => '');
    }
}
