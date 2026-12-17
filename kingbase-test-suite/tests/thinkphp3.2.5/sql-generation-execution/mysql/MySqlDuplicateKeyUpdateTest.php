<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;

/** 使用 Model 写入金仓，并通过独立连接核对重复键处理后的数据。 */
class MySqlDuplicateKeyUpdateTest extends ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\ThinkPHP32MySqlWriteAssertions;

    public function testSingleDuplicateUpdatesOnlySelectedFields()
    {
        $table = $this->createFixture();
        $context = $this->context();
        $input = array('id' => 1, 'label' => 'updated', 'note' => 'must-not-overwrite');
        $this->log('DUPLICATE_INPUT', array('api' => 'Model::add()', 'data' => $input, 'duplicate_fields' => 'label'));

        $result = $context->tableQuery($table)->add($input, array(), 'label');
        $this->assertDuplicateStatement($result);
        $this->assertSame(array(array('id' => 1, 'label' => 'updated', 'note' => 'original-note')), $this->stored($table));
    }

    public function testBatchDuplicateUpdatesOnlySelectedFieldsAndInsertsNewRow()
    {
        $table = $this->createFixture();
        $context = $this->context();
        $inputs = array(
            array('id' => 1, 'label' => 'batch-updated', 'note' => 'must-not-overwrite'),
            array('id' => 2, 'label' => 'new-row', 'note' => 'new-note'),
        );
        $duplicateFields = array('label');
        $this->log('DUPLICATE_INPUT', array('api' => 'Model::addAll()', 'data' => $inputs, 'duplicate_fields' => $duplicateFields));

        $result = $context->tableQuery($table)->addAll($inputs, array(), $duplicateFields);
        $this->assertDuplicateStatement($result);
        $this->assertSame(array(
            array('id' => 1, 'label' => 'batch-updated', 'note' => 'original-note'),
            array('id' => 2, 'label' => 'new-row', 'note' => 'new-note'),
        ), $this->stored($table));
    }

    public function testDuplicateUpdatePreservesManualBinding()
    {
        $table = $this->createFixture();
        $context = $this->context();
        $model = $context->tableQuery($table);
        $result = $model->bind(':label_3', 'manual')->add(array(
            'label' => ':label_3', 'note' => 'new-note', 'id' => 2,
        ), array(), array('label' => 'updated'));
        $this->assertDuplicateStatement($result);
        $result = $context->tableQuery($table)->bind(':label_3', 'ignored')->add(array(
            'label' => ':label_3', 'note' => 'ignored-note', 'id' => 1,
        ), array(), array('label' => 'updated'));
        $this->assertDuplicateStatement($result);
        $this->assertSame(array(
            array('id' => 1, 'label' => 'updated', 'note' => 'original-note'),
            array('id' => 2, 'label' => 'manual', 'note' => 'new-note'),
        ), $this->stored($table));
    }

    private function createFixture()
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('本用例仅验证金仓 MySQL 兼容模式。');
        }
        $context = $this->context();
        $table = $context->uniqueName('duplicate_update');
        $quoted = $context->quoteIdentifier($table);
        $ddl = 'CREATE TABLE ' . $quoted . ' (`id` INT PRIMARY KEY, `label` VARCHAR(40) NOT NULL, `note` VARCHAR(40) NOT NULL)';
        $this->log('FIXTURE_SQL', $ddl);
        $observer = $context->observerPDO();
        $context->execTrackedDdlOnObserver('TABLE', $table, $ddl);
        $seed = array('id' => 1, 'label' => 'original', 'note' => 'original-note');
        $seedSql = 'INSERT INTO ' . $quoted . ' (`id`,`label`,`note`) VALUES (:id,:label,:note)';
        $this->log('SEED_SQL', array('sql' => $seedSql, 'data' => $seed));
        $statement = $observer->prepare($seedSql);
        try {
            $statement->execute($seed);
        } finally {
            $statement->closeCursor();
        }
        $this->assertSame(array($seed), $this->stored($table));
        return $table;
    }

    private function assertDuplicateStatement($result)
    {
        $sql = $this->captureSuccessfulWriteSql('DUPLICATE_EXECUTE', $result, '重复键更新不应返回执行失败');
        // 不将新增接口返回的编号当成影响行数；只以独立连接查回的数据判断写入结果。
        $this->assertSame(1, preg_match('/\bON\s+DUPLICATE\s+KEY\s+UPDATE\b/i', $sql), '应当执行重复键更新语句');
    }

    private function stored($table)
    {
        $context = $this->context();
        return $this->observeWriteRowsById('SELECT `id`,`label`,`note` FROM '
            . $context->quoteIdentifier($table) . ' ORDER BY `id`');
    }
}
