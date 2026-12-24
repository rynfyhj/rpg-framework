<?php

/**
 * Tüm controller'ların temel sınıfı: site geneli ortak erişim, $this->data ve dil.
 * Base class for all controllers: site-wide helpers, $this->data and i18n.
 *
 * @property-read \session|null $session
 * @property-read \user|null $user
 */
class controller extends rpg
{

    /*
    protected $id;

    protected $session;

    protected $user;
    */

    /** @var \stdClass Şablona geçirilen tek veri nesnesi / Single data object passed to views */
    public stdClass $data;

    public function __construct()
    {
        /*
        $this->session = $this->module("session");
        $this->id = session_id();

        $this->session->control($this->id);
        $this->user = $this->model("user");
        */

        $this->data = new stdClass;
        $this->lang();
    }

    /**
     * Site dilini yükler ve $this->data->lang içine koyar.
     * Tek satırda kalıcı değişim için settings::$lang_code = "en";
     * Hızlı önizleme için ?lang=en veya lang butonu.
     *
     * @param string|null $code
     * @return void
     */
    public function lang(?string $code = null) : void
    {
        $language = rpg::language($code);

        $this->data->lang_code   = $language->lang_code;
        $this->data->lang        = $language->lang;
        $this->data->lang_switch = $language->lang_switch;
    }

}
