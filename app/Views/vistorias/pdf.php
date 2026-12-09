<?php
$empresaCfgPdf = \app\Models\EmpresaConfig::get();
$empresaNomePdf = \app\Models\EmpresaConfig::getNomeSistema($empresaCfgPdf);
$empresaLogoPdf = (empty($empresaCfgPdf['ignorar_logo']) && !empty($empresaCfgPdf['logo_path']))
    ? (BASE_URL . $empresaCfgPdf['logo_path'])
    : null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <style>
        :root {
            --brand-green: #035A38;
            --dark: #024229;
            --mid: #4A4A4A;
            --light: #F7F8F8;
        }
        
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: var(--dark);
            margin: 0;
            padding: 0;
            background: #fff;
            font-size: 12pt;
        }

        .a4-container {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 20mm;
            background: white;
            box-sizing: border-box;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--brand-green);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .header h1 {
            color: var(--brand-green);
            margin: 0;
            font-size: 22pt;
        }

        .header .doc-info {
            text-align: right;
            font-size: 10pt;
            color: var(--mid);
        }

        .section-title {
            background-color: var(--light);
            padding: 5px 10px;
            font-weight: bold;
            font-size: 14pt;
            border-left: 4px solid var(--brand-green);
            margin-top: 20px;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table, th, td {
            border: 1px solid #ddd;
        }

        th, td {
            padding: 8px;
            text-align: left;
            font-size: 11pt;
        }

        th {
            background-color: var(--light);
            width: 30%;
        }

        .photo-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }

        .photo-card {
            border: 1px solid #ddd;
            padding: 5px;
            text-align: center;
        }

        .photo-card img {
            max-width: 100%;
            height: 120px;
            object-fit: cover;
            display: block;
            margin: 0 auto 5px;
        }

        .photo-card p {
            font-size: 9pt;
            margin: 0;
            color: var(--mid);
        }

        .signature-box {
            margin-top: 40px;
            text-align: center;
            width: 100%;
        }

        .signature-box img {
            max-width: 300px;
            max-height: 100px;
            display: block;
            margin: 0 auto;
        }

        .signature-line {
            border-top: 1px solid var(--dark);
            width: 300px;
            margin: 10px auto;
        }

        @media print {
            body { background: none; }
            .a4-container { width: 100%; margin: 0; padding: 0; box-shadow: none; }
            .page-break { page-break-before: always; }
        }
    </style>
</head>
<body>
    <div class="a4-container">
        <!-- HEADER -->
        <div class="header">
            <div style="display: flex; align-items: center; gap: 14px;">
                <?php if ($empresaLogoPdf): ?>
                    <img src="<?= htmlspecialchars($empresaLogoPdf) ?>" alt="<?= htmlspecialchars($empresaNomePdf) ?>" style="max-height: 55px; max-width: 140px; object-fit: contain;">
                <?php endif; ?>
                <div>
                    <h1><?= htmlspecialchars($empresaNomePdf) ?></h1>
                    <p style="margin: 0; font-size: 11pt; color: var(--mid);">
                        Relatório de Serviço
                        <?php if (empty($empresaCfgPdf['ignorar_cnpj']) && !empty($empresaCfgPdf['cnpj'])): ?>
                            • CNPJ: <?= htmlspecialchars($empresaCfgPdf['cnpj']) ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="doc-info">
                Serviço ID: <strong>#<?= str_pad($vistoria['id'], 5, '0', STR_PAD_LEFT) ?></strong><br>
                Data Início: <?= date('d/m/Y H:i', strtotime($vistoria['data_inicio'])) ?><br>
                Data Conclusão: <?= $vistoria['data_fim'] ? date('d/m/Y H:i', strtotime($vistoria['data_fim'])) : 'Em Andamento' ?>
            </div>
        </div>

        <!-- DADOS GERAIS -->
        <div class="section-title">Dados do Veículo e Cliente</div>
        <table>
            <tr>
                <th>Placa</th>
                <td><?= htmlspecialchars($vistoria['placa']) ?></td>
            </tr>
            <tr>
                <th>Fabricante / Modelo</th>
                <td><?= htmlspecialchars($vistoria['fabricante'] . ' ' . $vistoria['modelo']) ?> (Ano: <?= htmlspecialchars($vistoria['ano_fabricacao'] ?? '-') ?>)</td>
            </tr>
            <tr>
                <th>Chassi</th>
                <td><?= htmlspecialchars($vistoria['chassi'] ?? 'Não informado') ?></td>
            </tr>
            <tr>
                <th>Proprietário</th>
                <td><?= htmlspecialchars($vistoria['nome_proprietario'] ?? 'Não informado') ?></td>
            </tr>
        </table>

        <!-- DADOS DO SERVIÇO -->
        <div class="section-title">Dados do Serviço</div>
        <table>
            <tr>
                <th>Tipo de Serviço</th>
                <td><?= htmlspecialchars($vistoria['tipo_reparo'] ?? 'N/A') ?></td>
            </tr>
            <tr>
                <th>Classificação do Vidro</th>
                <td><?= htmlspecialchars($vistoria['classificacao_vidro'] ?? 'N/A') ?></td>
            </tr>
            <tr>
                <th>Local do Serviço</th>
                <td><?= htmlspecialchars(($vistoria['local_servico'] ?? 'Interno') === 'Externo' ? 'Externo (Fora / Cliente)' : 'Interno (Na loja)') ?></td>
            </tr>
            <tr>
                <th>Tempo Previsto</th>
                <td><?= \app\Models\FaixaHora::formatDuracao((int)($vistoria['duracao_minutos'] ?? 60)) ?></td>
            </tr>
            <tr>
                <th>Técnico Responsável</th>
                <td><?= htmlspecialchars($vistoria['nome_tecnico']) ?></td>
            </tr>
            <tr>
                <th>Localização (GPS)</th>
                <td>Lat: <?= htmlspecialchars($vistoria['latitude'] ?? 'N/A') ?>, Lng: <?= htmlspecialchars($vistoria['longitude'] ?? 'N/A') ?></td>
            </tr>
        </table>

        <div style="margin-bottom: 20px;">
            <strong>Observações Técnicas e Materiais:</strong>
            <p style="border: 1px solid #ddd; padding: 10px; min-height: 60px; font-size: 11pt;">
                <?= nl2br(htmlspecialchars($vistoria['dados_reparo'] ?? 'Nenhuma observação registrada.')) ?>
            </p>
        </div>

        <!-- FOTOS DO ITEM ESPECÍFICO -->
        <div class="section-title">Fotografias do Item Alvo</div>
        <div class="photo-grid">
            <?php foreach ($fotos['Item-Antes'] as $f): ?>
                <div class="photo-card">
                    <img src="<?= BASE_URL . $f['caminho_arquivo'] ?>" alt="Item Antes">
                    <p>Item (Antes)</p>
                </div>
            <?php endforeach; ?>
            <?php foreach ($fotos['Item-Depois'] as $f): ?>
                <div class="photo-card">
                    <img src="<?= BASE_URL . $f['caminho_arquivo'] ?>" alt="Item Depois">
                    <p>Item (Depois)</p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- QUEBRA DE PÁGINA PARA FOTOS GERAIS -->
        <div class="page-break"></div>

        <div class="section-title">Fotografias Pré-Serviço (Estado Inicial do Veículo)</div>
        <div class="photo-grid">
            <?php if (empty($fotos['Pre-Reparo'])) echo "<p>Nenhuma foto pré-serviço anexada.</p>"; ?>
            <?php foreach ($fotos['Pre-Reparo'] as $i => $f): ?>
                <div class="photo-card">
                    <img src="<?= BASE_URL . $f['caminho_arquivo'] ?>" alt="Pré-Serviço">
                    <p>Pré-Serviço - Foto <?= $i + 1 ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="section-title">Fotografias Pós-Serviço (Estado Final do Veículo)</div>
        <div class="photo-grid">
            <?php if (empty($fotos['Pos-Reparo'])) echo "<p>Nenhuma foto pós-serviço anexada.</p>"; ?>
            <?php foreach ($fotos['Pos-Reparo'] as $i => $f): ?>
                <div class="photo-card">
                    <img src="<?= BASE_URL . $f['caminho_arquivo'] ?>" alt="Pós-Serviço">
                    <p>Pós-Serviço - Foto <?= $i + 1 ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- ASSINATURA -->
        <div class="page-break"></div>
        <div class="section-title">Termo de Aceite e Assinatura</div>
        <p style="font-size: 11pt; text-align: justify;">
            Declaro, para os devidos fins, que o serviço especificado neste relatório foi executado conforme os padrões de qualidade e segurança estabelecidos pela empresa <strong><?= htmlspecialchars($empresaNomePdf) ?></strong>. O veículo foi entregue e inspecionado após o serviço/troca dos itens listados acima.
        </p>

        <div class="signature-box">
            <?php if (!empty($vistoria['assinatura_digital'])): ?>
                <?php
                    // Garante escape seguro mesmo para assinatura em data:image Base64
                    $rawSig = (string)$vistoria['assinatura_digital'];
                    $src = preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,[A-Za-z0-9+\/=]+$/', $rawSig)
                           ? htmlspecialchars($rawSig, ENT_QUOTES, 'UTF-8')
                           : htmlspecialchars($rawSig, ENT_QUOTES, 'UTF-8');
                ?>
                <img src="<?= $src ?>" alt="Assinatura">
            <?php else: ?>
                <div style="height: 60px;"></div>
            <?php endif; ?>
            <div class="signature-line"></div>
            <p style="margin: 0; font-size: 11pt; font-weight: bold;">Assinatura do Cliente / Responsável</p>
        </div>
    </div>

    <!-- Script para disparar o diálogo de impressão que gera o PDF automaticamente -->
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500); // Aguarda 500ms para garantir que as imagens foram carregadas no DOM
        };
    </script>
</body>
</html>
