# ThinkPHP 3.2.5 测试方案用例索引

按测试功能列出用例包、方法、适用模式和运行编号。
本文件中的源码链接和运行命令均相对于本分支的 `kingbase-test-suite/`。

先按 [测试环境说明](README.md) 配置，再从下表选择模式和用例编号。以下两条命令是可直接运行的示例。
「验收」使用 `--delivery`；「单项运行」不带 `--delivery`，不会计入默认验收。
单项运行包含基础类型的独立验证或兼容性限制复现；出现限制或失败时请以日志和实际数据为准。

```bash
php runners/run_phpunit.php --run --delivery --framework thinkphp3.2.5 --mode mysql --case 'adapter.entry.component-selection@thinkphp3.2.5'
php runners/run_phpunit.php --run --framework thinkphp3.2.5 --mode sqlserver --case 'coverage.basic-types.sqlserver.datetimeoffset@thinkphp3.2.5'
```

模式使用 `mysql`、`oracle` 或 `sqlserver`。若只想核对清单，将 `--run` 改成 `--list`，不会访问数据库。

方案中汇总列出的「原框架功能测试」，可用 `--list --delivery --group core` 查看验收方法；去掉 `--delivery` 可查看包括单项验证在内的完整清单。

## 框架接入

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `framework-access/` | [KingbaseEntrySelectionTest.php](tests/thinkphp3.2.5/framework-access/KingbaseEntrySelectionTest.php) | `testResolvesModeSpecificComponent()` | mysql、oracle、sqlserver | `adapter.entry.component-selection@thinkphp3.2.5` | 验收 |

## 连接与会话

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkphp3.2.5/connection-session/ConnectionLifecycleTest.php) | `testConnectDatabase()` | mysql、oracle、sqlserver | `2.2.1@thinkphp3.2.5` | 验收 |
| `connection-session/` | [KingbaseDsnGenerationTest.php](tests/thinkphp3.2.5/connection-session/KingbaseDsnGenerationTest.php) | `testOracleDsnGeneration()` | oracle | `adapter.connection.dsn.oracle@thinkphp3.2.5` | 验收 |
| `connection-session/` | [KingbaseDsnGenerationTest.php](tests/thinkphp3.2.5/connection-session/KingbaseDsnGenerationTest.php) | `testSqlServerDsnGeneration()` | sqlserver | `adapter.connection.dsn.sqlserver@thinkphp3.2.5` | 验收 |
| `connection-session/` | [KingbaseDsnGenerationTest.php](tests/thinkphp3.2.5/connection-session/KingbaseDsnGenerationTest.php) | `testMysqlDsnGeneration()` | mysql | `adapter.connection.dsn.mysql@thinkphp3.2.5` | 验收 |
| `connection-session/` | [KingbaseConnectionFailureTest.php](tests/thinkphp3.2.5/connection-session/KingbaseConnectionFailureTest.php) | `testConnectorReportsUnreachableEndpoint()` | mysql | `adapter.connection.unreachable@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkphp3.2.5/connection-session/ConnectionLifecycleTest.php) | `testReuseConnection()` | mysql、oracle、sqlserver | `2.2.2@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkphp3.2.5/connection-session/ConnectionLifecycleTest.php) | `testReconnectAfterClose()` | mysql、oracle、sqlserver | `2.2.3@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkphp3.2.5/connection-session/ModeDetectionTest.php) | `testRejectInvalidMode()` | mysql | `2.2.6@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkphp3.2.5/connection-session/ModeDetectionTest.php) | `testRejectMismatchedMode()` | mysql、oracle、sqlserver | `2.2.7@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkphp3.2.5/connection-session/ModeConfigurationPriorityTest.php) | `testFactoryUsesGlobalMode()` | mysql、oracle、sqlserver | `edge.mode.factory@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkphp3.2.5/connection-session/ModeConfigurationPriorityTest.php) | `testDirectDriverModeOverridesGlobalMode()` | mysql、oracle、sqlserver | `edge.mode.explicit@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkphp3.2.5/connection-session/ModeConfigurationPriorityTest.php) | `testDirectDriverFallsBackToGlobalMode()` | mysql、oracle、sqlserver | `edge.mode.fallback@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkphp3.2.5/connection-session/ModeConfigurationPriorityTest.php) | `testEmptyDirectModeUsesAutomaticDetection()` | mysql、oracle、sqlserver | `edge.mode.auto@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkphp3.2.5/connection-session/ConnectionLifecycleTest.php) | `testReconnectRejectsMismatchedServerMode()` | mysql、oracle、sqlserver | `adapter.connection.reconnect-mode-mismatch@thinkphp3.2.5` | 验收 |

## SQL生成与执行

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `sql-generation-execution/` | [StatementGenerationTest.php](tests/thinkphp3.2.5/sql-generation-execution/StatementGenerationTest.php) | `testForceIndexFollowsDialect()` | mysql、oracle、sqlserver | `adapter.sql.force-index-by-mode@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [StatementGenerationTest.php](tests/thinkphp3.2.5/sql-generation-execution/StatementGenerationTest.php) | `testSqlsrvUpdateOptions()` | sqlserver | `adapter.sqlsrv.update-options@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [StatementGenerationTest.php](tests/thinkphp3.2.5/sql-generation-execution/StatementGenerationTest.php) | `testSqlsrvDeleteOptions()` | sqlserver | `adapter.sqlsrv.delete-options@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [StatementGenerationTest.php](tests/thinkphp3.2.5/sql-generation-execution/StatementGenerationTest.php) | `testFetchSqlWriteDoesNotExecute()` | mysql、oracle、sqlserver | `adapter.sql.fetch-write-sql@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [MysqlReplaceWriteTest.php](tests/thinkphp3.2.5/sql-generation-execution/MysqlReplaceWriteTest.php) | `testSingleAndBatchReplaceWrites()` | mysql | `adapter.sql.mysql.replace-write@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [DbTest.php](tests/thinkphp3.2.5/sql-generation-execution/DbTest.php) | `testWhereIn()` | mysql | `core.thinkphp3.2.5.DbTest::testWhereIn@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/oracle/` | [QueryExpressionTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/QueryExpressionTest.php) | `testWhereIn()` | oracle | `thinkphp3.2.5.oracle.QueryExpressionTest::testWhereIn` | 验收 |
| `sql-generation-execution/oracle/` | [QueryExpressionTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/QueryExpressionTest.php) | `testSelectProjection()` | oracle | `thinkphp3.2.5.oracle.QueryExpressionTest::testSelectProjection` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testInCondition()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testInCondition` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testFieldProjection()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testFieldProjection` | 验收 |
| `sql-generation-execution/` | [QueryBuilderAdvancedTest.php](tests/thinkphp3.2.5/sql-generation-execution/QueryBuilderAdvancedTest.php) | `testFieldAlias()` | mysql | `core.thinkphp3.2.5.QueryBuilderAdvancedTest::testFieldAlias@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [QueryBuilderAdvancedTest.php](tests/thinkphp3.2.5/sql-generation-execution/QueryBuilderAdvancedTest.php) | `testSimpleJoin()` | mysql | `core.thinkphp3.2.5.QueryBuilderAdvancedTest::testSimpleJoin@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [QueryBuilderAdvancedTest.php](tests/thinkphp3.2.5/sql-generation-execution/QueryBuilderAdvancedTest.php) | `testSubQuery()` | mysql | `core.thinkphp3.2.5.QueryBuilderAdvancedTest::testSubQuery@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [QueryBuilderAdvancedTest.php](tests/thinkphp3.2.5/sql-generation-execution/QueryBuilderAdvancedTest.php) | `testAggregateQueries()` | mysql | `core.thinkphp3.2.5.QueryBuilderAdvancedTest::testAggregateQueries@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [QueryBuilderAdvancedTest.php](tests/thinkphp3.2.5/sql-generation-execution/QueryBuilderAdvancedTest.php) | `testUnionQueries()` | mysql | `core.thinkphp3.2.5.QueryBuilderAdvancedTest::testUnionQueries@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/oracle/` | [AggregateJoinTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/AggregateJoinTest.php) | `testInnerJoin()` | oracle | `thinkphp3.2.5.oracle.AggregateJoinTest::testInnerJoin` | 验收 |
| `sql-generation-execution/oracle/` | [AggregateJoinTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/AggregateJoinTest.php) | `testSubQuery()` | oracle | `thinkphp3.2.5.oracle.AggregateJoinTest::testSubQuery` | 验收 |
| `sql-generation-execution/oracle/` | [AggregateJoinTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/AggregateJoinTest.php) | `testGroupHaving()` | oracle | `thinkphp3.2.5.oracle.AggregateJoinTest::testGroupHaving` | 验收 |
| `sql-generation-execution/oracle/` | [AggregateJoinTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/AggregateJoinTest.php) | `testUnionAll()` | oracle | `thinkphp3.2.5.oracle.AggregateJoinTest::testUnionAll` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testInnerJoin()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testInnerJoin` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testSubQuery()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testSubQuery` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testHaving()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testHaving` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testUnion()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testUnion` | 验收 |
| `sql-generation-execution/oracle/` | [OracleUnionBuilderTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/OracleUnionBuilderTest.php) | `testUnionAllIncludesBothQueries()` | oracle | `regression.oracle.union-both-queries@thinkphp3.2.5` | 单项运行 |
| `sql-generation-execution/` | [SqlsrvPaginationTest.php](tests/thinkphp3.2.5/sql-generation-execution/SqlsrvPaginationTest.php) | `testPaginationWithOrder()` | sqlserver | `2.3.4@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [SqlsrvPaginationTest.php](tests/thinkphp3.2.5/sql-generation-execution/SqlsrvPaginationTest.php) | `testPaginationWithoutOrder()` | sqlserver | `2.3.5@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [SqlsrvPaginationTest.php](tests/thinkphp3.2.5/sql-generation-execution/SqlsrvPaginationTest.php) | `testPaginationWithOrderExpression()` | sqlserver | `adapter.sqlsrv.order-expression-pagination@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [QueryBuilderAdvancedTest.php](tests/thinkphp3.2.5/sql-generation-execution/QueryBuilderAdvancedTest.php) | `testLimitWithOffset()` | mysql | `core.thinkphp3.2.5.QueryBuilderAdvancedTest::testLimitWithOffset@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/oracle/` | [PaginationTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/PaginationTest.php) | `testLimitOffset()` | oracle | `thinkphp3.2.5.oracle.PaginationTest::testLimitOffset` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testLimitOffset()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testLimitOffset` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/WriteTransactionTest.php) | `testBatchInsertExplicitKeys()` | oracle | `thinkphp3.2.5.oracle.WriteTransactionTest::testBatchInsertExplicitKeys` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/WriteTransactionTest.php) | `testInsertExplicitPrimaryKey()` | oracle | `thinkphp3.2.5.oracle.WriteTransactionTest::testInsertExplicitPrimaryKey` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/WriteTransactionTest.php) | `testUpdateByCondition()` | oracle | `thinkphp3.2.5.oracle.WriteTransactionTest::testUpdateByCondition` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/WriteTransactionTest.php) | `testDeleteByPrimaryKey()` | oracle | `thinkphp3.2.5.oracle.WriteTransactionTest::testDeleteByPrimaryKey` | 验收 |
| `sql-generation-execution/` | [MysqlDuplicateUpdateTest.php](tests/thinkphp3.2.5/sql-generation-execution/MysqlDuplicateUpdateTest.php) | `testSingleDuplicateUpdatesOnlySelectedFields()` | mysql | `adapter.mysql.duplicate-update.single@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [MysqlDuplicateUpdateTest.php](tests/thinkphp3.2.5/sql-generation-execution/MysqlDuplicateUpdateTest.php) | `testBatchDuplicateUpdatesOnlySelectedFieldsAndInsertsNewRow()` | mysql | `adapter.mysql.duplicate-update.batch@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ModelTest.php](tests/thinkphp3.2.5/sql-generation-execution/ModelTest.php) | `testCreate()` | mysql | `core.thinkphp3.2.5.ModelTest::testCreate@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ModelTest.php](tests/thinkphp3.2.5/sql-generation-execution/ModelTest.php) | `testUpdate()` | mysql | `core.thinkphp3.2.5.ModelTest::testUpdate@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ModelTest.php](tests/thinkphp3.2.5/sql-generation-execution/ModelTest.php) | `testDelete()` | mysql | `core.thinkphp3.2.5.ModelTest::testDelete@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testModelCreate()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testModelCreate` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testUpdate()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testUpdate` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testDelete()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testDelete` | 验收 |
| `sql-generation-execution/` | [MysqlAcceptedWritesTest.php](tests/thinkphp3.2.5/sql-generation-execution/MysqlAcceptedWritesTest.php) | `testBatchWriteValues()` | mysql | `acceptance.mysql.batch-write@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerAcceptedWritesTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerAcceptedWritesTest.php) | `testBatchWriteValues()` | sqlserver | `acceptance.sqlserver.batch-write@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkphp3.2.5/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testNamedBindingUsesNameRatherThanOrder()` | mysql、oracle、sqlserver | `edge.bind.order@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkphp3.2.5/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testDistinctCaseParameterNames()` | mysql、oracle、sqlserver | `edge.bind.case@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkphp3.2.5/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testQuestionNamedAndDollarMarkersInString()` | mysql、oracle、sqlserver | `edge.bind.literal@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkphp3.2.5/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testMarkersInLineComment()` | mysql、oracle、sqlserver | `edge.bind.line-comment@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkphp3.2.5/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testMarkersInBlockComment()` | mysql、oracle、sqlserver | `edge.bind.block-comment@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkphp3.2.5/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testBoundArithmeticExpression()` | mysql、oracle、sqlserver | `edge.bind.arithmetic@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkphp3.2.5/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testRejectMissingNamedBinding()` | mysql、oracle、sqlserver | `regression.binding.missing-named@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [DbTest.php](tests/thinkphp3.2.5/sql-generation-execution/DbTest.php) | `testException()` | mysql | `core.thinkphp3.2.5.DbTest::testException@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/WriteTransactionTest.php) | `testInvalidQuery()` | oracle | `thinkphp3.2.5.oracle.WriteTransactionTest::testInvalidQuery` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testInvalidQuery()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testInvalidQuery` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testInsert()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testInsert` | 验收 |
| `connection-session/` | [ConnectionTest.php](tests/thinkphp3.2.5/connection-session/ConnectionTest.php) | `testExecuteSelect()` | mysql | `core.thinkphp3.2.5.ConnectionTest::testExecuteSelect@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/oracle/` | [ConnectionMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/oracle/ConnectionMetadataTest.php) | `testExecuteQuery()` | oracle | `thinkphp3.2.5.oracle.ConnectionMetadataTest::testExecuteQuery` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testSelectAll()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testSelectAll` | 验收 |

## 元数据与主键

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testFullFieldTypesAndColumnComment()` | mysql | `adapter.metadata.mysql.full-field-structure@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testQuotedAndExpressionDefaults()` | mysql | `adapter.metadata.mysql.default-expressions@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testReadTableNamesInSpecifiedSchema()` | mysql | `adapter.metadata.mysql.specified-schema-tables@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testFieldNamesAndTypes()` | mysql | `2.4.1@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ConnectionTest.php](tests/thinkphp3.2.5/connection-session/ConnectionTest.php) | `testGetTables()` | mysql | `core.thinkphp3.2.5.ConnectionTest::testGetTables@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/oracle/` | [ConnectionMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/oracle/ConnectionMetadataTest.php) | `testReadTableNames()` | oracle | `thinkphp3.2.5.oracle.ConnectionMetadataTest::testReadTableNames` | 验收 |
| `metadata-primary-key/oracle/` | [ConnectionMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/oracle/ConnectionMetadataTest.php) | `testReadFieldNames()` | oracle | `thinkphp3.2.5.oracle.ConnectionMetadataTest::testReadFieldNames` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testGetTables()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testGetTables` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testNullableFlags()` | mysql | `2.4.2@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testDefaultValues()` | mysql | `2.4.3@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/OracleMetadataTest.php) | `testNullableFlags()` | oracle | `2.4.5@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/OracleMetadataTest.php) | `testDefaultSchemaSameNameTable()` | oracle | `2.4.7@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/OracleMetadataTest.php) | `testExplicitDefaultMetadata()` | oracle | `adapter.metadata.oracle-explicit-default@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/SqlsrvMetadataTest.php) | `testOriginalFieldStructure()` | sqlserver | `2.4.9@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/SqlsrvMetadataTest.php) | `testQualifiedSchemaSameNameTables()` | sqlserver | `2.4.10@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/SqlsrvMetadataTest.php) | `testQualifiedSchemaTableNameVariants()` | sqlserver | `adapter.metadata.sqlsrv.qualified-table-name-variants@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/SqlsrvMetadataTest.php) | `testDefaultSchemaSameNameTable()` | sqlserver | `2.4.11@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [SchemaMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/SchemaMetadataTest.php) | `testQualifiedSchemaSameNameTables()` | mysql、oracle | `adapter.metadata.qualified-schema@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [SchemaMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/SchemaMetadataTest.php) | `testDefaultSchemaSameNameTable()` | mysql、oracle | `adapter.metadata.current-schema@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testPrimaryAndAutoIncrementFlags()` | mysql | `2.4.4@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/OracleMetadataTest.php) | `testPrimaryKeyFlags()` | oracle | `2.4.6@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testPrimaryMetadata()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testPrimaryMetadata` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testIdentityMetadata()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testIdentityMetadata` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testIdentityReturn()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testIdentityReturn` | 验收 |
| `connection-session/` | [ConnectionTest.php](tests/thinkphp3.2.5/connection-session/ConnectionTest.php) | `testGetLastInsertId()` | mysql | `core.thinkphp3.2.5.ConnectionTest::testGetLastInsertId@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerAcceptedWritesTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerAcceptedWritesTest.php) | `testExplicitKeyWriteValues()` | sqlserver | `acceptance.sqlserver.explicit-key-write@thinkphp3.2.5` | 验收 |

## 事务与数据类型

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkphp3.2.5/transaction-data-types/ResultTypeCompatibilityTest.php) | `testMysqlFloatPrecision()` | mysql | `adapter.mysql.float-precision@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkphp3.2.5/transaction-data-types/TransactionControlTest.php) | `testNestedTransactionOuterRollback()` | oracle、sqlserver | `adapter.transaction.nested-outer-rollback@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkphp3.2.5/transaction-data-types/TransactionControlTest.php) | `testNestedTransactionOuterCommit()` | mysql、oracle、sqlserver | `adapter.transaction.nested-outer-commit@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkphp3.2.5/transaction-data-types/TransactionControlTest.php) | `testCommitTransaction()` | mysql、oracle、sqlserver | `2.5.1@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkphp3.2.5/transaction-data-types/TransactionControlTest.php) | `testRollbackTransaction()` | mysql、oracle、sqlserver | `2.5.2@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkphp3.2.5/transaction-data-types/TransactionControlTest.php) | `testMysqlFailedWriteRollback()` | mysql | `adapter.transaction.mysql-failed-write-rollback@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ConnectionTest.php](tests/thinkphp3.2.5/connection-session/ConnectionTest.php) | `testNestedTransactions()` | mysql | `core.thinkphp3.2.5.ConnectionTest::testNestedTransactions@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/WriteTransactionTest.php) | `testRollbackOnDuplicateKey()` | oracle | `thinkphp3.2.5.oracle.WriteTransactionTest::testRollbackOnDuplicateKey` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkphp3.2.5/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testFailedWriteRollback()` | sqlserver | `thinkphp3.2.5.sqlserver.SqlServerCoreTest::testFailedWriteRollback` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBinaryFieldTest.php) | `testBinaryValueWrite()` | mysql | `2.5.3@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBinaryFieldTest.php) | `testBlobQueryReturnsBytes()` | mysql | `2.5.4@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBinaryFieldTest.php) | `testTinyBlobBoundRoundTrip()` | mysql | `adapter.mysql.tinyblob-roundtrip@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBinaryFieldTest.php) | `testMediumBlobBoundRoundTrip()` | mysql | `adapter.mysql.mediumblob-roundtrip@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBinaryFieldTest.php) | `testLongBlobBoundRoundTrip()` | mysql | `adapter.mysql.longblob-roundtrip@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testBinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.binary@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testVarbinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.varbinary@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | mysql | `coverage.basic-types.mysql.char@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testTimestampRoundTrip()` | mysql | `coverage.basic-types.mysql.timestamp@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkphp3.2.5/transaction-data-types/ResultTypeCompatibilityTest.php) | `testMysqlScalarReturnTypes()` | mysql | `2.5.7@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBinaryFieldTest.php) | `testBlobBatchBindingAndUpdate()` | mysql | `adapter.mysql.blob-batch-update@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBinaryFieldTest.php) | `testBlobHexExpressionWrite()` | mysql | `adapter.mysql.blob-hex-expression@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [OracleBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/OracleBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | oracle | `coverage.basic-types.oracle.char@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [OracleBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/OracleBasicTypeRoundTripTest.php) | `testTimestampRoundTrip()` | oracle | `coverage.basic-types.oracle.timestamp@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [OracleBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/OracleBasicTypeRoundTripTest.php) | `testTimestampWithTimeZoneRoundTrip()` | oracle | `coverage.basic-types.oracle.timestamp-with-time-zone@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkphp3.2.5/transaction-data-types/ResultTypeCompatibilityTest.php) | `testOracleResultValues()` | oracle | `acceptance.oracle.result-values@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/SqlServerBasicTypeRoundTripTest.php) | `testBinaryRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.binary@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/SqlServerBasicTypeRoundTripTest.php) | `testVarbinaryRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.varbinary@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/SqlServerBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.char@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/SqlServerBasicTypeRoundTripTest.php) | `testVarcharRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.varchar@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [SqlServerDateTimeTest.php](tests/thinkphp3.2.5/transaction-data-types/SqlServerDateTimeTest.php) | `testDateRoundTrip()` | sqlserver | `regression.sqlserver.date-round-trip@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [SqlServerDateTimeTest.php](tests/thinkphp3.2.5/transaction-data-types/SqlServerDateTimeTest.php) | `testDateTime2RoundTrip()` | sqlserver | `regression.sqlserver.datetime2-round-trip@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [SqlServerDateTimeTest.php](tests/thinkphp3.2.5/transaction-data-types/SqlServerDateTimeTest.php) | `testDateTimeOffsetDeclarationPrecisions()` | sqlserver | `coverage.basic-types.sqlserver.datetimeoffset@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkphp3.2.5/transaction-data-types/ResultTypeCompatibilityTest.php) | `testSqlsrvDefaultIntegerReturn()` | sqlserver | `2.5.9@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkphp3.2.5/transaction-data-types/ResultTypeCompatibilityTest.php) | `testSqlsrvScalarReturnTypes()` | sqlserver | `adapter.sqlsrv.scalar-return@thinkphp3.2.5` | 验收 |

## 非需求模块

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `stored-programs-resultsets/` | [ResultSetBoundaryTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ResultSetBoundaryTest.php) | `testThinkphpProcedureUnsupportedModes()` | oracle、sqlserver | `3.5.10@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MultiResultReadTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MultiResultReadTest.php) | `testReadTwoResultSets()` | mysql | `3.5.1@thinkphp3.2.5` | 单项运行 |
| `stored-programs-resultsets/` | [MultiResultReadTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MultiResultReadTest.php) | `testNestedProcedureResultSets()` | mysql | `3.5.4@thinkphp3.2.5` | 单项运行 |
| `stored-programs-resultsets/` | [SqlServerStatementBatchTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/SqlServerStatementBatchTest.php) | `testSqlServerBatchDmlAndVariables()` | sqlserver | `3.4.5@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [SqlServerStatementBatchTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/SqlServerStatementBatchTest.php) | `testSqlServerBatchLiteralProcedureInput()` | sqlserver | `edge.batch.literal-input@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [SqlServerStatementBatchTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/SqlServerStatementBatchTest.php) | `testSqlServerBatchQueryWithVariable()` | sqlserver | `3.4.6@thinkphp3.2.5` | 单项运行 |
| `stored-programs-resultsets/` | [IndependentSqlStatementsTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/IndependentSqlStatementsTest.php) | `testReadTwoIndependentSelectStatements()` | mysql、oracle、sqlserver | `coverage.batch.independent-select@thinkphp3.2.5` | 单项运行 |
| `stored-programs-resultsets/` | [IndependentSqlStatementsTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/IndependentSqlStatementsTest.php) | `testExecuteTwoIndependentInsertStatements()` | mysql、oracle | `coverage.batch.independent-insert@thinkphp3.2.5` | 单项运行 |
| `stored-programs-resultsets/` | [IndependentSqlStatementsTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/IndependentSqlStatementsTest.php) | `testExecuteTwoIndependentInsertStatements()` | sqlserver | `coverage.batch.independent-insert@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureCallTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureCallTest.php) | `testProcedureWithoutParameters()` | mysql、oracle、sqlserver | `3.1.1@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureCallTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureCallTest.php) | `testProcedureInputParameters()` | mysql、oracle、sqlserver | `3.1.2@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureCallTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureCallTest.php) | `testProcedureRepeatedCalls()` | mysql、oracle、sqlserver | `3.1.3@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureDmlTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureDmlTest.php) | `testProcedureInsertRecord()` | mysql、oracle、sqlserver | `3.1.4@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureDmlTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureDmlTest.php) | `testProcedureUpdateRecord()` | mysql、oracle、sqlserver | `3.1.5@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureDmlTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureDmlTest.php) | `testProcedureDeleteRecord()` | mysql、oracle、sqlserver | `3.1.6@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureErrorTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureErrorTest.php) | `testInvalidProcedureCall()` | mysql、oracle、sqlserver | `3.1.14@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureErrorTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureErrorTest.php) | `testProcedureInternalSqlError()` | mysql、oracle | `3.1.15@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureErrorTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureErrorTest.php) | `testProcedureInternalSqlError()` | sqlserver | `3.1.15@thinkphp3.2.5` | 单项运行 |
| `stored-programs-resultsets/` | [ProcedureNestedCallTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureNestedCallTest.php) | `testTwoLevelProcedureWrites()` | mysql、oracle、sqlserver | `3.1.10@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureNestedCallTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureNestedCallTest.php) | `testThreeLevelProcedureWrites()` | mysql、oracle、sqlserver | `3.1.11@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureParameterTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureParameterTest.php) | `testProcedureOutParameter()` | mysql、oracle | `3.1.8@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureParameterTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureParameterTest.php) | `testProcedureInOutParameter()` | mysql、oracle | `3.1.9@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureParameterTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureParameterTest.php) | `testSqlServerOutputValueStored()` | sqlserver | `coverage.procedure.sqlserver-output-value-stored@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureParameterTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureParameterTest.php) | `testSqlServerInOutValueStored()` | sqlserver | `coverage.procedure.sqlserver-inout-value-stored@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureQueryTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureQueryTest.php) | `testProcedureSingleResultSet()` | oracle | `3.1.7@thinkphp3.2.5` | 验收：由验收入口选择方案中的子场景。 |
| `stored-programs-resultsets/` | [ProcedureQueryTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureQueryTest.php) | `testProcedureReadsAndWritesResult()` | mysql、sqlserver | `coverage.procedure.read-then-write@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureTransactionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureTransactionTest.php) | `testCommitProcedureWrites()` | mysql、oracle、sqlserver | `3.1.12@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureTransactionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureTransactionTest.php) | `testRollbackProcedureWrites()` | mysql、oracle、sqlserver | `3.1.13@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/CustomFunctionTest.php) | `testCreateAndCallCustomFunction()` | mysql、oracle、sqlserver | `3.3.1@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/CustomFunctionTest.php) | `testCustomFunctionInQuery()` | mysql、oracle、sqlserver | `3.3.2@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/CustomFunctionTest.php) | `testCustomFunctionInWrite()` | mysql、oracle、sqlserver | `3.3.3@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/CustomFunctionTest.php) | `testProcedureCallsCustomFunction()` | mysql、oracle、sqlserver | `3.3.4@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlJsonFunctionTest.php) | `testJsonInsertQuery()` | mysql | `3.2.1@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlJsonFunctionTest.php) | `testJsonInsertUpdate()` | mysql | `3.2.2@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testJsonModifyLiteral()` | sqlserver | `functions.sqlserver.json-modify-literal@thinkphp3.2.5` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testJsonModifyLiteralUpdate()` | sqlserver | `functions.sqlserver.json-modify-literal-update@thinkphp3.2.5` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testJsonValueLiteral()` | sqlserver | `functions.sqlserver.json-value-literal@thinkphp3.2.5` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testJsonValueColumn()` | sqlserver | `functions.sqlserver.json-value-column@thinkphp3.2.5` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testIsJsonValid()` | sqlserver | `functions.sqlserver.isjson-valid@thinkphp3.2.5` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testIsJsonInvalid()` | sqlserver | `functions.sqlserver.isjson-invalid@thinkphp3.2.5` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testFindInSetLiteral()` | mysql | `functions.mysql.find-in-set-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testFindInSetBound()` | mysql | `functions.mysql.find-in-set-bound@thinkphp3.2.5` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonSetLiteral()` | mysql | `functions.mysql.json-set-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonSetBound()` | mysql | `functions.mysql.json-set-bound@thinkphp3.2.5` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonInsertBound()` | mysql | `functions.mysql.json-insert-bound@thinkphp3.2.5` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonReplaceLiteral()` | mysql | `functions.mysql.json-replace-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonReplaceBound()` | mysql | `functions.mysql.json-replace-bound@thinkphp3.2.5` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonObjectLiteral()` | mysql | `functions.mysql.json-object-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonObjectBound()` | mysql | `functions.mysql.json-object-bound@thinkphp3.2.5` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonArrayLiteral()` | mysql | `functions.mysql.json-array-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonArrayBound()` | mysql | `functions.mysql.json-array-bound@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testConcatLiteral()` | mysql | `functions.mysql.concat-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testConcatBound()` | mysql | `functions.mysql.concat-bound@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testConcatWsLiteral()` | mysql | `functions.mysql.concat-ws-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testConcatLiteral()` | oracle、sqlserver | `functions.common.concat-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testConcatBound()` | oracle、sqlserver | `functions.common.concat-bound@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testJsonArrayLiteral()` | oracle | `functions.oracle.json-array-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testJsonArrayBound()` | oracle | `functions.oracle.json-array-bound@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testOracleNvl()` | oracle | `functions.oracle.nvl@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testOracleDecode()` | oracle | `functions.oracle.decode@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testOracleToChar()` | oracle | `functions.oracle.to-char@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testOracleAddMonths()` | oracle | `functions.oracle.add-months@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testSqlServerIsNull()` | sqlserver | `functions.sqlserver.is-null@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testSqlServerLen()` | sqlserver | `functions.sqlserver.len@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testSqlServerDateAdd()` | sqlserver | `functions.sqlserver.date-add@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testSqlServerDateDiff()` | sqlserver | `functions.sqlserver.date-diff@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testConcatWsLiteral()` | oracle、sqlserver | `functions.common.concat-ws-literal@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/BuiltinFunctionTest.php) | `testConcatWsBound()` | oracle | `functions.oracle.concat-ws-bound@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testConcatWsBound()` | mysql | `functions.mysql.concat-ws-bound@thinkphp3.2.5` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlAnonymousBlockBoundaryTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlAnonymousBlockBoundaryTest.php) | `testMysqlStandaloneAnonymousBlockBoundary()` | mysql | `3.4.7@thinkphp3.2.5` | 验收：由验收入口选择方案中的子场景。 |
| `stored-programs-resultsets/` | [OracleAnonymousBlockTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/OracleAnonymousBlockTest.php) | `testAnonymousBlockDml()` | oracle | `3.4.1@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [OracleAnonymousBlockTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/OracleAnonymousBlockTest.php) | `testAnonymousBlockSelectInto()` | oracle | `3.4.2@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [OracleAnonymousBlockTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/OracleAnonymousBlockTest.php) | `testAnonymousBlockInputAndRoutineCalls()` | oracle | `3.4.3@thinkphp3.2.5` | 验收 |
