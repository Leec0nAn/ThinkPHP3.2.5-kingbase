<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelSelfRelationTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp()
    {
        $this->table=$this->coreTable('selfref',false);
        $this->coreSeed($this->table,array(array('id'=>1,'name'=>'root','group_id'=>0),
            array('id'=>2,'name'=>'branch-a','group_id'=>1),array('id'=>3,'name'=>'branch-b','group_id'=>1),
            array('id'=>4,'name'=>'leaf-a','group_id'=>2),array('id'=>5,'name'=>'leaf-b','group_id'=>2)));
    }
    protected function linked()
    {
        $children=$this->hasManyLink($this->table); $children['parent_key']='group_id';
        $parent=array('mapping_type'=>\Think\Model\RelationModel::BELONGS_TO,'class_name'=>$this->table,
            'mapping_name'=>'parent','parent_key'=>'group_id','foreign_key'=>'group_id');
        return $this->relationModel($this->table,array('children'=>$children,'parent'=>$parent));
    }
    public function testHasChildren()
    {
        $row=$this->linked()->relation('children')->find(1);
        $this->assertSame(array(2,3),$this->coreIds($row['children']));
        $row=$this->linked()->relation('children')->find(2);
        $this->assertSame(array(4,5),$this->coreIds($row['children']));
    }
    public function testBelongsToParent()
    {
        $row=$this->linked()->relation('parent')->find(2);
        $this->assertSame(1,(int)$row['parent']['id']); $this->assertSame('root',$row['parent']['name']);
        $row=$this->linked()->relation('parent')->find(4); $this->assertSame(2,(int)$row['parent']['id']);
    }
    public function testDeleteWithChildren()
    {
        $this->assertSame(1,(int)$this->linked()->relation('children')->delete(2));
        $this->assertSame(array(1,3),$this->coreIds($this->stored()));
    }
    public function testWithRelation()
    {
        // 对标第一层关联加载结果；不宣称支持ThinkORM with闭包及children.children语法。
        $rows=$this->linked()->relation('children')->where(array('group_id'=>0))->select();
        $this->assertCount(1,$rows); $this->assertSame(array(2,3),$this->coreIds($rows[0]['children']));
    }
}
