<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\Oracle;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/ConnectionMetadataFixture1d74345c.php';

/** 独立适配专项；共用夹具不含可执行测试方法。 */
class OracleFieldListAdapterTest extends ConnectionMetadataFixture1d74345c
{
    /** 读取Oracle字段名及类型。 */
    public function testReadFieldNames()
    {
        $driver=$this->context()->driver(); $table=$this->table;
        $raw=$this->modeCall('get_fields',function() use($driver,$table) { return $driver->getFields($table); });
        $this->modeRecord('fields_raw',$raw); $fields=array_change_key_case($raw,CASE_LOWER);
        foreach(array('id','name','age','score','status','group_id') as $name) $this->assertTrue(isset($fields[$name]));
        $this->assertTrue(is_string($fields['age']['type']) && $fields['age']['type']!=='');
    }
}
