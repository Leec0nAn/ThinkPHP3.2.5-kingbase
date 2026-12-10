<?php
namespace KingbaseTestSuite\ThinkPHP32\NonRequirement;
use KingbaseTestSuite\ThinkPHP32\FrameworkRegression\ParameterBindingBoundaryFixture787700fb;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/package-fixtures/thinkphp3.2.5/ParameterBindingBoundaryFixture787700fb.php';

/** 独立数据库兼容边界；共用夹具不含可执行测试方法。 */
class MySqlHashCommentBindingBoundaryTest extends ParameterBindingBoundaryFixture787700fb
{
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
}
