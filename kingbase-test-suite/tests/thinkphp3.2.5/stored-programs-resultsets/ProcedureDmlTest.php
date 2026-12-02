<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureDmlTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    public function testProcedureInsertRecord() { $this->runRoutineCase('basics','insert'); }
    public function testProcedureUpdateRecord() { $this->runRoutineCase('basics','update'); }
    public function testProcedureDeleteRecord() { $this->runRoutineCase('basics','delete'); }
}
