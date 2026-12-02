<?php

/**
 * Consultas sin placeholders.
 * Los textos se escapan con addslashes() y los numéricos se castean.
 */
class Equipo
{
    public const ESTADOS = ['disponible', 'separado por turno', 'mantenimiento', 'prestado'];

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
        return $this->pdo->query($sql)->fetchAll();
    }

    public function obtenerPorSerial(string $serial)
    {
        $sql = "SELECT e.serial_pc, e.id_tipo_pc, t.nom_tipo_pc,
                       e.marca_pc, e.model_pc, e.estado_pc,
                       e.id_ambiente, a.nom_ambiente
                  FROM equipos e
                  INNER JOIN tipo_pc t ON t.id_tipo_pc = e.id_tipo_pc
                  INNER JOIN ambiente a ON a.id_ambiente = e.id_ambiente
                 WHERE e.serial_pc = " . $this->texto($serial);
        return $this->pdo->query($sql)->fetch();
    }

    public function guardar(): bool
    {
        $sql = "INSERT INTO equipos
                    (serial_pc, id_tipo_pc, marca_pc, estado_pc, model_pc, id_ambiente)
                VALUES
                    (" . $this->texto($this->serial_pc) . ",
                     " . (int) $this->id_tipo_pc . ",
                     " . $this->texto($this->marca_pc) . ",
                     " . $this->texto($this->estado_pc) . ",
                     " . $this->texto($this->model_pc) . ",
                     " . (int) $this->id_ambiente . ")";
        return $this->pdo->exec($sql) !== false;
    }

    public function actualizar(string $serial): bool
    {
        $sql = "UPDATE equipos
                   SET id_tipo_pc = " . (int) $this->id_tipo_pc . ",
                       marca_pc = " . $this->texto($this->marca_pc) . ",
                       estado_pc = " . $this->texto($this->estado_pc) . ",
                       model_pc = " . $this->texto($this->model_pc) . ",
                       id_ambiente = " . (int) $this->id_ambiente . "
                 WHERE serial_pc = " . $this->texto($serial);
        return $this->pdo->exec($sql) !== false;
    }

    public function eliminar(string $serial): bool
    {
        $sql = "DELETE FROM equipos WHERE serial_pc = " . $this->texto($serial);
        return $this->pdo->exec($sql) !== false;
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
        return $this->pdo->query($sql)->fetch();
    }

    public function cambiarEstado(string $serial, string $estado): bool
    {
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new InvalidArgumentException('Estado de equipo no válido.');
        }

        $sql = "UPDATE equipos
                   SET estado_pc = " . $this->texto($estado) . "
                 WHERE serial_pc = " . $this->texto($serial);
        return $this->pdo->exec($sql) !== false;
    }

    private function texto(string $valor): string
    {
        return "'" . addslashes($valor) . "'";
    }
}
