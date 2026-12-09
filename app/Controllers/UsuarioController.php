<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\Usuario;
use app\Models\FaixaHora;
use PDOException;

class UsuarioController extends Controller {
    private const ALLOWED_PROFILES = ['Administrador', 'Gerente', 'Supervisor', 'Técnico'];
    private const MANAGER_RESTRICTED_PROFILES = ['Administrador', 'Gerente'];

    public function index() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente']);

        $userProfile = $_SESSION['user_profile'] ?? null;
        $usuarios = Usuario::all($userProfile);

        $data = [
            'pageTitle' => 'Gerenciamento de Usuários',
            'usuarios' => $usuarios
        ];

        $this->view('layout/header', $data);
        $this->view('usuarios/index', $data);
        $this->view('layout/footer');
    }

    public function create() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente']);

        $faixasHoras = FaixaHora::allActive();

        $data = [
            'pageTitle' => 'Novo Usuário',
            'faixasHoras' => $faixasHoras
        ];
        $this->view('layout/header', $data);
        $this->view('usuarios/novo', $data);
        $this->view('layout/footer');
    }

    public function store() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nome = trim($_POST['nome_completo'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $senha = $_POST['senha'] ?? '';
            $perfil = $_POST['perfil_acesso'] ?? '';

            if ($nome === '' || $email === '' || $login === '' || $senha === '' || !in_array($perfil, self::ALLOWED_PROFILES, true)) {
                $_SESSION['flash_error'] = 'Preencha todos os campos obrigatórios corretamente.';
                $this->redirect('/usuarios/novo');
            }

            // Gerente só pode cadastrar Supervisor e Técnico
            if ($_SESSION['user_profile'] === 'Gerente' && in_array($perfil, self::MANAGER_RESTRICTED_PROFILES, true)) {
                $_SESSION['flash_error'] = 'Permissão negada para cadastrar este perfil de acesso.';
                $this->redirect('/usuarios');
            }

            $faixaHorasId = null;
            if ($perfil === 'Técnico') {
                $faixaHorasId = !empty($_POST['faixa_horas_id']) ? (int)$_POST['faixa_horas_id'] : null;
                $faixasAtivas = FaixaHora::allActive();
                if (!empty($faixasAtivas) && !$faixaHorasId) {
                    $_SESSION['flash_error'] = 'Selecione uma faixa de horas para o usuário com perfil Técnico.';
                    $this->redirect('/usuarios/novo');
                }
                if ($faixaHorasId !== null) {
                    $faixa = FaixaHora::findById($faixaHorasId);
                    if (!$faixa || (int)$faixa['ativo'] !== 1) {
                        $_SESSION['flash_error'] = 'A faixa de horas selecionada não existe ou está inativa.';
                        $this->redirect('/usuarios/novo');
                    }
                }
            }

            $senha_hash = password_hash($senha, PASSWORD_BCRYPT);

            try {
                Usuario::create([
                    'nome_completo' => $nome,
                    'email' => $email,
                    'login' => $login,
                    'senha_hash' => $senha_hash,
                    'perfil_acesso' => $perfil,
                    'faixa_horas_id' => $faixaHorasId,
                    'ativo' => isset($_POST['ativo']) ? (int)$_POST['ativo'] : 1
                ]);
                $_SESSION['flash_success'] = 'Usuário cadastrado com sucesso!';
                $this->redirect('/usuarios');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $_SESSION['flash_error'] = 'Já existe um usuário cadastrado com este e-mail ou login.';
                } else {
                    error_log('[UsuarioController::store] ' . $e->getMessage());
                    $_SESSION['flash_error'] = 'Erro ao cadastrar usuário. Tente novamente.';
                }
                $this->redirect('/usuarios/novo');
            }
        }
    }

    public function edit($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente']);

        $usuario = Usuario::findById((int)$id, false);

        if (!$usuario) {
            $_SESSION['flash_error'] = 'Usuário não encontrado.';
            $this->redirect('/usuarios');
        }

        // Gerente só pode editar Supervisor e Técnico
        if ($_SESSION['user_profile'] === 'Gerente' && in_array($usuario['perfil_acesso'], self::MANAGER_RESTRICTED_PROFILES, true)) {
            $_SESSION['flash_error'] = 'Permissão negada para editar este usuário.';
            $this->redirect('/usuarios');
        }

        $faixasHoras = FaixaHora::allActive();
        if (!empty($usuario['faixa_horas_id'])) {
            $jaNaLista = false;
            foreach ($faixasHoras as $f) {
                if ((int)$f['id'] === (int)$usuario['faixa_horas_id']) {
                    $jaNaLista = true;
                    break;
                }
            }
            if (!$jaNaLista) {
                $faixaAtual = FaixaHora::findById((int)$usuario['faixa_horas_id']);
                if ($faixaAtual) {
                    $faixasHoras[] = $faixaAtual;
                }
            }
        }

        $data = [
            'pageTitle' => 'Editar Usuário',
            'usuario' => $usuario,
            'faixasHoras' => $faixasHoras
        ];

        $this->view('layout/header', $data);
        $this->view('usuarios/editar', $data);
        $this->view('layout/footer');
    }

    public function update() {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $nome = trim($_POST['nome_completo'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $perfil = $_POST['perfil_acesso'] ?? '';

            $usuarioAtual = Usuario::findById($id, false);
            if (!$usuarioAtual) {
                $_SESSION['flash_error'] = 'Usuário não encontrado.';
                $this->redirect('/usuarios');
            }

            if ($nome === '' || $email === '' || $login === '' || !in_array($perfil, self::ALLOWED_PROFILES, true)) {
                $_SESSION['flash_error'] = 'Preencha todos os campos obrigatórios corretamente.';
                $this->redirect('/usuarios/editar/' . $id);
            }

            // Gerente não pode alterar usuários que já são Admin/Gerente nem promover ninguém a esses perfis
            if (
                $_SESSION['user_profile'] === 'Gerente'
                && (
                    in_array($usuarioAtual['perfil_acesso'], self::MANAGER_RESTRICTED_PROFILES, true)
                    || in_array($perfil, self::MANAGER_RESTRICTED_PROFILES, true)
                )
            ) {
                $_SESSION['flash_error'] = 'Permissão negada para alterar este usuário ou atribuir este perfil.';
                $this->redirect('/usuarios');
            }

            if ($id === (int)$_SESSION['user_id'] && isset($_POST['ativo']) && (int)$_POST['ativo'] === 0) {
                $_SESSION['flash_error'] = 'Você não pode desativar o seu próprio usuário.';
                $this->redirect('/usuarios/editar/' . $id);
            }

            $faixaHorasId = null;
            if ($perfil === 'Técnico') {
                $faixaHorasId = !empty($_POST['faixa_horas_id']) ? (int)$_POST['faixa_horas_id'] : null;
                $faixasAtivas = FaixaHora::allActive();
                if (!empty($faixasAtivas) && !$faixaHorasId) {
                    $_SESSION['flash_error'] = 'Selecione uma faixa de horas para o usuário com perfil Técnico.';
                    $this->redirect('/usuarios/editar/' . $id);
                }
                if ($faixaHorasId !== null) {
                    $faixa = FaixaHora::findById($faixaHorasId);
                    if (!$faixa) {
                        $_SESSION['flash_error'] = 'A faixa de horas selecionada não existe.';
                        $this->redirect('/usuarios/editar/' . $id);
                    }
                }
            }

            $updateData = [
                'nome_completo' => $nome,
                'email' => $email,
                'login' => $login,
                'perfil_acesso' => $perfil,
                'faixa_horas_id' => $faixaHorasId
            ];

            if (isset($_POST['ativo'])) {
                $updateData['ativo'] = (int)$_POST['ativo'];
            }

            if (!empty($_POST['senha'])) {
                $updateData['senha_hash'] = password_hash($_POST['senha'], PASSWORD_BCRYPT);
            }

            try {
                Usuario::update($id, $updateData);
                $_SESSION['flash_success'] = 'Usuário atualizado com sucesso!';
                $this->redirect('/usuarios');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $_SESSION['flash_error'] = 'Já existe outro usuário utilizando este e-mail ou login.';
                } else {
                    error_log('[UsuarioController::update] ' . $e->getMessage());
                    $_SESSION['flash_error'] = 'Erro ao atualizar usuário. Tente novamente.';
                }
                $this->redirect('/usuarios/editar/' . $id);
            }
        }
    }

    public function deactivate($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente']);

        $id = (int)$id;
        if ((int)$_SESSION['user_id'] === $id) {
            $_SESSION['flash_error'] = 'Você não pode desativar o seu próprio usuário.';
            $this->redirect('/usuarios');
        }

        $usuario = Usuario::findById($id, false);

        if ($usuario) {
            if ($_SESSION['user_profile'] === 'Gerente' && in_array($usuario['perfil_acesso'], self::MANAGER_RESTRICTED_PROFILES, true)) {
                $_SESSION['flash_error'] = 'Permissão negada para desativar este usuário.';
                $this->redirect('/usuarios');
            }

            Usuario::deactivate($id);
            $_SESSION['flash_success'] = 'Usuário desativado com sucesso.';
        }

        $this->redirect('/usuarios');
    }

    public function activate($id) {
        $this->requireLogin();
        $this->hasPermission(['Administrador', 'Gerente']);

        $id = (int)$id;
        $usuario = Usuario::findById($id, false);

        if ($usuario) {
            if ($_SESSION['user_profile'] === 'Gerente' && in_array($usuario['perfil_acesso'], self::MANAGER_RESTRICTED_PROFILES, true)) {
                $_SESSION['flash_error'] = 'Permissão negada para reativar este usuário.';
                $this->redirect('/usuarios');
            }

            Usuario::activate($id);
            $_SESSION['flash_success'] = 'Usuário reativado com sucesso.';
        }

        $this->redirect('/usuarios');
    }
}
