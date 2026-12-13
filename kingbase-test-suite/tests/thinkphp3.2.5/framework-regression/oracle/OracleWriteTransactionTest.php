<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\Oracle;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/WriteTransactionFixturee165e188.php';

/** 独立原框架功能回归；共用夹具不含可执行测试方法。 */
class OracleWriteTransactionTest extends WriteTransactionFixturee165e188
{
    /** 显式主键新增记录。 */
    public function testInsertExplicitPrimaryKey()
    {
        $q=$this->modeTable($this->table); $data=$this->fieldData(array('id'=>4,'name'=>'new-row','age'=>24));
        $returned=$this->modeCall('insert_explicit',function() use($q,$data) { return $q->add($data); });
        $this->assertTrue($returned!==false); $this->assertStoredName(4,'new-row');
    }

    /** 按主键条件修改姓名。 */
    public function testUpdateByCondition()
    {
        $q=$this->modeTable($this->table);
        $returned=$this->modeCall('update_condition',function() use($q) { return $q->where(array('id'=>2))->save(array('name'=>'changed')); });
        $this->assertSame(1,(int)$returned); $this->assertStoredName(2,'changed'); $this->assertStoredName(1,'alice');
    }

    /** 删除指定主键记录。 */
    public function testDeleteByPrimaryKey()
    {
        $q=$this->modeTable($this->table);
        $returned=$this->modeCall('delete_id',function() use($q) { return $q->delete(2); });
        $this->assertSame(1,(int)$returned); $this->assertSame(array(1,3),$this->ids($this->modeStored($this->table)));
    }

    /** 使用原表达式规则修改数值。 */
    public function testExpressionUpdate()
    {
        $q=$this->modeTable($this->table);
        $returned=$this->modeCall('update_expression',function() use($q) { return $q->where(array('id'=>1))->save(array('age'=>array('exp','AGE+5'))); });
        $this->assertSame(1,(int)$returned); $rows=$this->modeStored($this->table); $this->assertSame(26,(int)$rows[0]['age']);
    }

    /** 事务提交保留修改。 */
    public function testCommit()
    {
        $this->assertAgeAfterTransaction(true, 55);
    }

    /** 事务回滚撤销修改。 */
    public function testRollback()
    {
        $this->assertAgeAfterTransaction(false, 21);
    }

    private function assertAgeAfterTransaction($commit, $expectedAge)
    {
        $c=$this->context()->connection();
        $this->modeCall('start_transaction',function() use($c) { return $c->startTrans(); });
        try {
            $q=$this->modeTable($this->table);
            $this->modeCall('transaction_update',function() use($q) { return $q->where(array('id'=>1))->save(array('age'=>55)); });
            if ($commit) {
                $this->modeCall('transaction_commit',function() use($c) { return $c->commit(); });
            } else {
                $this->modeCall('transaction_rollback',function() use($c) { return $c->rollback(); });
            }
        } catch(\Exception $error) { $c->rollback(); throw $error; }
        $this->modeVerifyFinalRows($this->table, function ($rows) use ($expectedAge) {
            $this->assertSame($expectedAge, (int) $rows[0]['age']);
        });
    }

    /** 事务内重复主键失败后回滚。 */
    public function testRollbackOnDuplicateKey()
    {
        $c=$this->context()->connection();
        $this->modeCall('start_transaction',function() use($c) { return $c->startTrans(); });
        try {
            $q=$this->modeTable($this->table);
            $this->modeCall('update_before_failure',function() use($q) { return $q->where(array('id'=>1))->save(array('age'=>99)); });
            $q=$this->modeTable($this->table); $data=$this->fieldData(array('id'=>1,'name'=>'duplicate'));
            $this->assertOperationFails('duplicate_in_transaction',function() use($q,$data) { return $q->add($data); });
        } finally { $this->modeCall('rollback_after_failure',function() use($c) { return $c->rollback(); }); }
        $this->modeVerifyFinalRows($this->table, function ($rows) {
            $this->assertSame(21, (int) $rows[0]['age']);
            $this->assertCount(3, $rows);
        });
    }

    /** 执行失败后继续有效查询。 */
    public function testFailureRecovery()
    {
        $c=$this->context()->connection(); $table=$this->context()->quoteIdentifier($this->table);
        $this->assertOperationFails('invalid_update',function() use($c,$table) { return $c->execute('UPDATE '.$table.' SET "NO_SUCH_COLUMN"=1'); });
        $rows=$this->rowsCall('query_after_failure',function() use($c) { return $c->query('SELECT 9 AS "PROBE" FROM dual'); });
        $this->assertSame(9,(int)$rows[0]['probe']); $this->assertCount(3,$this->modeStored($this->table));
    }

    /** 查询不存在字段时报告失败。 */
    public function testInvalidQuery()
    {
        $c=$this->context()->connection(); $table=$this->context()->quoteIdentifier($this->table);
        $this->assertOperationFails('invalid_query',function() use($c,$table) { return $c->query('SELECT "NO_SUCH_COLUMN" FROM '.$table); });
        $this->assertCount(3,$this->modeStored($this->table));
    }

    /** 命名参数查询。 */
    public function testParameterBinding()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('named_binding',function() use($q) { return $q->where('ID=:wanted')->bind(':wanted',2,\PDO::PARAM_INT)->select(); });
        $this->assertSame(array(2),$this->ids($rows)); $this->assertSame('bob',$rows[0]['name']);
    }

    /** 缺少占位符绑定时报告失败。 */
    public function testBindingFailure()
    {
        $c=$this->context()->connection();
        $this->assertOperationFails('missing_binding',function() use($c) { return $c->query('SELECT :missing_value AS "PROBE" FROM dual'); });
        $this->assertCount(3,$this->modeStored($this->table));
    }
}
