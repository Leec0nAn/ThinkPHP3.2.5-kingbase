<?php
namespace KingbaseTestSuite\Support;

trait StatementGenerationFixture
{
    private function fixture()
    {
        $context = $this->context();
        $table = $context->uniqueName('sql_options');
        $ident = $context->quoteIdentifier($table);
        $this->assertTrue($context->execute('CREATE TABLE ' . $ident . ' (id INT PRIMARY KEY, label VARCHAR(40))') !== false);
        $context->trackObject('TABLE', $table);
        foreach (array(1 => 'one', 2 => 'two', 3 => 'three') as $id => $label) {
            $this->assertSame(1, (int) $context->execute('INSERT INTO ' . $ident . " (id, label) VALUES ($id, '$label')"));
        }
        return $table;
    }

    private function storedLabels($table)
    {
        $context = $this->context();
        $rows = $context->observe('SELECT id, label FROM ' . $context->quoteIdentifier($table) . ' ORDER BY id');
        $values = array();
        foreach ($rows as $row) {
            list($id, $label) = array_values($row);
            $values[(int) $id] = $label;
        }
        return $values;
    }
}
