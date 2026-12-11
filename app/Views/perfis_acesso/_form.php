<?php
$isEdit = isset($perfil) && !empty($perfil);
$isAdminMaster = $isEdit && !empty($perfil['is_admin_master']);
$formAction = $isEdit ? (BASE_URL . '/perfis/update') : (BASE_URL . '/perfis/store');

$permissoesSelecionadas = [];
if ($isEdit) {
    $permissoesSelecionadas = $perfil['permissoes'] ?? [];
} elseif (!empty($perfilBase)) {
    $permissoesSelecionadas = $perfilBase['permissoes'] ?? [];
}

$nomeInicial = $isEdit
    ? ($perfil['nome'] ?? '')
    : (!empty($perfilBase) ? ($perfilBase['nome'] . ' - Personalizado') : '');
$descricaoInicial = $isEdit
    ? ($perfil['descricao'] ?? '')
    : (!empty($perfilBase) ? ('Baseado no perfil ' . $perfilBase['nome'] . '.') : '');

// Mapa de perfil_id -> array de permissões para cópia instantânea no front-end
$mapaModelos = [];
foreach (($perfisModelo ?? []) as $pm) {
    $mapaModelos[(int)$pm['id']] = [
        'nome' => $pm['nome'],
        'permissoes' => $pm['permissoes'] ?? [],
    ];
}
?>

<div class="panel">
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <h3 style="margin: 0;"><?= $isEdit ? 'Editar Perfil de Acesso' : 'Novo Perfil de Acesso' ?></h3>
            <p style="color: var(--color-mid); font-size: 13px; margin-top: 4px;">
                Configure exatamente o que este perfil pode visualizar, cadastrar, editar ou executar no sistema.
            </p>
        </div>
        <a href="<?= BASE_URL ?>/perfis" class="btn btn-secondary" style="padding: 8px 16px; font-size: 12px;">
            <i class="fa-solid fa-arrow-left"></i> Voltar
        </a>
    </div>

    <?php if ($isAdminMaster): ?>
        <div style="background: rgba(3, 90, 56, 0.08); border-left: 4px solid #035A38; padding: 12px 16px; border-radius: var(--radius-sm); margin-bottom: 1.5rem; font-size: 13px; color: var(--color-dark);">
            <i class="fa-solid fa-shield-halved text-primary"></i>
            <strong>Perfil Administrador Principal:</strong> todas as permissões administrativas são mantidas protegidas automaticamente para evitar bloqueio do sistema. Você pode editar a descrição ou habilitar <strong>Atuar como Técnico em Campo</strong> caso o administrador também realize atendimentos.
        </div>
    <?php endif; ?>

    <form action="<?= $formAction ?>" method="POST" id="formPerfilAcesso">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int)$perfil['id'] ?>">
        <?php endif; ?>

        <!-- Dados Básicos do Perfil -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 1.25rem;">
            <div class="form-group">
                <label class="form-label" for="nome">Nome do Perfil *</label>
                <input type="text" name="nome" id="nome" class="form-control" required minlength="2"
                       value="<?= htmlspecialchars($nomeInicial) ?>"
                       placeholder="Ex: Supervisor Técnico, Assistente Operacional, Técnico Substituto">
            </div>

            <div class="form-group">
                <label class="form-label" for="descricao">Descrição (Opcional)</label>
                <input type="text" name="descricao" id="descricao" class="form-control"
                       value="<?= htmlspecialchars($descricaoInicial) ?>"
                       placeholder="Ex: Supervisor que também realiza serviços em campo">
            </div>

            <?php if ($isEdit && !$isAdminMaster): ?>
            <div class="form-group">
                <label class="form-label" for="ativo">Status *</label>
                <select name="ativo" id="ativo" class="form-control" required>
                    <option value="1" <?= (int)$perfil['ativo'] === 1 ? 'selected' : '' ?>>Ativo</option>
                    <option value="0" <?= (int)$perfil['ativo'] === 0 ? 'selected' : '' ?>>Inativo</option>
                </select>
            </div>
            <?php endif; ?>
        </div>

        <!-- Barra de Cópia / Clonagem Rápida de Permissões -->
        <?php if (!$isAdminMaster): ?>
        <div style="background: var(--color-surface); padding: 16px 18px; border-radius: var(--radius-md); border: 1px solid var(--color-border); border-left: 4px solid var(--color-primary); margin-bottom: 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 14px;">
                <div style="flex: 1; min-width: 240px;">
                    <label class="form-label" for="selectPerfilBase" style="margin-bottom: 6px;">
                        <i class="fa-regular fa-copy text-primary"></i> Copiar Permissões de um Perfil Existente
                    </label>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <select id="selectPerfilBase" class="form-control" style="flex: 1; min-width: 210px; padding: 10px 12px;">
                            <option value="">Selecione um perfil base para copiar...</option>
                            <?php foreach (($perfisModelo ?? []) as $pm): ?>
                                <?php if ($isEdit && (int)$pm['id'] === (int)$perfil['id']) continue; ?>
                                <option value="<?= (int)$pm['id'] ?>" <?= (!empty($perfilBase) && (int)$perfilBase['id'] === (int)$pm['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pm['nome'] . ' (' . count($pm['permissoes']) . ' permissões)') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-primary" style="padding: 10px 18px; font-size: 12px;" onclick="copiarPermissoesDoModelo()">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Copiar Permissões
                        </button>
                    </div>
                </div>

                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-secondary" style="padding: 8px 12px; font-size: 11px;" onclick="aplicarSomenteLeitura()" title="Marca apenas as permissões de visualização em todos os módulos">
                        <i class="fa-solid fa-eye"></i> Somente Visualização
                    </button>
                    <button type="button" class="btn btn-secondary" style="padding: 8px 12px; font-size: 11px;" onclick="marcarTodasPermissoes(true)">
                        <i class="fa-solid fa-check-double"></i> Marcar Tudo
                    </button>
                    <button type="button" class="btn btn-secondary" style="padding: 8px 12px; font-size: 11px;" onclick="marcarTodasPermissoes(false)">
                        <i class="fa-solid fa-eraser"></i> Limpar
                    </button>
                </div>
            </div>
            <div id="copyFeedback" style="display: none; margin-top: 10px; font-size: 12px; font-weight: 600; color: #035A38;"></div>
        </div>
        <?php endif; ?>

        <!-- Cabeçalho da Matriz + Contador -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 1rem;">
            <h4 style="margin: 0; color: var(--color-primary-dark);">
                <i class="fa-solid fa-sliders"></i> Matriz de Permissões por Módulo *
            </h4>
            <span id="permCounterBadge" class="badge" style="color: #035A38; font-size: 12px;">
                0 permissões selecionadas
            </span>
        </div>

        <!-- Cards dos Módulos -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 18px; margin-bottom: 2rem;">
            <?php foreach ($catalogo as $modKey => $mod): ?>
            <div class="perm-module-card" data-module="<?= htmlspecialchars($modKey) ?>" style="background: var(--color-surface); border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 16px; display: flex; flex-direction: column;">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--color-border); padding-bottom: 10px; margin-bottom: 12px; gap: 8px;">
                    <div>
                        <strong style="color: var(--color-primary-dark); font-size: 14px; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid <?= htmlspecialchars($mod['icone']) ?> text-primary"></i>
                            <?= htmlspecialchars($mod['titulo']) ?>
                        </strong>
                        <small style="color: var(--color-mid); font-size: 11px; display: block; margin-top: 2px;">
                            <?= htmlspecialchars($mod['descricao']) ?>
                        </small>
                    </div>
                    <?php if (!$isAdminMaster): ?>
                    <button type="button" class="btn btn-secondary" style="padding: 4px 8px; font-size: 10px; white-space: nowrap;" onclick="alternarModulo('<?= htmlspecialchars($modKey) ?>')">
                        Todos
                    </button>
                    <?php endif; ?>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach ($mod['permissoes'] as $permKey => $permInfo): ?>
                        <?php
                            $isChecked = in_array($permKey, $permissoesSelecionadas, true);
                            $isLocked = $isAdminMaster && $permKey !== 'servicos.atuar_tecnico';
                            $isEspecialTecnico = ($permKey === 'servicos.atuar_tecnico');
                        ?>
                        <label style="display: flex; align-items: flex-start; gap: 10px; padding: 8px 10px; border-radius: 8px; background: <?= $isEspecialTecnico ? 'rgba(3, 90, 56, 0.08)' : '#fff' ?>; border: 1px solid <?= $isEspecialTecnico ? 'var(--color-primary)' : 'var(--color-border)' ?>; cursor: <?= $isLocked ? 'not-allowed' : 'pointer' ?>; opacity: <?= $isLocked ? '0.85' : '1' ?>;">
                            <input type="checkbox"
                                   name="permissoes[]"
                                   value="<?= htmlspecialchars($permKey) ?>"
                                   class="perm-checkbox"
                                   data-module="<?= htmlspecialchars($modKey) ?>"
                                   <?= ($isChecked || $isLocked) ? 'checked' : '' ?>
                                   <?= $isLocked ? 'onclick="return false;"' : '' ?>
                                   style="margin-top: 3px; accent-color: #035A38; width: 16px; height: 16px; flex-shrink: 0;">
                            <div>
                                <div style="font-size: 13px; font-weight: 600; color: var(--color-dark);">
                                    <?= htmlspecialchars($permInfo['label']) ?>
                                    <?php if ($isEspecialTecnico): ?>
                                        <span style="color: var(--color-border); margin: 0 4px;">•</span><span class="badge" style="color: #035A38; font-size: 10px;">Campo / Turno</span>
                                    <?php endif; ?>
                                </div>
                                <small style="display: block; color: var(--color-mid); font-size: 11px; line-height: 1.35; margin-top: 2px;">
                                    <?= htmlspecialchars($permInfo['hint']) ?>
                                </small>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div style="display: flex; gap: 12px; flex-wrap: wrap; border-top: 1px solid var(--color-border); padding-top: 1.5rem;">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> <?= $isEdit ? 'Atualizar Perfil de Acesso' : 'Salvar Novo Perfil de Acesso' ?>
            </button>
            <a href="<?= BASE_URL ?>/perfis" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<script>
const PERFIS_MODELO = <?= json_encode($mapaModelos, JSON_UNESCAPED_UNICODE) ?>;
const PERMISSOES_SOMENTE_LEITURA = [
    'dashboard.ver',
    'dashboard.visao_geral',
    'servicos.ver_todos',
    'servicos.pdf',
    'veiculos.ver',
    'itens.ver',
    'faixas.ver',
    'usuarios.ver'
];

function atualizarContadorPermissoes() {
    const checkboxes = document.querySelectorAll('.perm-checkbox');
    const marcadas = Array.from(checkboxes).filter(cb => cb.checked).length;
    const badge = document.getElementById('permCounterBadge');
    if (badge) {
        badge.textContent = `${marcadas} de ${checkboxes.length} permissões selecionadas`;
    }
}

function mostrarFeedbackCopia(texto) {
    const el = document.getElementById('copyFeedback');
    if (!el) return;
    el.style.display = 'block';
    el.innerHTML = `<i class="fa-solid fa-circle-check"></i> ${texto}`;
}

function aplicarListaPermissoes(lista) {
    const set = new Set(lista);
    document.querySelectorAll('.perm-checkbox').forEach(cb => {
        cb.checked = set.has(cb.value);
    });
    atualizarContadorPermissoes();
}

function copiarPermissoesDoModelo() {
    const select = document.getElementById('selectPerfilBase');
    if (!select || !select.value) {
        alert('Selecione um perfil base na lista antes de copiar.');
        return;
    }
    const modelo = PERFIS_MODELO[select.value];
    if (!modelo) return;

    aplicarListaPermissoes(modelo.permissoes || []);
    mostrarFeedbackCopia(`Permissões copiadas de "${modelo.nome}" (${(modelo.permissoes || []).length} permissões). Agora basta habilitar ou desabilitar o que desejar!`);
}

function aplicarSomenteLeitura() {
    aplicarListaPermissoes(PERMISSOES_SOMENTE_LEITURA);
    mostrarFeedbackCopia('Modelo "Somente Visualização" aplicado (consulta em todos os módulos sem criar/editar/excluir).');
}

function marcarTodasPermissoes(marcar) {
    document.querySelectorAll('.perm-checkbox').forEach(cb => {
        cb.checked = marcar;
    });
    atualizarContadorPermissoes();
    mostrarFeedbackCopia(marcar ? 'Todas as permissões foram marcadas.' : 'Todas as permissões foram desmarcadas.');
}

function alternarModulo(modKey) {
    const cbs = Array.from(document.querySelectorAll(`.perm-checkbox[data-module="${modKey}"]`));
    const todasMarcadas = cbs.every(cb => cb.checked);
    cbs.forEach(cb => { cb.checked = !todasMarcadas; });
    atualizarContadorPermissoes();
}

document.querySelectorAll('.perm-checkbox').forEach(cb => {
    cb.addEventListener('change', atualizarContadorPermissoes);
});

document.getElementById('formPerfilAcesso').addEventListener('submit', function(e) {
    const marcadas = Array.from(document.querySelectorAll('.perm-checkbox')).filter(cb => cb.checked).length;
    if (marcadas === 0) {
        e.preventDefault();
        alert('Selecione pelo menos uma permissão antes de salvar o perfil.');
    }
});

document.addEventListener('DOMContentLoaded', atualizarContadorPermissoes);
</script>
