<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelAutoFieldTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('autofield'); }
    public function testAutoField()
    {
        $m=$this->fixtureModel()->autoRules(array(
            array('name','trim',\Think\Model::MODEL_BOTH,'function'),
            array('status','1',\Think\Model::MODEL_INSERT,'string'),
            array('created_at','time',\Think\Model::MODEL_INSERT,'function'),
            array('updated_at','time',\Think\Model::MODEL_UPDATE,'function')));
        $before=time(); $data=$m->create(array('id'=>4,'name'=>'  auto-name  '),\Think\Model::MODEL_INSERT);
        $this->assertSame('auto-name',$data['name']); $this->assertSame('1',$data['status']);
        $this->assertTrue($m->add()!==false);
        $rows=$this->stored(null,'id=4'); $this->assertTrue((int)$rows[0]['created_at']>=$before);
        $this->assertSame(null,$rows[0]['updated_at']);
        $m->create(array('id'=>4,'name'=>'  changed  '),\Think\Model::MODEL_UPDATE); $this->assertTrue($m->save()!==false);
        $rows=$this->stored(null,'id=4'); $this->assertSame('changed',$rows[0]['name']);
        $this->assertTrue((int)$rows[0]['updated_at']>=$before);
    }
}
