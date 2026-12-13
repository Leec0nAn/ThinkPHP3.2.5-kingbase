<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\Oracle;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleQueryExpressionTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use OracleCaseSupport;
    use \KingbaseTestSuite\Support\QueryScenarioTemplate;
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
        $namesById = array(1 => 'alice', 2 => 'bob', 3 => 'carol');
        $q=$this->modeTable($this->table);
        // 原 Oracle SELECT 模板额外返回分页用的 numrow，不视为业务字段。
        $this->assertQueryProjection(function () use ($q) {
            return $this->rowsCall('testSelectProjection', function () use ($q) {
                return $this->selectQueryRows($q->field('ID,NAME'), 'ID ASC');
            });
        }, $namesById, array('numrow'));
        $this->assertModelGetField(function () {
            return $this->modeTable($this->table);
        }, $namesById, 2, 'ID', 'NAME');
    }

    /** 查询字段使用显式别名。 */
    public function testFieldAlias()
    {
        $q=$this->modeTable($this->table);
        $this->assertQueryAliases(function () use ($q) {
            $rows = $this->rowsCall('testFieldAlias', function () use ($q) {
                return $this->selectQueryRows($q->field('ID AS "PUBLIC_ID",NAME AS "DISPLAY_NAME"'), 'ID ASC');
            });
            return $rows[0];
        }, 'public_id', 1, 'display_name', 'alice', array('id', 'name'));
    }

    /** 等值条件查询。 */
    public function testWhereEqual()
    {
        $this->assertFilteredIds(__FUNCTION__, array('name'=>'bob'), array(2));
    }

    /** 年龄范围条件。 */
    public function testWhereGreaterThan()
    {
        $this->assertFilteredIds(__FUNCTION__, array('age'=>array('gt',25)), array(2,3));
    }

    /** IN列表条件。 */
    public function testWhereIn()
    {
        $this->assertFilteredIds(__FUNCTION__, array('id'=>array('in',array(1,3))), array(1,3));
    }

    /** NOT IN列表条件。 */
    public function testWhereNotIn()
    {
        $this->assertFilteredIds(__FUNCTION__, array('id'=>array('not in',array(1,3))), array(2));
    }

    /** BETWEEN区间条件。 */
    public function testWhereBetween()
    {
        $this->assertFilteredIds(__FUNCTION__, array('age'=>array('between',array(25,40))), array(2,3));
    }

    /** LIKE匹配姓名。 */
    public function testWhereLike()
    {
        $this->assertFilteredIds(__FUNCTION__, array('name'=>array('like','bo%')), array(2));
    }

    /** IS NULL条件查询。 */
    public function testWhereNull()
    {
        $this->assertFilteredIds(__FUNCTION__, 'PAYLOAD IS NULL', array(2));
    }

    /** IS NOT NULL条件查询。 */
    public function testWhereNotNull()
    {
        $this->assertFilteredIds(__FUNCTION__, 'PAYLOAD IS NOT NULL', array(1,3));
    }

    /** AND组合条件。 */
    public function testWhereAnd()
    {
        $this->assertFilteredIds(__FUNCTION__, array('status'=>1,'group_id'=>1), array(1));
    }

    /** OR组合条件。 */
    public function testWhereOr()
    {
        $this->assertFilteredIds(__FUNCTION__, array('id'=>1,'name'=>'carol','_logic'=>'OR'), array(1,3));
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
        $this->assertSame(array(), $this->selectFilteredRows(__FUNCTION__, array('id'=>99)));
    }

    private function assertFilteredIds($tag, $condition, array $expected)
    {
        $this->assertQueryIds(function () use ($tag, $condition) {
            return $this->selectFilteredRows($tag, $condition);
        }, $expected);
    }

    private function selectFilteredRows($tag, $condition)
    {
        $q=$this->modeTable($this->table);
        return $this->rowsCall($tag, function () use ($q, $condition) {
            return $this->selectQueryRows($q, 'ID ASC', function ($query) use ($condition) {
                return $query->where($condition);
            });
        });
    }

}
