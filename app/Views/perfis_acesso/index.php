<div class="panel">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 15px;">
        <div>
            <h3 style="margin: 0;">Perfis de Acesso e Permissões</h3>
            <p style="color: var(--color-mid); font-size: 13px; margin: 4px 0 0 0;">
                Personalize as permissões dos perfis existentes, crie novos perfis sob medida ou clone um perfil base com um clique.
            </p>
        </div>
        <a href="<?= BASE_URL ?>/perfis/novo" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Novo Perfil de Acesso</a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Perfil de Acesso</th>
                    <th>Tipo / Papel</th>
                    <th>Permissões</th>
                    <th>Usuários</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($perfis)): ?>
                    <tr><td colspan="7" style="text-align: center;">Nenhum perfil cadastrado.</td></tr>
                <?php endif; ?>
                <?php foreach ($perfis as $p): ?>
                <tr>
                    <td><?= (int)$p['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($p['nome']) ?></strong>
                        <?php if (!empty($p['descricao'])): ?>
                            <small style="display: block; color: var(--color-mid);"><?= htmlspecialchars($p['descricao']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <?php if (!empty($p['is_admin_master'])): ?>
                                <span class="badge" style="color: #013320; font-size: 11px;"><i class="fa-solid fa-crown"></i> Master</span>
                            <?php elseif (!empty($p['is_sistema'])): ?>
                                <span class="badge" style="color: var(--color-dark-mid); font-size: 11px;">Padrão</span>
                            <?php else: ?>
                                <span class="badge" style="color: #0277BD; font-size: 11px;">Personalizado</span>
                            <?php endif; ?>

                            <?php if (!empty($p['is_tecnico'])): ?>
                                <span style="color: var(--color-border);">•</span>
                                <span class="badge" style="color: #035A38; font-size: 11px;" title="Usuários deste perfil possuem Faixa de Horas e aparecem como Técnico Designado">
                                    <i class="fa-solid fa-wrench"></i> Atua como Técnico
                                </span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <span class="badge" style="color: var(--color-primary); font-size: 12px;">
                            <?= (int)$p['total_permissoes'] ?> / <?= (int)$totalPermissoesSistema ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge" style="color: var(--color-dark-mid); font-size: 12px;">
                            <i class="fa-solid fa-users"></i> <?= (int)$p['total_usuarios_ativos'] ?> ativo(s)
                            <?php if ((int)$p['total_usuarios'] > (int)$p['total_usuarios_ativos']): ?>
                                (<?= (int)$p['total_usuarios'] ?> total)
                            <?php endif; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ((int)$p['ativo'] === 1): ?>
                            <span class="status-circle status-active" title="Ativo" data-status="ativo"><i class="fa-solid fa-check"></i></span>
                        <?php else: ?>
                            <span class="status-circle status-inactive" title="Inativo" data-status="inativo"><i class="fa-solid fa-xmark"></i></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                            <a href="<?= BASE_URL ?>/perfis/novo?copiar_de=<?= (int)$p['id'] ?>" class="btn btn-primary" style="padding: 4px 10px; font-size: 11px;" title="Criar novo perfil copiando estas permissões">
                                <i class="fa-regular fa-copy"></i> Clonar
                            </a>
                            <a href="<?= BASE_URL ?>/perfis/editar/<?= (int)$p['id'] ?>" class="btn btn-secondary" style="padding: 4px 10px; font-size: 11px;" title="Editar Permissões">
                                <i class="fa-solid fa-edit"></i>
                            </a>
                            <?php if (empty($p['is_admin_master'])): ?>
                                <?php if ((int)$p['ativo'] === 1): ?>
                                    <a href="<?= BASE_URL ?>/perfis/desativar/<?= (int)$p['id'] ?>" class="btn btn-danger" style="padding: 4px 10px; font-size: 11px;" onclick="return confirm('Deseja desativar este perfil? Usuários vinculados ficarão impedidos de acessar até que outro perfil seja atribuído.')" title="Desativar">
                                        <i class="fa-solid fa-ban"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/perfis/ativar/<?= (int)$p['id'] ?>" class="btn btn-reativar" style="padding: 4px 10px; font-size: 11px;" onclick="return confirm('Deseja reativar este perfil?')" title="Reativar">
                                        <i class="fa-solid fa-check"></i> Reativar
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
