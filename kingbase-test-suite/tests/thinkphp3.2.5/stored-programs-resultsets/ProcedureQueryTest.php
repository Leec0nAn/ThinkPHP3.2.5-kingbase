<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureQueryTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    public function testProcedureReadsAndWritesResult()
    {
        if ($this->mode() === 'mysql') {
            $this->runRoutineCase('basics', 'select-into-write');
            return;
        }
        if ($this->mode() === 'sqlserver') {
            $this->runRoutineCase('review', 'review-procedure-select-then-insert');
            return;
        }
        $this->notApplicable('Oracle 模式已有过程内查询和落库用例。');
    }

    public function testProcedureSingleResultSet()
    {
        if ($this->mode() === 'oracle') {
            $this->runRoutineCase('basics','select-into');
            if (!$this->acceptsVariant('oracle-select-into-witness')) {
                $this->recordLimitation('Oracle server-side SELECT INTO is not a client result set',
                    array('server_witness_verified'=>true,'client_result_set_verified'=>false));
            }
            return;
        }
        $ids = $this->mode() === 'mysql' ? array('query-one','query-many','query-empty') : array('select-one','select-many','select-empty');
        $this->runRoutineCases('basics',$ids);
    }
}
