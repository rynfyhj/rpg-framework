<?php

class session extends model
{

    public function __construct()
    {
        parent::__construct();
        $this->start();
    }

    /**
     * @return void
     */
    public function start(): void
    {
        if (session_status() === PHP_SESSION_NONE)
        {
            session_name("user");
            session_start();
        }
    }

    /**
     * @return int
     */
    public function count(): int
    {
        $query = $this->db->prepare("SELECT COUNT(*) FROM ".$this->db->quote_identifier("sessions"));
        $this->db->execute($query);
        $data = $this->db->fetchColumn($query);

        return $data ? (int) $data : 0;
    }

    /**
     * @return int
     */
    public function online(): int
    {
        $table = $this->db->quote_identifier("sessions");
        $user = $this->db->quote_identifier("user");

        $query = $this->db->prepare("SELECT COUNT($user) FROM $table WHERE $user != :guest");
        $this->db->bind($query, ":guest", "0");
        $this->db->execute($query);
        $data = $this->db->fetchColumn($query);

        return $data ? (int) $data : 0;
    }

    /**
     * @param string $id
     * @param string $column
     * @return mixed
     */
    public function get(string $id, string $column): mixed
    {
        $column_plain = $this->safe_identifier($column);
        $column = $this->db->quote_identifier($column_plain);
        $table = $this->db->quote_identifier("sessions");
        $session = $this->db->quote_identifier("session");

        $query = $this->db->prepare("SELECT $column FROM $table WHERE $session = :session");
        $this->db->bind($query, ":session", $id);
        $this->db->execute($query);

        $row = $this->db->fetch($query);

        if (!$row)
        {
            return null;
        }

        $data = (array) $row;
        return $data[$column_plain] ?? null;
    }

    /**
     * @param string $id
     * @return mixed
     */
    public function read(string $id): mixed
    {
        $table = $this->db->quote_identifier("sessions");
        $session = $this->db->quote_identifier("session");

        $query = $this->db->prepare("SELECT * FROM $table WHERE $session = :session");
        $this->db->bind($query, ":session", $id);
        $this->db->execute($query);

        $data = $this->db->fetch($query);

        if (!$data)
        {
            return $this->fetch(array());
        }

        return $this->fetch($data);
    }

    /**
     * @param string $id
     * @param mixed $user
     * @return int
     */
    public function write(string $id, mixed $user = 0): int
    {
        $array = array
        (
            "session"   => $id,
            "user"      => $user,
            "ip"        => settings::$ip,
            "timestamp" => settings::$date." ".settings::$time,
            "browser"   => settings::$ua
        );

        $keys = array_keys($array);
        $quoted = array();

        foreach ($keys as $key)
        {
            $quoted[] = $this->db->quote_identifier($this->safe_identifier($key));
        }

        $fields = implode(", ", $quoted);
        $placeholders = ":" . implode(", :", $keys);
        $table = $this->db->quote_identifier("sessions");
        $driver = $this->db->type();

        if ($driver === "pgsql")
        {
            $sql = "INSERT INTO $table ($fields) VALUES ($placeholders)"
                 . " ON CONFLICT (".$this->db->quote_identifier("session").") DO UPDATE SET "
                 . $this->db->quote_identifier("user")." = EXCLUDED.".$this->db->quote_identifier("user").", "
                 . $this->db->quote_identifier("ip")." = EXCLUDED.".$this->db->quote_identifier("ip").", "
                 . $this->db->quote_identifier("timestamp")." = EXCLUDED.".$this->db->quote_identifier("timestamp").", "
                 . $this->db->quote_identifier("browser")." = EXCLUDED.".$this->db->quote_identifier("browser");
        }
        else if ($driver === "sqlite")
        {
            $sql = "INSERT OR REPLACE INTO $table ($fields) VALUES ($placeholders)";
        }
        else
        {
            $sql = "REPLACE INTO $table ($fields) VALUES ($placeholders)";
        }

        $query = $this->db->prepare($sql);
        $this->db->auto_bind($query, $array);
        $data = $this->db->execute($query);

        return ($data) ? 1 : 0;
    }

    /**
     * @param string $id
     * @return void
     */
    public function control(string $id): void
    {
        $user = $this->get($id, "user");

        if ($user != 0 && $user !== null)
        {
            $this->write($id, $user);
        }
        else
        {
            $this->write($id);
        }

        $this->clean();
    }

    /**
     * @param string $id
     * @return int
     */
    public function destroy(string $id): int
    {
        $table = $this->db->quote_identifier("sessions");
        $session = $this->db->quote_identifier("session");

        $query = $this->db->prepare("DELETE FROM $table WHERE $session = :session");
        $this->db->bind($query, ":session", $id);
        $data = $this->db->execute($query);

        if ($data)
        {
            if (session_status() === PHP_SESSION_ACTIVE)
            {
                session_destroy();
            }
            return 1;
        }

        return 0;
    }

    /**
     * @return bool
     */
    public function clean(): bool
    {
        $table = $this->db->quote_identifier("sessions");
        $timestamp = $this->db->quote_identifier("timestamp");
        $threshold = date("Y-m-d H:i:s", time() - (15 * 60));

        $query = $this->db->prepare("DELETE FROM $table WHERE $timestamp < :threshold");
        $this->db->bind($query, ":threshold", $threshold);

        return $this->db->execute($query);
    }

    /**
     * @return void
     */
    public function close(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE)
        {
            session_write_close();
        }
    }

    public function __destruct()
    {
        $this->close();
    }

}
