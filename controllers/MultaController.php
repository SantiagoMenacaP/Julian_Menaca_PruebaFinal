<?php

class MultaController
{
    private Multa $model;
    private Usuario $usuarios;

    public function __construct(Multa $model, Usuario $usuarios)
    {
        $this->model = $model;
        $this->usuarios = $usuarios;
    }

    public function index()
    {
        $documento = filter_input(INPUT_GET, 'documento', FILTER_VALIDATE_INT);
        $documento = ($documento === false || $documento === null) ? null : (int) $documento;

        $usuario = null;
        $total = 0.0;

        if ($documento !== null) {
            $usuario = $this->usuarios->obtenerPorDocumento($documento);

            if (!$usuario) {
                header('Location: index.php?action=usuarios_index');
                exit;
            }

            $multas = $this->model->listarPorUsuario($documento);
            $total = $this->model->totalPorUsuario($documento);
        } else {
            $multas = $this->model->listar();

            foreach ($multas as $multa) {
                $total += (float) $multa['total_multa'];
            }
        }

        require __DIR__ . '/../vistas/multas/index.php';
    }
}
