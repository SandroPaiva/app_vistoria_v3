<?php
$e = $empresa;
$imagensExistentes = array_map(fn($img) => [
    'id' => (int)$img['id'],
    'url' => BASE_URL . $img['caminho_arquivo'],
], $e['imagens_login'] ?? []);

$redesConfig = [
    ['key' => 'instagram', 'label' => 'Instagram', 'icon' => 'fa-brands fa-instagram', 'placeholder' => 'https://instagram.com/suaempresa'],
    ['key' => 'facebook',  'label' => 'Facebook',  'icon' => 'fa-brands fa-facebook-f', 'placeholder' => 'https://facebook.com/suaempresa'],
    ['key' => 'whatsapp',  'label' => 'WhatsApp',  'icon' => 'fa-brands fa-whatsapp',   'placeholder' => 'https://wa.me/5511999999999 ou (11) 99999-9999'],
    ['key' => 'linkedin',  'label' => 'LinkedIn',  'icon' => 'fa-brands fa-linkedin-in','placeholder' => 'https://linkedin.com/company/suaempresa'],
    ['key' => 'youtube',   'label' => 'YouTube',   'icon' => 'fa-brands fa-youtube',    'placeholder' => 'https://youtube.com/@suaempresa'],
    ['key' => 'site',      'label' => 'Website',   'icon' => 'fa-solid fa-globe',       'placeholder' => 'https://suaempresa.com.br'],
];
?>

<div class="panel">
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h3 style="margin: 0;"><i class="fa-solid fa-building text-primary"></i> Configurações da Empresa</h3>
            <p style="color: var(--color-mid); font-size: 13px; margin-top: 4px;">
                Personalize a identidade visual, dados institucionais, redes sociais e slideshow da tela de login. Marque <strong>Ignorar</strong> em qualquer item que não deseje exibir.
            </p>
        </div>
        <a href="<?= BASE_URL ?>/dashboard" class="btn btn-secondary" style="padding: 8px 16px; font-size: 12px;">
            <i class="fa-solid fa-arrow-left"></i> Voltar
        </a>
    </div>

    <form action="<?= BASE_URL ?>/empresa/salvar" method="POST" id="formEmpresaConfig">
        <input type="hidden" name="logo_base64" id="logo_base64" value="">
        <input type="hidden" name="remover_logo" id="remover_logo" value="0">

        <!-- 1. IDENTIDADE VISUAL (LOGO PNG + NOME) -->
        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 8px; margin-bottom: 16px; color: var(--color-primary-dark);">
            <i class="fa-solid fa-palette"></i> 1. Identidade Visual (Exibida acima do Login e no Sistema)
        </h4>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 20px; margin-bottom: 26px;">
            <!-- Card Logo PNG -->
            <div class="config-field-card" data-ignore-group="logo" style="background: var(--color-surface); padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <label class="form-label" style="margin: 0;"><i class="fa-regular fa-image text-primary"></i> Logo da Empresa (PNG)</label>
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: var(--color-mid); cursor: pointer;">
                        <input type="checkbox" name="ignorar_logo" value="1" class="ignore-toggle" data-target="logo" <?= !empty($e['ignorar_logo']) ? 'checked' : '' ?> style="accent-color: var(--color-danger);">
                        Ignorar
                    </label>
                </div>

                <div class="ignore-content" data-content="logo">
                    <div id="logoPreviewBox" style="background: #fff; border: 2px dashed var(--color-border); border-radius: var(--radius-sm); padding: 16px; text-align: center; margin-bottom: 12px; min-height: 92px; display: flex; align-items: center; justify-content: center;">
                        <?php if (!empty($e['logo_path'])): ?>
                            <img id="logoPreviewImg" src="<?= htmlspecialchars(BASE_URL . $e['logo_path']) ?>" alt="Logo atual" style="max-height: 70px; max-width: 100%; object-fit: contain;">
                            <span id="logoPlaceholderText" style="display: none; color: var(--color-mid); font-weight: 600; font-size: 13px;">Sua Logo Aqui</span>
                        <?php else: ?>
                            <img id="logoPreviewImg" src="" alt="Preview Logo" style="display: none; max-height: 70px; max-width: 100%; object-fit: contain;">
                            <span id="logoPlaceholderText" style="color: var(--color-mid); font-weight: 600; font-size: 13px;">Sua Logo Aqui</span>
                        <?php endif; ?>
                    </div>

                    <input type="file" id="logoInputFile" accept="image/png,.png" style="display: none;">
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <label for="logoInputFile" class="btn btn-secondary" style="padding: 7px 12px; font-size: 11px; cursor: pointer;">
                            <i class="fa-solid fa-upload"></i> Selecionar PNG
                        </label>
                        <button type="button" id="btnRemoverLogo" class="btn btn-danger" style="padding: 7px 12px; font-size: 11px; display: <?= !empty($e['logo_path']) ? 'inline-flex' : 'none' ?>;">
                            <i class="fa-solid fa-trash"></i> Remover
                        </button>
                    </div>
                    <small style="display: block; color: var(--color-mid); font-size: 11px; margin-top: 6px;">
                        Formato obrigatório: <strong>PNG</strong> (com fundo transparente recomendado). Sempre exibida acima do nome da empresa.
                    </small>
                </div>
            </div>

            <!-- Card Nome da Empresa -->
            <div class="config-field-card" data-ignore-group="nome" style="background: var(--color-surface); padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <label class="form-label" for="nome_empresa" style="margin: 0;"><i class="fa-solid fa-signature text-primary"></i> Nome da Empresa</label>
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: var(--color-mid); cursor: pointer;">
                        <input type="checkbox" name="ignorar_nome" value="1" class="ignore-toggle" data-target="nome" <?= !empty($e['ignorar_nome']) ? 'checked' : '' ?> style="accent-color: var(--color-danger);">
                        Ignorar
                    </label>
                </div>

                <div class="ignore-content" data-content="nome">
                    <input type="text" name="nome_empresa" id="nome_empresa" class="form-control"
                           value="<?= htmlspecialchars((string)($e['nome_empresa'] ?? '')) ?>"
                           placeholder="Ex: Auto Vidros Express">
                    <small style="display: block; color: var(--color-mid); font-size: 11px; margin-top: 8px;">
                        Exibido na tela de login (abaixo da logo), no menu lateral e no cabeçalho dos laudos em PDF. Se deixado em branco (e não ignorado), aparecerá <em>"Nome da sua Empresa aqui"</em> na tela de login.
                    </small>
                </div>
            </div>
        </div>

        <!-- 2. ENDEREÇO (GOOGLE MAPS) E CNPJ -->
        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 8px; margin-bottom: 16px; color: var(--color-primary-dark);">
            <i class="fa-solid fa-map-location-dot"></i> 2. Endereço, Google Maps e CNPJ (Rodapé da Tela de Login)
        </h4>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 20px; margin-bottom: 26px;">
            <!-- Endereço + Maps -->
            <div class="config-field-card" data-ignore-group="endereco" style="background: var(--color-surface); padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <label class="form-label" for="endereco" style="margin: 0;"><i class="fa-solid fa-location-dot text-primary"></i> Endereço e Google Maps</label>
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: var(--color-mid); cursor: pointer;">
                        <input type="checkbox" name="ignorar_endereco" value="1" class="ignore-toggle" data-target="endereco" <?= !empty($e['ignorar_endereco']) ? 'checked' : '' ?> style="accent-color: var(--color-danger);">
                        Ignorar
                    </label>
                </div>

                <div class="ignore-content" data-content="endereco">
                    <div class="form-group" style="margin-bottom: 10px;">
                        <input type="text" name="endereco" id="endereco" class="form-control"
                               value="<?= htmlspecialchars((string)($e['endereco'] ?? '')) ?>"
                               placeholder="Ex: Av. Paulista, 1000 - São Paulo/SP">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" for="google_maps_url" style="font-size: 11px;">Link direto do Google Maps (Opcional)</label>
                        <input type="text" name="google_maps_url" id="google_maps_url" class="form-control"
                               value="<?= htmlspecialchars((string)($e['google_maps_url'] ?? '')) ?>"
                               placeholder="https://maps.google.com/?q=...">
                        <small style="display: block; color: var(--color-mid); font-size: 11px; margin-top: 4px;">
                            Se deixado em branco, o endereço será transformado automaticamente em link clicável para busca no Google Maps.
                        </small>
                    </div>
                </div>
            </div>

            <!-- CNPJ -->
            <div class="config-field-card" data-ignore-group="cnpj" style="background: var(--color-surface); padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <label class="form-label" for="cnpj" style="margin: 0;"><i class="fa-solid fa-file-invoice text-primary"></i> CNPJ</label>
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: var(--color-mid); cursor: pointer;">
                        <input type="checkbox" name="ignorar_cnpj" value="1" class="ignore-toggle" data-target="cnpj" <?= !empty($e['ignorar_cnpj']) ? 'checked' : '' ?> style="accent-color: var(--color-danger);">
                        Ignorar
                    </label>
                </div>

                <div class="ignore-content" data-content="cnpj">
                    <input type="text" name="cnpj" id="cnpj" class="form-control" maxlength="18"
                           value="<?= htmlspecialchars((string)($e['cnpj'] ?? '')) ?>"
                           placeholder="00.000.000/0000-00">
                    <small style="display: block; color: var(--color-mid); font-size: 11px; margin-top: 8px;">
                        Exibido no rodapé da tela de login e no cabeçalho dos laudos técnicos em PDF.
                    </small>
                </div>
            </div>
        </div>

        <!-- 3. REDES SOCIAIS (COM IGNORAR INDIVIDUAL) -->
        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 8px; margin-bottom: 16px; color: var(--color-primary-dark);">
            <i class="fa-solid fa-share-nodes"></i> 3. Redes Sociais (Rodapé da Tela de Login)
        </h4>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 14px; margin-bottom: 26px;">
            <?php foreach ($redesConfig as $rc): ?>
                <?php
                    $colUrl = $rc['key'] . '_url';
                    $colIgn = 'ignorar_' . $rc['key'];
                ?>
                <div class="config-field-card" data-ignore-group="<?= $rc['key'] ?>" style="background: var(--color-surface); padding: 14px; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <label class="form-label" for="<?= $colUrl ?>" style="margin: 0; font-size: 12px;">
                            <i class="<?= $rc['icon'] ?> text-primary"></i> <?= $rc['label'] ?>
                        </label>
                        <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 600; color: var(--color-mid); cursor: pointer;">
                            <input type="checkbox" name="<?= $colIgn ?>" value="1" class="ignore-toggle" data-target="<?= $rc['key'] ?>" <?= !empty($e[$colIgn]) ? 'checked' : '' ?> style="accent-color: var(--color-danger);">
                            Ignorar
                        </label>
                    </div>
                    <div class="ignore-content" data-content="<?= $rc['key'] ?>">
                        <input type="text" name="<?= $colUrl ?>" id="<?= $colUrl ?>" class="form-control" style="padding: 10px 12px; font-size: 13px;"
                               value="<?= htmlspecialchars((string)($e[$colUrl] ?? '')) ?>"
                               placeholder="<?= htmlspecialchars($rc['placeholder']) ?>">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 4. IMAGENS DE FUNDO DA TELA DE LOGIN (ATÉ 5, 1920x1080 JPG OTIMIZADO) -->
        <h4 style="border-bottom: 1px solid var(--color-border); padding-bottom: 8px; margin-bottom: 16px; color: var(--color-primary-dark);">
            <i class="fa-solid fa-images"></i> 4. Imagens de Fundo da Tela de Login (Slideshow Suave)
        </h4>

        <div class="config-field-card" data-ignore-group="bg_login" style="background: var(--color-surface); padding: 18px; border-radius: var(--radius-md); border: 1px solid var(--color-border); margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
                <div>
                    <strong style="font-size: 13px; color: var(--color-dark);">
                        Galeria de Fundo (<span id="bgCounterText">0/5</span> imagens)
                    </strong>
                    <div style="font-size: 11px; color: var(--color-mid); margin-top: 2px;">
                        Obrigatório: formato <strong>JPG</strong> com resolução exata de <strong>1920x1080</strong> pixels. O sistema otimiza automaticamente o peso da imagem no envio.
                    </div>
                </div>
                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: var(--color-mid); cursor: pointer;">
                    <input type="checkbox" name="ignorar_bg_login" value="1" class="ignore-toggle" data-target="bg_login" <?= !empty($e['ignorar_bg_login']) ? 'checked' : '' ?> style="accent-color: var(--color-danger);">
                    Ignorar imagens de fundo (usar gradiente padrão)
                </label>
            </div>

            <div class="ignore-content" data-content="bg_login">
                <div style="display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 16px;">
                    <div style="min-width: 220px;">
                        <label class="form-label" for="login_bg_intervalo" style="font-size: 12px;">Tempo de Transição entre Imagens *</label>
                        <select name="login_bg_intervalo" id="login_bg_intervalo" class="form-control" style="padding: 10px 12px;">
                            <option value="5" <?= (int)$e['login_bg_intervalo'] === 5 ? 'selected' : '' ?>>5 segundos</option>
                            <option value="10" <?= (int)$e['login_bg_intervalo'] === 10 ? 'selected' : '' ?>>10 segundos</option>
                            <option value="15" <?= (int)$e['login_bg_intervalo'] === 15 ? 'selected' : '' ?>>15 segundos</option>
                        </select>
                    </div>

                    <div>
                        <input type="file" id="bgInputFiles" accept="image/jpeg,.jpg,.jpeg" multiple style="display: none;">
                        <label for="bgInputFiles" class="btn btn-primary" style="padding: 10px 18px; font-size: 12px; cursor: pointer;">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Adicionar Imagens 1920x1080 (JPG)
                        </label>
                    </div>
                </div>

                <div id="bgErrorBox" style="display: none; background: rgba(211, 47, 47, 0.1); border-left: 4px solid var(--color-danger); color: #B71C1C; padding: 10px 14px; border-radius: 6px; font-size: 12px; margin-bottom: 14px;"></div>

                <div id="bgPreviewGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px;"></div>
            </div>
        </div>

        <div style="display: flex; gap: 12px; flex-wrap: wrap; border-top: 1px solid var(--color-border); padding-top: 1.5rem;">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> Salvar Configurações da Empresa
            </button>
            <a href="<?= BASE_URL ?>/dashboard" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<script>
const MAX_BG_IMAGES = 5;
const bgExistentes = <?= json_encode($imagensExistentes, JSON_UNESCAPED_SLASHES) ?> || [];
const bgRemovidasIds = [];
const bgNovas = []; // { base64, origKb, optKb }

// 1. Visual toggle dos checkboxes "Ignorar"
function atualizarEstadoIgnorar() {
    document.querySelectorAll('.ignore-toggle').forEach(cb => {
        const target = cb.dataset.target;
        const content = document.querySelector(`.ignore-content[data-content="${target}"]`);
        if (content) {
            content.style.opacity = cb.checked ? '0.45' : '1';
        }
    });
}
document.querySelectorAll('.ignore-toggle').forEach(cb => cb.addEventListener('change', atualizarEstadoIgnorar));
atualizarEstadoIgnorar();

// 2. Máscara leve de CNPJ
const cnpjInput = document.getElementById('cnpj');
if (cnpjInput) {
    cnpjInput.addEventListener('input', function(e) {
        let v = e.target.value.replace(/\D/g, '').slice(0, 14);
        if (v.length > 12) v = v.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{0,2})/, '$1.$2.$3/$4-$5');
        else if (v.length > 8) v = v.replace(/^(\d{2})(\d{3})(\d{3})(\d{0,4})/, '$1.$2.$3/$4');
        else if (v.length > 5) v = v.replace(/^(\d{2})(\d{3})(\d{0,3})/, '$1.$2.$3');
        else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,3})/, '$1.$2');
        e.target.value = v;
    });
}

// 3. Upload e otimização da Logo PNG
const logoFileInput = document.getElementById('logoInputFile');
const logoBase64Input = document.getElementById('logo_base64');
const removerLogoInput = document.getElementById('remover_logo');
const logoPreviewImg = document.getElementById('logoPreviewImg');
const logoPlaceholderText = document.getElementById('logoPlaceholderText');
const btnRemoverLogo = document.getElementById('btnRemoverLogo');

if (logoFileInput) {
    logoFileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        e.target.value = '';

        if (file.type !== 'image/png' && !file.name.toLowerCase().endsWith('.png')) {
            alert('A logo da empresa deve ser uma imagem no formato PNG (.png).');
            return;
        }

        const reader = new FileReader();
        reader.onload = ev => {
            const img = new Image();
            img.onload = () => {
                // Otimiza mantendo transparência PNG caso ultrapasse 600px de largura
                let w = img.naturalWidth;
                let h = img.naturalHeight;
                const maxW = 600;
                if (w > maxW) {
                    h = Math.round(h * (maxW / w));
                    w = maxW;
                }
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, w, h);
                ctx.drawImage(img, 0, 0, w, h);

                const pngDataUrl = canvas.toDataURL('image/png');
                logoBase64Input.value = pngDataUrl;
                removerLogoInput.value = '0';
                logoPreviewImg.src = pngDataUrl;
                logoPreviewImg.style.display = 'inline-block';
                logoPlaceholderText.style.display = 'none';
                btnRemoverLogo.style.display = 'inline-flex';
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });
}

if (btnRemoverLogo) {
    btnRemoverLogo.addEventListener('click', function() {
        logoBase64Input.value = '';
        removerLogoInput.value = '1';
        logoPreviewImg.src = '';
        logoPreviewImg.style.display = 'none';
        logoPlaceholderText.style.display = 'inline';
        btnRemoverLogo.style.display = 'none';
    });
}

// 4. Upload, validação rigorosa 1920x1080 JPG e compressão das imagens de fundo
function showBgError(msg) {
    const box = document.getElementById('bgErrorBox');
    if (!msg) {
        box.style.display = 'none';
        box.innerHTML = '';
        return;
    }
    box.style.display = 'block';
    box.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> ${msg}`;
}

function getTotalBg() {
    return bgExistentes.length + bgNovas.length;
}

function renderBgGrid() {
    const grid = document.getElementById('bgPreviewGrid');
    const counter = document.getElementById('bgCounterText');
    counter.textContent = `${getTotalBg()}/${MAX_BG_IMAGES}`;
    grid.innerHTML = '';

    if (getTotalBg() === 0) {
        grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 24px; border: 1px dashed var(--color-border); border-radius: 8px; color: var(--color-mid); font-size: 12px;">Nenhuma imagem de fundo cadastrada. A tela de login usará o gradiente padrão até que você adicione imagens 1920x1080 JPG.</div>';
        return;
    }

    bgExistentes.forEach((img, idx) => {
        const card = document.createElement('div');
        card.style = 'position: relative; border-radius: 8px; overflow: hidden; border: 2px solid #035A38; background: #000; aspect-ratio: 16 / 9;';
        card.innerHTML = `
            <img src="${img.url}" style="width:100%;height:100%;object-fit:cover;display:block;">
            <span style="position:absolute;bottom:6px;left:6px;background:rgba(3,90,56,0.9);color:#fff;font-size:10px;padding:2px 7px;border-radius:4px;font-weight:700;">Salva #${idx + 1} • 1920x1080</span>
        `;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.innerHTML = '&times;';
        btn.title = 'Remover imagem';
        btn.style = 'position:absolute;top:6px;right:6px;background:rgba(211,47,47,0.92);color:#fff;border:none;border-radius:50%;width:24px;height:24px;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;';
        btn.onclick = () => {
            bgRemovidasIds.push(img.id);
            bgExistentes.splice(idx, 1);
            renderBgGrid();
        };
        card.appendChild(btn);
        grid.appendChild(card);
    });

    bgNovas.forEach((item, idx) => {
        const card = document.createElement('div');
        card.style = 'position: relative; border-radius: 8px; overflow: hidden; border: 2px solid #61CE70; background: #000; aspect-ratio: 16 / 9;';
        card.innerHTML = `
            <img src="${item.base64}" style="width:100%;height:100%;object-fit:cover;display:block;">
            <span style="position:absolute;bottom:6px;left:6px;background:rgba(1,51,32,0.9);color:#fff;font-size:10px;padding:2px 7px;border-radius:4px;font-weight:700;">Nova • ${item.optKb} KB (de ${item.origKb} KB)</span>
        `;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.innerHTML = '&times;';
        btn.title = 'Remover imagem';
        btn.style = 'position:absolute;top:6px;right:6px;background:rgba(211,47,47,0.92);color:#fff;border:none;border-radius:50%;width:24px;height:24px;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;';
        btn.onclick = () => {
            bgNovas.splice(idx, 1);
            renderBgGrid();
        };
        card.appendChild(btn);
        grid.appendChild(card);
    });
}

function processarImagemFundo(file) {
    return new Promise((resolve, reject) => {
        const isJpg = file.type === 'image/jpeg' || /\.jpe?g$/i.test(file.name);
        if (!isJpg) {
            reject(`"${file.name}" rejeitada: apenas formato JPG (.jpg/.jpeg) é aceito.`);
            return;
        }

        const reader = new FileReader();
        reader.onload = ev => {
            const img = new Image();
            img.onload = () => {
                if (img.naturalWidth !== 1920 || img.naturalHeight !== 1080) {
                    reject(`"${file.name}" rejeitada: resolução ${img.naturalWidth}x${img.naturalHeight}px. Obrigatório exatamente 1920x1080px.`);
                    return;
                }

                // Otimiza a imagem mantendo 1920x1080 em qualidade leve para carregamento rápido
                const canvas = document.createElement('canvas');
                canvas.width = 1920;
                canvas.height = 1080;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, 1920, 1080);

                let quality = 0.72;
                let dataUrl = canvas.toDataURL('image/jpeg', quality);
                // Se ainda ficar acima de ~450 KB em Base64 (~340 KB binário), comprime mais um degrau
                if (dataUrl.length > 600000) {
                    dataUrl = canvas.toDataURL('image/jpeg', 0.60);
                }

                const origKb = Math.max(1, Math.round(file.size / 1024));
                const optKb = Math.max(1, Math.round((dataUrl.length * 0.75) / 1024));
                resolve({ base64: dataUrl, origKb, optKb });
            };
            img.onerror = () => reject(`Não foi possível ler a imagem "${file.name}".`);
            img.src = ev.target.result;
        };
        reader.onerror = () => reject(`Erro ao carregar o arquivo "${file.name}".`);
        reader.readAsDataURL(file);
    });
}

const bgInput = document.getElementById('bgInputFiles');
if (bgInput) {
    bgInput.addEventListener('change', async function(e) {
        let files = Array.from(e.target.files);
        e.target.value = '';
        if (files.length === 0) return;

        showBgError('');
        const erros = [];

        for (const file of files) {
            if (getTotalBg() >= MAX_BG_IMAGES) {
                erros.push(`Limite máximo de ${MAX_BG_IMAGES} imagens atingido.`);
                break;
            }
            try {
                const processed = await processarImagemFundo(file);
                bgNovas.push(processed);
                renderBgGrid();
            } catch (errMsg) {
                erros.push(errMsg);
            }
        }

        if (erros.length > 0) {
            showBgError(erros.join(' '));
        }
    });
}

document.getElementById('formEmpresaConfig').addEventListener('submit', function() {
    this.querySelectorAll('.dynamic-bg-input').forEach(el => el.remove());

    bgRemovidasIds.forEach(id => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'remove_bg_ids[]';
        inp.value = String(id);
        inp.className = 'dynamic-bg-input';
        this.appendChild(inp);
    });

    bgNovas.forEach(item => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'bg_base64[]';
        inp.value = item.base64;
        inp.className = 'dynamic-bg-input';
        this.appendChild(inp);
    });
});

renderBgGrid();
</script>
