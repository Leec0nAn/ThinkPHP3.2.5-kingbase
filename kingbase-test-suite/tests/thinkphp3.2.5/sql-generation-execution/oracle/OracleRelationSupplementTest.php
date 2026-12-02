<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkphp3.2.5/oracle/OracleCaseSupport.php';

/** 只补充原框架已有Oracle关联能力；每个方法最多使用三张本轮表。 */
class OracleRelationSupplementTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    protected function relationChildTable($many=true)
    {
        $table=$this->modeCreateTable('rel_children','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(60),"GROUP_ID" NUMBER(10)');
        $rows=array(array('id'=>10,'name'=>'profile-a','group_id'=>1),array('id'=>11,'name'=>'profile-b','group_id'=>2));
        if($many) $rows[]=array('id'=>12,'name'=>'second-a','group_id'=>1);
        $this->modeSeed($table,$rows); return $table;
    }
    protected function relationPivotTable()
    {
        $table=$this->modeCreateTable('rel_pivot','"ID" NUMBER(10) PRIMARY KEY,"PARENT_ID" NUMBER(10),"ROLE_ID" NUMBER(10),"ACTIVE" NUMBER(1)');
        $this->modeSeed($table,array(array('id'=>1,'parent_id'=>1,'role_id'=>10,'active'=>1),
            array('id'=>2,'parent_id'=>1,'role_id'=>12,'active'=>0),array('id'=>3,'parent_id'=>2,'role_id'=>11,'active'=>1)));
        return $table;
    }
    protected function treeTable()
    {
        $table=$this->modeCreateTable('rel_tree','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(60),"GROUP_ID" NUMBER(10)');
        $this->modeSeed($table,array(array('id'=>1,'name'=>'root','group_id'=>0),array('id'=>2,'name'=>'branch-a','group_id'=>1),
            array('id'=>3,'name'=>'branch-b','group_id'=>1),array('id'=>4,'name'=>'leaf-a','group_id'=>2),array('id'=>5,'name'=>'leaf-b','group_id'=>2)));
        return $table;
    }

    protected function linked($child,$kind='children',$pivot=null,$condition='',$table=null)
    {
        $this->modeConfigureApplication(); $table=$table===null?$this->table:$table;
        $link=array('mapping_name'=>$kind,'mapping_key'=>'id','class_name'=>strtolower($child),'foreign_key'=>'group_id','mapping_order'=>'ID ASC');
        if($kind==='roles') {
            $link=array_merge($link,array('mapping_type'=>\Think\Model\RelationModel::MANY_TO_MANY,
                'foreign_key'=>'PARENT_ID','relation_foreign_key'=>'ROLE_ID','relation_table'=>$pivot,'mapping_order'=>'b.ID ASC','mapping_limit'=>''));
            if($condition!=='') $link['condition']=$condition;
        } elseif($kind==='profile' || $kind==='bound') {
            $link['mapping_type']=\Think\Model\RelationModel::HAS_ONE;
            if($kind==='bound') $link['as_fields']='name:profile_name';
        } elseif($kind==='parent') {
            $link['mapping_type']=\Think\Model\RelationModel::BELONGS_TO; $link['parent_key']='group_id';
        } else {
            $link['mapping_type']=\Think\Model\RelationModel::HAS_MANY; $link['parent_key']='group_id';
        }
        return new OracleSupplementRelationModel($table,array($kind=>$link));
    }
    protected function relationRow($raw)
    {
        $this->modeRecord('relation_result_raw',$raw); $rows=$this->modeRows(array($raw)); return $rows[0];
    }

    /** 按主记录读取多对多关联。 */
    public function testManyToManyByParent()
    {
        $child=$this->relationChildTable(); $pivot=$this->relationPivotTable(); $m=$this->linked($child,'roles',$pivot);
        $raw=$this->modeCall('many_to_many_parent_1',function() use($m) { return $m->relation('roles')->find(1); });
        $this->log('RELATION_LAST_SQL',$m->getLastSql());
        $row=$this->relationRow($raw); $roles=$this->modeRows($row['roles']); $this->assertSame(array(10,12),$this->ids($roles));
        $raw=$this->modeCall('many_to_many_parent_2',function() use($m) { return $m->relation('roles')->find(2); });
        $this->log('RELATION_LAST_SQL',$m->getLastSql());
        $row=$this->relationRow($raw); $this->assertSame(array(11),$this->ids($this->modeRows($row['roles'])));
    }

    /** 以中间表条件筛选关联。 */
    public function testManyToManyPivotCondition()
    {
        $child=$this->relationChildTable(); $pivot=$this->relationPivotTable(); $m=$this->linked($child,'roles',$pivot,'a.ACTIVE=1');
        $raw=$this->modeCall('many_to_many_pivot_condition',function() use($m) { return $m->relation('roles')->find(1); });
        $this->log('RELATION_LAST_SQL',$m->getLastSql());
        $row=$this->relationRow($raw); $this->assertSame(array(10),$this->ids($this->modeRows($row['roles'])));
    }

    /** 一对多读取含无关联记录。 */
    public function testHasManyIncludingEmpty()
    {
        $child=$this->relationChildTable(); $m=$this->linked($child);
        foreach(array(1=>array(10,12),2=>array(11),3=>array()) as $id=>$expected) {
            $raw=$this->modeCall('has_many_'.$id,function() use($m,$id) { return $m->relation('children')->find($id); });
            $row=$this->relationRow($raw); $this->assertSame($expected,$this->ids($this->modeRows($row['children'])));
        }
    }

    /** 关联姓名展开为主记录字段。 */
    public function testBindRelatedName()
    {
        $child=$this->relationChildTable(false); $m=$this->linked($child,'bound');
        $raw=$this->modeCall('bind_related_name',function() use($m) { return $m->relation('bound')->find(1); });
        $row=$this->relationRow($raw); $this->assertSame('alice',$row['name']); $this->assertSame('profile-a',$row['profile_name']);
        $this->assertFalse(isset($row['bound']));
    }

    /** 读取一对一关联。 */
    public function testOneToOneRelation()
    {
        $child=$this->relationChildTable(false); $m=$this->linked($child,'profile');
        $raw=$this->modeCall('has_one',function() use($m) { return $m->relation('profile')->find(1); });
        $row=$this->relationRow($raw); $profile=$this->modeRows(array($row['profile']));
        $this->assertSame('alice',$row['name']); $this->assertSame(10,(int)$profile[0]['id']); $this->assertSame('profile-a',$profile[0]['name']);
    }

    /** 多条主记录读取一层关联。 */
    public function testMultipleParentsWithOneLevelRelation()
    {
        $child=$this->relationChildTable(false); $m=$this->linked($child,'profile');
        $rows=$this->rowsCall('multiple_parents_one_level',function() use($m) { return $m->relation('profile')->order('ID ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows));
        $first=$this->modeRows(array($rows[0]['profile'])); $second=$this->modeRows(array($rows[1]['profile']));
        $this->assertSame('profile-a',$first[0]['name']); $this->assertSame('profile-b',$second[0]['name']); $this->assertTrue(empty($rows[2]['profile']));
    }

    /** 自关联读取子节点。 */
    public function testSelfChildren()
    {
        $tree=$this->treeTable(); $m=$this->linked($tree,'children',null,'',$tree);
        $raw=$this->modeCall('self_children',function() use($m) { return $m->relation('children')->find(2); });
        $row=$this->relationRow($raw); $this->assertSame(array(4,5),$this->ids($this->modeRows($row['children'])));
    }

    /** 自关联读取父节点。 */
    public function testSelfParent()
    {
        $tree=$this->treeTable(); $m=$this->linked($tree,'parent',null,'',$tree);
        $raw=$this->modeCall('self_parent',function() use($m) { return $m->relation('parent')->find(4); });
        $row=$this->relationRow($raw); $parent=$this->modeRows(array($row['parent']));
        $this->assertSame(2,(int)$parent[0]['id']); $this->assertSame('branch-a',$parent[0]['name']);
    }

    /** 根节点读取一层子节点。 */
    public function testRootWithOneLevelChildren()
    {
        $tree=$this->treeTable(); $m=$this->linked($tree,'children',null,'',$tree);
        $rows=$this->rowsCall('self_root_children',function() use($m) { return $m->relation('children')->where(array('group_id'=>0))->select(); });
        $this->assertCount(1,$rows); $this->assertSame(1,(int)$rows[0]['id']);
        $this->assertSame(array(2,3),$this->ids($this->modeRows($rows[0]['children'])));
    }

    /** 通过Model统计年龄和记录数。 */
    public function testModelAggregate()
    {
        $m=$this->modeModel($this->table);
        $count=$this->modeCall('model_count',function() use($m) { return $m->count(); });
        // table()是本次查询选项，前一个聚合会消费；下一个操作重新指定表。
        $m=$this->modeModel($this->table);
        $sum=$this->modeCall('model_sum_age',function() use($m) { return $m->sum('AGE'); });
        $m=$this->modeModel($this->table);
        $max=$this->modeCall('model_max_age',function() use($m) { return $m->max('AGE'); });
        $this->assertSame(3,(int)$count); $this->assertSame(91,(int)$sum); $this->assertSame(40,(int)$max);
    }

    /** 右连接保留无匹配分组。 */
    public function testRightJoin()
    {
        $groups=$this->groupTable(); $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('right_join',function() use($q,$groups) { return $q->alias('U')->join($groups.' G ON U.GROUP_ID=G.ID','RIGHT')->field('G.ID,U.NAME')->order('G.ID ASC,U.ID ASC')->select(); });
        $this->assertCount(4,$rows); $this->assertSame(3,(int)$rows[3]['id']); $this->assertSame(null,$rows[3]['name']);
    }

    /** 联表ON和WHERE条件组合。 */
    public function testJoinOnAndWhere()
    {
        $groups=$this->groupTable(); $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('join_on_and_where',function() use($q,$groups) { return $q->alias('U')->join($groups.' G ON U.GROUP_ID=G.ID AND G.ID=1','INNER')->where(array('U.AGE'=>array('egt',25)))->field('U.ID,U.NAME,G.NAME AS "GROUP_NAME"')->select(); });
        $this->assertSame(array(2),$this->ids($rows)); $this->assertSame('bob',$rows[0]['name']); $this->assertSame('first',$rows[0]['group_name']);
    }
}

/** 业务子类仅配置原_link、trueTableName及小写主键，不增加框架关联能力。 */
class OracleSupplementRelationModel extends \Think\Model\RelationModel
{
    public function __construct($table,$links)
    {
        $this->trueTableName=$table; $this->pk='id'; $this->_link=$links;
        // D()读取关联对象时同样使用默认配置，class_name以小写模型名避免parse_name拆解大写表名。
        parent::__construct(strtolower($table),'','');
    }
}
