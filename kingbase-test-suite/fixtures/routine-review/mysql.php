<?php
// MySQL 兼容模式直接执行原 SQL，不改写函数参数。
// JSON_INSERT expectations follow the MySQL 8.0 JSON modification reference:
// https://dev.mysql.com/doc/refman/8.0/en/json-modification-functions.html
// Existing paths stay unchanged; numeric 2 and text '2' are different JSON values.
function review_cases_mysql($prefix)
{
    if (!preg_match('/^RP[A-F0-9]{10}$/D', $prefix)) throw new InvalidArgumentException('Unexpected review fixture prefix');
    $cases = array();
    $base = function ($number, $id, $category, $description) use ($prefix) {
        return array(array('id' => 'review-' . $id, 'category' => $category,
            'description' => $description, 'setup' => array(), 'steps' => array()),
            $prefix . 'M' . sprintf('%02d', $number));
    };
    $object = function ($kind, $name, $sql) { return array('sql' => $sql, 'object' => array('kind' => $kind, 'name' => $name)); };
    $plainTable = function ($name) use ($object) {
        return $object('TABLE', $name, 'CREATE TABLE `' . $name . '` (`id` INT PRIMARY KEY,`label` VARCHAR(100))');
    };
    $jsonTable = function ($name) use ($object) {
        return $object('TABLE', $name, 'CREATE TABLE `' . $name . '` (`id` INT PRIMARY KEY,`profile` JSON)');
    };
    $function = function ($name, $definition) use ($object) {
        return $object('FUNCTION', $name, 'CREATE FUNCTION `' . $name . '`' . $definition);
    };

    list($c, $s) = $base(1, 'json-insert-literal', 'builtin_function', 'JSON_INSERT直接SQL调用：已有路径不覆盖，新路径分别插入数字2和文本2');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_INSERT('{\"old\":1}','$.old',9,'$.n',2,'$.t','2') AS raw_document", 'expected_json_value' => array('old' => 1, 'n' => 2, 't' => '2'));
    $cases[] = $c;

    list($c, $s) = $base(5, 'json-insert-update-literal', 'builtin_function_dml', 'UPDATE中调用JSON_INSERT，独立核对已有属性、新属性及数字/文本类型');
    $t = $s . 'T';
    $c['setup'][] = $jsonTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (1,\'{"city":"beijing"}\')');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'UPDATE `' . $t . '` SET `profile`=JSON_INSERT(`profile`,\'$.city\',\'shanghai\',\'$.n\',2,\'$.t\',\'2\') WHERE `id`=1');
    $c['verify_sql'] = 'SELECT `profile` FROM `' . $t . '` WHERE `id`=1';
    $c['expected_json_stored_value'] = array('city' => 'beijing', 'n' => 2, 't' => '2');
    $c['observe_sql'] = 'SELECT JSON_UNQUOTE(JSON_EXTRACT(`profile`,\'$.city\')),JSON_UNQUOTE(JSON_EXTRACT(`profile`,\'$.n\')),JSON_TYPE(JSON_EXTRACT(`profile`,\'$.n\')),JSON_UNQUOTE(JSON_EXTRACT(`profile`,\'$.t\')),JSON_TYPE(JSON_EXTRACT(`profile`,\'$.t\')) FROM `' . $t . '` WHERE `id`=1';
    $cases[] = $c;

    list($c, $s) = $base(9, 'json-insert-null-document', 'builtin_function', 'JSON_INSERT的JSON文档输入为SQL NULL，结果应为SQL NULL');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_INSERT(NULL,'$.n',2) AS document_value", 'expected_rows' => array(array(null)));
    $cases[] = $c;

    list($c, $s) = $base(13, 'custom-query-table', 'custom_function_query', '自己编写的函数使用SELECT INTO读取表，普通query取得函数结果及NULL返回');
    $t = $s . 'T'; $f = $s . 'F';
    $c['setup'][] = $plainTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (1,\'张三\')');
    $c['setup'][] = $function($f, '(p_id INT) RETURNS VARCHAR(100) DETERMINISTIC READS SQL DATA BEGIN DECLARE v VARCHAR(100); IF p_id IS NULL THEN RETURN NULL; END IF; SELECT `label` INTO v FROM `' . $t . '` WHERE `id`=p_id; RETURN v; END');
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT `' . $f . '`(1) AS text_value,`' . $f . '`(NULL) AS null_value', 'expected_rows' => array(array('张三', null)));
    $c['expected_rows'] = array(array('1', '张三'));
    $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
    $cases[] = $c;

    list($c, $s) = $base(15, 'custom-insert', 'custom_function_dml', 'INSERT语句调用自定义数值函数，函数本身不修改数据表');
    $t = $s . 'T'; $f = $s . 'F';
    $c['setup'][] = $plainTable($t);
    $c['setup'][] = $function($f, '(p_a INT,p_b INT) RETURNS INT DETERMINISTIC RETURN p_a+p_b');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'INSERT INTO `' . $t . '` VALUES (`' . $f . '`(5,2),\'由函数计算编号\')');
    $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
    $c['expected_rows'] = array(array('7', '由函数计算编号'));
    $cases[] = $c;

    list($c, $s) = $base(16, 'custom-update', 'custom_function_dml', 'UPDATE语句调用自定义文本函数，仅修改目标记录');
    $t = $s . 'T'; $f = $s . 'F';
    $c['setup'][] = $plainTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (1,\'李四\'),(2,\'保留\')');
    $c['setup'][] = $function($f, '(p_text VARCHAR(100)) RETURNS VARCHAR(100) DETERMINISTIC RETURN CONCAT(p_text,\'-done\')');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'UPDATE `' . $t . '` SET `label`=`' . $f . '`(`label`) WHERE `id`=1');
    $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
    $c['expected_rows'] = array(array('1', '李四-done'), array('2', '保留'));
    $cases[] = $c;

    list($c, $s) = $base(17, 'custom-delete', 'custom_function_dml', 'DELETE条件调用自定义数值函数，仅删除函数定位的记录');
    $t = $s . 'T'; $f = $s . 'F';
    $c['setup'][] = $plainTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (7,\'删除\'),(8,\'保留\')');
    $c['setup'][] = $function($f, '(p_id INT) RETURNS INT DETERMINISTIC RETURN p_id+2');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'DELETE FROM `' . $t . '` WHERE `id`=`' . $f . '`(5)');
    $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
    $c['expected_rows'] = array(array('8', '保留'));
    $cases[] = $c;

    return $cases;
}
