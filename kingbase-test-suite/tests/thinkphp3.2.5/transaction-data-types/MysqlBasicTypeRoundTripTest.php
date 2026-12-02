<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;

/** 验证金仓 MySQL 模式下模型接口的类型读写，独立连接核对落库值。 */
class MysqlBasicTypeRoundTripTest extends ThinkPHP32TestCase
{
    public function testBinaryRoundTrip()
    {
        $this->assertBinaryRoundTrip('BINARY(8)', "A\x00B", '4100420000000000', 'sys.binarysend(`payload`)');
    }

    public function testVarbinaryRoundTrip()
    {
        $this->assertBinaryRoundTrip('VARBINARY(8)', "A\x00B", '410042', 'CAST(`payload` AS BYTEA)');
    }

    public function testCharRoundTrip()
    {
        $input = 'hello';
        $table = $this->writeFixture('CHAR(8)', $input);
        $context = $this->context();
        $writerMode = $this->readSqlMode($context->rawPDO());
        $observerMode = $this->readSqlMode($context->observerPDO());
        $this->log('CHAR_SQL_MODE', array('writer' => $writerMode, 'observer' => $observerMode));

        $value = $this->readFrameworkValue($table);
        $row = $this->readStoredValue($table, '`payload`, OCTET_LENGTH(`payload`) AS `read_length`');
        $this->assertSame($input, $value, '默认会话下模型应读回原始字符');
        $this->assertSame($input, $row['payload'], '默认会话下独立连接应读回相同的 CHAR 值');
        $this->assertSame(strlen($input), (int) $row['read_length'], '默认会话下读回字节长度应与输入一致');
        $this->log('CHAR_READ', array('value' => $row['payload'], 'php_type' => gettype($row['payload']),
            'hex' => bin2hex($row['payload']), 'read_length' => $row['read_length']));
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

    private function assertBinaryRoundTrip($type, $input, $expectedHex, $expression)
    {
        $table = $this->writeFixture($type, $input);
        $value = $this->readFrameworkValue($table);
        $row = $this->readStoredValue($table, "encode(" . $expression . ", 'hex') AS `stored_hex`");
        // 二进制列可通过 0x 前缀的十六进制文本显示；独立连接另取实际字节。
        $isHex = preg_match('/\A0x(?:[0-9a-f]{2})+\z/i', $value) === 1;
        $readHex = $isHex ? strtolower(substr($value, 2)) : bin2hex($value);
        $this->log('BINARY_BYTES', array('type' => $type, 'input_hex' => bin2hex($input), 'framework_hex' => $readHex,
            'stored_hex' => $row['stored_hex'], 'storage_bytes' => strlen($row['stored_hex']) / 2,
            'framework_format' => $isHex ? '十六进制文本' : '字节字符串'));
        $this->assertSame($expectedHex, $readHex, '模型返回值应包含完整字节及该类型约定的填充');
        $this->assertSame($expectedHex, strtolower($row['stored_hex']), '独立连接核对实际字节及该类型约定的填充');
    }

    private function writeFixture($type, $input)
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 MySQL 兼容模式');
        }
        $context = $this->context();
        $table = $context->uniqueName('mysql_type');
        $quoted = $context->quoteIdentifier($table);
        $ddl = 'CREATE TABLE ' . $quoted . ' (`id` INT NOT NULL PRIMARY KEY, `payload` ' . $type . ' NOT NULL)';
        $this->log('FIXTURE_SQL', $ddl);
        $context->observerPDO()->exec($ddl);
        $context->trackObject('TABLE', $table);
        $this->log('FRAMEWORK_INPUT', array('api' => 'Model::add()', 'sql_type' => $type, 'value' => $input,
            'php_type' => gettype($input), 'hex' => bin2hex($input)));
        $result = $context->tableQuery($table)->add(array('id' => 1, 'payload' => $input));
        $this->log('FRAMEWORK_INSERT', array('sql' => $context->getLastSql(), 'return' => $result, 'php_type' => gettype($result)));
        $this->assertTrue($result !== false && $result !== null, 'Model::add() 应写入记录');
        return $table;
    }

    private function readFrameworkValue($table)
    {
        $context = $this->context();
        $row = $context->tableQuery($table)->find(1);
        $value = is_array($row) && isset($row['payload']) ? $row['payload'] : null;
        $this->log('FRAMEWORK_FIND', array('api' => 'Model::find()', 'sql' => $context->getLastSql(), 'row' => $row,
            'payload_php_type' => gettype($value), 'payload_hex' => is_string($value) ? bin2hex($value) : null));
        $this->assertTrue(is_array($row) && isset($row['id']), 'Model::find() 应返回目标记录');
        $this->assertSame(1, (int) $row['id']);
        $this->assertTrue(is_string($value), '框架接口应返回非空字符串值');
        return $value;
    }

    private function readStoredValue($table, $projection)
    {
        $context = $this->context();
        $rows = $context->observe('SELECT `id`, ' . $projection . ' FROM ' . $context->quoteIdentifier($table) . ' WHERE `id`=1');
        $this->assertCount(1, $rows, '独立连接应读到一条目标记录');
        $this->assertSame(1, (int) $rows[0]['id']);
        return $rows[0];
    }

    private function readSqlMode(\PDO $pdo)
    {
        $statement = $pdo->query('SHOW sql_mode');
        try {
            return (string) $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
    }
}
