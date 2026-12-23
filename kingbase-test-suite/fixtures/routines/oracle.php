<?php
// Oracle 兼容模式使用原有 Oracle 语法。
// The definitions are test data only; including this file executes no SQL.
// PHP 5.6 compatible. All object names are generated from a validated run prefix.

function routine_oracle_table_case($prefix, $suffix, $id, $category, $description)
{
    $table = $prefix . '_' . $suffix . '_T';
    $procedure = $prefix . '_' . $suffix . '_P';
    return array(
        'id' => $id,
        'category' => $category,
        'description' => $description,
        'names' => array('table' => $table, 'procedure' => $procedure),
        'setup' => array(array(
            'sql' => 'CREATE TABLE "' . $table . '" ("ID" NUMBER(10) PRIMARY KEY, "LABEL" VARCHAR2(100), "AMOUNT" NUMBER(20,6), "NOTE" VARCHAR2(100))',
            'object' => array('kind' => 'TABLE', 'name' => $table),
        )),
        'steps' => array(),
    );
}

function routine_oracle_add_procedure(&$case, $parameters, $body)
{
    $name = $case['names']['procedure'];
    $case['setup'][] = array(
        'sql' => 'CREATE PROCEDURE "' . $name . '"' . $parameters . ' AS ' . $body,
        'object' => array('kind' => 'PROCEDURE', 'name' => $name),
    );
}

function routine_cases_oracle($prefix)
{
    if (!preg_match('/^[A-Z][A-Z0-9_]{5,17}$/D', $prefix)) {
        throw new InvalidArgumentException('Unsafe Oracle fixture prefix');
    }
    $cases = array();

    $case = routine_oracle_table_case($prefix, '01', 'noargs', 'call', '通过框架创建并调用无参数过程，独立连接确认写入');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'noargs\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, 'noargs'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '02', 'insert', 'dml', '过程新增一条包含中文的记录');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'张三\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, '张三'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '03', 'update', 'dml', '过程更新目标记录，不改其他记录');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'张三\')');
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (2,\'保留\')');
    routine_oracle_add_procedure($case, '', 'BEGIN UPDATE ' . $t . ' SET "LABEL"=\'李四\' WHERE "ID"=1; END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, '李四'), array(2, '保留'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '04', 'delete', 'dml', '过程删除目标记录，保留其他记录');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'删除\')');
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (2,\'保留\')');
    routine_oracle_add_procedure($case, '', 'BEGIN DELETE FROM ' . $t . ' WHERE "ID"=1; END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(2, '保留'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '05', 'select-into', 'query', '过程内SELECT INTO取得一条记录，并写见证行核对；不是客户端结果集读取');
    $case['transport'] = 'server_witness';
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'查询源\')');
    routine_oracle_add_procedure($case, '', 'v VARCHAR2(100); BEGIN SELECT "LABEL" INTO v FROM ' . $t . ' WHERE "ID"=1; INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (2,v); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, '查询源'), array(2, '查询源'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '06', 'in-integer', 'in', '传入一个整数IN参数，核对数据库接收到的值');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER)', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (a,\'integer\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(7); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(7, 'integer'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '07', 'in-multiple-types', 'in', '多个IN参数：整数、中文及单引号文本、精确小数、NULL');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER,b IN VARCHAR2,c IN NUMBER,d IN VARCHAR2)', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL","AMOUNT","NOTE") VALUES (a,b,c,d); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(7,\'张三 O\'\'Brien\',12.50,NULL); END;');
    // Numeric equality avoids confusing equivalent decimal display scales with wrong stored values.
    $case['verify_sql'] = 'SELECT "ID","LABEL",CASE WHEN "AMOUNT"=12.50 THEN 1 ELSE 0 END,"NOTE" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(7, "张三 O'Brien", 1, null));
    $cases[] = $case;

    $outputs = array(
        'int' => array('sqltype' => 'NUMBER', 'assign' => '7', 'expected' => 7, 'type' => 'int'),
        'string' => array('sqltype' => 'VARCHAR2', 'assign' => "'输出文本'", 'expected' => '输出文本', 'type' => 'string'),
        'null' => array('sqltype' => 'VARCHAR2', 'assign' => 'NULL', 'expected' => null, 'type' => 'string'),
    );
    $index = 8;
    foreach ($outputs as $name => $output) {
        $case = routine_oracle_table_case($prefix, sprintf('%02d', $index), 'out-' . $name . '-witness', 'out', 'OUT ' . $name . '输出由匿名块局部变量接收并写见证表；不是PHP变量回写');
        $case['transport'] = 'server_witness';
        $t = '"' . $case['names']['table'] . '"';
        $p = '"' . $case['names']['procedure'] . '"';
        routine_oracle_add_procedure($case, '(a OUT ' . $output['sqltype'] . ')', 'BEGIN a := ' . $output['assign'] . '; END;');
        $column = $name === 'int' ? '"AMOUNT"' : '"LABEL"';
        $variableType = $name === 'int' ? 'NUMBER' : 'VARCHAR2(100)';
        $case['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE v ' . $variableType . '; BEGIN ' . $p . '(v); INSERT INTO ' . $t . ' ("ID",' . $column . ') VALUES (1,v); END;');
        $case['verify_sql'] = 'SELECT "ID",' . ($name === 'int' ? 'CASE WHEN "AMOUNT"=7 THEN 1 ELSE 0 END' : '"LABEL"') . ' FROM ' . $t . ' ORDER BY "ID"';
        $case['expected_rows'] = array(array(1, $name === 'int' ? 1 : $output['expected']));
        $cases[] = $case;

        // 保持有效用例原有的对象名后缀。
        $index += 2;
    }

    foreach (array('int', 'string') as $type) {
        $isInt = $type === 'int';
        $sqlType = $isInt ? 'NUMBER' : 'VARCHAR2';
        $assign = $isInt ? 'a + 2' : "a || '_done'";
        $initial = $isInt ? '5' : "'start'";
        $expected = $isInt ? 7 : 'start_done';
        $case = routine_oracle_table_case($prefix, sprintf('%02d', $index), 'inout-' . $type . '-witness', 'inout', 'INOUT ' . $type . '在数据库局部变量中修改后写见证表');
        $case['transport'] = 'server_witness';
        $t = '"' . $case['names']['table'] . '"';
        $p = '"' . $case['names']['procedure'] . '"';
        routine_oracle_add_procedure($case, '(a IN OUT ' . $sqlType . ')', 'BEGIN a := ' . $assign . '; END;');
        $column = $isInt ? '"AMOUNT"' : '"LABEL"';
        $case['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE v ' . ($isInt ? 'NUMBER' : 'VARCHAR2(100)') . ' := ' . $initial . '; BEGIN ' . $p . '(v); INSERT INTO ' . $t . ' ("ID",' . $column . ') VALUES (1,v); END;');
        $case['verify_sql'] = 'SELECT "ID",' . ($isInt ? 'CASE WHEN "AMOUNT"=7 THEN 1 ELSE 0 END' : '"LABEL"') . ' FROM ' . $t . ' ORDER BY "ID"';
        $case['expected_rows'] = array(array(1, $isInt ? 1 : $expected));
        $cases[] = $case;

        $index += 2;
    }

    $case = routine_oracle_table_case($prefix, '22', 'missing-procedure', 'error', '调用不存在的过程，应实际报告错误');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN "' . $prefix . '_MISSING_P"(); END;', 'expected_error' => true);
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '23', 'missing-parameter', 'error', '缺少必需IN参数，应实际报告错误');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER)', 'BEGIN INSERT INTO ' . $t . ' ("ID") VALUES (a); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;', 'expected_error' => true);
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '24', 'duplicate-key-error', 'error', '过程内部发生重复主键错误，调用端应收到真实错误');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'existing\')');
    routine_oracle_add_procedure($case, '', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'duplicate\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;', 'expected_error' => true);
    $cases[] = $case;

    $functions = array(
        array('suffix' => '25', 'id' => 'function-noargs', 'parameters' => '', 'expression' => '7', 'call' => '()', 'expected' => 7),
        array('suffix' => '26', 'id' => 'function-input', 'parameters' => '(a IN NUMBER,b IN NUMBER)', 'expression' => 'a + b', 'call' => '(5,2)', 'expected' => 7),
        array('suffix' => '27', 'id' => 'function-null', 'parameters' => '(a IN NUMBER)', 'expression' => 'a + 2', 'call' => '(NULL)', 'expected' => null),
    );
    foreach ($functions as $function) {
        $name = $prefix . '_' . $function['suffix'] . '_F';
        $cases[] = array(
            'id' => $function['id'], 'category' => 'function', 'description' => '通过通用执行接口创建标量函数，再通过query读取其返回值',
            'setup' => array(array('sql' => 'CREATE FUNCTION "' . $name . '"' . $function['parameters'] . ' RETURN NUMBER AS BEGIN RETURN ' . $function['expression'] . '; END;', 'object' => array('kind' => 'FUNCTION', 'name' => $name))),
            'steps' => array(array('api' => 'query', 'sql' => 'SELECT "' . $name . '"' . $function['call'] . ' AS "RESULT" FROM DUAL', 'expected_rows' => array(array($function['expected'])))),
        );
    }

    $case = routine_oracle_table_case($prefix, '30', 'anonymous-call-procedure', 'anonymous', '匿名块调用已创建的带IN参数过程');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER)', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (a,\'anonymous-call\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(7); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(7, 'anonymous-call'));
    $cases[] = $case;

    return $cases;
}
