<?php

/**
 * PDO sarmalayıcı, tekil bağlantı ve veritabanı diyalekti.
 * PDO wrapper, singleton connection and database dialect.
 */
class driver
{

    protected PDO $cursor;

    protected string $dialect;

    private static ?self $instance = null;

    public function __construct(?PDO $pdo = null, ?string $dialect = null)
    {
        if ($pdo instanceof PDO)
        {
            $this->cursor = $pdo;
            $detected = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $this->dialect = self::normalize_dialect($dialect ?: (is_string($detected) ? $detected : ""));
        }
        else
        {
            config::load();

            $this->dialect = self::normalize_dialect(config::$driver);
            $this->cursor  = new PDO(self::build_dsn(), config::$db_user, config::$db_pass, config::$options);
        }

        $this->cursor->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
        $this->cursor->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->cursor->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }

    /** @return self */
    public static function instance() : self
    {
        if (!(self::$instance instanceof self))
        {
            self::$instance = new self;
        }

        return self::$instance;
    }

    /** Test veya özel bağlantı için tekil örneği değiştirir / Replaces the singleton instance. */
    public static function set_instance(?self $instance) : void
    {
        self::$instance = $instance;
    }

    /** @return string mysql | pgsql | sqlite */
    public function dialect() : string
    {
        return $this->dialect;
    }

    /** @return PDO */
    public function pdo() : PDO
    {
        return $this->cursor;
    }

    /**
     * @param string $driver
     * @return string
     */
    private static function normalize_dialect(string $driver) : string
    {
        $driver = strtolower(trim($driver));

        return match ($driver)
        {
            "mysql", "mariadb"          => "mysql",
            "pgsql", "postgres", "postgresql" => "pgsql",
            "sqlite", "sqlite3"         => "sqlite",
            default                     => $driver,
        };
    }

    /** @return string */
    private static function build_dsn() : string
    {
        if (config::$dsn !== "")
        {
            return config::$dsn;
        }

        $dialect = self::normalize_dialect(config::$driver);

        return match ($dialect)
        {
            "mysql" => "mysql:host=".config::$db_host.";port=".config::$db_port.";dbname=".config::$db_name.";charset=".config::$db_charset,
            "pgsql" => "pgsql:host=".config::$db_host.";port=".config::$db_port.";dbname=".config::$db_name,
            "sqlite" => config::$db_name === ":memory:" ? "sqlite::memory:" : "sqlite:".config::$db_name,
            default => throw new InvalidArgumentException("Unsupported database driver: ".config::$driver),
        };
    }

    /**
     * SQL tanımlayıcısını doğrular ve aktif sürücüye göre tırnaklar.
     * Validates and quotes an SQL identifier for the active driver.
     *
     * @param string $name `table.column` biçiminde olabilir
     * @return string
     * @throws \InvalidArgumentException
     */
    public function quote_identifier(string $name) : string
    {
        $quote = $this->dialect === "mysql" ? "`" : "\"";
        $parts = explode(".", $name);

        foreach ($parts as &$part)
        {
            if (preg_match("/^[a-zA-Z_][a-zA-Z0-9_]*$/D", $part) !== 1)
            {
                throw new InvalidArgumentException("Invalid SQL identifier: ".$name);
            }

            $part = $quote.$part.$quote;
        }

        unset($part);

        return implode(".", $parts);
    }

    /**
     * Tüm sürücülerde geçerli LIMIT/OFFSET üretir (offset,count veya count kabul eder).
     * Generates portable LIMIT/OFFSET SQL.
     *
     * @param string|null $limit
     * @param int $offset
     * @return string
     * @throws \InvalidArgumentException
     */
    public function limit_sql(?string $limit, int $offset = 0) : string
    {
        if ($limit === null || $limit === "")
        {
            return $offset > 0 ? " LIMIT -1 OFFSET ".$offset : "";
        }

        $parts = array_map(static fn($v) : int => (int)$v, explode(",", $limit));

        if (count($parts) === 2)
        {
            [$offset, $count] = $parts;
        }
        else
        {
            $count = $parts[0];
        }

        if ($count < 0 || $offset < 0)
        {
            throw new InvalidArgumentException("Invalid limit/offset");
        }

        $sql = " LIMIT ".$count;

        if ($offset > 0)
        {
            $sql .= " OFFSET ".$offset;
        }

        return $sql;
    }

    /**
     * Sürücüye uygun upsert / Driver-aware upsert.
     *
     * @param string $table
     * @param array<string,mixed> $data
     * @param array<int,string> $conflict Benzersiz anahtar sütunları
     * @return bool
     * @throws \InvalidArgumentException
     */
    public function upsert(string $table, array $data, array $conflict = []) : bool
    {
        if (empty($data))
        {
            throw new InvalidArgumentException("Upsert data cannot be empty");
        }

        $columns = [];
        $params  = [];
        $bind    = [];

        foreach (array_keys($data) as $i => $column)
        {
            $columns[] = $this->quote_identifier((string)$column);
            $key       = ":upsert_".$i;
            $params[]  = $key;
            $bind[$key] = array_values($data)[$i];
        }

        $target = $this->quote_identifier($table);

        if ($this->dialect === "mysql")
        {
            $updates = [];

            foreach (array_keys($data) as $i => $column)
            {
                $quoted = $this->quote_identifier((string)$column);
                $updates[] = $quoted." = VALUES(".$quoted.")";
            }

            $sql = "INSERT INTO ".$target." (".implode(", ", $columns).") VALUES (".implode(", ", $params).")"
                 ." ON DUPLICATE KEY UPDATE ".implode(", ", $updates);
        }
        else
        {
            $keys = [];

            foreach ($conflict as $column)
            {
                $keys[] = $this->quote_identifier($column);
            }

            if (empty($keys))
            {
                throw new InvalidArgumentException("Upsert conflict columns are required for ".$this->dialect);
            }

            $updates = [];

            foreach (array_keys($data) as $column)
            {
                if (in_array($column, $conflict, true))
                {
                    continue;
                }

                $quoted = $this->quote_identifier((string)$column);
                $updates[] = $quoted." = EXCLUDED.".$quoted;
            }

            if (empty($updates))
            {
                $sql = "INSERT INTO ".$target." (".implode(", ", $columns).") VALUES (".implode(", ", $params).")"
                     ." ON CONFLICT (".implode(", ", $keys).") DO NOTHING";
            }
            else
            {
                $sql = "INSERT INTO ".$target." (".implode(", ", $columns).") VALUES (".implode(", ", $params).")"
                     ." ON CONFLICT (".implode(", ", $keys).") DO UPDATE SET ".implode(", ", $updates);
            }
        }

        $query = $this->prepare($sql);
        $this->auto_bind($query, $bind);

        return $this->execute($query);
    }

    /**
     * @param string $sql
     * @return \PDOStatement
     */
    public function query(string $sql) : PDOStatement
    {
        $statement = $this->cursor->query($sql);

        if (!$statement instanceof PDOStatement)
        {
            throw new RuntimeException("Query failed: ".$sql);
        }

        return $statement;
    }

    /**
     * @param string $sql
     * @return \PDOStatement
     */
    public function prepare(string $sql) : PDOStatement
    {
        $statement = $this->cursor->prepare($sql);

        if (!$statement instanceof PDOStatement)
        {
            throw new RuntimeException("Prepare failed: ".$sql);
        }

        return $statement;
    }

    /**
     * @param \PDOStatement $query
     * @param string|int $param
     * @param mixed $value
     * @param int|null $type
     * @return bool
     */
    public function bind(PDOStatement $query, string|int $param, mixed $value, ?int $type = null) : bool
    {
        if (is_null($type))
        {
            $type = match (true)
            {
                is_int($value)  => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                is_null($value) => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
        }

        return $query->bindValue($param, $value, $type);
    }

    /**
     * @param \PDOStatement $query
     * @param array<string,mixed> $data
     * @return void
     * @throws \InvalidArgumentException
     */
    public function auto_bind(PDOStatement $query, array $data = array()) : void
    {
        foreach ($data as $key => $value)
        {
            $key = ltrim((string)$key, ":");

            if (preg_match("/^[a-zA-Z_][a-zA-Z0-9_]*$/D", $key) !== 1)
            {
                throw new InvalidArgumentException("Invalid bind parameter: ".$key);
            }

            $this->bind($query, ":".$key, $value);
        }
    }

    /** @param \PDOStatement $query @return bool */
    public function execute(PDOStatement $query) : bool
    {
        return $query->execute();
    }

    /** @param \PDOStatement $query @return \stdClass|false */
    public function fetch(PDOStatement $query) : stdClass|false
    {
        $row = $query->fetch();

        return $row instanceof stdClass ? $row : false;
    }

    /** @param \PDOStatement $query @return mixed */
    public function fetchColumn(PDOStatement $query) : mixed
    {
        return $query->fetchColumn();
    }

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @param string $id
     * @return string|int
     */
    public function insert_get_id(string $table, array $data, string $id = "id") : string|int
    {
        if ($this->dialect === "pgsql" || $this->dialect === "sqlite")
        {
            $columns = [];
            $params  = [];
            $bind    = [];

            foreach (array_keys($data) as $i => $column)
            {
                $columns[]  = $this->quote_identifier((string)$column);
                $key        = ":id_".$i;
                $params[]   = $key;
                $bind[$key] = array_values($data)[$i];
            }

            $sql = "INSERT INTO ".$this->quote_identifier($table)." (".implode(", ", $columns).")"
                 ." VALUES (".implode(", ", $params).") RETURNING ".$this->quote_identifier($id);

            $query = $this->prepare($sql);
            $this->auto_bind($query, $bind);
            $this->execute($query);

            $id = $this->fetchColumn($query);

            if (is_numeric($id))
            {
                return (int)$id;
            }

            return is_string($id) ? $id : 0;
        }

        $this->insert($table, $data);

        $id = $this->cursor->lastInsertId();

        return $id === false ? 0 : $id;
    }

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @return bool
     */
    public function insert(string $table, array $data) : bool
    {
        $columns = [];
        $params  = [];
        $bind    = [];

        foreach (array_keys($data) as $i => $column)
        {
            $columns[]  = $this->quote_identifier((string)$column);
            $key        = ":field_".$i;
            $params[]   = $key;
            $bind[$key] = array_values($data)[$i];
        }

        $sql = "INSERT INTO ".$this->quote_identifier($table)." (".implode(", ", $columns).") VALUES (".implode(", ", $params).")";

        $query = $this->prepare($sql);
        $this->auto_bind($query, $bind);

        return $this->execute($query);
    }

    /**
     * @param callable $callback
     * @return mixed
     */
    public function transaction(callable $callback) : mixed
    {
        $this->cursor->beginTransaction();

        try
        {
            $result = $callback($this);
            $this->cursor->commit();

            return $result;
        }
        catch (Throwable $e)
        {
            if ($this->cursor->inTransaction())
            {
                $this->cursor->rollBack();
            }

            throw $e;
        }
    }

}
