<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;

/** 验证金仓 SQL Server 模式下，Model 读写日期和毫秒精度的时间值。 */
class SqlServerDateTimeTest extends ThinkPHP32TestCase
{
    public function testDateRoundTrip()
    {
        $this->assertRoundTrip('calendar_day', 'DATE', '2024-02-29');
    }

    public function testDateTime2RoundTrip()
    {
        $this->assertRoundTrip('date_time', 'DATETIME2(3)', '2024-02-29 12:34:56.123');
    }

    public function testDateTimeOffsetDeclarationPrecisions()
    {
        if ($this->mode() !== 'sqlserver' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 SQL Server 兼容模式的 DATETIMEOFFSET 建表边界');
        }

        $failures = array();
        $declarations = array('DATETIMEOFFSET');
        for ($precision = 0; $precision <= 7; ++$precision) {
            $declarations[] = 'DATETIMEOFFSET(' . $precision . ')';
        }

        foreach ($declarations as $index => $declaration) {
            $context = null;
            $details = array('declaration' => $declaration, 'status' => 'FAIL');
            try {
                // 每项独立连接并在结束时关闭，避免一次 DDL 错误影响其余精度。
                $context = $this->context()->newContext();
                $table = $context->uniqueName('dto_' . $index);
                $quoted = $context->quoteIdentifier($table);
                $pdo = $context->rawPDO();
                $schemaStatement = $pdo->query('SELECT current_schema()');
                $schema = $schemaStatement->fetchColumn();
                $schemaStatement->closeCursor();
                $this->assertTrue(is_string($schema) && $schema !== '', '必须取得实际建表连接的 Schema');

                $catalogSql = 'SELECT COUNT(*) FROM information_schema.tables'
                    . ' WHERE table_schema = :schema_name AND table_name = :table_name';
                $catalogBind = array('schema_name' => $schema, 'table_name' => $table);
                $catalog = $context->observerPDO()->prepare($catalogSql);
                $catalog->execute($catalogBind);
                $before = (int) $catalog->fetchColumn();
                $catalog->closeCursor();
                $this->assertSame(0, $before, '唯一测试表不得与已有对象重名');

                $ddl = 'CREATE TABLE ' . $quoted
                    . ' ([id] INT NOT NULL PRIMARY KEY, [time_value] ' . $declaration . ')';
                $details['table'] = $schema . '.' . $table;
                $details['sql'] = $ddl;
                $this->log('DATETIMEOFFSET_DDL', $details);
                $returned = null;
                $error = null;
                try {
                    $returned = $context->execute($ddl);
                } catch (\Exception $caught) {
                    $error = $caught;
                }

                // TP 可能返回 false 而不抛异常，保留语句级与连接级诊断。
                $details['return'] = $returned;
                $details['pdo_error_info'] = $pdo->errorInfo();
                $details['statement_error_info'] = array();
                $reflection = new \ReflectionObject($context->driver());
                while ($reflection) {
                    if ($reflection->hasProperty('PDOStatement')) {
                        $property = $reflection->getProperty('PDOStatement');
                        $property->setAccessible(true);
                        $statement = $property->getValue($context->driver());
                        if ($statement instanceof \PDOStatement) {
                            $details['statement_error_info'] = $statement->errorInfo();
                        }
                        break;
                    }
                    $reflection = $reflection->getParentClass();
                }
                $states = array();
                $messages = array();
                $details['exceptions'] = array();
                for ($cause = $error; $cause; $cause = $cause->getPrevious()) {
                    $info = isset($cause->errorInfo) && is_array($cause->errorInfo) ? $cause->errorInfo : array();
                    $details['exceptions'][] = array('class' => get_class($cause), 'code' => (string) $cause->getCode(),
                        'message' => $cause->getMessage(), 'error_info' => $info);
                    $states[] = (string) $cause->getCode();
                    if (isset($info[0])) $states[] = (string) $info[0];
                    if (preg_match('/SQLSTATE\[([A-Z0-9]{5})\]/', $cause->getMessage(), $match)) $states[] = $match[1];
                    $messages[] = $cause->getMessage();
                }
                foreach (array($details['statement_error_info'], $details['pdo_error_info']) as $info) {
                    if (isset($info[0])) $states[] = (string) $info[0];
                    if (isset($info[2])) $messages[] = (string) $info[2];
                }
                $errorStates = array();
                foreach ($states as $state) {
                    if (preg_match('/\A[A-Z0-9]{5}\z/', $state) && $state !== '00000') $errorStates[] = $state;
                }
                $details['sqlstates'] = array_values(array_unique($errorStates));
                $tracked = false;
                if ($error === null && $returned !== false && $returned !== null && !$errorStates) {
                    // 先登记框架报告的成功对象，目录验证失败时仍能交给现有清理流程。
                    $context->trackObject('TABLE', $schema . '.' . $table);
                    $tracked = true;
                }

                // 不能以 DDL 返回 0 或未抛异常代替真正的对象存在性检查。
                $catalog->execute($catalogBind);
                $created = (int) $catalog->fetchColumn();
                $catalog->closeCursor();
                $details['catalog_sql'] = $catalogSql;
                $details['catalog_bindings'] = $catalogBind;
                $details['created_table_count'] = $created;
                if ($created === 1 && !$tracked) $context->trackObject('TABLE', $schema . '.' . $table);

                $undefinedType = false;
                foreach ($messages as $message) {
                    if (preg_match('/(?:\btype\b|类型)\s+["\x27]?(?:datetimeoffset)["\x27]?\s+'
                        . '(?:does not exist|doesn\x27t exist|不存在|未定义)(?=\s|[.。]|$)/i', $message)) {
                        $undefinedType = true;
                    }
                }
                // PHP 5.6 驱动有时只保留错误文本；不可把 00000 当作执行成功或伪报成 42704。
                $missingState = !$details['sqlstates'] && $returned === false
                    && isset($details['statement_error_info'][0]) && $details['statement_error_info'][0] === '00000';
                if ($created === 0 && $undefinedType && ($details['sqlstates'] === array('42704') || $missingState)) {
                    $details['status'] = 'LIMITATION';
                    $this->recordLimitation('金仓 SQL Server 模式未识别 ' . $declaration . ' 类型', $details);
                } else {
                    $this->assertTrue($error === null && $returned !== false && $returned !== null && !$errorStates,
                        'DATETIMEOFFSET 建表出现非已知的执行错误');
                    $this->assertSame(1, $created, '框架报告建表成功时，独立目录查询必须确认表已创建');
                    $details['status'] = 'CREATED';
                }
            } catch (\Exception $failure) {
                $details['failure'] = array('class' => get_class($failure), 'message' => $failure->getMessage());
                $failures[] = $details;
            }
            $this->log('DATETIMEOFFSET_DECLARATION_RESULT', $details);
            if ($context) {
                try {
                    $context->close();
                } catch (\Exception $failure) {
                    $failures[] = array('declaration' => $declaration, 'close_error' => $failure->getMessage());
                }
            }
        }

        $this->assertSame(0, count($failures), 'DATETIMEOFFSET 出现未归类的错误，详见对应声明的测试日志');
    }

    private function assertRoundTrip($suffix, $columnType, $expected)
    {
        if ($this->mode() !== 'sqlserver' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 SQL Server 兼容模式');
        }

        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $quoted = $context->quoteIdentifier($table);
        $ddl = 'CREATE TABLE ' . $quoted . ' ([id] INT NOT NULL PRIMARY KEY, [time_value] ' . $columnType . ' NOT NULL)';
        $this->log('FIXTURE_SQL', $ddl);
        $context->observerPDO()->exec($ddl);
        $context->trackObject('TABLE', $table);

        $insertResult = $context->tableQuery($table)->add(array('id' => 1, 'time_value' => $expected));
        $this->log('MODEL_INSERT', array('sql' => $context->getLastSql(), 'return' => $insertResult));
        $this->assertTrue($insertResult !== false, 'Model::add() 应成功，主键以实际存值核对');

        $row = $context->tableQuery($table)->find(1);
        $this->log('MODEL_FIND', array('sql' => $context->getLastSql(), 'row' => $row));
        $stored = $context->observe('SELECT [id], [time_value] FROM ' . $quoted);

        $this->assertTrue(is_array($row) && isset($row['id'], $row['time_value']), 'Model::find() 应返回目标记录');
        $this->assertSame(1, (int) $row['id']);
        $this->assertSame($expected, $row['time_value'], 'Model 查询应读回完整日期或毫秒时间');

        $this->assertCount(1, $stored, '独立连接应确认恰好保存一条记录');
        $this->assertSame(1, (int) $stored[0]['id']);
        $this->assertSame($expected, $stored[0]['time_value'], '独立连接应读到完整存值，不得截断精度');
    }
}
