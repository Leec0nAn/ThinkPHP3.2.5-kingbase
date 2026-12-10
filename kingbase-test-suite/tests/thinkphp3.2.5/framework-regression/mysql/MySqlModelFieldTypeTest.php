<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlModelFieldTypeTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp()
    {
        $this->table=$this->coreCreateTable('types','`id` INT PRIMARY KEY,`name` VARCHAR(100) NOT NULL,'
            .'`int_field` INT,`float_field` FLOAT,`bool_field` TINYINT(1),`big_field` BIGINT,`date_field` DATE,`text_field` TEXT');
    }
    public function testBasicTypeConversion()
    {
        $m=$this->fixtureModel();
        $this->assertTrue($m->add(array('id'=>1,'name'=>'type-input','int_field'=>'123','float_field'=>'1.25',
            'bool_field'=>true,'big_field'=>'244791959321042944','date_field'=>'2024-02-29','text_field'=>'123'))!==false);
        $rows=$this->stored(); $this->assertSame(123,(int)$rows[0]['int_field']);
        $this->assertTrue(abs((float)$rows[0]['float_field']-1.25)<0.00001);
        $this->assertSame(1,(int)$rows[0]['bool_field']);
        $this->assertSame('244791959321042944',(string)$rows[0]['big_field']);
        $this->assertSame('2024-02-29',$rows[0]['date_field']);
        // 元数据驱动的标量转换不包含ThinkORM的数组、对象、枚举自动序列化。
    }
    public function testModelOutput()
    {
        $this->coreSeed($this->table,array(array('id'=>1,'name'=>'read-output','int_field'=>123,'float_field'=>1.25,'bool_field'=>0)));
        $m=$this->fixtureModel(); $row=$m->find(1);
        $this->assertTrue(is_array($row)); $this->assertSame('read-output',$row['name']);
        $this->assertSame(123,(int)$row['int_field']); $this->assertSame(0,(int)$row['bool_field']);
        $this->assertSame($row,$m->data());
    }
}
