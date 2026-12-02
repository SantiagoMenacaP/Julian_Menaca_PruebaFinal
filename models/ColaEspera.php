<?php

class ColaEspera
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function listar()
    {
        $sql = "SELECT c.id_cola, c.serial_pc, c.documento,
                       u.nombres_aprendiz, e.marca_pc, e.model_pc,
                       c.fecha_soli, c.fecha_aviso
                  FROM cola_espera c
                  INNER JOIN usuario u ON u.documento = c.documento
                  INNER JOIN equipos e ON e.serial_pc = c.serial_pc
                 ORDER BY c.id_cola";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function listarPorEquipo(string $serial)
    {
        $sql = "SELECT c.id_cola, c.serial_pc, c.documento,
                       u.nombres_aprendiz, c.fecha_soli, c.fecha_aviso
                  FROM cola_espera c
                  INNER JOIN usuario u ON u.documento = c.documento
                 WHERE c.serial_pc = " . $this->texto($serial) . "
                 ORDER BY c.id_cola";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function existe(string $serial, int $documento): bool
    {
        $sql = "SELECT 1 FROM cola_espera
                 WHERE serial_pc = " . $this->texto($serial) . "
                   AND documento = " . (int) $documento . "
                 LIMIT 1";
        return (bool) $this->pdo->query($sql)->fetchColumn();
    }

    public function agregar(string $serial, int $documento): bool
    {
        if ($this->existe($serial, $documento)) {
            return false;
        }

        $sql = "INSERT INTO cola_espera (serial_pc, documento)
                VALUES (" . $this->texto($serial) . ", " . (int) $documento . ")";
        return $this->pdo->exec($sql) !== false;
    }

    /**
     * Primer aprendiz en espera para un equipo (FIFO).
     */
    public function siguiente(string $serial)
    {
        $sql = "SELECT c.id_cola, c.serial_pc, c.documento, u.nombres_aprendiz, u.correo_apre
                  FROM cola_espera c
                  INNER JOIN usuario u ON u.documento = c.documento
                 WHERE c.serial_pc = " . $this->texto($serial) . "
                 ORDER BY c.id_cola
                 LIMIT 1";
        return $this->pdo->query($sql)->fetch();
    }

    public function marcarAviso(int $idCola): bool
    {
        $sql = "UPDATE cola_espera
                   SET fecha_aviso = NOW()
                 WHERE id_cola = " . (int) $idCola;
        return $this->pdo->exec($sql) !== false;
    }

    public function eliminar(int $idCola): bool
    {
        $sql = "DELETE FROM cola_espera WHERE id_cola = " . (int) $idCola;
        return $this->pdo->exec($sql) !== false;
    }

    private function texto(string $valor): string
    {
        return "'" . addslashes($valor) . "'";
    }
}
