<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use KingbaseTestSuite\ThinkPHP32\Core\CoreFixtures;

require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlBatchInsertTest extends ThinkPHP32TestCase
{
    use CoreFixtures;
    use \KingbaseTestSuite\Support\WriteReadbackScenario;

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
        $this->verifyWrittenRows(function () use ($rows) {
            return $this->fixtureModel()->addAll($rows);
        }, function () {
            return $this->stored(null, 'id IN (4,5)');
        }, array(4, 5), array(
            4 => array('name' => $rows[0]['name'], 'age' => $rows[0]['age']),
            5 => array('name' => $rows[1]['name'], 'age' => $rows[1]['age']),
        ), array('age'));
    }
}
