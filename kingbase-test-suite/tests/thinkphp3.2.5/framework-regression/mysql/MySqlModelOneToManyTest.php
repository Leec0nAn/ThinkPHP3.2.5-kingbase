<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelOneToManyTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected $children;
    protected function setUp() { list($this->table,$this->children)=$this->relationTables(); }
    public function testHasManyRelation()
    {
        $m=$this->relationModel($this->table,array('children'=>$this->hasManyLink($this->children)));
        $row=$m->relation(true)->find(1);
        $this->assertSame(array(10,12),$this->coreIds($row['children']));
        $this->assertSame('profile-a',$row['children'][0]['name']);
        $second=$m->relation(true)->find(2); $this->assertSame(array(11),$this->coreIds($second['children']));
        $none=$m->relation(true)->find(3); $this->assertSame(array(),$none['children']);
    }
}
