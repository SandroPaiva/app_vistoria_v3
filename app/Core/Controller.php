<?php

namespace app\Core;

use app\Models\Usuario;
use app\Models\PerfilAcesso;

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

        // Sincroniza permissões do perfil em tempo real (alterações de perfil valem no próximo clique)
        if (!PerfilAcesso::loadSessionPermissions($activeUser)) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['login_error'] = 'O perfil de acesso vinculado à sua conta está inativo. Contate o administrador.';
            $this->redirect('/login');
        }

        $_SESSION['user_name'] = $activeUser['nome_completo'];
    }

    protected function requirePermission(string $permission): void {
        if (!PerfilAcesso::can($permission)) {
            $this->denyAccess();
        }
    }

    protected function requireAnyPermission(array $permissions): void {
        if (!PerfilAcesso::canAny($permissions)) {
            $this->denyAccess();
        }
    }

    protected function hasPermission($allowedProfiles) {
        if (!empty($_SESSION['user_is_admin_master'])) {
            return;
        }
        if (!isset($_SESSION['user_profile']) || !in_array($_SESSION['user_profile'], $allowedProfiles, true)) {
            $this->denyAccess();
        }
    }

    private function denyAccess(): void {
        $_SESSION['flash_error'] = 'Você não tem permissão para acessar esta funcionalidade.';
        $currentUri = $_SERVER['REQUEST_URI'] ?? '';
        if (PerfilAcesso::can('dashboard.ver') && strpos($currentUri, '/dashboard') === false) {
            $this->redirect('/dashboard');
        }
        if (strpos($currentUri, '/perfil') === false) {
            $this->redirect('/perfil');
        }
        http_response_code(403);
        die("Acesso Negado.");
    }
}
