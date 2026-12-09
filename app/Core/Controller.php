<?php

namespace app\Core;

use app\Models\Usuario;

class Controller {
    protected function view($view, $data = []) {
        extract($data);
        $viewFile = APP_PATH . '/Views/' . $view . '.php';

        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            http_response_code(500);
            die("View does not exist: " . htmlspecialchars($viewFile));
        }
    }

    protected function redirect($url) {
        header('Location: ' . BASE_URL . $url);
        exit;
    }

    protected function requireLogin() {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        // Garante que usuários desativados percam acesso imediatamente
        $activeUser = Usuario::findById((int)$_SESSION['user_id'], true);
        if (!$activeUser) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['login_error'] = 'Sua conta está inativa ou não foi encontrada. Contate o administrador.';
            $this->redirect('/login');
        }

        // Mantém perfil sincronizado com o banco
        $_SESSION['user_profile'] = $activeUser['perfil_acesso'];
        $_SESSION['user_name'] = $activeUser['nome_completo'];
    }

    protected function hasPermission($allowedProfiles) {
        if (!isset($_SESSION['user_profile']) || !in_array($_SESSION['user_profile'], $allowedProfiles, true)) {
            http_response_code(403);
            die("Acesso Negado.");
        }
    }
}
