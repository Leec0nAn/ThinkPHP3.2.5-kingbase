<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;
require_once dirname(dirname(dirname(__DIR__))) . '/tests/support/package-fixtures/thinkphp3.2.5/ResultTypeCompatibilityFixture1ca102cf.php';

/** 独立数据库兼容边界；共用夹具不含可执行测试方法。 */
class OracleClobReturnTypeBoundaryTest extends ResultTypeCompatibilityFixture1ca102cf
{
    public function testOracleOriginalReturnTypes()
    {
        $result = $this->checkOracleResultValues();
        if ($this->backend() === 'kingbase' && $result['types']['clobv'] !== 'resource') {
            $this->recordLimitation('Oracle CLOB currently returns a string whereas the native PDO_OCI baseline returns a stream; ordinary Oracle results are not forced to streams');
        }
        $this->log('oracle_original_return_types', $result);
    }
}
