<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlDbTransactionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('transaction'); }
    public function testTransaction()
    {
        // ThinkPHP使用显式事务接口，不把ThinkORM的闭包事务复制到旧框架。
        $c=$this->context(); $c->begin();
        try { $this->model()->add(array('id'=>4,'name'=>'commit-row')); $c->commit(); }
        catch (\Exception $e) { $c->rollback(); throw $e; }
        $this->assertSame(array(1,2,3,4),$this->coreIds($this->stored()));
        $c->begin();
        try { $this->model()->where(array('id'=>4))->delete(); $c->rollback(); }
        catch (\Exception $e) { $c->rollback(); throw $e; }
        $this->assertSame(array(1,2,3,4),$this->coreIds($this->stored()));
    }
}
