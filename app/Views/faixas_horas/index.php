<div class="panel">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 15px;">
        <div>
            <h3 style="margin: 0;">Faixas de Horas e Turnos</h3>
            <p style="color: var(--color-mid); font-size: 13px; margin: 4px 0 0 0;">Configure horários independentes por dia da semana (00:00 às 23:59) com períodos de Serviço, Hora Extra e Intervalo.</p>
        </div>
        <?php if (\app\Models\PerfilAcesso::can('faixas.criar')): ?>
            <a href="<?= BASE_URL ?>/faixas-horas/novo" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Nova Faixa de Horas</a>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome da Faixa</th>
                    <th>Grade por Dia da Semana (Serviço / Hora Extra)</th>
                    <th>Técnicos</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($faixas)): ?>
                    <tr><td colspan="6" style="text-align: center;">Nenhuma faixa de horas cadastrada. Clique em "Nova Faixa de Horas" para começar.</td></tr>
                <?php endif; ?>
                <?php foreach ($faixas as $f): ?>
                <tr>
                    <td><?= (int)$f['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($f['nome']) ?></strong>
                        <?php if (!empty($f['descricao'])): ?>
                            <small style="display: block; color: var(--color-mid);"><?= htmlspecialchars($f['descricao']) ?></small>
                        <?php endif; ?>
                        <div style="margin-top: 4px; font-size: 11px; color: var(--color-primary); font-weight: 600;">
                            <i class="fa-solid fa-calendar-week"></i> <?= htmlspecialchars(\app\Models\FaixaHora::formatDiasCurtos($f['dias_array'])) ?>
                        </div>
                    </td>
                    <td>
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <?php foreach (($f['resumo_grupos'] ?? []) as $g): ?>
                                <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 5px;">
                                    <span style="font-weight: 700; font-size: 11px; color: var(--color-dark); min-width: 68px;">
                                        <?= htmlspecialchars($g['dias_label']) ?>:
                                    </span>
                                    <?php foreach ($g['periodos'] as $idxP => $p): ?>
                                        <?php if ($idxP > 0): ?><span style="color: var(--color-border);">•</span><?php endif; ?>
                                        <?php if ($p['tipo'] === 'Hora Extra'): ?>
                                            <span class="badge" style="color: #D97706; font-size: 11px;" title="Hora Extra">
                                                <i class="fa-solid fa-bolt"></i> <?= htmlspecialchars($p['hora_inicio'] . ' – ' . $p['hora_fim']) ?> (HE)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge" style="color: #035A38; font-size: 11px;" title="Serviço Normal">
                                                <i class="fa-solid fa-briefcase"></i> <?= htmlspecialchars($p['hora_inicio'] . ' – ' . $p['hora_fim']) ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td>
                        <span class="badge" style="color: var(--color-dark-mid); font-size: 12px;">
                            <i class="fa-solid fa-user-gear"></i> <?= (int)$f['total_tecnicos'] ?>
                        </span>
                    </td>
                    <td>
                        <?php if ((int)$f['ativo'] === 1): ?>
                            <span class="status-circle status-active" title="Ativo" data-status="ativo"><i class="fa-solid fa-check"></i></span>
                        <?php else: ?>
                            <span class="status-circle status-inactive" title="Inativo" data-status="inativo"><i class="fa-solid fa-xmark"></i></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                            <?php if (\app\Models\PerfilAcesso::can('faixas.editar')): ?>
                                <a href="<?= BASE_URL ?>/faixas-horas/editar/<?= (int)$f['id'] ?>" class="btn btn-secondary" style="padding: 4px 10px; font-size: 11px;" title="Editar"><i class="fa-solid fa-edit"></i></a>
                            <?php endif; ?>
                            <?php if (\app\Models\PerfilAcesso::can('faixas.status')): ?>
                                <?php if ((int)$f['ativo'] === 1): ?>
                                    <a href="<?= BASE_URL ?>/faixas-horas/desativar/<?= (int)$f['id'] ?>" class="btn btn-danger" style="padding: 4px 10px; font-size: 11px;" onclick="return confirm('Deseja realmente desativar esta faixa de horas? Técnicos vinculados não ficarão disponíveis para novos agendamentos.')" title="Desativar"><i class="fa-solid fa-ban"></i></a>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/faixas-horas/ativar/<?= (int)$f['id'] ?>" class="btn btn-reativar" style="padding: 4px 10px; font-size: 11px;" onclick="return confirm('Deseja reativar esta faixa de horas?')" title="Reativar"><i class="fa-solid fa-check"></i> Reativar</a>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if (!\app\Models\PerfilAcesso::canAny(['faixas.editar', 'faixas.status'])): ?>
                                <span style="color: var(--color-mid); font-size: 11px;">Visualização</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
