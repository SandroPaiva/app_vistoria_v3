<?php
$isEdit = isset($faixa) && !empty($faixa);
$formAction = $isEdit ? (BASE_URL . '/faixas-horas/update') : (BASE_URL . '/faixas-horas/store');
$diasSelecionados = $isEdit ? $faixa['dias_array'] : [1, 2, 3, 4, 5];

$padraoComercial = [
    ['hora_inicio' => '00:00', 'hora_fim' => '08:00', 'tipo' => 'Intervalo'],
    ['hora_inicio' => '08:00', 'hora_fim' => '12:00', 'tipo' => 'Servico'],
    ['hora_inicio' => '12:00', 'hora_fim' => '13:00', 'tipo' => 'Intervalo'],
    ['hora_inicio' => '13:00', 'hora_fim' => '18:00', 'tipo' => 'Servico'],
    ['hora_inicio' => '18:00', 'hora_fim' => '23:59', 'tipo' => 'Intervalo'],
];
$padraoSabado = [
    ['hora_inicio' => '00:00', 'hora_fim' => '08:00', 'tipo' => 'Intervalo'],
    ['hora_inicio' => '08:00', 'hora_fim' => '13:00', 'tipo' => 'Servico'],
    ['hora_inicio' => '13:00', 'hora_fim' => '23:59', 'tipo' => 'Intervalo'],
];

$blocosPorDiaInicial = [];
if ($isEdit && !empty($faixa['blocos_por_dia'])) {
    foreach ($faixa['blocos_por_dia'] as $d => $lista) {
        $blocosPorDiaInicial[(int)$d] = array_map(fn($b) => [
            'hora_inicio' => $b['hora_inicio'],
            'hora_fim' => $b['hora_fim'],
            'tipo' => $b['tipo'],
        ], $lista);
    }
} else {
    foreach ($diasSelecionados as $d) {
        $blocosPorDiaInicial[(int)$d] = ((int)$d === 6) ? $padraoSabado : $padraoComercial;
    }
}
?>

<div class="panel">
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <h3 style="margin: 0;"><?= $isEdit ? 'Editar Faixa de Horas' : 'Cadastrar Nova Faixa de Horas' ?></h3>
            <p style="color: var(--color-mid); font-size: 13px; margin-top: 4px;">
                Configure horários independentes para cada dia da semana cobrindo das <strong>00:00 às 23:59</strong> com períodos de <strong>Serviço</strong>, <strong>Hora Extra</strong> e <strong>Intervalo</strong>.
            </p>
        </div>
        <a href="<?= BASE_URL ?>/faixas-horas" class="btn btn-secondary" style="padding: 8px 16px; font-size: 12px;">
            <i class="fa-solid fa-arrow-left"></i> Voltar
        </a>
    </div>

    <form action="<?= $formAction ?>" method="POST" id="formFaixaHoras">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int)$faixa['id'] ?>">
        <?php endif; ?>
        <input type="hidden" name="blocos_por_dia_json" id="blocos_por_dia_json" value="">

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
            <div class="form-group">
                <label class="form-label" for="nome">Nome da Faixa / Turno *</label>
                <input type="text" name="nome" id="nome" class="form-control" required minlength="2"
                       value="<?= htmlspecialchars($faixa['nome'] ?? '') ?>"
                       placeholder="Ex: Comercial Seg-Sáb, Plantão Hora Extra">
            </div>

            <div class="form-group">
                <label class="form-label" for="descricao">Descrição (Opcional)</label>
                <input type="text" name="descricao" id="descricao" class="form-control"
                       value="<?= htmlspecialchars($faixa['descricao'] ?? '') ?>"
                       placeholder="Ex: Seg–Sex 08h–18h e Sáb 08h–13h">
            </div>

            <?php if ($isEdit): ?>
            <div class="form-group">
                <label class="form-label" for="ativo">Status *</label>
                <select name="ativo" id="ativo" class="form-control" required>
                    <option value="1" <?= (int)$faixa['ativo'] === 1 ? 'selected' : '' ?>>Ativo</option>
                    <option value="0" <?= (int)$faixa['ativo'] === 0 ? 'selected' : '' ?>>Inativo</option>
                </select>
            </div>
            <?php endif; ?>
        </div>

        <!-- 1. Seleção de Dias da Semana -->
        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 8px; margin-top: 20px; margin-bottom: 14px; color: var(--color-primary-dark);">
            <i class="fa-solid fa-calendar-week"></i> 1. Dias da Semana Permitidos para Agendamento *
        </h4>
        <div style="background: var(--color-surface); padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--color-border); margin-bottom: 24px;">
            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
                <?php foreach ($diasSemana as $numDia => $nomeDia): ?>
                    <?php $checked = in_array($numDia, $diasSelecionados, true); ?>
                    <label class="dia-pill" style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: var(--radius-md); border: 1.5px solid <?= $checked ? 'var(--color-primary)' : 'var(--color-border)' ?>; background: <?= $checked ? 'rgba(3, 90, 56, 0.1)' : '#fff' ?>; cursor: pointer; font-size: 13px; font-weight: 600; user-select: none;">
                        <input type="checkbox" name="dias_semana[]" value="<?= $numDia ?>" class="dia-checkbox" <?= $checked ? 'checked' : '' ?> style="accent-color: var(--color-primary);">
                        <span><?= htmlspecialchars($nomeDia) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; font-size: 12px;">
                <button type="button" class="btn btn-secondary" style="padding: 5px 12px; font-size: 11px;" onclick="selecionarDias([1,2,3,4,5])">Seg a Sex</button>
                <button type="button" class="btn btn-secondary" style="padding: 5px 12px; font-size: 11px;" onclick="selecionarDias([1,2,3,4,5,6])">Seg a Sáb</button>
                <button type="button" class="btn btn-secondary" style="padding: 5px 12px; font-size: 11px;" onclick="selecionarDias([0,1,2,3,4,5,6])">Todos os Dias</button>
                <button type="button" class="btn btn-secondary" style="padding: 5px 12px; font-size: 11px;" onclick="selecionarDias([])">Limpar</button>
            </div>
        </div>

        <!-- 2. Editor por Dia da Semana -->
        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 8px; margin-bottom: 14px; color: var(--color-primary-dark);">
            <i class="fa-solid fa-clock"></i> 2. Grade de Horários por Dia da Semana (00:00 às 23:59) *
        </h4>

        <!-- Abas dos dias habilitados -->
        <div id="dayTabsContainer" style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 14px;"></div>

        <!-- Painel do dia ativo -->
        <div id="dayEditorWrapper" style="border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 18px; background: #fff; margin-bottom: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px dashed var(--color-border);">
                <div>
                    <strong id="activeDayTitle" style="font-size: 15px; color: var(--color-primary-dark);">Configurando dia...</strong>
                    <div style="font-size: 11px; color: var(--color-mid); margin-top: 2px;">Defina os horários exclusivos deste dia ou copie para outros dias com um clique.</div>
                </div>
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-secondary" style="padding: 6px 10px; font-size: 11px;" onclick="copiarDiaPara([1,2,3,4,5])" title="Copia os blocos deste dia para Segunda a Sexta (entre os dias marcados)">
                        <i class="fa-regular fa-copy"></i> Aplicar a Seg–Sex
                    </button>
                    <button type="button" class="btn btn-secondary" style="padding: 6px 10px; font-size: 11px;" onclick="copiarDiaParaTodos()" title="Copia os blocos deste dia para todos os dias marcados">
                        <i class="fa-solid fa-clone"></i> Aplicar a Todos Ativos
                    </button>
                </div>
            </div>

            <!-- Presets rápidos para o dia ativo -->
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 14px;">
                <span style="font-size: 11px; font-weight: 700; color: var(--color-mid); margin-right: 4px;">Modelos rápidos:</span>
                <button type="button" class="btn btn-secondary" style="padding: 4px 9px; font-size: 11px;" onclick="aplicarPresetNoDia('comercial')">Comercial (08–12 / 13–18)</button>
                <button type="button" class="btn btn-secondary" style="padding: 4px 9px; font-size: 11px;" onclick="aplicarPresetNoDia('sabado')">Sábado (08–13)</button>
                <button type="button" class="btn btn-secondary" style="padding: 4px 9px; font-size: 11px;" onclick="aplicarPresetNoDia('manha')">Manhã (07–13)</button>
                <button type="button" class="btn btn-secondary" style="padding: 4px 9px; font-size: 11px;" onclick="aplicarPresetNoDia('tarde')">Tarde (13–19)</button>
                <button type="button" class="btn btn-secondary" style="padding: 4px 9px; font-size: 11px;" onclick="aplicarPresetNoDia('comercial_he')">Comercial + Hora Extra (18–20)</button>
                <button type="button" class="btn btn-secondary" style="padding: 4px 9px; font-size: 11px;" onclick="aplicarPresetNoDia('somente_he')">Somente Hora Extra (08–14)</button>
            </div>

            <!-- Barra Visual da Timeline 24h do dia ativo -->
            <div style="background: var(--color-surface); padding: 14px 16px; border-radius: var(--radius-md); border: 1px solid var(--color-border); margin-bottom: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
                    <span style="font-size: 12px; font-weight: 700; color: var(--color-dark);">Pré-visualização do Dia (00:00 – 23:59)</span>
                    <div style="display: flex; gap: 12px; font-size: 11px; color: var(--color-mid); flex-wrap: wrap;">
                        <span><span style="display: inline-block; width: 10px; height: 10px; border-radius: 2px; background: #035A38; margin-right: 4px;"></span>Serviço</span>
                        <span><span style="display: inline-block; width: 10px; height: 10px; border-radius: 2px; background: #D97706; margin-right: 4px;"></span>Hora Extra</span>
                        <span><span style="display: inline-block; width: 10px; height: 10px; border-radius: 2px; background: #CFD8DC; margin-right: 4px;"></span>Intervalo</span>
                        <span><span style="display: inline-block; width: 10px; height: 10px; border-radius: 2px; background: #D32F2F; margin-right: 4px;"></span>Lacuna / Erro</span>
                    </div>
                </div>
                <div id="timelineBar" style="display: flex; width: 100%; height: 26px; border-radius: 6px; overflow: hidden; background: #F5C6CB; border: 1px solid var(--color-border);"></div>
                <div style="display: flex; justify-content: space-between; font-size: 10px; color: var(--color-mid); margin-top: 4px;">
                    <span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>23:59</span>
                </div>
                <div id="timelineValidationMsg" style="margin-top: 10px; font-size: 12px; font-weight: 600;"></div>
            </div>

            <!-- Linhas de Blocos do dia ativo -->
            <div id="blocosContainer" style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 14px;"></div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="button" class="btn btn-secondary" style="padding: 8px 16px; font-size: 12px;" onclick="adicionarBloco()">
                    <i class="fa-solid fa-plus"></i> Adicionar Bloco
                </button>
                <button type="button" class="btn btn-dark" style="padding: 8px 16px; font-size: 12px;" onclick="autocompletarIntervalos()" title="Ordena os blocos de Serviço/Hora Extra deste dia e preenche os intervalos de 00:00 até 23:59">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Preencher Lacunas com Intervalo (00:00–23:59)
                </button>
            </div>
        </div>

        <!-- 3. Resumo Visual da Semana -->
        <div style="background: var(--color-surface); padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--color-border); margin-bottom: 20px;">
            <h5 style="margin: 0 0 12px 0; font-size: 13px; color: var(--color-primary-dark);">
                <i class="fa-solid fa-list-check"></i> Resumo Semanal da Faixa (clique em um dia para editar)
            </h5>
            <div id="weeklySummaryContainer" style="display: flex; flex-direction: column; gap: 8px;"></div>
        </div>

        <div style="background: var(--color-surface); padding: 12px 16px; border-radius: var(--radius-md); border-left: 4px solid var(--color-primary); font-size: 12px; color: var(--color-dark-mid); margin-bottom: 24px;">
            <i class="fa-solid fa-circle-info text-primary"></i>
            <strong>Regras:</strong> Cada dia habilitado deve iniciar às <code>00:00</code> e terminar às <code>23:59</code> (nunca <code>00:00</code> como fim), sem lacunas ou sobreposições, e conter ao menos um bloco de <strong>Serviço</strong> ou <strong>Hora Extra</strong>.
        </div>

        <div style="margin-top: 1.5rem; display: flex; gap: 12px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary" id="btnSalvarFaixa">
                <i class="fa-solid fa-save"></i> <?= $isEdit ? 'Atualizar Faixa de Horas' : 'Salvar Faixa de Horas' ?>
            </button>
            <a href="<?= BASE_URL ?>/faixas-horas" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<script>
const DIAS_NOMES = <?= json_encode($diasSemana, JSON_UNESCAPED_UNICODE) ?>;
const DIAS_CURTOS = <?= json_encode($diasSemanaCurto, JSON_UNESCAPED_UNICODE) ?>;

const PRESETS = {
    comercial: [
        { hora_inicio: '00:00', hora_fim: '08:00', tipo: 'Intervalo' },
        { hora_inicio: '08:00', hora_fim: '12:00', tipo: 'Servico' },
        { hora_inicio: '12:00', hora_fim: '13:00', tipo: 'Intervalo' },
        { hora_inicio: '13:00', hora_fim: '18:00', tipo: 'Servico' },
        { hora_inicio: '18:00', hora_fim: '23:59', tipo: 'Intervalo' }
    ],
    sabado: [
        { hora_inicio: '00:00', hora_fim: '08:00', tipo: 'Intervalo' },
        { hora_inicio: '08:00', hora_fim: '13:00', tipo: 'Servico' },
        { hora_inicio: '13:00', hora_fim: '23:59', tipo: 'Intervalo' }
    ],
    manha: [
        { hora_inicio: '00:00', hora_fim: '07:00', tipo: 'Intervalo' },
        { hora_inicio: '07:00', hora_fim: '13:00', tipo: 'Servico' },
        { hora_inicio: '13:00', hora_fim: '23:59', tipo: 'Intervalo' }
    ],
    tarde: [
        { hora_inicio: '00:00', hora_fim: '13:00', tipo: 'Intervalo' },
        { hora_inicio: '13:00', hora_fim: '19:00', tipo: 'Servico' },
        { hora_inicio: '19:00', hora_fim: '23:59', tipo: 'Intervalo' }
    ],
    comercial_he: [
        { hora_inicio: '00:00', hora_fim: '08:00', tipo: 'Intervalo' },
        { hora_inicio: '08:00', hora_fim: '12:00', tipo: 'Servico' },
        { hora_inicio: '12:00', hora_fim: '13:00', tipo: 'Intervalo' },
        { hora_inicio: '13:00', hora_fim: '18:00', tipo: 'Servico' },
        { hora_inicio: '18:00', hora_fim: '20:00', tipo: 'Hora Extra' },
        { hora_inicio: '20:00', hora_fim: '23:59', tipo: 'Intervalo' }
    ],
    somente_he: [
        { hora_inicio: '00:00', hora_fim: '08:00', tipo: 'Intervalo' },
        { hora_inicio: '08:00', hora_fim: '14:00', tipo: 'Hora Extra' },
        { hora_inicio: '14:00', hora_fim: '23:59', tipo: 'Intervalo' }
    ]
};

function cloneBlocos(lista) {
    return lista.map(b => ({ hora_inicio: b.hora_inicio, hora_fim: b.hora_fim, tipo: b.tipo }));
}

// Estado em memória por dia da semana (0..6)
const scheduleByDay = <?= json_encode($blocosPorDiaInicial, JSON_UNESCAPED_UNICODE) ?> || {};
let activeDay = null;

function getEnabledDays() {
    return Array.from(document.querySelectorAll('.dia-checkbox:checked'))
        .map(cb => Number(cb.value))
        .sort((a, b) => a - b);
}

function ensureDayInitialized(dia) {
    if (!scheduleByDay[dia] || !Array.isArray(scheduleByDay[dia]) || scheduleByDay[dia].length === 0) {
        scheduleByDay[dia] = cloneBlocos(dia === 6 ? PRESETS.sabado : PRESETS.comercial);
    }
}

function timeToMinutes(hhmm) {
    if (!hhmm || !/^\d{2}:\d{2}$/.test(hhmm)) return null;
    const [h, m] = hhmm.split(':').map(Number);
    if (h < 0 || h > 23 || m < 0 || m > 59) return null;
    return h * 60 + m;
}

function minutesToTime(mins) {
    const h = String(Math.floor(mins / 60)).padStart(2, '0');
    const m = String(mins % 60).padStart(2, '0');
    return `${h}:${m}`;
}

function corDoTipo(tipo) {
    if (tipo === 'Servico') return '#035A38';
    if (tipo === 'Hora Extra') return '#D97706';
    return '#CFD8DC';
}

function labelDoTipo(tipo) {
    if (tipo === 'Servico') return 'Serviço';
    if (tipo === 'Hora Extra') return 'Hora Extra';
    return 'Intervalo';
}

function validarBlocosDoDia(blocos) {
    const erros = [];
    const normalizados = [];
    let temAgendavel = false;

    if (!blocos || blocos.length === 0) {
        erros.push('Adicione os blocos de horário cobrindo 00:00 até 23:59.');
        return { valid: false, erros, normalizados };
    }

    blocos.forEach((b, idx) => {
        if (b.hora_fim === '00:00') {
            erros.push(`Bloco #${idx + 1}: nunca utilize 00:00 como horário final (use 23:59).`);
            return;
        }
        const ini = timeToMinutes(b.hora_inicio);
        const fim = timeToMinutes(b.hora_fim);
        if (ini === null || fim === null) {
            erros.push(`Bloco #${idx + 1}: preencha hora início e hora fim válidas.`);
            return;
        }
        if (ini >= fim) {
            erros.push(`Bloco #${idx + 1} (${b.hora_inicio}–${b.hora_fim}): hora início deve ser menor que hora fim.`);
            return;
        }
        if (b.tipo === 'Servico' || b.tipo === 'Hora Extra') {
            temAgendavel = true;
        }
        normalizados.push({ ...b, ini, fim });
    });

    if (erros.length === 0) {
        normalizados.sort((a, b) => a.ini - b.ini);
        if (normalizados[0].ini !== 0) {
            erros.push('A grade deve iniciar exatamente às 00:00.');
        }
        if (normalizados[normalizados.length - 1].fim !== 1439) {
            erros.push('A grade deve terminar exatamente às 23:59.');
        }
        for (let i = 1; i < normalizados.length; i++) {
            const prev = normalizados[i - 1];
            const curr = normalizados[i];
            if (curr.ini < prev.fim) {
                erros.push(`Sobreposição entre ${prev.hora_inicio}–${prev.hora_fim} e ${curr.hora_inicio}–${curr.hora_fim}.`);
            } else if (curr.ini > prev.fim) {
                erros.push(`Lacuna sem definição entre ${prev.hora_fim} e ${curr.hora_inicio}.`);
            }
        }
        if (!temAgendavel) {
            erros.push('Inclua pelo menos um bloco de Serviço ou Hora Extra.');
        }
    }

    return { valid: erros.length === 0, erros, normalizados };
}

function atualizarEstiloDias() {
    document.querySelectorAll('.dia-pill').forEach(pill => {
        const cb = pill.querySelector('.dia-checkbox');
        if (cb.checked) {
            pill.style.borderColor = 'var(--color-primary)';
            pill.style.background = 'rgba(3, 90, 56, 0.1)';
        } else {
            pill.style.borderColor = 'var(--color-border)';
            pill.style.background = '#fff';
        }
    });
}

function sincronizarBlocosAtivosDaTela() {
    if (activeDay === null) return;
    const rows = Array.from(document.querySelectorAll('#blocosContainer .bloco-row'));
    scheduleByDay[activeDay] = rows.map(row => ({
        hora_inicio: row.querySelector('.bloco-inicio').value,
        hora_fim: row.querySelector('.bloco-fim').value,
        tipo: row.querySelector('.bloco-tipo').value,
    }));
}

function criarLinhaBloco(bloco) {
    const row = document.createElement('div');
    row.className = 'bloco-row';
    row.style = 'display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px; align-items: end; background: var(--color-surface); padding: 12px 14px; border-radius: var(--radius-md); border: 1px solid var(--color-border);';

    row.innerHTML = `
        <div>
            <label class="form-label" style="margin-bottom: 4px; font-size: 11px;">Hora Início *</label>
            <input type="time" class="form-control bloco-inicio" value="${bloco.hora_inicio}" required style="padding: 10px;">
        </div>
        <div>
            <label class="form-label" style="margin-bottom: 4px; font-size: 11px;">Hora Fim (máx 23:59) *</label>
            <input type="time" class="form-control bloco-fim" value="${bloco.hora_fim}" max="23:59" required style="padding: 10px;">
        </div>
        <div>
            <label class="form-label" style="margin-bottom: 4px; font-size: 11px;">Tipo de Período *</label>
            <select class="form-control bloco-tipo" required style="padding: 10px; font-weight: 600;">
                <option value="Servico" ${bloco.tipo === 'Servico' ? 'selected' : ''}>Serviço (Expediente Normal)</option>
                <option value="Hora Extra" ${bloco.tipo === 'Hora Extra' ? 'selected' : ''}>Hora Extra (Fora do Padrão)</option>
                <option value="Intervalo" ${bloco.tipo === 'Intervalo' ? 'selected' : ''}>Intervalo (Indisponível)</option>
            </select>
        </div>
        <div style="display: flex; justify-content: flex-end;">
            <button type="button" class="btn btn-danger btn-remove-bloco" style="padding: 10px 14px; font-size: 12px;" title="Remover bloco">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    `;

    row.querySelector('.btn-remove-bloco').addEventListener('click', () => {
        row.remove();
        sincronizarBlocosAtivosDaTela();
        renderAllViews();
    });

    row.querySelectorAll('input, select').forEach(el => {
        el.addEventListener('input', () => {
            sincronizarBlocosAtivosDaTela();
            renderTimelineETabsResumo();
        });
        el.addEventListener('change', () => {
            sincronizarBlocosAtivosDaTela();
            renderTimelineETabsResumo();
        });
    });

    return row;
}

function buildMiniTimelineHtml(blocos) {
    const { normalizados } = validarBlocosDoDia(blocos);
    const sorted = [...normalizados].sort((a, b) => a.ini - b.ini);
    let html = '';
    let cursor = 0;

    sorted.forEach(b => {
        if (b.ini > cursor) {
            const gapPct = ((b.ini - cursor) / 1439) * 100;
            html += `<div style="width:${gapPct}%;background:#D32F2F;" title="Lacuna: ${minutesToTime(cursor)}–${b.hora_inicio}"></div>`;
        }
        const start = Math.max(cursor, b.ini);
        if (b.fim > start) {
            const pct = ((b.fim - start) / 1439) * 100;
            html += `<div style="width:${pct}%;background:${corDoTipo(b.tipo)};border-right:1px solid rgba(255,255,255,0.35);" title="${labelDoTipo(b.tipo)}: ${b.hora_inicio}–${b.hora_fim}"></div>`;
            cursor = b.fim;
        }
    });

    if (cursor < 1439) {
        const endGapPct = ((1439 - cursor) / 1439) * 100;
        html += `<div style="width:${endGapPct}%;background:#D32F2F;" title="Lacuna até 23:59"></div>`;
    }
    return html;
}

function renderTabs() {
    const container = document.getElementById('dayTabsContainer');
    const editorWrapper = document.getElementById('dayEditorWrapper');
    const enabledDays = getEnabledDays();

    container.innerHTML = '';

    if (enabledDays.length === 0) {
        activeDay = null;
        editorWrapper.style.display = 'none';
        container.innerHTML = '<div style="font-size: 13px; color: var(--color-danger); font-weight: 600;"><i class="fa-solid fa-triangle-exclamation"></i> Marque pelo menos um dia da semana acima para configurar os horários.</div>';
        return;
    }

    editorWrapper.style.display = 'block';
    if (activeDay === null || !enabledDays.includes(activeDay)) {
        activeDay = enabledDays[0];
    }

    enabledDays.forEach(dia => {
        ensureDayInitialized(dia);
        const check = validarBlocosDoDia(scheduleByDay[dia]);
        const isActive = dia === activeDay;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.style = `
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 14px; border-radius: var(--radius-md); cursor: pointer;
            font-size: 12px; font-weight: 700; transition: all 0.2s;
            border: 1.5px solid ${isActive ? '#035A38' : (check.valid ? 'var(--color-border)' : '#D32F2F')};
            background: ${isActive ? '#035A38' : '#fff'};
            color: ${isActive ? '#fff' : 'var(--color-dark)'};
        `;
        const iconHtml = check.valid
            ? `<i class="fa-solid fa-circle-check" style="color: ${isActive ? '#61CE70' : '#035A38'};"></i>`
            : `<i class="fa-solid fa-triangle-exclamation" style="color: ${isActive ? '#FFD54F' : '#D32F2F'};"></i>`;

        btn.innerHTML = `${iconHtml} <span>${DIAS_CURTOS[dia]}</span>`;
        btn.addEventListener('click', () => {
            sincronizarBlocosAtivosDaTela();
            activeDay = dia;
            renderAllViews();
        });
        container.appendChild(btn);
    });
}

function renderActiveDayBlocks() {
    if (activeDay === null) return;
    ensureDayInitialized(activeDay);

    document.getElementById('activeDayTitle').innerHTML =
        `<i class="fa-solid fa-calendar-day text-primary"></i> Configurando: ${DIAS_NOMES[activeDay]}`;

    const container = document.getElementById('blocosContainer');
    container.innerHTML = '';
    scheduleByDay[activeDay].forEach(b => container.appendChild(criarLinhaBloco(b)));
}

function renderActiveDayTimeline() {
    if (activeDay === null) return;
    const bar = document.getElementById('timelineBar');
    const msg = document.getElementById('timelineValidationMsg');
    const blocos = scheduleByDay[activeDay] || [];
    const { valid, erros } = validarBlocosDoDia(blocos);

    bar.innerHTML = buildMiniTimelineHtml(blocos);

    if (valid) {
        msg.style.color = '#035A38';
        msg.innerHTML = `<i class="fa-solid fa-circle-check"></i> ${DIAS_NOMES[activeDay]}: grade válida (00:00 às 23:59 sem lacunas).`;
    } else {
        msg.style.color = 'var(--color-danger)';
        msg.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> ${DIAS_NOMES[activeDay]}: ${erros.join(' ')}`;
    }
}

function renderWeeklySummary() {
    const container = document.getElementById('weeklySummaryContainer');
    const enabledDays = getEnabledDays();
    container.innerHTML = '';

    if (enabledDays.length === 0) {
        container.innerHTML = '<small style="color: var(--color-mid);">Nenhum dia selecionado.</small>';
        return;
    }

    enabledDays.forEach(dia => {
        ensureDayInitialized(dia);
        const blocos = scheduleByDay[dia];
        const check = validarBlocosDoDia(blocos);
        const agendaveis = blocos.filter(b => b.tipo === 'Servico' || b.tipo === 'Hora Extra');

        const badgesHtml = agendaveis.map(b => {
            const color = b.tipo === 'Hora Extra' ? '#D97706' : '#035A38';
            const tag = b.tipo === 'Hora Extra' ? ' (HE)' : '';
            return `<span style="color:${color};font-size:11px;font-weight:700;">${b.hora_inicio}–${b.hora_fim}${tag}</span>`;
        }).join('<span style="color:var(--color-border);margin:0 4px;">•</span>');

        const row = document.createElement('div');
        row.style = `display: grid; grid-template-columns: 95px 1fr auto; gap: 12px; align-items: center; padding: 8px 12px; border-radius: 8px; background: ${dia === activeDay ? 'rgba(3,90,56,0.08)' : '#fff'}; border: 1px solid ${check.valid ? (dia === activeDay ? '#035A38' : 'var(--color-border)') : '#D32F2F'}; cursor: pointer;`;
        row.innerHTML = `
            <strong style="font-size: 12px; color: var(--color-dark);">
                ${check.valid ? '<i class="fa-solid fa-check" style="color:#035A38;"></i>' : '<i class="fa-solid fa-exclamation" style="color:#D32F2F;"></i>'}
                ${DIAS_CURTOS[dia]}
            </strong>
            <div>
                <div style="display:flex;height:10px;border-radius:4px;overflow:hidden;background:#F5C6CB;margin-bottom:4px;">
                    ${buildMiniTimelineHtml(blocos)}
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:4px;">${badgesHtml || '<small style="color:#D32F2F;">Sem horário de serviço/hora extra</small>'}</div>
            </div>
            <span style="font-size: 11px; color: var(--color-primary); font-weight: 600;">Editar</span>
        `;
        row.addEventListener('click', () => {
            sincronizarBlocosAtivosDaTela();
            activeDay = dia;
            renderAllViews();
        });
        container.appendChild(row);
    });
}

function renderTimelineETabsResumo() {
    renderTabs();
    renderActiveDayTimeline();
    renderWeeklySummary();
}

function renderAllViews() {
    atualizarEstiloDias();
    renderTabs();
    renderActiveDayBlocks();
    renderActiveDayTimeline();
    renderWeeklySummary();
}

function selecionarDias(lista) {
    sincronizarBlocosAtivosDaTela();
    document.querySelectorAll('.dia-checkbox').forEach(cb => {
        cb.checked = lista.includes(Number(cb.value));
        if (cb.checked) {
            ensureDayInitialized(Number(cb.value));
        }
    });
    renderAllViews();
}

function adicionarBloco() {
    if (activeDay === null) return;
    sincronizarBlocosAtivosDaTela();
    const atuais = scheduleByDay[activeDay] || [];
    let inicio = '00:00';
    let fim = '23:59';
    let tipo = 'Servico';

    if (atuais.length > 0) {
        const ultimo = atuais[atuais.length - 1];
        inicio = ultimo.hora_fim && ultimo.hora_fim !== '23:59' ? ultimo.hora_fim : '08:00';
        tipo = ultimo.tipo === 'Intervalo' ? 'Servico' : 'Intervalo';
    }

    atuais.push({ hora_inicio: inicio, hora_fim: fim, tipo });
    scheduleByDay[activeDay] = atuais;
    renderAllViews();
}

function aplicarPresetNoDia(chave) {
    if (activeDay === null || !PRESETS[chave]) return;
    scheduleByDay[activeDay] = cloneBlocos(PRESETS[chave]);
    renderAllViews();
}

function copiarDiaPara(diasAlvo) {
    if (activeDay === null) return;
    sincronizarBlocosAtivosDaTela();
    const enabled = getEnabledDays();
    const origem = cloneBlocos(scheduleByDay[activeDay] || []);
    let copiados = 0;

    diasAlvo.forEach(d => {
        if (enabled.includes(d) && d !== activeDay) {
            scheduleByDay[d] = cloneBlocos(origem);
            copiados++;
        }
    });
    renderAllViews();
    if (copiados > 0) {
        alert(`Horários de ${DIAS_NOMES[activeDay]} aplicados a ${copiados} outro(s) dia(s) selecionado(s).`);
    }
}

function copiarDiaParaTodos() {
    copiarDiaPara(getEnabledDays());
}

function autocompletarIntervalos() {
    if (activeDay === null) return;
    sincronizarBlocosAtivosDaTela();
    const atuais = scheduleByDay[activeDay] || [];
    const agendaveis = [];

    for (const b of atuais) {
        if (b.tipo !== 'Servico' && b.tipo !== 'Hora Extra') continue;
        if (b.hora_fim === '00:00') {
            alert('Corrija o horário final 00:00 para 23:59 antes de auto-completar.');
            return;
        }
        const ini = timeToMinutes(b.hora_inicio);
        const fim = timeToMinutes(b.hora_fim);
        if (ini === null || fim === null || ini >= fim) {
            alert(`Bloco inválido (${b.hora_inicio} – ${b.hora_fim}). Ajuste antes de auto-completar.`);
            return;
        }
        agendaveis.push({ ini, fim, tipo: b.tipo });
    }

    if (agendaveis.length === 0) {
        alert('Adicione pelo menos um bloco do tipo "Serviço" ou "Hora Extra" neste dia antes de preencher os intervalos.');
        return;
    }

    agendaveis.sort((a, b) => a.ini - b.ini);
    for (let i = 1; i < agendaveis.length; i++) {
        if (agendaveis[i].ini < agendaveis[i - 1].fim) {
            alert('Existem blocos de Serviço/Hora Extra sobrepostos. Corrija a sobreposição antes de auto-completar.');
            return;
        }
    }

    const completo = [];
    let cursor = 0;

    for (const s of agendaveis) {
        if (s.ini > cursor) {
            completo.push({ hora_inicio: minutesToTime(cursor), hora_fim: minutesToTime(s.ini), tipo: 'Intervalo' });
        }
        completo.push({ hora_inicio: minutesToTime(s.ini), hora_fim: minutesToTime(s.fim), tipo: s.tipo });
        cursor = s.fim;
    }

    if (cursor < 1439) {
        completo.push({ hora_inicio: minutesToTime(cursor), hora_fim: '23:59', tipo: 'Intervalo' });
    }

    scheduleByDay[activeDay] = completo;
    renderAllViews();
}

document.querySelectorAll('.dia-checkbox').forEach(cb => {
    cb.addEventListener('change', () => {
        sincronizarBlocosAtivosDaTela();
        const dia = Number(cb.value);
        if (cb.checked) {
            ensureDayInitialized(dia);
            activeDay = dia;
        }
        renderAllViews();
    });
});

document.getElementById('formFaixaHoras').addEventListener('submit', function(e) {
    sincronizarBlocosAtivosDaTela();
    const enabledDays = getEnabledDays();

    if (enabledDays.length === 0) {
        e.preventDefault();
        alert('Selecione pelo menos um dia da semana para agendamento.');
        return;
    }

    const payload = {};
    for (const dia of enabledDays) {
        ensureDayInitialized(dia);
        const check = validarBlocosDoDia(scheduleByDay[dia]);
        if (!check.valid) {
            e.preventDefault();
            activeDay = dia;
            renderAllViews();
            alert(`Corrija a grade de ${DIAS_NOMES[dia]} antes de salvar:\n\n- ${check.erros.join('\n- ')}`);
            return;
        }
        payload[dia] = check.normalizados.map(b => ({
            hora_inicio: b.hora_inicio,
            hora_fim: b.hora_fim,
            tipo: b.tipo
        }));
    }

    document.getElementById('blocos_por_dia_json').value = JSON.stringify(payload);
});

// Inicialização
renderAllViews();
</script>
