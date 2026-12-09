<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\Usuario;
use app\Models\FaixaHora;
use app\Models\PerfilAcesso;
use PDOException;

class UsuarioController extends Controller {
    public function index() {
        $this->requireLogin();
        $this->requirePermission('usuarios.ver');

        $canManageAdmin = PerfilAcesso::can('usuarios.gerenciar_admin');
        $usuarios = Usuario::all($canManageAdmin);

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
        $this->requirePermission('usuarios.criar');

        $canManageAdmin = PerfilAcesso::can('usuarios.gerenciar_admin');
        $perfisAcesso = PerfilAcesso::allActive($canManageAdmin);
        $faixasHoras = FaixaHora::allActive();

        $data = [
            'pageTitle' => 'Novo Usuário',
            'perfisAcesso' => $perfisAcesso,
            'faixasHoras' => $faixasHoras
        ];
        $this->view('layout/header', $data);
        $this->view('usuarios/novo', $data);
        $this->view('layout/footer');
    }

    public function store() {
        $this->requireLogin();
        $this->requirePermission('usuarios.criar');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nome = trim($_POST['nome_completo'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $senha = $_POST['senha'] ?? '';
            $perfilId = (int)($_POST['perfil_id'] ?? 0);

            $perfil = $perfilId > 0 ? PerfilAcesso::findById($perfilId) : null;

            if ($nome === '' || $email === '' || $login === '' || $senha === '' || !$perfil || (int)$perfil['ativo'] !== 1) {
                $_SESSION['flash_error'] = 'Preencha todos os campos obrigatórios e selecione um perfil de acesso ativo.';
                $this->redirect('/usuarios/novo');
            }

            if (!PerfilAcesso::can('usuarios.gerenciar_admin') && !empty($perfil['is_admin_profile'])) {
                $_SESSION['flash_error'] = 'Você não tem permissão para atribuir este perfil administrativo.';
                $this->redirect('/usuarios');
            }

            $faixaHorasId = null;
            if (!empty($perfil['is_tecnico'])) {
                $faixaHorasId = !empty($_POST['faixa_horas_id']) ? (int)$_POST['faixa_horas_id'] : null;
                $faixasAtivas = FaixaHora::allActive();
                if (!empty($faixasAtivas) && !$faixaHorasId) {
                    $_SESSION['flash_error'] = "Selecione uma faixa de horas para o perfil '{$perfil['nome']}' (atua como Técnico).";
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
                    'perfil_acesso' => $perfil['nome'],
                    'perfil_id' => (int)$perfil['id'],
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
        $this->requirePermission('usuarios.editar');

        $usuario = Usuario::findById((int)$id, false);
        if (!$usuario) {
            $_SESSION['flash_error'] = 'Usuário não encontrado.';
            $this->redirect('/usuarios');
        }

        $canManageAdmin = PerfilAcesso::can('usuarios.gerenciar_admin');
        $perfilAtualUsuario = !empty($usuario['perfil_id'])
            ? PerfilAcesso::findById((int)$usuario['perfil_id'])
            : PerfilAcesso::findByName((string)($usuario['perfil_acesso'] ?? ''));

        if (!$canManageAdmin && $perfilAtualUsuario && !empty($perfilAtualUsuario['is_admin_profile'])) {
            $_SESSION['flash_error'] = 'Você não tem permissão para editar este usuário administrativo.';
            $this->redirect('/usuarios');
        }

        $perfisAcesso = PerfilAcesso::allActive($canManageAdmin);
        if ($perfilAtualUsuario) {
            $jaNaLista = false;
            foreach ($perfisAcesso as $p) {
                if ((int)$p['id'] === (int)$perfilAtualUsuario['id']) {
                    $jaNaLista = true;
                    break;
                }
            }
            if (!$jaNaLista) {
                $perfisAcesso[] = $perfilAtualUsuario;
            }
        }

        $faixasHoras = FaixaHora::allActive();
        if (!empty($usuario['faixa_horas_id'])) {
            $jaNaListaF = false;
            foreach ($faixasHoras as $f) {
                if ((int)$f['id'] === (int)$usuario['faixa_horas_id']) {
                    $jaNaListaF = true;
                    break;
                }
            }
            if (!$jaNaListaF) {
                $faixaAtual = FaixaHora::findById((int)$usuario['faixa_horas_id']);
                if ($faixaAtual) {
                    $faixasHoras[] = $faixaAtual;
                }
            }
        }

        $data = [
            'pageTitle' => 'Editar Usuário',
            'usuario' => $usuario,
            'perfilAtualUsuario' => $perfilAtualUsuario,
            'perfisAcesso' => $perfisAcesso,
            'faixasHoras' => $faixasHoras
        ];

        $this->view('layout/header', $data);
        $this->view('usuarios/editar', $data);
        $this->view('layout/footer');
    }

    public function update() {
        $this->requireLogin();
        $this->requirePermission('usuarios.editar');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $nome = trim($_POST['nome_completo'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $perfilId = (int)($_POST['perfil_id'] ?? 0);

            $usuarioAtual = Usuario::findById($id, false);
            if (!$usuarioAtual) {
                $_SESSION['flash_error'] = 'Usuário não encontrado.';
                $this->redirect('/usuarios');
            }

            $perfilAtualUsuario = !empty($usuarioAtual['perfil_id'])
                ? PerfilAcesso::findById((int)$usuarioAtual['perfil_id'])
                : PerfilAcesso::findByName((string)($usuarioAtual['perfil_acesso'] ?? ''));

            $novoPerfil = $perfilId > 0 ? PerfilAcesso::findById($perfilId) : null;

            if ($nome === '' || $email === '' || $login === '' || !$novoPerfil) {
                $_SESSION['flash_error'] = 'Preencha todos os campos obrigatórios e selecione um perfil de acesso válido.';
                $this->redirect('/usuarios/editar/' . $id);
            }

            $canManageAdmin = PerfilAcesso::can('usuarios.gerenciar_admin');
            if (
                !$canManageAdmin
                && (
                    ($perfilAtualUsuario && !empty($perfilAtualUsuario['is_admin_profile']))
                    || !empty($novoPerfil['is_admin_profile'])
                )
            ) {
                $_SESSION['flash_error'] = 'Permissão negada para alterar este usuário ou atribuir este perfil administrativo.';
                $this->redirect('/usuarios');
            }

            if ($id === (int)$_SESSION['user_id'] && isset($_POST['ativo']) && (int)$_POST['ativo'] === 0) {
                $_SESSION['flash_error'] = 'Você não pode desativar o seu próprio usuário.';
                $this->redirect('/usuarios/editar/' . $id);
            }

            $faixaHorasId = null;
            if (!empty($novoPerfil['is_tecnico'])) {
                $faixaHorasId = !empty($_POST['faixa_horas_id']) ? (int)$_POST['faixa_horas_id'] : null;
                $faixasAtivas = FaixaHora::allActive();
                if (!empty($faixasAtivas) && !$faixaHorasId) {
                    $_SESSION['flash_error'] = "Selecione uma faixa de horas para o perfil '{$novoPerfil['nome']}' (atua como Técnico).";
                    $this->redirect('/usuarios/editar/' . $id);
                }
                if ($faixaHorasId !== null && !FaixaHora::findById($faixaHorasId)) {
                    $_SESSION['flash_error'] = 'A faixa de horas selecionada não existe.';
                    $this->redirect('/usuarios/editar/' . $id);
                }
            }

            $updateData = [
                'nome_completo' => $nome,
                'email' => $email,
                'login' => $login,
                'perfil_acesso' => $novoPerfil['nome'],
                'perfil_id' => (int)$novoPerfil['id'],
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
        $this->requirePermission('usuarios.status');

        $id = (int)$id;
        if ((int)$_SESSION['user_id'] === $id) {
            $_SESSION['flash_error'] = 'Você não pode desativar o seu próprio usuário.';
            $this->redirect('/usuarios');
        }

        $usuario = Usuario::findById($id, false);
        if ($usuario) {
            $perfilUsuario = !empty($usuario['perfil_id'])
                ? PerfilAcesso::findById((int)$usuario['perfil_id'])
                : PerfilAcesso::findByName((string)($usuario['perfil_acesso'] ?? ''));

            if (!PerfilAcesso::can('usuarios.gerenciar_admin') && $perfilUsuario && !empty($perfilUsuario['is_admin_profile'])) {
                $_SESSION['flash_error'] = 'Permissão negada para desativar este usuário administrativo.';
                $this->redirect('/usuarios');
            }

            Usuario::deactivate($id);
            $_SESSION['flash_success'] = 'Usuário desativado com sucesso.';
        }

        $this->redirect('/usuarios');
    }

    public function activate($id) {
        $this->requireLogin();
        $this->requirePermission('usuarios.status');

        $id = (int)$id;
        $usuario = Usuario::findById($id, false);
        if ($usuario) {
            $perfilUsuario = !empty($usuario['perfil_id'])
                ? PerfilAcesso::findById((int)$usuario['perfil_id'])
                : PerfilAcesso::findByName((string)($usuario['perfil_acesso'] ?? ''));

            if (!PerfilAcesso::can('usuarios.gerenciar_admin') && $perfilUsuario && !empty($perfilUsuario['is_admin_profile'])) {
                $_SESSION['flash_error'] = 'Permissão negada para reativar este usuário administrativo.';
                $this->redirect('/usuarios');
            }

            Usuario::activate($id);
            $_SESSION['flash_success'] = 'Usuário reativado com sucesso.';
        }

        $this->redirect('/usuarios');
    }
}
