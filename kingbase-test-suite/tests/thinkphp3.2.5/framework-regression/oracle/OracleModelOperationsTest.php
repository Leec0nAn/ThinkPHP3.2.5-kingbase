<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\Oracle;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleModelOperationsTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    /** Model读取后修改原记录。 */
    public function testModelReadAndUpdate()
    {
        $m=$this->businessModel();
        $raw=$this->modeCall('model_find',function() use($m) { return $m->where(array('id'=>1))->find(); });
        $this->modeRecord('model_find_raw',$raw); $rows=$this->modeRows(array($raw)); $this->assertSame('alice',$rows[0]['name']);
        $returned=$this->modeCall('model_update',function() use($m) { return $m->where(array('id'=>1))->save(array('name'=>'model-changed')); });
        $this->assertTrue($returned!==false); $this->assertStoredName(1,'model-changed');
    }

    /** Model限定查询字段。 */
    public function testModelFieldProjection()
    {
        $m=$this->modeModel($this->table);
        $rows=$this->rowsCall('model_projection',function() use($m) { return $m->field('ID,NAME')->order('ID ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows)); $this->assertFalse(array_key_exists('age',$rows[0]));
    }

    /** 模型标量类型写入。 */
    public function testModelScalarWrite()
    {
        $m=$this->businessModel();
        $returned=$this->modeCall('model_scalar_write',function() use($m) { return $m->where(array('id'=>2))->save(array('age'=>'35','score'=>'12.50')); });
        $this->assertTrue($returned!==false); $rows=$this->modeStored($this->table);
        $this->assertSame(35,(int)$rows[1]['age']); $this->assertTrue(abs((float)$rows[1]['score']-12.5)<0.00001);
    }

    /** 模型自动完成字段写入。 */
    public function testModelAutoField()
    {
        $this->table=$this->modeCreateTable('auto_field','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(60),"AUTO_MARK" VARCHAR2(20)');
        $m=$this->businessModel(array('auto'=>array(array('name','trim',3,'function'),array('auto_mark','created',1,'string'))));
        $data=$this->modeCall('model_create_auto',function() use($m) { return $m->create(array('id'=>4,'name'=>'  auto-name  '),\Think\Model::MODEL_INSERT); });
        $this->assertSame('auto-name',$data['name']); $this->assertSame('created',$data['auto_mark']);
        $this->modeCall('model_add_auto',function() use($m) { return $m->add(); });
        $rows=$this->modeStored($this->table); $this->assertSame('created',$rows[0]['auto_mark']);
    }

    /** 新增模型事件。 */
    public function testModelInsertEvents()
    {
        $m=$this->businessModel();
        $this->modeCall('model_insert_events',function() use($m) { return $m->add(array('id'=>4,'name'=>'events')); });
        $this->modeRecord('events_raw',$m->oracleEvents);
        $this->assertSame(array('before_write','before_insert','after_insert'),$m->oracleEvents);
        $this->assertStoredName(4,'events');
    }

    /** 更新模型事件。 */
    public function testModelUpdateEvents()
    {
        $m=$this->businessModel();
        $this->modeCall('model_update_events',function() use($m) { return $m->where(array('id'=>1))->save(array('name'=>'events-updated')); });
        $this->modeRecord('events_raw',$m->oracleEvents);
        $this->assertSame(array('before_write','before_update','after_update'),$m->oracleEvents);
        $this->assertStoredName(1,'events-updated');
    }

    /** 删除模型事件。 */
    public function testModelDeleteEvents()
    {
        $m=$this->businessModel();
        $this->modeCall('model_delete_events',function() use($m) { return $m->delete(2); });
        $this->modeRecord('events_raw',$m->oracleEvents);
        $this->assertSame(array('before_delete','after_delete'),$m->oracleEvents);
        $this->assertSame(array(1,3),$this->ids($this->modeStored($this->table)));
    }

    /** 读取模型一对多关联。 */
    public function testRelatedRecords()
    {
        $children=$this->modeCreateTable('relation_child','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(60),"GROUP_ID" NUMBER(10)');
        $this->modeSeed($children,array(array('id'=>10,'name'=>'child-a','group_id'=>1),array('id'=>11,'name'=>'child-b','group_id'=>1)));
        $this->modeConfigureApplication(); $m=new OracleRelationModel($this->table,$children);
        $raw=$this->modeCall('model_has_many',function() use($m) { return $m->relation('children')->find(1); });
        $this->modeRecord('relation_raw',$raw); $rows=$this->modeRows(array($raw));
        $childRows=$this->modeRows($rows[0]['children']);
        $this->assertSame(array(10,11),$this->ids($childRows)); $this->assertSame('child-a',$childRows[0]['name']);
    }

}
