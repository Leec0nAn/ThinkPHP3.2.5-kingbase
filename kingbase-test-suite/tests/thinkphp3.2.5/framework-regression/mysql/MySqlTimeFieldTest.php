<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlTimeFieldTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('time'); }
    public function testAutoTimestamp()
    {
        $m=$this->fixtureModel()->autoRules(array(array('created_at','time',1,'function'),array('updated_at','time',3,'function')));
        $start=time(); $m->create(array('id'=>4,'name'=>'time-auto'),\Think\Model::MODEL_INSERT);
        $this->assertTrue($m->add()!==false); $rows=$this->stored(null,'id=4');
        $this->assertTrue((int)$rows[0]['created_at']>=$start); $this->assertTrue((int)$rows[0]['updated_at']>=$start);
    }
    public function testDisableAutoTimestamp()
    {
        $m=$this->fixtureModel(); $m->create(array('id'=>4,'name'=>'without-auto'),\Think\Model::MODEL_INSERT); $m->add();
        $rows=$this->stored(null,'id=4'); $this->assertSame(null,$rows[0]['created_at']); $this->assertSame(null,$rows[0]['updated_at']);
    }
    public function testCustomTimeFieldNames()
    {
        $m=$this->fixtureModel()->autoRules(array(array('created_at','time',1,'function'),array('updated_at','time',2,'function')));
        $m->create(array('id'=>4,'name'=>'custom-time'),1); $m->add();
        $m->create(array('id'=>4,'name'=>'custom-time-updated'),2); $m->save();
        $rows=$this->stored(null,'id=4'); $this->assertTrue((int)$rows[0]['created_at']>0); $this->assertTrue((int)$rows[0]['updated_at']>0);
    }
    public function testDifferentTimeFormats()
    {
        $table=$this->coreCreateTable('time_formats','`id` INT PRIMARY KEY,`d` DATE,`dt` DATETIME,`epoch` BIGINT');
        $this->assertTrue($this->fixtureModel($table)->add(array('id'=>1,'d'=>'2024-02-29','dt'=>'2024-02-29 12:34:56','epoch'=>1709208000))!==false);
        $rows=$this->stored($table); $this->assertSame('2024-02-29',$rows[0]['d']);
        $this->assertSame('2024-02-29 12:34:56',$rows[0]['dt']); $this->assertSame(1709208000,(int)$rows[0]['epoch']);
    }
    public function testTimeFieldQuery()
    {
        $this->coreSeed($this->table,array(array('id'=>4,'name'=>'time-1','created_at'=>1700000000),array('id'=>5,'name'=>'time-2','created_at'=>1800000000)));
        $rows=$this->fixtureModel()->where(array('created_at'=>array('between',array(1699999999,1700000001))))->select();
        $this->assertSame(array(4),$this->coreIds($rows));
    }
    public function testIntegerTimestamp()
    {
        $this->assertTrue($this->fixtureModel()->add(array('id'=>4,'name'=>'epoch','created_at'=>1700000000))!==false);
        $rows=$this->stored(null,'id=4'); $this->assertSame(1700000000,(int)$rows[0]['created_at']);
        $row=$this->fixtureModel()->find(4); $this->assertSame(1700000000,(int)$row['created_at']);
    }
    public function testDateTimeField()
    {
        $table=$this->coreCreateTable('datetime','`id` INT PRIMARY KEY,`when_value` DATETIME');
        $this->assertTrue($this->fixtureModel($table)->add(array('id'=>1,'when_value'=>'2024-02-29 12:34:56'))!==false);
        $row=$this->fixtureModel($table)->find(1); $this->assertSame('2024-02-29 12:34:56',$row['when_value']);
        $rows=$this->stored($table); $this->assertSame('2024-02-29 12:34:56',$rows[0]['when_value']);
    }
}
