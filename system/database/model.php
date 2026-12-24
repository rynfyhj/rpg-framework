<?php

/**
 * Sürücü bağımsız akışlı sorgu modeli.
 * Driver-agnostic fluent query model.
 */
abstract class model
{

    protected driver $db;

    /** @var array<int,string> */
    protected array $where = [];

    /** @var array<string,mixed> */
    protected array $where_params = [];

    protected ?string $limit = null;

    protected int $offset = 0;

    protected ?string $order_by = null;

    /** @var int 0 = tek satır, 1 = tüm satırlar / single vs all rows */
    protected int $all = 0;

    public function __construct()
    {
        $this->db = driver::instance();
    }

    /** @return static */
    public function all() : self
    {
        $this->all = 1;

        return $this;
    }

    /**
     * @param string $name
     * @param string $operator
     * @param mixed $value
     * @return static
     * @throws \InvalidArgumentException
     */
    public function where(string $name, string $operator, mixed $value) : self
    {
        return $this->add_condition("AND", $name, $operator, $value);
    }

    /**
     * @param string $name
     * @param string $operator
     * @param mixed $value
     * @return static
     * @throws \InvalidArgumentException
     */
    public function or_where(string $name, string $operator, mixed $value) : self
    {
        return $this->add_condition("OR", $name, $operator, $value);
    }

    /**
     * @param string $name
     * @param string $operator
     * @param mixed $value
     * @return static
     * @throws \InvalidArgumentException
     */
    private function add_condition(string $connector, string $name, string $operator, mixed $value) : self
    {
        $column   = $this->db->quote_identifier($name);
        $operator = strtolower(trim($operator));

        $operators = [
            "="        => "=",
            "!="       => "!=",
            "<>"       => "<>",
            "<"        => "<",
            ">"        => ">",
            "<="       => "<=",
            ">="       => ">=",
            "like"     => "LIKE",
            "not like" => "NOT LIKE",
        ];

        if (!isset($operators[$operator]))
        {
            throw new InvalidArgumentException("Invalid SQL operator: ".$operator);
        }

        $sql_operator = $operators[$operator];

        if ($value === null && in_array($sql_operator, ["=", "!=", "<>"], true))
        {
            $this->where[] = $connector." ".$column.($sql_operator === "=" ? " IS NULL" : " IS NOT NULL");

            return $this;
        }

        $param = ":where_".count($this->where_params);

        $this->where[] = $connector." ".$column." ".$sql_operator." ".$param;
        $this->where_params[$param] = $value;

        return $this;
    }

    /**
     * @param string $name
     * @param array<int,mixed> $values
     * @return static
     * @throws \InvalidArgumentException
     */
    public function where_in(string $name, array $values) : self
    {
        $column = $this->db->quote_identifier($name);

        if (empty($values))
        {
            $this->where[] = "AND 1 = 0";

            return $this;
        }

        $params = [];

        foreach (array_values($values) as $i => $value)
        {
            $key = ":in_".count($this->where_params)."_".$i;
            $params[] = $key;
            $this->where_params[$key] = $value;
        }

        $this->where[] = "AND ".$column." IN (".implode(", ", $params).")";

        return $this;
    }

    /**
     * @param string $name
     * @param bool $not
     * @return static
     * @throws \InvalidArgumentException
     */
    public function where_null(string $name, bool $not = false) : self
    {
        $this->where[] = "AND ".$this->db->quote_identifier($name).($not ? " IS NOT NULL" : " IS NULL");

        return $this;
    }

    /**
     * `limit(10)`, `limit(0, 10)` veya `limit([0, 10])` kabul eder.
     *
     * @param int|string|array<int,int|string> $fields
     * @return static
     * @throws \InvalidArgumentException
     */
    public function limit(int|string|array $fields) : self
    {
        $parts  = is_array($fields) ? $fields : explode(",", (string)$fields);
        $limits = [];

        foreach ($parts as $part)
        {
            $value = filter_var(trim((string)$part), FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);

            if ($value === false)
            {
                throw new InvalidArgumentException("Invalid limit value: ".$part);
            }

            $limits[] = $value;
        }

        if (count($limits) === 2)
        {
            $this->offset = $limits[0];
            $this->limit  = (string)$limits[1];
        }
        elseif (count($limits) === 1)
        {
            $this->limit = (string)$limits[0];
        }
        else
        {
            throw new InvalidArgumentException("Invalid limit");
        }

        return $this;
    }

    /** @return static */
    public function offset(int $offset) : self
    {
        if ($offset < 0)
        {
            throw new InvalidArgumentException("Invalid offset");
        }

        $this->offset = $offset;

        return $this;
    }

    /**
     * @param string|array<int,string> $fields
     * @return static
     */
    public function order_by(string|array $fields) : self
    {
        $items = is_array($fields) ? $fields : explode(",", (string)$fields);
        $parts = [];

        foreach ($items as $item)
        {
            foreach ((preg_split("/\s+/", trim((string)$item)) ?: []) as $token)
            {
                if ($token === "")
                {
                    continue;
                }

                $direction = strtoupper($token);

                if (($direction === "ASC" || $direction === "DESC") && !empty($parts))
                {
                    $parts[count($parts) - 1] .= " ".$direction;
                }
                else
                {
                    $parts[] = $this->db->quote_identifier($token);
                }
            }
        }

        $this->order_by = implode(", ", $parts);

        return $this;
    }

    /**
     * Tek satırda `stdClass` veya kayıt yoksa `null`, `all()` ile `stdClass { ->rows: array }` döner.
     *
     * @param string $table
     * @param string|array<int,string>|null $fields
     * @return \stdClass|null
     */
    public function select(string $table, string|array|null $fields = null) : ?stdClass
    {
        $sql = "SELECT ".$this->build_columns($fields)." FROM ".$this->db->quote_identifier($table);

        if (!empty($this->where))
        {
            $sql .= " WHERE ".$this->build_conditions();
        }

        if ($this->order_by != null)
        {
            $sql .= " ORDER BY ".$this->order_by;
        }

        $limit_sql = $this->db->limit_sql($this->limit, $this->offset);

        if ($limit_sql !== "")
        {
            $sql .= $limit_sql;
        }

        try
        {
            if (!empty($this->where))
            {
                $query = $this->db->prepare($sql);
                $this->db->auto_bind($query, $this->where_params);
                $this->db->execute($query);
            }
            else
            {
                $query = $this->db->query($sql);
            }

            if ($this->all === 0)
            {
                $row = $this->db->fetch($query);

                return $row instanceof stdClass ? $row : null;
            }

            $result = new stdClass;
            $result->rows = [];

            while ($row = $this->db->fetch($query))
            {
                $result->rows[] = $row;
            }

            return $result;
        }
        finally
        {
            $this->reset();
        }
    }

    /**
     * @param string $table
     * @param string|array<int,string>|null $fields
     * @return \stdClass|null
     */
    public function first(string $table, string|array|null $fields = null) : ?stdClass
    {
        return $this->limit(1)->select($table, $fields);
    }

    /**
     * @param string $table
     * @param string|int $id
     * @param string $column
     * @return \stdClass|null
     */
    public function find(string $table, string|int $id, string $column = "id") : ?stdClass
    {
        return $this->where($column, "=", $id)->select($table);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @return bool
     */
    public function insert(string $table, array $data = array()) : bool
    {
        if (empty($data))
        {
            throw new InvalidArgumentException("Insert data cannot be empty");
        }

        return $this->db->insert($table, $data);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @param string $id
     * @return string|int
     */
    public function insert_get_id(string $table, array $data, string $id = "id") : string|int
    {
        return $this->db->insert_get_id($table, $data, $id);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @param array<string,mixed> $where
     * @return bool
     */
    public function update(string $table, array $data, array $where) : bool
    {
        if (empty($data) || empty($where))
        {
            throw new InvalidArgumentException("Update data and where cannot be empty");
        }

        $set         = [];
        $conditions  = [];
        $bind        = [];
        $i           = 0;

        foreach ($data as $column => $value)
        {
            $key      = ":set_".$i++;
            $set[]    = $this->db->quote_identifier((string)$column)." = ".$key;
            $bind[$key] = $value;
        }

        $i = 0;

        foreach ($where as $column => $value)
        {
            $key        = ":where_".$i++;
            $conditions[] = $this->db->quote_identifier((string)$column)." = ".$key;
            $bind[$key] = $value;
        }

        $sql  = "UPDATE ".$this->db->quote_identifier($table)." SET ".implode(", ", $set);
        $sql .= " WHERE ".implode(" AND ", $conditions);

        $query = $this->db->prepare($sql);
        $this->db->auto_bind($query, $bind);

        return $this->db->execute($query);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $where
     * @return bool
     */
    public function delete(string $table, array $where) : bool
    {
        if (empty($where))
        {
            throw new InvalidArgumentException("Delete where cannot be empty");
        }

        $conditions = [];
        $bind       = [];
        $i          = 0;

        foreach ($where as $column => $value)
        {
            $key          = ":where_".$i++;
            $conditions[] = $this->db->quote_identifier((string)$column)." = ".$key;
            $bind[$key]   = $value;
        }

        $sql = "DELETE FROM ".$this->db->quote_identifier($table)." WHERE ".implode(" AND ", $conditions);

        $query = $this->db->prepare($sql);
        $this->db->auto_bind($query, $bind);

        return $this->db->execute($query);
    }

    /**
     * @param string $table
     * @param array<string,mixed>|null $where
     * @return mixed
     */
    public function fetchColumn(string $table, ?array $where = null) : mixed
    {
        $sql  = "SELECT COUNT(*) FROM ".$this->db->quote_identifier($table);
        $bind = [];

        if (!empty($where))
        {
            $conditions = [];
            $i          = 0;

            foreach ($where as $column => $value)
            {
                $key          = ":where_".$i++;
                $conditions[] = $this->db->quote_identifier((string)$column)." = ".$key;
                $bind[$key]   = $value;
            }

            $sql .= " WHERE ".implode(" AND ", $conditions);
        }

        if (!empty($bind))
        {
            $query = $this->db->prepare($sql);
            $this->db->auto_bind($query, $bind);
            $this->db->execute($query);
        }
        else
        {
            $query = $this->db->query($sql);
        }

        return $this->db->fetchColumn($query);
    }

    /**
     * @param callable $callback
     * @return mixed
     */
    public function transaction(callable $callback) : mixed
    {
        return $this->db->transaction($callback);
    }

    /**
     * @param string|array<int,string>|null $fields
     * @return string
     */
    private function build_columns(string|array|null $fields) : string
    {
        if ($fields === null)
        {
            return "*";
        }

        $items   = is_array($fields) ? $fields : explode(",", (string)$fields);
        $columns = [];

        foreach ($items as $item)
        {
            $item = trim((string)$item);

            if ($item === "*")
            {
                $columns[] = "*";
            }
            else
            {
                $columns[] = $this->db->quote_identifier($item);
            }
        }

        return implode(",", $columns);
    }

    /** @return string */
    private function build_conditions() : string
    {
        $conditions = [];

        foreach ($this->where as $i => $condition)
        {
            $conditions[] = $i === 0 ? (preg_replace("/^(AND|OR)\s+/", "", $condition) ?? $condition) : $condition;
        }

        return implode(" ", $conditions);
    }

    /**
     * @deprecated Yalnızca geriye dönük uyum için; yeni kodlarda `all()->select()->rows` kullanın.
     * @param mixed $array
     * @return \stdClass
     */
    public function fetch(mixed $array) : stdClass
    {
        $data = new stdClass;
        $super = "_";

        if (!is_array($array) && !is_object($array))
        {
            return $data;
        }

        foreach ((array)$array as $key => $val)
        {
            if (is_int($key))
            {
                $key = $super.$key;
            }

            $data->$key = $val;
        }

        return $data;
    }

    /** @return void */
    private function reset() : void
    {
        $this->where        = [];
        $this->where_params = [];
        $this->limit        = null;
        $this->offset       = 0;
        $this->order_by     = null;
        $this->all          = 0;
    }

}
