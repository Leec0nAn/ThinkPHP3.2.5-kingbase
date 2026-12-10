<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\Oracle;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/WriteTransactionFixturee165e188.php';

/** 独立适配专项；共用夹具不含可执行测试方法。 */
class OracleBatchInsertAdapterTest extends WriteTransactionFixturee165e188
{
    /** 通过原批量接口写入两行。 */
    public function testBatchInsertExplicitKeys()
    {
        $q=$this->modeTable($this->table);
        $data=array($this->fieldData(array('id'=>4,'name'=>'batch-a')),$this->fieldData(array('id'=>5,'name'=>'batch-b')));
        $returned=$this->modeCall('batch_original_api',function() use($q,$data) { return $q->addAll($data); });
        $this->assertTrue($returned!==false);
        $this->assertSame(array(1,2,3,4,5),$this->ids($this->modeStored($this->table)));
        $this->assertStoredName(5,'batch-b');
    }
}
