<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class OracleMetadataTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    protected function fixture($suffix)
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' ("id" NUMBER(10) PRIMARY KEY, "name" VARCHAR2(40) NULL)');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    public function testNullableFlags()
    {
        $fields = $this->context()->driver()->getFields($this->fixture('nullable'));
        $this->log('oracle_nullable_metadata', $fields);
        $this->assertTrue((bool) $fields['id']['notnull']);
        $this->assertFalse((bool) $fields['name']['notnull']);
    }

    public function testPrimaryKeyFlags()
    {
        $fields = $this->context()->driver()->getFields($this->fixture('primary'));
        $this->log('oracle_primary_metadata', $fields);
        $this->assertSame(array('id', 'name'), array_keys($fields));
        $this->assertTrue((bool) $fields['id']['primary']);
        $this->assertFalse((bool) $fields['name']['primary']);
        $this->assertTrue((bool) preg_match('/(?:\bvarchar2?\b|\bcharacter\s+varying\b)/i', $fields['name']['type']), 'The name field must retain a variable-length character type');
        $this->assertSame(null, $fields['name']['default']);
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
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' ("id" INTEGER PRIMARY KEY, "name" VARCHAR2(30))');
        $context->trackObject('TABLE', $table);
        $context->execute('CREATE SCHEMA ' . $context->quoteIdentifier($schema));
        $context->trackObject('SCHEMA', $schema);
        $qualified = $context->quoteIdentifier($schema) . '.' . $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $qualified . ' ("id" INTEGER PRIMARY KEY, "score" INTEGER)');
        $context->trackObject('TABLE', $schema . '.' . $table);
        $fields = $context->driver()->getFields($table);
        $this->log('default_schema_metadata', array('table' => $table, 'other_schema' => $schema, 'fields' => $fields));
        $this->assertSame(array('id', 'name'), array_keys($fields));
        $this->assertFalse(array_key_exists('score', $fields));
    }
}
