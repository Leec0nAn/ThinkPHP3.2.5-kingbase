<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;

use KingbaseTestSuite\Support\BuiltinFunctionQuery;

/** Oracle 与 SQL Server 兼容模式中的内置函数调用。 */
class OracleAndSqlServerBuiltinFunctionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use BuiltinFunctionQuery;

    public function testConcatLiteral()
    {
        $this->assertFunctionResult("CONCAT('prefix-','blue')", 'prefix-blue');
    }

    public function testConcatBound()
    {
        $this->assertFunctionResult("CONCAT('prefix-',:value)", 'prefix-blue', array(':value' => 'blue'));
    }

    public function testJsonArrayLiteral()
    {
        $this->requireOracle();
        $this->assertFunctionResult("JSON_ARRAY('blue')", array('blue'));
    }

    public function testJsonArrayBound()
    {
        $this->requireOracle();
        $this->assertFunctionResult('JSON_ARRAY(:value)', array('blue'), array(':value' => 'blue'));
    }

    public function testConcatWsLiteral()
    {
        $this->assertFunctionResult("CONCAT_WS('|','prefix','blue')", 'prefix|blue');
    }

    public function testConcatWsBound()
    {
        $this->requireOracle();
        $this->assertFunctionResult("CONCAT_WS('|','prefix',:value)", 'prefix|blue', array(':value' => 'blue'));
    }

    public function testOracleNvl()
    {
        $this->requireOracle();
        $this->assertFunctionResult("NVL(CAST(NULL AS VARCHAR2(16)), 'fallback')", 'fallback');
    }

    public function testOracleDecode()
    {
        $this->requireOracle();
        $this->assertFunctionResult("DECODE(2,1,'first',2,'second','other')", 'second');
    }

    public function testOracleToChar()
    {
        $this->requireOracle();
        $this->assertFunctionResult("TO_CHAR(DATE '2024-02-29','DD/MM/YYYY')", '29/02/2024');
    }

    public function testOracleAddMonths()
    {
        $this->requireOracle();
        $this->assertFunctionResult("ADD_MONTHS(DATE '2024-01-31',1)", '2024-02-29', array(), 'date');
    }

    public function testSqlServerIsNull()
    {
        $this->requireSqlServer();
        $this->assertFunctionResult("ISNULL(CAST(NULL AS NVARCHAR(16)),N'fallback')", 'fallback');
    }

    public function testSqlServerLen()
    {
        $this->requireSqlServer();
        $this->assertFunctionResult("LEN(N'kingbase  ')", 8, array(), 'integer');
    }

    public function testSqlServerDateAdd()
    {
        $this->requireSqlServer();
        $this->assertFunctionResult("DATEADD(day,1,CAST('20240228' AS date))", '2024-02-29', array(), 'date');
    }

    public function testSqlServerDateDiff()
    {
        $this->requireSqlServer();
        $this->assertFunctionResult("DATEDIFF(day,CAST('20240228' AS date),CAST('20240301' AS date))", 2, array(), 'integer');
    }

    private function requireOracle()
    {
        if ($this->mode() !== 'oracle') {
            $this->notApplicable('本用例验证 Oracle 兼容模式的函数调用。');
        }
    }

    private function requireSqlServer()
    {
        if ($this->mode() !== 'sqlserver') {
            $this->notApplicable('本用例验证 SQL Server 兼容模式的函数调用。');
        }
    }

    private function assertFunctionResult($expression, $expected, array $bindings = array(), $kind = 'scalar')
    {
        $actual = $this->selectBuiltinFunction($expression, $bindings);
        if (is_array($expected)) {
            $this->assertTrue(is_string($actual), 'JSON_ARRAY 应返回 JSON 文本。');
            $actual = json_decode($actual);
        }
        if ($kind === 'date') {
            // 日期本身比对；允许驱动附带午夜时间，不用其他数据库函数格式化实际值。
            $this->assertTrue(is_string($actual) && preg_match('/\A\d{4}-\d{2}-\d{2}(?:[ T]00:00:00(?:\.0+)?)?\z/', $actual) === 1,
                '应返回日期或带午夜时间的日期，实际值：' . var_export($actual, true));
            $actual = substr($actual, 0, 10);
        }
        if ($kind === 'integer') {
            $this->assertTrue(is_int($actual) || is_string($actual), '应返回整数结果。');
            $this->assertSame((string) $expected, (string) $actual);
            return;
        }
        $this->assertSame($expected, $actual);
    }
}
