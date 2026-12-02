<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\PostgresqlModeTarget;
use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use PDO;
use Think\Db;
use Think\Db\Driver\Kingbase;

/** 区分 ThinkPHP 公共连接工厂的全局配置与直接构造驱动的配置。 */
final class ModeConfigurationPriorityTest extends ThinkPHP32TestCase
{
    public function testFactoryUsesGlobalMode()
    {
        $this->requireKingbase();
        $target = $this->context()->config();
        $other = $this->differentMode();
        $previous = \C('DB_KDB_MODE');
        \C('DB_KDB_MODE', $this->mode());
        try {
            // 公开工厂会筛选数组键；这两个额外模式键不能覆盖 C('DB_KDB_MODE')。
            $options = array(
                'DB_TYPE' => 'kingbase', 'DB_HOST' => $target['hostname'], 'DB_PORT' => $target['hostport'],
                'DB_NAME' => $target['database'], 'DB_USER' => $target['username'], 'DB_PWD' => $target['password'],
                'DB_DSN' => $this->context()->dsn($target), 'DB_PARAMS' => $target['params'],
                'DB_KDB_MODE' => $other, 'kdb_mode' => $other,
            );
            $driver = Db::getInstance($options);
            $this->assertConnectedMode($driver);
        } finally {
            if (isset($driver)) $driver->close();
            $this->restoreGlobalMode($previous);
        }
    }

    public function testDirectDriverModeOverridesGlobalMode()
    {
        $this->requireKingbase();
        $config = $this->context()->config();
        $config['kdb_mode'] = $this->mode();
        $this->withDirectDriver($config, function ($driver) {
            $this->assertConnectedMode($driver);
        });
    }

    public function testDirectDriverFallsBackToGlobalMode()
    {
        $this->requireKingbase();
        $config = $this->context()->config();
        unset($config['kdb_mode']);
        $this->withDirectDriver($config, function ($driver) {
            $other = $this->differentMode();
            $this->assertSame($other, $driver->getKdbMode(), '没有连接级模式时应从全局读取');
            $error = $this->assertThrows('UnexpectedValueException', function () use ($driver) {
                $driver->connect();
            });
            $this->assertSame('KES compatibility mode mismatch: configured ' . $other
                . ', server ' . $this->mode(), $error->getMessage());
        });
    }

    public function testEmptyDirectModeUsesAutomaticDetection()
    {
        $this->requireKingbase();
        $config = $this->context()->config();
        $config['kdb_mode'] = '';
        $this->withDirectDriver($config, function ($driver) {
            $this->assertConnectedMode($driver);
        });
    }

    public function testRejectPostgresqlModeEndpoint()
    {
        $this->requireKingbase();
        $target = PostgresqlModeTarget::verifiedConfig();
        $previous = \C('DB_KDB_MODE');
        \C('DB_KDB_MODE', 'auto');
        try {
            $error = $this->assertThrows('UnexpectedValueException', function () use ($target) {
                Db::getInstance(array(
                    'DB_TYPE' => 'kingbase', 'DB_HOST' => $target['hostname'], 'DB_PORT' => $target['hostport'],
                    'DB_NAME' => $target['database'], 'DB_USER' => $target['username'], 'DB_PWD' => $target['password'],
                    'DB_DSN' => $target['dsn'], 'DB_PARAMS' => $target['params'],
                ))->connect();
            });
            $this->assertSame('Unsupported or empty KES database_mode returned by server', $error->getMessage());
        } finally {
            $this->restoreGlobalMode($previous);
        }
    }

    private function withDirectDriver(array $config, $assertions)
    {
        $previous = \C('DB_KDB_MODE');
        \C('DB_KDB_MODE', $this->differentMode());
        try {
            $driver = new Kingbase($config);
            $assertions($driver);
        } finally {
            if (isset($driver)) $driver->close();
            $this->restoreGlobalMode($previous);
        }
    }

    private function assertConnectedMode(Kingbase $driver)
    {
        $pdo = $driver->connect();
        $this->assertSame('kdb', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        $this->assertSame($this->mode(), $driver->getKdbMode());
        $observed = strtolower((string) $pdo->query("SELECT current_setting('database_mode', true)")->fetchColumn());
        $this->assertSame($this->mode(), $observed);
        $this->log('MODE_PRIORITY', array('selected' => $driver->getKdbMode(), 'server' => $observed));
    }

    private function differentMode()
    {
        return $this->mode() === 'mysql' ? 'oracle' : 'mysql';
    }

    private function restoreGlobalMode($previous)
    {
        // 此原框架配置函数不支持设置 null；每个场景仍在独立 PHP 进程执行。
        \C('DB_KDB_MODE', $previous === null ? '' : $previous);
    }

    private function requireKingbase()
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('兼容模式配置优先级是金仓入口的行为，原生库不适用');
        }
    }
}
