<?php
// Review-focused Oracle cases. Definitions only: no SQL executes on include.
// Oracle 兼容模式直接执行原 SQL 及输入参数。
function review_oracle_base($prefix, $index, $id, $category, $description, $withTable)
{
    $stem = $prefix . '_O' . sprintf('%02d', $index);
    $case = array('id' => 'review-' . $id, 'category' => $category, 'description' => $description,
        'setup' => array(), 'steps' => array(),
        'names' => array('table' => $stem . '_T', 'source' => $stem . '_S', 'function' => $stem . '_F', 'procedure' => $stem . '_P'));
    if ($withTable) {
        $name = $case['names']['table'];
        $case['setup'][] = array('sql' => 'CREATE TABLE "' . $name . '" ("ID" NUMBER(10) PRIMARY KEY,"VAL" NUMBER(20,6),"LABEL" VARCHAR2(100))',
            'object' => array('kind' => 'TABLE', 'name' => $name));
    }
    return $case;
}

function review_oracle_seed(&$case, $id, $value, $label)
{
    $case['setup'][] = array('sql' => 'INSERT INTO "' . $case['names']['table'] . '" ("ID","VAL","LABEL") VALUES (' . $id . ',' . $value . ',\'' . str_replace("'", "''", $label) . '\')');
}

function review_oracle_lookup(&$case)
{
    $source = $case['names']['source'];
    $function = $case['names']['function'];
    $case['setup'][] = array('sql' => 'CREATE TABLE "' . $source . '" ("ID" NUMBER(10) PRIMARY KEY,"VAL" NUMBER(20,6))', 'object' => array('kind' => 'TABLE', 'name' => $source));
    $case['setup'][] = array('sql' => 'INSERT INTO "' . $source . '" ("ID","VAL") VALUES (1,7)');
    // A separate read-only source avoids Oracle mutating-table restrictions in DML callers.
    $case['setup'][] = array('sql' => 'CREATE FUNCTION "' . $function . '"(a IN NUMBER) RETURN NUMBER AS v NUMBER; BEGIN SELECT "VAL" INTO v FROM "' . $source . '" WHERE "ID"=a; RETURN v; END;',
        'object' => array('kind' => 'FUNCTION', 'name' => $function));
}

function review_cases_oracle($prefix)
{
    if (!preg_match('/^RP[A-F0-9]{10}$/D', $prefix)) throw new InvalidArgumentException('Unsafe Oracle review prefix');
    $cases = array();

    $c = review_oracle_base($prefix, 1, 'anonymous-insert', 'anonymous_block', '直接执行PL/SQL匿名块INSERT，独立连接核对中文与数值', true);
    $t = '"' . $c['names']['table'] . '"';
    $c['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN INSERT INTO ' . $t . ' VALUES (1,7,\'匿名新增\'); END;');
    $c['verify_sql'] = 'SELECT "ID",CASE WHEN "VAL"=7 THEN 1 ELSE 0 END,"LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $c['expected_rows'] = array(array(1, 1, '匿名新增')); $cases[] = $c;

    $c = review_oracle_base($prefix, 2, 'anonymous-update', 'anonymous_block', 'PL/SQL匿名块UPDATE只修改目标行', true);
    review_oracle_seed($c, 1, 5, '旧值'); review_oracle_seed($c, 2, 8, '保留');
    $t = '"' . $c['names']['table'] . '"';
    $c['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN UPDATE ' . $t . ' SET "VAL"="VAL"+2,"LABEL"=\'已修改\' WHERE "ID"=1; END;');
    $c['verify_sql'] = 'SELECT "ID",CASE WHEN ("ID"=1 AND "VAL"=7) OR ("ID"=2 AND "VAL"=8) THEN 1 ELSE 0 END,"LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $c['expected_rows'] = array(array(1,1,'已修改'),array(2,1,'保留')); $cases[] = $c;

    $c = review_oracle_base($prefix, 3, 'anonymous-delete', 'anonymous_block', 'PL/SQL匿名块DELETE只删除指定行', true);
    review_oracle_seed($c,1,7,'删除'); review_oracle_seed($c,2,8,'保留');
    $t = '"' . $c['names']['table'] . '"';
    $c['steps'][] = array('api'=>'execute','sql'=>'BEGIN DELETE FROM ' . $t . ' WHERE "ID"=1; END;');
    $c['verify_sql']='SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $c['expected_rows']=array(array(2,'保留')); $cases[]=$c;

    $c=review_oracle_base($prefix,4,'anonymous-select-into','anonymous_block','匿名块SELECT INTO取得值，局部计算后写入见证行；不是客户端结果集返回',true);
    $c['transport']='server_witness'; review_oracle_seed($c,1,5,'查询源');
    $t='"'.$c['names']['table'].'"';
    $c['steps'][]=array('api'=>'execute','sql'=>'DECLARE v NUMBER; BEGIN SELECT "VAL" INTO v FROM '.$t.' WHERE "ID"=1; INSERT INTO '.$t.' VALUES (2,v+2,\'查询后计算\'); END;');
    $c['verify_sql']='SELECT "ID",CASE WHEN ("ID"=1 AND "VAL"=5) OR ("ID"=2 AND "VAL"=7) THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
    $c['expected_rows']=array(array(1,1,'查询源'),array(2,1,'查询后计算')); $cases[]=$c;

    $c=review_oracle_base($prefix,9,'anonymous-call-function','anonymous_block','匿名块调用只读自定义函数，取得返回值后INSERT见证表',true);
    $c['transport']='server_witness'; review_oracle_lookup($c);
    $t='"'.$c['names']['table'].'"'; $f='"'.$c['names']['function'].'"';
    $c['steps'][]=array('api'=>'execute','sql'=>'DECLARE v NUMBER; BEGIN v := '.$f.'(1); INSERT INTO '.$t.' VALUES (1,v,\'函数返回\'); END;');
    $c['verify_sql']='SELECT "ID",CASE WHEN "VAL"=7 THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
    $c['expected_rows']=array(array(1,1,'函数返回')); $cases[]=$c;

    $index=11;
    foreach (array('select','where','insert','update','delete') as $kind) {
        $c=review_oracle_base($prefix,$index++,'function-lookup-'.$kind,'user_function','只读查表函数用于'.strtoupper($kind).'语句；函数读取与DML目标表分离',true);
        review_oracle_lookup($c); $t='"'.$c['names']['table'].'"'; $f='"'.$c['names']['function'].'"';
        review_oracle_seed($c,1,7,'原行'); review_oracle_seed($c,2,8,'另一行');
        if ($kind==='select') $c['steps'][]=array('api'=>'query','sql'=>'SELECT '.$f.'(1) AS "RESULT" FROM DUAL','expected_decimal_scalar'=>'7');
        elseif ($kind==='where') $c['steps'][]=array('api'=>'query','sql'=>'SELECT "ID","LABEL" FROM '.$t.' WHERE "VAL"='.$f.'(1) ORDER BY "ID"','expected_rows'=>array(array(1,'原行')));
        elseif ($kind==='insert') $c['steps'][]=array('api'=>'execute','sql'=>'INSERT INTO '.$t.' VALUES (3,'.$f.'(1),\'函数新增\')');
        elseif ($kind==='update') $c['steps'][]=array('api'=>'execute','sql'=>'UPDATE '.$t.' SET "VAL"='.$f.'(1),"LABEL"=\'函数更新\' WHERE "ID"=2');
        else $c['steps'][]=array('api'=>'execute','sql'=>'DELETE FROM '.$t.' WHERE "ID"=2 AND "VAL"='.$f.'(1)+1');
        $c['verify_sql']='SELECT "ID",CASE WHEN ("ID"=1 AND "VAL"=7) OR ("ID"=2 AND "VAL"='.($kind==='update'?'7':'8').') OR ("ID"=3 AND "VAL"=7) THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
        $rows=array(array(1,1,'原行'));
        if ($kind!=='delete') $rows[]=array(2,1,$kind==='update'?'函数更新':'另一行');
        if ($kind==='insert') $rows[]=array(3,1,'函数新增');
        $c['expected_rows']=$rows; $cases[]=$c;
    }

    $c=review_oracle_base($prefix,19,'anonymous-literal-input','anonymous_block','匿名块直接接收SQL中的整数、中文及小数输入',true);
    $t='"'.$c['names']['table'].'"';
    $c['steps'][]=array('api'=>'execute','sql'=>'DECLARE input_id NUMBER := 7; input_amount NUMBER := 12.345678; input_text VARCHAR2(100) := \'张三 O\'\'Brien\'; BEGIN INSERT INTO '.$t.' ("ID","VAL","LABEL") VALUES (input_id,input_amount,input_text); END;');
    $c['verify_sql']='SELECT "ID",CASE WHEN "VAL"=12.345678 THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
    $c['expected_rows']=array(array(7,1,"张三 O'Brien")); $cases[]=$c;

    return $cases;
}
