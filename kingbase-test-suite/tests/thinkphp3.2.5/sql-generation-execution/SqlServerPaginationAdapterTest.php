<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class SqlServerPaginationAdapterTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    protected function fixture()
    {
        $context = $this->context();
        $table = $context->uniqueName('page');
        $context->executeTrackedDdl('TABLE', $table,
            'CREATE TABLE ' . $context->quoteIdentifier($table) . ' (id INT PRIMARY KEY, label VARCHAR(30))');
        for ($id = 1; $id <= 5; $id++) $context->tableQuery($table)->add(array('id' => $id, 'label' => 'row-' . $id));
        return $table;
    }

    protected function pageRows($table, $ordered)
    {
        $context = $this->context();
        $query = $context->tableQuery($table);
        if ($ordered) $query->order('id asc');
        $rows = $query->page(2, 2)->select();
        if (is_object($rows) && method_exists($rows, 'toArray')) $rows = $rows->toArray();
        $this->log('pagination_sql', array('ordered' => $ordered, 'sql' => $context->getLastSql(), 'rows' => $rows));
        return $rows;
    }

    public function testPaginationWithOrder()
    {
        $table = $this->fixture();
        $rows = $this->pageRows($table, true);
        $this->assertCount(2, $rows);
        $this->assertEquals(3, $rows[0]['id']);
        $this->assertEquals(4, $rows[1]['id']);
    }

    public function testPaginationWithoutOrder()
    {
        $table = $this->fixture();
        $rows = $this->pageRows($table, false);
        $this->assertCount(2, $rows);
        $this->assertFalse((string) $rows[0]['id'] === (string) $rows[1]['id'], 'A page must not repeat the same record');
        foreach ($rows as $row) $this->assertTrue((int) $row['id'] >= 1 && (int) $row['id'] <= 5);
    }

    public function testPaginationWithOrderExpression()
    {
        $context = $this->context();
        $table = $this->fixture();
        $order = 'CASE WHEN id IN (1, 4) THEN 0 ELSE 1 END ASC, id DESC';
        $rows = $context->tableQuery($table)->order($order)->page(2, 2)->select();
        $sql = $context->getLastSql();

        $this->assertSame(1, preg_match('/\bROW_NUMBER\(\)\s+OVER\s*\(\s*ORDER\s+BY\s+'
            . preg_quote($order, '/') . '\s*\)/i', $sql),
            '分页窗口须保留完整的排序表达式和第二排序项。');
        $this->assertCount(2, $rows);
        $ids = array_map('intval', array_column($rows, 'id'));
        sort($ids);
        // ROW_NUMBER 选出正确页；外层未指定 ORDER BY，不断言该页的返回顺序。
        $this->assertSame(array(3, 5), $ids);
    }
}
