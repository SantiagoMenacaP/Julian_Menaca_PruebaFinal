<?php

/**
 * Consultas sin placeholders.
 * Los textos se escapan con addslashes() y los numéricos se castean.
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
                 WHERE u.correo_apre = " . $this->texto($correo);
        return $this->pdo->query($sql)->fetch();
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
        return $this->pdo->query($sql)->fetchAll();
    }

    public function obtenerPorDocumento(int $documento)
    {
        $sql = "SELECT u.documento, u.nombres_aprendiz, u.correo_apre,
                       u.tel_apre, u.estado_apre, u.ficha, u.id_rol,
                       r.nombre_rol AS rol, f.nom_forma AS formacion
                  FROM usuario u
                  INNER JOIN rol r ON r.id_rol = u.id_rol
                  LEFT JOIN formacion f ON f.ficha = u.ficha
                 WHERE u.documento = " . (int) $documento;
        return $this->pdo->query($sql)->fetch();
    }

    public function existeCorreo(string $correo, ?int $exceptoDocumento = null): bool
    {
        $sql = "SELECT 1 FROM usuario
                 WHERE correo_apre = " . $this->texto($correo);

        if ($exceptoDocumento !== null) {
            $sql .= " AND documento <> " . (int) $exceptoDocumento;
        }

        return (bool) $this->pdo->query($sql . " LIMIT 1")->fetchColumn();
    }

    public function existeDocumento(int $documento): bool
    {
        $sql = "SELECT 1 FROM usuario
                 WHERE documento = " . (int) $documento . "
                 LIMIT 1";
        return (bool) $this->pdo->query($sql)->fetchColumn();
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

                $sql = "INSERT INTO usuario
                            (documento, nombres_aprendiz, correo_apre, hash_contrasena,
                             tel_apre, id_rol, estado_apre, ficha)
                        VALUES
                            (" . (int) $documento . ",
                             " . $this->texto($nombre) . ",
                             " . $this->texto($correo) . ",
                             " . $this->texto(password_hash($password, PASSWORD_DEFAULT)) . ",
                             " . ($telefono !== '' ? $this->texto($telefono) : 'NULL') . ",
                             " . (int) $idRol . ",
                             'activo',
                             " . ($ficha !== '' ? (int) $ficha : 'NULL') . ")";

                $this->pdo->exec($sql);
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
                   SET nombres_aprendiz = " . $this->texto($this->nombres_aprendiz) . ",
                       correo_apre = " . $this->texto($this->correo_apre) . ",
                       tel_apre = " . ($this->tel_apre !== null && $this->tel_apre !== ''
                                        ? $this->texto($this->tel_apre)
                                        : 'NULL') . ",
                       estado_apre = " . $this->texto($this->estado_apre) . ",
                       ficha = " . ($this->ficha !== null ? (int) $this->ficha : 'NULL');

        if ($this->hash_contrasena !== '') {
            $sql .= ", hash_contrasena = " . $this->texto($this->hash_contrasena);
        }

        $sql .= " WHERE documento = " . (int) $documento;
        return $this->pdo->exec($sql) !== false;
    }

    public function eliminar(int $documento): bool
    {
        $sql = "DELETE FROM usuario WHERE documento = " . (int) $documento;
        return $this->pdo->exec($sql) !== false;
    }

    private function idRolAprendiz(): int
    {
        $sql = "SELECT id_rol FROM rol
                 WHERE LOWER(nombre_rol) = 'aprendiz'
                 LIMIT 1";
        $idRol = $this->pdo->query($sql)->fetchColumn();

        if ($idRol === false) {
            throw new RuntimeException("No existe el rol 'aprendiz' en la tabla rol.");
        }

        return (int) $idRol;
    }

    private function texto(string $valor): string
    {
        return "'" . addslashes($valor) . "'";
    }
}
