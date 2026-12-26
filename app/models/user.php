<?php

class user extends model
{

    /**
     * @param string $email
     * @param string $column
     * @return mixed
     */
    public function get(string $email, string $column): mixed
    {
        return $this->where("email", "=", $email)->select("users", $column)->$column;
    }

    /**
     * @param string $email
     * @param string $column
     * @param mixed $value
     * @return int
     */
    public function set(string $email, string $column, mixed $value): int
    {
        return ($this->update("users", [$column => $value], ["email" => $email]) ? 1 : 0);
    }

    /**
     * @param string $username
     * @return int
     */
    public function check(string $username): int
    {
        return ($this->where("username", "=", $username)->select("users")->username ? 1 : 0);
    }

}
