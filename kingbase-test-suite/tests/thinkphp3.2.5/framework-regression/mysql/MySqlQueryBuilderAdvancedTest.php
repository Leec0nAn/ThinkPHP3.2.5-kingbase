<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlQueryBuilderAdvancedTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    use \KingbaseTestSuite\Support\QueryScenarioTemplate;
    protected $groups;
    protected function setUp()
    {
        $this->table=$this->coreTable('query');
        $this->groups=$this->coreCreateTable('groups','`id` INT PRIMARY KEY,`label` VARCHAR(40)');
        $this->coreSeed($this->groups,array(array('id'=>1,'label'=>'first'),array('id'=>2,'label'=>'second'),array('id'=>3,'label'=>'empty')));
    }
    public function testSimpleJoin()
    {
        $rows=$this->model()->alias('u')->join($this->context()->quoteIdentifier($this->groups).' g ON u.group_id=g.id','INNER')
            ->field('u.id,u.name,g.label AS group_name')->order('u.id ASC')->select();
        $this->assertSame(array(1,2,3),$this->coreIds($rows)); $this->assertSame('second',$rows[2]['group_name']);
    }
    public function testLeftJoin()
    {
        $rows=$this->model($this->groups)->alias('g')->join($this->context()->quoteIdentifier($this->table).' u ON g.id=u.group_id','LEFT')
            ->field('g.id AS group_key,u.id AS user_id,u.name')->order('g.id ASC,u.id ASC')->select();
        $this->assertCount(4,$rows); $this->assertSame(3,(int)$rows[3]['group_key']);
        $this->assertSame(null,$rows[3]['user_id']); $this->assertSame(null,$rows[3]['name']);
    }
    public function testRightJoin()
    {
        $rows=$this->model()->alias('u')->join($this->context()->quoteIdentifier($this->groups).' g ON u.group_id=g.id','RIGHT')
            ->field('g.id AS group_key,u.id AS user_id,u.name')->order('g.id ASC,u.id ASC')->select();
        $this->assertCount(4,$rows); $this->assertSame(3,(int)$rows[3]['group_key']);
        $this->assertSame(null,$rows[3]['user_id']); $this->assertSame(null,$rows[3]['name']);
    }
    public function testMultipleJoins()
    {
        $scores=$this->coreCreateTable('scores','`id` INT PRIMARY KEY,`user_id` INT,`points` INT');
        $this->coreSeed($scores,array(array('id'=>1,'user_id'=>1,'points'=>90),array('id'=>2,'user_id'=>3,'points'=>80)));
        $rows=$this->model()->alias('u')->join($this->context()->quoteIdentifier($this->groups).' g ON u.group_id=g.id')
            ->join($this->context()->quoteIdentifier($scores).' s ON u.id=s.user_id')
            ->field('u.id,g.label,s.points')->order('u.id ASC')->select();
        $this->assertSame(array(1,3),$this->coreIds($rows)); $this->assertSame(90,(int)$rows[0]['points']);
    }
    public function testSubQuery()
    {
        $sub=$this->model()->field('id,name')->where(array('age'=>array('gt',25)))->buildSql();
        $this->assertTrue(is_string($sub));
        $rows=$this->model()->table($sub.' subq')->field('id,name')->order('id ASC')->select();
        $this->assertSame(array(2,3),$this->coreIds($rows));
    }
    public function testComplexWhere()
    {
        $rows=$this->model()->where(array('_complex'=>array('age'=>array('lt',25),'status'=>0,'_logic'=>'OR'),
            'id'=>array('between',array(1,2))))->order('id DESC')->select();
        $this->assertSame(array(2,1),$this->coreIds($rows));
        $rows=$this->model()->where(array('name'=>array('like','%ar%')))->select();
        $this->assertSame(array(3),$this->coreIds($rows));
    }
    public function testAggregateQueries()
    {
        $this->assertQueryGroups(function () {
            return $this->model()->field('group_id,COUNT(*) AS total,SUM(age) AS age_sum')
                ->group('group_id')->having('COUNT(*)>1')->select();
        }, array(array('group_id' => 1, 'total' => 2, 'age_sum' => 51)));
    }
    public function testWindowFunctions()
    {
        // 仅把数据库窗口表达式作为field字符串传入；没有新增框架窗口API。
        $rows=$this->model()->field('id,ROW_NUMBER() OVER (ORDER BY age DESC) AS ranking')->order('age DESC')->select();
        $this->assertSame(array(3,2,1),$this->coreIds($rows));
        $this->assertSame(array(1,2,3),$this->coreIds($rows,'ranking'));
    }
    public function testUnionQueries()
    {
        $table=$this->context()->quoteIdentifier($this->table);
        $rows=$this->model()->field('id,name')->where(array('id'=>1))->union('SELECT id,name FROM '.$table.' WHERE id=3',true)->select();
        $ids=$this->coreIds($rows); sort($ids); $this->assertSame(array(1,3),$ids);
        $this->assertTrue(stripos($this->context()->getLastSql(),'UNION ALL')!==false);
    }
    public function testRawExpressions()
    {
        $this->assertSame(1,(int)$this->model()->where(array('id'=>1))->save(array('age'=>array('exp','age+5'))));
        $rows=$this->model()->field('id,age*2 AS doubled')->where(array('id'=>1))->select();
        $this->assertSame(52,(int)$rows[0]['doubled']);
        $stored=$this->stored(null,'id=1'); $this->assertSame(26,(int)$stored[0]['age']);
    }
    public function testComplexJoinWithConditions()
    {
        $rows=$this->model()->alias('u')->join($this->context()->quoteIdentifier($this->groups).' g ON u.group_id=g.id AND g.id=1')
            ->where(array('u.age'=>array('egt',25)))->field('u.id,u.name,g.label')->select();
        $this->assertSame(array(2),$this->coreIds($rows));
        $this->assertSame('bob',$rows[0]['name']); $this->assertSame('first',$rows[0]['label']);
    }
    public function testLimitWithOffset()
    {
        $this->assertQueryIds(function () {
            return $this->selectQueryRows($this->model(), 'age DESC', null, function ($query) {
                return $query->limit(1, 1);
            });
        }, array(2));
        $this->assertQueryIds(function () {
            return $this->selectQueryRows($this->model(), 'id ASC', null, function ($query) {
                return $query->limit(2);
            });
        }, array(1, 2));
    }
    public function testDistinctQuery()
    {
        $this->assertQueryIds(function () {
            return $this->selectQueryRows($this->model()->distinct(true)->field('group_id'), 'group_id ASC');
        }, array(1, 2), null, 'group_id');
    }
    public function testFieldAlias()
    {
        $this->assertQueryAliases(function () {
            return $this->model()->field(array('id' => 'number', 'name' => 'display_name'))
                ->where(array('id' => 2))->find();
        }, 'number', 2, 'display_name', 'bob', array('id', 'name'));
    }
    public function testBuildSqlMethod()
    {
        $sql=$this->model()->where(array('age'=>array('gt',25)))->field('id,name')->buildSql();
        $this->assertTrue(is_string($sql) && stripos($sql,'SELECT')!==false);
        $rows=$this->context()->query('SELECT * FROM '.$sql.' built ORDER BY id');
        $this->assertSame(array(2,3),$this->coreIds($rows));
    }
    public function testTransactionWithQueryBuilder()
    {
        $c=$this->context(); $c->begin();
        try { $this->model()->where(array('id'=>array('in',array(1,2))))->setInc('age',10); $c->rollback(); }
        catch (\Exception $e) { $c->rollback(); throw $e; }
        $rows=$this->stored(); $this->assertSame(21,(int)$rows[0]['age']); $this->assertSame(30,(int)$rows[1]['age']);
    }
}
