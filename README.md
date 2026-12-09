# Pilkington - Sistema de Vistoria Veicular V3

## Visão Geral
Sistema robusto, responsivo e moderno desenvolvido para otimizar as operações de reparo e troca de vidros veiculares da Pilkington. O aplicativo web foi desenhado para máxima produtividade operacional tanto no escritório (administração, supervisão, turnos e agendamentos) quanto em campo (técnicos), contando com ferramentas nativas como gestão de faixas de horas por dia da semana (incluindo Hora Extra), bloqueio automático de agenda por duração do serviço, identificação de atendimento interno/externo, captura de câmera, compressão de imagens no cliente, geolocalização por GPS, assinatura digital em canvas, calendário interativo de agendamentos e dossiê histórico completo dos veículos.

---

## 🛠 Tecnologias e Recursos Utilizados

O projeto prioriza alta performance, manutenibilidade e controle total do código, sem dependências de frameworks pesados:

*   **PHP 8+ (Vanilla MVC com Camada de Models):** Arquitetura Model-View-Controller criada do zero. Responsável pelo roteamento (`Router.php`), controle de acesso por perfil, endurecimento de sessão (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`, `session_regenerate_id`), regras de negócio e camada de acesso a dados desacoplada (`app/Core/Model.php` e `app/Models/*`).
*   **Migrações CLI Dedicadas (`migrate.php` + `database.sql`):** Script de migração idempotente exclusivo via linha de comando (`php migrate.php`) usando `information_schema`, eliminando `ALTER TABLE` por requisição HTTP e garantindo zero locks em produção.
*   **Variáveis de Ambiente (`.env`) e Fuso Horário Sincronizado:** Gerenciador de configuração nativo (`app/Core/Env.php`) com credenciais isoladas (sem fallbacks hardcoded em `config/database.php`), proteção de acesso HTTP via `.htaccess` (raiz, `config/` e `app/`) e sincronização automática de fuso horário entre PHP e MySQL (`APP_TIMEZONE=America/Sao_Paulo`).
*   **MySQL & PDO:** Banco de dados relacional acessado via Prepared Statements nativos (`PDO::ATTR_EMULATE_PREPARES => false`) com índices compostos para consultas de agenda e disponibilidade.
*   **JavaScript (`table-tools.js` & `agendamento-disponibilidade.js`):** Interatividade dinâmica no front-end: compressão de fotos antes do upload, gestão de rascunho com fotos salvas, geolocalização via API do navegador, assinatura digital via HTML5 `<canvas>`, editor visual 24h por dia da semana para faixas de horas, filtragem em tempo real de técnicos disponíveis via AJAX (`/api/tecnicos-disponiveis`), calendário mensal interativo e filtros/ordenação universais em todas as tabelas.
*   **CSS3 (Design System Pilkington V3):** Estilização baseada na paleta verde corporativa (Verde Base `#035A38`, Verde Profundo `#013320`, Verde Destaque `#61CE70`, Superfície `#F7F8F8`), com eliminação total de fundos pretos, regras adaptativas de contraste para botões, tipografia limpa e indicadores de status circulares simplificados.
*   **FontAwesome (CDN):** Ícones padronizados para menus, ações, badges e indicadores de ordenação de colunas.

---

## ⚙️ Instalação, Configuração e Banco de Dados

### 1. Variáveis de Ambiente (`.env`)
Copie o arquivo `.env.example` para `.env` na raiz do projeto e preencha suas credenciais:
```env
DB_HOST=localhost
DB_NAME=pilkington_vistoria
DB_USER=seu_usuario
DB_PASS=sua_senha
DB_CHARSET=utf8mb4
APP_TIMEZONE=America/Sao_Paulo
```

### 2. Criação e Migração do Banco de Dados
*   Para instalar do zero (ex.: via DBeaver ou CLI), execute o script `database.sql` (cria as 5+2 tabelas, índices, administrador padrão `admin` / `admin123` e catálogo inicial de itens de serviço).
*   Para atualizar um banco existente de forma idempotente, execute via terminal na raiz do projeto:
```bash
php migrate.php
```

### 3. Configuração do Apache (Ubuntu/Linux)
Certifique-se de que `mod_rewrite` e `AllowOverride All` estão habilitados e que o grupo `www-data` possui permissão de leitura no `.env` e escrita em `public/assets/img`:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
chgrp www-data .env && chmod 640 .env
chgrp -R www-data public/assets/img && chmod 775 public/assets/img
```

---

## 📦 Módulos do Sistema

### 1. Autenticação, Sessão e Segurança (`AuthController`, `Controller`)
*   Login seguro com hash `BCRYPT`, regeneração de ID de sessão (`session_regenerate_id(true)`) e cookies endurecidos (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`).
*   Bloqueio de login para usuários inativos (`ativo = 0`) e revogação imediata da sessão em `requireLogin()` caso um usuário ativo seja desativado pelo administrador.
*   Controle de acesso baseado em perfis: `Administrador`, `Gerente`, `Supervisor` e `Técnico`.
*   Proteção HTTP (`.htaccess`) bloqueando acesso externo a `.env`, `.git`, `config/`, `app/`, `database.sql` e `migrate.php`.

### 2. Dashboard Operacional (`DashboardController`)
*   **Quadro de Serviços Agendados (Topo Esquerdo):** Exibe a escala de atendimentos para a data selecionada no calendário, informando janela de horário completa (`HH:MM–HH:MM`), duração (`Tempo de Serviço`), veículo (placa em destaque), badge de **Local do Serviço** (`Interno` ou `Externo`), técnico, cliente, tipo de reparo, motivo (se for refação) e botão de ação contextual (*"Iniciar"*, *"Continuar"* ou *"Laudo PDF"*).
*   **Calendário Mensal Interativo (Topo Direito):**
    *   Sincronizado no fuso horário `America/Sao_Paulo`, garantindo que o dia atual (`Hoje`) permaneça válido até as `23:59` sem exibir agendamentos de dias posteriores como sendo de hoje.
    *   Navegação completa entre dias, meses (`<`, `>`) e anos (`<<`, `>>`).
    *   Marcadores pontuais nos dias com agendamentos (passados, presentes e futuros).
    *   Botão **"Hoje"** com **badge numérico do total de serviços ativos (`Agendado`/`Em Andamento`) do dia atual**.
    *   **Filtro instantâneo:** Ao clicar em qualquer dia, a lista de serviços ao lado é atualizada em tempo real via JavaScript.
*   **Visão Personalizada por Perfil:**
    *   Para o perfil **Técnico**, o 1º indicador estatístico exibe **"Serviços Realizados"** (apresentando apenas o total de serviços concluídos pelo técnico logado).
    *   Para os demais perfis (Admin, Gerente, Supervisor), exibe **"Veículos Cadastrados"** (catálogo geral da empresa).
*   **Cards de KPIs com Chaveamento de Tabelas:** Indicadores de Serviços em Andamento, Concluídos e Cancelados que expandem tabelas detalhadas ao clique.

### 3. Gestão de Usuários (`UsuarioController`)
*   Cadastro e controle hierárquico de operadores da oficina e campo, com validação de segurança impedindo que `Gerente` edite, desative ou altere o perfil de `Administrador`/`Gerente`, além de bloqueio de autodesativação e tratamento amigável de login/e-mail duplicados via flash messages.
*   **Vínculo de Faixa de Horas para Técnicos:** Quando o perfil selecionado é **Técnico**, o formulário exibe dinamicamente o seletor de **Faixa de Horas / Turno** (com resumo agrupado dos dias e horários da faixa). Um ou mais técnicos podem compartilhar a mesma faixa.
*   Colunas **Faixa de Horas**, **Ativo** (indicadores circulares simplificados com ícones de *check* e *x*) e **Data Alteração** para auditoria de ações.
*   Ação de **Reativação** para usuários inativos (estilizada em verde `#61CE70`) e dropdown de status no formulário de edição.

### 4. Gestão de Faixas de Horas e Turnos (`FaixaHoraController`, `FaixaHora`)
*   **Múltiplas Faixas/Turnos (`/faixas-horas`):** Permite cadastrar quantas escalas forem necessárias (ex.: Comercial Seg–Sáb, Turno Manhã, Turno Tarde, Plantão Hora Extra) e vinculá-las a um ou mais técnicos.
*   **Horários Independentes por Dia da Semana:** Dentro de uma mesma faixa, cada dia habilitado (`Dom` a `Sáb`) possui sua própria aba e grade de horários (por exemplo: Seg–Sex das `08:00–12:00` e `13:00–18:00`, e Sábado das `08:00–13:00` na mesma faixa).
*   **Três Tipos de Período:**
    *   **Serviço (`Servico`):** Expediente normal disponível para agendamento (verde `#035A38`).
    *   **Hora Extra (`Hora Extra`):** Períodos fora do padrão também disponíveis para agendamento, identificados em destaque âmbar (`(HE)` / `• Hora Extra`).
    *   **Intervalo (`Intervalo`):** Períodos indisponíveis para agendamento (cinza `#CFD8DC`).
*   **Cobertura Obrigatória de `00:00` às `23:59`:** Validação no front-end e no back-end exigindo início às `00:00`, término às `23:59` (nunca `00:00` como fim), continuidade sem lacunas ou sobreposições e pelo menos um período agendável (`Serviço` ou `Hora Extra`) por dia habilitado.
*   **Editor Visual Produtivo:** Barra de timeline 24h em tempo real, resumo semanal clicável, presets rápidos (*Comercial*, *Sábado*, *Manhã*, *Tarde*, *Comercial + Hora Extra*, *Somente Hora Extra*), botões de cópia rápida (*Aplicar a Seg–Sex*, *Aplicar a Todos Ativos*) e preenchimento automático de lacunas com *Intervalo*.
*   **API de Disponibilidade em Tempo Real (`/api/tecnicos-disponiveis`):** Integrada a todas as telas de agendamento via `agendamento-disponibilidade.js`, filtrando técnicos conforme o dia da semana, faixa de horas, duração do serviço e conflitos de agenda.

### 5. Gestão de Veículos, Agendamento & Histórico (`VeiculoController`)
*   **Item de Serviço Alvo Obrigatório:** Seleção obrigatória no cadastro, edição e novo serviço (validada no front-end e no back-end).
*   **Agendamento Inteligente com Tempo de Serviço e Local:**
    *   **Tempo de Serviço (`duracao_minutos`):** Campo ao lado da data/hora com incrementos de 30 em 30 minutos (`00h30` até `08h00`, padrão `01h00`).
    *   **Bloqueio por Janela de Horário:** O técnico fica indisponível na lista durante toda a janela `[início, início + duração)` (evitando sobreposição de horários e invasão de intervalos). Caso o técnico finalize (`Concluído`) ou cancele (`Cancelado`) o serviço antes do tempo previsto, fica **imediatamente disponível** novamente.
    *   **Local do Serviço (`local_servico`):** Opções **Interno (Na loja)** e **Externo (Fora / Cliente)**, exibidas no Dashboard, Serviços, Execução, Dossiê do Veículo e Laudo PDF.
    *   **Sincronização na Edição:** Reagendar data, duração, local ou técnico ao editar o veículo atualiza automaticamente a vistoria `Agendado` correspondente (respeitando a validação de disponibilidade).
*   **Novo Serviço / Refazer:** Para veículos com histórico, disponibiliza ação **"Novo"**, exigindo **Motivo** (`Novo Serviço` ou `Refazer`), **Item de Serviço Alvo** e **Observação Complementar Obrigatória**, preservando integralmente todos os dados cadastrais do veículo (`updateServiceSchedule`) e gravando o `item_reparo_id` individualmente em cada vistoria sem alterar serviços anteriores.
*   **Ação de Histórico e Controle de Acesso:** Botão compacto de olho (`fa-eye`) abrindo o **Dossiê do Veículo (`/veiculos/visualizar/{id}`)** (protegido contra IDOR: técnicos acessam apenas veículos vinculados aos seus próprios serviços), exibindo dados completos, **Próximo Atendimento Agendado** (com duração e local) e **Histórico Completo de Serviços**.

### 6. Gestão de Itens de Reparo (`ItemController`)
*   Catálogo dos serviços oferecidos pela unidade (ex: Para-brisa, Faróis, Vidros Laterais, Vigia, Lanternas, Espelhos, Outros) e classificação técnica (`Reparo de rachaduras` / `Troca completa`). Suporte a inativação e reativação (`#61CE70`).

### 7. Execução de Vistorias e Atendimentos (`VistoriaController`)
*   **Filtro Restrito de Veículo Alvo:** A criação avulsa (`/vistorias/nova`) restringe a seleção exclusivamente a veículos sem nenhum serviço prévio registrado, já integrada ao filtro de disponibilidade por faixa de horas, Tempo de Serviço e Local do Serviço.
*   **Quadro de Escala do Dia:** Quadro superior com os agendamentos do dia (mostrando janela de horário, duração e badge `Interno`/`Externo`) e botão direto **"Iniciar Serviço"** (`/vistorias/iniciar/{id}`).
*   **Fluxo do Técnico:** O botão de novo serviço avulso e o acesso manual à rota `/vistorias/nova` são bloqueados para o perfil Técnico, assegurando que o atendimento seja iniciado a partir dos agendamentos programados.
*   **Checklist de Campo e Rascunho Persistente:**
    *   Carregamento automático das fotos já salvas em rascunhos anteriores, com contador por seção e botão para remover fotos individuais (excluindo do banco e do disco com segurança).
    *   Preservação automática de coordenadas GPS e assinatura já coletadas ao salvar/retomar rascunho; bloqueio de assinatura em branco no canvas.
    *   Validação server-side de imagens Base64 (`getimagesizefromstring`), permissões seguras de arquivo (`0644`/`0775`), validação de quantidades mínimas/máximas e dados técnicos obrigatórios na conclusão.
    *   Bloqueio de edição e cancelamento para serviços já marcados como `Concluído` ou `Cancelado`.

### 8. Relatórios e Laudo em PDF (`VistoriaController@pdf`)
*   Geração instantânea de laudo técnico A4 em `@media print`, organizando dados do veículo/cliente, **Local do Serviço**, **Tempo Previsto**, item de serviço preservado daquela OS, fotos com miniaturas, coordenadas de GPS e assinatura digital escapada com segurança.

### 9. Ferramentas Universais de Listagem (`table-tools.js`)
Injetado globalmente em todas as tabelas `.table` do sistema:
*   **Busca em Tempo Real:** Filtra simultaneamente o texto digitado em todas as colunas.
*   **Filtro "Ativo: SIM" por Padrão:** Inicia selecionado nas tabelas que possuem coluna de status, reconhecendo tanto badges quanto os indicadores circulares (`.status-circle`), permitindo alternar para *"Ativo: NÃO"* ou *"Status: TODOS"*.
*   **Ordenação Bidirecional:** Clique nos cabeçalhos de coluna para ordenar (1º clique ASC, 2º clique DESC), com ícones visuais (`fa-sort`, `fa-sort-up`, `fa-sort-down`), suporte ao formato de data brasileiro (`dd/mm/yyyy hh:mm`), valores numéricos e textos acentuados.
*   **Contador Dinâmico:** Exibe a quantidade de registros visíveis em relação ao total.

### 10. Perfil do Usuário, Troca de Senha e Menu Superior (`PerfilController`)
*   **Menu Dropdown no Cabeçalho:** Gatilho interativo no nome do usuário logado (superior direito) com as opções:
    *   **Ver Perfil (`/perfil`):** Exibe todos os dados da conta (login, email, perfil, status, datas) e permite alterar o nome próprio (`nome_completo`) com atualização imediata da sessão.
    *   **Trocar Senha (`/perfil/senha`):** Formulário seguro que exige a **senha atual** para autorização e a **nova senha inserida duas vezes** com validação de coincidência em tempo real.
    *   **Sair (`/logout`):** Logoff seguro com limpeza da sessão e do cookie.
*   **Barra Lateral Fixa:** Sidebar configurada com `position: fixed` no desktop, garantindo que o menu permaneça estático enquanto apenas o conteúdo central rola verticalmente.

---

## 🐛 Histórico de Problemas Encontrados e Soluções (Troubleshooting)

*   **Problema 1: Layout Genérico fora de Padrão**
    *   *Correção:* Reescrevemos o `style.css` aplicando a paleta oficial da Pilkington, tipografia limpa, cantos arredondados e sombras suaves.
*   **Problema 2: Falha no Login de Administrador**
    *   *Correção:* Geração de hash seguro via `password_hash('admin123', PASSWORD_BCRYPT)` no PHP 8 e atualização no banco e no script `database.sql`.
*   **Problema 3: Vistorias não Salvavam Fotos (Limite de Upload PHP)**
    *   *Correção:* Elevação de `post_max_size` no servidor e criação de um motor nativo em JavaScript no front-end que redimensiona e comprime as fotos para até 1280px via HTML5 Canvas antes do envio.
*   **Problema 4: Câmera não Abrindo Nativa e Imagens Quebradas no PDF**
    *   *Correção:* Substituição de tags de botão por `<label>` com `<input type="file">` nativo para disparar câmera/galeria em dispositivos móveis, além de permissões adequadas (`775` / `www-data`) em `/public/assets/img/`.
*   **Problema 5: Credenciais Hardcoded e SQL Acoplado nos Controllers**
    *   *Correção:* Implementação da classe `Env` com suporte a `.env`/`.gitignore`, remoção completa de senhas literais em `config/database.php`, proteção `.htaccess` e desacoplamento completo da camada de dados em Models (`Usuario`, `ItemReparo`, `Veiculo`, `Vistoria`, `FotoVistoria`, `FaixaHora`).
*   **Problema 6: Controle de Agendamentos, Múltiplos Serviços por Veículo e Visão do Técnico**
    *   *Cenário:* Veículos que precisavam de novo atendimento ou refação não podiam ser atendidos sem perder o histórico anterior, o perfil de técnico tinha acesso a telas de cadastro desnecessárias, e não havia visão de escala diária e mensal.
    *   *Correção:* Inclusão de status `Agendado`, `data_agendamento`, `motivo_servico` e `observacao_motivo`, agendamento no cadastro/edição de veículos, formulário específico de "Novo Serviço / Refazer", dossiê de histórico (`/veiculos/visualizar/{id}`), calendário interativo mensal com navegação dia/mês/ano no Dashboard e adaptação do primeiro indicador para "Serviços Realizados" na visão do Técnico.
*   **Problema 7: Troca de Senha pelo Próprio Usuário, Menu Dropdown e Barra Lateral Fixa**
    *   *Cenário:* Os usuários não tinham autonomia para alterar sua senha ou nome sem solicitar ao administrador, o menu superior era estático e a barra lateral rolava junto com o conteúdo da página em telas compridas.
    *   *Correção:* Criação do `PerfilController`, rotas `/perfil` e `/perfil/senha` com validação de senha atual e dupla confirmação de nova senha, menu suspenso interativo no cabeçalho e fixação estrutural da `.sidebar` via CSS (`position: fixed`) com rolagem independente do `.main-content`.
*   **Problema 8: Modernização da Identidade Visual, Regras de Contraste e Simplificação de Ações**
    *   *Correção:* Remoção de tons pretos em planos de fundo (substituídos por `#035A38`, `#024229`, `#013320`), padronização de cabeçalhos em `#61CE70`, indicadores circulares simplificados (`.status-circle`), ação de Histórico compactada em ícone de olho (`fa-eye`) e padronização dos botões Reativar/Desativar.
*   **Problema 9: Estabilização, Segurança, Integridade de Dados e Rascunho de Vistoria (Fase 1)**
    *   *Cenário:* Foram identificados bugs críticos: `ALTER TABLE` rodando em toda requisição HTTP em `Database.php`; login permitido para usuários inativos; brecha no `UsuarioController::update()` permitindo que Gerente alterasse usuários de perfis superiores; `storeNovoServico()` zerando chassi/modelo/proprietário do veículo; histórico de `item_reparo_id` sobrescrito em serviços anteriores; rascunhos de vistoria que não carregavam fotos salvas nem preservavam GPS; ausência de validação server-side das imagens Base64 e da assinatura em branco; e dependência da extensão `php-mbstring` não instalada no ambiente.
    *   *Correção:*
        1. Auto-migrations removidas de `Database.php` e centralizadas no migrador CLI `migrate.php`; `PDO::ATTR_EMULATE_PREPARES => false` ativado.
        2. Hardening de sessão (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`, `session_regenerate_id`), bloqueio de usuários inativos no login e em `requireLogin()`, correção do RBAC em `UsuarioController` e proteção contra IDOR em `VeiculoController::show()`.
        3. Criado `Veiculo::updateServiceSchedule()` (preservando todos os dados do veículo), adicionada coluna `vistorias.item_reparo_id` para imutabilidade do histórico e sincronização automática do agendamento ao editar veículo.
        4. `VistoriaController` e `executar.php` passaram a carregar/excluir fotos salvas no rascunho, preservar GPS, validar imagens Base64 e regras de conclusão no servidor, bloquear assinatura vazia e impedir edição/cancelamento de serviços finalizados.
        5. Substituídas chamadas diretas a `mb_*` por fallback compatível caso `php-mbstring` não esteja habilitada.
*   **Problema 10: Controle de Turnos, Faixas de Horas por Dia da Semana e Hora Extra**
    *   *Cenário:* Técnicos trabalham em turnos e dias distintos (inclusive com carga horária diferente aos sábados ou em períodos de Hora Extra) e não havia bloqueio para impedir dois agendamentos simultâneos para o mesmo técnico.
    *   *Correção:* Criado o módulo completo **Faixas de Horas** (`faixas_horas` e `faixas_horas_blocos` com `dia_semana` e `ENUM('Servico', 'Hora Extra', 'Intervalo')`), editor visual `00:00–23:59` com abas independentes por dia da semana, vínculo no cadastro de usuários com perfil **Técnico** e filtro dinâmico `/api/tecnicos-disponiveis` (com validação duplicada no servidor).
*   **Problema 11: Agendamentos de Amanhã Aparecendo como "Hoje" após as 21h**
    *   *Cenário:* O PHP operava no fuso padrão `UTC`, fazendo `date('Y-m-d')` virar para o dia seguinte às 21:00 (`-03:00`).
    *   *Correção:* Configurado `APP_TIMEZONE=America/Sao_Paulo` no `.env`, aplicado `date_default_timezone_set()` na inicialização (`public/index.php` e `migrate.php`), sincronizado o `time_zone` da sessão MySQL em `Database.php` e ajustado o contador do botão **Hoje** no Dashboard.
*   **Problema 12: Bloqueio por Tempo de Serviço, Liberação Antecipada, Local do Serviço e Item Alvo Obrigatório**
    *   *Cenário:* Um serviço agendado às `10:00` com duração de `01h30` precisava manter o técnico indisponível até `11:30` (a menos que concluído antes), era necessário diferenciar atendimentos internos (loja) de externos (cliente), e o Item de Serviço Alvo precisava ser obrigatório no cadastro de veículos.
    *   *Correção:* Adicionadas colunas `duracao_minutos` e `local_servico` (`Interno`/`Externo`) em `veiculos` e `vistorias`; campo **Tempo de Serviço** (30 em 30 min) integrado ao cálculo de sobreposição de janelas `[início, início + duração)` e validação contra intervalos da faixa; liberação imediata do técnico quando o serviço passa para `Concluído` ou `Cancelado`; badges de `Interno`/`Externo` e faixa de horário exibidos em todo o sistema e no PDF; obrigatoriedade do **Item de Serviço Alvo** no front-end e no back-end.

---

## 🚀 Passo a Passo: Fluxo Operacional Recomendado

### 1. Configuração de Faixas de Horas e Técnicos
1. Acesse o menu **Faixas de Horas** e clique em **Nova Faixa de Horas**.
2. Marque os **dias da semana** permitidos e ajuste os blocos de `00:00` às `23:59` por dia (ex.: Seg–Sex `08:00–12:00` / `13:00–18:00` Serviço, Sáb `08:00–13:00` Serviço, além de eventuais blocos de **Hora Extra**).
3. Acesse **Usuários → Novo Usuário**, escolha o perfil **Técnico** e vincule a **Faixa de Horas** correspondente.

### 2. Cadastro de Veículo e Agendamento
1. Acesse o menu **Veículos** e clique em **Novo Veículo**.
2. Preencha a Placa, Fabricante/Modelo e selecione obrigatoriamente o **Item de Serviço Alvo**.
3. Defina a **Data e Horário do Agendamento**, o **Tempo de Serviço** (ex.: `01h30`), o **Local do Serviço** (`Interno` ou `Externo`) e escolha um dos **Técnicos Designados** disponíveis exibidos automaticamente para aquela janela.
4. Ao salvar, o sistema cadastra o veículo e agenda automaticamente a vistoria na escala.

### 3. Acompanhamento no Dashboard
1. No menu **Dashboard**, visualize o calendário interativo mensal.
2. Navegue pelos meses e anos; dias com serviços agendados apresentam marcadores pontuais.
3. Clique em qualquer dia para inspecionar os atendimentos daquela data (com janela de horário, duração e local Interno/Externo).
4. Utilize o botão **"Hoje [X]"** para retornar à data atual e checar o total de serviços pendentes/em andamento de hoje.

### 4. Execução pelo Técnico
1. O técnico faz login com seu perfil e visualiza no topo de **Serviços** ou no **Dashboard** a sua escala do dia.
2. Ao lado do atendimento agendado, clica no botão **"Iniciar Serviço"**.
3. O status transita para `Em Andamento` e o checklist é aberto (podendo salvar rascunhos quantas vezes precisar sem perder fotos já enviadas ou GPS).
4. O técnico captura as fotos (mínimo 5, máximo 10 nas etapas pré e pós-serviço; mínimo 1 antes/depois do item), captura a localização GPS, preenche os dados técnicos e coleta a assinatura digital do cliente.
5. Clica em **"Concluir Serviço"**. O laudo A4 em PDF é disponibilizado de imediato e, caso tenha terminado antes do tempo previsto, o técnico volta a ficar livre na agenda automaticamente.

### 5. Novo Atendimento ou Refação em Veículo com Histórico
1. Acesse **Veículos** e localize a placa do veículo desejado.
2. Clique no ícone de **Olho** (`Histórico`) para consultar todos os atendimentos passados e o próximo agendamento.
3. Para agendar um novo trabalho, clique no botão **"Novo"**.
4. Selecione o motivo (`Novo Serviço` ou `Refazer`), escolha o **Item de Serviço Alvo**, informe data/horário, **Tempo de Serviço**, **Local do Serviço**, técnico disponível e a **Observação Complementar**. O histórico anterior do veículo e os itens de cada OS são preservados integralmente.
