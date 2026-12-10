<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

use KingbaseTestSuite\ThinkPHP32\CoreModes\SqlServer\SqlServerCoreTest;

require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/thinkphp3.2.5/framework-regression/sqlserver/SqlServerCoreTest.php';

class SqlServerBatchAndExplicitKeyInsertTest extends SqlServerCoreTest
{
    protected function setUp()
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本组用例验证金仓 SQL Server 兼容模式。');
        }
        parent::setUp();
    }

    public function testBatchWriteValues()
    {
        $rows = array(
            array('id' => 4, 'name' => 'batch-a', 'age' => 24),
            array('id' => 5, 'name' => 'batch-b', 'age' => 25),
        );
        $this->verifyModeWrittenRows($this->table, function () use ($rows) {
            return $this->modeTable($this->table)->addAll($rows);
        }, array(1, 2, 3, 4, 5), array(
            4 => array('name' => $rows[0]['name'], 'age' => $rows[0]['age']),
            5 => array('name' => $rows[1]['name'], 'age' => $rows[1]['age']),
        ), array('age'));
    }

    public function testExplicitKeyWriteValues()
    {
        $this->verifyModeWrittenRows($this->table, function () {
            return $this->modeTable($this->table)->add(array('id' => 123, 'name' => 'explicit-key'));
        }, array(1, 2, 3, 123), array(123 => array('name' => 'explicit-key')));
    }
}
