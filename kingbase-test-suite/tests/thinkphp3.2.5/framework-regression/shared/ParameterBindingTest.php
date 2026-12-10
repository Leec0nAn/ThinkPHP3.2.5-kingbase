<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/ParameterBindingBoundaryFixture787700fb.php';

/** 独立原框架功能回归；共用夹具不含可执行测试方法。 */
class ParameterBindingTest extends ParameterBindingBoundaryFixture787700fb
{
    use \KingbaseTestSuite\Support\ParameterBindingScenarios;

    public function testNamedBindingUsesNameRatherThanOrder()
    {
        $this->assertBoundQueryFindsExpectedRow('left_code = :left_code AND right_code = :right_code',
            array('right_code' => 29, 'left_code' => 17));
    }

    public function testDistinctCaseParameterNames()
    {
        $this->assertBoundQueryFindsExpectedRow('left_code = :id AND right_code = :ID', array('id' => 17, 'ID' => 29));
    }

    public function testRejectMissingNamedBinding()
    {
        $this->assertMissingBindingKeepsQueryUsable(function ($condition, array $partial) {
            try {
                $rows = $this->selectBinding($condition, $partial);
                $this->assertSame(false, $rows, '少绑定一个命名参数时不能返回查询结果。');
                $diagnostic = (string) $this->lastBindingError['driver'];
            } catch (\PDOException $exception) {
                $diagnostic = $exception->getMessage();
            }
            $this->assertTrue((bool) preg_match('/(?:HY093|08P01|\bparameter\b|绑定消息[^\n]*参数)/i', $diagnostic),
                '诊断应指向参数绑定：' . $diagnostic);
        });
    }

    public function testQuestionNamedAndDollarMarkersInString()
    {
        $this->assertQuotedMarkersReturnedUnchanged(self::MARKERS);
    }

    public function testMarkersInLineComment()
    {
        $this->assertCommentMarkersIgnored(' -- ' . self::MARKERS . "\n ");
    }

    public function testMarkersInBlockComment()
    {
        $this->assertCommentMarkersIgnored(' /* ' . self::MARKERS . ' */ ');
    }

    public function testBoundArithmeticExpression()
    {
        $this->assertBoundArithmeticMatchesRows('left_code + :increment = :target',
            array('increment' => 3, 'target' => 20), array(1, 2));
    }
}
