<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

/** 会在多个模式下运行的事务回归用例。 */
class TransactionControlTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\TransactionWriteScenario;

    public function testCommitTransaction()
    {
        $this->verifyTransactionWrite(true);
    }

    public function testRollbackTransaction()
    {
        $this->verifyTransactionWrite(false);
    }

    public function testNestedTransactionOuterRollback()
    {
        $this->assertNestedTransaction(false);
    }

    public function testNestedTransactionOuterCommit()
    {
        $this->assertNestedTransaction(true);
    }

    private function assertNestedTransaction($commitOuter)
    {
        $context = $this->context();
        $table = $this->fixture();
        $driver = $context->driver();
        $this->assertSame(null, $driver->startTrans());
        try {
            $this->assertSame(1, (int) $context->tableQuery($table)->where('id = 99')
                ->save(array('label' => 'outer')));
            // 原 Model::startTrans() 会先提交；嵌套语义由公开的 Driver 接口提供。
            $this->assertSame(null, $driver->startTrans());
            $this->assertTrue($context->tableQuery($table)->add(array('id' => 100, 'label' => 'inner')) !== false);
            $this->assertTrue($driver->commit(), '内层提交应只结束一个逻辑层级。');

            $rows = $context->tableQuery($table)->field('id,label')->order('id ASC')->select();
            $this->assertSame(array(99 => 'outer', 100 => 'inner'), $this->labelsById($rows));

            // 等外层结束才用独立连接读，避免以锁等待或默认隔离级别判断内层提交。
            $this->assertTrue($commitOuter ? $driver->commit() : $driver->rollback());
        } finally {
            $driver->rollback();
        }

        $rows = $context->observe('SELECT id,label FROM ' . $context->quoteIdentifier($table) . ' ORDER BY id');
        $expected = $commitOuter ? array(99 => 'outer', 100 => 'inner') : array(99 => 'existing');
        $this->assertSame($expected, $this->labelsById($rows));
    }
}
