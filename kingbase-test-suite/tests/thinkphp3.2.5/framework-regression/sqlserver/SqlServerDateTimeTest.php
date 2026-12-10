<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;
use KingbaseTestSuite\Support\ThinkPHP32TestCase;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/SqlServerDateTimeFixtureda3dd85c.php';

/** 独立原框架功能回归；共用夹具不含可执行测试方法。 */
class SqlServerDateTimeTest extends SqlServerDateTimeFixtureda3dd85c
{
    public function testDateRoundTrip()
    {
        $this->assertRoundTrip('calendar_day', 'DATE', '2024-02-29');
    }

    public function testDateTime2RoundTrip()
    {
        $this->assertRoundTrip('date_time', 'DATETIME2(3)', '2024-02-29 12:34:56.123');
    }
}
