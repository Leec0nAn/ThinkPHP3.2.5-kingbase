<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;

/** MySQL 模式的内置函数，每种调用方式独立执行。 */
class MysqlBuiltinFunctionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    public function testFindInSetLiteral()
    {
        $this->assertFunctionResult("FIND_IN_SET('blue','red,blue')", 2);
    }

    public function testFindInSetBound()
    {
        $this->assertFunctionResult("FIND_IN_SET(:value,'red,blue')", 2, array(':value' => 'blue'));
    }

    public function testJsonSetLiteral()
    {
        $this->assertFunctionResult("JSON_SET(CAST('{\"value\":0}' AS JSON),'$.value','blue')", array('value' => 'blue'));
    }

    public function testJsonSetBound()
    {
        $this->assertFunctionResult("JSON_SET(CAST('{\"value\":0}' AS JSON),'$.value',:value)",
            array('value' => 'blue'), array(':value' => 'blue'));
    }

    public function testJsonInsertBound()
    {
        $this->assertFunctionResult("JSON_INSERT(CAST('{\"city\":\"beijing\"}' AS JSON),'$.value',:value)",
            array('city' => 'beijing', 'value' => 'blue'), array(':value' => 'blue'));
    }

    public function testJsonReplaceLiteral()
    {
        $this->assertFunctionResult("JSON_REPLACE(CAST('{\"value\":0}' AS JSON),'$.value','blue')", array('value' => 'blue'));
    }

    public function testJsonReplaceBound()
    {
        $this->assertFunctionResult("JSON_REPLACE(CAST('{\"value\":0}' AS JSON),'$.value',:value)",
            array('value' => 'blue'), array(':value' => 'blue'));
    }

    public function testJsonObjectLiteral()
    {
        $this->assertFunctionResult("JSON_OBJECT('value','blue')", array('value' => 'blue'));
    }

    public function testJsonObjectBound()
    {
        $this->assertFunctionResult("JSON_OBJECT('value',:value)", array('value' => 'blue'), array(':value' => 'blue'));
    }

    public function testConcatWsLiteral()
    {
        $this->assertFunctionResult("CONCAT_WS('|','prefix','blue')", 'prefix|blue');
    }

    public function testConcatWsBound()
    {
        $this->assertFunctionResult("CONCAT_WS('|','prefix',:value)", 'prefix|blue', array(':value' => 'blue'));
    }

    public function testJsonArrayLiteral()
    {
        $this->assertFunctionResult("JSON_ARRAY('blue')", array('blue'));
    }

    public function testJsonArrayBound()
    {
        $this->assertFunctionResult('JSON_ARRAY(:value)', array('blue'), array(':value' => 'blue'));
    }

    public function testConcatLiteral()
    {
        $this->assertFunctionResult("CONCAT('prefix-','blue')", 'prefix-blue');
    }

    public function testConcatBound()
    {
        $this->assertFunctionResult("CONCAT('prefix-',:value)", 'prefix-blue', array(':value' => 'blue'));
    }

    private function assertFunctionResult($expression, $expected, array $bindings = array())
    {
        if ($this->mode() !== 'mysql') {
            $this->notApplicable('本组函数使用 MySQL 语法。');
        }
        $context = $this->context();
        $table = $context->uniqueName('function');
        $name = $context->quoteIdentifier($table);
        $this->assertTrue($context->execute('CREATE TABLE ' . $name . ' (id INT PRIMARY KEY)') !== false);
        $context->trackObject('TABLE', $table);
        $this->assertSame(1, (int) $context->execute('INSERT INTO ' . $name . ' VALUES (1)'));

        $query = $context->tableQuery($table)->field(array($expression . ' AS function_value'))->where('id = 1');
        foreach ($bindings as $key => $value) {
            $query->bind($key, $value);
        }
        $this->log('MYSQL_BUILTIN_CALL', array('expression' => $expression, 'bindings' => $bindings));
        $rows = $query->select();
        $error = is_array($rows) ? '' : (string) $context->driver()->getError();
        $this->log('MYSQL_BUILTIN_RESULT', array('sql' => $context->getLastSql(), 'rows' => $rows, 'error' => $error));
        $context->releaseStatement();
        $this->assertTrue(is_array($rows), '函数调用未返回查询结果：' . $error);
        $this->assertCount(1, $rows);
        $this->assertTrue(array_key_exists('function_value', $rows[0]));
        $actual = $rows[0]['function_value'];
        if (is_array($expected)) {
            $this->assertTrue(is_string($actual), 'JSON 函数应返回 JSON 文本。');
            $actual = json_decode($actual, true);
            $this->assertTrue(is_array($actual), '返回的 JSON 文本应可解析。');
            // JSON 对象的键顺序不影响值；数组仍按原顺序比较。
            if (array_keys($expected) !== range(0, count($expected) - 1)) {
                ksort($expected);
                ksort($actual);
            }
        } elseif (is_int($expected)) {
            $this->assertTrue(is_int($actual) || (is_string($actual) && ctype_digit($actual)));
            $actual = (int) $actual;
        }
        $this->assertSame($expected, $actual);
    }
}
