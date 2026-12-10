<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/ProgramFixtures.php';

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class MySqlJsonFunctionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testJsonInsertQuery()
    {
        $this->programRequireMode('mysql');
        $this->runRoutineCases('review',array('review-json-insert-literal','review-json-insert-null-document'));
    }
    public function testJsonInsertUpdate()
    {
        $this->programRequireMode('mysql');
        $this->runRoutineCase('review','review-json-insert-update-literal');
    }
}
