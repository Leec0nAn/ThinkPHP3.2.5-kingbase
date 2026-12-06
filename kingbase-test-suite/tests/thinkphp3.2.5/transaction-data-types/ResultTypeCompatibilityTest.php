<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class ResultTypeCompatibilityTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    protected function createTable($suffix, $columns)
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (' . $columns . ')');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    public function testMysqlScalarReturnTypes()
    {
        $context = $this->context();
        $table = $this->createTable('scalar', '`id` INT PRIMARY KEY,`iv` INT,`fv` FLOAT,`dv` DOUBLE,`bv` BOOLEAN,`decv` DECIMAL(12,3),`textv` VARCHAR(30),`nullv` INT NULL');
        $context->execute('INSERT INTO ' . $context->quoteIdentifier($table) . " (`id`,`iv`,`fv`,`dv`,`bv`,`decv`,`textv`,`nullv`) VALUES (1,42,1.25,1.25,true,12.500,'00123',NULL)");
        $rows = $context->query('SELECT `iv`,`fv`,`dv`,`bv`,`decv`,`textv`,`nullv` FROM ' . $context->quoteIdentifier($table) . ' WHERE `id`=1');
        $this->assertCount(1, $rows);
        $row = $rows[0];
        // 按当前框架的原生数据库返回约定固定PHP类型。
        $expected = array('iv' => '42', 'fv' => '1.25', 'dv' => '1.25', 'bv' => '1');
        foreach ($expected as $field => $value) $this->assertSame($value, $row[$field], $field . ' must match the native framework PHP type and value');
        $this->assertSame('12.500', $row['decv']);
        $this->assertSame('00123', $row['textv']);
        $this->assertSame(null, $row['nullv']);
        $this->log('mysql_scalar_return_types', array('row' => $row, 'types' => array_map('gettype', $row)));
    }

    public function testMysqlFloatPrecision()
    {
        $context = $this->context();
        $table = $this->createTable('float_precision',
            '`id` INT PRIMARY KEY, `ordinary` FLOAT, `fixed_scale` FLOAT(10,7), `double_value` DOUBLE');
        $name = $context->quoteIdentifier($table);
        $result = $context->execute('INSERT INTO ' . $name . ' VALUES (1, 1.2345678, 1.2345678, 1.2345678)');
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

    protected function checkOracleResultValues()
    {
        $context = $this->context();
        $table = $this->createTable('oracle_types', '"id" NUMBER(10) PRIMARY KEY,"intv" NUMBER(10),"textv" VARCHAR2(30),"clobv" CLOB,"nullv" NUMBER(10)');
        $context->execute('INSERT INTO ' . $context->quoteIdentifier($table) . ' ("id","intv","textv","clobv","nullv") VALUES (1,42,\'00123\',\'hello\',NULL)');
        $rows = $context->query('SELECT "intv" AS "intv","textv" AS "textv","clobv" AS "clobv","nullv" AS "nullv" FROM ' . $context->quoteIdentifier($table));
        $this->assertCount(1, $rows);
        $row = $rows[0];
        $types = array_map('gettype', $row);
        $this->assertSame('42', (string) $row['intv']);
        $this->assertSame('00123', $row['textv']);
        $this->assertSame(null, $row['nullv']);
        $clob = is_resource($row['clobv']) ? stream_get_contents($row['clobv']) : $row['clobv'];
        $this->assertSame('hello', $clob);
        return array('types' => $types, 'clob_content' => $clob);
    }

    public function testOracleResultValues()
    {
        $this->log('oracle_result_values', $this->checkOracleResultValues());
    }

    public function testOracleOriginalReturnTypes()
    {
        $result = $this->checkOracleResultValues();
        if ($this->backend() === 'kingbase' && $result['types']['clobv'] !== 'resource') {
            $this->recordLimitation('Oracle CLOB currently returns a string whereas the native PDO_OCI baseline returns a stream; ordinary Oracle results are not forced to streams');
        }
        $this->log('oracle_original_return_types', $result);
    }

    protected function sqlserverFixture()
    {
        $table = $this->createTable('integer_types', '[id] INT PRIMARY KEY,[smallv] SMALLINT,[intv] INT,[bigv] BIGINT');
        $this->context()->execute('INSERT INTO ' . $this->context()->quoteIdentifier($table) . ' ([id],[smallv],[intv],[bigv]) VALUES (1,-7,42,244791959321042944)');
        return $table;
    }

    public function testSqlsrvDefaultIntegerReturn()
    {
        $context = $this->context();
        $table = $this->sqlserverFixture();
        $rows = $context->query('SELECT [smallv],[intv],[bigv] FROM ' . $context->quoteIdentifier($table));
        $this->assertCount(1, $rows);
        $expected = array('smallv' => '-7', 'intv' => '42', 'bigv' => '244791959321042944');
        foreach ($expected as $field => $value) $this->assertSame($value, $rows[0][$field], 'Default integer results must preserve native string types');
        $this->log('sqlserver_default_integer_types', array('values' => $rows[0], 'types' => array_map('gettype', $rows[0])));
    }

    public function testSqlsrvScalarReturnTypes()
    {
        $context = $this->context();
        $table = $this->createTable('scalar_types', '[intv] INT NOT NULL,[textv] NVARCHAR(30) NOT NULL,[nullv] NVARCHAR(30) NULL');
        $quotedTable = $context->quoteIdentifier($table);
        $context->execute("INSERT INTO " . $quotedTable . " ([intv],[textv],[nullv]) VALUES (42,N'00123',NULL)");
        $rows = $context->query('SELECT [intv],[textv],[nullv] FROM ' . $quotedTable);
        $this->assertSame(array(
            array('intv' => '42', 'textv' => '00123', 'nullv' => null),
        ), $rows);
    }

}
