<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\Oracle;

require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/oracle/OracleCaseSupport.php';

/** 区分框架组装 UNION ALL 与执行手写的 UNION ALL。 */
class OracleUnionBuilderTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    public function testUnionAllIncludesBothQueries()
    {
        // 只提供第二段 SELECT；完整的 UNION ALL 必须由 Model 自己组装。
        $table = $this->context()->quoteIdentifier($this->table);
        $other = 'SELECT "ID","NAME" FROM ' . $table . ' WHERE "ID"=3';
        $query = $this->modeTable($this->table)->field('ID,NAME')
            ->where(array('id' => 1))->union($other, true);
        $rows = $this->rowsCall('framework_union_all', function () use ($query) {
            return $query->select();
        });
        $sql = $this->context()->getLastSql();
        $ids = $this->ids($rows);
        sort($ids);
        $this->log('union_builder_result', array('sql' => $sql, 'ids' => $ids));
        $this->assertSame(array(true, array(1, 3)),
            array((bool) preg_match('/\bUNION\s+ALL\b/i', $sql), $ids),
            '框架实际执行的 SQL 应包含 UNION ALL，且返回两段查询各自的记录。');
    }
}
