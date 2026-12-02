<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use KingbaseTestSuite\ThinkPHP32\Core\CoreFixtures;

require_once dirname(dirname(__DIR__)) . '/support/thinkphp3.2.5/CoreFixtures.php';

class MysqlAcceptedWritesTest extends ThinkPHP32TestCase
{
    use CoreFixtures;

    protected function setUp()
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证金仓 MySQL 兼容模式。');
        }
        $this->table = $this->coreTable('batch_write');
    }

    public function testBatchWriteValues()
    {
        $rows = array(
            array('id' => 4, 'name' => 'batch-a', 'age' => 24),
            array('id' => 5, 'name' => 'batch-b', 'age' => 25),
        );
        $this->fixtureModel()->addAll($rows);

        $stored = $this->stored(null, 'id IN (4,5)');
        $this->assertSame(array(4, 5), $this->coreIds($stored));
        foreach ($rows as $index => $input) {
            $this->assertSame($input['name'], $stored[$index]['name']);
            $this->assertSame($input['age'], (int) $stored[$index]['age']);
        }
    }
}
