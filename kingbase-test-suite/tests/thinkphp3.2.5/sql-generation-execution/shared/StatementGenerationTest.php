<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

class StatementGenerationTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    public function testForceIndexFollowsDialect()
    {
        $table = $this->fixture();
        $context = $this->context();
        $plain = $context->tableQuery($table)->where('id = 2')->fetchSql(true)->select();
        $hinted = $context->tableQuery($table)->where('id = 2')
            ->force('idx_lookup')->fetchSql(true)->select();
        $this->log('INDEX_HINT_SQL', array('plain' => $plain, 'hinted' => $hinted));

        $this->assertTrue(is_string($plain) && is_string($hinted));
        $this->assertSame(1, preg_match('/\bWHERE\b.*\bid\s*=\s*2\b/i', $plain));
        if ($this->mode() === 'mysql') {
            $hint = '/\s+FORCE\s+INDEX\s*\(\s*idx_lookup\s*\)\s*/i';
            $this->assertSame(1, preg_match($hint, $hinted));
            $this->assertSame(trim($plain), trim(preg_replace($hint, ' ', $hinted)));
        } else {
            $this->assertSame($plain, $hinted, '非 MySQL 模式不生成 FORCE INDEX。');
        }
    }

    public function testSqlServerUpdateOptions()
    {
        $this->requireSqlsrv();
        $table = $this->fixture();
        $context = $this->context();
        $conditions = 'id IN (1, 2)';
        // 锁选项仅核对生成的原框架 SQL；实际更新只验证排序、行数限制与 WHERE。
        $changes = array('label' => 'modified');
        $affected = $context->tableQuery($table)->where($conditions)->order('id DESC')->limit(1)->save($changes);
        $this->assertSame(2, (int) $affected);
        $expected = array(1 => 'modified', 2 => 'modified', 3 => 'three');
        $this->assertSame($expected, $this->storedLabels($table));

        $sql = $context->tableQuery($table)->where($conditions)->order('id DESC')->limit(1)
            ->lock(true)->comment('update_options')->fetchSql(true)->save(array('label' => 'preview'));
        $this->log('UPDATE_OPTIONS_SQL', $sql);
        $this->assertSqlsrvWriteOptions($sql, 'UPDATE', 'update_options');
        $this->assertSame(1, preg_match("/\\bSET\\s+\\[label\\]\\s*=\\s*'preview'/i", $sql));
        $this->assertSame($expected, $this->storedLabels($table));
    }

    public function testSqlServerDeleteOptions()
    {
        $this->requireSqlsrv();
        $table = $this->fixture();
        $context = $this->context();
        $conditions = 'id IN (1, 2)';
        $sql = $context->tableQuery($table)->where($conditions)->order('id DESC')->limit(1)
            ->lock(true)->comment('delete_options')->fetchSql(true)->delete();
        $this->log('DELETE_OPTIONS_SQL', $sql);
        $this->assertSqlsrvWriteOptions($sql, 'DELETE', 'delete_options');
        $this->assertSame(array(1 => 'one', 2 => 'two', 3 => 'three'), $this->storedLabels($table));

        $affected = $context->tableQuery($table)->where($conditions)->order('id DESC')->limit(1)->delete();
        $this->assertSame(2, (int) $affected);
        $this->assertSame(array(3 => 'three'), $this->storedLabels($table));
    }

    public function testFetchSqlWriteDoesNotExecute()
    {
        $table = $this->fixture();
        $context = $this->context();
        $rawSql = 'UPDATE ' . $context->quoteIdentifier($table) . " SET label = 'raw' WHERE id = 2";
        $this->assertSame($rawSql, $context->driver()->execute($rawSql, true));
        $this->assertSame(array(1 => 'one', 2 => 'two', 3 => 'three'), $this->storedLabels($table));

        $changes = array('label' => "O'Brien");
        $debugSql = $context->tableQuery($table)->where('id = 2')->fetchSql(true)->save($changes);
        $this->log('FETCH_WRITE_SQL', array('driver' => $rawSql, 'model' => $debugSql));
        $this->assertTrue(is_string($debugSql));
        $this->assertSame(1, preg_match('/^\s*UPDATE\b/i', $debugSql));
        $this->assertTrue(strpos($debugSql, "'O''Brien'") !== false, '调试 SQL 中应展开并转义绑定值。');
        $this->assertSame(array(1 => 'one', 2 => 'two', 3 => 'three'), $this->storedLabels($table));

        // 同一 Context 共享 Driver，不重连；预览的参数和目标记录都不能影响下一次实写。
        $saved = $context->tableQuery($table)->where('id = 3')->save(array('label' => "D'Angelo"));
        $this->assertSame(1, (int) $saved, '预览后应能在同一连接正常保存。');
        $this->assertSame(array(1 => 'one', 2 => 'two', 3 => "D'Angelo"), $this->storedLabels($table));
    }

    private function requireSqlsrv()
    {
        if ($this->mode() !== 'sqlserver') {
            $this->notApplicable('本场景验证 SQL Server 写入语句的选项。');
        }
    }

    private function assertSqlsrvWriteOptions($sql, $verb, $comment)
    {
        $this->assertTrue(is_string($sql));
        $this->assertSame(1, preg_match('/^\s*' . $verb . '\b/i', $sql));
        $this->assertSame(1, preg_match('/\bWHERE\b.*\bid\s+IN\s*\(1,\s*2\)/i', $sql));
        $this->assertSame(0, preg_match('/\b(?:ORDER\s+BY|LIMIT|TOP|OFFSET|FETCH\s+NEXT)\b/i', $sql));
        $this->assertSame(1, preg_match('/\bFOR\s+UPDATE\s+\/\*\s*' . $comment . '\s*\*\/\s*$/i', $sql));
    }

    private function fixture()
    {
        $context = $this->context();
        $table = $context->uniqueName('sql_options');
        $ident = $context->quoteIdentifier($table);
        $this->assertTrue($context->execute('CREATE TABLE ' . $ident . ' (id INT PRIMARY KEY, label VARCHAR(40))') !== false);
        $context->trackObject('TABLE', $table);
        foreach (array(1 => 'one', 2 => 'two', 3 => 'three') as $id => $label) {
            $this->assertSame(1, (int) $context->execute('INSERT INTO ' . $ident . " (id, label) VALUES ($id, '$label')"));
        }
        return $table;
    }

    private function storedLabels($table)
    {
        $context = $this->context();
        $rows = $context->observe('SELECT id, label FROM ' . $context->quoteIdentifier($table) . ' ORDER BY id');
        $values = array();
        foreach ($rows as $row) {
            list($id, $label) = array_values($row);
            $values[(int) $id] = $label;
        }
        return $values;
    }
}
