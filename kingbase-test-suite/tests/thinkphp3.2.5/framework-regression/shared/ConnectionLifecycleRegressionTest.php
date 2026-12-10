<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;
use KingbaseTestSuite\ThinkPHP32\AdapterPoints\ConnectionLifecycleFixture29755d00;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/ConnectionLifecycleFixture29755d00.php';

/** 独立原框架功能回归；共用夹具不含可执行测试方法。 */
class ConnectionLifecycleRegressionTest extends ConnectionLifecycleFixture29755d00
{
    use \KingbaseTestSuite\Support\ConnectionLifecycleScenarios;

    public function testReuseConnection()
    {
        $context = $this->context();
        $readCurrent = function () use ($context) { return $context->rawPDO(); };
        $this->verifyConnectionReuse($context, $readCurrent, $readCurrent);
    }
}
