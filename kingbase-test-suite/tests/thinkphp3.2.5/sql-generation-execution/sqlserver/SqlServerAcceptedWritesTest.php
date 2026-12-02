<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

use KingbaseTestSuite\ThinkPHP32\CoreModes\SqlServer\SqlServerCoreTest;

require_once __DIR__ . '/SqlServerCoreTest.php';

class SqlServerAcceptedWritesTest extends SqlServerCoreTest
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
        $this->modeTable($this->table)->addAll($rows);

        $stored = $this->modeStored($this->table);
        $this->assertSame(array(1, 2, 3, 4, 5), $this->ids($stored));
        foreach ($rows as $index => $input) {
            $this->assertSame($input['name'], $stored[$index + 3]['name']);
            $this->assertSame($input['age'], (int) $stored[$index + 3]['age']);
        }
    }

    public function testExplicitKeyWriteValues()
    {
        $this->modeTable($this->table)->add(array('id' => 42, 'name' => 'explicit-key'));

        $stored = $this->modeStored($this->table);
        $this->assertSame(array(1, 2, 3, 42), $this->ids($stored));
        $this->assertSame('explicit-key', $stored[3]['name']);
    }
}
