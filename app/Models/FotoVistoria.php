<?php

namespace app\Models;

use app\Core\Model;

class FotoVistoria extends Model {
    public static function getByVistoriaId(int $vistoriaId): array {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT * FROM fotos_vistoria WHERE vistoria_id = :id ORDER BY tipo_foto, id");
        $stmt->execute([':id' => $vistoriaId]);
        return $stmt->fetchAll();
    }

    public static function findByIdAndVistoria(int $id, int $vistoriaId): ?array {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT * FROM fotos_vistoria WHERE id = :id AND vistoria_id = :vistoria_id LIMIT 1");
        $stmt->execute([':id' => $id, ':vistoria_id' => $vistoriaId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(int $vistoriaId, string $tipoFoto, string $caminhoArquivo): bool {
        $db = self::getDb();
        $stmt = $db->prepare("INSERT INTO fotos_vistoria (vistoria_id, tipo_foto, caminho_arquivo) VALUES (?, ?, ?)");
        return $stmt->execute([$vistoriaId, $tipoFoto, $caminhoArquivo]);
    }

    public static function deleteByIdAndVistoria(int $id, int $vistoriaId): bool {
        $db = self::getDb();
        $stmt = $db->prepare("DELETE FROM fotos_vistoria WHERE id = :id AND vistoria_id = :vistoria_id");
        return $stmt->execute([':id' => $id, ':vistoria_id' => $vistoriaId]);
    }

    public static function countByType(int $vistoriaId): array {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT tipo_foto, COUNT(*) as total FROM fotos_vistoria WHERE vistoria_id = :id GROUP BY tipo_foto");
        $stmt->execute([':id' => $vistoriaId]);
        $counts = [
            'Pre-Reparo' => 0,
            'Pos-Reparo' => 0,
            'Item-Antes' => 0,
            'Item-Depois' => 0,
        ];
        foreach ($stmt->fetchAll() as $row) {
            if (isset($counts[$row['tipo_foto']])) {
                $counts[$row['tipo_foto']] = (int)$row['total'];
            }
        }
        return $counts;
    }
}
