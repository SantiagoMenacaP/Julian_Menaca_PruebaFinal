<?php

/**
 * Consultas con sentencias preparadas de PDO.
 */
class Prestamo
{
    private PDO $pdo;
    private Equipo $equipos;

    public function __construct(PDO $pdo, Equipo $equipos)
    {
        $this->pdo = $pdo;
        $this->equipos = $equipos;
    }

    public function listar()
    {
        $sql = "SELECT p.*, u.nombres_aprendiz, u.correo_apre,
                       e.marca_pc, e.model_pc, ep.nom_e_pres AS estado_nombre
                  FROM prestamo p
                  INNER JOIN usuario u ON u.documento = p.documento
                  INNER JOIN equipos e ON e.serial_pc = p.serial_pc
                  INNER JOIN estado_prestamo ep ON ep.id_e_pres = p.id_e_pres
                 ORDER BY p.id_prestamo DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerPorId(int $idPrestamo)
    {
        $sql = "SELECT p.*, u.nombres_aprendiz, u.correo_apre,
                       e.marca_pc, e.model_pc, ep.nom_e_pres AS estado_nombre
                  FROM prestamo p
                  INNER JOIN usuario u ON u.documento = p.documento
                  INNER JOIN equipos e ON e.serial_pc = p.serial_pc
                  INNER JOIN estado_prestamo ep ON ep.id_e_pres = p.id_e_pres
                 WHERE p.id_prestamo = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$idPrestamo]);
        return $stmt->fetch();
    }

    public function listarAprobadosPorUsuario(int $documento)
    {
        $idAprobado = $this->idEstado('aprobado');

        $sql = "SELECT p.id_prestamo, p.serial_pc, p.fecha_prestamo, p.fecha_limite,
                       e.marca_pc, e.model_pc
                  FROM prestamo p
                  INNER JOIN equipos e ON e.serial_pc = p.serial_pc
                 WHERE p.documento = ?
                   AND p.id_e_pres = ?
                   AND p.fecha_devolucion IS NULL
                 ORDER BY p.id_prestamo DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$documento, $idAprobado]);
        return $stmt->fetchAll();
    }

    public function tieneActivo(int $documento): bool
    {
        $sql = "SELECT 1 FROM prestamo
                 WHERE documento = ?
                   AND estado = 1
                   AND fecha_devolucion IS NULL
                 LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$documento]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Asigna automáticamente un equipo disponible.
     */
    public function solicitarAutomatico(int $documento, int $horas = 1): void
    {
        if ($horas < 1) {
            throw new InvalidArgumentException('Las horas solicitadas deben ser mayores a cero.');
        }

        $this->pdo->beginTransaction();

        try {
            if (!$this->usuarioActivo($documento)) {
                throw new Exception('El usuario no existe, no está activo o no tiene rol aprendiz.');
            }

            if ($this->tieneActivo($documento)) {
                throw new Exception('El aprendiz ya tiene un préstamo activo o pendiente.');
            }

            $equipo = $this->equipos->obtenerDisponible();

            if (!$equipo) {
                throw new Exception('No hay equipos disponibles en este momento.');
            }

            $serial = (string) $equipo['serial_pc'];
            $this->equipos->cambiarEstado($serial, 'prestado');
            $this->insertar($documento, $serial, 'pendiente', $horas);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Devuelve los datos del préstamo para enviar el correo de aprobación.
     */
    public function aprobar(int $idPrestamo): array
    {
        $prestamo = $this->obtenerPorId($idPrestamo);

        if (!$prestamo || $prestamo['estado_nombre'] !== 'pendiente') {
            throw new Exception('El préstamo ya fue gestionado o no existe.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "UPDATE prestamo SET id_e_pres = ?, estado = 1 WHERE id_prestamo = ?"
            );
            $stmt->execute([$this->idEstado('aprobado'), $idPrestamo]);

            $this->equipos->cambiarEstado((string) $prestamo['serial_pc'], 'prestado');

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return array_merge($prestamo, [
            'correo' => (string) $prestamo['correo_apre'],
            'nombre' => (string) $prestamo['nombres_aprendiz'],
        ]);
    }

    /**
     * Devuelve los datos del préstamo para enviar el correo de rechazo.
     */
    public function rechazar(int $idPrestamo): array
    {
        $prestamo = $this->obtenerPorId($idPrestamo);

        if (!$prestamo || $prestamo['estado_nombre'] !== 'pendiente') {
            throw new Exception('El préstamo ya fue gestionado o no existe.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "UPDATE prestamo SET id_e_pres = ?, estado = 0 WHERE id_prestamo = ?"
            );
            $stmt->execute([$this->idEstado('rechazado'), $idPrestamo]);

            $this->equipos->cambiarEstado((string) $prestamo['serial_pc'], 'disponible');

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return array_merge($prestamo, [
            'correo' => (string) $prestamo['correo_apre'],
            'nombre' => (string) $prestamo['nombres_aprendiz'],
        ]);
    }

    public function devolver(int $idPrestamo, int $documento): void
    {
        $sql = "SELECT * FROM prestamo
                 WHERE id_prestamo = ?
                   AND documento = ?
                   AND id_e_pres = ?
                   AND fecha_devolucion IS NULL";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$idPrestamo, $documento, $this->idEstado('aprobado')]);
        $prestamo = $stmt->fetch();

        if (!$prestamo) {
            throw new Exception('El préstamo seleccionado no es válido.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "UPDATE prestamo
                    SET id_e_pres = ?, estado = 0, fecha_devolucion = NOW()
                  WHERE id_prestamo = ?"
            );
            $stmt->execute([$this->idEstado('devuelto'), $idPrestamo]);

            $this->equipos->cambiarEstado((string) $prestamo['serial_pc'], 'disponible');

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function eliminar(int $idPrestamo): void
    {
        $prestamo = $this->obtenerPorId($idPrestamo);

        if (!$prestamo) {
            throw new Exception('El préstamo no existe.');
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM multa WHERE id_prestamo = ?");
            $stmt->execute([$idPrestamo]);

            if ((int) $stmt->fetchColumn() > 0) {
                throw new Exception('No se puede eliminar un préstamo con multa asociada.');
            }

            $estado = (string) $prestamo['estado_nombre'];
            $activo = in_array($estado, ['pendiente', 'aprobado'], true)
                && empty($prestamo['fecha_devolucion']);

            if ($activo) {
                $this->equipos->cambiarEstado((string) $prestamo['serial_pc'], 'disponible');
            }

            $stmt = $this->pdo->prepare("DELETE FROM prestamo WHERE id_prestamo = ?");
            $stmt->execute([$idPrestamo]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function usuarioActivo(int $documento): bool
    {
        $sql = "SELECT 1
                  FROM usuario u
                  INNER JOIN rol r ON r.id_rol = u.id_rol
                 WHERE u.documento = ?
                   AND u.estado_apre = 'activo'
                   AND LOWER(r.nombre_rol) = 'aprendiz'
                 LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$documento]);
        return (bool) $stmt->fetchColumn();
    }

    private function insertar(int $documento, string $serial, string $nombreEstado, int $horas): void
    {
        $sql = "INSERT INTO prestamo
                    (documento, serial_pc, id_e_pres, fecha_prestamo,
                     horas_soli, estado, fecha_limite)
                VALUES (?, ?, ?, NOW(), ?, 1, DATE_ADD(NOW(), INTERVAL ? HOUR))";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$documento, $serial, $this->idEstado($nombreEstado), $horas, $horas]);
    }

    private function idEstado(string $nombre): int
    {
        $sql = "SELECT id_e_pres FROM estado_prestamo WHERE nom_e_pres = ? LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$nombre]);
        $id = $stmt->fetchColumn();

        if ($id === false) {
            throw new RuntimeException("Falta el estado '$nombre' en la tabla estado_prestamo.");
        }

        return (int) $id;
    }
}
