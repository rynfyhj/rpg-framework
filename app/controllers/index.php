<?php

class index extends controller
{

    public function main() : void
    {
        $this->data->title = "RPG Framework";
        $this->data->application = "rpg";
        $this->data->version_number = "1.2";

        $this->data->phpver = phpversion();
        $this->data->software = $_SERVER["SERVER_SOFTWARE"] ?? "";

        $this->view("index", $this->data);
    }

}
