<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;

use KingbaseTestSuite\Support\BuiltinFunctionQuery;

/** MySQL 模式的内置函数，每种调用方式独立执行。 */
class MySqlBuiltinFunctionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use BuiltinFunctionQuery;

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
        $actual = $this->selectBuiltinFunction($expression, $bindings, true);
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
