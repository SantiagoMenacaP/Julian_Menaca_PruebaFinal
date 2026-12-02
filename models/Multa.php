<?php

class Multa
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function listar()
    {
        $sql = "SELECT m.id_multa, m.id_prestamo, m.h_normales, m.h_fds,
                       m.total_multa, m.fecha_gen,
                       u.documento, u.nombres_aprendiz, u.correo_apre,
                       p.serial_pc
                  FROM multa m
                  INNER JOIN prestamo p ON p.id_prestamo = m.id_prestamo
                  INNER JOIN usuario u ON u.documento = p.documento
                 ORDER BY m.id_multa DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function listarPorUsuario(int $documento)
    {
        $sql = "SELECT m.id_multa, m.id_prestamo, m.h_normales, m.h_fds,
                       m.total_multa, m.fecha_gen, p.serial_pc
                  FROM multa m
                  INNER JOIN prestamo p ON p.id_prestamo = m.id_prestamo
                 WHERE p.documento = " . (int) $documento . "
                 ORDER BY m.id_multa DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function obtenerPorPrestamo(int $idPrestamo)
    {
        $sql = "SELECT id_multa, id_prestamo, h_normales, h_fds,
                       total_multa, fecha_gen
                  FROM multa
                 WHERE id_prestamo = " . (int) $idPrestamo . "
                 LIMIT 1";
        return $this->pdo->query($sql)->fetch();
    }

    public function totalPorUsuario(int $documento): float
    {
        $sql = "SELECT COALESCE(SUM(m.total_multa), 0)
                  FROM multa m
                  INNER JOIN prestamo p ON p.id_prestamo = m.id_prestamo
                 WHERE p.documento = " . (int) $documento;
        return (float) $this->pdo->query($sql)->fetchColumn();
    }
}
