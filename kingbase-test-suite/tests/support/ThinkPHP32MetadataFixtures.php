<?php
namespace KingbaseTestSuite\Support;

/** 共用元数据夹具的建表、清理登记与当前 Schema 观察路径。 */
trait ThinkPHP32MetadataFixtures
{
    use \KingbaseTestSuite\Support\ScopedMetadataFixtures;

    protected function createMetadataTable($suffix, $columns)
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $context->executeTrackedDdl('TABLE', $table,
            'CREATE TABLE ' . $context->quoteIdentifier($table) . ' (' . $columns . ')');
        return $table;
    }

    protected function readCurrentMetadataSchema()
    {
        $statement = $this->context()->rawPDO()->query('SELECT current_schema()');
        try {
            return $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
    }

    protected function sameNameTablePrimaryFlags($currentTable, $otherTable)
    {
        return array(
            $currentTable => array('id' => true, 'local_only' => false, 'ref_id' => false),
            $otherTable => array('id' => false, 'other_only' => false, 'ref_id' => true),
        );
    }
}
