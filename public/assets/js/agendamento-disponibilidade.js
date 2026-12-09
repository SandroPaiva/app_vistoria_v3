/**
 * Sistema de Vistoria V3 - Disponibilidade Dinâmica de Técnicos no Agendamento
 * Filtra o select de técnicos conforme a Faixa de Horas (dias da semana + blocos de Serviço)
 * e oculta técnicos que já possuem serviço agendado no mesmo horário.
 */
function initAgendamentoDisponibilidade(config) {
    const dateInput = document.getElementById(config.dateInputId);
    const duracaoSelect = config.duracaoSelectId ? document.getElementById(config.duracaoSelectId) : null;
    const tecnicoSelect = document.getElementById(config.tecnicoSelectId);
    const feedbackEl = document.getElementById(config.feedbackId);
    const baseUrl = config.baseUrl || '';
    const ignoreVistoriaId = config.ignoreVistoriaId || 0;
    const requireTecnicoWhenDated = Boolean(config.requireTecnicoWhenDated);

    if (!dateInput || !tecnicoSelect) return;

    // Preserva opções originais para quando o campo de data ficar vazio
    const initialOptions = Array.from(tecnicoSelect.options).map(opt => ({
        value: opt.value,
        text: opt.textContent,
        selected: opt.selected
    }));
    const placeholderText = initialOptions.length > 0 && initialOptions[0].value === ''
        ? initialOptions[0].text
        : 'Selecione o técnico responsável...';

    let lastRequestId = 0;

    function setFeedback(text, type) {
        if (!feedbackEl) return;
        if (!text) {
            feedbackEl.style.display = 'none';
            feedbackEl.innerHTML = '';
            return;
        }
        feedbackEl.style.display = 'block';
        if (type === 'success') {
            feedbackEl.style.background = 'rgba(3, 90, 56, 0.08)';
            feedbackEl.style.borderLeft = '4px solid #035A38';
            feedbackEl.style.color = '#035A38';
            feedbackEl.innerHTML = `<i class="fa-solid fa-circle-check"></i> ${escapeText(text)}`;
        } else if (type === 'warning') {
            feedbackEl.style.background = 'rgba(211, 47, 47, 0.08)';
            feedbackEl.style.borderLeft = '4px solid #D32F2F';
            feedbackEl.style.color = '#B71C1C';
            feedbackEl.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> ${escapeText(text)}`;
        } else {
            feedbackEl.style.background = 'rgba(0, 0, 0, 0.04)';
            feedbackEl.style.borderLeft = '4px solid #7A7A7A';
            feedbackEl.style.color = '#4A4A4A';
            feedbackEl.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> ${escapeText(text)}`;
        }
    }

    function escapeText(str) {
        const div = document.createElement('div');
        div.textContent = str || '';
        return div.innerHTML;
    }

    function restoreInitialOptions(keepValue) {
        tecnicoSelect.innerHTML = '';
        initialOptions.forEach(optData => {
            const opt = document.createElement('option');
            opt.value = optData.value;
            opt.textContent = optData.text;
            if (keepValue && optData.value === keepValue) {
                opt.selected = true;
            }
            tecnicoSelect.appendChild(opt);
        });
        setFeedback('', 'info');
    }

    async function atualizarTecnicosDisponiveis() {
        const dtVal = (dateInput.value || '').trim();
        const currentSelected = tecnicoSelect.value;

        if (!dtVal) {
            restoreInitialOptions(currentSelected);
            return;
        }

        const reqId = ++lastRequestId;
        setFeedback('Verificando faixas de horas e disponibilidade dos técnicos...', 'info');

        try {
            const duracaoVal = duracaoSelect ? (duracaoSelect.value || '60') : '60';
            let url = `${baseUrl}/api/tecnicos-disponiveis?data_agendamento=${encodeURIComponent(dtVal)}&duracao_minutos=${encodeURIComponent(duracaoVal)}`;
            if (ignoreVistoriaId > 0) {
                url += `&ignore_vistoria_id=${encodeURIComponent(ignoreVistoriaId)}`;
            }

            const resp = await fetch(url, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (!resp.ok) {
                throw new Error('Falha ao consultar disponibilidade.');
            }

            const data = await resp.json();
            if (reqId !== lastRequestId) return; // Ignora respostas fora de ordem

            tecnicoSelect.innerHTML = '';

            if (data.tecnicos && data.tecnicos.length > 0) {
                const defaultOpt = document.createElement('option');
                defaultOpt.value = '';
                defaultOpt.textContent = placeholderText;
                tecnicoSelect.appendChild(defaultOpt);

                data.tecnicos.forEach(t => {
                    const opt = document.createElement('option');
                    opt.value = String(t.id);
                    const heTag = t.tipo_periodo === 'Hora Extra' ? ' • Hora Extra' : '';
                    opt.textContent = t.faixa_nome
                        ? `${t.nome_completo} (${t.faixa_nome}${heTag})`
                        : `${t.nome_completo}${heTag}`;
                    if (String(t.id) === String(currentSelected)) {
                        opt.selected = true;
                    }
                    tecnicoSelect.appendChild(opt);
                });

                setFeedback(data.mensagem, 'success');
            } else {
                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = 'Nenhum técnico disponível para este horário';
                tecnicoSelect.appendChild(emptyOpt);

                setFeedback(data.mensagem || 'Nenhum técnico disponível para o dia e horário escolhidos.', 'warning');
            }
        } catch (err) {
            if (reqId !== lastRequestId) return;
            console.error(err);
            setFeedback('Não foi possível consultar a disponibilidade no momento.', 'warning');
        }
    }

    dateInput.addEventListener('change', atualizarTecnicosDisponiveis);
    dateInput.addEventListener('blur', atualizarTecnicosDisponiveis);
    if (duracaoSelect) {
        duracaoSelect.addEventListener('change', atualizarTecnicosDisponiveis);
    }

    const form = dateInput.closest('form');
    if (form && requireTecnicoWhenDated) {
        form.addEventListener('submit', function(e) {
            if (dateInput.value.trim() !== '' && !tecnicoSelect.value) {
                e.preventDefault();
                alert('Para agendar o serviço nesta data e horário, selecione um técnico disponível ou escolha outro horário dentro de uma faixa de serviço.');
                tecnicoSelect.focus();
            }
        });
    }

    // Se já veio com data preenchida (ex: edição de veículo), filtra logo ao carregar
    if (dateInput.value && dateInput.value.trim() !== '') {
        atualizarTecnicosDisponiveis();
    }
}
