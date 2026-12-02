<?php

class AuthController
{
    private Usuario $model;

    public function __construct(Usuario $model)
    {
        $this->model = $model;
    }

    public function login()
    {
        if (isset($_SESSION['usuario_id'])) {
            header('Location: index.php?action=menu');
            exit;
        }

        require __DIR__ . '/../vistas/auth/login.php';
    }

    public function loginPost()
    {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Credenciales incorrectas.';
            require __DIR__ . '/../vistas/auth/login.php';
            return;
        }

        $usuario = $this->model->buscarPorEmail($email);

        $credencialesValidas = $usuario
            && password_verify($password, $usuario['hash_contrasena'])
            && $usuario['rol'] === 'aprendiz'
            && $usuario['estado_apre'] === 'activo';

        if (!$credencialesValidas) {
            $error = 'Credenciales incorrectas.';
            require __DIR__ . '/../vistas/auth/login.php';
            return;
        }

        session_regenerate_id(true);

        $_SESSION['usuario_id'] = (int) $usuario['documento'];
        $_SESSION['documento'] = (int) $usuario['documento'];
        $_SESSION['usuario_nombre'] = $usuario['nombres_aprendiz'];
        $_SESSION['rol'] = $usuario['rol'];

        header('Location: index.php?action=menu');
        exit;
    }

    public function logout()
    {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?action=login');
        exit;
    }
}
