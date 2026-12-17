<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK IT ]
// +----------------------------------------------------------------------
// | KingbaseES SQL Server 兼容模式方言
// +----------------------------------------------------------------------

namespace Think\Db\Driver\Kingbase;

class Sqlsrv implements DialectInterface
{
    /**
     * 返回服务端 database_mode 对应的 SQL Server 模式标识。
     *
     * @return string
     */
    public function getMode()
    {
        return 'sqlserver';
    }

    /**
     * 返回 SQL Server 兼容查询使用的 SELECT 模板。
     *
     * @return string
     */
    public function getSelectSql()
    {
        return 'SELECT T1.* FROM (SELECT thinkphp.*, ROW_NUMBER() OVER (%ORDER%) AS ROW_NUMBER FROM (SELECT %DISTINCT% %FIELD% FROM %TABLE%%JOIN%%WHERE%%GROUP%%HAVING% %UNION%) AS thinkphp) AS T1 %LIMIT%%COMMENT%';
    }

    /**
     * 使用方括号引用普通标识符，同时保留 SQL 表达式原样。
     *
     * @param mixed   $identifier 标识符或表达式
     * @param boolean $strict     是否只允许简单标识符
     * @return mixed
     */
    public function quoteIdentifier($identifier, $strict = false)
    {
        $identifier = trim($identifier);
        if ($strict && !preg_match('/^[\w\.\*]+$/', $identifier)) {
            E('not support data:' . $identifier);
        }

        // COUNT(*) 使用裸通配符，不能将其引用为列名 [*]。
        if ('*' === $identifier) {
            return $identifier;
        }

        // 其他标识符沿用原 Sqlsrv Driver::parseKey() 的处理。
        if ($strict || (!is_numeric($identifier)
            && !preg_match('/[,\'"\*\(\)\[\.\s]/', $identifier))) {
            $identifier = '[' . $identifier . ']';
        }

        return $identifier;
    }

    /**
     * 沿用ThinkPHP 3.2.5 SQL Server Driver的ROW_NUMBER分页范围。
     *
     * @param mixed $limit 分页参数
     * @return string
     */
    public function parseLimit($limit)
    {
        if ('' === (string) $limit) {
            return '';
        }

        $parts = array_map('trim', explode(',', (string) $limit, 2));
        if (count($parts) > 1) {
            $limitStr = '(T1.ROW_NUMBER BETWEEN ' . (int) $parts[0]
                . ' + 1 AND ' . (int) $parts[0] . ' + ' . (int) $parts[1] . ')';
        } else {
            $limitStr = '(T1.ROW_NUMBER BETWEEN 1 AND ' . (int) $parts[0] . ')';
        }

        return 'WHERE ' . $limitStr;
    }

    /**
     * 保持 ThinkPHP 3.2.5 原 Sqlsrv Driver 的随机排序表达式。
     *
     * @return string
     */
    public function parseRand()
    {
        return 'rand()';
    }
}
