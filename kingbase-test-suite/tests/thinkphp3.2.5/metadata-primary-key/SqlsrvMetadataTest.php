<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class SqlsrvMetadataTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    public function testOriginalFieldStructure()
    {
        $context = $this->context();
        $table = $context->uniqueName('metadata');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' ([id] INT PRIMARY KEY, [name] VARCHAR(30) NULL, [score] INT DEFAULT 7)');
        $context->trackObject('TABLE', $table);
        $fields = $context->driver()->getFields($table);
        $this->log('field_metadata', $fields);
        $this->assertSame(array('id','name','score'), array_keys($fields));
        $rows = $context->observe("SELECT column_name, data_type, column_default, is_nullable FROM information_schema.columns WHERE table_name='" . $table . "'");
        $catalog = array();
        foreach ($rows as $row) {
            $row = array_change_key_case($row);
            $catalog[$row['column_name']] = $row;
        }
        $this->log('inherited_sqlserver_metadata', array('fields' => $fields, 'catalog' => $catalog));
        foreach ($fields as $name => $field) {
            $this->assertSame($name, $field['name']);
            $this->assertSame(strtolower((string) $catalog[$name]['data_type']), strtolower((string) $field['type']));
            $this->assertSame($catalog[$name]['column_default'], $field['default']);
            // 核对原框架公开标记规则，不额外创造Identity或非空识别能力。
            $this->assertSame('' === (string) $catalog[$name]['is_nullable'], $field['notnull']);
            $this->assertSame(false, $field['autoinc']);
        }
        $this->assertSame(false, $fields['id']['primary']);
        $this->assertSame(false, $fields['name']['primary']);
    }

    public function testQualifiedSchemaSameNameTables()
    {
        list($defaultSchema, $otherSchema, $table) = $this->sameNameTableFixture();
        $cases = array($defaultSchema => array('id', 'default_label'), $otherSchema => array('id', 'other_score'));
        $fieldsBySchema = array();
        foreach (array_keys($cases) as $schema) {
            $fieldsBySchema[$schema] = $this->readSchemaFields($schema . '.' . $table);
        }
        foreach ($cases as $schema => $columns) {
            $this->assertFieldsMatchCatalog($schema, $table, $columns, $fieldsBySchema[$schema]);
        }
    }

    public function testQualifiedSchemaTableNameVariants()
    {
        list($defaultSchema, $otherSchema, $table) = $this->sameNameTableFixture();
        $context = $this->context();
        $cases = array($defaultSchema => array('id', 'default_label'), $otherSchema => array('id', 'other_score'));
        foreach ($cases as $schema => $columns) {
            $bracketed = $context->quoteIdentifier($schema . '.' . $table);
            $doubleQuoted = '"' . $schema . '"."' . $table . '"';
            foreach (array($bracketed, $doubleQuoted, $bracketed . ' AS [src_alias]',
                $doubleQuoted . ' src_alias') as $name) {
                $this->assertFieldsMatchCatalog($schema, $table, $columns, $this->readSchemaFields($name));
            }
        }
    }

    public function testDefaultSchemaSameNameTable()
    {
        list($defaultSchema, $otherSchema, $table) = $this->sameNameTableFixture();
        $context = $this->context();
        $rows = $context->query('SELECT * FROM ' . $context->quoteIdentifier($table));
        $this->assertTrue(is_array($rows), 'Unqualified SELECT must return rows');
        $this->assertCount(1, $rows, 'Unqualified SELECT must resolve to one seeded table');
        $visibleRow = array_change_key_case($rows[0], CASE_LOWER);
        $this->assertSame(array('id', 'default_label'), array_keys($visibleRow));
        $this->assertSame(11, (int) $visibleRow['id']);
        $this->assertSame('default_row', $visibleRow['default_label']);

        $fields = $this->readSchemaFields($table);
        $this->log('sqlserver_default_name_resolution', array('default_schema' => $defaultSchema,
            'other_schema' => $otherSchema, 'table' => $table, 'visible_columns' => array_keys($visibleRow)));
        $this->assertFieldsMatchCatalog($defaultSchema, $table, array_keys($visibleRow), $fields);

        // 当前 Schema 不含此表，搜索路径中的下一项才是实际目标，不能退回默认目录。
        $emptySchema = $context->uniqueName('empty_scope');
        $context->execute('CREATE SCHEMA ' . $context->quoteIdentifier($emptySchema));
        $context->trackObject('SCHEMA', $emptySchema);
        $context->releaseStatement();
        $pdo = $context->rawPDO();
        $prior = $pdo->query('SHOW search_path');
        try {
            $priorPath = $prior->fetchColumn();
        } finally {
            $prior->closeCursor();
        }
        try {
            $this->setSearchPath($pdo, $emptySchema . ', ' . $otherSchema . ', ' . $priorPath);
            $current = $pdo->query('SELECT current_schema()');
            try {
                $this->assertSame($emptySchema, $current->fetchColumn(), 'Empty Schema must be first in search_path');
            } finally {
                $current->closeCursor();
            }
            $rows = $context->query('SELECT * FROM ' . $context->quoteIdentifier($table));
            $this->assertCount(1, $rows, 'Unqualified SELECT must locate the table in the second Schema');
            $visibleRow = array_change_key_case($rows[0], CASE_LOWER);
            $this->assertSame(array('id', 'other_score'), array_keys($visibleRow));
            $this->assertSame(29, (int) $visibleRow['id']);
            $context->releaseStatement();
            $this->assertFieldsMatchCatalog($otherSchema, $table, array_keys($visibleRow), $this->readSchemaFields($table));
        } finally {
            $context->releaseStatement();
            $this->setSearchPath($pdo, $priorPath);
        }
    }

    private function setSearchPath(\PDO $pdo, $path)
    {
        $statement = $pdo->prepare("SELECT pg_catalog.set_config('search_path', :path, false)");
        try {
            $statement->bindValue(':path', $path, \PDO::PARAM_STR);
            $this->assertTrue($statement->execute(), 'Fixture must be able to set the session search_path');
        } finally {
            $statement->closeCursor();
        }
    }

    private function sameNameTableFixture()
    {
        if ($this->mode() !== 'sqlserver' || $this->backend() !== 'kingbase') {
            $this->notApplicable('Schema isolation is a Kingbase SQL Server metadata requirement; the original Sqlsrv Driver is not changed');
        }
        $context = $this->context();
        $statement = $context->rawPDO()->query('SELECT current_schema()');
        try {
            $defaultSchema = $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
        $this->assertTrue(is_string($defaultSchema) && $defaultSchema !== '', 'Fixture account requires a default schema');
        $otherSchema = $context->uniqueName('schema');
        $table = $context->uniqueName('same_table');
        $defaultTable = $context->quoteIdentifier($defaultSchema . '.' . $table);
        $otherTable = $context->quoteIdentifier($otherSchema . '.' . $table);

        $context->execute('CREATE SCHEMA ' . $context->quoteIdentifier($otherSchema));
        $context->trackObject('SCHEMA', $otherSchema);
        $context->execute('CREATE TABLE ' . $defaultTable . " ([id] INT PRIMARY KEY, [default_label] VARCHAR(30) DEFAULT 'default_value' NULL)");
        $context->trackObject('TABLE', $defaultSchema . '.' . $table);
        $context->execute('CREATE TABLE ' . $otherTable . ' ([id] INT PRIMARY KEY, [other_score] INT DEFAULT 29 NOT NULL)');
        $context->trackObject('TABLE', $otherSchema . '.' . $table);
        $context->execute('INSERT INTO ' . $defaultTable . " ([id], [default_label]) VALUES (11, 'default_row')");
        $context->execute('INSERT INTO ' . $otherTable . ' ([id], [other_score]) VALUES (29, 31)');

        // Confirm the same account can see both ordinary tables before judging the driver.
        $rows = $context->observe('SELECT table_schema FROM information_schema.tables '
            . 'WHERE table_name = :table_name AND (table_schema = :first_schema OR table_schema = :second_schema) '
            . "AND table_type = 'BASE TABLE'", array('table_name' => $table, 'first_schema' => $defaultSchema, 'second_schema' => $otherSchema));
        $visible = array();
        foreach ($rows as $row) {
            $row = array_change_key_case($row, CASE_LOWER);
            $visible[] = $row['table_schema'];
        }
        $expected = array($defaultSchema, $otherSchema);
        sort($expected);
        sort($visible);
        $this->assertSame($expected, $visible, 'Fixture must expose both ordinary tables to the same account');
        return array($defaultSchema, $otherSchema, $table);
    }

    private function readSchemaFields($name)
    {
        $context = $this->context();
        try {
            $fields = $context->getFields($name);
            $this->log('sqlserver_schema_metadata', array('name' => $name, 'fields' => $fields));
            return $fields;
        } finally {
            $context->releaseStatement();
        }
    }

    private function assertFieldsMatchCatalog($schema, $table, array $columns, $fields)
    {
        $rows = $this->context()->observe('SELECT column_name, data_type, column_default, is_nullable '
            . 'FROM information_schema.columns WHERE table_schema = :schema_name AND table_name = :table_name '
            . 'ORDER BY ordinal_position', array('schema_name' => $schema, 'table_name' => $table));
        $catalog = array();
        foreach ($rows as $row) {
            $row = array_change_key_case($row, CASE_LOWER);
            $catalog[$row['column_name']] = $row;
        }
        $this->assertSame($columns, array_keys($catalog), 'Independent catalog verifies the fixture in ' . $schema);
        $this->assertTrue(is_array($fields), 'Metadata API must return a field map');
        $names = array_keys($fields);
        sort($columns);
        sort($names);
        $this->assertSame($columns, $names, 'Returned fields must belong only to ' . $schema);
        foreach ($catalog as $name => $row) {
            $this->assertTrue(is_array($fields[$name]), 'Field metadata must be an array for ' . $name);
            $expected = array('name' => $name, 'type' => strtolower((string) $row['data_type']),
                'default' => $row['column_default'], 'notnull' => '' === (string) $row['is_nullable'],
                'primary' => false, 'autoinc' => false);
            foreach ($expected as $key => $value) {
                $this->assertTrue(array_key_exists($key, $fields[$name]), 'Missing original field property: ' . $key);
                $actual = $fields[$name][$key];
                $this->assertSame($value, $key === 'type' ? strtolower((string) $actual) : $actual,
                    $schema . '.' . $table . '.' . $name . ' / ' . $key);
            }
        }
    }
}
