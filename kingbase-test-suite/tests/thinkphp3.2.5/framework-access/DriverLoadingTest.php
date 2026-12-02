<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class DriverLoadingTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    public function testLoadKingbaseDriver()
    {
        $context = $this->context();
        $driver = $context->driver();
        $class = get_class($driver);
        $reflection = new \ReflectionClass($driver);
        $this->assertTrue(is_file($reflection->getFileName()), 'Driver class must have a real source file');
        if ($context->backend() === 'kingbase') {
            $this->assertTrue(strpos($class, 'Kingbase') !== false, 'Kingbase configuration must load a Kingbase class');
            $this->assertSame('kdb', $context->rawPDO()->getAttribute(\PDO::ATTR_DRIVER_NAME));
        } else {
            $this->assertFalse(strpos($class, 'Kingbase') !== false, 'Native configuration must not be replaced by Kingbase classes');
            $expected = array('mysql' => 'mysql', 'oracle' => 'oci', 'sqlserver' => 'sqlsrv');
            $this->assertSame($expected[$context->mode()], $context->rawPDO()->getAttribute(\PDO::ATTR_DRIVER_NAME));
        }
        $this->log('driver_loaded', array('framework' => 'thinkphp3.2.5', 'backend' => $context->backend(), 'mode' => $context->mode(), 'class' => $class, 'source' => $reflection->getFileName()));
    }
}
