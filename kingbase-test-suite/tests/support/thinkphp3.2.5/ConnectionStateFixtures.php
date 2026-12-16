<?php

namespace KingbaseTestSuite\ThinkPHP32\Fixtures;

use PDO;
use Think\Db\Driver\Kingbase;

class ConnectionStateDriver extends Kingbase
{
    private $connections;

    public function __construct(array $config, array $connections)
    {
        $this->connections = $connections;
        parent::__construct($config);
    }

    protected function createPdo($dsn, $username, $password, array $options)
    {
        if (empty($this->connections[$dsn])) {
            throw new \LogicException('No fixture connection for ' . $dsn);
        }
        return array_shift($this->connections[$dsn]);
    }
}

class ConnectionStatePdo extends PDO
{
    public $mode;
    public $schema = 'public';
    public $sessionQueries = array();
    public $transactions = array();
    private $route;

    public function __construct($mode, $route = '')
    {
        $this->mode = $mode;
        $this->route = $route;
    }

    public function getAttribute($attribute)
    {
        return PDO::ATTR_DRIVER_NAME === $attribute ? 'kdb' : PDO::CASE_LOWER;
    }

    public function query($sql)
    {
        $this->sessionQueries[] = $sql;
        $value = 'SELECT current_schema()' === $sql ? $this->schema : $this->mode;
        return false === $value ? false : new ConnectionStateStatement($value);
    }

    public function prepare($sql, $options = array())
    {
        return new ConnectionStateStatement($this->route);
    }

    public function beginTransaction()
    {
        $this->transactions[] = 'begin';
        return true;
    }

    public function commit()
    {
        $this->transactions[] = 'commit';
        return true;
    }

    public function rollBack()
    {
        $this->transactions[] = 'rollback';
        return true;
    }
}

class ConnectionStateStatement
{
    private $value;

    public function __construct($value)
    {
        $this->value = $value;
    }

    public function fetchColumn()
    {
        return $this->value;
    }

    public function execute()
    {
        return true;
    }

    public function fetchAll($mode)
    {
        return array(array('connection' => $this->value));
    }
}
