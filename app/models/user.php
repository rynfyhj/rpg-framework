<?php

class user extends model
{

    /**
     * @param string $email
     * @param string $column
     * @return mixed
     */
    public function get(string $email, string $column) : mixed
    {
        $row = $this->where("email", "=", $email)->select("users", $column);

        return $row->$column ?? null;
    }

    /**
     * @param string $email
     * @param string $column
     * @param mixed $value
     * @return int 1 | 0
     */
    public function set(string $email, string $column, mixed $value) : int
    {
        return ($this->update("users", [$column => $value], ["email" => $email]) ? 1 : 0);
    }

    /**
     * @param string $username
     * @return int 1 | 0
     */
    public function check(string $username) : int
    {
        $row = $this->where("username", "=", $username)->select("users");

        return isset($row->username) ? 1 : 0;
    }

    /**
     * @param string $data
     * @return \stdClass|null
     */
    public function info(string $data) : ?stdClass
    {
        if (strpos((string)$data, "@") !== false)
        {
            return $this->where("email", "=", $data)->select("users");
        }
        else
        {
            return $this->where("username", "=", $data)->select("users");
        }
    }

    /**
     * @param string $email
     * @return int 1 | 0
     */
    public function remove(string $email) : int
    {
        return ($this->delete("users", ["email" => $email]) ? 1 : 0);
    }

    /**
     * @param array<string,mixed>|null $where
     * @return mixed
     */
    public function count(?array $where = null) : mixed
    {
        if ($where != null)
        {
            return $this->fetchColumn("users", $where);
        }
        else
        {
            return $this->fetchColumn("users");
        }
    }

    /**
     * @param mixed $email
     * @param mixed $password
     * @return int 1 | 0
     */
    public function register(mixed $email, mixed $password) : int
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        {
            return 0;
        }

        $array = [
            "username" => "user".random_int(111111, 999999),
            "email" => $email,
            "password" => security::create_password($password),
            "register_date" => settings::$date
        ];

        return ($this->insert("users", $array) ? 1 : 0);
    }

}
