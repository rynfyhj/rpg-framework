<?php

class security
{

    /**
     * @param mixed $data
     * @return mixed
     */
    public static function xss_protection(mixed $data): mixed
    {
        if (is_array($data))
        {
            foreach ($data as $key => $value)
            {
                $data[$key] = self::xss_protection($value);
            }

            return $data;
        }

        return htmlspecialchars((string) $data, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @param mixed $data
     * @return mixed
     */
    public static function xss_detection(mixed $data): mixed
    {
        $xss = stripos(" " . (string) $data, "<script");

        if ($xss !== false)
        {
            return 1;
        }

        return $data;
    }

    /**
     * @param mixed $data
     * @return mixed
     */
    public static function shell_detection(mixed $data): mixed
    {
        $php = stripos(" " . (string) $data, "<?php");

        if ($php !== false)
        {
            return 1;
        }

        return $data;
    }

    /**
     * @param string $password
     * @return string
     */
    public static function create_password(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    /**
     * @param string $password
     * @param string $hash
     * @return int
     */
    public static function verify_password(string $password, string $hash): int
    {
        if (is_string($hash) && strpos($hash, '$2y$') === 0)
        {
            return (password_verify($password, $hash) ? 1 : 0);
        }

        $legacy = @hex2bin($hash);

        if ($legacy !== false)
        {
            return (password_verify($password, $legacy) ? 1 : 0);
        }

        return 0;
    }

    /**
     * @param string $username
     * @return string
     */
    public static function fix_username(string $username): string
    {
        return strtolower((string) preg_replace("@[^a-z0-9]+@i", "", $username));
    }

}
