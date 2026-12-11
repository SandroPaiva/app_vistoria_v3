<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\EmpresaConfig;

class EmpresaController extends Controller {
    public function index() {
        $this->requireLogin();
        $this->requirePermission('empresa.gerenciar');

        $empresa = EmpresaConfig::get();

        $data = [
            'pageTitle' => 'Configurações da Empresa',
            'empresa' => $empresa,
        ];

        $this->view('layout/header', $data);
        $this->view('empresa/index', $data);
        $this->view('layout/footer');
    }

    public function update() {
        $this->requireLogin();
        $this->requirePermission('empresa.gerenciar');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/empresa');
        }

        if (empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
            $_SESSION['flash_error'] = 'O envio excedeu o limite de tamanho permitido pelo servidor. Envie menos imagens por vez.';
            $this->redirect('/empresa');
        }

        $atual = EmpresaConfig::get();
        $uploadDir = BASE_PATH . '/public/assets/empresa/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $realUploadDir = realpath($uploadDir);
        $warnings = [];

        // 1. Tratar Logo (PNG)
        $logoPath = $atual['logo_path'] ?? null;

        if (!empty($_POST['remover_logo']) && $_POST['remover_logo'] === '1') {
            $this->deleteFileSafely($logoPath, $realUploadDir);
            $logoPath = null;
        }

        $logoBase64 = trim((string)($_POST['logo_base64'] ?? ''));
        if ($logoBase64 !== '') {
            if (!preg_match('/^data:image\/png;base64,/i', $logoBase64)) {
                $warnings[] = 'A logo foi ignorada: apenas imagens no formato PNG são permitidas.';
            } else {
                $parts = explode(',', $logoBase64, 2);
                $pngData = count($parts) === 2 ? base64_decode($parts[1], true) : false;
                $info = ($pngData !== false && strlen($pngData) > 0 && strlen($pngData) <= 2 * 1024 * 1024)
                    ? @getimagesizefromstring($pngData)
                    : false;

                if ($info === false || $info[2] !== IMAGETYPE_PNG) {
                    $warnings[] = 'A logo enviada não é um arquivo PNG válido (ou excede 2MB).';
                } else {
                    $fileName = 'logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.png';
                    $destPath = $uploadDir . $fileName;
                    if (file_put_contents($destPath, $pngData) !== false) {
                        @chmod($destPath, 0644);
                        $this->deleteFileSafely($logoPath, $realUploadDir);
                        $logoPath = '/assets/empresa/' . $fileName;
                    }
                }
            }
        }

        // 2. Remover imagens de fundo marcadas para exclusão
        $removeBgIds = $_POST['remove_bg_ids'] ?? [];
        if (is_array($removeBgIds)) {
            foreach ($removeBgIds as $rawId) {
                $bgId = (int)$rawId;
                if ($bgId <= 0) continue;
                $img = EmpresaConfig::findLoginImagemById($bgId);
                if ($img) {
                    EmpresaConfig::deleteLoginImagem($bgId);
                    $this->deleteFileSafely($img['caminho_arquivo'], $realUploadDir);
                }
            }
        }

        // 3. Salvar novas imagens de fundo da tela de login (máximo 5, obrigatoriamente 1920x1080 JPG otimizado)
        $bgBase64List = $_POST['bg_base64'] ?? [];
        if (is_array($bgBase64List) && !empty($bgBase64List)) {
            $qtdAtual = EmpresaConfig::countLoginImagens();
            foreach ($bgBase64List as $idx => $rawBg) {
                if ($qtdAtual >= EmpresaConfig::MAX_LOGIN_IMAGENS) {
                    $warnings[] = 'Limite máximo de 5 imagens de fundo atingido; imagens excedentes não foram adicionadas.';
                    break;
                }
                if (!is_string($rawBg) || !preg_match('/^data:image\/jpe?g;base64,/i', $rawBg)) {
                    $warnings[] = 'Imagem de fundo #' . ($idx + 1) . ' rejeitada: formato obrigatório é JPG.';
                    continue;
                }

                $parts = explode(',', $rawBg, 2);
                $jpgData = count($parts) === 2 ? base64_decode($parts[1], true) : false;
                if ($jpgData === false || strlen($jpgData) === 0 || strlen($jpgData) > 1500 * 1024) {
                    $warnings[] = 'Imagem de fundo #' . ($idx + 1) . ' rejeitada: tamanho otimizado inválido ou excede 1.5MB.';
                    continue;
                }

                $info = @getimagesizefromstring($jpgData);
                if ($info === false || $info[2] !== IMAGETYPE_JPEG) {
                    $warnings[] = 'Imagem de fundo #' . ($idx + 1) . ' rejeitada: o arquivo não é um JPG válido.';
                    continue;
                }

                if ((int)$info[0] !== 1920 || (int)$info[1] !== 1080) {
                    $warnings[] = "Imagem de fundo #" . ($idx + 1) . " rejeitada: resolução {$info[0]}x{$info[1]} (obrigatório 1920x1080).";
                    continue;
                }

                $fileName = 'login_bg_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
                $destPath = $uploadDir . $fileName;

                $saved = false;
                // Se GD estiver disponível no servidor, re-codifica como JPEG progressivo otimizado
                if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
                    $im = @imagecreatefromstring($jpgData);
                    if ($im !== false) {
                        imageinterlace($im, true);
                        $saved = imagejpeg($im, $destPath, 75);
                        imagedestroy($im);
                    }
                }
                if (!$saved) {
                    $saved = (file_put_contents($destPath, $jpgData) !== false);
                }

                if ($saved) {
                    @chmod($destPath, 0644);
                    EmpresaConfig::addLoginImagem('/assets/empresa/' . $fileName);
                    $qtdAtual++;
                }
            }
        }

        // 4. Salvar dados cadastrais, redes sociais, intervalo e flags "Ignorar"
        $intervalo = in_array((int)($_POST['login_bg_intervalo'] ?? 10), EmpresaConfig::INTERVALOS_PERMITIDOS, true)
            ? (int)$_POST['login_bg_intervalo']
            : 10;

        EmpresaConfig::save([
            'nome_empresa'      => trim((string)($_POST['nome_empresa'] ?? '')),
            'ignorar_nome'      => !empty($_POST['ignorar_nome']) ? 1 : 0,
            'logo_path'         => $logoPath,
            'ignorar_logo'      => !empty($_POST['ignorar_logo']) ? 1 : 0,
            'cnpj'              => trim((string)($_POST['cnpj'] ?? '')),
            'ignorar_cnpj'      => !empty($_POST['ignorar_cnpj']) ? 1 : 0,
            'endereco'          => trim((string)($_POST['endereco'] ?? '')),
            'google_maps_url'   => trim((string)($_POST['google_maps_url'] ?? '')),
            'ignorar_endereco'  => !empty($_POST['ignorar_endereco']) ? 1 : 0,
            'instagram_url'     => trim((string)($_POST['instagram_url'] ?? '')),
            'ignorar_instagram' => !empty($_POST['ignorar_instagram']) ? 1 : 0,
            'facebook_url'      => trim((string)($_POST['facebook_url'] ?? '')),
            'ignorar_facebook'  => !empty($_POST['ignorar_facebook']) ? 1 : 0,
            'whatsapp_url'      => trim((string)($_POST['whatsapp_url'] ?? '')),
            'ignorar_whatsapp'  => !empty($_POST['ignorar_whatsapp']) ? 1 : 0,
            'linkedin_url'      => trim((string)($_POST['linkedin_url'] ?? '')),
            'ignorar_linkedin'  => !empty($_POST['ignorar_linkedin']) ? 1 : 0,
            'youtube_url'       => trim((string)($_POST['youtube_url'] ?? '')),
            'ignorar_youtube'   => !empty($_POST['ignorar_youtube']) ? 1 : 0,
            'site_url'          => trim((string)($_POST['site_url'] ?? '')),
            'ignorar_site'      => !empty($_POST['ignorar_site']) ? 1 : 0,
            'login_bg_intervalo'=> $intervalo,
            'ignorar_bg_login'  => !empty($_POST['ignorar_bg_login']) ? 1 : 0,
        ]);

        if (!empty($warnings)) {
            $_SESSION['flash_error'] = 'Configurações salvas com avisos: ' . implode(' ', $warnings);
        } else {
            $_SESSION['flash_success'] = 'Configurações da empresa salvas com sucesso!';
        }

        $this->redirect('/empresa');
    }

    public function manifest() {
        $empresa = EmpresaConfig::get();
        $nome = EmpresaConfig::getNomeSistema($empresa);
        $shortName = function_exists('mb_substr') ? mb_substr($nome, 0, 24, 'UTF-8') : substr($nome, 0, 24);

        $icons = [];
        if (empty($empresa['ignorar_logo']) && !empty($empresa['logo_path'])) {
            $icons[] = [
                'src' => BASE_URL . $empresa['logo_path'],
                'sizes' => 'any',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
        }
        $icons[] = [
            'src' => BASE_URL . '/assets/icons/app-icon.svg',
            'sizes' => 'any',
            'type' => 'image/svg+xml',
            'purpose' => 'any maskable',
        ];

        $payload = [
            'name' => $nome,
            'short_name' => $shortName,
            'start_url' => BASE_URL . '/dashboard',
            'scope' => BASE_URL . '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'theme_color' => '#035A38',
            'background_color' => '#013320',
            'icons' => $icons,
        ];

        header('Content-Type: application/manifest+json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function deleteFileSafely(?string $relativePath, ?string $realUploadDir): void {
        if (!$relativePath || !$realUploadDir) {
            return;
        }
        $diskPath = BASE_PATH . '/public' . $relativePath;
        $realDiskPath = realpath($diskPath);
        if ($realDiskPath && strpos($realDiskPath, $realUploadDir . DIRECTORY_SEPARATOR) === 0 && is_file($realDiskPath)) {
            @unlink($realDiskPath);
        }
    }
}
