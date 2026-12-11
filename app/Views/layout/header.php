<?php
$empresaCfg = \app\Models\EmpresaConfig::get();
$empresaNomeHeader = \app\Models\EmpresaConfig::getNomeSistema($empresaCfg);
$empresaLogoSidebar = (empty($empresaCfg['ignorar_logo']) && !empty($empresaCfg['logo_path']))
    ? (BASE_URL . $empresaCfg['logo_path'])
    : null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#035A38">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="<?= BASE_URL ?>/manifest.json">
    <link rel="icon" href="<?= htmlspecialchars($empresaLogoSidebar ?: (BASE_URL . '/assets/icons/app-icon.svg')) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($empresaLogoSidebar ?: (BASE_URL . '/assets/icons/app-icon.svg')) ?>">
    <title><?= htmlspecialchars($empresaNomeHeader) ?> - Sistema de Serviços</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= @filemtime(BASE_PATH . '/public/assets/css/style.css') ?: '3' ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="appSidebar">
            <button type="button" class="sidebar-close-btn" id="mobileMenuClose" aria-label="Fechar menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="sidebar-brand" style="flex-direction: column; gap: 6px;">
                <?php if ($empresaLogoSidebar): ?>
                    <img src="<?= htmlspecialchars($empresaLogoSidebar) ?>" alt="<?= htmlspecialchars($empresaNomeHeader) ?>" style="max-height: 44px; max-width: 180px; object-fit: contain;">
                <?php else: ?>
                    <i class="fa-solid fa-car-burst" style="font-size: 22px;"></i>
                <?php endif; ?>
                <?php if (empty($empresaCfg['ignorar_nome'])): ?>
                    <span style="font-size: 15px; line-height: 1.2;"><?= htmlspecialchars(!empty($empresaCfg['nome_empresa']) ? $empresaCfg['nome_empresa'] : 'Sistema de Vistoria') ?></span>
                <?php endif; ?>
            </div>
            <nav class="sidebar-nav">
                <?php if (\app\Models\PerfilAcesso::can('dashboard.ver')): ?>
                <a href="<?= BASE_URL ?>/dashboard" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/dashboard') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-pie"></i> Dashboard
                </a>
                <?php endif; ?>
                <?php if (\app\Models\PerfilAcesso::canAny(['servicos.ver_proprios', 'servicos.ver_todos'])): ?>
                <a href="<?= BASE_URL ?>/vistorias" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/vistorias') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-clipboard-list"></i> Serviços
                </a>
                <?php endif; ?>
                <?php if (\app\Models\PerfilAcesso::can('veiculos.ver')): ?>
                <a href="<?= BASE_URL ?>/veiculos" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/veiculos') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-car"></i> Veículos
                </a>
                <?php endif; ?>
                <?php if (\app\Models\PerfilAcesso::can('itens.ver')): ?>
                <a href="<?= BASE_URL ?>/itens" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/itens') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-tools"></i> Itens de Serviço
                </a>
                <?php endif; ?>
                <?php if (\app\Models\PerfilAcesso::can('faixas.ver')): ?>
                <a href="<?= BASE_URL ?>/faixas-horas" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/faixas-horas') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-clock"></i> Faixas de Horas
                </a>
                <?php endif; ?>
                <?php if (\app\Models\PerfilAcesso::can('usuarios.ver')): ?>
                <a href="<?= BASE_URL ?>/usuarios" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/usuarios') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-users"></i> Usuários
                </a>
                <?php endif; ?>
                <?php if (\app\Models\PerfilAcesso::can('perfis.gerenciar')): ?>
                <a href="<?= BASE_URL ?>/perfis" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/perfis') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-user-shield"></i> Perfis de Acesso
                </a>
                <?php endif; ?>
                <?php if (\app\Models\PerfilAcesso::can('empresa.gerenciar')): ?>
                <a href="<?= BASE_URL ?>/empresa" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/empresa') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-building"></i> Empresa
                </a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/logout" class="nav-link logout-link" style="margin-top: auto;">
                    <i class="fa-solid fa-sign-out-alt"></i> Sair
                </a>
            </nav>
        </aside>
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <div class="top-header-left">
                    <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Abrir menu" aria-expanded="false" aria-controls="appSidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h2 class="page-title"><?= isset($pageTitle) ? $pageTitle : 'Dashboard' ?></h2>
                </div>
                
                <!-- Menu Dropdown do Usuário Logado -->
                <div class="user-menu-container" id="userMenuContainer">
                    <button type="button" class="user-profile-trigger" id="userMenuTrigger" aria-expanded="false" aria-haspopup="true" title="Opções da Conta">
                        <i class="fa-solid fa-circle-user avatar-icon"></i>
                        <span class="user-display-name"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Usuário') ?></span>
                        <i class="fa-solid fa-chevron-down chevron-icon"></i>
                    </button>

                    <div class="user-dropdown-menu" id="userDropdownMenu">
                        <div class="dropdown-header">
                            <strong class="user-name"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Usuário') ?></strong>
                            <small class="user-role"><i class="fa-solid fa-id-badge"></i> <?= htmlspecialchars($_SESSION['user_profile'] ?? 'Operador') ?></small>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="<?= BASE_URL ?>/perfil" class="dropdown-item">
                            <i class="fa-solid fa-id-badge"></i>
                            <span>Ver Perfil</span>
                        </a>
                        <a href="<?= BASE_URL ?>/perfil/senha" class="dropdown-item">
                            <i class="fa-solid fa-key"></i>
                            <span>Trocar Senha</span>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="<?= BASE_URL ?>/logout" class="dropdown-item item-logout">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            <span>Sair</span>
                        </a>
                    </div>
                </div>
            </header>

            <!-- Alertas Globais (Flash Messages) -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="alert alert-success" style="background: rgba(46, 125, 50, 0.12); color: var(--color-success); padding: 12px 18px; border-radius: var(--radius-md); border-left: 4px solid var(--color-success); margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; font-size: 13px; font-weight: 500;">
                    <div><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_SESSION['flash_success']) ?></div>
                    <button type="button" onclick="this.parentElement.remove()" style="background: none; border: none; color: inherit; cursor: pointer; font-size: 16px;">&times;</button>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="alert alert-danger" style="background: rgba(211, 47, 47, 0.12); color: var(--color-danger); padding: 12px 18px; border-radius: var(--radius-md); border-left: 4px solid var(--color-danger); margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; font-size: 13px; font-weight: 500;">
                    <div><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($_SESSION['flash_error']) ?></div>
                    <button type="button" onclick="this.parentElement.remove()" style="background: none; border: none; color: inherit; cursor: pointer; font-size: 16px;">&times;</button>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const trigger = document.getElementById('userMenuTrigger');
    const menu = document.getElementById('userDropdownMenu');

    if (trigger && menu) {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = menu.classList.contains('show');
            if (isOpen) {
                menu.classList.remove('show');
                trigger.setAttribute('aria-expanded', 'false');
            } else {
                menu.classList.add('show');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });

        document.addEventListener('click', function(e) {
            if (!menu.contains(e.target) && !trigger.contains(e.target)) {
                menu.classList.remove('show');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && menu.classList.contains('show')) {
                menu.classList.remove('show');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Menu Gaveta (Drawer) Mobile
    const mobileToggle = document.getElementById('mobileMenuToggle');
    const mobileClose = document.getElementById('mobileMenuClose');
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        if (!sidebar || !backdrop) return;
        sidebar.classList.add('open');
        backdrop.classList.add('open');
        document.body.style.overflow = 'hidden';
        if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'true');
    }

    function closeSidebar() {
        if (!sidebar || !backdrop) return;
        sidebar.classList.remove('open');
        backdrop.classList.remove('open');
        document.body.style.overflow = '';
        if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'false');
    }

    if (mobileToggle) mobileToggle.addEventListener('click', openSidebar);
    if (mobileClose) mobileClose.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    if (sidebar) {
        sidebar.querySelectorAll('.nav-link').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    closeSidebar();
                }
            });
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('open')) {
            closeSidebar();
        }
    });

    window.addEventListener('resize', function() {
        if (window.innerWidth > 992 && sidebar && sidebar.classList.contains('open')) {
            closeSidebar();
        }
    });
});
</script>
