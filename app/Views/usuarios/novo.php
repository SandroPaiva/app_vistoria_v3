<div class="panel">
    <div style="margin-bottom: 1.5rem;">
        <h3 style="margin: 0;">Cadastrar Novo Usuário</h3>
        <p style="color: var(--color-mid); font-size: 13px;">Preencha os dados do novo colaborador e atribua um perfil de acesso.</p>
    </div>

    <form action="<?= BASE_URL ?>/usuarios/store" method="POST">
        <div class="form-group">
            <label class="form-label" for="nome_completo">Nome Completo *</label>
            <input type="text" name="nome_completo" id="nome_completo" class="form-control" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="email">E-mail *</label>
            <input type="email" name="email" id="email" class="form-control" required>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
            <div class="form-group">
                <label class="form-label" for="login">Login de Acesso *</label>
                <input type="text" name="login" id="login" class="form-control" required autocomplete="new-password">
            </div>

            <div class="form-group">
                <label class="form-label" for="senha">Senha *</label>
                <input type="password" name="senha" id="senha" class="form-control" required autocomplete="new-password">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="perfil_id">Perfil de Acesso *</label>
            <select name="perfil_id" id="perfil_id" class="form-control" required>
                <option value="">Selecione o perfil de acesso...</option>
                <?php foreach ($perfisAcesso as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" data-is-tecnico="<?= !empty($p['is_tecnico']) ? '1' : '0' ?>">
                        <?= htmlspecialchars($p['nome'] . (!empty($p['is_tecnico']) ? ' (Atua como Técnico)' : '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (\app\Models\PerfilAcesso::can('perfis.gerenciar')): ?>
                <small style="display: block; margin-top: 5px; color: var(--color-mid);">
                    Precisa de um perfil personalizado? <a href="<?= BASE_URL ?>/perfis/novo" style="color: var(--color-primary); font-weight: 600;">Criar ou clonar perfil de acesso</a>.
                </small>
            <?php endif; ?>
        </div>

        <!-- Seleção de Faixa de Horas (exibida para qualquer perfil que possua permissão de atuar como Técnico) -->
        <div class="form-group" id="faixaHorasGroup" style="display: none; background: var(--color-surface); padding: 16px; border-radius: var(--radius-md); border-left: 4px solid var(--color-primary);">
            <label class="form-label" for="faixa_horas_id">
                <i class="fa-solid fa-clock text-primary"></i> Faixa de Horas / Turno de Trabalho <?= !empty($faixasHoras) ? '*' : '' ?>
            </label>
            <?php if (empty($faixasHoras)): ?>
                <p style="font-size: 13px; color: var(--color-warning); margin: 0;">
                    <i class="fa-solid fa-triangle-exclamation"></i> Nenhuma faixa de horas ativa cadastrada ainda.
                    <a href="<?= BASE_URL ?>/faixas-horas/novo" style="color: var(--color-primary); font-weight: 700;">Cadastre uma faixa de horas aqui</a> para liberar este usuário nos agendamentos.
                </p>
            <?php else: ?>
                <select name="faixa_horas_id" id="faixa_horas_id" class="form-control">
                    <option value="">Selecione a faixa de horas de trabalho...</option>
                    <?php foreach ($faixasHoras as $fh): ?>
                        <option value="<?= (int)$fh['id'] ?>">
                            <?= htmlspecialchars(\app\Models\FaixaHora::formatOptionSummary($fh)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small style="display: block; margin-top: 6px; color: var(--color-mid);">
                    Define em quais dias da semana e horários este colaborador ficará disponível como Técnico Designado.
                </small>
            <?php endif; ?>
        </div>

        <div style="margin-top: 2rem;">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Salvar Usuário</button>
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
