<?php

/** Base de los modelos: expone la conexión PDO. */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }
}
