<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class TransactionControlTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    protected function fixture()
    {
        $context = $this->context();
        $table = $context->uniqueName('transaction');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (' . $context->quoteIdentifier('id') . ' INT PRIMARY KEY, ' . $context->quoteIdentifier('label') . ' VARCHAR(40))');
        $context->trackObject('TABLE', $table);
        $context->tableQuery($table)->add(array('id' => 99, 'label' => 'existing'));
        return $table;
    }

    public function testCommitTransaction()
    {
        $context = $this->context();
        $table = $this->fixture();
        $context->connection()->startTrans();
        $context->tableQuery($table)->add(array('id' => 1, 'label' => 'committed'));
        $context->connection()->commit();
        $rows = $context->observe('SELECT ' . $context->quoteIdentifier('id') . ',' . $context->quoteIdentifier('label') . ' FROM ' . $context->quoteIdentifier($table) . ' WHERE ' . $context->quoteIdentifier('id') . '=1');
        $this->assertCount(1, $rows);
        $values = array_values($rows[0]);
        $this->assertEquals(1, $values[0]);
        $this->assertSame('committed', $values[1]);
    }

    public function testRollbackTransaction()
    {
        $context = $this->context();
        $table = $this->fixture();
        $context->connection()->startTrans();
        $context->tableQuery($table)->add(array('id' => 2, 'label' => 'rolled_back'));
        $context->connection()->rollback();
        $rows = $context->observe('SELECT ' . $context->quoteIdentifier('id') . ',' . $context->quoteIdentifier('label') . ' FROM ' . $context->quoteIdentifier($table) . ' ORDER BY ' . $context->quoteIdentifier('id'));
        $this->assertCount(1, $rows);
        $values = array_values($rows[0]);
        $this->assertEquals(99, $values[0]);
        $this->assertSame('existing', $values[1]);
    }

    public function testMysqlFailedWriteRollback()
    {
        if ($this->mode() !== 'mysql') {
            $this->notApplicable('只验证 MySQL 模式下写入失败后的事务回滚');
        }

        $context = $this->context();
        $table = $this->fixture();
        $driver = $context->driver();
        $this->assertSame(null, $driver->startTrans());
        $duplicateError = '';

        try {
            $this->assertTrue($context->tableQuery($table)->add(array('id' => 2, 'label' => 'pending')) !== false);
            $pending = $context->tableQuery($table)->where(array('id' => 2))->getField('label');
            $this->assertSame('pending', $pending, '回滚前，事务连接应能读取本次新增。');

            $query = $context->tableQuery($table);
            try {
                if (false === $query->add(array('id' => 99, 'label' => 'duplicate'))) {
                    $duplicateError = (string) $query->getDbError();
                }
            } catch (\Think\Exception $exception) {
                $duplicateError = $exception->getMessage();
            }
        } finally {
            $this->assertTrue($driver->rollback(), '写入失败后应能回滚事务。');
        }

        $this->assertSame(1, preg_match('/\b(?:23505|1062)\b|duplicate\s+(?:key|entry)|重复键/ui', $duplicateError),
            '第二次新增应因主键重复而失败：' . $duplicateError);
        $rows = $context->observe('SELECT id,label FROM ' . $context->quoteIdentifier($table) . ' ORDER BY id');
        $this->assertSame(array(99 => 'existing'), $this->labelsById($rows));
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

    private function labelsById(array $rows)
    {
        $labels = array();
        foreach ($rows as $row) {
            $row = array_change_key_case($row, CASE_LOWER);
            $labels[(int) $row['id']] = $row['label'];
        }
        return $labels;
    }
}
