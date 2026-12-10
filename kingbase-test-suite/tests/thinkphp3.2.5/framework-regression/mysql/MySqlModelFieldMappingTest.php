<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelFieldMappingTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('mapping'); }
    public function testBasicFieldMapping()
    {
        // ThinkPHP的_map为“表单键=>数据库字段”，方向与ThinkORM的mapping不同。
        $m=$this->fixtureModel()->fieldMap(array('display_name'=>'name','years'=>'age'));
        $data=$m->create(array('id'=>4,'display_name'=>'mapped-user','years'=>'35'),\Think\Model::MODEL_INSERT);
        $this->assertSame('mapped-user',$data['name']); $this->assertSame('35',$data['age']);
        $this->assertFalse(isset($data['display_name'])); $this->assertTrue($m->add()!==false);
        $rows=$this->stored(null,'id=4'); $this->assertSame('mapped-user',$rows[0]['name']); $this->assertSame(35,(int)$rows[0]['age']);
        \C('READ_DATA_MAP',true);
        try { $read=$m->find(4); $this->assertSame('mapped-user',$read['display_name']); }
        finally { \C('READ_DATA_MAP',false); }
    }
}
