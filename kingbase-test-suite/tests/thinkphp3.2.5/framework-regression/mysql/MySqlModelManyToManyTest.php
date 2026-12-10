<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelManyToManyTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected $roles;
    protected $pivot;
    protected function setUp()
    {
        list($this->table,$this->roles)=$this->relationTables();
        $this->pivot=$this->coreCreateTable('pivot','`id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,`parent_id` INT,`role_id` INT,`active` INT DEFAULT 1');
        $this->coreSeed($this->pivot,array(
            array('parent_id'=>1,'role_id'=>10,'active'=>1),array('parent_id'=>1,'role_id'=>12,'active'=>0),array('parent_id'=>2,'role_id'=>11,'active'=>1)));
    }
    protected function linked($condition='')
    {
        $link=array('mapping_type'=>\Think\Model\RelationModel::MANY_TO_MANY,'class_name'=>$this->roles,
            'mapping_name'=>'roles','mapping_key'=>'id','foreign_key'=>'parent_id','relation_foreign_key'=>'role_id',
            'relation_table'=>$this->pivot,'mapping_order'=>'b.id ASC','mapping_limit'=>'');
        if($condition!=='') $link['condition']=$condition;
        return $this->relationModel($this->table,array('roles'=>$link));
    }
    public function testManyToManyRelation()
    {
        $row=$this->linked()->relation(true)->find(1);
        $this->assertSame(array(10,12),$this->coreIds($row['roles']));
        $this->assertSame('profile-a',$row['roles'][0]['name']);
        $row=$this->linked()->relation(true)->find(2); $this->assertSame(array(11),$this->coreIds($row['roles']));
    }
    public function testWherePivot()
    {
        // 使用RelationModel的condition限定中间表，不能称为ThinkORM wherePivot接口。
        $row=$this->linked('a.active=1')->relation(true)->find(1);
        $this->assertSame(array(10),$this->coreIds($row['roles']));
    }
    public function testManyToManySync()
    {
        // ThinkPHP relationSave对该关联先删除再重建，验证相同的关联集合替换能力。
        $m=$this->linked(); $m->data(array('id'=>1,'roles'=>array(array('id'=>11))));
        $this->assertTrue($m->relationSave()!==false);
        $rows=$this->context()->observe('SELECT parent_id,role_id FROM '.$this->context()->quoteIdentifier($this->pivot).' ORDER BY parent_id,role_id');
        $pairs=array(); foreach($rows as $r) $pairs[]=array((int)$r['parent_id'],(int)$r['role_id']);
        $this->assertSame(array(array(1,11),array(2,11)),$pairs);
        $row=$this->linked()->relation(true)->find(1); $this->assertSame(array(11),$this->coreIds($row['roles']));
    }
}
