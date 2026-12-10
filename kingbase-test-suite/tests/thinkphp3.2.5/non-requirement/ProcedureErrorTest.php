<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureErrorTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    public function testInvalidProcedureCall() { $this->runRoutineCases('basics',array('missing-procedure','missing-parameter')); }
    public function testProcedureInternalSqlError()
    {
        $ids=array('mysql'=>'duplicate-key','oracle'=>'duplicate-key-error','sqlserver'=>'duplicate-error');
        $this->runRoutineCase('basics',$ids[$this->mode()]);
    }
}
