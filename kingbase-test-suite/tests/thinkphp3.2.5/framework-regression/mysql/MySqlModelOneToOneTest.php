<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelOneToOneTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected $children;
    protected function setUp() { list($this->table,$this->children)=$this->relationTables(); }
    public function testBindAttr()
    {
        $link=$this->hasOneLink($this->children,array('as_fields'=>'name:profile_name'));
        $m=$this->relationModel($this->table,array('profile'=>$link));
        $row=$m->relation(true)->find(1);
        $this->assertSame('alice',$row['name']); $this->assertSame('profile-a',$row['profile_name']);
        $this->assertFalse(isset($row['profile']));
    }
    public function testBasicRelation()
    {
        $m=$this->relationModel($this->table,array('profile'=>$this->hasOneLink($this->children)));
        $row=$m->relation('profile')->find(1);
        $this->assertSame('alice',$row['name']); $this->assertSame(10,(int)$row['profile']['id']);
        $this->assertSame('profile-a',$row['profile']['name']);
    }
    public function testEagerLoading()
    {
        // 验证relation(true)一次返回多条主记录及关联数据，不宣称实现ThinkORM的with批量预加载优化。
        $m=$this->relationModel($this->table,array('profile'=>$this->hasOneLink($this->children,array('condition'=>'1=1'))));
        $rows=$m->relation(true)->order('id ASC')->select();
        $this->assertSame(array(1,2,3),$this->coreIds($rows));
        $this->assertSame(1,(int)$rows[0]['profile']['group_id']);
        $this->assertSame('profile-b',$rows[1]['profile']['name']);
        $this->assertTrue(empty($rows[2]['profile']));
    }
    public function testRelationSave()
    {
        $m=$this->relationModel($this->table,array('profile'=>$this->hasOneLink($this->children,array('condition'=>'1=1'))));
        $result=$m->relation(true)->add(array('id'=>4,'name'=>'parent-new','profile'=>array('id'=>14,'name'=>'child-new')));
        $this->assertTrue($result!==false);
        $parent=$this->stored(null,'id=4'); $child=$this->stored($this->children,'id=14');
        $this->assertSame('parent-new',$parent[0]['name']); $this->assertSame(4,(int)$child[0]['group_id']);
        $this->assertSame('child-new',$child[0]['name']);
    }
    public function testRelationDelete()
    {
        $m=$this->relationModel($this->table,array('profile'=>$this->hasOneLink($this->children)));
        $this->assertSame(1,(int)$m->relation(true)->delete(1));
        $this->assertSame(array(2,3),$this->coreIds($this->stored()));
        $this->assertSame(array(11,12),$this->coreIds($this->stored($this->children)));
    }
}
