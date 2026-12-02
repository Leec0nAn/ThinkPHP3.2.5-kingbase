<?php
namespace KingbaseTestSuite\ThinkPHP32\CoreModes\SqlServer;
\KingbaseTestSuite\Support\Bootstrap::loadFramework('thinkphp3.2.5');

/** 仅供本目录用例定义真实模型事件，不更改框架源码。 */
class EventModel extends \Think\Model
{
    public $events=array();
    public function __construct($table,$connection)
    {
        $this->trueTableName=$table;
        parent::__construct($table,'',$connection);
    }
    protected function _before_insert(&$data,$options)
    {
        $this->events[]='before_insert'; $data['name']='before_'.$data['name'];
    }
    protected function _after_insert($data,$options) { $this->events[]='after_insert'; }
    protected function _before_update(&$data,$options)
    {
        $this->events[]='before_update'; $data['name']='before_'.$data['name'];
    }
    protected function _after_update($data,$options) { $this->events[]='after_update'; }
}

/** 关联模型和内部D()调用统一使用应用默认连接。 */
class RelationModel extends \Think\Model\RelationModel
{
    public function __construct($table,$child)
    {
        $this->trueTableName=$table;
        $this->_link=array('profile'=>array('mapping_type'=>self::HAS_ONE,
            'class_name'=>$child,'mapping_name'=>'profile','mapping_key'=>'id',
            'foreign_key'=>'group_id','condition'=>'id=10'));
        parent::__construct($table,'','');
    }
}

