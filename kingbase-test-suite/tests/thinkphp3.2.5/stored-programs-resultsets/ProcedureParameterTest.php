<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureParameterTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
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
        $ids = array('mysql'=>array('out-integer','out-string','out-null'),
            'oracle'=>array('out-int-witness','out-string-witness','out-null-witness'),
            'sqlserver'=>array('out-int-sql','out-string-sql','out-null-sql'));
        $selected = $ids[$this->mode()];
        // 原框架仅验证SQL变量或服务端见证结果，不声明PHP变量回写能力。
        $this->log('OUTPUT_SCOPE', 'ThinkPHP 3.2.5仅检查SQL变量或服务端见证值，不包含PHP变量回写。');
        $this->runRoutineCases('basics', $selected);
    }

    public function testProcedureInOutParameter()
    {
        $ids = array('mysql'=>array('inout-integer','inout-string'),
            'oracle'=>array('inout-int-witness','inout-string-witness'),
            'sqlserver'=>array('inout-int-sql','inout-string-sql'));
        $selected = $ids[$this->mode()];
        // 服务端输出与PHP变量回写分别判定，不能混为同一能力。
        $this->log('OUTPUT_SCOPE', 'ThinkPHP 3.2.5的SQL或服务端输出不等同于PHP变量回写。');
        $this->runRoutineCases('basics', $selected);
    }
}
