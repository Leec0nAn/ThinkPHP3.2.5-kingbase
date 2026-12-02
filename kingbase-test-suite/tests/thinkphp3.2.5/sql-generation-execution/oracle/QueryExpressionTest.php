<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkphp3.2.5/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class QueryExpressionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    /** 按主键读取记录。 */
    public function testFindByPrimaryKey()
    {
        $q=$this->modeTable($this->table);
        $raw=$this->modeCall('testFindByPrimaryKey',function() use($q) { return $q->where(array('id'=>2))->order('ID ASC')->find(); });
        $this->modeRecord('find_raw',$raw); $rows=$this->modeRows(array($raw));
        $this->assertSame('bob',$rows[0]['name']);
    }

    /** 仅查询指定字段。 */
    public function testSelectProjection()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testSelectProjection',function() use($q) { return $q->field('ID,NAME')->order('ID ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows)); $this->assertFalse(array_key_exists('age',$rows[0]));
    }

    /** 查询字段使用显式别名。 */
    public function testFieldAlias()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testFieldAlias',function() use($q) { return $q->field('ID AS "PUBLIC_ID",NAME AS "DISPLAY_NAME"')->order('ID ASC')->select(); });
        $this->assertSame(1,(int)$rows[0]['public_id']); $this->assertSame('alice',$rows[0]['display_name']);
    }

    /** 等值条件查询。 */
    public function testWhereEqual()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereEqual',function() use($q) { return $q->where(array('name'=>'bob'))->order('ID ASC')->select(); });
        $this->assertSame(array(2),$this->ids($rows));
    }

    /** 年龄范围条件。 */
    public function testWhereGreaterThan()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereGreaterThan',function() use($q) { return $q->where(array('age'=>array('gt',25)))->order('ID ASC')->select(); });
        $this->assertSame(array(2,3),$this->ids($rows));
    }

    /** IN列表条件。 */
    public function testWhereIn()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereIn',function() use($q) { return $q->where(array('id'=>array('in',array(1,3))))->order('ID ASC')->select(); });
        $this->assertSame(array(1,3),$this->ids($rows));
    }

    /** NOT IN列表条件。 */
    public function testWhereNotIn()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereNotIn',function() use($q) { return $q->where(array('id'=>array('not in',array(1,3))))->order('ID ASC')->select(); });
        $this->assertSame(array(2),$this->ids($rows));
    }

    /** BETWEEN区间条件。 */
    public function testWhereBetween()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereBetween',function() use($q) { return $q->where(array('age'=>array('between',array(25,40))))->order('ID ASC')->select(); });
        $this->assertSame(array(2,3),$this->ids($rows));
    }

    /** LIKE匹配姓名。 */
    public function testWhereLike()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereLike',function() use($q) { return $q->where(array('name'=>array('like','bo%')))->order('ID ASC')->select(); });
        $this->assertSame(array(2),$this->ids($rows));
    }

    /** IS NULL条件查询。 */
    public function testWhereNull()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereNull',function() use($q) { return $q->where('PAYLOAD IS NULL')->order('ID ASC')->select(); });
        $this->assertSame(array(2),$this->ids($rows));
    }

    /** IS NOT NULL条件查询。 */
    public function testWhereNotNull()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereNotNull',function() use($q) { return $q->where('PAYLOAD IS NOT NULL')->order('ID ASC')->select(); });
        $this->assertSame(array(1,3),$this->ids($rows));
    }

    /** AND组合条件。 */
    public function testWhereAnd()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereAnd',function() use($q) { return $q->where(array('status'=>1,'group_id'=>1))->order('ID ASC')->select(); });
        $this->assertSame(array(1),$this->ids($rows));
    }

    /** OR组合条件。 */
    public function testWhereOr()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testWhereOr',function() use($q) { return $q->where(array('id'=>1,'name'=>'carol','_logic'=>'OR'))->order('ID ASC')->select(); });
        $this->assertSame(array(1,3),$this->ids($rows));
    }

    /** 查询数值计算表达式。 */
    public function testRawExpression()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testRawExpression',function() use($q) { return $q->field('ID,AGE+1 AS "NEXT_AGE"')->order('ID ASC')->select(); });
        $this->assertSame(22,(int)$rows[0]['next_age']);
    }

    /** 无匹配记录返回。 */
    public function testNoMatchingRows()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testNoMatchingRows',function() use($q) { return $q->where(array('id'=>99))->order('ID ASC')->select(); });
        $this->assertSame(array(),$rows);
    }

}
