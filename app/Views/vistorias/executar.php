<div class="panel">
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <h3 style="margin: 0;">Execução de Serviço</h3>
            <p style="color: var(--color-mid); font-size: 13px;">Veículo: <strong><?= htmlspecialchars($vistoria['fabricante'] . ' ' . $vistoria['modelo'] . ' - ' . $vistoria['placa']) ?></strong></p>
            <p style="color: var(--color-mid); font-size: 13px;">Item Alvo: <strong><?= htmlspecialchars($vistoria['tipo_reparo'] ?? 'Não especificado') ?> - <?= htmlspecialchars($vistoria['classificacao_vidro'] ?? '') ?><?= (!empty($vistoria['classificacao_vidro']) && $vistoria['classificacao_vidro'] === 'Outros' && !empty($vistoria['especificacao_outros'])) ? ' (' . htmlspecialchars($vistoria['especificacao_outros']) . ')' : '' ?></strong></p>
            <p style="color: var(--color-mid); font-size: 13px;">Local do Serviço: <strong><?= htmlspecialchars(($vistoria['local_servico'] ?? 'Interno') === 'Externo' ? 'Externo (Fora / Cliente)' : 'Interno (Na loja)') ?></strong> | Tempo Previsto: <strong><?= \app\Models\FaixaHora::formatDuracao((int)($vistoria['duracao_minutos'] ?? 60)) ?></strong></p>
            <p style="color: var(--color-mid); font-size: 13px;">Cliente: <strong><?= htmlspecialchars($vistoria['nome_proprietario'] ?? 'Não informado') ?></strong><?= !empty($vistoria['telefone_proprietario']) ? ' | Tel: <strong>' . htmlspecialchars($vistoria['telefone_proprietario']) . '</strong>' : '' ?></p>
        </div>
        <span class="badge" style="color: var(--color-warning-text); font-size: 14px;"><?= htmlspecialchars($vistoria['status']) ?></span>
    </div>

    <!-- O form envia fotos novas comprimidas em Base64 e IDs de fotos antigas removidas -->
    <form action="<?= BASE_URL ?>/vistorias/salvar_etapa" method="POST" id="formReparo">
        <input type="hidden" name="vistoria_id" value="<?= (int)$vistoria['id'] ?>">
        <input type="hidden" name="latitude" id="latitude" value="<?= htmlspecialchars((string)($vistoria['latitude'] ?? '')) ?>">
        <input type="hidden" name="longitude" id="longitude" value="<?= htmlspecialchars((string)($vistoria['longitude'] ?? '')) ?>">
        <input type="hidden" name="assinatura_digital" id="assinatura_digital" value="<?= htmlspecialchars($vistoria['assinatura_digital'] ?? '') ?>">

        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 10px; margin-top: 20px;">1. Fotografias Pré-Serviço</h4>
        <p style="font-size: 12px; color: var(--color-mid); margin-bottom: 10px;">Obrigatório para concluir: Mínimo de 5, Máximo de 10. <span class="photo-counter" data-counter="pre_reparo" style="font-weight: 700; color: var(--color-primary);"></span></p>
        <div class="form-group photo-manager" data-name="pre_reparo" data-min="5" data-max="10">
            <input type="file" id="cam_pre_reparo" class="photo-input" accept="image/*" capture="environment" style="display:none;">
            <input type="file" id="file_pre_reparo" class="photo-input" multiple accept="image/*" style="display:none;">
            <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                <label for="cam_pre_reparo" class="btn btn-primary btn-add-photo" style="cursor: pointer; padding: 10px 16px; font-size: 12px;">
                    <i class="fa-solid fa-camera"></i> Tirar Foto (Câmera)
                </label>
                <label for="file_pre_reparo" class="btn btn-secondary btn-add-photo" style="cursor: pointer; padding: 10px 16px; font-size: 12px;">
                    <i class="fa-regular fa-images"></i> Galeria
                </label>
            </div>
            <div class="photo-preview-container" style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 15px;"></div>
        </div>

        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 10px; margin-top: 30px;">2. Fotografias do Item Específico</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
            <div class="form-group photo-manager" data-name="item_antes" data-min="1" data-max="5">
                <label class="form-label">Item ANTES do serviço * <span class="photo-counter" data-counter="item_antes" style="font-weight: 700; color: var(--color-primary);"></span></label>
                <input type="file" id="cam_item_antes" class="photo-input" accept="image/*" capture="environment" style="display:none;">
                <input type="file" id="file_item_antes" class="photo-input" multiple accept="image/*" style="display:none;">
                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <label for="cam_item_antes" class="btn btn-primary btn-add-photo" style="cursor: pointer; padding: 10px 16px; font-size: 12px;">
                        <i class="fa-solid fa-camera"></i> Tirar Foto (Câmera)
                    </label>
                    <label for="file_item_antes" class="btn btn-secondary btn-add-photo" style="cursor: pointer; padding: 10px 16px; font-size: 12px;">
                        <i class="fa-regular fa-images"></i> Galeria
                    </label>
                </div>
                <div class="photo-preview-container" style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px;"></div>
            </div>
            <div class="form-group photo-manager" data-name="item_depois" data-min="1" data-max="5">
                <label class="form-label">Item DEPOIS do serviço * <span class="photo-counter" data-counter="item_depois" style="font-weight: 700; color: var(--color-primary);"></span></label>
                <input type="file" id="cam_item_depois" class="photo-input" accept="image/*" capture="environment" style="display:none;">
                <input type="file" id="file_item_depois" class="photo-input" multiple accept="image/*" style="display:none;">
                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <label for="cam_item_depois" class="btn btn-primary btn-add-photo" style="cursor: pointer; padding: 10px 16px; font-size: 12px;">
                        <i class="fa-solid fa-camera"></i> Tirar Foto (Câmera)
                    </label>
                    <label for="file_item_depois" class="btn btn-secondary btn-add-photo" style="cursor: pointer; padding: 10px 16px; font-size: 12px;">
                        <i class="fa-regular fa-images"></i> Galeria
                    </label>
                </div>
                <div class="photo-preview-container" style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px;"></div>
            </div>
        </div>

        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 10px; margin-top: 30px;">3. Dados Técnicos do Serviço</h4>
        <div class="form-group">
            <label class="form-label" for="dados_reparo">Descrição dos materiais e observações (obrigatório para concluir):</label>
            <textarea name="dados_reparo" id="dados_reparo" class="form-control" rows="5" placeholder="Descreva os materiais utilizados, procedimentos executados e observações técnicas..."><?= htmlspecialchars($vistoria['dados_reparo'] ?? '') ?></textarea>
        </div>

        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 10px; margin-top: 30px;">4. Fotografias Pós-Serviço</h4>
        <p style="font-size: 12px; color: var(--color-mid); margin-bottom: 10px;">Obrigatório para concluir: Mínimo de 5, Máximo de 10. <span class="photo-counter" data-counter="pos_reparo" style="font-weight: 700; color: var(--color-primary);"></span></p>
        <div class="form-group photo-manager" data-name="pos_reparo" data-min="5" data-max="10">
            <input type="file" id="cam_pos_reparo" class="photo-input" accept="image/*" capture="environment" style="display:none;">
            <input type="file" id="file_pos_reparo" class="photo-input" multiple accept="image/*" style="display:none;">
            <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                <label for="cam_pos_reparo" class="btn btn-primary btn-add-photo" style="cursor: pointer; padding: 10px 16px; font-size: 12px;">
                    <i class="fa-solid fa-camera"></i> Tirar Foto (Câmera)
                </label>
                <label for="file_pos_reparo" class="btn btn-secondary btn-add-photo" style="cursor: pointer; padding: 10px 16px; font-size: 12px;">
                    <i class="fa-regular fa-images"></i> Galeria
                </label>
            </div>
            <div class="photo-preview-container" style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 15px;"></div>
        </div>

        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 10px; margin-top: 30px;">5. Assinatura e Geolocalização</h4>
        <div class="form-group">
            <button type="button" class="btn btn-secondary" id="btnGeoloc" style="margin-bottom: 15px;">
                <i class="fa-solid fa-location-dot"></i> <?= (!empty($vistoria['latitude']) && !empty($vistoria['longitude'])) ? 'Atualizar Localização Atual' : 'Capturar Localização Atual' ?>
            </button>
            <span id="geoStatus" style="font-size: 12px; margin-left: 10px; color: <?= (!empty($vistoria['latitude']) && !empty($vistoria['longitude'])) ? 'var(--color-primary)' : 'var(--color-mid)' ?>; font-weight: <?= (!empty($vistoria['latitude']) && !empty($vistoria['longitude'])) ? '600' : '400' ?>;">
                <?php if (!empty($vistoria['latitude']) && !empty($vistoria['longitude'])): ?>
                    <i class="fa-solid fa-circle-check"></i> Localização registrada (Lat: <?= htmlspecialchars((string)$vistoria['latitude']) ?>, Lng: <?= htmlspecialchars((string)$vistoria['longitude']) ?>)
                <?php endif; ?>
            </span>
        </div>

        <div class="form-group">
            <button type="button" class="btn btn-dark" id="btnOpenSignature" style="margin-bottom: 15px;">
                <i class="fa-solid fa-pen-nib"></i> <?= !empty($vistoria['assinatura_digital']) ? 'Refazer Assinatura Digital' : 'Coletar Assinatura Digital' ?>
            </button>
            <div id="signaturePreviewContainer" style="display: <?= !empty($vistoria['assinatura_digital']) ? 'block' : 'none' ?>; border: 1px solid var(--color-border); padding: 10px; width: fit-content; margin-top: 10px;">
                <p style="font-size: 12px; margin-bottom: 5px; font-weight: bold;">Assinatura coletada:</p>
                <img id="signaturePreview" src="<?= htmlspecialchars($vistoria['assinatura_digital'] ?? '') ?>" style="max-height: 80px; max-width: 100%;">
            </div>
        </div>

        <hr style="border: 0; border-top: 1px solid var(--color-border); margin: 30px 0;">

        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <button type="submit" name="finalizar" value="0" class="btn btn-dark">
                <i class="fa-solid fa-save"></i> Salvar Rascunho
            </button>
            <button type="submit" name="finalizar" value="1" class="btn btn-success">
                <i class="fa-solid fa-check"></i> Concluir Serviço
            </button>
            <?php if (\app\Models\PerfilAcesso::can('servicos.cancelar')): ?>
            <button type="button" id="btnTriggerCancel" class="btn btn-danger">
                <i class="fa-solid fa-ban"></i> Cancelar Serviço
            </button>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/vistorias" class="btn btn-secondary">Voltar</a>
        </div>
    </form>
</div>

<!-- Modal de Assinatura -->
<div id="signatureModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(1, 51, 32, 0.9); z-index: 9999; justify-content: center; align-items: center; flex-direction: column; padding: 12px; box-sizing: border-box;">
    <div style="background: white; padding: 16px; border-radius: 8px; width: 100%; max-width: 800px; max-height: 92vh; overflow-y: auto; text-align: center;">
        <h3 style="margin-bottom: 10px;">Assinatura do Cliente</h3>
        <p style="font-size: 12px; color: var(--color-mid); margin-bottom: 15px;">Por favor, assine no quadro abaixo (Gire o celular se necessário).</p>

        <div style="border: 2px dashed var(--color-border); background: #f9f9f9; touch-action: none; margin-bottom: 15px;">
            <canvas id="signatureCanvas" style="width: 100%; height: 250px; cursor: crosshair; touch-action: none; display: block;"></canvas>
        </div>

        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <button type="button" id="btnSavesignature" class="btn btn-success"><i class="fa-solid fa-check"></i> Salvar</button>
            <button type="button" id="btnClearSignature" class="btn btn-secondary"><i class="fa-solid fa-eraser"></i> Limpar</button>
            <button type="button" id="btnCloseSignature" class="btn btn-danger"><i class="fa-solid fa-times"></i> Fechar</button>
        </div>
    </div>
</div>

<!-- Modal de Cancelamento -->
<div id="cancelModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(3, 90, 56, 0.7); z-index: 9999; justify-content: center; align-items: center; padding: 15px;">
    <div style="background: white; padding: 25px; border-radius: 8px; width: 100%; max-width: 500px; box-shadow: var(--shadow-lg);">
        <h3 style="margin: 0 0 10px 0; display: flex; align-items: center; gap: 10px;">
            <i class="fa-solid fa-ban" style="color: var(--color-danger);"></i> Cancelar Serviço
        </h3>
        <p style="font-size: 13px; color: var(--color-mid); margin-bottom: 20px;">Por favor, informe o motivo do cancelamento deste serviço. Esta ação não poderá ser desfeita.</p>

        <div class="form-group" style="margin-bottom: 20px;">
            <label class="form-label" for="motivo_cancelamento_input" style="font-weight: bold;">Motivo do Cancelamento *</label>
            <textarea id="motivo_cancelamento_input" class="form-control" rows="4" placeholder="Digite aqui o motivo do cancelamento..." style="width: 100%; resize: vertical;" required></textarea>
        </div>

        <div style="display: flex; gap: 15px; justify-content: flex-end; flex-wrap: wrap;">
            <button type="button" id="btnConfirmCancel" class="btn btn-danger">Confirmar</button>
            <button type="button" id="btnDismissCancel" class="btn btn-secondary">Voltar</button>
        </div>
    </div>
</div>

<script>
    // Gerenciador de Fotos, Compressão e Preview (com suporte a fotos já salvas no rascunho)
    const MAX_WIDTH = 1280;
    const MAX_HEIGHT = 1280;
    const QUALITY = 0.7;

    // Fotos já persistidas no banco vindas do Controller
    const fotosExistentes = <?= json_encode($fotosExistentes ?? [
        'pre_reparo' => [],
        'pos_reparo' => [],
        'item_antes' => [],
        'item_depois' => []
    ], JSON_UNESCAPED_SLASHES) ?>;

    // IDs das fotos salvas que o usuário marcou para remoção
    const fotosRemovidasIds = [];

    // Novas fotos capturadas nesta sessão (Base64)
    const fotosProcessadas = {
        'pre_reparo': [],
        'pos_reparo': [],
        'item_antes': [],
        'item_depois': []
    };

    function getTotalFotos(name) {
        return (fotosExistentes[name] ? fotosExistentes[name].length : 0) + (fotosProcessadas[name] ? fotosProcessadas[name].length : 0);
    }

    function updateCounter(name) {
        const manager = document.querySelector(`.photo-manager[data-name="${name}"]`);
        const counter = document.querySelector(`.photo-counter[data-counter="${name}"]`);
        if (!manager || !counter) return;
        const total = getTotalFotos(name);
        const max = parseInt(manager.dataset.max, 10);
        counter.textContent = `(${total}/${max} foto${total === 1 ? '' : 's'})`;
    }

    document.querySelectorAll('.photo-manager').forEach(manager => {
        const name = manager.dataset.name;
        const container = manager.querySelector('.photo-preview-container');
        renderPreviews(name, container);
    });

    document.querySelectorAll('.photo-input').forEach(input => {
        input.addEventListener('change', async function(e) {
            let files = Array.from(e.target.files);
            if (files.length === 0) return;

            let manager = e.target.closest('.photo-manager');
            let name = manager.dataset.name;
            let container = manager.querySelector('.photo-preview-container');
            let maxFiles = parseInt(manager.dataset.max, 10);
            let currentTotal = getTotalFotos(name);

            if (currentTotal + files.length > maxFiles) {
                alert(`Você só pode manter no máximo ${maxFiles} fotos nesta seção.`);
                files = files.slice(0, Math.max(0, maxFiles - currentTotal));
            }

            for (let file of files) {
                if (file.type && !file.type.startsWith('image/')) continue;

                try {
                    let base64 = await compressImage(file);
                    fotosProcessadas[name].push(base64);
                    renderPreviews(name, container);
                } catch (err) {
                    console.error("Erro ao comprimir imagem:", err);
                }
            }

            e.target.value = '';
        });
    });

    function compressImage(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = event => {
                const img = new Image();
                img.src = event.target.result;
                img.onload = () => {
                    let width = img.width;
                    let height = img.height;

                    if (width > height) {
                        if (width > MAX_WIDTH) {
                            height = Math.round(height *= MAX_WIDTH / width);
                            width = MAX_WIDTH;
                        }
                    } else {
                        if (height > MAX_HEIGHT) {
                            width = Math.round(width *= MAX_HEIGHT / height);
                            height = MAX_HEIGHT;
                        }
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);
                    resolve(canvas.toDataURL('image/jpeg', QUALITY));
                };
                img.onerror = error => reject(error);
            };
            reader.onerror = error => reject(error);
        });
    }

    function createPreviewTile(src, isSaved, onRemove) {
        let div = document.createElement('div');
        div.style = "position: relative; width: 84px; height: 84px; border-radius: 6px; overflow: hidden; border: 2px solid " + (isSaved ? "var(--color-primary)" : "var(--color-border)") + ";";

        let img = document.createElement('img');
        img.src = src;
        img.style = "width: 100%; height: 100%; object-fit: cover;";

        if (isSaved) {
            let tag = document.createElement('span');
            tag.textContent = 'Salva';
            tag.style = "position: absolute; bottom: 0; left: 0; right: 0; background: rgba(3, 90, 56, 0.85); color: #fff; font-size: 9px; text-align: center; padding: 1px 0; font-weight: 700;";
            div.appendChild(tag);
        }

        let btnRemove = document.createElement('button');
        btnRemove.type = 'button';
        btnRemove.innerHTML = "&times;";
        btnRemove.title = "Remover foto";
        btnRemove.style = "position: absolute; top: 2px; right: 2px; background: rgba(211,47,47,0.9); color: white; border: none; border-radius: 50%; width: 20px; height: 20px; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center;";
        btnRemove.onclick = onRemove;

        div.appendChild(img);
        div.appendChild(btnRemove);
        return div;
    }

    function renderPreviews(name, container) {
        container.innerHTML = '';

        // 1. Fotos já salvas no servidor
        (fotosExistentes[name] || []).forEach((foto, index) => {
            const tile = createPreviewTile(foto.url, true, function() {
                fotosRemovidasIds.push(foto.id);
                fotosExistentes[name].splice(index, 1);
                renderPreviews(name, container);
            });
            container.appendChild(tile);
        });

        // 2. Novas fotos capturadas nesta sessão
        (fotosProcessadas[name] || []).forEach((base64, index) => {
            const tile = createPreviewTile(base64, false, function() {
                fotosProcessadas[name].splice(index, 1);
                renderPreviews(name, container);
            });
            container.appendChild(tile);
        });

        updateCounter(name);
    }

    // Validação ao submeter e injeção dos campos ocultos no formulário
    document.getElementById('formReparo').addEventListener('submit', function(e) {
        const submitterValue = e.submitter ? e.submitter.value : (document.activeElement ? document.activeElement.value : '0');

        if (submitterValue === "1") {
            if (getTotalFotos('pre_reparo') < 5) {
                alert("Você deve manter no mínimo 5 fotos Pré-Serviço.");
                e.preventDefault(); return;
            }
            if (getTotalFotos('pos_reparo') < 5) {
                alert("Você deve manter no mínimo 5 fotos Pós-Serviço.");
                e.preventDefault(); return;
            }
            if (getTotalFotos('item_antes') < 1 || getTotalFotos('item_depois') < 1) {
                alert("Você deve manter ao menos 1 foto do item ANTES e 1 foto DEPOIS.");
                e.preventDefault(); return;
            }
            if (!document.getElementById('dados_reparo').value.trim()) {
                alert("Preencha os dados técnicos do serviço antes de concluir.");
                document.getElementById('dados_reparo').focus();
                e.preventDefault(); return;
            }
            if (!document.getElementById('assinatura_digital').value) {
                alert("A assinatura digital é obrigatória para concluir o serviço.");
                e.preventDefault(); return;
            }
        }

        // Remove eventuais inputs gerados previamente
        this.querySelectorAll('.dynamic-upload-input').forEach(el => el.remove());

        // Inputs hidden com IDs das fotos antigas removidas
        fotosRemovidasIds.forEach(fotoId => {
            let input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'remove_fotos[]';
            input.value = fotoId;
            input.className = 'dynamic-upload-input';
            this.appendChild(input);
        });

        // Inputs hidden com novas fotos Base64
        for (let name in fotosProcessadas) {
            fotosProcessadas[name].forEach(base64 => {
                let input = document.createElement('input');
                input.type = 'hidden';
                input.name = `base64_${name}[]`;
                input.value = base64;
                input.className = 'dynamic-upload-input';
                this.appendChild(input);
            });
        }

        let loadingDiv = document.createElement('div');
        loadingDiv.innerHTML = '<div style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(1,51,32,0.85);z-index:99999;display:flex;justify-content:center;align-items:center;color:white;flex-direction:column;"><h2>Salvando dados e fotos comprimidas...</h2><p>Por favor, aguarde.</p></div>';
        document.body.appendChild(loadingDiv);
    });

    // Geolocalização
    document.getElementById('btnGeoloc').addEventListener('click', function() {
        if (window.location.protocol !== 'https:' && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
            alert("Atenção: A maioria dos navegadores só permite acessar o GPS em conexões seguras (HTTPS).");
        }
        if (navigator.geolocation) {
            document.getElementById('geoStatus').innerText = "Capturando...";
            navigator.geolocation.getCurrentPosition(function(position) {
                document.getElementById('latitude').value = position.coords.latitude;
                document.getElementById('longitude').value = position.coords.longitude;
                document.getElementById('geoStatus').innerText = `Localização capturada (Lat: ${position.coords.latitude.toFixed(6)}, Lng: ${position.coords.longitude.toFixed(6)})`;
                document.getElementById('geoStatus').style.color = "var(--color-primary)";
                document.getElementById('geoStatus').style.fontWeight = "600";
            }, function() {
                document.getElementById('geoStatus').innerText = "Erro ao capturar GPS.";
                document.getElementById('geoStatus').style.color = "var(--color-danger)";
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
        } else {
            alert("Geolocalização não é suportada por este navegador.");
        }
    });

    // Assinatura Digital via Canvas
    const modal = document.getElementById('signatureModal');
    const canvas = document.getElementById('signatureCanvas');
    const ctx = canvas.getContext('2d');
    let isDrawing = false;
    let hasDrawn = false;

    function resizeCanvas() {
        const rect = canvas.parentElement.getBoundingClientRect();
        canvas.width = rect.width;
        canvas.height = 250;
        ctx.lineWidth = 3;
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#000000';
        hasDrawn = false;
    }

    document.getElementById('btnOpenSignature').addEventListener('click', function() {
        modal.style.display = 'flex';
        resizeCanvas();
    });

    window.addEventListener('resize', function() {
        if (modal.style.display === 'flex' && !hasDrawn) {
            resizeCanvas();
        }
    });

    document.getElementById('btnCloseSignature').addEventListener('click', function() {
        modal.style.display = 'none';
    });

    document.getElementById('btnClearSignature').addEventListener('click', function() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasDrawn = false;
    });

    document.getElementById('btnSavesignature').addEventListener('click', function() {
        if (!hasDrawn) {
            alert("Por favor, desenhe a assinatura antes de salvar.");
            return;
        }
        const dataURL = canvas.toDataURL('image/png');
        document.getElementById('assinatura_digital').value = dataURL;
        document.getElementById('signaturePreview').src = dataURL;
        document.getElementById('signaturePreviewContainer').style.display = 'block';
        modal.style.display = 'none';
    });

    function getCoordinates(e) {
        const rect = canvas.getBoundingClientRect();
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;
        let clientX, clientY;
        if (e.touches && e.touches.length > 0) {
            clientX = e.touches[0].clientX;
            clientY = e.touches[0].clientY;
        } else {
            clientX = e.clientX;
            clientY = e.clientY;
        }
        return { x: (clientX - rect.left) * scaleX, y: (clientY - rect.top) * scaleY };
    }

    function startDrawing(e) {
        e.preventDefault();
        isDrawing = true;
        const coords = getCoordinates(e);
        ctx.beginPath();
        ctx.moveTo(coords.x, coords.y);
    }

    function draw(e) {
        if (!isDrawing) return;
        e.preventDefault();
        hasDrawn = true;
        const coords = getCoordinates(e);
        ctx.lineTo(coords.x, coords.y);
        ctx.stroke();
    }

    function stopDrawing() {
        isDrawing = false;
        ctx.closePath();
    }

    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', stopDrawing);
    canvas.addEventListener('mouseout', stopDrawing);

    canvas.addEventListener('touchstart', startDrawing, { passive: false });
    canvas.addEventListener('touchmove', draw, { passive: false });
    canvas.addEventListener('touchend', stopDrawing);
    canvas.addEventListener('touchcancel', stopDrawing);

    // Cancel Modal Logic
    const cancelModal = document.getElementById('cancelModal');
    const btnTriggerCancel = document.getElementById('btnTriggerCancel');
    const btnConfirmCancel = document.getElementById('btnConfirmCancel');
    const btnDismissCancel = document.getElementById('btnDismissCancel');
    const motivoInput = document.getElementById('motivo_cancelamento_input');

    if (btnTriggerCancel) {
        btnTriggerCancel.addEventListener('click', function() {
            cancelModal.style.display = 'flex';
            motivoInput.value = '';
            motivoInput.focus();
        });
    }

    if (btnDismissCancel) {
        btnDismissCancel.addEventListener('click', function() {
            cancelModal.style.display = 'none';
        });
    }

    if (btnConfirmCancel) {
        btnConfirmCancel.addEventListener('click', function() {
            const motivo = motivoInput.value.trim();
            if (!motivo) {
                alert("Por favor, preencha o motivo do cancelamento.");
                motivoInput.focus();
                return;
            }

            const id = "<?= (int)$vistoria['id'] ?>";
            window.location.href = '<?= BASE_URL ?>/vistorias/cancelar/' + id + '?motivo=' + encodeURIComponent(motivo);
        });
    }
</script>
