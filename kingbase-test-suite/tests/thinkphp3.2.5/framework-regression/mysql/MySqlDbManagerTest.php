<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlDbManagerTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('manager'); }

    public function testConstructor()
    {
        $driver=\Think\Db::getInstance($this->coreConfig());
        $this->assertTrue($driver instanceof \Think\Db\Driver);
        $rows=$driver->query('SELECT 1 AS probe');
        $this->assertSame(1,(int)$rows[0]['probe']);
    }
    public function testSetAndGetConfig()
    {
        $this->coreConfigureApplication();
        $this->assertSame($this->coreConfig()['DB_TYPE'],\C('DB_TYPE'));
        $this->assertSame($this->coreConfig()['DB_NAME'],\C('DB_NAME'));
        $rows=$this->model()->where(array('id'=>1))->select();
        $this->assertSame(array(1),$this->coreIds($rows));
    }
    public function testConnectWithDefaultConnection()
    {
        $this->coreConfigureApplication();
        $driver=\Think\Db::getInstance();
        $rows=$driver->query('SELECT COUNT(*) AS n FROM '.$this->context()->quoteIdentifier($this->table));
        $this->assertSame(3,(int)$rows[0]['n']);
    }
    public function testConnectWithArrayConfig()
    {
        $driver=\Think\Db::getInstance($this->coreConfig());
        $rows=$driver->query('SELECT `name` FROM '.$this->context()->quoteIdentifier($this->table).' WHERE `id`=1');
        $this->assertSame('alice',$rows[0]['name']);
    }
    public function testConnectWithSpecificConnection()
    {
        $this->coreConfigureApplication(); \C('CORE_NAMED_CONNECTION',$this->coreConfig());
        $m=new \Think\Model('','',$this->coreConfig());
        $m->db(8,'CORE_NAMED_CONNECTION',true);
        $this->assertTrue($m->db() instanceof \Think\Db\Driver);
        $this->assertSame(3,(int)$m->table($this->table)->count());
    }
    public function testConnectionCaching()
    {
        $a=\Think\Db::getInstance($this->coreConfig()); $b=\Think\Db::getInstance($this->coreConfig());
        $this->assertTrue($a===$b);
        $this->assertTrue($a->connect()===$b->connect());
        $this->assertSame(3,(int)$this->model()->count());
    }
    public function testRawExpression()
    {
        $rows=$this->model()->field('id,age+1 AS next_age')->where(array('id'=>1))->select();
        $this->assertSame(22,(int)$rows[0]['next_age']);
        $this->assertTrue(strpos($this->context()->getLastSql(),'age+1')!==false);
    }
    public function testMagicCallMethods()
    {
        $row=$this->model()->getByName('bob');
        $this->assertSame(2,(int)$row['id']);
        $this->assertSame('carol',$this->model()->getFieldById(3,'name'));
    }
    public function testTransactionMethods()
    {
        $c=$this->context(); $c->begin();
        try { $this->model()->where(array('id'=>1))->save(array('age'=>99)); $c->rollback(); }
        catch (\Exception $e) { $c->rollback(); throw $e; }
        $rows=$this->stored(null,'id=1'); $this->assertSame(21,(int)$rows[0]['age']);
    }
    public function testConnectionTypeResolution()
    {
        $driver=$this->context()->driver();
        $expected=$this->backend()==='kingbase'?'Think\\Db\\Driver\\Kingbase':'Think\\Db\\Driver\\Mysql';
        $this->assertTrue($driver instanceof $expected);
        $this->assertSame($this->backend()==='kingbase'?'kdb':'mysql',$this->context()->rawPDO()->getAttribute(\PDO::ATTR_DRIVER_NAME));
    }
    public function testArrayConfigHashing()
    {
        $config=$this->coreConfig(); $a=\Think\Db::getInstance($config); $b=\Think\Db::getInstance($config);
        $this->assertTrue($a===$b);
        $different=$config; $different['DB_DEBUG']=true;
        $this->assertTrue($a!==\Think\Db::getInstance($different));
        $this->assertSame(3,(int)$this->model()->count());
    }
}
