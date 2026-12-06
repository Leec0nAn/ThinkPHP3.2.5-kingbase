<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;

/** 验证 MySQL 模式下单行和批量替换写入。 */
class MysqlReplaceWriteTest extends ThinkPHP32TestCase
{
    public function testSingleAndBatchReplaceWrites()
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证金仓 MySQL 兼容模式。');
        }

        $context = $this->context();
        $table = $context->uniqueName('replace_write');
        $quoted = $context->quoteIdentifier($table);
        $observer = $context->observerPDO();
        $observer->exec("CREATE TABLE " . $quoted . " (`id` INT PRIMARY KEY, `label` VARCHAR(40) NOT NULL, `note` VARCHAR(40) NOT NULL DEFAULT 'new-default')");
        $context->trackObject('TABLE', $table);
        $observer->exec("INSERT INTO " . $quoted . " (`id`, `label`, `note`) VALUES (1, 'before-one', 'previous-one'), (2, 'before-two', 'previous-two')");

        $result = $context->tableQuery($table)->add(array('id' => 1, 'label' => 'single-write'), array(), true);
        $this->assertReplaceExecuted('Model::add()', $result);
        $single = array('id' => 1, 'label' => 'single-write', 'note' => 'new-default');
        $this->assertSame(array(
            $single,
            array('id' => 2, 'label' => 'before-two', 'note' => 'previous-two'),
        ), $this->storedRows($quoted), '单行替换应重置未传入的字段，不影响其他记录');

        $result = $context->tableQuery($table)->addAll(array(
            array('id' => 2, 'label' => 'batch-replace'),
            array('id' => 3, 'label' => 'batch-insert'),
        ), array(), true);
        $this->assertReplaceExecuted('Model::addAll()', $result);
        $this->assertSame(array(
            $single,
            array('id' => 2, 'label' => 'batch-replace', 'note' => 'new-default'),
            array('id' => 3, 'label' => 'batch-insert', 'note' => 'new-default'),
        ), $this->storedRows($quoted), '批量写入应替换重复主键记录，并插入新主键记录');
    }

    private function assertReplaceExecuted($api, $result)
    {
        $context = $this->context();
        $sql = $context->getLastSql();
        $this->log('REPLACE_EXECUTE', array('api' => $api, 'sql' => $sql, 'returned' => $result));
        $context->releaseStatement();
        $this->assertTrue($result !== false, $api . ' 替换写入不应失败');
        $this->assertSame(1, preg_match('/^\s*REPLACE\s+INTO\b/i', $sql), $api . ' 应生成 REPLACE INTO');
    }

    private function storedRows($quoted)
    {
        $rows = $this->context()->observe('SELECT `id`, `label`, `note` FROM ' . $quoted . ' ORDER BY `id`');
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
        }
        unset($row);
        return $rows;
    }
}
