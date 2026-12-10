<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/ProgramFixtures.php';

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class SqlServerJsonFunctionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testSqlServerJsonFunctions()
    {
        $this->programRequireMode('sqlserver');
        $this->runRoutineCases('review',array('review-json-modify-query','review-json-modify-literal-update'));
    }

    public function testJsonModifyLiteral()
    {
        $rows = $this->queryJson("SELECT JSON_MODIFY(N'{\"city\":\"beijing\",\"keep\":9}','$.city',N'shanghai') AS [changed]");
        $this->assertCount(1, $rows);
        $this->assertJsonObject(array('city' => 'shanghai', 'keep' => 9), reset($rows[0]));
    }

    public function testJsonModifyLiteralUpdate()
    {
        $this->programRequireMode('sqlserver');
        $context = $this->context();
        $table = $this->jsonTable();
        $affected = $context->execute('UPDATE ' . $table
            . " SET [payload] = JSON_MODIFY([payload],'$.city',N'shanghai') WHERE [id] = 1");
        $this->assertSame(1, (int) $affected, (string) $context->driver()->getError());

        // 直接读取存值并用 PHP 检查，仅依赖本用例被测的 JSON_MODIFY。
        $rows = $context->observe('SELECT [id],[payload] FROM ' . $table . ' ORDER BY [id]');
        $this->assertCount(2, $rows);
        $first = array_values($rows[0]);
        $second = array_values($rows[1]);
        $this->assertSame(array(1, 2), array((int) $first[0], (int) $second[0]));
        $this->assertJsonObject(array('city' => 'shanghai', 'keep' => 9), $first[1]);
        $this->assertJsonObject(array('city' => 'suzhou', 'keep' => 7), $second[1]);
    }

    public function testJsonValueLiteral()
    {
        $rows = $this->queryJson(
            "SELECT JSON_VALUE(N'{\"city\":\"beijing\",\"count\":2}','$.city') AS [city], "
            . "JSON_VALUE(N'{\"city\":\"beijing\",\"count\":2}','$.count') AS [count_value], "
            . "JSON_VALUE(N'{\"city\":\"beijing\",\"count\":2}','$.missing') AS [missing_value]"
        );
        $this->assertCount(1, $rows);
        $this->assertSame(array('beijing', '2', null), array_values($rows[0]));
    }

    public function testJsonValueColumn()
    {
        $this->programRequireMode('sqlserver');
        $table = $this->jsonTable();
        $rows = $this->queryJson("SELECT JSON_VALUE([payload],'$.city') AS [city], "
            . "JSON_VALUE([payload],'$.missing') AS [missing_value] FROM " . $table . ' ORDER BY [id]');
        $this->assertSame(array(array('beijing', null), array('suzhou', null)), array_map('array_values', $rows));
    }

    public function testIsJsonValid()
    {
        $rows = $this->queryJson("SELECT ISJSON(N'{\"city\":\"beijing\"}') AS [object_value], ISJSON(N'[1,2]') AS [array_value]");
        $this->assertCount(1, $rows);
        $this->assertSame(array('1', '1'), array_map('strval', array_values($rows[0])));
    }

    public function testIsJsonInvalid()
    {
        $rows = $this->queryJson("SELECT ISJSON(N'{\"city\":}') AS [invalid_object], ISJSON(N'not json') AS [plain_text]");
        $this->assertCount(1, $rows);
        $this->assertSame(array('0', '0'), array_map('strval', array_values($rows[0])));
    }

    private function queryJson($sql)
    {
        $this->programRequireMode('sqlserver');
        $context = $this->context();
        $rows = $context->query($sql);
        $this->assertTrue(is_array($rows), is_array($rows) ? '' : (string) $context->driver()->getError());
        return $rows;
    }

    private function jsonTable()
    {
        $context = $this->context();
        $table = $context->uniqueName('json_function');
        $name = $context->quoteIdentifier($table);
        $this->assertTrue($context->execute('CREATE TABLE ' . $name . ' ([id] INT PRIMARY KEY,[payload] NVARCHAR(MAX) NOT NULL)') !== false);
        $context->trackObject('TABLE', $table);
        $this->assertSame(2, (int) $context->execute('INSERT INTO ' . $name . ' ([id],[payload]) VALUES '
            . "(1,N'{\"city\":\"beijing\",\"keep\":9}'),(2,N'{\"city\":\"suzhou\",\"keep\":7}')"));
        return $name;
    }

    private function assertJsonObject(array $expected, $text)
    {
        $this->assertTrue(is_string($text), 'JSON_MODIFY 应返回 JSON 文本。');
        $object = json_decode($text);
        $this->assertTrue($object instanceof \stdClass, 'JSON_MODIFY 应返回有效的 JSON 对象。');
        $actual = get_object_vars($object);
        ksort($actual);
        ksort($expected);
        $this->assertSame($expected, $actual);
    }
}
