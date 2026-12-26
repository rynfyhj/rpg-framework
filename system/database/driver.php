<?php

class driver
{

    protected $cursor;

    protected $driver;

    public function __construct()
    {
        $this->driver = strtolower((string) config::$driver);
        $dsn = $this->build_dsn();
        $user = config::$db_user;
        $pass = config::$db_pass;

        if ($this->driver === "sqlite")
        {
            $this->cursor = new PDO($dsn);
        }
        else
        {
            $this->cursor = new PDO($dsn, $user, $pass);
        }

        $this->cursor->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
        $this->cursor->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->cursor->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        if ($this->driver === "pgsql" && !empty(config::$db_charset))
        {
            $charset = preg_replace('/[^a-zA-Z0-9_]/', '', (string) config::$db_charset);
            if ($charset !== "")
            {
                $this->cursor->exec("SET NAMES '".$charset."'");
            }
        }
    }

    protected function build_dsn(): string
    {        $host = config::$db_host;
        $port = config::$db_port;
        $name = config::$db_name;
        $charset = config::$db_charset;

        if ($this->driver === "mysql")
        {
            $dsn = "mysql:host=".$host;

            if (!empty($port))
            {
                $dsn .= ";port=".$port;
            }

            $dsn .= ";dbname=".$name;

            if (!empty($charset))
            {
                $dsn .= ";charset=".$charset;
            }

            return $dsn;
        }

        if ($this->driver === "pgsql")
        {
            $dsn = "pgsql:host=".$host;

            if (!empty($port))
            {
                $dsn .= ";port=".$port;
            }

            $dsn .= ";dbname=".$name;

            return $dsn;
        }

        if ($this->driver === "sqlite")
        {
            $path = config::$db_path;

            if (empty($path))
            {
                $path = config::$db_name;
            }

            return "sqlite:".$path;
        }

        throw new InvalidArgumentException("Unsupported database driver: ".$this->driver);
    }

    public function type(): string
    {
        return (string) $this->driver;
    }

    /**
     * @param string $name
     * @return string
     */
    public function quote_identifier($name): string
    {
        $name = (string) $name;

        if ($this->driver === "mysql")
        {
            return "`".str_replace("`", "``", $name)."`";
        }

        return "\"".str_replace("\"", "\"\"", $name)."\"";
    }

    /**
     * @param string $sql
     * @return PDOStatement|false
     */
    public function query($sql): PDOStatement|false
    {
        return $this->cursor->query($sql);
    }

    /**
     * @param string $sql
     * @return PDOStatement|false
     */
    public function prepare($sql): PDOStatement|false
    {
        return $this->cursor->prepare($sql);
    }

    /**
     * @param PDOStatement $query
     * @param string|int $param
     * @param mixed $value
     * @param int|null $type
     * @return bool
     */
    public function bind(PDOStatement $query, $param, $value, $type = null): bool
    {
        if (is_null($type))
        {
            switch (true)
            {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }

        return $query->bindValue($param, $value, $type);
    }

    /**
     * @param PDOStatement $query
     * @param array $data
     * @return void
     */
    public function auto_bind(PDOStatement $query, $data = array()): void
    {
        $keys = array_keys($data);
        $vals = array_values($data);

        for ($i = 0; $i < count($keys); $i++)
        {
            $this->bind($query, ":$keys[$i]", $vals[$i]);
        }
    }

    /**
     * @param PDOStatement $query
     * @return bool
     */
    public function execute(PDOStatement $query): bool
    {
        return $query->execute();
    }

    /**
     * @param PDOStatement $query
     * @return mixed
     */
    public function fetch(PDOStatement $query): mixed
    {
        return $query->fetch();
    }

    /**
     * @param PDOStatement $query
     * @return mixed
     */
    public function fetchColumn(PDOStatement $query): mixed
    {
        return $query->fetchColumn();
    }

    /**
     * @return string
     */
    public function lastInsertId() : string
    {
        return (string) $this->cursor->lastInsertId();
    }

    /**
     * @return bool
     */
    public function beginTransaction() : bool
    {
        return $this->cursor->beginTransaction();
    }

    /**
     * @return bool
     */
    public function commit() : bool
    {
        return $this->cursor->commit();
    }

    /**
     * @return bool
     */
    public function rollBack() : bool
    {
        return $this->cursor->rollBack();
    }

    /**
     * @return bool
     */
    public function inTransaction() : bool
    {
        return $this->cursor->inTransaction();
    }

    public function __destruct()
    {
        $this->cursor = null;
    }

}
