<?php
namespace KingbaseTestSuite\ThinkPHP32\Core;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/thinkphp3.2.5/CoreFixtures.php';

class MySqlPaginatorTest extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    use CoreFixtures;
    protected function setUp() { $this->table=$this->coreTable('page'); }
    public function testBasicPagination()
    {
        $page=new \Think\Page((int)$this->model()->count(),2);
        $this->assertSame(0,$page->firstRow); $this->assertSame(2,$page->listRows);
        $rows=$this->model()->order('id ASC')->limit($page->firstRow,$page->listRows)->select();
        $this->assertSame(array(1,2),$this->coreIds($rows));
    }
    public function testPaginationWithSpecificPage()
    {
        $rows=$this->model()->order('id ASC')->page(2,2)->select();
        $this->assertSame(array(3),$this->coreIds($rows));
        $this->assertSame(array(1,2),$this->coreIds($this->model()->order('id ASC')->page(1,2)->select()));
    }
    public function testPaginationWithComplexQuery()
    {
        $rows=$this->model()->where(array('status'=>1))->field('id,name')->order('age DESC')->page(2,1)->select();
        $this->assertSame(array(1),$this->coreIds($rows));
        $this->assertSame(2,(int)$this->model()->where(array('status'=>1))->count());
    }
    public function testPaginationEdgeCases()
    {
        $this->assertSame(array(),$this->model()->where(array('id'=>99))->page(1,2)->select());
        $this->assertSame(array(),$this->model()->order('id ASC')->page(10,2)->select());
    }
    public function testPaginationCaching()
    {
        $key='core_page_'.$this->table;
        // 独立引导未加载完整应用默认配置，显式使用原框架文件缓存，路径仅属于本方法。
        $cacheDirectory=rtrim(sys_get_temp_dir(),'/').'/'.$key.'/';
        \C('DATA_CACHE_TYPE','File'); \C('DATA_CACHE_PATH',$cacheDirectory);
        \C('DATA_CACHE_SUBDIR',false); \C('DATA_CACHE_CHECK',false); \C('DATA_CACHE_COMPRESS',false);
        try {
            $rows=$this->model()->cache($key,60)->where(array('status'=>1))->order('id ASC')->page(1,1)->select();
            $this->assertSame(array(1),$this->coreIds($rows));
            $this->assertSame(2,(int)$this->model()->where(array('status'=>1))->count());
            $again=$this->model()->cache($key,60)->where(array('status'=>1))->order('id ASC')->page(1,1)->select();
            $this->assertSame($rows,$again);
        } finally {
            \S($key,null);
            if(is_dir($cacheDirectory) && count(scandir($cacheDirectory))===2) rmdir($cacheDirectory);
        }
    }
}
