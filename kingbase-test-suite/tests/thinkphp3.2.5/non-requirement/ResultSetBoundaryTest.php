<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/ProgramFixtures.php';

/** ThinkPHP 3.2.5的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ResultSetBoundaryTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testThinkphpProcedureUnsupportedModes()
    {
        $this->programRequireMode(array('oracle','sqlserver'));
        $model=$this->context()->connection(); $reflection=new \ReflectionObject($model); $driver=null;
        do {
            if($reflection->hasProperty('db')) {
                $property=$reflection->getProperty('db'); $property->setAccessible(true); $driver=$property->getValue($model); break;
            }
        }while($reflection=$reflection->getParentClass());
        $this->assertTrue(is_object($driver),'Model must hold the actual database Driver object.');
        if(!method_exists($driver,'procedure')) {
            $this->assertFalse(method_exists($driver,'procedure'));
            $this->log('PROCEDURE_ENTRY','Original Oracle/Sqlsrv Driver does not implement procedure().');
            return;
        }
        $thrown=false;
        try { $model->procedure('SELECT 1'); }
        catch(\BadMethodCallException $error) {
            $thrown=true;
            $this->assertTrue(stripos($error->getMessage(),'MySQL')!==false);
            $this->log('PROCEDURE_ENTRY',$error->getMessage());
        }
        $this->assertTrue($thrown,'Kingbase Oracle/SQL Server must reject the MySQL-only procedure collector.');
    }
}
