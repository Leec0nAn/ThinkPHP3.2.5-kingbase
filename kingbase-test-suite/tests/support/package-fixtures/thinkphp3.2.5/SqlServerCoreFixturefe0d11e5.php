<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\SqlServer;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/sqlserver/Models.php';

/** SQL Server语法的共有功能迁移。三条来源路线使用完全相同的输入和断言。 */
abstract class SqlServerCoreFixturefe0d11e5 extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\ModeFixtures;
    const TEST_MODE='sqlserver';
    protected $table;

    protected function setUp()
    {
        $this->modeSetUp();
        $this->table=$this->modeCreateTable('sqlsrv_core');
        $this->modeSeed($this->table,array(
            array('id'=>1,'name'=>'alice','age'=>21,'score'=>'10.50','status'=>1,'group_id'=>1,'payload'=>null),
            array('id'=>2,'name'=>'bob','age'=>30,'score'=>'20.25','status'=>0,'group_id'=>1,'payload'=>'memo'),
            array('id'=>3,'name'=>'carol','age'=>40,'score'=>'30.25','status'=>1,'group_id'=>2,'payload'=>null)));
    }
    protected function qt($name) { return $this->context()->quoteIdentifier($name); }
    protected function rows($tag,$operation)
    {
        $raw=$this->modeCall($tag,$operation);
        $this->modeRecord($tag.'_original',$raw);
        return $this->modeRows($raw);
    }
    protected function ids($rows,$field='id')
    {
        $out=array(); foreach($rows as $row) $out[]=(int)$row[$field]; return $out;
    }
    protected function fields($raw)
    {
        $this->modeRecord('field_info_original',$raw);
        $out=array(); foreach($raw as $name=>$info) $out[strtolower($name)]=$info; return $out;
    }
    protected function expectFailure($tag,$operation)
    {
        $failed=false;
        try { $failed=$this->modeCall($tag,$operation)===false; }
        catch(\Exception $error) {
            if($error instanceof \BadMethodCallException || $error instanceof \BadFunctionCallException || $error instanceof \LogicException) throw $error;
            $failed=true;
        }
        $this->assertTrue($failed,'错误操作须返回false或抛异常，0或空值不自动视为正确拒绝。');
    }
    protected function groups()
    {
        $table=$this->modeCreateTable('groups',$this->modeQ('id').' INT PRIMARY KEY,'.$this->modeQ('name').' NVARCHAR(100) NOT NULL');
        $this->modeSeed($table,array(array('id'=>1,'name'=>'alpha'),array('id'=>2,'name'=>'beta'),array('id'=>3,'name'=>'empty')));
        return $table;
    }
    protected function identityTable()
    {
        return $this->modeCreateTable('identity',$this->modeQ('id').' INT IDENTITY(1,1) PRIMARY KEY,'
            .$this->modeQ('name').' NVARCHAR(100) NOT NULL');
    }
}
