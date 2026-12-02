<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;

use KingbaseTestSuite\Support\Bootstrap;

// 本目录只验证ThinkPHP 3.2.5自身接口；不向正式框架增加ThinkORM方法。
Bootstrap::loadFramework('thinkphp3.2.5');

trait CoreFixtures
{
    protected $table;

    protected function coreRequireMysql()
    {
        if ($this->mode() !== 'mysql') {
            $this->notApplicable('本组参考MySQL来源用例，当前只验证MySQL语法，不自动套用Oracle或SQL Server。');
        }
    }

    protected function coreConfig()
    {
        $c = $this->context()->config();
        $config = array('DB_TYPE'=>$c['type'], 'DB_HOST'=>$c['hostname'], 'DB_PORT'=>$c['hostport'],
            'DB_NAME'=>$c['database'], 'DB_USER'=>$c['username'], 'DB_PWD'=>$c['password'],
            'DB_PREFIX'=>'', 'DB_CHARSET'=>$c['charset'], 'DB_PARAMS'=>$c['params'],
            'DB_DEBUG'=>false, 'DB_FIELDS_CACHE'=>false, 'DB_KDB_MODE'=>'mysql');
        if (!empty($c['dsn'])) $config['DB_DSN']=$c['dsn'];
        return $config;
    }

    protected function coreConfigureApplication()
    {
        foreach ($this->coreConfig() as $key=>$value) \C($key, $value);
        \C('TOKEN_ON', false);
        \C('DB_FIELDS_CACHE', false);
    }

    protected function coreCreateTable($suffix, $columns)
    {
        $this->coreRequireMysql();
        $c=$this->context(); $name=$c->uniqueName($suffix);
        $c->execute('CREATE TABLE '.$c->quoteIdentifier($name).' ('.$columns.')');
        $c->trackObject('TABLE',$name);
        $this->log('CORE_FIXTURE',array('table'=>$name,'columns'=>$columns));
        return $name;
    }

    protected function coreTable($suffix='users', $seed=true)
    {
        $table=$this->coreCreateTable($suffix,
            '`id` INT NOT NULL PRIMARY KEY, `name` VARCHAR(100) NOT NULL, `age` INT DEFAULT 0, '
            .'`score` DECIMAL(10,2) DEFAULT 0, `status` INT DEFAULT 1, `group_id` INT DEFAULT NULL, '
            .'`email` VARCHAR(120) DEFAULT NULL, `payload` TEXT, `created_at` BIGINT DEFAULT NULL, '
            .'`updated_at` BIGINT DEFAULT NULL');
        if ($seed) $this->coreSeed($table,array(
            array('id'=>1,'name'=>'alice','age'=>21,'score'=>'10.50','status'=>1,'group_id'=>1),
            array('id'=>2,'name'=>'bob','age'=>30,'score'=>'20.25','status'=>0,'group_id'=>1),
            array('id'=>3,'name'=>'carol','age'=>40,'score'=>'30.25','status'=>1,'group_id'=>2)));
        return $table;
    }

    protected function coreSeed($table, $rows)
    {
        // 准备数据走独立连接，避免把被测新增接口的错误带入查询前置条件。
        $pdo=$this->context()->observerPDO();
        foreach ($rows as $row) {
            $fields=array(); $holders=array(); $values=array();
            foreach ($row as $field=>$value) {
                $fields[]=$this->context()->quoteIdentifier($field); $holders[]='?'; $values[]=$value;
            }
            $sql='INSERT INTO '.$this->context()->quoteIdentifier($table).' ('.implode(',',$fields).') VALUES ('.implode(',',$holders).')';
            $statement=$pdo->prepare($sql); $statement->execute($values); $statement->closeCursor();
            $this->log('CORE_SEED',array('sql'=>$sql,'values'=>$values));
        }
    }

    protected function model($table=null)
    {
        return $this->context()->tableQuery($table===null?$this->table:$table);
    }

    protected function fixtureModel($table=null)
    {
        $this->coreConfigureApplication();
        return new CoreModel($table===null?$this->table:$table,$this->coreConfig());
    }

    protected function coreIds($rows, $field='id')
    {
        $ids=array(); foreach ($rows as $row) $ids[]=(int)$row[$field]; return $ids;
    }

    protected function stored($table=null, $where='1=1', $fields='*')
    {
        $this->context()->releaseStatement();
        return $this->context()->observe('SELECT '.$fields.' FROM '
            .$this->context()->quoteIdentifier($table===null?$this->table:$table).' WHERE '.$where.' ORDER BY `id`');
    }

    protected function coreAssertFailure($operation)
    {
        $failed=false;
        try { $failed=call_user_func($operation)===false; }
        catch (\Exception $e) {
            $failed=true;
            $this->log('EXPECTED_SQL_FAILURE',array('class'=>get_class($e),'code'=>$e->getCode(),'message'=>$e->getMessage()));
        }
        $this->assertTrue($failed,'应返回false或报告真实SQL异常，不能静默伪造成功。');
    }

    protected function relationModel($table, $links)
    {
        $this->coreConfigureApplication();
        return new CoreRelationModel($table,$this->coreConfig(),$links);
    }

    protected function relationTables()
    {
        $parents=$this->coreTable('parents');
        $children=$this->coreTable('children',false);
        $this->coreSeed($children,array(
            array('id'=>10,'name'=>'profile-a','group_id'=>1),
            array('id'=>11,'name'=>'profile-b','group_id'=>2),
            array('id'=>12,'name'=>'second-a','group_id'=>1)));
        return array($parents,$children);
    }

    protected function hasOneLink($child, $extra=array())
    {
        return array_merge(array('mapping_type'=>\Think\Model\RelationModel::HAS_ONE,
            'class_name'=>$child,'mapping_name'=>'profile','mapping_key'=>'id',
            'foreign_key'=>'group_id','condition'=>'id=10'),$extra);
    }

    protected function hasManyLink($child)
    {
        return array('mapping_type'=>\Think\Model\RelationModel::HAS_MANY,'class_name'=>$child,
            'mapping_name'=>'children','mapping_key'=>'id','foreign_key'=>'group_id','mapping_order'=>'id ASC');
    }
}

class CoreModel extends \Think\Model
{
    public $events=array();
    public $denyDelete=false;
    public function __construct($table,$connection)
    {
        $this->trueTableName=$table;
        parent::__construct($table,'',$connection);
    }
    public function fieldMap($map) { $this->_map=$map; return $this; }
    public function autoRules($rules) { $this->_auto=$rules; return $this; }
    public function scopes($scopes) { $this->_scope=$scopes; return $this; }
    public function clearEvents() { $this->events=array(); }
    protected function _before_write(&$data) { $this->events[]='before_write'; }
    protected function _before_insert(&$data,$options) { $this->events[]='before_insert'; }
    protected function _after_insert($data,$options) { $this->events[]='after_insert'; }
    protected function _before_update(&$data,$options) { $this->events[]='before_update'; }
    protected function _after_update($data,$options) { $this->events[]='after_update'; }
    protected function _before_delete($options) { $this->events[]='before_delete'; if($this->denyDelete) return false; }
    protected function _after_delete($data,$options) { $this->events[]='after_delete'; }
}

class CoreAdvancedModel extends \Think\Model\AdvModel
{
    public function __construct($table,$connection)
    {
        $this->trueTableName=$table; $this->optimLock=false;
        parent::__construct($table,'',$connection);
    }
    public function filters($filters) { $this->_filter=$filters; return $this; }
    public function readonlyFields($fields) { $this->readonlyField=$fields; return $this; }
}

class CoreRelationModel extends \Think\Model\RelationModel
{
    public function __construct($table,$connection,$links)
    {
        $this->trueTableName=$table; $this->_link=$links;
        // RelationModel内部用D()取得关联模型；统一走默认配置实例缓存，避免测试制造两个物理事务连接。
        // 调用方先通过coreConfigureApplication()写入同一套连接配置。
        parent::__construct($table,'','');
    }
}
