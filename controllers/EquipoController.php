<?php

class EquipoController
{
    private const ESTADOS = ['disponible', 'mantenimiento', 'prestado'];
    private const ESTADOS_MANUALES = ['disponible', 'mantenimiento'];
    private const ESTADOS_AUTOMATICOS = ['prestado'];

    private Equipo $model;
    private Catalogo $catalogos;

    public function __construct(Equipo $model, Catalogo $catalogos)
    {
        $this->model = $model;
        $this->catalogos = $catalogos;
    }

    public function index()
    {
        $equipos = $this->model->listar();
        require __DIR__ . '/../vistas/equipos/index.php';
    }

    public function crear()
    {
        $tipos_pc = $this->catalogos->listarTiposPc();
        $ambientes = $this->catalogos->listarAmbientes();
        $estadoBloqueado = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $serial = trim($_POST['serial_pc'] ?? '');
            $idTipo = filter_input(INPUT_POST, 'id_tipo_pc', FILTER_VALIDATE_INT);
            $marca = trim($_POST['marca_pc'] ?? '');
            $modelo = trim($_POST['model_pc'] ?? '');
            $idAmbiente = filter_input(INPUT_POST, 'id_ambiente', FILTER_VALIDATE_INT);
            $estado = trim($_POST['estado_pc'] ?? 'disponible');

            $error = $this->validarEquipo($serial, $idTipo, $marca, $modelo, $idAmbiente, $estado);

            if ($error === null && $this->model->obtenerPorSerial($serial)) {
                $error = 'Ya existe un equipo con ese serial.';
            }

            if ($error === null) {
                $this->model->serial_pc = $serial;
                $this->model->id_tipo_pc = (int) $idTipo;
                $this->model->marca_pc = $marca;
                $this->model->model_pc = $modelo;
                $this->model->id_ambiente = (int) $idAmbiente;
                $this->model->estado_pc = $estado;

                try {
                    if ($this->model->guardar()) {
                        header('Location: index.php?action=equipos_index&ok=1');
                        exit;
                    }

                    $error = 'No se pudo guardar el equipo.';
                } catch (PDOException $e) {
                    $error = 'No se pudo guardar el equipo. Verifica el tipo y el ambiente.';
                }
            }

            require __DIR__ . '/../vistas/equipos/crear.php';
            return;
        }

        require __DIR__ . '/../vistas/equipos/crear.php';
    }

    public function editar()
    {
        $serial = trim($_GET['serial'] ?? '');

        if ($serial === '') {
            header('Location: index.php?action=equipos_index');
            exit;
        }

        $equipo = $this->model->obtenerPorSerial($serial);

        if (!$equipo) {
            header('Location: index.php?action=equipos_index');
            exit;
        }

        $tipos_pc = $this->catalogos->listarTiposPc();
        $ambientes = $this->catalogos->listarAmbientes();
        $estadoActual = (string) $equipo['estado_pc'];
        $estadoBloqueado = in_array($estadoActual, self::ESTADOS_AUTOMATICOS, true);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idTipo = filter_input(INPUT_POST, 'id_tipo_pc', FILTER_VALIDATE_INT);
            $marca = trim($_POST['marca_pc'] ?? '');
            $modelo = trim($_POST['model_pc'] ?? '');
            $idAmbiente = filter_input(INPUT_POST, 'id_ambiente', FILTER_VALIDATE_INT);
            $estado = $estadoBloqueado ? $estadoActual : trim($_POST['estado_pc'] ?? '');

            $error = $this->validarEquipo(
                $serial,
                $idTipo,
                $marca,
                $modelo,
                $idAmbiente,
                $estado,
                $estadoBloqueado
            );

            if ($error === null) {
                $this->model->id_tipo_pc = (int) $idTipo;
                $this->model->marca_pc = $marca;
                $this->model->model_pc = $modelo;
                $this->model->id_ambiente = (int) $idAmbiente;
                $this->model->estado_pc = $estado;

                try {
                    if ($this->model->actualizar($serial)) {
                        header('Location: index.php?action=equipos_index&ok=2');
                        exit;
                    }

                    $error = 'No se pudo actualizar el equipo.';
                } catch (PDOException $e) {
                    $error = 'No se pudo actualizar el equipo. Verifica el tipo y el ambiente.';
                }
            }

            $equipo = [
                'serial_pc' => $serial,
                'id_tipo_pc' => $idTipo,
                'marca_pc' => $marca,
                'model_pc' => $modelo,
                'id_ambiente' => $idAmbiente,
                'estado_pc' => $estado,
            ];

            require __DIR__ . '/../vistas/equipos/editar.php';
            return;
        }

        require __DIR__ . '/../vistas/equipos/editar.php';
    }

    public function eliminar()
    {
        $serial = trim($_GET['serial'] ?? '');

        if ($serial !== '') {
            try {
                $this->model->eliminar($serial);
                header('Location: index.php?action=equipos_index&ok=4');
                exit;
            } catch (PDOException $e) {
                header('Location: index.php?action=equipos_index&ok=0');
                exit;
            }
        }

        header('Location: index.php?action=equipos_index');
        exit;
    }

    private function validarEquipo(
        string $serial,
        $idTipo,
        string $marca,
        string $modelo,
        $idAmbiente,
        string $estado,
        bool $estadoBloqueado = false
    ): ?string {
        if ($serial === '' || $marca === '' || $modelo === '') {
            return 'El serial, la marca y el modelo son obligatorios.';
        }

        if ($idTipo === false || $idTipo === null || $idAmbiente === false || $idAmbiente === null) {
            return 'Selecciona un tipo de equipo y un ambiente válidos.';
        }

        $estadosValidos = $estadoBloqueado ? self::ESTADOS : self::ESTADOS_MANUALES;

        if (!in_array($estado, $estadosValidos, true)) {
            return 'El estado del equipo no es válido.';
        }

        return null;
    }
}
