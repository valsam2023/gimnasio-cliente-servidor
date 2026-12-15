<?php

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = :u');
        $stmt->execute(['u' => $username]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $username, string $password, string $role): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, password_hash, role) VALUES (:u, :h, :r) RETURNING id'
        );
        $stmt->execute([
            'u' => $username,
            'h' => password_hash($password, PASSWORD_DEFAULT),
            'r' => $role,
        ]);
        return (int) $stmt->fetchColumn();
    }
}
