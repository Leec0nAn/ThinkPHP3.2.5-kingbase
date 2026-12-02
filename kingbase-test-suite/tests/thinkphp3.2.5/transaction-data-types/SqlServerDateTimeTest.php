<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;

/** 验证金仓 SQL Server 模式下，Model 读写日期和毫秒精度的时间值。 */
class SqlServerDateTimeTest extends ThinkPHP32TestCase
{
    public function testDateRoundTrip()
    {
        $this->assertRoundTrip('calendar_day', 'DATE', '2024-02-29');
    }

    public function testDateTime2RoundTrip()
    {
        $this->assertRoundTrip('date_time', 'DATETIME2(3)', '2024-02-29 12:34:56.123');
    }

    private function assertRoundTrip($suffix, $columnType, $expected)
    {
        if ($this->mode() !== 'sqlserver' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 SQL Server 兼容模式');
        }

        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $quoted = $context->quoteIdentifier($table);
        $ddl = 'CREATE TABLE ' . $quoted . ' ([id] INT NOT NULL PRIMARY KEY, [time_value] ' . $columnType . ' NOT NULL)';
        $this->log('FIXTURE_SQL', $ddl);
        $context->observerPDO()->exec($ddl);
        $context->trackObject('TABLE', $table);

        $insertResult = $context->tableQuery($table)->add(array('id' => 1, 'time_value' => $expected));
        $this->log('MODEL_INSERT', array('sql' => $context->getLastSql(), 'return' => $insertResult));
        $this->assertTrue($insertResult !== false, 'Model::add() 应成功，主键以实际存值核对');

        $row = $context->tableQuery($table)->find(1);
        $this->log('MODEL_FIND', array('sql' => $context->getLastSql(), 'row' => $row));
        $stored = $context->observe('SELECT [id], [time_value] FROM ' . $quoted);

        $this->assertTrue(is_array($row) && isset($row['id'], $row['time_value']), 'Model::find() 应返回目标记录');
        $this->assertSame(1, (int) $row['id']);
        $this->assertSame($expected, $row['time_value'], 'Model 查询应读回完整日期或毫秒时间');

        $this->assertCount(1, $stored, '独立连接应确认恰好保存一条记录');
        $this->assertSame(1, (int) $stored[0]['id']);
        $this->assertSame($expected, $stored[0]['time_value'], '独立连接应读到完整存值，不得截断精度');
    }
}
