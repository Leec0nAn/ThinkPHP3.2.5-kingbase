<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/MysqlBasicTypeRoundTripFixture26e0ea18.php';

/** 独立原框架功能回归；共用夹具不含可执行测试方法。 */
class MySqlCharAndTimestampRoundTripTest extends MysqlBasicTypeRoundTripFixture26e0ea18
{
    public function testCharRoundTrip()
    {
        $this->assertCharRoundTrip(
            'hello', 'hello',
            function ($input) { return $this->readCharValues($input); },
            '默认会话下模型应读回原始字符',
            '默认会话下独立连接应读回相同的 CHAR 值'
        );
    }

    private function readCharValues($input)
    {
        $table = $this->writeFixture('CHAR(8)', $input);
        $context = $this->context();
        $writerMode = $this->readSqlMode($context->rawPDO());
        $observerMode = $this->readSqlMode($context->observerPDO());
        $this->log('CHAR_SQL_MODE', array('writer' => $writerMode, 'observer' => $observerMode));

        $value = $this->readFrameworkValue($table);
        $row = $this->readStoredValue($table, '`payload`, OCTET_LENGTH(`payload`) AS `read_length`');
        $this->assertSame(strlen($input), (int) $row['read_length'], '默认会话下读回字节长度应与输入一致');
        $this->log('CHAR_READ', array('value' => $row['payload'], 'php_type' => gettype($row['payload']),
            'hex' => bin2hex($row['payload']), 'read_length' => $row['read_length']));
        return array($value, $row['payload']);
    }

    public function testTimestampRoundTrip()
    {
        $input = '2024-02-29 12:34:56.123456';
        $table = $this->writeFixture('TIMESTAMP(6)', $input);
        $value = $this->readFrameworkValue($table);
        $row = $this->readStoredValue($table, '`payload`');
        $this->assertSame($input, $value, '模型应读回日期、时间和六位小数秒');
        $this->assertSame($input, $row['payload'], '独立连接应读到同一 TIMESTAMP 值');
    }
}
