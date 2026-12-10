<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/package-fixtures/thinkphp3.2.5/ConnectionLifecycleFixture29755d00.php';

/** 独立适配专项；共用夹具不含可执行测试方法。 */
class ConnectionLifecycleTest extends ConnectionLifecycleFixture29755d00
{
    use \KingbaseTestSuite\Support\ConnectionLifecycleScenarios;

    public function testConnectDatabase()
    {
        $this->verifyPhysicalDatabaseConnection();
    }

    public function testReconnectAfterClose()
    {
        // 原框架关闭活动连接时可保留连接池；关闭后的实际操作仍须可用。
        $this->verifyReopenAfterClose(true);
    }

    public function testReconnectRejectsMismatchedServerMode()
    {
        $this->verifyReconnectRejectsDifferentMode(function ($connection) {
            return $connection->getKdbMode();
        }, '同一驱动在关闭后建立新连接时必须再次校验兼容模式');
    }
}
