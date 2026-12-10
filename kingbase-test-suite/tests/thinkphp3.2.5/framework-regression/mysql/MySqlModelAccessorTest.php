<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelAccessorTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('filter'); $this->coreConfigureApplication(); }
    public function testBasicAccessor()
    {
        // 使用AdvModel原生读取过滤器，不模拟ThinkORM的getXxxAttr计算属性。
        $m=new CoreAdvancedModel($this->table,$this->coreConfig()); $m->filters(array('name'=>array('','strtoupper')));
        $row=$m->find(1); $this->assertSame('ALICE',$row['name']);
        $stored=$this->stored(null,'id=1'); $this->assertSame('alice',$stored[0]['name']);
    }
    public function testBasicMutator()
    {
        $m=new CoreAdvancedModel($this->table,$this->coreConfig()); $m->filters(array('name'=>array('trim','')));
        $this->assertTrue($m->add(array('id'=>4,'name'=>'  trim-me  '))!==false);
        $rows=$this->stored(null,'id=4'); $this->assertSame('trim-me',$rows[0]['name']);
    }
    public function testCombinedAccessorMutator()
    {
        $m=new CoreAdvancedModel($this->table,$this->coreConfig()); $m->filters(array('name'=>array('trim','strtoupper')));
        $this->assertTrue($m->add(array('id'=>4,'name'=>'  mixed  '))!==false);
        $row=$m->find(4); $this->assertSame('MIXED',$row['name']);
        $stored=$this->stored(null,'id=4'); $this->assertSame('mixed',$stored[0]['name']);
    }
}
