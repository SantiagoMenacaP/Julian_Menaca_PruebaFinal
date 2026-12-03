<?php

/**
 * Consultas con sentencias preparadas de PDO.
 */
class Equipo
{
    public const ESTADOS = ['disponible', 'mantenimiento', 'prestado'];

    private PDO $pdo;

    public string $serial_pc;
    public int $id_tipo_pc;
    public string $marca_pc;
    public string $model_pc;
    public string $estado_pc = 'disponible';
    public int $id_ambiente;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function listar()
    {
        $sql = "SELECT e.serial_pc, e.id_tipo_pc, t.nom_tipo_pc,
                       e.marca_pc, e.model_pc, e.estado_pc,
                       e.id_ambiente, a.nom_ambiente
                  FROM equipos e
                  INNER JOIN tipo_pc t ON t.id_tipo_pc = e.id_tipo_pc
                  INNER JOIN ambiente a ON a.id_ambiente = e.id_ambiente
                 ORDER BY e.serial_pc";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerPorSerial(string $serial)
    {
        $sql = "SELECT e.serial_pc, e.id_tipo_pc, t.nom_tipo_pc,
                       e.marca_pc, e.model_pc, e.estado_pc,
                       e.id_ambiente, a.nom_ambiente
                  FROM equipos e
                  INNER JOIN tipo_pc t ON t.id_tipo_pc = e.id_tipo_pc
                  INNER JOIN ambiente a ON a.id_ambiente = e.id_ambiente
                 WHERE e.serial_pc = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$serial]);
        return $stmt->fetch();
    }

    public function guardar(): bool
    {
        $sql = "INSERT INTO equipos
                    (serial_pc, id_tipo_pc, marca_pc, estado_pc, model_pc, id_ambiente)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $this->serial_pc,
            $this->id_tipo_pc,
            $this->marca_pc,
            $this->estado_pc,
            $this->model_pc,
            $this->id_ambiente,
        ]);
    }

    public function actualizar(string $serial): bool
    {
        $sql = "UPDATE equipos
                   SET id_tipo_pc = ?,
                       marca_pc = ?,
                       estado_pc = ?,
                       model_pc = ?,
                       id_ambiente = ?
                 WHERE serial_pc = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $this->id_tipo_pc,
            $this->marca_pc,
            $this->estado_pc,
            $this->model_pc,
            $this->id_ambiente,
            $serial,
        ]);
    }

    public function eliminar(string $serial): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM equipos WHERE serial_pc = ?");
        return $stmt->execute([$serial]);
    }

    /**
     * Devuelve el primer equipo disponible y lo bloquea para asignación.
     * Debe utilizarse dentro de una transacción.
     */
    public function obtenerDisponible()
    {
        $sql = "SELECT serial_pc, marca_pc, model_pc
                  FROM equipos
                 WHERE estado_pc = 'disponible'
                 ORDER BY serial_pc
                 LIMIT 1
                   FOR UPDATE";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function cambiarEstado(string $serial, string $estado): bool
    {
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new InvalidArgumentException('Estado de equipo no válido.');
        }

        $stmt = $this->pdo->prepare("UPDATE equipos SET estado_pc = ? WHERE serial_pc = ?");
        return $stmt->execute([$estado, $serial]);
    }
}
