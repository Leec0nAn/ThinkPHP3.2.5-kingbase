<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use PDO;
use ReflectionProperty;

class KingbaseEntrySelectionTest extends ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\ThinkPHP32ModeProbe;

    public function testResolvesModeSpecificComponent()
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证 KingbaseES 模式方言装载。');
        }

        $expected = array(
            'mysql' => 'Think\\Db\\Driver\\Kingbase\\Mysql',
            'oracle' => 'Think\\Db\\Driver\\Kingbase\\Oracle',
            'sqlserver' => 'Think\\Db\\Driver\\Kingbase\\Sqlsrv',
        );

        foreach (array('auto', $this->mode()) as $configuredMode) {
            // Context 经 Think\Db::getInstance() 装载应用配置的驱动，不直接实例化方言。
            $context = $this->context()->newContext(array(
                'type' => 'kingbase',
                'kdb_mode' => $configuredMode,
            ));
            try {
                $driver = $context->driver();
                $pdo = $context->rawPDO();
                $this->assertSame('Think\\Db\\Driver\\Kingbase', get_class($driver));
                $this->assertSame('kdb', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
                $this->assertSame($this->mode(), $driver->getKdbMode());
                $this->assertSame($this->mode(), strtolower((string) $this->queryDatabaseMode($context)));
                $dialect = new ReflectionProperty($driver, 'dialect');
                $dialect->setAccessible(true);
                $actual = $dialect->getValue($driver);
                $this->assertTrue(is_object($actual), '统一驱动必须装载实际方言。');
                $this->assertSame($expected[$this->mode()], get_class($actual));
                $this->assertSame($this->mode(), $actual->getMode());
            } finally {
                $context->close();
            }
        }
    }
}
