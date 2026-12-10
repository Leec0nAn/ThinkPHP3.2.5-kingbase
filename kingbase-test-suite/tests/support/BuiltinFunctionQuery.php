<?php
namespace KingbaseTestSuite\Support;

/** 通过模型查询执行内置函数，核对单行结果后交给各用例验证类型和值。 */
trait BuiltinFunctionQuery
{
    protected function selectBuiltinFunction($expression, array $bindings, $mysqlFixture = false)
    {
        $context = $this->context();
        $table = $context->uniqueName($mysqlFixture ? 'function' : 'builtin_fn');
        $name = $context->quoteIdentifier($table);
        $this->assertTrue($context->execute('CREATE TABLE ' . $name . ' (id INT PRIMARY KEY)') !== false);
        $context->trackObject('TABLE', $table);
        $this->assertSame(1, (int) $context->execute('INSERT INTO ' . $name . ' VALUES (1)'));

        $query = $context->tableQuery($table)->field(array($expression . ' AS function_value'));
        if ($mysqlFixture) {
            $query = $query->where('id = 1');
        }
        foreach ($bindings as $key => $value) {
            $query->bind($key, $value);
        }
        if ($mysqlFixture) {
            $this->log('MYSQL_BUILTIN_CALL', array('expression' => $expression, 'bindings' => $bindings));
        }
        $rows = $query->select();
        $error = is_array($rows) ? '' : (string) $context->driver()->getError();
        if ($mysqlFixture) {
            $this->log('MYSQL_BUILTIN_RESULT', array('sql' => $context->getLastSql(), 'rows' => $rows, 'error' => $error));
        }
        $context->releaseStatement();
        $this->assertTrue(is_array($rows), '函数调用未返回查询结果：' . $error);
        $this->assertCount(1, $rows);

        if ($mysqlFixture) {
            $row = $rows[0];
            $this->assertTrue(array_key_exists('function_value', $row));
        } else {
            $row = array_change_key_case($rows[0], CASE_LOWER);
            $this->assertTrue(array_key_exists('function_value', $row), '查询应返回函数结果。');
        }

        return $row['function_value'];
    }
}
