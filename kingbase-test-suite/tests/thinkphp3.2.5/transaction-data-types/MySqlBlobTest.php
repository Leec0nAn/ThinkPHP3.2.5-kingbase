<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class MySqlBlobTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    protected function fixture($type = 'BLOB')
    {
        $context = $this->context();
        $table = $context->uniqueName($type === 'BLOB' ? 'binary' : strtolower($type));
        $context->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $context->quoteIdentifier($table)
            . ' (`id` INT PRIMARY KEY, `content` ' . $type . ' NULL)');
        return $table;
    }

    protected function bytes($value)
    {
        return is_resource($value) ? stream_get_contents($value) : $value;
    }

    public function testTinyBlobBoundRoundTrip()
    {
        $this->assertBlobBoundRoundTrip('TINYBLOB');
    }

    public function testMediumBlobBoundRoundTrip()
    {
        $this->assertBlobBoundRoundTrip('MEDIUMBLOB');
    }

    public function testLongBlobBoundRoundTrip()
    {
        $this->assertBlobBoundRoundTrip('LONGBLOB');
    }

    private function assertBlobBoundRoundTrip($type)
    {
        if ($this->backend() !== 'kingbase' || $this->mode() !== 'mysql') {
            $this->notApplicable('本用例只验证 KingbaseES MySQL 模式的 BLOB 类型。');
        }

        $context = $this->context();
        $table = $this->fixture($type);
        $name = $context->quoteIdentifier($table);
        $payload = "A\x00B\x00";
        $expected = array($payload, null, '');
        foreach ($expected as $index => $bytes) {
            $result = $context->tableQuery($table)->add(array('id' => $index + 1, 'content' => $bytes));
            $this->assertTrue($result !== false, $type . ' 字段的绑定写入不应失败');
        }

        // 先以独立连接核对存值，避免把库中截断的数据误判成查询转换问题。
        $stored = $context->observe('SELECT `id`, OCTET_LENGTH(`content`) AS len, HEX(`content`) AS hexv'
            . ' FROM ' . $name . ' ORDER BY `id`');
        $actual = array();
        foreach ($stored as $row) {
            $actual[] = array((int) $row['id'], $row['len'] === null ? null : (int) $row['len'], $row['hexv']);
        }
        $this->assertSame(array(array(1, 4, '41004200'), array(2, null, null), array(3, 0, '')), $actual,
            $type . ' 应完整存放零字节，并区分 NULL 和空字节串');

        $queryRows = $context->query('SELECT `content` FROM ' . $name . ' ORDER BY `id`');
        $this->assertTrue(is_array($queryRows), $type . ' 的 query() 应取得结果集');
        $this->assertSame($expected, array_column($queryRows, 'content'), $type . ' 的 query() 应返回原字节字符串或 NULL');

        $found = $context->tableQuery($table)->where(array('id' => 1))->find();
        $this->assertTrue(is_array($found), $type . ' 的 find() 应找到目标行');
        $this->assertSame($payload, $found['content'], $type . ' 的 find() 应返回含零字节的完整字符串');

        $selected = $context->tableQuery($table)->order('id')->select();
        if (is_object($selected) && method_exists($selected, 'toArray')) {
            $selected = $selected->toArray();
        }
        $this->assertTrue(is_array($selected), $type . ' 的 select() 应取得结果集');
        $this->assertSame($expected, array_column($selected, 'content'), $type . ' 的 select() 应返回原字节字符串或 NULL');
    }

    public function testBinaryValueWrite()
    {
        $context = $this->context();
        $table = $this->fixture();
        $samples = array(1 => "A\x00B", 2 => null, 3 => '');
        foreach ($samples as $id => $value) $context->tableQuery($table)->add(array('id' => $id, 'content' => $value));
        $rows = $context->observe('SELECT `id`,OCTET_LENGTH(`content`) AS `lengthv`,HEX(`content`) AS `hexv` FROM ' . $context->quoteIdentifier($table) . ' ORDER BY `id`');
        $this->assertCount(3, $rows);
        $this->assertEquals(3, $rows[0]['lengthv']);
        $this->assertSame('410042', $rows[0]['hexv']);
        $this->assertSame(null, $rows[1]['lengthv']);
        $this->assertSame(null, $rows[1]['hexv']);
        $this->assertEquals(0, $rows[2]['lengthv']);
        $this->assertSame('', $rows[2]['hexv']);
        $this->log('independent_binary_storage', $rows);
    }

    public function testBlobQueryReturnsBytes()
    {
        $context = $this->context();
        $table = $this->fixture();
        $expected = "A\x00B";
        $context->tableQuery($table)->add(array('id' => 1, 'content' => $expected));
        $sql = 'SELECT `id`,`content` FROM ' . $context->quoteIdentifier($table) . ' WHERE `id`=1';
        $rows = $context->query($sql);
        $found = $context->tableQuery($table)->where(array('id' => 1))->find();
        $query = $context->tableQuery($table);
        $selected = $query->where(array('id' => 1))->select();
        if (is_object($selected) && method_exists($selected, 'toArray')) $selected = $selected->toArray();
        foreach (array('query' => $rows[0]['content'], 'find' => $found['content'], 'select' => $selected[0]['content']) as $api => $value) {
            $this->assertSame('string', gettype($value), $api . ' must return bytes, not a stream');
            $this->assertSame($expected, $value);
            $this->assertSame(3, strlen($value));
            $this->assertSame('410042', bin2hex($value));
        }
        $statement = $context->rawPDO()->query($sql);
        $raw = $statement->fetch(\PDO::FETCH_ASSOC);
        $independent = $context->observe($sql);
        $this->assertSame(gettype($independent[0]['content']), gettype($raw['content']), 'Raw writer PDO must retain its own return form');
        $this->assertSame($expected, $this->bytes($raw['content']));
        $this->assertSame($expected, $this->bytes($independent[0]['content']));
        $statement->closeCursor();
        $this->log('blob_read', array('high_level_type' => gettype($rows[0]['content']), 'raw_type' => gettype($raw['content']), 'hex' => bin2hex($rows[0]['content'])));
    }

    public function testBlobBatchBindingAndUpdate()
    {
        $context = $this->context();
        $table = $this->fixture();
        $context->tableQuery($table)->addAll(array(
            array('id' => 1, 'content' => "A\x00B"),
            array('id' => 2, 'content' => "D\x00E"),
        ));
        $this->assertSame(array('410042', '440045'), $this->storedHex($table));

        $context->tableQuery($table)->where(array('id' => 2))->save(array('content' => "C\x00\x00F"));
        $this->assertSame(array('410042', '43000046'), $this->storedHex($table));
    }

    public function testBlobHexExpressionWrite()
    {
        $context = $this->context();
        $table = $this->fixture();
        $context->tableQuery($table)->add(array('id' => 1, 'content' => array('exp', "X'410042'")));
        $context->tableQuery($table)->addAll(array(
            array('id' => 2, 'content' => array('exp', "X'430044'")),
            array('id' => 3, 'content' => array('exp', "X'FF00'")),
        ));
        $this->assertSame(array('410042', '430044', 'FF00'), $this->storedHex($table));
    }

    // Issue #17：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认。
    // 关联 #12：验证十六进制 BLOB 表达式更新后的 SQL 及二进制存值。
    public function testBlobHexExpressionUpdate()
    {
        $context = $this->context();
        $table = $this->fixture();
        $this->assertTrue(false !== $context->tableQuery($table)->add(array('id' => 123, 'content' => 'before')));

        $updated = $context->tableQuery($table)->where(array('id' => 123))
            ->save(array('content' => array('exp', "X'4100FF42'")));
        $this->assertTrue(false !== $updated);
        $this->assertTrue(false !== stripos($context->getLastSql(), "CAST(X'4100FF42' AS BLOB)"));
        $this->assertSame(array('4100FF42'), $this->storedHex($table));
    }

    // Issue #17（关联 #14）：验证重复别名、元数据缺失或异常时不误读非 BLOB 流。
    public function testBlobResultMetadataFallback()
    {
        \KingbaseTestSuite\Support\Bootstrap::loadFramework($this->framework());
        $class = new \ReflectionClass('Think\\Db\\Driver\\Kingbase');
        $driver = $class->newInstanceWithoutConstructor();
        $mode = $class->getProperty('mode');
        $mode->setAccessible(true);
        $mode->setValue($driver, 'mysql');
        $statement = $class->getProperty('PDOStatement');
        $statement->setAccessible(true);
        $read = $class->getMethod('readMysqlBlobRows');
        $read->setAccessible(true);

        $blob = array('name' => 'payload', 'native_type' => 'blob');
        $other = array('name' => 'payload', 'native_type' => 'text');
        $bytes = "A\x00\xff";
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $bytes);
        try {
            foreach (array($other, false, array('native_type' => 'text'), new \PDOException('Metadata unavailable')) as $lastColumn) {
                rewind($stream);
                $statement->setValue($driver, new BlobResultMetadataStatement(array($blob, $lastColumn)));
                $rows = array(array('payload' => $stream));
                $this->assertSame($rows, $read->invoke($driver, $rows));
                $this->assertSame(0, ftell($stream), '无法确认末列是 BLOB 时不能消费流。');
            }

            $statement->setValue($driver, new BlobResultMetadataStatement(array($other, $blob)));
            $this->assertSame(array(array('payload' => $bytes)), $read->invoke($driver, $rows));
        } finally {
            fclose($stream);
        }
    }

    private function storedHex($table)
    {
        $context = $this->context();
        $rows = $context->observe('SELECT HEX(`content`) AS `hexv` FROM '
            . $context->quoteIdentifier($table) . ' ORDER BY `id`');
        return array_column($rows, 'hexv');
    }
}

/** 模拟 PDO 按列序号提供元数据，不依赖服务端出现元数据异常。 */
final class BlobResultMetadataStatement
{
    private $columns;

    public function __construct(array $columns)
    {
        $this->columns = $columns;
    }

    public function columnCount()
    {
        return count($this->columns);
    }

    public function getColumnMeta($index)
    {
        $column = $this->columns[$index];
        if ($column instanceof \PDOException) {
            throw $column;
        }
        return $column;
    }
}
