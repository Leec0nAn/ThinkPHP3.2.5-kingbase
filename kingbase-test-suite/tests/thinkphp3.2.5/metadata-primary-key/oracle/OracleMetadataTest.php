<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class OracleMetadataTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\ThinkPHP32MetadataFixtures;

    protected function fixture($suffix)
    {
        return $this->createMetadataTable($suffix, '"id" NUMBER(10) PRIMARY KEY, "name" VARCHAR2(40) NULL');
    }

    public function testNullableFlags()
    {
        $fields = $this->context()->driver()->getFields($this->fixture('nullable'));
        $this->log('oracle_nullable_metadata', $fields);
        $this->assertTrue((bool) $fields['id']['notnull']);
        $this->assertFalse((bool) $fields['name']['notnull']);
    }

    /** 一次读取带引号的小写列，同时核对列结构和各项字段属性。 */
    public function testPrimaryKeyFlags()
    {
        $fields = $this->context()->driver()->getFields($this->fixture('column_metadata'));
        $this->log('oracle_column_metadata', $fields);
        $this->assertSame(array('id', 'name'), array_keys($fields));
        $this->assertTrue((bool) $fields['id']['notnull']);
        $this->assertFalse((bool) $fields['name']['notnull']);
        $this->assertTrue((bool) $fields['id']['primary']);
        $this->assertFalse((bool) $fields['name']['primary']);
        $this->assertTrue((bool) preg_match('/(?:\bvarchar2?\b|\bcharacter\s+varying\b)/i', $fields['name']['type']), 'The name field must retain a variable-length character type');
        $this->assertSame(null, $fields['name']['default']);
    }

    public function testExplicitDefaultMetadata()
    {
        if ($this->mode() !== 'oracle' || $this->backend() !== 'kingbase') {
            $this->notApplicable('只验证 KingbaseES Oracle 模式显式默认值的元数据');
        }

        $context = $this->context();
        $table = $this->createMetadataTable('explicit_defaults',
            '"id" NUMBER(10) PRIMARY KEY, "numv" NUMBER(10) DEFAULT 17, "textv" VARCHAR2(40) DEFAULT \'ready\'');
        $quoted = $context->quoteIdentifier($table);
        $fields = array_change_key_case($context->driver()->getFields($table), CASE_LOWER);
        $catalog = $context->observe(
            'SELECT column_name, column_default FROM information_schema.columns'
            . ' WHERE lower(table_name) = lower(:fixture_table)',
            array('fixture_table' => $table)
        );
        $this->assertCount(3, $catalog);
        $defaults = array();
        foreach ($catalog as $column) {
            $column = array_change_key_case($column, CASE_LOWER);
            $defaults[strtolower($column['column_name'])] = $column['column_default'];
        }
        $this->assertTrue($defaults['numv'] !== null);
        $this->assertTrue($defaults['textv'] !== null);
        $this->assertSame(null, $fields['id']['default']);
        $this->assertSame($defaults['numv'], $fields['numv']['default']);
        $this->assertSame($defaults['textv'], $fields['textv']['default']);

        $context->execute('INSERT INTO ' . $quoted . ' ("id") VALUES (1)');
        $stored = $context->observe('SELECT "numv","textv" FROM ' . $quoted);
        $this->assertCount(1, $stored);
        $row = array_change_key_case($stored[0], CASE_LOWER);
        $this->assertSame(17, (int) $row['numv']);
        $this->assertSame('ready', $row['textv']);
        $this->log('explicit_oracle_defaults', array('catalog_defaults' => $defaults, 'stored' => $row));
    }

    public function testDefaultSchemaSameNameTable()
    {
        $context = $this->context();
        if ($context->backend() !== 'kingbase') {
            $this->notApplicable('This test is the ThinkPHP 3.2.5 Kingbase default-schema isolation check');
            return;
        }
        $table = $context->uniqueName('same_table');
        $schema = $context->uniqueName('other_schema');
        $context->executeTrackedDdl('TABLE', $table,
            'CREATE TABLE ' . $context->quoteIdentifier($table) . ' ("id" INTEGER PRIMARY KEY, "name" VARCHAR2(30))');
        $context->executeTrackedDdl('SCHEMA', $schema, 'CREATE SCHEMA ' . $context->quoteIdentifier($schema));
        $qualified = $context->quoteIdentifier($schema) . '.' . $context->quoteIdentifier($table);
        $context->executeTrackedDdl('TABLE', $schema . '.' . $table,
            'CREATE TABLE ' . $qualified . ' ("id" INTEGER PRIMARY KEY, "score" INTEGER)');
        $fields = $context->driver()->getFields($table);
        $this->log('default_schema_metadata', array('table' => $table, 'other_schema' => $schema, 'fields' => $fields));
        $this->assertSame(array('id', 'name'), array_keys($fields));
        $this->assertFalse(array_key_exists('score', $fields));
    }
}
