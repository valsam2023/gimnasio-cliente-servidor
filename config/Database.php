<?php

/**
 * Conexión PDO a PostgreSQL (SERVIDOR). La configuración llega por variables
 * de entorno: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD.
 */
class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    private function __construct()
    {
        $host = Env::get('DB_HOST', 'localhost');
        $port = Env::get('DB_PORT', '5432');
        $name = Env::get('DB_NAME', 'gimnasio_db');
        $user = Env::get('DB_USER');
        $pass = Env::get('DB_PASSWORD', '');

        if ($user === null || $user === '') {
            throw new RuntimeException('Configuración de base de datos incompleta (DB_USER).');
        }

        try {
            $this->connection = new PDO(
                "pgsql:host={$host};port={$port};dbname={$name}",
                $user,
                (string) $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            // El detalle va al log del servidor, nunca al navegador.
            error_log('Fallo de conexión a la base de datos: ' . $e->getMessage());
            throw new RuntimeException('No fue posible conectar con la base de datos.');
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function resetInstance(): void
    {
        self::$instance = null;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    private function __clone()
    {
    }

    public function __wakeup()
    {
        throw new Exception('Cannot unserialize singleton');
    }
}
