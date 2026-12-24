<?php

class security
{

    /**
     * @param mixed $data
     * @return string
     * @deprecated escape_html() kullanın / use escape_html()
     */
    public static function xss_protection(mixed $data) : string
    {
        return str_replace(['"', "'", "<", ">", '\\', "/"], '', self::text($data));
    }

    /**
     * @param mixed $data
     * @return string
     */
    public static function escape_html(mixed $data) : string
    {
        return htmlspecialchars(self::text($data), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    }

    /**
     * @param mixed $data
     * @return int 1 | 0
     */
    public static function xss_detection(mixed $data) : int
    {
        return stripos(self::text($data), "<script") !== false ? 1 : 0;
    }

    /**
     * @param mixed $data
     * @return int 1 | 0
     */
    public static function shell_detection(mixed $data) : int
    {
        return stripos(self::text($data), "<?php") !== false ? 1 : 0;
    }

    /**
     * @param mixed $password
     * @return string
     */
    public static function create_password(mixed $password) : string
    {
        return password_hash(self::text($password), PASSWORD_BCRYPT);
    }

    /**
     * @param mixed $password
     * @param mixed $hash
     * @return int 1 | 0
     */
    public static function verify_password(mixed $password, mixed $hash) : int
    {
        if (!is_string($hash) || $hash === "")
        {
            return 0;
        }

        return password_verify(self::text($password), $hash) ? 1 : 0;
    }

    /**
     * @param mixed $username
     * @return string
     */
    public static function fix_username(mixed $username) : string
    {
        return strtolower(preg_replace("@[^a-z0-9]+@i", "", self::text($username)) ?? "");
    }

    /**
     * Güvenli dizeye çevirme / Safe string conversion.
     *
     * @param mixed $value
     * @return string
     */
    private static function text(mixed $value) : string
    {
        if (is_string($value))
        {
            return $value;
        }

        if (is_scalar($value))
        {
            return (string)$value;
        }

        if (is_object($value) && method_exists($value, "__toString"))
        {
            return (string)$value;
        }

        return "";
    }

}
