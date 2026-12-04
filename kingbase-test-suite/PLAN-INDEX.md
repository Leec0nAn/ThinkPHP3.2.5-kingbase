# ThinkPHP 3.2.5 测试方案用例索引

索引按测试方案 v0.88 的功能和测试点整理；v0.89 补齐了源码导航。
本文件中的源码链接和运行命令均相对于本分支的 `kingbase-test-suite/`。

先按 [测试环境说明](README.md) 配置，再从下表选择模式和用例编号。以下两条命令是可直接运行的示例。
「验收」使用 `--delivery`；「单项运行」不带 `--delivery`，不会计入默认验收。
单项运行包含基础类型的独立验证或兼容性限制复现；出现限制或失败时请以日志和实际数据为准。

```bash
php runners/run_phpunit.php --run --delivery --framework thinkphp3.2.5 --mode mysql --case '2.1.1@thinkphp3.2.5'
php runners/run_phpunit.php --run --framework thinkphp3.2.5 --mode sqlserver --case 'coverage.basic-types.sqlserver.datetimeoffset@thinkphp3.2.5'
```

模式使用 `mysql`、`oracle` 或 `sqlserver`。若只想核对清单，将 `--run` 改成 `--list`，不会访问数据库。

方案中汇总列出的「原框架功能测试」，可用 `--list --delivery --group core` 查看验收方法；去掉 `--delivery` 可查看包括单项验证在内的完整清单。

## 框架接入

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `framework-access/` | [DriverLoadingTest.php](tests/thinkphp3.2.5/framework-access/DriverLoadingTest.php) | `testLoadKingbaseDriver()` | mysql、oracle、sqlserver | `2.1.1@thinkphp3.2.5` | 验收 |

## 连接与会话

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `connection-session/` | [DatabaseConnectorsTest.php](tests/thinkphp3.2.5/connection-session/DatabaseConnectorsTest.php) | `testMysqlDsnGeneration()` | mysql | `core.thinkphp3.2.5.DatabaseConnectorsTest::testMysqlDsnGeneration@thinkphp3.2.5` | 验收 |
| `connection-session/` | [KingbaseDsnGenerationTest.php](tests/thinkphp3.2.5/connection-session/KingbaseDsnGenerationTest.php) | `testOracleDsnGeneration()` | oracle | `adapter.connection.dsn.oracle@thinkphp3.2.5` | 验收 |
| `connection-session/` | [KingbaseDsnGenerationTest.php](tests/thinkphp3.2.5/connection-session/KingbaseDsnGenerationTest.php) | `testSqlServerDsnGeneration()` | sqlserver | `adapter.connection.dsn.sqlserver@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkphp3.2.5/connection-session/ConnectionLifecycleTest.php) | `testConnectDatabase()` | mysql、oracle、sqlserver | `2.2.1@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkphp3.2.5/connection-session/ConnectionLifecycleTest.php) | `testReuseConnection()` | mysql、oracle、sqlserver | `2.2.2@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkphp3.2.5/connection-session/ConnectionLifecycleTest.php) | `testReconnectAfterClose()` | mysql、oracle、sqlserver | `2.2.3@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkphp3.2.5/connection-session/ModeDetectionTest.php) | `testDetectModeAutomatically()` | mysql、oracle、sqlserver | `2.2.4@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkphp3.2.5/connection-session/ModeDetectionTest.php) | `testAcceptMatchingMode()` | mysql、oracle、sqlserver | `2.2.5@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkphp3.2.5/connection-session/ModeDetectionTest.php) | `testRejectInvalidMode()` | mysql、oracle、sqlserver | `2.2.6@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkphp3.2.5/connection-session/ModeDetectionTest.php) | `testRejectMismatchedMode()` | mysql、oracle、sqlserver | `2.2.7@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkphp3.2.5/connection-session/ModeConfigurationPriorityTest.php) | `testFactoryUsesGlobalMode()` | mysql、oracle、sqlserver | `edge.mode.factory@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkphp3.2.5/connection-session/ModeConfigurationPriorityTest.php) | `testDirectDriverModeOverridesGlobalMode()` | mysql、oracle、sqlserver | `edge.mode.explicit@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkphp3.2.5/connection-session/ModeConfigurationPriorityTest.php) | `testDirectDriverFallsBackToGlobalMode()` | mysql、oracle、sqlserver | `edge.mode.fallback@thinkphp3.2.5` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkphp3.2.5/connection-session/ModeConfigurationPriorityTest.php) | `testEmptyDirectModeUsesAutomaticDetection()` | mysql、oracle、sqlserver | `edge.mode.auto@thinkphp3.2.5` | 验收 |

## SQL生成与执行

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `sql-generation-execution/` | [SqlsrvPaginationTest.php](tests/thinkphp3.2.5/sql-generation-execution/SqlsrvPaginationTest.php) | `testPaginationWithOrder()` | sqlserver | `2.3.4@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [SqlsrvPaginationTest.php](tests/thinkphp3.2.5/sql-generation-execution/SqlsrvPaginationTest.php) | `testPaginationWithoutOrder()` | sqlserver | `2.3.5@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [StatementGenerationTest.php](tests/thinkphp3.2.5/sql-generation-execution/StatementGenerationTest.php) | `testFetchSqlWriteDoesNotExecute()` | mysql、oracle、sqlserver | `adapter.sql.fetch-write-sql@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkphp3.2.5/sql-generation-execution/oracle/WriteTransactionTest.php) | `testBatchInsertExplicitKeys()` | oracle | `thinkphp3.2.5.oracle.WriteTransactionTest::testBatchInsertExplicitKeys` | 验收 |
| `sql-generation-execution/` | [MysqlDuplicateUpdateTest.php](tests/thinkphp3.2.5/sql-generation-execution/MysqlDuplicateUpdateTest.php) | `testSingleDuplicateUpdatesOnlySelectedFields()` | mysql | `adapter.mysql.duplicate-update.single@thinkphp3.2.5` | 验收 |
| `sql-generation-execution/` | [MysqlDuplicateUpdateTest.php](tests/thinkphp3.2.5/sql-generation-execution/MysqlDuplicateUpdateTest.php) | `testBatchDuplicateUpdatesOnlySelectedFieldsAndInsertsNewRow()` | mysql | `adapter.mysql.duplicate-update.batch@thinkphp3.2.5` | 验收 |

## 元数据与主键

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testFieldNamesAndTypes()` | mysql | `2.4.1@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testNullableFlags()` | mysql | `2.4.2@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testDefaultValues()` | mysql | `2.4.3@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/OracleMetadataTest.php) | `testNullableFlags()` | oracle | `2.4.5@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/OracleMetadataTest.php) | `testDefaultSchemaSameNameTable()` | oracle | `2.4.7@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/SqlsrvMetadataTest.php) | `testOriginalFieldStructure()` | sqlserver | `2.4.9@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/SqlsrvMetadataTest.php) | `testQualifiedSchemaSameNameTables()` | sqlserver | `2.4.10@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/SqlsrvMetadataTest.php) | `testDefaultSchemaSameNameTable()` | sqlserver | `2.4.11@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/MysqlMetadataTest.php) | `testPrimaryAndAutoIncrementFlags()` | mysql | `2.4.4@thinkphp3.2.5` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkphp3.2.5/metadata-primary-key/OracleMetadataTest.php) | `testPrimaryKeyFlags()` | oracle | `2.4.6@thinkphp3.2.5` | 验收 |

## 事务与数据类型

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBinaryFieldTest.php) | `testBinaryValueWrite()` | mysql | `2.5.3@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBinaryFieldTest.php) | `testBlobQueryReturnsBytes()` | mysql | `2.5.4@thinkphp3.2.5` | 验收 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testBinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.binary@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testVarbinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.varbinary@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | mysql | `coverage.basic-types.mysql.char@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkphp3.2.5/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testTimestampRoundTrip()` | mysql | `coverage.basic-types.mysql.timestamp@thinkphp3.2.5` | 单项运行 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkphp3.2.5/transaction-data-types/ResultTypeCompatibilityTest.php) | `testMysqlScalarReturnTypes()` | mysql | `2.5.7@thinkphp3.2.5` | 验收 |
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
| `stored-programs-resultsets/` | [ProcedureQueryTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureQueryTest.php) | `testProcedureSingleResultSet()` | oracle | `3.1.7@thinkphp3.2.5` | 验收：由验收入口选择方案中的子场景。 |
| `stored-programs-resultsets/` | [ProcedureTransactionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureTransactionTest.php) | `testCommitProcedureWrites()` | mysql、oracle、sqlserver | `3.1.12@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [ProcedureTransactionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/ProcedureTransactionTest.php) | `testRollbackProcedureWrites()` | mysql、oracle、sqlserver | `3.1.13@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/CustomFunctionTest.php) | `testCreateAndCallCustomFunction()` | mysql、oracle、sqlserver | `3.3.1@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/CustomFunctionTest.php) | `testCustomFunctionInQuery()` | mysql、oracle、sqlserver | `3.3.2@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/CustomFunctionTest.php) | `testCustomFunctionInWrite()` | mysql、oracle、sqlserver | `3.3.3@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/CustomFunctionTest.php) | `testProcedureCallsCustomFunction()` | mysql、oracle、sqlserver | `3.3.4@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlJsonFunctionTest.php) | `testJsonInsertQuery()` | mysql | `3.2.1@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlJsonFunctionTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlJsonFunctionTest.php) | `testJsonInsertUpdate()` | mysql | `3.2.2@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [MysqlAnonymousBlockBoundaryTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/MysqlAnonymousBlockBoundaryTest.php) | `testMysqlStandaloneAnonymousBlockBoundary()` | mysql | `3.4.7@thinkphp3.2.5` | 验收：由验收入口选择方案中的子场景。 |
| `stored-programs-resultsets/` | [OracleAnonymousBlockTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/OracleAnonymousBlockTest.php) | `testAnonymousBlockDml()` | oracle | `3.4.1@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [OracleAnonymousBlockTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/OracleAnonymousBlockTest.php) | `testAnonymousBlockSelectInto()` | oracle | `3.4.2@thinkphp3.2.5` | 验收 |
| `stored-programs-resultsets/` | [OracleAnonymousBlockTest.php](tests/thinkphp3.2.5/stored-programs-resultsets/OracleAnonymousBlockTest.php) | `testAnonymousBlockInputAndRoutineCalls()` | oracle | `3.4.3@thinkphp3.2.5` | 验收 |
