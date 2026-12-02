<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(__DIR__)) . '/support/thinkphp3.2.5/CoreFixtures.php';

class DbTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('db'); }
    public function testColumn()
    {
        // ThinkPHP用getField取得一列或按首列索引的字段列表。
        $names=$this->model()->order('id ASC')->getField('name',true);
        $this->assertSame(array('alice','bob','carol'),$names);
        $map=$this->model()->order('id ASC')->getField('id,name');
        $this->assertSame(array(1=>'alice',2=>'bob',3=>'carol'),$map);
        $this->assertSame('bob',$this->model()->where(array('id'=>2))->getField('name'));
    }
    public function testWhereIn()
    {
        $rows=$this->model()->where(array('id'=>array('in',array(1,3))))->order('id ASC')->select();
        $this->assertSame(array(1,3),$this->coreIds($rows));
        $rows=$this->model()->where(array('id'=>array('not in',array(1,3))))->select();
        $this->assertSame(array(2),$this->coreIds($rows));
    }
    public function testException()
    {
        $self=$this;
        $this->coreAssertFailure(function() use($self) { return $self->model()->field('does_not_exist')->select(); });
        $this->assertSame(3,(int)$this->model()->count());
    }
    public function testPaginate()
    {
        $rows=$this->model()->order('id ASC')->page(2,2)->select();
        $this->assertSame(array(3),$this->coreIds($rows));
        $this->assertSame(3,(int)$this->model()->count());
    }
    public function testAggregate()
    {
        $this->assertSame(3,(int)$this->model()->count());
        $this->assertSame(91,(int)$this->model()->sum('age'));
        $this->assertSame(21,(int)$this->model()->min('age'));
        $this->assertSame(40,(int)$this->model()->max('age'));
        $this->assertTrue(abs((float)$this->model()->avg('age')-91/3)<0.0001);
    }
}
