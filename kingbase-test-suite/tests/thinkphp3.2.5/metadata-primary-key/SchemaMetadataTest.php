<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/** 验证 MySQL 和 Oracle 模式的字段及主键元数据按目标 Schema 隔离。 */
class SchemaMetadataTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\ThinkPHP32MetadataFixtures;
    use \KingbaseTestSuite\Support\PrimaryKeySchemaContract;

    public function testQualifiedSchemaSameNameTables()
    {
        $this->verifyQualifiedPrimaryKeySchema();
    }

    public function testDefaultSchemaSameNameTable()
    {
        $this->verifyDefaultPrimaryKeySchema();
    }

    protected function readDeliverySchemaFields($table)
    {
        return $this->context()->driver()->getFields($table);
    }
}
