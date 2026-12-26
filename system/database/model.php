<?php

abstract class model
{

    public static function load_config() : void
    {
        $env = array(
            "RPG_DB_DRIVER"  => "driver",
            "RPG_DB_HOST"    => "db_host",
            "RPG_DB_PORT"    => "db_port",
            "RPG_DB_USER"    => "db_user",
            "RPG_DB_PASS"    => "db_pass",
            "RPG_DB_NAME"    => "db_name",
            "RPG_DB_PATH"    => "db_path",
            "RPG_DB_CHARSET" => "db_charset",
            "RPG_MAIL_HOST"  => "mail_host",
            "RPG_MAIL_PORT"  => "mail_port",
            "RPG_MAIL_USER"  => "mail_user",
            "RPG_MAIL_PASS"  => "mail_pass",
            "RPG_MAIL_NAME"  => "mail_name",
            "RPG_SITE_URL"   => "site_url",
            "RPG_SITE_NAME"  => "site_name",
        );

        foreach ($env as $key => $property)
        {
            $value = getenv($key);
            if ($value === false || $value === "") { continue; }
            if (!property_exists('config', $property)) { continue; }
            if ($property === "db_port" || $property === "mail_port") {
                config::${$property} = (int) $value;
            } else {
                config::${$property} = $value;
            }
        }

        if ((string)config::$driver === "sqlite" && (string)(config::$db_path ?? "") === "")
        {
            $name = (string) config::$db_name;
            if ($name === "" || $name === ":memory:" || strpos($name, "/") !== false) {
                config::$db_path = $name;
            } else {
                config::$db_path = settings::$root."/database/".$name.".sqlite";
            }
        }
    }

    protected $db;

    protected $where;

    protected $where_params = array();

    protected $limit;

    protected $order_by;

    protected $all = 0;

    public function __construct()
    {
        $this->db = new driver;
    }

    /**
     * @param mixed $name
     * @return string
     */
    protected function safe_identifier(mixed $name): string
    {
        if (!is_string($name) || !preg_match('/^[a-zA-Z0-9_]+$/', $name))
        {
            throw new InvalidArgumentException("Invalid identifier: ".$name);
        }

        return $name;
    }

    /**
     * @param mixed $name
     * @return string
     */
    protected function quote_identifier(mixed $name): string
    {
        return $this->db->quote_identifier($this->safe_identifier($name));
    }

    /**
     * @param mixed $fields
     * @return array<int,string>
     */
    protected function safe_fields(mixed $fields): array
    {
        if (is_array($fields))
        {
            $safe = array();

            foreach ($fields as $field)
            {
                $safe[] = $this->safe_field($field);
            }

            return implode(",", $safe);
        }

        if (is_string($fields) && strpos($fields, ",") !== false)
        {
            $parts = explode(",", $fields);
            $safe = array();

            foreach ($parts as $field)
            {
                $safe[] = $this->safe_field($field);
            }

            return implode(",", $safe);
        }

        return $this->safe_field($fields);
    }

    /**
     * @param mixed $field
     * @return string
     */
    protected function safe_field(mixed $field): string
    {
        $field = trim((string) $field);

        if ($field === "*")
        {
            return "*";
        }

        if (preg_match('/^[a-zA-Z0-9_]+(\s+AS\s+[a-zA-Z0-9_]+)?$/i', $field))
        {
            $parts = preg_split('/\s+AS\s+/i', $field);
            $name = $this->quote_identifier($parts[0]);

            if (isset($parts[1]))
            {
                return $name." AS ".$this->quote_identifier($parts[1]);
            }

            return $name;
        }

        if (preg_match('/^[a-zA-Z0-9_]+\.[a-zA-Z0-9_]+$/', $field))
        {
            $parts = explode(".", $field);
            return $this->quote_identifier($parts[0]).".".$this->quote_identifier($parts[1]);
        }

        throw new InvalidArgumentException("Invalid field: ".$field);
    }

    /**
     * @return void
     */
    protected function reset_query(): void
    {
        $this->where = null;
        $this->where_params = array();
        $this->limit = null;
        $this->order_by = null;
        $this->all = 0;
    }

    /**
     * @return self
     */
    public function all(): self
    {
        $this->all = 1;

        return $this;
    }

    /**
     * @param string $name
     * @param string $operator
     * @param mixed $value
     * @return self
     */
    public function where(string $name, string $operator, mixed $value): self
    {
        $plain = $this->safe_identifier($name);
        $name = $this->quote_identifier($plain);
        $operator = strtoupper(trim($operator));
        $allowed = ["=", "!=", "<>", ">", "<", ">=", "<=", "LIKE"];

        if (!in_array($operator, $allowed, true))
        {
            throw new InvalidArgumentException("Invalid operator: ".$operator);
        }

        $param = ":where_".$plain;
        $this->where = $name." ".$operator." ".$param;
        $this->where_params = array($param => $value);

        return $this;
    }

    /**
     * @param mixed $fields
     * @return self
     */
    public function limit(mixed $fields): self
    {
        if (is_array($fields))
        {
            $parts = array();

            foreach ($fields as $field)
            {
                $parts[] = (int) $field;
            }

            if (count($parts) == 1)
            {
                $this->limit = (string) $parts[0];
            }
            else if (count($parts) >= 2)
            {
                $this->limit = ((int) $parts[1])." OFFSET ".((int) $parts[0]);
            }
        }
        else
        {
            $value = trim((string) $fields);

            if (preg_match('/^\d+$/', $value))
            {
                $this->limit = (string) ((int) $value);
            }
            else if (preg_match('/^\d+\s*,\s*\d+$/', $value))
            {
                $parts = array_map('intval', preg_split('/\s*,\s*/', $value));
                $this->limit = ((int) $parts[1])." OFFSET ".((int) $parts[0]);
            }
        }

        return $this;
    }

    /**
     * @param mixed $fields
     * @return self
     */
    public function order_by(mixed $fields): self
    {
        if (is_array($fields))
        {
            $column = $this->quote_identifier($fields[0] ?? "");
            $direction = strtoupper($fields[1] ?? "ASC");

            if (!in_array($direction, ["ASC", "DESC"], true))
            {
                $direction = "ASC";
            }

            $this->order_by = $column." ".$direction;
        }
        else if (is_string($fields) && $fields !== "")
        {
            $parts = preg_split('/\s+/', trim($fields));
            $column = $this->quote_identifier($parts[0] ?? "");
            $direction = strtoupper($parts[1] ?? "ASC");

            if (!in_array($direction, ["ASC", "DESC"], true))
            {
                $direction = "ASC";
            }

            $this->order_by = $column." ".$direction;
        }

        return $this;
    }

    /**
     * @param string $table
     * @param mixed $fields
     * @return mixed
     */
    public function select(string $table, mixed $fields = null): mixed
    {
        $table = $this->quote_identifier($table);

        if ($fields == null)
        {
            $fields = "*";
        }
        else
        {
            $fields = $this->safe_fields($fields);
        }

        $sql = "SELECT $fields FROM $table";
        $params = array();

        if ($this->where != null)
        {
            $sql .= " WHERE ".$this->where;
            $params = $this->where_params;
        }

        if ($this->order_by != null)
        {
            $sql .= " ORDER BY ".$this->order_by;
        }

        if ($this->limit != null)
        {
            $sql .= " LIMIT ".$this->limit;
        }

        $query = $this->db->prepare($sql);

        foreach ($params as $key => $value)
        {
            $this->db->bind($query, $key, $value);
        }

        $this->db->execute($query);

        $all = $this->all;
        $this->reset_query();

        if ($all == 0)
        {
            $row = $this->db->fetch($query);

            if (!$row)
            {
                return $this->fetch(array());
            }

            return $this->fetch($row);
        }

        $result = array();
        $i = 0;

        while ($data = $this->db->fetch($query))
        {
            $result[$i] = $data;
            $i++;
        }

        return $this->fetch($result);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @return bool
     */
    public function insert(string $table, array $data = array()): bool
    {
        $table = $this->quote_identifier($table);

        $keys = array_keys($data);
        $safe_keys = array();
        $placeholders = array();

        foreach ($keys as $key)
        {
            $safe_key = $this->safe_identifier($key);
            $safe_keys[] = $this->db->quote_identifier($safe_key);
            $placeholders[] = ":".$safe_key;
        }

        $sql = "INSERT INTO $table (".implode(",", $safe_keys).") VALUES (".implode(",", $placeholders).")";

        $query = $this->db->prepare($sql);
        $this->db->auto_bind($query, $data);

        return $this->db->execute($query);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @param array<string,mixed> $where
     * @return bool
     */
    public function update(string $table, array $data, array $where): bool
    {
        $table = $this->quote_identifier($table);

        $column_plain = $this->safe_identifier((string) key($data));
        $column = $this->db->quote_identifier($column_plain);
        $where_plain = $this->safe_identifier((string) key($where));
        $where_column = $this->db->quote_identifier($where_plain);

        $sql  = "UPDATE $table SET ".$column." = :set_value";
        $sql .= " WHERE ".$where_column." = :where_value";

        $query = $this->db->prepare($sql);
        $this->db->bind($query, ":set_value", current($data));
        $this->db->bind($query, ":where_value", current($where));

        $this->reset_query();

        return $this->db->execute($query);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $where
     * @return bool
     */
    public function delete(string $table, array $where): bool
    {
        $table = $this->quote_identifier($table);
        $where_plain = $this->safe_identifier((string) key($where));
        $where_column = $this->db->quote_identifier($where_plain);

        $sql = "DELETE FROM $table WHERE ".$where_column." = :where_value";

        $query = $this->db->prepare($sql);
        $this->db->bind($query, ":where_value", current($where));

        $this->reset_query();

        return $this->db->execute($query);
    }

    /**
     * @param string $table
     * @param array<string,mixed>|null $where
     * @return mixed
     */
    public function fetchColumn(string $table, ?array $where = null): mixed
    {
        $table = $this->quote_identifier($table);
        $sql = "SELECT COUNT(*) FROM $table";
        $params = array();

        if (is_array($where) && !empty($where))
        {
            $where_plain = $this->safe_identifier((string) key($where));
            $where_column = $this->db->quote_identifier($where_plain);
            $sql .= " WHERE ".$where_column." = :where_value";
            $params[":where_value"] = current($where);
        }

        $query = $this->db->prepare($sql);

        foreach ($params as $key => $value)
        {
            $this->db->bind($query, $key, $value);
        }

        $this->db->execute($query);

        $this->reset_query();

        return $this->db->fetchColumn($query);
    }

    /**
     * @param mixed $array
     * @return object
     */
    public function fetch(mixed $array): object
    {
        $data = new stdClass;
        $super = "_";

        if (is_object($array))
        {
            $array = get_object_vars($array);
        }

        if (!is_array($array))
        {
            return $data;
        }

        foreach ($array as $key => $val)
        {
            if (is_int($key))
            {
                $key = $super.$key;
            }

            $data->$key = $val;
        }

        return $data;
    }

}
