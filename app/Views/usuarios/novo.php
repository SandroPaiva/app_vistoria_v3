<div class="panel">
    <div style="margin-bottom: 1.5rem;">
        <h3 style="margin: 0;">Cadastrar Novo Usuário</h3>
        <p style="color: var(--color-mid); font-size: 13px;">Preencha os dados do novo operador ou técnico.</p>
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
            <label class="form-label" for="perfil_acesso">Perfil de Acesso *</label>
            <select name="perfil_acesso" id="perfil_acesso" class="form-control" required>
                <option value="">Selecione o nível de permissão...</option>
                <?php if ($_SESSION['user_profile'] === 'Administrador'): ?>
                    <option value="Administrador">Administrador</option>
                    <option value="Gerente">Gerente</option>
                <?php endif; ?>
                <option value="Supervisor">Supervisor</option>
                <option value="Técnico">Técnico</option>
            </select>
        </div>

        <!-- Seleção de Faixa de Horas (somente para perfil Técnico) -->
        <div class="form-group" id="faixaHorasGroup" style="display: none; background: var(--color-surface); padding: 16px; border-radius: var(--radius-md); border-left: 4px solid var(--color-primary);">
            <label class="form-label" for="faixa_horas_id">
                <i class="fa-solid fa-clock text-primary"></i> Faixa de Horas / Turno do Técnico <?= !empty($faixasHoras) ? '*' : '' ?>
            </label>
            <?php if (empty($faixasHoras)): ?>
                <p style="font-size: 13px; color: var(--color-warning); margin: 0;">
                    <i class="fa-solid fa-triangle-exclamation"></i> Nenhuma faixa de horas ativa cadastrada ainda.
                    <a href="<?= BASE_URL ?>/faixas-horas/novo" style="color: var(--color-primary); font-weight: 700;">Cadastre uma faixa de horas aqui</a> para liberar o técnico nos agendamentos.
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
                    Define em quais dias da semana e horários este técnico ficará disponível para agendamento de serviços.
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
    const perfilSelect = document.getElementById('perfil_acesso');
    const faixaGroup = document.getElementById('faixaHorasGroup');
    const faixaSelect = document.getElementById('faixa_horas_id');

    function toggleFaixaHoras() {
        const isTecnico = perfilSelect.value === 'Técnico';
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
