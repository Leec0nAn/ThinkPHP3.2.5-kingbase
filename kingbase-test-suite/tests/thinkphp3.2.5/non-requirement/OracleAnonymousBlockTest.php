<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/ProgramFixtures.php';

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class OracleAnonymousBlockTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testAnonymousBlockDml()
    {
        $this->programRequireMode('oracle');
        $this->runRoutineCases('review',array('review-anonymous-insert','review-anonymous-update','review-anonymous-delete'));
    }
    public function testAnonymousBlockSelectInto()
    {
        $this->programRequireMode('oracle');
        $this->runRoutineCase('review','review-anonymous-select-into');
    }
    public function testAnonymousBlockInputAndRoutineCalls()
    {
        $this->programRequireMode('oracle');
        $this->runRoutineCases('review',array('review-anonymous-literal-input','review-anonymous-call-function'));
        $this->runRoutineCase('basics','anonymous-call-procedure');
    }
}
