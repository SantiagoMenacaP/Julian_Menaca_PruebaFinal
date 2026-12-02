<?php

class Database
{
    private $host = 'localhost';
    private $dbname = 'prestamo_equipos';
    private $usuario = 'root';
    private $pass = '';
    private $charset = 'utf8mb4';

    public function conectar()
    {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";

            return new PDO($dsn, $this->usuario, $this->pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('Error de conexión: ' . $e->getMessage());
        }
    }
}
