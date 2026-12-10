<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\ThinkPHP32TestCase;

/** 只调用实际 Kingbase 驱动类的 DSN 生成方法，不建立数据库连接。 */
class KingbaseDsnGenerationTest extends ThinkPHP32TestCase
{
    public function testMySqlDsnGeneration()
    {
        $this->assertDsnGeneration('mysql', '15421');
    }

    public function testOracleDsnGeneration()
    {
        $this->assertDsnGeneration('oracle', '15422');
    }

    public function testSqlServerDsnGeneration()
    {
        $this->assertDsnGeneration('sqlserver', '15423');
    }

    private function assertDsnGeneration($mode, $port)
    {
        if ((string) $this->backend() !== 'kingbase' || (string) $this->mode() !== $mode) {
            $this->notApplicable('本方法仅验证 KingbaseES ' . $mode . ' 模式的 DSN 生成。');
        }

        Bootstrap::loadFramework(self::FRAMEWORK);
        $class = new \ReflectionClass('Think\\Db\\Driver\\Kingbase');
        // 跳过构造函数，避免自动模式探测和物理连接；parseDsn 本身不依赖实例状态。
        $driver = $class->newInstanceWithoutConstructor();
        $method = $class->getMethod('parseDsn');
        $method->setAccessible(true);
        $this->assertSame('Think\\Db\\Driver\\Kingbase', $method->getDeclaringClass()->getName());

        // 使用无口令的固定输入，直接验证实际驱动读取的标准配置键。
        $config = array('hostname' => '192.0.2.10', 'database' => $mode, 'hostport' => $port);
        $dsn = $method->invoke($driver, $config);
        $expected = 'kdb:host=192.0.2.10;dbname=' . $mode . ';port=' . $port;
        $this->log('DSN_GENERATION', array(
            'mode' => $mode,
            'method' => $class->getName() . '::parseDsn()',
            'source' => $method->getFileName() . ':' . $method->getStartLine(),
            'input' => $config,
            'dsn' => $dsn,
        ));
        $this->assertSame($expected, $dsn, '主机、数据库及显式端口应按实际驱动的格式生成 kdb DSN');

        // 未指定端口时不拼接 port，也不添加会话设置或额外 DSN options。
        unset($config['hostport']);
        $dsn = $method->invoke($driver, $config);
        $this->log('DSN_WITHOUT_PORT', array('mode' => $mode, 'input' => $config, 'dsn' => $dsn));
        $this->assertSame('kdb:host=192.0.2.10;dbname=' . $mode, $dsn);
    }
}
