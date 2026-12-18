<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\SqlServer;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/SqlServerCoreFixturefe0d11e5.php';

/** 独立适配专项；共用夹具不含可执行测试方法。 */
class SqlServerColumnMetadataAdapterTest extends SqlServerCoreFixturefe0d11e5
{
    use \KingbaseTestSuite\Support\ThinkPHP32MetadataFixtures;

    // Issue #17：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认。
    // 关联 #8：验证非 id 主键、复合主键、唯一键和外键区分，以及 Identity 标记。
    /** 金仓识别真实单列及复合主键，普通唯一键和外键不标为主键。 */
    public function testPrimaryMetadata()
    {
        $self=$this; $info=$this->fields($this->modeCall('primary_fields',function() use($self) { return $self->context()->getFields($self->table); }));
        $this->assertTrue(isset($info['id']));
        $this->assertSame('kingbase' === $this->backend(), $info['id']['primary']);
        if ('kingbase' !== $this->backend()) {
            return;
        }

        $orderTable = $this->createMetadataTable('order_key', '[order_no] INT PRIMARY KEY, [name] NVARCHAR(100) NOT NULL');
        $this->modeSeed($orderTable, array(array('order_no' => 123, 'name' => 'order')));
        $rows = $this->context()->observe('SELECT [order_no] FROM ' . $this->qt($orderTable) . ' WHERE [order_no] = 123');
        $this->assertCount(1, $rows);
        $this->modeConfigureApplication();
        $model = new EventModel($orderTable, $this->modeModelConfig());
        $this->assertSame('order_no', $model->getPk());
        $this->assertSame('order', $model->find(123)['name']);

        $reference = 'FOREIGN KEY ([order_no]) REFERENCES ' . $this->qt($orderTable) . ' ([order_no])';
        $composite = $this->createMetadataTable('order_lines', '[order_no] INT NOT NULL, [line_no] INT NOT NULL, '
            . '[line_code] INT NOT NULL UNIQUE, ' . $reference . ', PRIMARY KEY ([order_no], [line_no])');
        $fields = $this->context()->getFields($composite);
        $this->assertSame(array('order_no' => true, 'line_no' => true, 'line_code' => false),
            array_column($fields, 'primary', 'name'));
        $model = new EventModel($composite, $this->modeModelConfig());
        $this->assertSame(array('order_no', 'line_no'), $model->getPk());

        $noPrimary = $this->createMetadataTable('order_refs', '[ref_no] INT NOT NULL UNIQUE, [order_no] INT NULL, ' . $reference);
        $fields = $this->context()->getFields($noPrimary);
        $this->assertSame(array('ref_no' => false, 'order_no' => false), array_column($fields, 'primary', 'name'));
    }

    /** 金仓识别 Identity；原生 Sqlsrv 保留原标记。 */
    public function testIdentityMetadata()
    {
        $self=$this; $t=$this->identityTable();
        $info=$this->fields($this->modeCall('identity_fields',function() use($self,$t) { return $self->context()->getFields($t); }));
        $this->assertTrue(isset($info['id']));
        $this->assertSame('kingbase' === $this->backend(), $info['id']['autoinc']);
        $this->assertSame(false, $info['name']['autoinc']);
    }
}
