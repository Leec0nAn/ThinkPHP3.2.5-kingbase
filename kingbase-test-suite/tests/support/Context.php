<?php
namespace KingbaseTestSuite\Support;

use PDO;

class Context
{
    private $frameworkName;
    private $modeName;
    private $cfg;
    private $api;
    private $driverObject;
    private $pdo;
    private $observer;
    private $objects = array();
    private $children = array();
    private $keep;
    private $prefix;
    private $counter = 0;

    public function __construct($framework, $mode, $backend, $overrides = array(), $keep = false)
    {
        if ($framework !== 'thinkphp3.2.5') throw new \InvalidArgumentException('Unknown framework: ' . $framework);
        if (!in_array($mode, array('mysql','oracle','sqlserver'), true) || $backend !== 'kingbase') throw new \InvalidArgumentException('Invalid Kingbase target');
        $this->frameworkName = $framework; $this->modeName = $mode; $this->keep = $keep;
        $targets = Bootstrap::localConfig()['targets'];
        $key = 'kingbase_' . $mode;
        if (!isset($targets[$key])) throw new EnvironmentException('Target is not configured: ' . $key);
        $cfg = $targets[$key];
        $cfg['type'] = 'kingbase';
        $cfg['params'] = array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION);
        // ThinkPHP's original Driver defaults to CASE_LOWER and its Oracle
        // metadata reader relies on that default. Do not override it in tests.
        $cfg['prefix'] = '';
        $cfg['charset'] = 'utf8';
        $cfg['kdb_mode'] = $mode;
        $this->cfg = array_merge($cfg, $overrides);
        if ($this->cfg['type'] !== 'kingbase' || (isset($this->cfg['DB_TYPE']) && $this->cfg['DB_TYPE'] !== 'kingbase')) {
            throw new \InvalidArgumentException('Only Kingbase connection types are supported');
        }
        foreach (array('dsn', 'DB_DSN') as $key) {
            if (!empty($this->cfg[$key])) $this->requireKingbaseDsn($this->cfg[$key]);
        }
        $this->prefix = 'ks' . date('ymdHis') . substr(md5(uniqid('', true)),0,6);
    }
    public function framework() { return $this->frameworkName; }
    public function mode() { return $this->modeName; }
    public function backend() { return 'kingbase'; }
    public function config() { return $this->cfg; }
    public function uniqueName($suffix = '')
    {
        $suffix = preg_replace('/[^A-Za-z0-9_]/', '', $suffix);
        $name = substr($this->prefix . (++$this->counter) . '_' . $suffix,0,30);
        // Oracle 兼容模式使用普通大写对象名，满足原框架元数据读取约定。
        return $this->modeName === 'oracle' ? strtoupper($name) : $name;
    }
    public function newContext($overrides = array())
    {
        $new = new self($this->frameworkName, $this->modeName, $this->backend(), array_merge($this->cfg, $overrides), $this->keep);
        $this->children[] = $new;
        return $new;
    }
    public function dsn($cfg = null)
    {
        if ($cfg === null) $cfg = $this->cfg;
        if (!empty($cfg['dsn'])) return $this->requireKingbaseDsn($cfg['dsn']);
        return 'kdb:host=' . $cfg['hostname'] . ';port=' . $cfg['hostport'] . ';dbname=' . $cfg['database'];
    }
    private function requireKingbaseDsn($dsn)
    {
        if (!is_string($dsn) || strpos($dsn, 'kdb:') !== 0) throw new \InvalidArgumentException('Only PDO_KDB DSNs are supported');
        return $dsn;
    }
    private function connectFramework()
    {
        if ($this->api) return;
        if (!in_array('kdb',PDO::getAvailableDrivers(),true)) throw new EnvironmentException('Required PDO_kdb is missing from this PHP runtime');
        Bootstrap::loadFramework($this->frameworkName);
        $c = $this->cfg;
        $config = array('DB_TYPE'=>$c['type'],'DB_HOST'=>$c['hostname'],'DB_PORT'=>$c['hostport'], 'DB_NAME'=>$c['database'],
            'DB_USER'=>$c['username'],'DB_PWD'=>$c['password'],'DB_PREFIX'=>'','DB_DEBUG'=>false,'DB_PARAMS'=>$c['params'],
            'DB_CHARSET'=>$c['charset'],'DB_KDB_MODE'=>isset($c['kdb_mode']) ? $c['kdb_mode'] : $this->modeName);
        foreach ($c as $key=>$value) if (strpos($key,'DB_') === 0) $config[$key]=$value;
        if (!empty($c['dsn'])) $config['DB_DSN']=$this->dsn();
        \C('DB_KDB_MODE', $config['DB_KDB_MODE']);
        $this->driverObject = \Think\Db::getInstance($config);
        $this->api = new \Think\Model('', '', $config);
    }
    public function connection() { $this->connectFramework(); return $this->api; }
    public function driver() { $this->connectFramework(); return $this->driverObject; }
    public function rawPDO()
    {
        $this->connectFramework();
        if (!$this->pdo) {
            $this->pdo = $this->driverObject->connect();
            if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='kdb') throw new \RuntimeException('Unexpected actual PDO driver');
            Bootstrap::log('CONNECTION',array('framework'=>$this->frameworkName,'mode'=>$this->modeName,'backend'=>$this->backend(),
                'endpoint'=>$this->cfg['hostname'].':'.$this->cfg['hostport'].'/'.$this->cfg['database'],'class'=>get_class($this->driverObject),
                'source'=>(new \ReflectionClass($this->driverObject))->getFileName(),'pdo_driver'=>'kdb'));
        }
        return $this->pdo;
    }
    public function observerPDO()
    {
        if (!$this->observer) {
            $dsn = $this->dsn();
            if ($this->modeName==='oracle' && empty($this->cfg['dsn'])) $dsn .= ";options='-c enable_upper_colname=off'";
            $this->observer = new PDO($dsn,$this->cfg['username'],$this->cfg['password'],array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_CASE=>PDO::CASE_NATURAL));
        }
        return $this->observer;
    }
    public function execute($sql, $bind = array())
    {
        return $this->runFrameworkSql('execute', $sql, $bind);
    }
    public function query($sql, $bind = array())
    {
        return $this->runFrameworkSql('query', $sql, $bind);
    }
    private function runFrameworkSql($operation, $sql, $bind)
    {
        $api = $this->connection();
        $this->rawPDO();
        $event = strtoupper($operation);
        Bootstrap::log($event, array('sql' => $sql, 'bindings' => $bind));
        if ($bind) throw new NotApplicableException('ThinkPHP 3.2.5 raw ' . $operation . '() has no binding-array argument');
        $api = clone $api;
        $result = $api->$operation($sql);
        Bootstrap::log($event . '_RETURN', $result);
        $this->releaseStatement();
        return $result;
    }
    public function releaseStatement()
    {
        $reflection=new \ReflectionObject($this->driver());
        while ($reflection) {
            if ($reflection->hasProperty('PDOStatement')) {
                $property=$reflection->getProperty('PDOStatement'); $property->setAccessible(true);
                $statement=$property->getValue($this->driver());
                if ($statement instanceof \PDOStatement) {
                    Bootstrap::log('STATEMENT_DIAGNOSTIC',array('sql'=>$statement->queryString,'error_info'=>$statement->errorInfo()));
                    $statement->closeCursor();
                }
                break;
            }
            $reflection=$reflection->getParentClass();
        }
    }
    public function observe($sql, $bind = array())
    {
        Bootstrap::log('INDEPENDENT_SQL',array('sql'=>$sql,'bindings'=>$bind));
        $statement=$this->observerPDO()->prepare($sql); $statement->execute($bind);
        $rows=$statement->fetchAll(PDO::FETCH_ASSOC); $statement->closeCursor();
        Bootstrap::log('INDEPENDENT_ROWS',$rows); return $rows;
    }
    public function tableQuery($table)
    {
        $api=$this->connection();
        $api=clone $api;
        return $api->table($table);
    }
    public function insert($table,$data) { $q=$this->tableQuery($table); return $q->add($data); }
    public function find($table,$where)
    {
        $q=$this->tableQuery($table);
        return $q->where($where)->find();
    }
    public function makeModel($table)
    {
        $this->connectFramework();
        $model=clone $this->api;
        return $model->table($table);
    }
    public function getFields($table) { return $this->driver()->getFields($table); }
    public function getTables() { return $this->driver()->getTables(); }
    public function getLastSql() { return $this->driver()->getLastSql(); }
    public function begin() { return $this->connection()->startTrans(); }
    public function commit() { return $this->connection()->commit(); }
    public function rollback() { return $this->connection()->rollback(); }
    public function close()
    {
        if ($this->driverObject) $this->driverObject->close();
        $this->pdo=null;
    }
    public function quoteIdentifier($name)
    {
        $parts=explode('.',$name);
        foreach ($parts as &$part) {
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D',$part)) throw new \InvalidArgumentException('Unsafe identifier: '.$name);
            $part=$this->modeName==='mysql' ? '`'.$part.'`' : ($this->modeName==='sqlserver' ? '['.$part.']' : '"'.$part.'"');
        }
        return implode('.',$parts);
    }
    public function trackObject($kind,$name)
    {
        if (is_array($name)) $name=isset($name['schema']) ? $name['schema'].'.'.$name['name'] : $name['name'];
        if (!in_array(strtoupper($kind),array('TABLE','SEQUENCE','PROCEDURE','FUNCTION','SCHEMA'),true)) throw new \InvalidArgumentException('Unsupported cleanup kind');
        $last=substr(strrchr('.'.$name,'.'),1);
        if (stripos($last,'ks')!==0 && !preg_match('/^RP[A-F0-9]{10}/iD',$last)) throw new \InvalidArgumentException('Only uniquely named suite objects may be tracked');
        $this->quoteIdentifier($name);
        $this->objects[]=array(strtoupper($kind),$name);
    }
    public function executeTrackedDdl($kind, $name, $sql)
    {
        $result = $this->execute($sql);
        $this->trackObject($kind, $name);
        return $result;
    }
    public function execTrackedDdlOnObserver($kind, $name, $sql)
    {
        $result = $this->observerPDO()->exec($sql);
        $this->trackObject($kind, $name);
        return $result;
    }
    public function setSession($name,$value)
    {
        if ($name==='NOCOUNT') {
            if (!in_array(strtoupper($value),array('ON','OFF'),true)) throw new \InvalidArgumentException('Invalid NOCOUNT value');
            return $this->execute('SET NOCOUNT '.strtoupper($value));
        }
        if (!in_array($name,array('sql_mode','ora_statement_level_rollback','enable_upper_colname'),true)) throw new \InvalidArgumentException('Session parameter is not allowed');
        return $this->execute('SET '.$name.' = '.$this->rawPDO()->quote($value));
    }
    public function readResultSets($sql,$bind=array())
    {
        if ($this->modeName!=='mysql') throw new NotApplicableException('ThinkPHP 3.2.5 procedure() is only supplied for MySQL');
        if ($bind) throw new NotApplicableException('ThinkPHP 3.2.5 procedure() has no binding-array parameter');
        $result=$this->connection()->procedure($sql);
        Bootstrap::log('PROCEDURE_API_RETURN',array('php_type'=>gettype($result),'value'=>$result));
        // The original procedure() temporarily uses ERRMODE_WARNING. A
        // failed nextRowset may return null instead of throwing; keep its
        // real statement errorInfo before releasing the cursor.
        $this->releaseStatement();
        return $result;
    }
    public function cleanup()
    {
        $errors=array();
        foreach (array_reverse($this->children) as $child) $errors=array_merge($errors,$child->cleanup());
        if ($this->keep) { Bootstrap::log('KEPT_OBJECTS',$this->objects); return $errors; }
        foreach (array_reverse($this->objects) as $object) {
            list($kind,$name)=$object;
            $sql='DROP '.$kind.' '.$this->quoteIdentifier($name);
            try { Bootstrap::log('CLEANUP_SQL',$sql); $this->observerPDO()->exec($sql); }
            catch (\Exception $e) { $errors[]=array('object'=>$name,'error'=>$e->getMessage()); }
        }
        $this->objects=array(); return Bootstrap::sanitize($errors);
    }
}
