<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlQueryApiTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    use \KingbaseTestSuite\Support\QueryScenarioTemplate;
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
        $this->assertQueryIds(function () {
            return $this->selectQueryRows($this->model(), 'id ASC', function ($query) {
                return $query->where(array('id' => array('in', array(1, 3))));
            });
        }, array(1, 3));
        $this->assertQueryIds(function () {
            return $this->selectQueryRows($this->model(), null, function ($query) {
                return $query->where(array('id' => array('not in', array(1, 3))));
            });
        }, array(2));
    }
    public function testException()
    {
        $self=$this;
        $this->coreAssertFailure(function() use($self) { return $self->model()->field('does_not_exist')->select(); });
        $this->assertSame(3,(int)$this->model()->count());
    }
    public function testPaginate()
    {
        $this->assertQueryIds(function () {
            return $this->selectQueryRows($this->model(), 'id ASC', null, function ($query) {
                return $query->page(2, 2);
            });
        }, array(3));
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
