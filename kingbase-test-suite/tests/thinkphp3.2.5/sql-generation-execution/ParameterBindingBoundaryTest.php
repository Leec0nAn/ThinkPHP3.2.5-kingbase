<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

/** 框架原有的参数绑定回归。使用原 Model::bind()->where()->select()，不把原始 SQL 接口当成可接收绑定数组。 */
class ParameterBindingBoundaryTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    const MARKERS = '? :literal_marker $9';

    private $table;
    private $lastBindingError;

    public function testNamedBindingUsesNameRatherThanOrder()
    {
        $rows = $this->selectBinding('left_code = :left_code AND right_code = :right_code',
            array('right_code' => 29, 'left_code' => 17));
        $this->assertOnlyFirstRow($rows);
    }

    public function testDistinctCaseParameterNames()
    {
        $rows = $this->selectBinding('left_code = :id AND right_code = :ID', array('id' => 17, 'ID' => 29));
        $this->assertOnlyFirstRow($rows);
    }

    public function testRejectMissingNamedBinding()
    {
        $condition = 'left_code = :left_code AND right_code = :right_code';
        $complete = array('left_code' => 17, 'right_code' => 29);
        $this->assertOnlyFirstRow($this->selectBinding($condition, $complete));

        $diagnostic = '';
        try {
            $rows = $this->selectBinding($condition, array('left_code' => 17));
            $this->assertSame(false, $rows, '少绑定一个命名参数时不能返回查询结果。');
            $diagnostic = (string) $this->lastBindingError['driver'];
        } catch (\PDOException $exception) {
            $diagnostic = $exception->getMessage();
        }
        $this->assertTrue((bool) preg_match('/(?:HY093|08P01|\bparameter\b|绑定消息[^\n]*参数)/i', $diagnostic),
            '诊断应指向参数绑定：' . $diagnostic);
        $this->assertOnlyFirstRow($this->selectBinding($condition, $complete));
    }

    public function testQuestionNamedAndDollarMarkersInString()
    {
        $rows = $this->selectBinding('left_code = :wanted AND right_code = 29', array('wanted' => 17),
            "'" . self::MARKERS . "' AS probe_text");
        $this->assertTrue(is_array($rows), '含标记样式文本的查询应返回结果集。');
        $this->assertCount(1, $rows);
        $this->assertSame(self::MARKERS, reset($rows[0]), '引号中的普通文本必须原样返回。');
    }

    public function testMarkersInLineComment()
    {
        $this->assertCommentMarkersIgnored(' -- ' . self::MARKERS . "\n ");
    }

    public function testMarkersInBlockComment()
    {
        $this->assertCommentMarkersIgnored(' /* ' . self::MARKERS . ' */ ');
    }

    public function testMarkersInMySqlHashComment()
    {
        if ($this->mode() !== 'mysql') {
            $this->notApplicable('井号行注释只在 MySQL 模式验证。');
            return;
        }
        // 先证明相同绑定在不含注释的语句可用，避免与拒绝后的连接恢复场景混在一起。
        $this->assertOnlyFirstRow($this->selectBinding('left_code = :left_value AND right_code = :right_value',
            array('left_value' => 17, 'right_value' => 29)));
        $comment = ' # ' . self::MARKERS . "\n ";
        try {
            $rows = $this->queryWithComment($comment);
        } catch (\PDOException $error) {
            if (!$this->isHashCommentRejection($error)) {
                throw $error;
            }
            $this->recordLimitation('PDO 拒绝带占位符样式文本的 MySQL 井号注释',
                array('diagnostic' => $error->getMessage()));
            return;
        }
        if ($rows === false && $this->context()->backend() === 'native') {
            // 原框架可能仅返回 false，框架诊断未必保留 SQLSTATE。单独用同种原生
            // PDO 验证错误来源；裸 PDO 的结果不替代上面的模型执行结果。
            $diagnostic = $this->observeNativeHashCommentRejection($comment);
            if ($diagnostic !== null) {
                $this->recordLimitation('原模型返回 false；原生 PDO 同语句报告 MySQL 井号注释绑定限制',
                    array('framework_error' => $this->lastBindingError, 'pdo_diagnostic' => $diagnostic));
                return;
            }
        }
        $this->assertOnlyFirstRow($rows);
    }

    public function testBoundArithmeticExpression()
    {
        $rows = $this->selectBinding('left_code + :increment = :target', array('increment' => 3, 'target' => 20));
        $this->assertTrue(is_array($rows), '表达式绑定应返回结果集。');
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) reset($row);
        }
        sort($ids);
        $this->assertSame(array(1, 2), $ids, '算术表达式必须使用各自绑定的值。');
    }

    private function assertCommentMarkersIgnored($comment)
    {
        $this->assertOnlyFirstRow($this->queryWithComment($comment));
    }

    private function queryWithComment($comment)
    {
        // 注释左右各用一个真实参数；两条干扰行能识别注释后条件被截断。
        return $this->selectBinding('left_code = :left_value' . $comment . 'AND right_code = :right_value',
            array('left_value' => 17, 'right_value' => 29));
    }

    private function isHashCommentRejection(\PDOException $error)
    {
        return strpos($error->getMessage(), 'SQLSTATE[HY093]') !== false &&
            strpos($error->getMessage(), 'mixed named and positional parameters') !== false;
    }

    private function observeNativeHashCommentRejection($comment)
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

    private function assertOnlyFirstRow($rows)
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
        $pdo->exec('CREATE TABLE ' . $table . ' (probe_id INTEGER PRIMARY KEY, left_code INTEGER, right_code INTEGER)');
        $context->trackObject('TABLE', $this->table);
        foreach (array('(1, 17, 29)', '(2, 17, 85)', '(3, 80, 29)') as $values) {
            $pdo->exec('INSERT INTO ' . $table . ' (probe_id, left_code, right_code) VALUES ' . $values);
        }
    }

    private function selectBinding($condition, array $parameters, $field = 'probe_id')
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
