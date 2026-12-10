<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;

require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/ProgramFixtures.php';

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureParameterTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;

    public function testSqlServerOutputValueStored()
    {
        if ($this->mode() !== 'sqlserver') {
            $this->notApplicable('本用例验证 SQL Server 语句批次。');
        }
        $this->runRoutineCase('basics', 'out-int-witness');
    }

    public function testSqlServerInOutValueStored()
    {
        if ($this->mode() !== 'sqlserver') {
            $this->notApplicable('本用例验证 SQL Server 语句批次。');
        }
        $this->runRoutineCase('basics', 'inout-int-witness');
    }

    public function testProcedureOutParameter()
    {
        $selected = $this->programOutputFixtureIds('out');
        // 原框架仅验证SQL变量或服务端见证结果，不声明PHP变量回写能力。
        $this->log('OUTPUT_SCOPE', 'ThinkPHP 3.2.5仅检查SQL变量或服务端见证值，不包含PHP变量回写。');
        $this->runRoutineCases('basics', $selected);
    }

    public function testProcedureInOutParameter()
    {
        $selected = $this->programOutputFixtureIds('inout');
        // 服务端输出与PHP变量回写分别判定，不能混为同一能力。
        $this->log('OUTPUT_SCOPE', 'ThinkPHP 3.2.5的SQL或服务端输出不等同于PHP变量回写。');
        $this->runRoutineCases('basics', $selected);
    }
}
