<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/ProgramFixtures.php';

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class SqlServerStatementBatchTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testSqlServerBatchDmlAndVariables()
    {
        $this->programRequireMode('sqlserver');
        $this->runRoutineCases('review',array('review-batch-insert','review-batch-update','review-batch-delete','review-batch-inout-witness'));
    }
    public function testSqlServerBatchQueryWithVariable()
    {
        $this->programRequireMode('sqlserver');
        $this->runRoutineCase('review','review-batch-query-variable');
    }
    public function testSqlServerBatchLiteralProcedureInput()
    {
        $this->programRequireMode('sqlserver');
        $this->runRoutineCase('basics','anonymous-block-call');
    }
}
