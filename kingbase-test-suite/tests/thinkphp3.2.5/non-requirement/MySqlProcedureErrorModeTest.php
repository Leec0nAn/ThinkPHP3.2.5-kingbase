<?php
namespace KingbaseTestSuite\ThinkPHP32\StoredPrograms;

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use PDO;
use Think\Db\Driver\Kingbase;

Bootstrap::loadFramework('thinkphp3.2.5');

class MySqlProcedureErrorModeTest extends ThinkPHP32TestCase
{
    // Issue #17：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认。
    // 关联 #7：验证 procedure() 预览、预处理失败、空结果和正常调用均不改变原有 PDO 错误模式。
    public function testProcedureKeepsConnectionErrorMode()
    {
        $driver = new ProcedureDriverFixture(array('kdb_mode' => 'mysql', 'dsn' => 'fixture:procedure'));
        $pdo = new ProcedurePdoFixture();
        $driver->connection = $pdo;
        $pdo->mode = PDO::ERRMODE_EXCEPTION;

        $this->assertSame('CALL sample()', $driver->procedure('CALL sample()', true));
        $this->assertSame(0, $driver->connectionCalls);
        $this->assertSame(0, $pdo->attributeChanges);
        $this->assertSame(PDO::ERRMODE_EXCEPTION, $pdo->mode);

        $this->assertFalse($driver->procedure('CALL sample()'));
        $this->assertSame(PDO::ERRMODE_WARNING, $pdo->modeDuringPrepare);
        $this->assertSame(PDO::ERRMODE_EXCEPTION, $pdo->mode);

        $pdo->mode = PDO::ERRMODE_SILENT;
        $pdo->statement = new ProcedureStatementFixture(array());
        $this->assertSame(null, $driver->procedure('CALL sample()'));
        $this->assertSame(PDO::ERRMODE_SILENT, $pdo->mode);

        $pdo->statement = new ProcedureStatementFixture(array(array('sample' => '123')));
        $this->assertSame(array(array(array('sample' => '123'))), $driver->procedure('CALL sample()'));
        $this->assertSame(PDO::ERRMODE_SILENT, $pdo->mode);

        $driver->connection = null;
        $this->assertFalse($driver->procedure('CALL sample()'));

        // 实库用同一连接核对预览后未改变业务设置的错误模式。
        $actual = $this->context()->driver();
        $connection = $actual->connect();
        $original = $connection->getAttribute(PDO::ATTR_ERRMODE);
        $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        try {
            $this->assertSame('CALL sample()', $actual->procedure('CALL sample()', true));
            $this->assertSame(PDO::ERRMODE_EXCEPTION, $connection->getAttribute(PDO::ATTR_ERRMODE));
            $this->assertTrue(is_array($actual->query('SELECT 1')));
        } finally {
            $connection->setAttribute(PDO::ATTR_ERRMODE, $original);
        }
    }
}

class ProcedureDriverFixture extends Kingbase
{
    public $connection;
    public $connectionCalls = 0;

    protected function initConnect($master = true)
    {
        ++$this->connectionCalls;
        $this->_linkID = $this->connection;
    }

    public function error()
    {
        return 'prepare failed';
    }
}

class ProcedurePdoFixture
{
    public $mode;
    public $modeDuringPrepare;
    public $attributeChanges = 0;
    public $statement = false;

    public function getAttribute($attribute) { return $this->mode; }
    public function setAttribute($attribute, $value)
    {
        ++$this->attributeChanges;
        $this->mode = $value;
        return true;
    }
    public function prepare($query)
    {
        $this->modeDuringPrepare = $this->mode;
        return $this->statement;
    }
}

class ProcedureStatementFixture
{
    private $rows;
    public function __construct(array $rows) { $this->rows = $rows; }
    public function execute() { return true; }
    public function fetchAll($style) { return $this->rows; }
    public function columnCount() { return 0; }
    public function nextRowset() { return false; }
}
