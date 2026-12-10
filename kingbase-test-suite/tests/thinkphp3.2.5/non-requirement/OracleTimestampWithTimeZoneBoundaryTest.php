<?php
namespace KingbaseTestSuite\ThinkPHP32\NonRequirement;
use KingbaseTestSuite\ThinkPHP32\FrameworkRegression\OracleBasicTypeRoundTripFixture0d88ded0;
use KingbaseTestSuite\Support\ThinkPHP32TestCase;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/package-fixtures/thinkphp3.2.5/OracleBasicTypeRoundTripFixture0d88ded0.php';

/** 独立数据库兼容边界；共用夹具不含可执行测试方法。 */
class OracleTimestampWithTimeZoneBoundaryTest extends OracleBasicTypeRoundTripFixture0d88ded0
{
    public function testTimestampWithTimeZoneRoundTrip()
    {
        // 同一个 UTC 时刻使用不同偏移，避免测试数据刚好落在数据库默认时区。
        $samples = array('2024-02-29 12:34:56.123456 +05:30', '2024-02-29 03:04:56.123456 -04:00');
        list($found, $stored) = $this->roundTrip('TIMESTAMP(6) WITH TIME ZONE', $samples, 'YYYY-MM-DD HH24:MI:SS.FF6 TZH:TZM');
        $this->checkOffsets($samples, $found, $stored);
    }
}
