<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class SqlServerJsonFunctionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testSqlServerJsonFunctions()
    {
        $this->programRequireMode('sqlserver');
        $this->runRoutineCases('review',array('review-json-modify-query','review-json-modify-literal-update'));
    }
}
