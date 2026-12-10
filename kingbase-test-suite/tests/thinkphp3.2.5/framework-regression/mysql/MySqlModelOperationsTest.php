<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelOperationsTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('model'); }
    public function testCreate()
    {
        $m=$this->fixtureModel();
        $data=$m->create(array('id'=>4,'name'=>'new-user','age'=>'25','unknown_field'=>'ignored'),\Think\Model::MODEL_INSERT);
        $this->assertTrue(is_array($data)); $this->assertFalse(isset($data['unknown_field']));
        $this->assertTrue($m->add()!==false);
        $rows=$this->stored(null,'id=4'); $this->assertCount(1,$rows);
        $this->assertSame('new-user',$rows[0]['name']); $this->assertSame(25,(int)$rows[0]['age']);
    }
    public function testUpdate()
    {
        $this->assertSame(1,(int)$this->fixtureModel()->where(array('id'=>2))->save(array('name'=>'updated')));
        $rows=$this->stored(); $this->assertSame('updated',$rows[1]['name']); $this->assertSame('alice',$rows[0]['name']);
    }
    public function testDelete()
    {
        $this->assertSame(1,(int)$this->fixtureModel()->delete(2));
        $this->assertSame(array(1,3),$this->coreIds($this->stored()));
    }
    public function testSave()
    {
        $m=$this->fixtureModel(); $row=$m->find(1);
        $this->assertSame('alice',$row['name']); $m->name='saved-through-data-object';
        $this->assertSame(1,(int)$m->save());
        $rows=$this->stored(); $this->assertSame('saved-through-data-object',$rows[0]['name']);
        $this->assertSame('bob',$rows[1]['name']);
    }
    public function testLocalScope()
    {
        $m=$this->fixtureModel()->scopes(array('adult'=>array('where'=>array('age'=>array('gt',25)),'order'=>'id ASC')));
        $this->assertSame(array(2,3),$this->coreIds($m->scope('adult')->select()));
        $this->assertSame(array(1,2,3),$this->coreIds($m->order('id ASC')->select()));
    }
    public function testIncrement()
    {
        $this->assertSame(1,(int)$this->fixtureModel()->where(array('id'=>1))->setInc('age',3));
        $rows=$this->stored(null,'id=1'); $this->assertSame(24,(int)$rows[0]['age']);
    }
    public function testDecrement()
    {
        $this->assertSame(1,(int)$this->fixtureModel()->where(array('id'=>3))->setDec('age',5));
        $rows=$this->stored(null,'id=3'); $this->assertSame(35,(int)$rows[0]['age']);
    }
    public function testClone()
    {
        $m=$this->fixtureModel(); $m->find(1); $copy=clone $m; $copy->name='copy-name';
        $this->assertSame('alice',$m->name); $this->assertSame('copy-name',$copy->name);
        $this->assertTrue($copy->save()!==false);
        $rows=$this->stored(null,'id=1'); $this->assertSame('copy-name',$rows[0]['name']);
    }
    public function testPaginate()
    {
        $rows=$this->fixtureModel()->order('id ASC')->page(2,2)->select();
        $this->assertSame(array(3),$this->coreIds($rows));
        $this->assertSame(3,(int)$this->fixtureModel()->count());
    }
    public function testAggregate()
    {
        $this->assertSame(3,(int)$this->fixtureModel()->count());
        $this->assertSame(91,(int)$this->fixtureModel()->sum('age'));
        $this->assertSame(40,(int)$this->fixtureModel()->max('age'));
    }
    public function testReadonlyField()
    {
        $this->coreConfigureApplication();
        $m=new CoreAdvancedModel($this->table,$this->coreConfig()); $m->readonlyFields(array('name'));
        $this->assertTrue($m->where(array('id'=>1))->save(array('name'=>'must-not-change','age'=>28))!==false);
        $rows=$this->stored(null,'id=1'); $this->assertSame('alice',$rows[0]['name']); $this->assertSame(28,(int)$rows[0]['age']);
    }
    public function testSaveAll()
    {
        // 仅对标批量新增；ThinkPHP没有混合新增/更新的saveAll接口。
        $data=array(array('id'=>4,'name'=>'batch-a','age'=>24),array('id'=>5,'name'=>'batch-b','age'=>25));
        $m=$this->fixtureModel(); $returned=$m->addAll($data);
        $rows=$this->stored(null,'id IN (4,5)'); $this->assertSame(array(4,5),$this->coreIds($rows));
        $this->assertSame('batch-b',$rows[1]['name']);
        $this->log('BATCH_ADD_RETURN',array('api'=>'Model::addAll','value'=>$returned,'php_type'=>gettype($returned),'sql'=>$m->getLastSql(),
            'expected_native'=>2,'note'=>'原TP addAll会优先返回lastInsertId；真实返回差异保留为失败，不用存值成功覆盖。'));
        $this->assertSame(2,$returned,'对标原生普通主键批量新增返回影响行数2；不能把历史/显式编号当影响行数。');
    }
    public function testValue()
    {
        // 原模型getField读取标量，不宣称支持ThinkORM的valueWithAttr。
        $this->assertSame('alice',$this->fixtureModel()->where(array('id'=>1))->getField('name'));
        $this->assertSame(40,(int)$this->fixtureModel()->where(array('id'=>3))->getField('age'));
    }
    public function testColumn()
    {
        $names=$this->fixtureModel()->order('id ASC')->getField('name',true);
        $this->assertSame(array('alice','bob','carol'),$names);
        $this->assertSame(array(1=>'alice',2=>'bob',3=>'carol'),$this->fixtureModel()->order('id ASC')->getField('id,name'));
    }
}
