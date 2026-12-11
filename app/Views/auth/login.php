<?php
$empresa = \app\Models\EmpresaConfig::get();
$mostrarLogo = empty($empresa['ignorar_logo']);
$mostrarNome = empty($empresa['ignorar_nome']);
$logoUrl = !empty($empresa['logo_path']) ? (BASE_URL . $empresa['logo_path']) : null;
$nomeEmpresa = trim((string)($empresa['nome_empresa'] ?? ''));
$tituloPagina = $nomeEmpresa !== '' && $mostrarNome ? ($nomeEmpresa . ' - Login') : 'Login - Sistema de Vistoria';

$mostrarEndereco = empty($empresa['ignorar_endereco']) && (!empty(trim((string)($empresa['endereco'] ?? ''))) || !empty(trim((string)($empresa['google_maps_url'] ?? ''))));
$enderecoTexto = trim((string)($empresa['endereco'] ?? ''));
$mapsHref = \app\Models\EmpresaConfig::getGoogleMapsHref($empresa);

$mostrarCnpj = empty($empresa['ignorar_cnpj']) && !empty(trim((string)($empresa['cnpj'] ?? '')));
$cnpjTexto = trim((string)($empresa['cnpj'] ?? ''));

$redesSociais = \app\Models\EmpresaConfig::getRedesSociaisAtivas($empresa);
$temRodape = $mostrarEndereco || $mostrarCnpj || !empty($redesSociais);

$imagensBg = empty($empresa['ignorar_bg_login']) ? ($empresa['imagens_login'] ?? []) : [];
$intervaloSeg = (int)($empresa['login_bg_intervalo'] ?? 10);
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
    <link rel="icon" href="<?= htmlspecialchars($logoUrl ?: (BASE_URL . '/assets/icons/app-icon.svg')) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($logoUrl ?: (BASE_URL . '/assets/icons/app-icon.svg')) ?>">
    <title><?= htmlspecialchars($tituloPagina) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= @filemtime(BASE_PATH . '/public/assets/css/style.css') ?: '3' ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body.login-page {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            min-height: 100vh;
            min-height: 100dvh;
            padding: 24px 16px 0 16px;
            overflow-x: hidden;
        }

        .login-bg-slideshow {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .login-bg-slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            opacity: 0;
            transition: opacity 1.2s ease-in-out;
            will-change: opacity;
        }

        .login-bg-slide.active {
            opacity: 1;
        }

        .login-bg-overlay {
            position: fixed;
            inset: 0;
            z-index: 1;
            background: linear-gradient(135deg, rgba(1, 51, 32, 0.62) 0%, rgba(3, 90, 56, 0.52) 100%);
            pointer-events: none;
        }

        .login-main-wrapper {
            position: relative;
            z-index: 2;
            width: 100%;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px 0 28px 0;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.94);
        }

        .login-logo-box {
            margin-bottom: 12px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-logo-box img {
            max-height: 82px;
            max-width: 240px;
            object-fit: contain;
            display: block;
        }

        .login-logo-placeholder {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 22px;
            border: 2px dashed rgba(3, 90, 56, 0.35);
            border-radius: 12px;
            background: rgba(3, 90, 56, 0.05);
            color: #035A38;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .login-logo h1 {
            font-size: 24px;
            line-height: 1.25;
            margin-bottom: 4px;
            word-break: break-word;
        }

        .login-footer {
            position: relative;
            z-index: 2;
            width: calc(100% + 32px);
            margin: 0 -16px;
            background: rgba(1, 51, 32, 0.88);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-top: 1px solid rgba(255, 255, 255, 0.14);
            color: rgba(255, 255, 255, 0.92);
            padding: 14px 24px;
        }

        .login-footer-inner {
            max-width: 1140px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px 24px;
            font-size: 12px;
        }

        .login-footer-info {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px 22px;
        }

        .login-footer-link {
            color: #FFFFFF;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: opacity 0.2s ease, color 0.2s ease;
        }

        .login-footer-link:hover {
            color: #61CE70;
            text-decoration: underline;
        }

        .login-footer-socials {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .social-icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .social-icon-btn:hover {
            background: #61CE70;
            border-color: #61CE70;
            color: #FFFFFF;
            transform: translateY(-2px);
        }

        @media (max-width: 640px) {
            .login-card {
                padding: 26px 20px;
            }
            .login-logo h1 {
                font-size: 20px;
            }
            .login-footer-inner {
                flex-direction: column;
                text-align: center;
                justify-content: center;
            }
            .login-footer-info {
                justify-content: center;
            }
        }
    </style>
</head>
<body class="login-page">
    <?php if (!empty($imagensBg)): ?>
        <div class="login-bg-slideshow" id="loginBgSlideshow" data-interval="<?= $intervaloSeg ?>">
            <?php foreach ($imagensBg as $idx => $img): ?>
                <div class="login-bg-slide <?= $idx === 0 ? 'active' : '' ?>"
                     style="background-image: url('<?= htmlspecialchars(BASE_URL . $img['caminho_arquivo']) ?>');"></div>
            <?php endforeach; ?>
        </div>
        <div class="login-bg-overlay"></div>
    <?php endif; ?>

    <div class="login-main-wrapper">
        <div class="login-card">
            <div class="login-logo">
                <?php if ($mostrarLogo): ?>
                    <div class="login-logo-box">
                        <?php if ($logoUrl): ?>
                            <img src="<?= htmlspecialchars($logoUrl) ?>" alt="<?= htmlspecialchars($nomeEmpresa !== '' ? $nomeEmpresa : 'Logo da Empresa') ?>">
                        <?php else: ?>
                            <div class="login-logo-placeholder">
                                <i class="fa-regular fa-image"></i> Sua Logo Aqui
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($mostrarNome): ?>
                    <h1><?= htmlspecialchars($nomeEmpresa !== '' ? $nomeEmpresa : 'Nome da sua Empresa aqui') ?></h1>
                <?php endif; ?>

                <p>Sistema de Vistoria Operacional</p>
            </div>

            <?php if (isset($error)): ?>
                <div style="background: rgba(211, 47, 47, 0.1); color: var(--color-danger); padding: 12px; border-radius: var(--radius-sm); margin-bottom: 1.5rem; text-align: center; font-weight: 500; font-size: 13px;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/login" method="POST">
                <div class="form-group">
                    <label class="form-label" for="login">Login</label>
                    <input type="text" id="login" name="login" class="form-control" required autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label" for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1rem;">Entrar no Sistema</button>
            </form>
        </div>
    </div>

    <?php if ($temRodape): ?>
    <footer class="login-footer">
        <div class="login-footer-inner">
            <div class="login-footer-info">
                <?php if ($mostrarEndereco): ?>
                    <?php if ($mapsHref): ?>
                        <a href="<?= htmlspecialchars($mapsHref) ?>" target="_blank" rel="noopener noreferrer" class="login-footer-link" title="Abrir localização no Google Maps">
                            <i class="fa-solid fa-location-dot" style="color: #61CE70;"></i>
                            <span><?= htmlspecialchars($enderecoTexto !== '' ? $enderecoTexto : 'Ver localização no Google Maps') ?></span>
                        </a>
                    <?php else: ?>
                        <span class="login-footer-link">
                            <i class="fa-solid fa-location-dot" style="color: #61CE70;"></i>
                            <span><?= htmlspecialchars($enderecoTexto) ?></span>
                        </span>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($mostrarCnpj): ?>
                    <span style="display: inline-flex; align-items: center; gap: 6px; opacity: 0.92;">
                        <i class="fa-solid fa-file-invoice" style="color: #61CE70;"></i>
                        <span>CNPJ: <?= htmlspecialchars($cnpjTexto) ?></span>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (!empty($redesSociais)): ?>
            <div class="login-footer-socials">
                <?php foreach ($redesSociais as $rede): ?>
                    <a href="<?= htmlspecialchars($rede['url']) ?>" target="_blank" rel="noopener noreferrer" class="social-icon-btn" title="<?= htmlspecialchars($rede['label']) ?>" aria-label="<?= htmlspecialchars($rede['label']) ?>">
                        <i class="<?= htmlspecialchars($rede['icon']) ?>"></i>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </footer>
    <?php endif; ?>

    <?php if (count($imagensBg) > 1): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('loginBgSlideshow');
        if (!container) return;
        const slides = Array.from(container.querySelectorAll('.login-bg-slide'));
        if (slides.length <= 1) return;

        const intervaloMs = (parseInt(container.dataset.interval, 10) || 10) * 1000;
        let currentIndex = 0;

        setInterval(function() {
            slides[currentIndex].classList.remove('active');
            currentIndex = (currentIndex + 1) % slides.length;
            slides[currentIndex].classList.add('active');
        }, intervaloMs);
    });
    </script>
    <?php endif; ?>
</body>
</html>
