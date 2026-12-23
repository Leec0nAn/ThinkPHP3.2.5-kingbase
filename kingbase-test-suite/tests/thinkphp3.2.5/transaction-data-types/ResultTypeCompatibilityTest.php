<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/package-fixtures/thinkphp3.2.5/ResultTypeCompatibilityFixture1ca102cf.php';

/** 独立适配专项；共用夹具不含可执行测试方法。 */
class ResultTypeCompatibilityTest extends ResultTypeCompatibilityFixture1ca102cf
{
    public function testMySqlScalarReturnTypes()
    {
        $rows = $this->queryResultFixture('scalar',
            '`id` INT PRIMARY KEY,`iv` INT,`fv` FLOAT,`dv` DOUBLE,`bv` BOOLEAN,`decv` DECIMAL(12,3),`textv` VARCHAR(30),`nullv` INT NULL',
            " (`id`,`iv`,`fv`,`dv`,`bv`,`decv`,`textv`,`nullv`) VALUES (1,42,1.25,1.25,true,12.500,'00123',NULL)",
            '`iv`,`fv`,`dv`,`bv`,`decv`,`textv`,`nullv`', ' WHERE `id`=1');
        $row = $this->singleResultRow($rows);
        // 按原框架接口预期的 PHP 类型验证返回值。
        $expected = array('iv' => '42', 'fv' => '1.25', 'dv' => '1.25', 'bv' => '1');
        foreach ($expected as $field => $value) $this->assertSame($value, $row[$field], $field . ' must match the ThinkPHP 3.2.5 PHP type and value');
        $this->assertSame('12.500', $row['decv']);
        $this->assertSame('00123', $row['textv']);
        $this->assertSame(null, $row['nullv']);
        $this->log('mysql_scalar_return_types', array('row' => $row, 'types' => array_map('gettype', $row)));
    }

    public function testMySqlFloatPrecision()
    {
        $context = $this->context();
        list(, $name, $result) = $this->seedResultFixture('float_precision',
            '`id` INT PRIMARY KEY, `ordinary` FLOAT, `fixed_scale` FLOAT(10,7), `double_value` DOUBLE',
            ' VALUES (1, 1.2345678, 1.2345678, 1.2345678)');
        $this->assertSame(1, (int) $result);

        $sql = 'SELECT `ordinary`, `fixed_scale`, `double_value` FROM ' . $name . ' WHERE `id` = 1';
        $this->assertSame(array(array(
            'ordinary' => '1.23457',
            'fixed_scale' => '1.2345678',
            'double_value' => '1.2345678',
        )), $context->query($sql));

        // PDO_KDB 在 PHP 5.6 中不提供列来源。即使表达式结果是 FLOAT，也不按字段结果舍入。
        $expression = 'SELECT COALESCE(`ordinary`, `ordinary`) AS `expr_value` FROM ' . $name . ' WHERE `id` = 1';
        $raw = $context->observe($expression);
        $this->assertCount(1, $raw);
        $value = $raw[0]['expr_value'];
        $this->assertTrue(is_string($value) && is_numeric($value));
        $this->assertTrue(abs((float) $value - 1.2345678) < 0.00000005, '表达式应保留普通 FLOAT 的未舍入数值。');
        $this->assertSame($raw, $context->query($expression));
    }

    // Issue #17：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认。
    // 关联 #15：验证 FORCE INDEX、注释及 WHERE 关键字字面量不妨碍单表 FLOAT 格式处理。
    public function testMySqlFloatFieldProjectionVariants()
    {
        $context = $this->context();
        list($table, $name) = $this->seedResultFixture('float_projection',
            '`id` INT PRIMARY KEY, `score` FLOAT, `tag` VARCHAR(40)',
            " VALUES (123, 1.2345678, 'SELECT A')");

        $expected = array(array('score' => '1.23457'));
        $this->assertSame($expected, $context->tableQuery($table)->field('score')->select());
        $this->assertSame($expected, $context->tableQuery($table)->field('score')->comment('SELECT report')->select());
        $this->assertSame($expected, $context->tableQuery($table)->field('score')->where(array('tag' => 'SELECT A'))->select());
        $index = $context->uniqueName('bytag');
        $context->execute('CREATE INDEX ' . $index . ' ON ' . $name . ' (`tag`)');
        $this->assertSame($expected, $context->tableQuery($table)->field('score')->force($index)
            ->where(array('tag' => 'SELECT A'))->select());

        $driver = $context->driver();
        $projection = new \ReflectionMethod($driver, 'isMysqlFieldProjection');
        $projection->setAccessible(true);
        $this->assertTrue($projection->invoke($driver, 'SELECT `score` FROM ' . $name . ' FORCE INDEX (`idx_tag`, `idx_other`) WHERE `id` = 123'));
        $this->assertTrue($projection->invoke($driver, "SELECT `score` FROM $name WHERE `tag` = 'O''Neil JOIN A'"));
        foreach (array(
            "SELECT `score` + 0 FROM $name",
            "SELECT a.`score` FROM $name AS a JOIN $name AS b ON a.`id` = b.`id`",
            "SELECT `score` FROM $name WHERE `id` IN (SELECT `id` FROM $name)",
            "SELECT `score` FROM $name UNION ALL SELECT `score` FROM $name",
        ) as $sql) {
            $this->assertFalse($projection->invoke($driver, $sql));
        }
    }

    public function testSqlServerDefaultIntegerReturn()
    {
        $context = $this->context();
        $table = $this->sqlserverFixture();
        $rows = $context->query('SELECT [smallv],[intv],[bigv] FROM ' . $context->quoteIdentifier($table));
        $row = $this->singleResultRow($rows);
        $expected = array('smallv' => '-7', 'intv' => '42', 'bigv' => '244791959321042944');
        foreach ($expected as $field => $value) $this->assertSame($value, $row[$field], 'Default integer results must preserve the expected string types');
        $this->log('sqlserver_default_integer_types', array('values' => $row, 'types' => array_map('gettype', $row)));
    }

    public function testSqlServerScalarReturnTypes()
    {
        $rows = $this->queryResultFixture('scalar_types',
            '[intv] INT NOT NULL,[textv] NVARCHAR(30) NOT NULL,[nullv] NVARCHAR(30) NULL',
            " ([intv],[textv],[nullv]) VALUES (42,N'00123',NULL)", '[intv],[textv],[nullv]');
        $this->assertSame(array(
            array('intv' => '42', 'textv' => '00123', 'nullv' => null),
        ), $rows);
    }
}
