<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
abstract class ResultTypeCompatibilityFixture1ca102cf extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\ResultTypeScenarios;
    protected function checkOracleResultValues()
    {
        $rows = $this->queryResultFixture('oracle_types',
            '"id" NUMBER(10) PRIMARY KEY,"intv" NUMBER(10),"textv" VARCHAR2(30),"clobv" CLOB,"nullv" NUMBER(10)',
            ' ("id","intv","textv","clobv","nullv") VALUES (1,42,\'00123\',\'hello\',NULL)',
            '"intv" AS "intv","textv" AS "textv","clobv" AS "clobv","nullv" AS "nullv"');
        $row = $this->singleResultRow($rows);
        $types = array_map('gettype', $row);
        $this->assertSame('42', (string) $row['intv']);
        $this->assertSame('00123', $row['textv']);
        $this->assertSame(null, $row['nullv']);
        $clob = is_resource($row['clobv']) ? stream_get_contents($row['clobv']) : $row['clobv'];
        $this->assertSame('hello', $clob);
        return array('types' => $types, 'clob_content' => $clob);
    }





    protected function sqlserverFixture()
    {
        list($table) = $this->seedResultFixture('integer_types',
            '[id] INT PRIMARY KEY,[smallv] SMALLINT,[intv] INT,[bigv] BIGINT',
            ' ([id],[smallv],[intv],[bigv]) VALUES (1,-7,42,244791959321042944)');
        return $table;
    }





}
