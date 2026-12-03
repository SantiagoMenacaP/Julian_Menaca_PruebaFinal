<?php

/**
 * Consultas con sentencias preparadas de PDO.
 */
class Usuario
{
    private PDO $pdo;

    public int $documento;
    public string $nombres_aprendiz;
    public string $correo_apre;
    public string $hash_contrasena = '';
    public ?string $tel_apre = null;
    public int $id_rol;
    public string $estado_apre = 'activo';
    public ?int $ficha = null;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function buscarPorEmail(string $correo)
    {
        $sql = "SELECT u.documento, u.nombres_aprendiz, u.correo_apre,
                       u.hash_contrasena, u.estado_apre, u.ficha,
                       r.nombre_rol AS rol
                  FROM usuario u
                  INNER JOIN rol r ON r.id_rol = u.id_rol
                 WHERE u.correo_apre = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$correo]);
        return $stmt->fetch();
    }

    public function listar()
    {
        $sql = "SELECT u.documento, u.nombres_aprendiz, u.correo_apre,
                       u.tel_apre, u.estado_apre, u.ficha,
                       r.nombre_rol AS rol, f.nom_forma AS formacion
                  FROM usuario u
                  INNER JOIN rol r ON r.id_rol = u.id_rol
                  LEFT JOIN formacion f ON f.ficha = u.ficha
                 ORDER BY u.nombres_aprendiz";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerPorDocumento(int $documento)
    {
        $sql = "SELECT u.documento, u.nombres_aprendiz, u.correo_apre,
                       u.tel_apre, u.estado_apre, u.ficha, u.id_rol,
                       r.nombre_rol AS rol, f.nom_forma AS formacion
                  FROM usuario u
                  INNER JOIN rol r ON r.id_rol = u.id_rol
                  LEFT JOIN formacion f ON f.ficha = u.ficha
                 WHERE u.documento = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$documento]);
        return $stmt->fetch();
    }

    public function existeCorreo(string $correo, ?int $exceptoDocumento = null): bool
    {
        $sql = "SELECT 1 FROM usuario WHERE correo_apre = ?";
        $parametros = [$correo];

        if ($exceptoDocumento !== null) {
            $sql .= " AND documento <> ?";
            $parametros[] = $exceptoDocumento;
        }

        $stmt = $this->pdo->prepare($sql . " LIMIT 1");
        $stmt->execute($parametros);
        return (bool) $stmt->fetchColumn();
    }

    public function existeDocumento(int $documento): bool
    {
        $sql = "SELECT 1 FROM usuario WHERE documento = ? LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$documento]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Importa usuarios desde las filas de un CSV.
     * Columnas esperadas: documento, nombres_aprendiz, correo_apre,
     * contrasena, tel_apre, ficha.
     */
    public function importar(array $filas): int
    {
        $idRol = $this->idRolAprendiz();
        $insertados = 0;

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO usuario
                    (documento, nombres_aprendiz, correo_apre, hash_contrasena,
                     tel_apre, id_rol, estado_apre, ficha)
                 VALUES (?, ?, ?, ?, ?, ?, 'activo', ?)"
            );

            foreach ($filas as $numero => $fila) {
                $documento = (int) ($fila['documento'] ?? 0);
                $nombre    = trim($fila['nombres_aprendiz'] ?? '');
                $correo    = trim($fila['correo_apre'] ?? '');
                $password  = $fila['contrasena'] ?? '';
                $telefono  = trim($fila['tel_apre'] ?? '');
                $ficha     = trim($fila['ficha'] ?? '');

                if ($documento <= 0 || $nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)
                    || strlen($password) < 6) {
                    throw new InvalidArgumentException(
                        'Fila ' . ($numero + 1) . ': documento, nombre, correo o contraseña inválidos.'
                    );
                }

                if ($this->existeDocumento($documento)) {
                    throw new InvalidArgumentException(
                        'Fila ' . ($numero + 1) . ': el documento ' . $documento . ' ya existe.'
                    );
                }

                if ($this->existeCorreo($correo)) {
                    throw new InvalidArgumentException(
                        'Fila ' . ($numero + 1) . ': el correo ' . $correo . ' ya existe.'
                    );
                }

                $stmt->execute([
                    $documento,
                    $nombre,
                    $correo,
                    password_hash($password, PASSWORD_DEFAULT),
                    $telefono !== '' ? $telefono : null,
                    $idRol,
                    $ficha !== '' ? (int) $ficha : null,
                ]);
                $insertados++;
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $insertados;
    }

    public function actualizar(int $documento): bool
    {
        $sql = "UPDATE usuario
                   SET nombres_aprendiz = ?,
                       correo_apre = ?,
                       tel_apre = ?,
                       estado_apre = ?,
                       ficha = ?";
        $parametros = [
            $this->nombres_aprendiz,
            $this->correo_apre,
            $this->tel_apre !== '' ? $this->tel_apre : null,
            $this->estado_apre,
            $this->ficha,
        ];

        if ($this->hash_contrasena !== '') {
            $sql .= ", hash_contrasena = ?";
            $parametros[] = $this->hash_contrasena;
        }

        $sql .= " WHERE documento = ?";
        $parametros[] = $documento;

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($parametros);
    }

    public function eliminar(int $documento): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM usuario WHERE documento = ?");
        return $stmt->execute([$documento]);
    }

    private function idRolAprendiz(): int
    {
        $sql = "SELECT id_rol FROM rol
                 WHERE LOWER(nombre_rol) = 'aprendiz'
                 LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $idRol = $stmt->fetchColumn();

        if ($idRol === false) {
            throw new RuntimeException("No existe el rol 'aprendiz' en la tabla rol.");
        }

        return (int) $idRol;
    }
}
