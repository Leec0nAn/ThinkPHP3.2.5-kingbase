<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlConnectionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('connection'); }
    public function testConnectionCreation()
    {
        $this->assertTrue($this->context()->rawPDO() instanceof \PDO);
        $this->assertSame(3,(int)$this->model()->count());
    }
    public function testExecuteSelect()
    {
        $rows=$this->context()->query('SELECT `id`,`name` FROM '.$this->context()->quoteIdentifier($this->table).' ORDER BY `id`');
        $this->assertSame(array(1,2,3),$this->coreIds($rows)); $this->assertSame('bob',$rows[1]['name']);
    }
    public function testExecuteInsert()
    {
        $result=$this->context()->execute('INSERT INTO '.$this->context()->quoteIdentifier($this->table).' (`id`,`name`) VALUES (4,\'dave\')');
        $this->assertSame(1,(int)$result); $rows=$this->stored(null,'id=4');
        $this->assertCount(1,$rows); $this->assertSame('dave',$rows[0]['name']);
    }
    public function testExecuteUpdate()
    {
        $result=$this->context()->execute('UPDATE '.$this->context()->quoteIdentifier($this->table).' SET `age`=22 WHERE `id`=1');
        $this->assertSame(1,(int)$result); $rows=$this->stored();
        $this->assertSame(22,(int)$rows[0]['age']); $this->assertSame(30,(int)$rows[1]['age']);
    }
    public function testExecuteDelete()
    {
        $result=$this->context()->execute('DELETE FROM '.$this->context()->quoteIdentifier($this->table).' WHERE `id`=2');
        $this->assertSame(1,(int)$result); $this->assertSame(array(1,3),$this->coreIds($this->stored()));
    }
    public function testTransactionCommit()
    {
        $c=$this->context(); $c->begin();
        try { $this->model()->where(array('id'=>1))->save(array('age'=>55)); $c->commit(); }
        catch (\Exception $e) { $c->rollback(); throw $e; }
        $rows=$this->stored(null,'id=1'); $this->assertSame(55,(int)$rows[0]['age']);
    }
    public function testTransactionRollback()
    {
        $c=$this->context(); $c->begin();
        try { $this->model()->where(array('id'=>2))->delete(); $c->rollback(); }
        catch (\Exception $e) { $c->rollback(); throw $e; }
        $this->assertSame(array(1,2,3),$this->coreIds($this->stored()));
    }
    public function testNestedTransactions()
    {
        // 原Model::startTrans会先commit，嵌套计数属于公开Driver接口，不能混用两层的语义。
        $c=$this->context(); $driver=$c->driver(); $driver->startTrans();
        try {
            $this->model()->where(array('id'=>1))->save(array('age'=>51));
            $driver->startTrans(); $this->model()->where(array('id'=>2))->save(array('age'=>52));
            $driver->commit();
            $pending=$this->stored();
            $this->assertSame(21,(int)$pending[0]['age'],'内层commit后，独立连接不应看见外层未提交修改。');
            $this->assertSame(30,(int)$pending[1]['age']);
            $writer=$this->model()->order('id ASC')->select();
            $this->assertSame(51,(int)$writer[0]['age']); $this->assertSame(52,(int)$writer[1]['age']);
            $driver->rollback();
        } catch (\Exception $e) { $driver->rollback(); throw $e; }
        $rows=$this->stored(); $this->assertSame(21,(int)$rows[0]['age']); $this->assertSame(30,(int)$rows[1]['age']);
    }
    public function testParameterBinding()
    {
        $rows=$this->model()->where('id=:wanted')->bind(':wanted',2,\PDO::PARAM_INT)->select();
        $this->assertSame(array(2),$this->coreIds($rows)); $this->assertSame('bob',$rows[0]['name']);
    }
    public function testGetLastInsertId()
    {
        $table=$this->coreCreateTable('auto','`id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,`name` VARCHAR(60)');
        $model=$this->model($table); $id=$model->add(array('name'=>'generated'));
        $this->assertSame(1,(int)$id); $this->assertSame(1,(int)$model->getLastInsID());
        $rows=$this->stored($table); $this->assertSame(array(1),$this->coreIds($rows));
    }
    public function testGetFields()
    {
        $fields=$this->context()->getFields($this->table);
        $this->log('CORE_METADATA_FIELDS',$fields);
        foreach (array('id','name','age','score') as $name) $this->assertTrue(isset($fields[$name]));
    }
    public function testGetTableInfo()
    {
        // 对标字段与主键读取能力，使用ThinkPHP自己的getDbFields/getPk。
        $model=$this->fixtureModel(); $fields=$model->getDbFields();
        $this->assertTrue(in_array('name',$fields,true)); $this->assertSame('id',$model->getPk());
    }
    public function testClose()
    {
        $this->context()->rawPDO(); $this->context()->close();
        $this->assertSame(3,(int)$this->model()->count());
        $this->assertTrue($this->context()->rawPDO() instanceof \PDO);
    }
    public function testInvalidQuery()
    {
        $self=$this;
        $this->coreAssertFailure(function() use($self) { return $self->context()->query('SELECT no_such_column FROM '.$self->context()->quoteIdentifier($self->table)); });
        $this->assertSame(array(1,2,3),$this->coreIds($this->stored()));
    }
    public function testInvalidExecute()
    {
        $self=$this;
        $this->coreAssertFailure(function() use($self) { return $self->context()->execute('UPDATE '.$self->context()->quoteIdentifier($self->table).' SET no_such_column=1'); });
        $this->assertSame(array(1,2,3),$this->coreIds($this->stored()));
    }
    public function testParameterBindingErrors()
    {
        $self=$this;
        $this->coreAssertFailure(function() use($self) { return $self->context()->query('SELECT :missing_value AS probe'); });
        $this->assertSame(3,(int)$this->model()->count());
    }
    public function testConnectionReuse()
    {
        $a=$this->context()->rawPDO(); $this->model()->where(array('id'=>1))->find();
        $this->model()->where(array('id'=>2))->find();
        $this->assertTrue($a===$this->context()->rawPDO());
    }
    public function testPreparedStatementReuse()
    {
        // 来源方法是同一INSERT结构反复换参数，不是复用公开PDOStatement对象。
        $sqls=array();
        for($i=4;$i<=6;++$i) {
            $m=$this->model()->bind(':id',$i,\PDO::PARAM_INT)->bind(':name','prepared-'.$i,\PDO::PARAM_STR);
            $this->assertTrue($m->add(array('id'=>':id','name'=>':name'))!==false);
            $sqls[]=$m->getLastSql();
        }
        $rows=$this->stored(null,'id IN (4,5,6)'); $this->assertSame(array(4,5,6),$this->coreIds($rows));
        $this->assertSame(array('prepared-4','prepared-5','prepared-6'),array($rows[0]['name'],$rows[1]['name'],$rows[2]['name']));
        $this->log('REPEATED_INSERT_SQL',$sqls);
    }
    public function testGetTables()
    {
        $this->assertTrue(in_array($this->table,$this->context()->getTables(),true));
    }
    public function testQueryStartTime()
    {
        // 来源用例验证SQL执行耗时，不是调用一个名为getQueryStartTime的接口。
        $start=microtime(true);
        $this->context()->query('SELECT SLEEP(0.01) AS elapsed_wait');
        $duration=microtime(true)-$start;
        $this->log('CORE_QUERY_DURATION',array('seconds'=>$duration,'minimum'=>0.01));
        $this->assertTrue($duration>=0.01,'SLEEP调用的执行时间应达到来源用例指定的0.01秒。');
    }
}
