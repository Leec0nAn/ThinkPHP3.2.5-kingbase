<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

class StatementGenerationTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\StatementGenerationFixture;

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
}
