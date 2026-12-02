<?php

class UsuarioController
{
    private const ESTADOS = ['activo', 'inactivo'];

    private Usuario $model;
    private Multa $multas;
    private Catalogo $catalogos;

    public function __construct(Usuario $model, Multa $multas, Catalogo $catalogos)
    {
        $this->model = $model;
        $this->multas = $multas;
        $this->catalogos = $catalogos;
    }

    public function index()
    {
        $usuarios = $this->model->listar();

        foreach ($usuarios as &$usuario) {
            $usuario['total_multas'] = $this->multas->totalPorUsuario((int) $usuario['documento']);
        }
        unset($usuario);

        require __DIR__ . '/../vistas/usuarios/index.php';
    }

    public function importar()
    {
        require __DIR__ . '/../vistas/usuarios/importar.php';
    }

    public function importarPost()
    {
        $archivo = $_FILES['csv'] ?? null;

        if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = 'Debes seleccionar un archivo CSV válido.';
            require __DIR__ . '/../vistas/usuarios/importar.php';
            return;
        }

        if (($archivo['size'] ?? 0) > 2 * 1024 * 1024) {
            $error = 'El archivo no puede superar los 2 MB.';
            require __DIR__ . '/../vistas/usuarios/importar.php';
            return;
        }

        if (strtolower(pathinfo($archivo['name'] ?? '', PATHINFO_EXTENSION)) !== 'csv') {
            $error = 'El archivo debe tener extensión .csv.';
            require __DIR__ . '/../vistas/usuarios/importar.php';
            return;
        }

        $handle = fopen($archivo['tmp_name'], 'r');

        if ($handle === false) {
            $error = 'No se pudo leer el archivo CSV.';
            require __DIR__ . '/../vistas/usuarios/importar.php';
            return;
        }

        $cabecera = fgetcsv($handle);

        if (!$cabecera) {
            fclose($handle);
            $error = 'El archivo CSV está vacío.';
            require __DIR__ . '/../vistas/usuarios/importar.php';
            return;
        }

        $cabecera = array_map(static fn ($columna) => strtolower(trim((string) $columna)), $cabecera);
        $cabecera[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cabecera[0]);

        $requeridas = ['documento', 'nombres_aprendiz', 'correo_apre', 'contrasena'];
        $faltantes = array_diff($requeridas, $cabecera);

        if ($faltantes) {
            fclose($handle);
            $error = 'Faltan columnas obligatorias: ' . implode(', ', $faltantes) . '.';
            require __DIR__ . '/../vistas/usuarios/importar.php';
            return;
        }

        $filas = [];

        while (($fila = fgetcsv($handle)) !== false) {
            $fila = array_map(static fn ($valor) => trim((string) $valor), $fila);

            if (count(array_filter($fila, static fn ($valor) => $valor !== '')) === 0) {
                continue;
            }

            if (count($fila) !== count($cabecera)) {
                fclose($handle);
                $error = 'Una fila del CSV no coincide con el número de columnas de la cabecera.';
                require __DIR__ . '/../vistas/usuarios/importar.php';
                return;
            }

            $filas[] = array_combine($cabecera, $fila);
        }

        fclose($handle);

        if (!$filas) {
            $error = 'El CSV no contiene filas para importar.';
            require __DIR__ . '/../vistas/usuarios/importar.php';
            return;
        }

        try {
            $cantidad = $this->model->importar($filas);
            header('Location: index.php?action=usuarios_index&ok=3&n=' . $cantidad);
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
            require __DIR__ . '/../vistas/usuarios/importar.php';
        }
    }

    public function editar()
    {
        $documento = filter_input(INPUT_GET, 'documento', FILTER_VALIDATE_INT);

        if (!$documento) {
            header('Location: index.php?action=usuarios_index');
            exit;
        }

        $formaciones = $this->catalogos->listarFormaciones();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim($_POST['nombres_aprendiz'] ?? '');
            $correo = trim($_POST['correo_apre'] ?? '');
            $telefono = trim($_POST['tel_apre'] ?? '');
            $estado = trim($_POST['estado_apre'] ?? '');
            $ficha = trim($_POST['ficha'] ?? '');
            $password = $_POST['password'] ?? '';

            $error = $this->validarUsuario($nombre, $correo, $estado, $password);

            if ($error === null && $this->model->existeCorreo($correo, $documento)) {
                $error = 'Ya existe otro usuario con ese correo electrónico.';
            }

            if ($error === null) {
                $this->model->nombres_aprendiz = $nombre;
                $this->model->correo_apre = $correo;
                $this->model->tel_apre = $telefono !== '' ? $telefono : null;
                $this->model->estado_apre = $estado;
                $this->model->ficha = $ficha !== '' ? (int) $ficha : null;

                if ($password !== '') {
                    $this->model->hash_contrasena = password_hash($password, PASSWORD_DEFAULT);
                }

                try {
                    if ($this->model->actualizar($documento)) {
                        header('Location: index.php?action=usuarios_index&ok=2');
                        exit;
                    }

                    $error = 'No se pudo actualizar el usuario.';
                } catch (PDOException $e) {
                    $error = 'No se pudo actualizar el usuario. Verifica la ficha.';
                }
            }

            $fila = [
                'documento' => $documento,
                'nombres_aprendiz' => $nombre,
                'correo_apre' => $correo,
                'tel_apre' => $telefono,
                'estado_apre' => $estado,
                'ficha' => $ficha,
            ];

            require __DIR__ . '/../vistas/usuarios/editar.php';
            return;
        }

        $fila = $this->model->obtenerPorDocumento($documento);

        if (!$fila) {
            header('Location: index.php?action=usuarios_index');
            exit;
        }

        require __DIR__ . '/../vistas/usuarios/editar.php';
    }

    public function eliminar()
    {
        $documento = filter_input(INPUT_GET, 'documento', FILTER_VALIDATE_INT);

        if ($documento) {
            try {
                $this->model->eliminar($documento);
                header('Location: index.php?action=usuarios_index&ok=4');
                exit;
            } catch (PDOException $e) {
                header('Location: index.php?action=usuarios_index&ok=0');
                exit;
            }
        }

        header('Location: index.php?action=usuarios_index');
        exit;
    }

    private function validarUsuario(string $nombre, string $correo, string $estado, string $password): ?string
    {
        if ($nombre === '' || $correo === '') {
            return 'El nombre y el correo son obligatorios.';
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return 'El correo electrónico no es válido.';
        }

        if (!in_array($estado, self::ESTADOS, true)) {
            return 'El estado del usuario no es válido.';
        }

        if ($password !== '' && strlen($password) < 6) {
            return 'La contraseña debe tener al menos 6 caracteres.';
        }

        return null;
    }
}
