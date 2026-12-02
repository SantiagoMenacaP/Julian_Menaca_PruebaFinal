<?php

/**
 * Consultas sin placeholders.
 * Los textos se escapan con addslashes() y los numéricos se castean.
 */
class Prestamo
{
    private PDO $pdo;
    private Equipo $equipos;
    private ColaEspera $cola;

    public function __construct(PDO $pdo, Equipo $equipos, ColaEspera $cola)
    {
        $this->pdo = $pdo;
        $this->equipos = $equipos;
        $this->cola = $cola;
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
        return $this->pdo->query($sql)->fetchAll();
    }

    public function obtenerPorId(int $idPrestamo)
    {
        $sql = "SELECT p.*, u.nombres_aprendiz, u.correo_apre,
                       e.marca_pc, e.model_pc, ep.nom_e_pres AS estado_nombre
                  FROM prestamo p
                  INNER JOIN usuario u ON u.documento = p.documento
                  INNER JOIN equipos e ON e.serial_pc = p.serial_pc
                  INNER JOIN estado_prestamo ep ON ep.id_e_pres = p.id_e_pres
                 WHERE p.id_prestamo = " . (int) $idPrestamo;
        return $this->pdo->query($sql)->fetch();
    }

    public function listarAprobadosPorUsuario(int $documento)
    {
        $idAprobado = $this->idEstado('aprobado');

        $sql = "SELECT p.id_prestamo, p.serial_pc, p.fecha_prestamo, p.fecha_limite,
                       e.marca_pc, e.model_pc
                  FROM prestamo p
                  INNER JOIN equipos e ON e.serial_pc = p.serial_pc
                 WHERE p.documento = " . (int) $documento . "
                   AND p.id_e_pres = " . $idAprobado . "
                   AND p.fecha_devolucion IS NULL
                 ORDER BY p.id_prestamo DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function tieneActivo(int $documento): bool
    {
        $sql = "SELECT 1 FROM prestamo
                 WHERE documento = " . (int) $documento . "
                   AND estado = 1
                   AND fecha_devolucion IS NULL
                 LIMIT 1";
        return (bool) $this->pdo->query($sql)->fetchColumn();
    }

    /**
     * Asigna automáticamente un equipo disponible. Si no lo hay, registra
     * al aprendiz en la cola de espera del equipo con retorno más próximo.
     */
    public function solicitarAutomatico(int $documento, int $horas = 1, ?int $turno = null): string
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

            if ($equipo) {
                $serial = (string) $equipo['serial_pc'];
                $this->equipos->cambiarEstado($serial, 'prestado');
                $this->insertar($documento, $serial, 'pendiente', $horas, $turno);
                $resultado = 'asignado';
            } else {
                $serial = $this->equipoConPrestamoActivo();

                if ($serial === null) {
                    throw new Exception('No hay equipos disponibles en este momento.');
                }

                if (!$this->cola->agregar($serial, $documento)) {
                    throw new Exception('El aprendiz ya está en la cola de espera de ese equipo.');
                }

                $resultado = 'en_cola';
            }

            $this->pdo->commit();
            return $resultado;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Devuelve los datos del usuario para enviar el correo de aprobación.
     */
    public function aprobar(int $idPrestamo): array
    {
        $prestamo = $this->obtenerPorId($idPrestamo);

        if (!$prestamo || $prestamo['estado_nombre'] !== 'pendiente') {
            throw new Exception('El préstamo ya fue gestionado o no existe.');
        }

        $this->pdo->beginTransaction();

        try {
            $sql = "UPDATE prestamo
                       SET id_e_pres = " . $this->idEstado('aprobado') . ",
                           estado = 1
                     WHERE id_prestamo = " . (int) $idPrestamo;
            $this->pdo->exec($sql);

            $this->equipos->cambiarEstado((string) $prestamo['serial_pc'], 'prestado');

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return [
            'correo' => (string) $prestamo['correo_apre'],
            'nombre' => (string) $prestamo['nombres_aprendiz'],
        ];
    }

    /**
     * Devuelve los datos del usuario para enviar el correo de rechazo.
     */
    public function rechazar(int $idPrestamo): array
    {
        $prestamo = $this->obtenerPorId($idPrestamo);

        if (!$prestamo || $prestamo['estado_nombre'] !== 'pendiente') {
            throw new Exception('El préstamo ya fue gestionado o no existe.');
        }

        $this->pdo->beginTransaction();

        try {
            $sql = "UPDATE prestamo
                       SET id_e_pres = " . $this->idEstado('rechazado') . ",
                           estado = 0
                     WHERE id_prestamo = " . (int) $idPrestamo;
            $this->pdo->exec($sql);

            $serial = (string) $prestamo['serial_pc'];
            $this->equipos->cambiarEstado($serial, 'disponible');
            $this->asignarSiguiente($serial);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return [
            'correo' => (string) $prestamo['correo_apre'],
            'nombre' => (string) $prestamo['nombres_aprendiz'],
        ];
    }

    public function devolver(int $idPrestamo, int $documento): void
    {
        $idAprobado = $this->idEstado('aprobado');
        $sql = "SELECT * FROM prestamo
                 WHERE id_prestamo = " . (int) $idPrestamo . "
                   AND documento = " . (int) $documento . "
                   AND id_e_pres = " . $idAprobado . "
                   AND fecha_devolucion IS NULL";
        $prestamo = $this->pdo->query($sql)->fetch();

        if (!$prestamo) {
            throw new Exception('El préstamo seleccionado no es válido.');
        }

        $this->pdo->beginTransaction();

        try {
            $sql = "UPDATE prestamo
                       SET id_e_pres = " . $this->idEstado('devuelto') . ",
                           estado = 0,
                           fecha_devolucion = NOW()
                     WHERE id_prestamo = " . (int) $idPrestamo;
            $this->pdo->exec($sql);

            $serial = (string) $prestamo['serial_pc'];
            $this->equipos->cambiarEstado($serial, 'disponible');
            $this->asignarSiguiente($serial);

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
                 WHERE u.documento = " . (int) $documento . "
                   AND u.estado_apre = 'activo'
                   AND LOWER(r.nombre_rol) = 'aprendiz'
                 LIMIT 1";
        return (bool) $this->pdo->query($sql)->fetchColumn();
    }

    private function equipoConPrestamoActivo(): ?string
    {
        $sql = "SELECT serial_pc
                  FROM prestamo
                 WHERE estado = 1
                   AND fecha_devolucion IS NULL
                 ORDER BY fecha_limite
                 LIMIT 1";
        $serial = $this->pdo->query($sql)->fetchColumn();
        return $serial === false ? null : (string) $serial;
    }

    private function insertar(int $documento, string $serial, string $nombreEstado, int $horas, ?int $turno): void
    {
        $turnoSql = $turno === null ? 'NULL' : (string) (int) $turno;

        $sql = "INSERT INTO prestamo
                    (documento, serial_pc, id_e_pres, fecha_prestamo,
                     horas_soli, estado, turno, fecha_limite)
                VALUES
                    (" . (int) $documento . ",
                     " . $this->texto($serial) . ",
                     " . $this->idEstado($nombreEstado) . ",
                     NOW(),
                     " . (int) $horas . ",
                     1,
                     " . $turnoSql . ",
                     DATE_ADD(NOW(), INTERVAL " . (int) $horas . " HOUR))";
        $this->pdo->exec($sql);
    }

    private function asignarSiguiente(string $serial): void
    {
        $siguiente = $this->cola->siguiente($serial);

        if (!$siguiente) {
            return;
        }

        $this->equipos->cambiarEstado($serial, 'prestado');
        $this->insertar((int) $siguiente['documento'], $serial, 'pendiente', 1, null);

        $idCola = (int) $siguiente['id_cola'];
        $this->cola->marcarAviso($idCola);
        $this->cola->eliminar($idCola);
    }

    private function idEstado(string $nombre): int
    {
        $sql = "SELECT id_e_pres FROM estado_prestamo
                 WHERE nom_e_pres = " . $this->texto($nombre) . "
                 LIMIT 1";
        $id = $this->pdo->query($sql)->fetchColumn();

        if ($id === false) {
            throw new RuntimeException("Falta el estado '$nombre' en la tabla estado_prestamo.");
        }

        return (int) $id;
    }

    private function texto(string $valor): string
    {
        return "'" . addslashes($valor) . "'";
    }
}
