<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\SqlServer;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/SqlServerCoreFixturefe0d11e5.php';

/** 独立适配专项；共用夹具不含可执行测试方法。 */
class SqlServerColumnMetadataAdapterTest extends SqlServerCoreFixturefe0d11e5
{
    /** 主键标记按各自原Sqlsrv接口返回。 */
    public function testPrimaryMetadata()
    {
        $self=$this; $info=$this->fields($this->modeCall('primary_fields',function() use($self) { return $self->context()->getFields($self->table); }));
        $this->assertTrue(isset($info['id']));
        $this->assertSame(false,(bool)$info['id']['primary'],'原ThinkPHP Sqlsrv公开primary标记恒为false，不在测试中修正。');
    }

    /** Identity列元数据保持原连接器规则。 */
    public function testIdentityMetadata()
    {
        $self=$this; $t=$this->identityTable();
        $info=$this->fields($this->modeCall('identity_fields',function() use($self,$t) { return $self->context()->getFields($t); }));
        $this->assertTrue(isset($info['id'])); $this->assertSame(false,(bool)$info['id']['autoinc']);
        // 原Sqlsrv不公开识别Identity为autoinc，记录该原始约定，不增加补查或补偿。
    }
}
