<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlDatabaseConnectorTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('connector'); }
    public function testMySqlConnector()
    {
        $driver=$this->context()->driver();
        $this->assertTrue($driver instanceof \Think\Db\Driver);
        $this->assertSame(3,(int)$this->model()->count());
    }
    public function testMySqlDsnGeneration()
    {
        $driver=$this->context()->driver();
        $method=new \ReflectionMethod($driver,'parseDsn'); $method->setAccessible(true);
        $dsn=$method->invoke($driver,$this->context()->config());
        $prefix=$this->backend()==='kingbase'?'kdb:':'mysql:';
        $this->assertSame(0,strpos($dsn,$prefix));
        $this->assertTrue(strpos($dsn,'dbname='.$this->context()->config()['database'])!==false);
        $this->assertTrue(strpos($dsn,'host='.$this->context()->config()['hostname'])!==false);
    }
    public function testMySqlFieldsRetrieval()
    {
        $auto=$this->coreCreateTable('field_auto','`id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,`name` VARCHAR(100) NOT NULL,`note` VARCHAR(100) DEFAULT NULL');
        $fields=$this->context()->getFields($auto);
        $this->log('CORE_METADATA_FIELDS',array('backend'=>$this->backend(),'fields'=>$fields));
        $this->assertTrue((bool)$fields['id']['primary']); $this->assertTrue((bool)$fields['id']['autoinc']);
        // 这里验证真实表结构。原TP Mysql把SHOW返回的NO误判为false时，保留基线失败，不按后端改相反预期。
        $this->assertTrue((bool)$fields['name']['notnull'],'真实表定义name为NOT NULL；原生失败应记录为原ThinkPHP元数据读取缺陷。');
        $this->assertFalse((bool)$fields['note']['notnull']);
        $this->assertSame(null,$fields['note']['default']);
    }
    public function testMySqlTablesRetrieval()
    {
        $names=$this->context()->getTables(); $this->assertTrue(in_array($this->table,$names,true));
    }
    public function testMySqlTransactionSupport()
    {
        $c=$this->context(); $c->begin();
        try { $this->model()->where(array('id'=>1))->save(array('age'=>61)); $c->commit();
            $c->begin(); $this->model()->where(array('id'=>2))->save(array('age'=>62)); $c->rollback(); }
        catch (\Exception $e) { $c->rollback(); throw $e; }
        $rows=$this->stored(); $this->assertSame(61,(int)$rows[0]['age']); $this->assertSame(30,(int)$rows[1]['age']);
    }
    public function testConnectorConfigValidation()
    {
        $config=$this->coreConfig(); $config['DB_HOST']='127.0.0.1'; $config['DB_PORT']=1;
        unset($config['DB_DSN']);
        $this->coreAssertFailure(function() use($config) { return \Think\Db::getInstance($config)->query('SELECT 1'); });
        $this->assertSame(3,(int)$this->model()->count());
    }
    public function testConnectorErrorHandling()
    {
        $self=$this;
        $this->coreAssertFailure(function() use($self) { return $self->model()->add(array('id'=>1,'name'=>'duplicate')); });
        $rows=$this->stored(); $this->assertCount(3,$rows); $this->assertSame('alice',$rows[0]['name']);
    }
    public function testConnectorConnectionPooling()
    {
        // 来源方法只验证两个独立连接器均能查询，并未断言连接池身份。
        $class=get_class($this->context()->driver()); $config=$this->context()->config();
        $a=new $class($config); $b=new $class($config);
        try {
            $first=$a->query('SELECT 1 AS result'); $second=$b->query('SELECT 2 AS result');
            $this->assertSame(1,(int)$first[0]['result']); $this->assertSame(2,(int)$second[0]['result']);
        } finally { $a->close(); $b->close(); }
    }
    public function testConnectorCharsetHandling()
    {
        $this->assertTrue($this->model()->add(array('id'=>4,'name'=>'张三，中文✓'))!==false);
        $rows=$this->stored(null,'id=4'); $this->assertSame('张三，中文✓',$rows[0]['name']);
        $row=$this->model()->where(array('id'=>4))->find(); $this->assertSame('张三，中文✓',$row['name']);
    }
    public function testConnectorParameterBinding()
    {
        $rows=$this->model()->where('name=:name')->bind(':name','alice',\PDO::PARAM_STR)->select();
        $this->assertSame(array(1),$this->coreIds($rows));
    }
}
