<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

/** 框架原有的参数绑定回归。使用原 Model::bind()->where()->select()，不把原始 SQL 接口当成可接收绑定数组。 */
abstract class ParameterBindingBoundaryFixture787700fb extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    const MARKERS = '? :literal_marker $9';

    protected $table;
    protected $lastBindingError;

















    protected function assertCommentMarkersIgnored($comment)
    {
        $this->assertOnlyFirstRow($this->queryWithComment($comment));
    }

    protected function queryWithComment($comment)
    {
        // 注释左右各用一个真实参数；两条干扰行能识别注释后条件被截断。
        return $this->selectBinding('left_code = :left_value' . $comment . 'AND right_code = :right_value',
            array('left_value' => 17, 'right_value' => 29));
    }

    protected function isHashCommentRejection(\PDOException $error)
    {
        return strpos($error->getMessage(), 'SQLSTATE[HY093]') !== false &&
            strpos($error->getMessage(), 'mixed named and positional parameters') !== false;
    }

    protected function observeNativeHashCommentRejection($comment)
    {
        $context = $this->context();
        $pdo = $context->observerPDO();
        $pdo->setAttribute(\PDO::ATTR_EMULATE_PREPARES,
            $context->rawPDO()->getAttribute(\PDO::ATTR_EMULATE_PREPARES));
        $sql = 'SELECT probe_id FROM ' . $context->quoteIdentifier($this->table)
            . ' WHERE (left_code = :left_value' . $comment . 'AND right_code = :right_value)';
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':left_value', 17, \PDO::PARAM_INT);
            $stmt->bindValue(':right_value', 29, \PDO::PARAM_INT);
            $stmt->execute();
            $stmt->closeCursor();
        } catch (\PDOException $error) {
            if ($this->isHashCommentRejection($error)) {
                return $error->getMessage();
            }
            throw $error;
        }
        return null;
    }

    protected function assertOnlyFirstRow($rows)
    {
        $this->assertTrue(is_array($rows), '预处理查询应返回结果集。');
        $this->assertCount(1, $rows);
        $this->assertSame(1, (int) reset($rows[0]), '两个真实参数必须选中同一条指定行。');
    }

    protected function setUp()
    {
        $context = $this->context();
        $this->table = $context->uniqueName('bind_tokens');
        $table = $context->quoteIdentifier($this->table);
        $pdo = $context->observerPDO();
        $context->execTrackedDdlOnObserver('TABLE', $this->table,
            'CREATE TABLE ' . $table . ' (probe_id INTEGER PRIMARY KEY, left_code INTEGER, right_code INTEGER)');
        foreach (array('(1, 17, 29)', '(2, 17, 85)', '(3, 80, 29)') as $values) {
            $pdo->exec('INSERT INTO ' . $table . ' (probe_id, left_code, right_code) VALUES ' . $values);
        }
    }

    protected function selectBinding($condition, array $parameters, $field = 'probe_id')
    {
        $context = $this->context();
        $pdo = $context->rawPDO();
        $model = $context->tableQuery($this->table);
        foreach ($parameters as $name => $value) {
            $model->bind(':' . $name, $value, \PDO::PARAM_INT);
        }
        $this->log('MODEL_SELECT', array('field' => $field, 'where' => $condition, 'bindings' => $parameters));
        $rows = $model->field($field)->where($condition)->select();
        $this->lastBindingError = $rows === false ? array('pdo' => $pdo->errorInfo(), 'driver' => $model->getDbError()) : null;
        if ($this->lastBindingError !== null) {
            $this->log('MODEL_SELECT_ERROR', $this->lastBindingError);
        }
        return $rows;
    }
}
