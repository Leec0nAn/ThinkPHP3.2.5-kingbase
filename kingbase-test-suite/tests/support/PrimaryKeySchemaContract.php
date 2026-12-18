<?php
namespace KingbaseTestSuite\Support;

/** MySQL / Oracle：限定名和会话搜索路径下的字段及主键合同。 */
trait PrimaryKeySchemaContract
{
    abstract protected function readDeliverySchemaFields($table);

    protected function verifyQualifiedPrimaryKeySchema()
    {
        list(, $expected) = $this->preparePrimaryKeySchemaFixture();
        foreach ($expected as $qualified => $shape) {
            $this->assertSame($shape, $this->readPrimaryMetadataShape($qualified),
                '限定 Schema 时只读取目标表的字段和主键');
        }
    }

    // Issue #17：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认。
    // 关联 #11：MySQL 和 Oracle 验证 search_path 首个 Schema 无目标表时定位真实表及主键。
    protected function verifyDefaultPrimaryKeySchema()
    {
        list($table, $expected) = $this->preparePrimaryKeySchemaFixture();
        list($base, $other) = array_keys($expected);
        $this->assertUnqualifiedPrimaryKeyMetadata($table, $expected[$base], 11);

        $context = $this->context();
        $empty = strtolower($context->uniqueName('empty_scope'));
        $context->executeTrackedDdl('SCHEMA', $empty, 'CREATE SCHEMA ' . $context->quoteIdentifier($empty));
        $context->releaseStatement();
        $pdo = $context->rawPDO();
        $statement = $pdo->query('SHOW search_path');
        try {
            $previous = $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
        list($later) = explode('.', $other, 2);
        try {
            $this->setPrimaryMetadataSearchPath($pdo, $context->quoteIdentifier($empty) . ', '
                . $context->quoteIdentifier($later) . ', ' . $previous);
            $statement = $pdo->query('SELECT current_schema()');
            try {
                $this->assertSame($empty, strtolower($statement->fetchColumn()));
            } finally {
                $statement->closeCursor();
            }
            $this->assertUnqualifiedPrimaryKeyMetadata($table, $expected[$other], 12);
        } finally {
            $this->setPrimaryMetadataSearchPath($pdo, $previous);
        }
    }

    private function assertUnqualifiedPrimaryKeyMetadata($table, $shape, $expectedId)
    {
        $context = $this->context();
        $rows = $this->queryUnqualifiedMetadataFixture('SELECT * FROM ' . $context->quoteIdentifier($table));
        $this->assertCount(1, $rows);
        $row = array_change_key_case($rows[0], CASE_LOWER);
        $this->assertSame($expectedId, (int) $row['id'], '不限定表名的查询应命中搜索路径中首张可见表');
        $names = array_keys($row);
        sort($names);
        $this->assertSame(array_keys($shape), $names);
        $this->assertSame($shape, $this->readPrimaryMetadataShape($table),
            '不限定表名时，字段和主键应属于实际查询的同一张表');
    }

    private function setPrimaryMetadataSearchPath(\PDO $pdo, $path)
    {
        $statement = $pdo->prepare("SELECT pg_catalog.set_config('search_path', :path, false)");
        try {
            $this->assertTrue($statement->execute(array(':path' => $path)));
        } finally {
            $statement->closeCursor();
        }
    }

    private function preparePrimaryKeySchemaFixture()
    {
        if ($this->backend() !== 'kingbase' || !in_array($this->mode(), array('mysql', 'oracle'), true)) {
            $this->notApplicable('只验证 KingbaseES MySQL 和 Oracle 模式的元数据隔离');
        }

        $context = $this->context();
        $base = $this->readCurrentMetadataSchema();
        $this->assertTrue(is_string($base) && $base !== '', '测试连接必须能确定当前 Schema');
        // 搜索路径采用普通小写 Schema 名；Oracle 测试表名仍按原约定为大写。
        $other = strtolower($context->uniqueName('alt_schema'));
        $table = $context->uniqueName('same_table');
        $this->assertTrue(strtolower($base) !== strtolower($other));
        try {
            $context->executeTrackedDdl('SCHEMA', $other, 'CREATE SCHEMA ' . $context->quoteIdentifier($other));
        } catch (\PDOException $exception) {
            $state = isset($exception->errorInfo[0]) ? $exception->errorInfo[0] : $exception->getCode();
            if ($state === '42501') {
                throw new EnvironmentException('同名表用例需要 CREATE SCHEMA 权限', 0, $exception);
            }
            throw $exception;
        }

        // 交换两列的主键职责，并各设一个专属字段，避免只凭表名判断隔离。
        $currentTable = $base . '.' . $table;
        $otherTable = $other . '.' . $table;
        $fixtures = array(
            $currentTable => ' (id INTEGER PRIMARY KEY, ref_id INTEGER NOT NULL, local_only INTEGER)',
            $otherTable => ' (id INTEGER NOT NULL, ref_id INTEGER PRIMARY KEY, other_only INTEGER)',
        );
        $tables = array();
        $id = 11;
        foreach ($fixtures as $qualified => $columns) {
            $quoted = $context->quoteIdentifier($qualified);
            $tables[$qualified] = array(
                'ddl' => 'CREATE TABLE ' . $quoted . $columns,
                'seed' => 'INSERT INTO ' . $quoted . ' (id,ref_id) VALUES (' . $id . ',101)',
            );
            ++$id;
        }
        $this->installSameNameMetadataTables($tables);

        $this->verifySameNameCatalogVisibility(
            array($base, $other),
            'SELECT table_schema FROM information_schema.tables WHERE lower(table_name) = lower(:requested_table)',
            array('requested_table' => $table),
            '独立连接应能同时看到两张同名测试表',
            true
        );

        return array($table, $this->sameNameTablePrimaryFlags($currentTable, $otherTable));
    }

    private function readPrimaryMetadataShape($table)
    {
        $context = $this->context();
        try {
            $fields = $this->readDeliverySchemaFields($table);
        } finally {
            $context->releaseStatement();
        }
        $this->assertTrue(is_array($fields));
        $shape = array();
        foreach ($fields as $name => $info) {
            $this->assertTrue(is_array($info) && array_key_exists('primary', $info));
            $shape[strtolower($name)] = $info['primary'];
        }
        ksort($shape);
        $this->log('schema_metadata', array('table' => $table, 'primary_by_field' => $shape));
        return $shape;
    }
}
