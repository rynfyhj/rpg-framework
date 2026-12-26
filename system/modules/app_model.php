<?php

class app_model extends model
{

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @return bool
     */
    public function insert($table, $data = array()) : bool
    {
        $table = $this->quote_identifier($table);

        $keys = array_keys($data);
        $safe_keys = array();
        $placeholders = array();

        foreach ($keys as $key)
        {
            $safe_key = $this->safe_identifier((string) $key);
            $safe_keys[] = $this->db->quote_identifier($safe_key);
            $placeholders[] = ":" . $safe_key;
        }

        $sql = "INSERT INTO $table (" . implode(", ", $safe_keys) . ") VALUES (" . implode(", ", $placeholders) . ")";

        $query = $this->db->prepare($sql);
        $this->db->auto_bind($query, $data);
        return (bool) $this->db->execute($query);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @return int
     */
    public function insert_get_id($table, $data) : int
    {
        $this->insert($table, $data);
        if (method_exists($this->db, 'lastInsertId')) {
            return (int) $this->db->lastInsertId();
        }
        return 0;
    }

    /**
     * @param string $table
     * @param array<string,mixed> $data
     * @param array<string,mixed> $where
     * @return bool
     */
    public function update($table, $data, $where) : bool
    {
        $table = $this->quote_identifier($table);

        $sets = array();
        foreach ($data as $col => $val)
        {
            $sets[] = $this->db->quote_identifier($this->safe_identifier((string) $col)) . " = :" . $col;
        }
        $set_str = implode(", ", $sets);

        $wheres = array();
        foreach ($where as $col => $val)
        {
            $wheres[] = $this->db->quote_identifier($this->safe_identifier((string) $col)) . " = :w_" . $col;
        }
        $where_str = implode(" AND ", $wheres);

        $sql = "UPDATE $table SET $set_str WHERE $where_str";

        $query = $this->db->prepare($sql);

        foreach ($data as $col => $val)
        {
            $this->db->bind($query, ":" . $col, $val);
        }
        foreach ($where as $col => $val)
        {
            $this->db->bind($query, ":w_" . $col, $val);
        }

        $this->reset_query();
        return (bool) $this->db->execute($query);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $where
     * @return bool
     */
    public function delete($table, $where) : bool
    {
        $table = $this->quote_identifier($table);

        $wheres = array();
        foreach ($where as $col => $val)
        {
            $wheres[] = $this->db->quote_identifier($this->safe_identifier((string) $col)) . " = :" . $col;
        }
        $where_str = implode(" AND ", $wheres);

        $sql = "DELETE FROM $table WHERE $where_str";

        $query = $this->db->prepare($sql);
        $this->db->auto_bind($query, $where);
        $this->reset_query();
        return (bool) $this->db->execute($query);
    }

    /**
     * @param string $table
     * @param array<string,mixed> $where
     * @return bool
     */
    public function exists($table, $where) : bool
    {
        $table = $this->quote_identifier($table);

        $wheres = array();
        foreach ($where as $col => $val)
        {
            $wheres[] = $this->db->quote_identifier($this->safe_identifier((string) $col)) . " = :" . $col;
        }
        $where_str = implode(" AND ", $wheres);

        $sql = "SELECT 1 FROM $table WHERE $where_str LIMIT 1";

        $query = $this->db->prepare($sql);
        $this->db->auto_bind($query, $where);
        $this->db->execute($query);

        return $this->db->fetch($query) ? true : false;
    }

    /**
     * @param string $table
     * @param array<string,mixed>|null $where
     * @return int
     */
    public function count($table, $where = null) : int
    {
        $table = $this->quote_identifier($table);
        $sql = "SELECT COUNT(*) FROM $table";
        $params = array();

        if ($where != null && is_array($where) && !empty($where))
        {
            $wheres = array();
            foreach ($where as $col => $val)
            {
                $safe = $this->safe_identifier((string) $col);
                $wheres[] = $this->db->quote_identifier($safe) . " = :w_" . $safe;
                $params[":w_" . $safe] = $val;
            }
            $sql .= " WHERE " . implode(" AND ", $wheres);
        }

        $query = $this->db->prepare($sql);
        foreach ($params as $key => $value)
        {
            $this->db->bind($query, $key, $value);
        }
        $this->db->execute($query);

        return (int) $this->db->fetchColumn($query);
    }

    /**
     * @param callable(self):mixed $callback
     * @return mixed
     */
    public function transaction(callable $callback): mixed
    {
        $this->db->beginTransaction();
        try
        {
            $result = $callback($this);
            $this->db->commit();
            return $result;
        }
        catch (Throwable $e)
        {
            if (method_exists($this->db, 'inTransaction') && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

}
