<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use PDO;

/** 检查批量绑定 NULL 时占位符和实际存值。 */
class BatchNullBindingTest extends ThinkPHP32TestCase
{
    // Issue #17：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认。
    // 关联 #3：验证 MySQL、Oracle 批量新增中显式绑定 NULL、普通 NULL 和未绑定文本的实际存值。
    public function testBatchInsertPreservesExplicitNullBindings()
    {
        if (!in_array($this->mode(), array('mysql', 'oracle'), true)) {
            $this->notApplicable('此处覆盖使用 VALUES 绑定的 MySQL、Oracle 模式。');
        }
        $ctx = $this->context();
        $table = $ctx->uniqueName('batch_null');
        $quoted = $ctx->quoteIdentifier($table);
        $id = $ctx->quoteIdentifier('id');
        $memo = $ctx->quoteIdentifier('memo');
        $type = 'oracle' === $this->mode() ? 'VARCHAR2' : 'VARCHAR';
        $ctx->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $quoted
            . ' (' . $id . ' INT PRIMARY KEY, ' . $memo . ' ' . $type . '(50))');

        $model = $ctx->tableQuery($table);
        $written = $model->bind(array(':empty_memo' => null,
            ':typed_memo' => array(null, PDO::PARAM_NULL)))->addAll(array(
            array('id' => 123, 'memo' => ':empty_memo'),
            array('id' => 124, 'memo' => ':typed_memo'),
            array('id' => 125, 'memo' => null),
            array('id' => 126, 'memo' => ':plain_text'),
        ));
        $this->assertTrue(false !== $written, '批量写入不应失败');
        $rows = $ctx->observe('SELECT ' . $id . ', ' . $memo . ' FROM ' . $quoted . ' ORDER BY ' . $id);
        $actual = array();
        foreach ($rows as $row) {
            $row = array_change_key_case($row);
            $actual[(int) $row['id']] = $row['memo'];
        }
        $this->assertSame(array(123 => null, 124 => null, 125 => null, 126 => ':plain_text'), $actual);
    }
}
