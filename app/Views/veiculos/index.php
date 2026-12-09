<div class="panel">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 15px;">
        <div>
            <h3 style="margin: 0;">Veículos Cadastrados</h3>
            <p style="color: var(--color-mid); font-size: 13px; margin: 4px 0 0 0;">Gestão da frota, agendamentos e histórico de atendimentos veiculares.</p>
        </div>
        <?php if (\app\Models\PerfilAcesso::can('veiculos.criar')): ?>
            <a href="<?= BASE_URL ?>/veiculos/novo" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Novo Veículo</a>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Placa</th>
                    <th>Fabricante/Modelo</th>
                    <th>Tipo de Serviço</th>
                    <th>Proprietário / Telefone</th>
                    <th>Agendamento</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($veiculos)): ?>
                    <tr><td colspan="7" style="text-align: center;">Nenhum veículo encontrado.</td></tr>
                <?php endif; ?>
                <?php foreach ($veiculos as $v): ?>
                <tr>
                    <td>
                        <strong style="font-size: 14px;"><?= htmlspecialchars($v['placa']) ?></strong>
                        <small style="display: block; color: var(--color-mid);"><?= htmlspecialchars($v['tipo_veiculo'] ?? 'Carro') ?></small>
                    </td>
                    <td>
                        <?= htmlspecialchars($v['fabricante'] . ' ' . $v['modelo']) ?>
                        <?php if (!empty($v['ano_fabricacao'])): ?>
                            <small style="color: var(--color-mid);">(<?= $v['ano_fabricacao'] ?>)</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($v['tipo_reparo'])): ?>
                            <span class="badge" style="color: var(--color-dark-mid); font-size: 11px;">
                                <?= htmlspecialchars($v['tipo_reparo'] . ' - ' . $v['classificacao_vidro']) ?>
                            </span>
                        <?php else: ?>
                            <span style="color: var(--color-mid); font-style: italic;">Não especificado</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= htmlspecialchars($v['nome_proprietario'] ?? 'Não informado') ?>
                        <?php if (!empty($v['telefone_proprietario'])): ?>
                            <small style="display: block; color: var(--color-mid);"><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($v['telefone_proprietario']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($v['data_agendamento'])): ?>
                            <span style="color: var(--color-primary); font-weight: 600; font-size: 12px;">
                                <i class="fa-regular fa-calendar-check"></i> <?= date('d/m/Y H:i', strtotime($v['data_agendamento'])) ?>
                            </span>
                            <?php if (!empty($v['nome_tecnico_agendado'])): ?>
                                <small style="display: block; color: var(--color-mid);">Téc: <?= htmlspecialchars($v['nome_tecnico_agendado']) ?></small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: var(--color-mid); font-size: 12px;">Sem agendamento</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($v['ativo'] == 1): ?>
                            <span class="status-circle status-active" title="Ativo" data-status="ativo"><i class="fa-solid fa-check"></i></span>
                        <?php else: ?>
                            <span class="status-circle status-inactive" title="Inativo" data-status="inativo"><i class="fa-solid fa-xmark"></i></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; gap: 5px; flex-wrap: wrap; align-items: center;">
                            <!-- Botão de Histórico (Somente ícone de olho) -->
                            <a href="<?= BASE_URL ?>/veiculos/visualizar/<?= $v['id'] ?>" class="btn btn-secondary" style="padding: 4px 8px; font-size: 11px;" title="Histórico">
                                <i class="fa-solid fa-eye"></i>
                            </a>

                            <!-- Botão Novo Serviço (Escrito apenas "Novo") -->
                            <?php if (\app\Models\PerfilAcesso::can('veiculos.novo_servico') && !empty($v['total_servicos']) && $v['total_servicos'] > 0): ?>
                                <a href="<?= BASE_URL ?>/veiculos/novo-servico/<?= $v['id'] ?>" class="btn btn-primary" style="padding: 4px 8px; font-size: 11px;" title="Novo Serviço">
                                    <i class="fa-solid fa-plus"></i> Novo
                                </a>
                            <?php endif; ?>

                            <?php if (\app\Models\PerfilAcesso::can('veiculos.editar')): ?>
                                <a href="<?= BASE_URL ?>/veiculos/editar/<?= $v['id'] ?>" class="btn btn-secondary" style="padding: 4px 8px; font-size: 11px;" title="Editar"><i class="fa-solid fa-edit"></i></a>
                            <?php endif; ?>

                            <?php if (\app\Models\PerfilAcesso::can('veiculos.status')): ?>
                                <?php if ($v['ativo'] == 1): ?>
                                    <a href="<?= BASE_URL ?>/veiculos/desativar/<?= $v['id'] ?>" class="btn btn-danger" style="padding: 4px 8px; font-size: 11px;" onclick="return confirm('Deseja realmente desativar este veículo?')" title="Desativar"><i class="fa-solid fa-trash"></i></a>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/veiculos/ativar/<?= $v['id'] ?>" class="btn btn-reativar" style="padding: 4px 8px; font-size: 11px;" onclick="return confirm('Deseja reativar este veículo?')" title="Reativar"><i class="fa-solid fa-check"></i> Reativar</a>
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
