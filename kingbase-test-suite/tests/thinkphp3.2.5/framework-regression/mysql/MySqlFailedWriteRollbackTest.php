<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

class MySqlFailedWriteRollbackTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\TransactionWriteScenario;

    public function testMySqlFailedWriteRollback()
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
}
