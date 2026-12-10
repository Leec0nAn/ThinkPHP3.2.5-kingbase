<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;
use KingbaseTestSuite\Support\ThinkPHP32TestCase;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/package-fixtures/thinkphp3.2.5/MysqlBasicTypeRoundTripFixture26e0ea18.php';

/** 独立适配专项；共用夹具不含可执行测试方法。 */
class MySqlBinaryTypeRoundTripAdapterTest extends MysqlBasicTypeRoundTripFixture26e0ea18
{
    public function testBinaryRoundTrip()
    {
        $this->assertBinaryRoundTrip('BINARY(8)', "A\x00B", '4100420000000000', 'sys.binarysend(`payload`)');
    }

    public function testVarbinaryRoundTrip()
    {
        $this->assertBinaryRoundTrip('VARBINARY(8)', "A\x00B", '410042', 'CAST(`payload` AS BYTEA)');
    }
}
