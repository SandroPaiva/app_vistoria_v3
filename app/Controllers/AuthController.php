<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\Usuario;
use app\Models\PerfilAcesso;

class AuthController extends Controller {
    public function login() {
        if (isset($_SESSION['user_id'])) {
            $this->redirect('/dashboard');
        }

        $data = [];
        if (!empty($_SESSION['login_error'])) {
            $data['error'] = $_SESSION['login_error'];
            unset($_SESSION['login_error']);
        }

        $this->view('auth/login', $data);
    }

    public function authenticate() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim($_POST['login'] ?? '');
            $senha = $_POST['senha'] ?? '';

            $user = Usuario::findByLogin($login);

            if ($user && password_verify($senha, $user['senha_hash'])) {
                if ((int)$user['ativo'] !== 1) {
                    $this->view('auth/login', ['error' => 'Usuário inativo. Contate o administrador do sistema.']);
                    return;
                }

                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = $user['nome_completo'];

                if (!PerfilAcesso::loadSessionPermissions($user)) {
                    $_SESSION = [];
                    $this->view('auth/login', ['error' => 'O perfil de acesso deste usuário está inativo. Contate o administrador.']);
                    return;
                }

                if (PerfilAcesso::can('dashboard.ver')) {
                    $this->redirect('/dashboard');
                } elseif (PerfilAcesso::canAny(['servicos.ver_proprios', 'servicos.ver_todos'])) {
                    $this->redirect('/vistorias');
                } else {
                    $this->redirect('/perfil');
                }
            } else {
                $error = "Credenciais inválidas.";
                $this->view('auth/login', ['error' => $error]);
            }
        }
    }

    public function logout() {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        $this->redirect('/login');
    }
}
