<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

class SqlServerWriteOptionsTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\StatementGenerationFixture;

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
}
