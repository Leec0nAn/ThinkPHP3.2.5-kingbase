<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/OracleBasicTypeRoundTripFixture0d88ded0.php';

/** 独立原框架功能回归；共用夹具不含可执行测试方法。 */
class OracleBasicTypeRoundTripTest extends OracleBasicTypeRoundTripFixture0d88ded0
{
    public function testCharRoundTrip()
    {
        $input = 'Ab';
        $this->assertCharRoundTrip(
            $input, str_pad($input, 8, ' '),
            function ($value) {
                list($found, $stored) = $this->roundTrip('CHAR(8)', array($value));
                return array($found[0]['payload'], $stored[0]['payload']);
            },
            'Model 应读回 CHAR(8) 的完整文本',
            'CHAR 存值应保留字母及定长空格填充'
        );
    }

    public function testTimestampRoundTrip()
    {
        $input = '2024-02-29 12:34:56.123456';
        list($found, $stored) = $this->roundTrip('TIMESTAMP(6)', array($input), 'YYYY-MM-DD HH24:MI:SS.FF6');
        $this->assertSame($input, $stored[0]['normalized'], '数据库读回应保留秒及六位小数秒');
        $this->assertSame($input, $found[0]['payload'], 'Model 应读回精确的日期、时间及小数秒');
    }
}
