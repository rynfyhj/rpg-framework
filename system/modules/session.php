<?php

class session extends model
{

    public function __construct()
    {
        parent::__construct();
        $this->start();
    }

    /** @return void */
    public function start() : void
    {
        if (session_status() === PHP_SESSION_ACTIVE)
        {
            return;
        }

        if (headers_sent())
        {
            return;
        }

        session_name("user");
        session_start();
    }

    /** @return int */
    public function count() : int
    {
        $query = $this->db->query("SELECT COUNT(*) FROM sessions");
        $data = $this->db->fetchColumn($query);

        return is_numeric($data) ? (int)$data : 0;
    }

    /** @return int */
    public function online() : int
    {
        $query = $this->db->query("SELECT COUNT(user) FROM sessions WHERE user != 0");
        $data = $this->db->fetchColumn($query);

        return is_numeric($data) ? (int)$data : 0;
    }

    /**
     * @param string $id
     * @param string $column
     * @return mixed
     */
    public function get(string $id, string $column) : mixed
    {
        $column_sql = $this->db->quote_identifier($column);

        $query = $this->db->prepare("SELECT ".$column_sql." FROM sessions WHERE session = :session");
        $this->db->bind($query, ":session", $id);
        $this->db->execute($query);

        $row = $this->db->fetch($query);

        if (!$row || !isset($row->$column))
        {
            return 0;
        }

        return $row->$column;
    }

    /**
     * @param string $id
     * @return \stdClass
     */
    public function read(string $id) : stdClass
    {
        $query = $this->db->prepare("SELECT * FROM sessions WHERE session = :session");
        $this->db->bind($query, ":session", $id);
        $this->db->execute($query);

        $row = $this->db->fetch($query);

        return $row instanceof stdClass ? $row : new stdClass;
    }

    /**
     * @param string $id
     * @param mixed $user
     * @return int 1 | 0
     */
    public function write(string $id, mixed $user = 0) : int
    {
        $array = [
            "session"   => $id,
            "user"      => $user,
            "ip"        => settings::$ip,
            "timestamp" => settings::$date." ".settings::$time,
            "browser"   => settings::$ua,
        ];

        $data = $this->db->upsert("sessions", $array, ["session"]);

        return $data ? 1 : 0;
    }

    /**
     * @param string $id
     * @return void
     */
    public function control(string $id) : void
    {
        $user = $this->get($id, "user");

        $this->write($id, $user ?: 0);
        $this->clean();
    }

    /**
     * @param string $id
     * @return int 1 | 0
     */
    public function destroy(string $id) : int
    {
        $query = $this->db->prepare("DELETE FROM sessions WHERE session = :session");
        $this->db->bind($query, ":session", $id);
        $data = $this->db->execute($query);

        if ($data)
        {
            if (session_status() === PHP_SESSION_ACTIVE)
            {
                $_SESSION = [];
                session_destroy();
            }

            return 1;
        }

        return 0;
    }

    /** @return bool */
    public function clean() : bool
    {
        $limit = date("Y-m-d H:i:s", time() - 15 * 60);

        $query = $this->db->prepare("DELETE FROM sessions WHERE timestamp < :timestamp");
        $this->db->bind($query, ":timestamp", $limit);

        return $this->db->execute($query);
    }

    /** @return void */
    public function close() : void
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
