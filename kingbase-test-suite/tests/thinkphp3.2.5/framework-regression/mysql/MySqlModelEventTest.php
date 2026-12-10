<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelEventTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('events'); }
    public function testInsertEvents()
    {
        $m=$this->fixtureModel(); $this->assertTrue($m->add(array('id'=>4,'name'=>'event-insert'))!==false);
        $this->assertSame(array('before_write','before_insert','after_insert'),$m->events);
        $rows=$this->stored(null,'id=4'); $this->assertSame('event-insert',$rows[0]['name']);
    }
    public function testUpdateEvents()
    {
        $m=$this->fixtureModel(); $this->assertTrue($m->where(array('id'=>1))->save(array('name'=>'event-update'))!==false);
        $this->assertSame(array('before_write','before_update','after_update'),$m->events);
        $rows=$this->stored(null,'id=1'); $this->assertSame('event-update',$rows[0]['name']);
    }
    public function testDeleteEvents()
    {
        $m=$this->fixtureModel(); $this->assertSame(1,(int)$m->delete(1));
        $this->assertSame(array('before_delete','after_delete'),$m->events);
        $m->clearEvents(); $m->denyDelete=true;
        $this->assertSame(false,$m->delete(2)); $this->assertSame(array('before_delete'),$m->events);
        $this->assertSame(array(2,3),$this->coreIds($this->stored()));
    }
    public function testWriteEvents()
    {
        // ThinkPHP提供before_write，没有ThinkORM的after_write事件。
        $m=$this->fixtureModel(); $m->add(array('id'=>4,'name'=>'event-write'));
        $this->assertSame('before_write',$m->events[0]);
        $m->clearEvents(); $m->where(array('id'=>4))->save(array('name'=>'event-write-updated'));
        $this->assertSame(array('before_write','before_update','after_update'),$m->events);
        $rows=$this->stored(null,'id=4'); $this->assertSame('event-write-updated',$rows[0]['name']);
    }
}
