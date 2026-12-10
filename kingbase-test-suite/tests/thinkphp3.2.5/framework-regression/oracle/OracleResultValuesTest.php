<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;
use KingbaseTestSuite\ThinkPHP32\AdapterPoints\ResultTypeCompatibilityFixture1ca102cf;
require_once dirname(dirname(dirname(dirname(__DIR__)))) . '/tests/support/package-fixtures/thinkphp3.2.5/ResultTypeCompatibilityFixture1ca102cf.php';

/** 独立原框架功能回归；共用夹具不含可执行测试方法。 */
class OracleResultValuesTest extends ResultTypeCompatibilityFixture1ca102cf
{
    public function testOracleResultValues()
    {
        $this->log('oracle_result_values', $this->checkOracleResultValues());
    }
}
