<?php
$perfilIdAtual = !empty($usuario['perfil_id'])
    ? (int)$usuario['perfil_id']
    : (int)($perfilAtualUsuario['id'] ?? 0);
$atuaComoTecnicoInicial = !empty($perfilAtualUsuario['is_tecnico']);
?>
<div class="panel">
    <div style="margin-bottom: 1.5rem;">
        <h3 style="margin: 0;">Editar Usuário</h3>
        <p style="color: var(--color-mid); font-size: 13px;">Atualize os dados do colaborador, perfil de acesso e turno de trabalho.</p>
    </div>

    <form action="<?= BASE_URL ?>/usuarios/update" method="POST">
        <input type="hidden" name="id" value="<?= htmlspecialchars((string)$usuario['id']) ?>">

        <div class="form-group">
            <label class="form-label" for="nome_completo">Nome Completo *</label>
            <input type="text" name="nome_completo" id="nome_completo" class="form-control" value="<?= htmlspecialchars($usuario['nome_completo']) ?>" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="email">E-mail *</label>
            <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($usuario['email']) ?>" required>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
            <div class="form-group">
                <label class="form-label" for="login">Login de Acesso *</label>
                <input type="text" name="login" id="login" class="form-control" value="<?= htmlspecialchars($usuario['login']) ?>" required autocomplete="new-password">
            </div>

            <div class="form-group">
                <label class="form-label" for="senha">Senha</label>
                <input type="password" name="senha" id="senha" class="form-control" placeholder="Deixe em branco para não alterar" autocomplete="new-password">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
            <div class="form-group">
                <label class="form-label" for="perfil_id">Perfil de Acesso *</label>
                <select name="perfil_id" id="perfil_id" class="form-control" required>
                    <option value="">Selecione o perfil de acesso...</option>
                    <?php foreach ($perfisAcesso as $p): ?>
                        <?php
                            $inativoTag = (int)$p['ativo'] === 0 ? ' [INATIVO]' : '';
                            $tecTag = !empty($p['is_tecnico']) ? ' (Atua como Técnico)' : '';
                        ?>
                        <option value="<?= (int)$p['id'] ?>"
                                data-is-tecnico="<?= !empty($p['is_tecnico']) ? '1' : '0' ?>"
                                <?= $perfilIdAtual === (int)$p['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nome'] . $inativoTag . $tecTag) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="ativo">Status do Usuário *</label>
                <select name="ativo" id="ativo" class="form-control" required>
                    <option value="1" <?= (int)$usuario['ativo'] === 1 ? 'selected' : '' ?>>Ativo</option>
                    <option value="0" <?= (int)$usuario['ativo'] === 0 ? 'selected' : '' ?>>Inativo</option>
                </select>
            </div>
        </div>

        <!-- Seleção de Faixa de Horas (exibida para qualquer perfil que atue como Técnico) -->
        <div class="form-group" id="faixaHorasGroup" style="display: <?= $atuaComoTecnicoInicial ? 'block' : 'none' ?>; background: var(--color-surface); padding: 16px; border-radius: var(--radius-md); border-left: 4px solid var(--color-primary);">
            <label class="form-label" for="faixa_horas_id">
                <i class="fa-solid fa-clock text-primary"></i> Faixa de Horas / Turno de Trabalho <?= !empty($faixasHoras) ? '*' : '' ?>
            </label>
            <?php if (empty($faixasHoras)): ?>
                <p style="font-size: 13px; color: var(--color-warning); margin: 0;">
                    <i class="fa-solid fa-triangle-exclamation"></i> Nenhuma faixa de horas ativa cadastrada ainda.
                    <a href="<?= BASE_URL ?>/faixas-horas/novo" style="color: var(--color-primary); font-weight: 700;">Cadastre uma faixa de horas aqui</a>.
                </p>
            <?php else: ?>
                <select name="faixa_horas_id" id="faixa_horas_id" class="form-control">
                    <option value="">Selecione a faixa de horas de trabalho...</option>
                    <?php foreach ($faixasHoras as $fh): ?>
                        <?php
                            $summary = \app\Models\FaixaHora::formatOptionSummary($fh);
                            if ((int)$fh['ativo'] === 0) {
                                $summary = '[INATIVA] ' . $summary;
                            }
                        ?>
                        <option value="<?= (int)$fh['id'] ?>" <?= ((int)($usuario['faixa_horas_id'] ?? 0) === (int)$fh['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($summary) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small style="display: block; margin-top: 6px; color: var(--color-mid);">
                    Define em quais dias da semana e horários este colaborador ficará disponível como Técnico Designado.
                </small>
            <?php endif; ?>
        </div>

        <div style="margin-top: 2rem;">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Atualizar Usuário</button>
            <a href="<?= BASE_URL ?>/usuarios" class="btn btn-secondary" style="margin-left: 10px;">Cancelar</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const perfilSelect = document.getElementById('perfil_id');
    const faixaGroup = document.getElementById('faixaHorasGroup');
    const faixaSelect = document.getElementById('faixa_horas_id');

    function toggleFaixaHoras() {
        const selectedOpt = perfilSelect.options[perfilSelect.selectedIndex];
        const isTecnico = selectedOpt && selectedOpt.dataset.isTecnico === '1';
        faixaGroup.style.display = isTecnico ? 'block' : 'none';
        if (faixaSelect) {
            faixaSelect.required = isTecnico;
            if (!isTecnico) {
                faixaSelect.value = '';
            }
        }
    }

    perfilSelect.addEventListener('change', toggleFaixaHoras);
    toggleFaixaHoras();
});
</script>
