<div class="panel">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 15px;">
        <div>
            <h3 style="margin: 0;">Lista de Usuários</h3>
            <p style="color: var(--color-mid); font-size: 13px; margin-top: 4px;">Gerencie o acesso, perfis personalizados, faixas de horas e status operacional dos colaboradores.</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php if (\app\Models\PerfilAcesso::can('perfis.gerenciar')): ?>
                <a href="<?= BASE_URL ?>/perfis" class="btn btn-secondary" style="padding: 10px 16px; font-size: 12px;"><i class="fa-solid fa-user-shield"></i> Personalizar Perfis</a>
            <?php endif; ?>
            <?php if (\app\Models\PerfilAcesso::can('usuarios.criar')): ?>
                <a href="<?= BASE_URL ?>/usuarios/novo" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Novo Usuário</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome Completo</th>
                    <th>Email</th>
                    <th>Login</th>
                    <th>Perfil</th>
                    <th>Faixa de Horas</th>
                    <th>Status</th>
                    <th>Data Alteração</th>
                    <?php if (\app\Models\PerfilAcesso::canAny(['usuarios.editar', 'usuarios.status'])): ?>
                        <th>Ações</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $colCount = \app\Models\PerfilAcesso::canAny(['usuarios.editar', 'usuarios.status']) ? 9 : 8; ?>
                <?php if (empty($usuarios)): ?>
                    <tr><td colspan="<?= $colCount ?>" style="text-align: center;">Nenhum usuário cadastrado.</td></tr>
                <?php endif; ?>
                <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><?= (int)$u['id'] ?></td>
                    <td><strong><?= htmlspecialchars($u['nome_completo']) ?></strong></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['login']) ?></td>
                    <td>
                        <span class="badge" style="color: <?= !empty($u['perfil_ativo']) ? 'var(--color-dark-mid)' : 'var(--color-danger)' ?>;">
                            <?= htmlspecialchars($u['perfil_nome_atual'] ?? $u['perfil_acesso']) ?><?= empty($u['perfil_ativo']) ? ' (Inativo)' : '' ?>
                        </span>
                    </td>
                    <td>
                        <?php if (!empty($u['atua_como_tecnico'])): ?>
                            <?php if (!empty($u['faixa_horas_nome'])): ?>
                                <span class="badge" style="color: <?= !empty($u['faixa_horas_ativo']) ? 'var(--color-primary)' : 'var(--color-mid)' ?>; font-size: 11px;">
                                    <i class="fa-solid fa-clock"></i> <?= htmlspecialchars($u['faixa_horas_nome']) ?><?= empty($u['faixa_horas_ativo']) ? ' (Inativa)' : '' ?>
                                </span>
                            <?php else: ?>
                                <span class="badge" style="color: var(--color-warning-text); font-size: 11px;">Sem faixa definida</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: var(--color-mid);">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$u['ativo'] === 1): ?>
                            <span class="status-circle status-active" title="Ativo" data-status="ativo"><i class="fa-solid fa-check"></i></span>
                        <?php else: ?>
                            <span class="status-circle status-inactive" title="Inativo" data-status="inativo"><i class="fa-solid fa-xmark"></i></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= !empty($u['data_alteracao']) ? date('d/m/Y H:i', strtotime($u['data_alteracao'])) : '-' ?>
                    </td>
                    <?php if (\app\Models\PerfilAcesso::canAny(['usuarios.editar', 'usuarios.status'])): ?>
                    <td>
                        <?php if (\app\Models\PerfilAcesso::can('usuarios.editar')): ?>
                            <a href="<?= BASE_URL ?>/usuarios/editar/<?= (int)$u['id'] ?>" class="btn btn-secondary" style="padding: 4px 10px; font-size: 11px;" title="Editar"><i class="fa-solid fa-edit"></i></a>
                        <?php endif; ?>
                        <?php if (\app\Models\PerfilAcesso::can('usuarios.status')): ?>
                            <?php if ((int)$u['ativo'] === 1): ?>
                                <a href="<?= BASE_URL ?>/usuarios/desativar/<?= (int)$u['id'] ?>" class="btn btn-danger" style="padding: 4px 10px; font-size: 11px;" onclick="return confirm('Deseja realmente desativar este usuário?')" title="Desativar"><i class="fa-solid fa-ban"></i></a>
                            <?php else: ?>
                                <a href="<?= BASE_URL ?>/usuarios/ativar/<?= (int)$u['id'] ?>" class="btn btn-reativar" style="padding: 4px 10px; font-size: 11px;" onclick="return confirm('Deseja reativar este usuário?')" title="Reativar"><i class="fa-solid fa-check"></i> Reativar</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
