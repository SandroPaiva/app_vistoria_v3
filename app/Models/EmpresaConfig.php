<?php

namespace app\Models;

use app\Core\Model;

class EmpresaConfig extends Model {
    public const INTERVALOS_PERMITIDOS = [5, 10, 15];
    public const MAX_LOGIN_IMAGENS = 5;

    private static ?array $cache = null;

    public static function clearCache(): void {
        self::$cache = null;
    }

    public static function get(): array {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $db = self::getDb();
        $row = $db->query("SELECT * FROM empresa_config WHERE id = 1 LIMIT 1")->fetch();
        if (!$row) {
            $db->exec("INSERT IGNORE INTO empresa_config (id, login_bg_intervalo) VALUES (1, 10)");
            $row = $db->query("SELECT * FROM empresa_config WHERE id = 1 LIMIT 1")->fetch() ?: [];
        }

        $defaults = [
            'id' => 1,
            'nome_empresa' => null,
            'ignorar_nome' => 0,
            'logo_path' => null,
            'ignorar_logo' => 0,
            'cnpj' => null,
            'ignorar_cnpj' => 0,
            'endereco' => null,
            'google_maps_url' => null,
            'ignorar_endereco' => 0,
            'instagram_url' => null,
            'ignorar_instagram' => 0,
            'facebook_url' => null,
            'ignorar_facebook' => 0,
            'whatsapp_url' => null,
            'ignorar_whatsapp' => 0,
            'linkedin_url' => null,
            'ignorar_linkedin' => 0,
            'youtube_url' => null,
            'ignorar_youtube' => 0,
            'site_url' => null,
            'ignorar_site' => 0,
            'login_bg_intervalo' => 10,
            'ignorar_bg_login' => 0,
        ];

        $cfg = array_merge($defaults, $row);
        $cfg['login_bg_intervalo'] = in_array((int)$cfg['login_bg_intervalo'], self::INTERVALOS_PERMITIDOS, true)
            ? (int)$cfg['login_bg_intervalo']
            : 10;
        $cfg['imagens_login'] = self::getLoginImagens();

        self::$cache = $cfg;
        return $cfg;
    }

    public static function getNomeSistema(?array $cfg = null): string {
        $cfg = $cfg ?? self::get();
        if (empty($cfg['ignorar_nome']) && !empty(trim((string)($cfg['nome_empresa'] ?? '')))) {
            return trim((string)$cfg['nome_empresa']);
        }
        return 'Sistema de Vistoria';
    }

    public static function getGoogleMapsHref(array $cfg): ?string {
        if (!empty($cfg['ignorar_endereco'])) {
            return null;
        }
        $mapsUrl = trim((string)($cfg['google_maps_url'] ?? ''));
        if ($mapsUrl !== '') {
            return self::sanitizeUrl($mapsUrl);
        }
        $endereco = trim((string)($cfg['endereco'] ?? ''));
        if ($endereco !== '') {
            return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($endereco);
        }
        return null;
    }

    public static function getRedesSociaisAtivas(array $cfg): array {
        $definicoes = [
            ['key' => 'instagram', 'col' => 'instagram_url', 'ign' => 'ignorar_instagram', 'label' => 'Instagram', 'icon' => 'fa-brands fa-instagram', 'wa' => false],
            ['key' => 'facebook',  'col' => 'facebook_url',  'ign' => 'ignorar_facebook',  'label' => 'Facebook',  'icon' => 'fa-brands fa-facebook-f', 'wa' => false],
            ['key' => 'whatsapp',  'col' => 'whatsapp_url',  'ign' => 'ignorar_whatsapp',  'label' => 'WhatsApp',  'icon' => 'fa-brands fa-whatsapp',   'wa' => true],
            ['key' => 'linkedin',  'col' => 'linkedin_url',  'ign' => 'ignorar_linkedin',  'label' => 'LinkedIn',  'icon' => 'fa-brands fa-linkedin-in','wa' => false],
            ['key' => 'youtube',   'col' => 'youtube_url',   'ign' => 'ignorar_youtube',   'label' => 'YouTube',   'icon' => 'fa-brands fa-youtube',    'wa' => false],
            ['key' => 'site',      'col' => 'site_url',      'ign' => 'ignorar_site',      'label' => 'Website',   'icon' => 'fa-solid fa-globe',       'wa' => false],
        ];

        $ativas = [];
        foreach ($definicoes as $def) {
            if (!empty($cfg[$def['ign']])) {
                continue;
            }
            $url = self::sanitizeUrl($cfg[$def['col']] ?? null, $def['wa']);
            if ($url !== null) {
                $ativas[] = [
                    'key' => $def['key'],
                    'label' => $def['label'],
                    'icon' => $def['icon'],
                    'url' => $url,
                ];
            }
        }
        return $ativas;
    }

    public static function sanitizeUrl(?string $raw, bool $isWhatsapp = false): ?string {
        $val = trim((string)$raw);
        if ($val === '') {
            return null;
        }

        // Para WhatsApp, aceita número direto (ex: (11) 99999-8888) e converte em link wa.me
        if ($isWhatsapp && !preg_match('#^https?://#i', $val) && preg_match('/^[\d\s\(\)\-\+]+$/', $val)) {
            $digits = preg_replace('/\D+/', '', $val);
            if (strlen($digits) >= 10 && strlen($digits) <= 13) {
                if (strlen($digits) <= 11 && strpos($digits, '55') !== 0) {
                    $digits = '55' . $digits;
                }
                return 'https://wa.me/' . $digits;
            }
        }

        if (!preg_match('#^https?://#i', $val)) {
            $val = 'https://' . ltrim($val, '/');
        }

        $parsed = parse_url($val);
        if (!$parsed || empty($parsed['scheme']) || !in_array(strtolower($parsed['scheme']), ['http', 'https'], true) || empty($parsed['host'])) {
            return null;
        }

        return $val;
    }

    public static function save(array $data): bool {
        $db = self::getDb();
        $db->exec("INSERT IGNORE INTO empresa_config (id, login_bg_intervalo) VALUES (1, 10)");

        $intervalo = in_array((int)($data['login_bg_intervalo'] ?? 10), self::INTERVALOS_PERMITIDOS, true)
            ? (int)$data['login_bg_intervalo']
            : 10;

        $stmt = $db->prepare("
            UPDATE empresa_config
            SET nome_empresa = :nome_empresa,
                ignorar_nome = :ignorar_nome,
                logo_path = :logo_path,
                ignorar_logo = :ignorar_logo,
                cnpj = :cnpj,
                ignorar_cnpj = :ignorar_cnpj,
                endereco = :endereco,
                google_maps_url = :google_maps_url,
                ignorar_endereco = :ignorar_endereco,
                instagram_url = :instagram_url,
                ignorar_instagram = :ignorar_instagram,
                facebook_url = :facebook_url,
                ignorar_facebook = :ignorar_facebook,
                whatsapp_url = :whatsapp_url,
                ignorar_whatsapp = :ignorar_whatsapp,
                linkedin_url = :linkedin_url,
                ignorar_linkedin = :ignorar_linkedin,
                youtube_url = :youtube_url,
                ignorar_youtube = :ignorar_youtube,
                site_url = :site_url,
                ignorar_site = :ignorar_site,
                login_bg_intervalo = :login_bg_intervalo,
                ignorar_bg_login = :ignorar_bg_login
            WHERE id = 1
        ");

        $ok = $stmt->execute([
            ':nome_empresa' => !empty($data['nome_empresa']) ? $data['nome_empresa'] : null,
            ':ignorar_nome' => !empty($data['ignorar_nome']) ? 1 : 0,
            ':logo_path' => !empty($data['logo_path']) ? $data['logo_path'] : null,
            ':ignorar_logo' => !empty($data['ignorar_logo']) ? 1 : 0,
            ':cnpj' => !empty($data['cnpj']) ? $data['cnpj'] : null,
            ':ignorar_cnpj' => !empty($data['ignorar_cnpj']) ? 1 : 0,
            ':endereco' => !empty($data['endereco']) ? $data['endereco'] : null,
            ':google_maps_url' => !empty($data['google_maps_url']) ? $data['google_maps_url'] : null,
            ':ignorar_endereco' => !empty($data['ignorar_endereco']) ? 1 : 0,
            ':instagram_url' => !empty($data['instagram_url']) ? $data['instagram_url'] : null,
            ':ignorar_instagram' => !empty($data['ignorar_instagram']) ? 1 : 0,
            ':facebook_url' => !empty($data['facebook_url']) ? $data['facebook_url'] : null,
            ':ignorar_facebook' => !empty($data['ignorar_facebook']) ? 1 : 0,
            ':whatsapp_url' => !empty($data['whatsapp_url']) ? $data['whatsapp_url'] : null,
            ':ignorar_whatsapp' => !empty($data['ignorar_whatsapp']) ? 1 : 0,
            ':linkedin_url' => !empty($data['linkedin_url']) ? $data['linkedin_url'] : null,
            ':ignorar_linkedin' => !empty($data['ignorar_linkedin']) ? 1 : 0,
            ':youtube_url' => !empty($data['youtube_url']) ? $data['youtube_url'] : null,
            ':ignorar_youtube' => !empty($data['ignorar_youtube']) ? 1 : 0,
            ':site_url' => !empty($data['site_url']) ? $data['site_url'] : null,
            ':ignorar_site' => !empty($data['ignorar_site']) ? 1 : 0,
            ':login_bg_intervalo' => $intervalo,
            ':ignorar_bg_login' => !empty($data['ignorar_bg_login']) ? 1 : 0,
        ]);

        self::clearCache();
        return $ok;
    }

    public static function getLoginImagens(): array {
        $db = self::getDb();
        return $db->query("SELECT * FROM empresa_login_imagens ORDER BY ordem ASC, id ASC")->fetchAll();
    }

    public static function countLoginImagens(): int {
        $db = self::getDb();
        return (int)$db->query("SELECT COUNT(*) FROM empresa_login_imagens")->fetchColumn();
    }

    public static function addLoginImagem(string $caminhoArquivo): int {
        $db = self::getDb();
        $nextOrder = (int)$db->query("SELECT COALESCE(MAX(ordem), 0) + 1 FROM empresa_login_imagens")->fetchColumn();
        $stmt = $db->prepare("INSERT INTO empresa_login_imagens (caminho_arquivo, ordem) VALUES (:caminho, :ordem)");
        $stmt->execute([':caminho' => $caminhoArquivo, ':ordem' => $nextOrder]);
        self::clearCache();
        return (int)$db->lastInsertId();
    }

    public static function findLoginImagemById(int $id): ?array {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT * FROM empresa_login_imagens WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function deleteLoginImagem(int $id): bool {
        $db = self::getDb();
        $stmt = $db->prepare("DELETE FROM empresa_login_imagens WHERE id = :id");
        $ok = $stmt->execute([':id' => $id]);
        self::clearCache();
        return $ok;
    }
}
