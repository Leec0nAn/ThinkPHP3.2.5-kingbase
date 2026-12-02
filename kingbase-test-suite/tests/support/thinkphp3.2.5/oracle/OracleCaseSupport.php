<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\Oracle;

/** Oracle专用准备和断言工具，不在工具中放置公共test方法。 */
trait OracleCaseSupport
{
    use \KingbaseTestSuite\Support\ModeFixtures;
    protected $table;

    protected function setUp()
    {
        $this->modeSetUp();
        $this->table=$this->modeCreateTable('oracle_core');
        $this->modeSeed($this->table,array(
            array('id'=>1,'name'=>'alice','age'=>21,'score'=>'10.50','status'=>1,'group_id'=>1,'payload'=>'first'),
            array('id'=>2,'name'=>'bob','age'=>30,'score'=>'20.25','status'=>0,'group_id'=>1,'payload'=>null),
            array('id'=>3,'name'=>'carol','age'=>40,'score'=>'30.25','status'=>1,'group_id'=>2,'payload'=>'third')));
    }
    protected function rowsCall($tag,$operation)
    {
        $value=$this->modeCall($tag,$operation);
        // 先保留真实返回类型和字段键，再仅在业务值断言中规范化键名。
        $this->modeRecord($tag.'_raw',$value);
        return $this->modeRows($value);
    }
    protected function ids($rows,$field='id')
    {
        $out=array(); foreach($rows as $row) $out[]=(int)$row[$field]; return $out;
    }
    protected function fieldData($data)
    {
        $out=array(); foreach($data as $name=>$value) $out[strtolower($name)]=$value; return $out;
    }
    protected function assertStoredName($id,$expected)
    {
        $rows=$this->modeStored($this->table); $actual=null;
        foreach($rows as $row) if((int)$row['id']===$id) $actual=$row['name'];
        $this->assertSame($expected,$actual);
    }
    protected function assertOperationFails($tag,$operation)
    {
        $failed=false;
        try { $failed=$this->modeCall($tag,$operation)===false; }
        catch(\BadMethodCallException $error) { throw $error; }
        catch(\Exception $error) { $failed=true; $this->log('EXPECTED_SQL_ERROR',array('class'=>get_class($error),'message'=>$error->getMessage())); }
        catch(\Throwable $error) { throw $error; }
        $this->modeRecord($tag.'_failed',$failed);
        $this->assertTrue($failed,'预期执行失败；不能把无异常但失败的语句记为成功。');
    }
    protected function businessModel($extra=array())
    {
        $this->modeConfigureApplication();
        return new OracleBusinessModel($this->table,$this->modeModelConfig(),$extra);
    }
    protected function groupTable()
    {
        $table=$this->modeCreateTable('oracle_groups','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(40)');
        $this->modeSeed($table,array(array('id'=>1,'name'=>'first'),array('id'=>2,'name'=>'second'),array('id'=>3,'name'=>'empty')));
        return $table;
    }
}

/** 仅配置和记录原ThinkPHP模型能力，不修改正式Model或Driver。 */
class OracleBusinessModel extends \Think\Model
{
    public $oracleEvents=array();
    public function __construct($table,$config,$extra=array())
    {
        $this->trueTableName=$table; $this->pk='id';
        if(isset($extra['auto'])) $this->_auto=$extra['auto'];
        parent::__construct($table,'',$config);
    }
    protected function _before_write(&$data) { $this->oracleEvents[]='before_write'; }
    protected function _before_insert(&$data,$options) { $this->oracleEvents[]='before_insert'; }
    protected function _after_insert($data,$options) { $this->oracleEvents[]='after_insert'; }
    protected function _before_update(&$data,$options) { $this->oracleEvents[]='before_update'; }
    protected function _after_update($data,$options) { $this->oracleEvents[]='after_update'; }
    protected function _before_delete($options) { $this->oracleEvents[]='before_delete'; }
    protected function _after_delete($data,$options) { $this->oracleEvents[]='after_delete'; }
}
class OracleRelationModel extends \Think\Model\RelationModel
{
    public function __construct($table,$children)
    {
        $this->trueTableName=$table; $this->pk='id';
        // 原ThinkPHP使用CASE_LOWER返回记录，mapping_key定位结果数组中的主键。
        $this->_link=array('children'=>array('mapping_type'=>self::HAS_MANY,'class_name'=>strtolower($children),
            'mapping_name'=>'children','mapping_key'=>'id','foreign_key'=>'GROUP_ID','mapping_order'=>'ID ASC'));
        // 内部D()和主模型共用已配置的默认Driver，避免制造两套物理连接。
        parent::__construct($table,'','');
    }
}
