<?php

namespace app\Models;

use app\Core\Model;
use DateTime;
use Exception;

class FaixaHora extends Model {
    public const DIAS_SEMANA = [
        0 => 'Domingo',
        1 => 'Segunda-feira',
        2 => 'Terça-feira',
        3 => 'Quarta-feira',
        4 => 'Quinta-feira',
        5 => 'Sexta-feira',
        6 => 'Sábado',
    ];

    public const DIAS_SEMANA_CURTO = [
        0 => 'Dom',
        1 => 'Seg',
        2 => 'Ter',
        3 => 'Qua',
        4 => 'Qui',
        5 => 'Sex',
        6 => 'Sáb',
    ];

    public const TIPOS_BLOCO = ['Servico', 'Hora Extra', 'Intervalo'];
    public const TIPOS_AGENDAVEIS = ['Servico', 'Hora Extra'];
    public const DURACOES_MINUTOS = [30, 60, 90, 120, 150, 180, 210, 240, 270, 300, 330, 360, 390, 420, 450, 480];
    public const LOCAIS_SERVICO = ['Interno', 'Externo'];

    public static function formatDuracao(int $minutos): string {
        $minutos = max(0, $minutos);
        $h = intdiv($minutos, 60);
        $m = $minutos % 60;
        return sprintf('%02dh%02d', $h, $m);
    }

    public static function sanitizeDuracao($raw): int {
        $val = is_numeric($raw) ? (int)$raw : 60;
        if (in_array($val, self::DURACOES_MINUTOS, true)) {
            return $val;
        }
        return 60;
    }

    public static function sanitizeLocalServico($raw): string {
        $val = trim((string)$raw);
        return in_array($val, self::LOCAIS_SERVICO, true) ? $val : 'Interno';
    }

    public static function all(): array {
        $db = self::getDb();
        $faixas = $db->query("
            SELECT fh.*,
                   (
                       SELECT COUNT(*)
                       FROM usuarios u
                       JOIN perfis_acesso pa ON u.perfil_id = pa.id AND pa.ativo = 1
                       JOIN perfil_permissoes pp ON pp.perfil_id = pa.id AND pp.permissao = 'servicos.atuar_tecnico'
                       WHERE u.faixa_horas_id = fh.id AND u.ativo = 1
                   ) as total_tecnicos
            FROM faixas_horas fh
            ORDER BY fh.nome ASC
        ")->fetchAll();

        foreach ($faixas as &$faixa) {
            self::hydrateFaixa($faixa);
        }
        unset($faixa);

        return $faixas;
    }

    public static function allActive(): array {
        $db = self::getDb();
        $faixas = $db->query("
            SELECT * FROM faixas_horas
            WHERE ativo = 1
            ORDER BY nome ASC
        ")->fetchAll();

        foreach ($faixas as &$faixa) {
            self::hydrateFaixa($faixa);
        }
        unset($faixa);

        return $faixas;
    }

    public static function findById(int $id): ?array {
        $db = self::getDb();
        $stmt = $db->prepare("SELECT * FROM faixas_horas WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $faixa = $stmt->fetch();
        if (!$faixa) {
            return null;
        }
        self::hydrateFaixa($faixa);
        return $faixa;
    }

    private static function hydrateFaixa(array &$faixa): void {
        $blocos = self::getBlocosByFaixaId((int)$faixa['id']);
        $faixa['blocos'] = $blocos;
        $faixa['blocos_por_dia'] = self::groupBlocosByDay($blocos);
        $faixa['dias_array'] = self::parseDiasCsv($faixa['dias_semana'] ?? '');
        $faixa['resumo_grupos'] = self::summarizeSchedule($faixa['dias_array'], $faixa['blocos_por_dia']);
    }

    public static function getBlocosByFaixaId(int $faixaId): array {
        $db = self::getDb();
        $stmt = $db->prepare("
            SELECT id, faixa_horas_id, dia_semana,
                   TIME_FORMAT(hora_inicio, '%H:%i') as hora_inicio,
                   TIME_FORMAT(hora_fim, '%H:%i') as hora_fim,
                   tipo, ordem
            FROM faixas_horas_blocos
            WHERE faixa_horas_id = :id
            ORDER BY dia_semana ASC, ordem ASC, hora_inicio ASC
        ");
        $stmt->execute([':id' => $faixaId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['dia_semana'] = (int)$r['dia_semana'];
        }
        unset($r);
        return $rows;
    }

    public static function groupBlocosByDay(array $blocos): array {
        $porDia = [];
        foreach ($blocos as $b) {
            $d = (int)($b['dia_semana'] ?? 1);
            if (!isset($porDia[$d])) {
                $porDia[$d] = [];
            }
            $porDia[$d][] = $b;
        }
        ksort($porDia);
        return $porDia;
    }

    public static function parseDiasCsv(string $csv): array {
        if (trim($csv) === '') {
            return [];
        }
        $dias = [];
        foreach (explode(',', $csv) as $d) {
            $d = trim($d);
            if ($d !== '' && ctype_digit($d)) {
                $intVal = (int)$d;
                if ($intVal >= 0 && $intVal <= 6) {
                    $dias[$intVal] = $intVal;
                }
            }
        }
        ksort($dias);
        return array_values($dias);
    }

    public static function formatDiasCurtos(array $diasArray): string {
        if (empty($diasArray)) {
            return '';
        }
        sort($diasArray);
        $diasArray = array_values(array_unique($diasArray));

        // Agrupa sequências contíguas (ex: 1,2,3,4,5 -> Seg a Sex)
        $ranges = [];
        $start = $diasArray[0];
        $prev = $diasArray[0];

        for ($i = 1; $i < count($diasArray); $i++) {
            if ($diasArray[$i] === $prev + 1) {
                $prev = $diasArray[$i];
            } else {
                $ranges[] = [$start, $prev];
                $start = $diasArray[$i];
                $prev = $diasArray[$i];
            }
        }
        $ranges[] = [$start, $prev];

        $parts = [];
        foreach ($ranges as [$s, $e]) {
            if ($e - $s >= 2) {
                $parts[] = (self::DIAS_SEMANA_CURTO[$s] ?? '') . ' a ' . (self::DIAS_SEMANA_CURTO[$e] ?? '');
            } elseif ($e - $s === 1) {
                $parts[] = (self::DIAS_SEMANA_CURTO[$s] ?? '') . ', ' . (self::DIAS_SEMANA_CURTO[$e] ?? '');
            } else {
                $parts[] = self::DIAS_SEMANA_CURTO[$s] ?? '';
            }
        }
        return implode(', ', $parts);
    }

    /**
     * Agrupa dias da semana que possuem exatamente os mesmos períodos de Serviço/Hora Extra.
     */
    public static function summarizeSchedule(array $diasArray, array $blocosPorDia): array {
        $grupos = [];
        foreach ($diasArray as $dia) {
            $blocosDia = $blocosPorDia[$dia] ?? [];
            $agendaveis = [];
            foreach ($blocosDia as $b) {
                if (in_array($b['tipo'] ?? '', self::TIPOS_AGENDAVEIS, true)) {
                    $agendaveis[] = [
                        'hora_inicio' => $b['hora_inicio'],
                        'hora_fim' => $b['hora_fim'],
                        'tipo' => $b['tipo'],
                    ];
                }
            }
            $signature = json_encode($agendaveis);
            if (!isset($grupos[$signature])) {
                $grupos[$signature] = [
                    'dias' => [],
                    'periodos' => $agendaveis,
                ];
            }
            $grupos[$signature]['dias'][] = $dia;
        }

        $resultado = [];
        foreach ($grupos as $g) {
            $resultado[] = [
                'dias' => $g['dias'],
                'dias_label' => self::formatDiasCurtos($g['dias']),
                'periodos' => $g['periodos'],
            ];
        }
        return $resultado;
    }

    public static function formatOptionSummary(array $faixa): string {
        $grupos = $faixa['resumo_grupos'] ?? [];
        if (empty($grupos)) {
            return $faixa['nome'];
        }
        $partes = [];
        foreach ($grupos as $g) {
            $horarios = array_map(function ($p) {
                $tag = $p['tipo'] === 'Hora Extra' ? ' [HE]' : '';
                return $p['hora_inicio'] . '–' . $p['hora_fim'] . $tag;
            }, $g['periodos']);
            $partes[] = $g['dias_label'] . ': ' . implode(', ', $horarios);
        }
        return $faixa['nome'] . ' — ' . implode(' | ', $partes);
    }

    public static function timeToMinutes(string $hhmm): ?int {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', trim($hhmm), $m)) {
            return null;
        }
        return ((int)$m[1] * 60) + (int)$m[2];
    }

    /**
     * Valida nome, dias habilitados e cobertura contígua de 00:00 às 23:59 (nunca 00:00 às 00:00)
     * para CADA dia da semana selecionado.
     */
    public static function validatePayload(string $nome, array $diasRaw, array $blocosPorDiaRaw): array {
        $errors = [];
        $nome = trim($nome);

        $nomeLen = function_exists('mb_strlen') ? mb_strlen($nome, 'UTF-8') : strlen($nome);
        if ($nomeLen < 2) {
            $errors[] = 'Informe um nome válido para a faixa de horas (mínimo 2 caracteres).';
        }

        $dias = [];
        foreach ($diasRaw as $d) {
            if (is_numeric($d)) {
                $val = (int)$d;
                if ($val >= 0 && $val <= 6) {
                    $dias[$val] = $val;
                }
            }
        }
        ksort($dias);
        $dias = array_values($dias);

        if (empty($dias)) {
            $errors[] = 'Selecione pelo menos um dia da semana para agendamento.';
            return [
                'valid' => false,
                'errors' => $errors,
                'dias_csv' => '',
                'blocos_por_dia' => [],
            ];
        }

        $blocosValidadosPorDia = [];

        foreach ($dias as $dia) {
            $diaNome = self::DIAS_SEMANA[$dia] ?? "Dia {$dia}";
            $blocosDia = $blocosPorDiaRaw[$dia] ?? [];

            if (!is_array($blocosDia) || empty($blocosDia)) {
                $errors[] = "{$diaNome}: cadastre os blocos de horário cobrindo de 00:00 até 23:59.";
                continue;
            }

            $normalizados = [];
            $errosDia = [];
            $temAgendavel = false;

            foreach ($blocosDia as $idx => $b) {
                $inicioStr = trim((string)($b['hora_inicio'] ?? ''));
                $fimStr = trim((string)($b['hora_fim'] ?? ''));
                $tipo = trim((string)($b['tipo'] ?? ''));

                if (!in_array($tipo, self::TIPOS_BLOCO, true)) {
                    $errosDia[] = "{$diaNome} (Bloco #" . ($idx + 1) . "): tipo inválido (use Serviço, Hora Extra ou Intervalo).";
                    continue;
                }

                if ($fimStr === '00:00') {
                    $errosDia[] = "{$diaNome} (Bloco #" . ($idx + 1) . "): o horário final nunca pode ser 00:00; utilize 23:59.";
                    continue;
                }

                $inicioMin = self::timeToMinutes($inicioStr);
                $fimMin = self::timeToMinutes($fimStr);

                if ($inicioMin === null || $fimMin === null) {
                    $errosDia[] = "{$diaNome} (Bloco #" . ($idx + 1) . "): informe horários válidos no formato HH:MM (00:00 a 23:59).";
                    continue;
                }

                if ($inicioMin >= $fimMin) {
                    $errosDia[] = "{$diaNome} ({$inicioStr}–{$fimStr}): horário inicial deve ser menor que o final.";
                    continue;
                }

                if (in_array($tipo, self::TIPOS_AGENDAVEIS, true)) {
                    $temAgendavel = true;
                }

                $normalizados[] = [
                    'dia_semana' => $dia,
                    'hora_inicio' => $inicioStr,
                    'hora_fim' => $fimStr,
                    'inicio_min' => $inicioMin,
                    'fim_min' => $fimMin,
                    'tipo' => $tipo,
                ];
            }

            if (empty($errosDia)) {
                usort($normalizados, fn($a, $b) => $a['inicio_min'] <=> $b['inicio_min']);

                if ($normalizados[0]['inicio_min'] !== 0) {
                    $errosDia[] = "{$diaNome}: a grade deve iniciar obrigatoriamente às 00:00.";
                }

                $ultimo = end($normalizados);
                if ($ultimo['fim_min'] !== 1439) {
                    $errosDia[] = "{$diaNome}: a grade deve terminar obrigatoriamente às 23:59 (nunca 00:00).";
                }

                for ($i = 1; $i < count($normalizados); $i++) {
                    $prev = $normalizados[$i - 1];
                    $curr = $normalizados[$i];
                    if ($curr['inicio_min'] < $prev['fim_min']) {
                        $errosDia[] = "{$diaNome}: sobreposição entre {$prev['hora_inicio']}–{$prev['hora_fim']} e {$curr['hora_inicio']}–{$curr['hora_fim']}.";
                    } elseif ($curr['inicio_min'] > $prev['fim_min']) {
                        $errosDia[] = "{$diaNome}: lacuna sem definição entre {$prev['hora_fim']} e {$curr['hora_inicio']}.";
                    }
                }

                if (!$temAgendavel) {
                    $errosDia[] = "{$diaNome}: inclua pelo menos um bloco de Serviço ou Hora Extra (ou desmarque este dia).";
                }
            }

            if (!empty($errosDia)) {
                $errors = array_merge($errors, $errosDia);
            } else {
                $blocosValidadosPorDia[$dia] = $normalizados;
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'dias_csv' => implode(',', $dias),
            'blocos_por_dia' => $blocosValidadosPorDia,
        ];
    }

    public static function create(array $data, array $blocosPorDia): int {
        $db = self::getDb();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare("
                INSERT INTO faixas_horas (nome, descricao, dias_semana, ativo)
                VALUES (:nome, :descricao, :dias_semana, :ativo)
            ");
            $stmt->execute([
                ':nome' => $data['nome'],
                ':descricao' => $data['descricao'] ?? null,
                ':dias_semana' => $data['dias_semana'],
                ':ativo' => isset($data['ativo']) ? (int)$data['ativo'] : 1,
            ]);
            $faixaId = (int)$db->lastInsertId();

            self::insertBlocosPorDia($db, $faixaId, $blocosPorDia);

            $db->commit();
            return $faixaId;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function update(int $id, array $data, array $blocosPorDia): bool {
        $db = self::getDb();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare("
                UPDATE faixas_horas
                SET nome = :nome,
                    descricao = :descricao,
                    dias_semana = :dias_semana,
                    ativo = :ativo
                WHERE id = :id
            ");
            $stmt->execute([
                ':nome' => $data['nome'],
                ':descricao' => $data['descricao'] ?? null,
                ':dias_semana' => $data['dias_semana'],
                ':ativo' => isset($data['ativo']) ? (int)$data['ativo'] : 1,
                ':id' => $id,
            ]);

            $stmtDel = $db->prepare("DELETE FROM faixas_horas_blocos WHERE faixa_horas_id = :id");
            $stmtDel->execute([':id' => $id]);

            self::insertBlocosPorDia($db, $id, $blocosPorDia);

            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    private static function insertBlocosPorDia(\PDO $db, int $faixaId, array $blocosPorDia): void {
        $stmtBloco = $db->prepare("
            INSERT INTO faixas_horas_blocos (faixa_horas_id, dia_semana, hora_inicio, hora_fim, tipo, ordem)
            VALUES (:faixa_id, :dia, :inicio, :fim, :tipo, :ordem)
        ");
        ksort($blocosPorDia);
        foreach ($blocosPorDia as $dia => $blocos) {
            foreach (array_values($blocos) as $ordem => $bloco) {
                $stmtBloco->execute([
                    ':faixa_id' => $faixaId,
                    ':dia' => (int)$dia,
                    ':inicio' => $bloco['hora_inicio'] . ':00',
                    ':fim' => $bloco['hora_fim'] . ':00',
                    ':tipo' => $bloco['tipo'],
                    ':ordem' => $ordem + 1,
                ]);
            }
        }
    }

    public static function deactivate(int $id): bool {
        $db = self::getDb();
        $stmt = $db->prepare("UPDATE faixas_horas SET ativo = 0 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function activate(int $id): bool {
        $db = self::getDb();
        $stmt = $db->prepare("UPDATE faixas_horas SET ativo = 1 WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function parseDateTime(string $dateTimeStr): ?array {
        $clean = trim($dateTimeStr);
        if ($clean === '') {
            return null;
        }

        $formats = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'];
        $dt = null;
        foreach ($formats as $fmt) {
            $candidate = DateTime::createFromFormat($fmt, $clean);
            if ($candidate && $candidate->format($fmt) === $clean) {
                $dt = $candidate;
                break;
            }
        }

        if (!$dt) {
            return null;
        }

        return [
            'slot_minute' => $dt->format('Y-m-d H:i'),
            'mysql' => $dt->format('Y-m-d H:i:00'),
            'dow' => (int)$dt->format('w'), // 0=Dom .. 6=Sab
            'hm' => $dt->format('H:i'),
            'minutes' => ((int)$dt->format('H') * 60) + (int)$dt->format('i'),
            'dt' => $dt,
        ];
    }

    /**
     * Verifica se TODA a janela [startMin, startMin + duracaoMin) está coberta
     * por blocos agendáveis (Serviço ou Hora Extra) sem invadir Intervalo nem ultrapassar 23:59.
     */
    public static function getBookableTypeForRange(array $blocosDoDia, int $startMin, int $duracaoMin): ?string {
        $duracaoMin = max(1, $duracaoMin);
        $endMin = $startMin + $duracaoMin;
        if ($endMin > 1440) {
            return null;
        }

        $hasHoraExtra = false;
        $lastMinute = min($endMin - 1, 1439);
        for ($m = $startMin; $m <= $lastMinute; $m++) {
            $tipo = self::getBookableTypeAtMinute($blocosDoDia, $m);
            if ($tipo === null) {
                return null;
            }
            if ($tipo === 'Hora Extra') {
                $hasHoraExtra = true;
            }
        }

        return $hasHoraExtra ? 'Hora Extra' : 'Servico';
    }

    public static function getBookableTypeAtMinute(array $blocosDoDia, int $minutes): ?string {
        foreach ($blocosDoDia as $bloco) {
            $tipo = $bloco['tipo'] ?? '';
            if (!in_array($tipo, self::TIPOS_AGENDAVEIS, true)) {
                continue;
            }
            $ini = self::timeToMinutes($bloco['hora_inicio']);
            $fim = self::timeToMinutes($bloco['hora_fim']);
            if ($ini === null || $fim === null) {
                continue;
            }
            if ($fim === 1439) {
                if ($minutes >= $ini && $minutes <= $fim) {
                    return $tipo;
                }
            } else {
                if ($minutes >= $ini && $minutes < $fim) {
                    return $tipo;
                }
            }
        }
        return null;
    }

    /**
     * Retorna os IDs de técnicos que possuem vistoria ativa ('Agendado' ou 'Em Andamento')
     * cuja janela [inicio, inicio + duracao) sobrepõe [newStart, newStart + newDuracao).
     * Serviços 'Concluído' ou 'Cancelado' liberam o técnico imediatamente.
     */
    public static function getBusyTecnicoIdsForRange(string $startMysql, int $duracaoMinutos = 60, ?int $ignoreVistoriaId = null): array {
        $db = self::getDb();
        $dtEnd = new DateTime($startMysql);
        $dtEnd->modify('+' . max(1, $duracaoMinutos) . ' minutes');
        $endMysql = $dtEnd->format('Y-m-d H:i:s');

        $sql = "
            SELECT DISTINCT tecnico_id
            FROM vistorias
            WHERE status IN ('Agendado', 'Em Andamento')
              AND data_agendamento IS NOT NULL
              AND data_agendamento < :new_end
              AND DATE_ADD(data_agendamento, INTERVAL COALESCE(duracao_minutos, 60) MINUTE) > :new_start
        ";
        $params = [
            ':new_start' => $startMysql,
            ':new_end' => $endMysql,
        ];

        if ($ignoreVistoriaId !== null && $ignoreVistoriaId > 0) {
            $sql .= " AND id != :ignore_id";
            $params[':ignore_id'] = $ignoreVistoriaId;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function findConflictingBookingForTecnico(int $tecnicoId, string $startMysql, int $duracaoMinutos = 60, ?int $ignoreVistoriaId = null): ?array {
        $db = self::getDb();
        $dtEnd = new DateTime($startMysql);
        $dtEnd->modify('+' . max(1, $duracaoMinutos) . ' minutes');
        $endMysql = $dtEnd->format('Y-m-d H:i:s');

        $sql = "
            SELECT id,
                   DATE_FORMAT(data_agendamento, '%H:%i') as inicio_hm,
                   DATE_FORMAT(DATE_ADD(data_agendamento, INTERVAL COALESCE(duracao_minutos, 60) MINUTE), '%H:%i') as fim_hm,
                   COALESCE(duracao_minutos, 60) as duracao_minutos
            FROM vistorias
            WHERE tecnico_id = :tecnico_id
              AND status IN ('Agendado', 'Em Andamento')
              AND data_agendamento IS NOT NULL
              AND data_agendamento < :new_end
              AND DATE_ADD(data_agendamento, INTERVAL COALESCE(duracao_minutos, 60) MINUTE) > :new_start
        ";
        $params = [
            ':tecnico_id' => $tecnicoId,
            ':new_start' => $startMysql,
            ':new_end' => $endMysql,
        ];

        if ($ignoreVistoriaId !== null && $ignoreVistoriaId > 0) {
            $sql .= " AND id != :ignore_id";
            $params[':ignore_id'] = $ignoreVistoriaId;
        }

        $sql .= " ORDER BY data_agendamento ASC LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Lista técnicos disponíveis para um determinado dia, horário e tempo de serviço,
     * considerando a grade específica do dia (Serviço ou Hora Extra) e conflitos de janela.
     */
    public static function getAvailableTecnicosForDateTime(string $dateTimeStr, ?int $ignoreVistoriaId = null, int $duracaoMinutos = 60): array {
        $parsed = self::parseDateTime($dateTimeStr);
        $duracaoMinutos = self::sanitizeDuracao($duracaoMinutos);

        if (!$parsed) {
            return [
                'valid' => false,
                'dia_permitido' => false,
                'horario_permitido' => false,
                'tecnicos' => [],
                'mensagem' => 'Data e horário inválidos.',
            ];
        }

        $dow = $parsed['dow'];
        $startMin = $parsed['minutes'];
        $diaNome = self::DIAS_SEMANA[$dow] ?? '';

        $dtFim = clone $parsed['dt'];
        $dtFim->modify('+' . $duracaoMinutos . ' minutes');
        $fimHm = $dtFim->format('H:i');
        $duracaoLabel = self::formatDuracao($duracaoMinutos);
        $janelaLabel = "{$parsed['hm']} às {$fimHm} ({$duracaoLabel})";

        $faixasAtivas = self::allActive();
        if (empty($faixasAtivas)) {
            return [
                'valid' => true,
                'dia_permitido' => false,
                'horario_permitido' => false,
                'tecnicos' => [],
                'mensagem' => 'Nenhuma faixa de horas ativa cadastrada. Cadastre uma faixa de horas e vincule aos técnicos.',
            ];
        }

        $faixasPorId = [];
        $diaPermitidoGlobal = false;
        $inicioPermitidoGlobal = false;
        $janelaPermitidaGlobal = false;

        foreach ($faixasAtivas as $f) {
            $atendeDia = in_array($dow, $f['dias_array'], true);
            $blocosDia = $f['blocos_por_dia'][$dow] ?? [];
            $inicioTipo = $atendeDia ? self::getBookableTypeAtMinute($blocosDia, $startMin) : null;
            $tipoPeriodo = $atendeDia ? self::getBookableTypeForRange($blocosDia, $startMin, $duracaoMinutos) : null;

            if ($atendeDia) {
                $diaPermitidoGlobal = true;
            }
            if ($inicioTipo !== null) {
                $inicioPermitidoGlobal = true;
            }
            if ($tipoPeriodo !== null) {
                $janelaPermitidaGlobal = true;
            }

            $faixasPorId[(int)$f['id']] = [
                'nome' => $f['nome'],
                'atende_dia' => $atendeDia,
                'tipo_periodo' => $tipoPeriodo,
            ];
        }

        $busyIds = self::getBusyTecnicoIdsForRange($parsed['mysql'], $duracaoMinutos, $ignoreVistoriaId);

        $db = self::getDb();
        $tecnicos = $db->query("
            SELECT u.id, u.nome_completo, u.faixa_horas_id
            FROM usuarios u
            JOIN perfis_acesso pa ON u.perfil_id = pa.id AND pa.ativo = 1
            JOIN perfil_permissoes pp ON pp.perfil_id = pa.id AND pp.permissao = 'servicos.atuar_tecnico'
            WHERE u.ativo = 1
            ORDER BY u.nome_completo ASC
        ")->fetchAll();

        $disponiveis = [];
        $ocupadosElegiveis = 0;
        $temHoraExtra = false;

        foreach ($tecnicos as $t) {
            $faixaId = !empty($t['faixa_horas_id']) ? (int)$t['faixa_horas_id'] : null;
            if ($faixaId === null || !isset($faixasPorId[$faixaId])) {
                continue;
            }
            $tipoPeriodo = $faixasPorId[$faixaId]['tipo_periodo'];
            if ($tipoPeriodo === null) {
                continue;
            }
            if (in_array((int)$t['id'], $busyIds, true)) {
                $ocupadosElegiveis++;
                continue;
            }
            if ($tipoPeriodo === 'Hora Extra') {
                $temHoraExtra = true;
            }

            $disponiveis[] = [
                'id' => (int)$t['id'],
                'nome_completo' => $t['nome_completo'],
                'faixa_nome' => $faixasPorId[$faixaId]['nome'],
                'tipo_periodo' => $tipoPeriodo,
            ];
        }

        if (!empty($disponiveis)) {
            $qtd = count($disponiveis);
            $extraInfo = $temHoraExtra ? ' — inclui Hora Extra' : '';
            $mensagem = "{$qtd} técnico" . ($qtd > 1 ? 's disponíveis' : ' disponível') . " em {$diaNome}, das {$janelaLabel}{$extraInfo}.";
        } elseif (!$diaPermitidoGlobal) {
            $mensagem = "Nenhuma faixa de horas ativa permite agendamentos em {$diaNome}.";
        } elseif (!$inicioPermitidoGlobal) {
            $mensagem = "O horário {$parsed['hm']} em {$diaNome} está configurado como intervalo (indisponível para agendamento).";
        } elseif (!$janelaPermitidaGlobal) {
            $mensagem = "O serviço de {$janelaLabel} em {$diaNome} invade um horário de intervalo ou ultrapassa o fim do expediente.";
        } elseif ($ocupadosElegiveis > 0) {
            $mensagem = "Todos os técnicos do turno já possuem serviço em andamento/agendado na janela das {$janelaLabel}.";
        } else {
            $mensagem = "Nenhum técnico ativo está vinculado a uma faixa de horas que comporte o período das {$janelaLabel} em {$diaNome}.";
        }

        return [
            'valid' => true,
            'dia_permitido' => $diaPermitidoGlobal,
            'horario_permitido' => $janelaPermitidaGlobal,
            'tem_hora_extra' => $temHoraExtra,
            'tecnicos' => $disponiveis,
            'mensagem' => $mensagem,
        ];
    }

    public static function validarDisponibilidadeTecnico(int $tecnicoId, string $dateTimeStr, ?int $ignoreVistoriaId = null, int $duracaoMinutos = 60): array {
        $parsed = self::parseDateTime($dateTimeStr);
        $duracaoMinutos = self::sanitizeDuracao($duracaoMinutos);

        if (!$parsed) {
            return ['ok' => false, 'error' => 'Data e horário de agendamento inválidos.'];
        }

        $tecnico = Usuario::findById($tecnicoId, true);
        if (!$tecnico) {
            return ['ok' => false, 'error' => 'O técnico selecionado não está ativo ou não foi encontrado.'];
        }

        $perfilTecnico = !empty($tecnico['perfil_id'])
            ? PerfilAcesso::findById((int)$tecnico['perfil_id'])
            : PerfilAcesso::findByName((string)($tecnico['perfil_acesso'] ?? ''));

        if (!$perfilTecnico || (int)$perfilTecnico['ativo'] !== 1 || empty($perfilTecnico['is_tecnico'])) {
            return ['ok' => false, 'error' => "O usuário {$tecnico['nome_completo']} não possui um perfil ativo com permissão de atuação como Técnico em campo."];
        }

        if (empty($tecnico['faixa_horas_id'])) {
            return ['ok' => false, 'error' => "O técnico {$tecnico['nome_completo']} não possui uma faixa de horas configurada."];
        }

        $faixa = self::findById((int)$tecnico['faixa_horas_id']);
        if (!$faixa || (int)$faixa['ativo'] !== 1) {
            return ['ok' => false, 'error' => "A faixa de horas vinculada ao técnico {$tecnico['nome_completo']} está inativa."];
        }

        $dow = $parsed['dow'];
        $diaNome = self::DIAS_SEMANA[$dow] ?? '';
        if (!in_array($dow, $faixa['dias_array'], true)) {
            return ['ok' => false, 'error' => "O técnico {$tecnico['nome_completo']} (faixa '{$faixa['nome']}') não trabalha em {$diaNome}."];
        }

        $dtFim = clone $parsed['dt'];
        $dtFim->modify('+' . $duracaoMinutos . ' minutes');
        $fimHm = $dtFim->format('H:i');
        $duracaoLabel = self::formatDuracao($duracaoMinutos);

        $blocosDia = $faixa['blocos_por_dia'][$dow] ?? [];
        $tipoPeriodo = self::getBookableTypeForRange($blocosDia, $parsed['minutes'], $duracaoMinutos);
        if ($tipoPeriodo === null) {
            return ['ok' => false, 'error' => "O período de {$parsed['hm']} às {$fimHm} ({$duracaoLabel}) em {$diaNome} invade um intervalo ou ultrapassa o expediente na faixa '{$faixa['nome']}'."];
        }

        $conflito = self::findConflictingBookingForTecnico($tecnicoId, $parsed['mysql'], $duracaoMinutos, $ignoreVistoriaId);
        if ($conflito !== null) {
            return ['ok' => false, 'error' => "O técnico {$tecnico['nome_completo']} já possui serviço agendado das {$conflito['inicio_hm']} às {$conflito['fim_hm']} (indisponível até {$conflito['fim_hm']}, salvo se finalizado antes)."];
        }

        return ['ok' => true, 'error' => null, 'tipo_periodo' => $tipoPeriodo];
    }
}
