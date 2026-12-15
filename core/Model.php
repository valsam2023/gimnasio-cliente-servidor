<?php

/** Base de los modelos: conexión PDO y transacciones (con savepoint si ya hay una abierta). */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Ejecuta $work de forma atómica; devuelve su resultado. Revierte ante cualquier excepción.
     *
     * @template T
     * @param callable():T $work
     * @return T
     */
    protected function transaction(callable $work)
    {
        $nested = $this->db->inTransaction();
        $sp = 'sp_' . bin2hex(random_bytes(4));
        $nested ? $this->db->exec("SAVEPOINT {$sp}") : $this->db->beginTransaction();
        try {
            $result = $work();
            $nested ? $this->db->exec("RELEASE SAVEPOINT {$sp}") : $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            $nested ? $this->db->exec("ROLLBACK TO SAVEPOINT {$sp}") : $this->db->rollBack();
            throw $e;
        }
    }
}
