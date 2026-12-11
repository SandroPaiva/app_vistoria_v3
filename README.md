# Sistema de Vistoria Veicular V3 (White-Label)

## Visão Geral
Sistema web robusto, responsivo e **100% white-label** desenvolvido para otimizar operações de reparo e troca de vidros veiculares. Projetado para máxima produtividade tanto no escritório (administração, personalização da marca, perfis de acesso granulares, turnos e agendamentos) quanto em campo (técnicos), conta com configuração completa de identidade da empresa, perfis de acesso personalizáveis com clonagem de permissões, gestão de faixas de horas por dia da semana (incluindo Hora Extra), bloqueio automático de agenda por duração do serviço, identificação de atendimento interno/externo, captura de câmera com compressão no cliente, geolocalização GPS, assinatura digital em canvas, calendário interativo e dossiê histórico completo dos veículos.

---

## 🛠 Tecnologias e Recursos Utilizados

O projeto prioriza alta performance, manutenibilidade e controle total do código, sem dependências de frameworks pesados:

*   **PHP 8+ (Vanilla MVC com Camada de Models):** Arquitetura Model-View-Controller criada do zero (`Router.php`, `Controller.php`, `Model.php`, `app/Models/*`, `app/Controllers/*`), com controle granular de permissões (RBAC) sincronizado a cada requisição e endurecimento de sessão (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`, `session_regenerate_id`).
*   **Migrações CLI Dedicadas (`migrate.php` + `database.sql`):** Script de migração idempotente exclusivo via linha de comando (`php migrate.php`) usando `information_schema`, eliminando `ALTER TABLE` por requisição HTTP e garantindo zero locks em produção.
*   **Variáveis de Ambiente (`.env`) e Fuso Horário Sincronizado:** Gerenciador de configuração nativo (`app/Core/Env.php`) com credenciais isoladas (sem fallbacks hardcoded em `config/database.php`), proteção de acesso HTTP via `.htaccess` (raiz, `config/` e `app/`) e sincronização automática de fuso horário entre PHP e MySQL (`APP_TIMEZONE=America/Sao_Paulo`).
*   **MySQL & PDO:** Banco de dados `sistema_vistoria` acessado via Prepared Statements nativos (`PDO::ATTR_EMULATE_PREPARES => false`) com índices compostos para consultas de agenda, disponibilidade e permissões.
*   **JavaScript (`table-tools.js` & `agendamento-disponibilidade.js`):** Compressão de fotos de vistoria e de fundos `1920x1080` JPG via HTML5 Canvas, gestão de rascunhos com fotos salvas, slideshow suave na tela de login, geolocalização GPS, assinatura digital em `<canvas>`, editor visual 24h por dia da semana para faixas de horas, matriz interativa de permissões com clonagem instantânea, filtragem em tempo real de técnicos disponíveis (`/api/tecnicos-disponiveis`) e filtros/ordenação universais em todas as tabelas.
*   **CSS3 (Design System V3):** Paleta verde corporativa (`#035A38`, `#013320`, `#61CE70`, `#F7F8F8`), layout responsivo, glassmorphism na tela de login e no cabeçalho, tipografia limpa, indicadores circulares de status e etiquetas informativas (`.badge`) exibidas apenas como texto colorido — diferenciando visualmente textos informativos de botões clicáveis (`.btn`).
*   **FontAwesome (CDN):** Ícones padronizados para menus, ações, redes sociais, badges e indicadores de ordenação.

---

## ⚙️ Instalação, Configuração e Banco de Dados

### 1. Variáveis de Ambiente (`.env`)
Copie o arquivo `.env.example` para `.env` na raiz do projeto e preencha suas credenciais:
```env
DB_HOST=localhost
DB_NAME=sistema_vistoria
DB_USER=seu_usuario
DB_PASS=sua_senha
DB_CHARSET=utf8mb4
APP_TIMEZONE=America/Sao_Paulo
```

### 2. Criação e Migração do Banco de Dados
*   Para instalar do zero (ex.: via DBeaver ou CLI), execute o script `database.sql` (cria todas as tabelas, índices, configuração inicial da empresa, perfis padrão, administrador `admin` / `admin123` e catálogo inicial de itens de serviço).
*   Para atualizar um banco existente de forma idempotente, execute via terminal na raiz do projeto:
```bash
php migrate.php
```

### 3. Configuração do Apache (Ubuntu/Linux)
Certifique-se de que `mod_rewrite` e `AllowOverride All` estão habilitados e que o grupo `www-data` possui permissão de leitura no `.env` e escrita nas pastas de upload (`public/assets/img` e `public/assets/empresa`):
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
chgrp www-data .env && chmod 640 .env
chgrp -R www-data public/assets/img public/assets/empresa
chmod 775 public/assets/img public/assets/empresa
```

### 4. Acesso pelo Celular (Rede Wi-Fi, PWA e HTTPS)
*   **Endereço de Acesso na Rede Local (Wi-Fi):** Com o celular conectado à mesma rede do servidor, acesse pelo navegador (Chrome/Safari) usando o IP local da máquina (ex.: `http://192.168.15.11/app_vistoria_v3_oficial`). A raiz redireciona automaticamente (`302`) para `public/`, preservando o bloqueio de `.env` e pastas internas (`403 Forbidden`).
*   **Firewall (caso o celular não conecte na rede Wi-Fi):** Libere a porta HTTP no servidor:
    ```bash
    sudo ufw allow 80/tcp
    ```
*   **Instalação como App na Tela Inicial (PWA):** O sistema fornece o manifesto dinâmico `/manifest.json` (com nome e logo configurados em `/empresa`) e meta tags para **Adicionar à Tela de Início** no Android e iOS em modo *standalone*.
*   **GPS e Acesso Externo (HTTPS):** Navegadores mobile modernos exigem conexão segura (`https://`) para liberar a API de geolocalização fora de `localhost`. O sistema já reconhece proxy reverso HTTPS (`X-Forwarded-Proto: https`) para cookies de sessão. Em servidor local ou acesso externo, recomenda-se habilitar SSL no Apache (`sudo a2enmod ssl && sudo a2ensite default-ssl && sudo systemctl restart apache2`) ou expor via túnel HTTPS (ex.: Cloudflare Tunnel / Tailscale / ngrok).

---

## 📦 Módulos do Sistema

### 1. Configurações da Empresa — White-Label (`EmpresaController`, `EmpresaConfig`)
*   **Rota `/empresa` (permissão `empresa.gerenciar`):** Interface completa para personalização comercial do sistema sem necessidade de alterar código-fonte.
*   **Identidade Visual (Logo PNG + Nome da Empresa):**
    *   Upload de **Logo em PNG** (com transparência preservada e otimização automática) sempre exibida **acima do nome da empresa** na tela de login, além da barra lateral e cabeçalho dos laudos PDF.
    *   Quando não cadastrados (e não marcados como *Ignorar*), a tela de login exibe os placeholders **`Sua Logo Aqui`** e **`Nome da sua Empresa aqui`**.
*   **Endereço (Google Maps), CNPJ e Redes Sociais (Rodapé da Tela de Login):**
    *   Cadastro de **Endereço** com link clicável direto para o **Google Maps** (aceita link personalizado ou gera link automático a partir do endereço), **CNPJ** (com máscara) e até 6 canais (**Instagram, Facebook, WhatsApp, LinkedIn, YouTube e Website**).
*   **Opção "Ignorar" Individual:** Todos os campos (logo, nome, endereço, CNPJ, cada rede social e o fundo do login) possuem checkbox **Ignorar**, dando liberdade total para exibir apenas o que a empresa desejar.
*   **Slideshow de Fundo da Tela de Login (até 5 imagens `1920x1080` JPG):**
    *   Aceita até **5 imagens** obrigatoriamente em formato **JPG** e resolução exata **`1920x1080`** (validado no cliente e no servidor).
    *   Otimização automática do peso da imagem no envio (via HTML5 Canvas mantendo `1920x1080` leve para carregamento rápido).
    *   Alternância automática com transição suave (`opacity 1.2s`) e tempo configurável entre **5, 10 ou 15 segundos**.

### 2. Perfis de Acesso Personalizáveis — RBAC (`PerfilAcessoController`, `PerfilAcesso`)
*   **Rota `/perfis` (permissão `perfis.gerenciar`):** Gerenciamento completo de perfis de acesso e permissões granulares por módulo.
*   **Perfis Padrão + Perfis Ilimitados Personalizados:** Mantém os 4 perfis iniciais (`Administrador`, `Gerente`, `Supervisor`, `Técnico`) totalmente editáveis (com proteção do `Administrador` principal contra desativação ou perda de acesso) e permite criar novos perfis sob medida (ex.: *Supervisor Técnico*, *Técnico Substituto*, *Assistente Somente Leitura*, *Assistente de Agendamento*).
*   **Matriz com 29 Permissões em 8 Módulos:** Separa claramente *Visualizar*, *Criar*, *Editar*, *Ativar/Desativar*, *Executar*, *Cancelar*, *Laudo PDF*, *Visão Gerencial*, *Gestão de Perfis* e *Configurações da Empresa*.
*   **Permissão Especial `Atuar como Técnico em Campo (Faixa de Horas)`:** Permite que qualquer perfil (como um Supervisor que também atende em campo) receba Faixa de Horas no cadastro de usuário e apareça na lista de **Técnico Designado**.
*   **Cópia e Clonagem Rápida:** Botão **Clonar** direto na listagem (`/perfis/novo?copiar_de={id}`), seletor **Copiar Permissões de um Perfil Existente** dentro do formulário e atalhos rápidos (*Somente Visualização*, *Marcar Tudo*, *Limpar* e toggle por módulo).
*   **Aplicação Imediata:** Alterações de permissão em um perfil entram em vigor na próxima requisição do usuário, sem necessidade de novo login.

### 3. Autenticação, Sessão e Segurança (`AuthController`, `Controller`)
*   Login seguro com hash `BCRYPT`, regeneração de ID de sessão (`session_regenerate_id(true)`) e cookies endurecidos (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`).
*   Bloqueio de login para usuários inativos (`ativo = 0`) ou com perfil inativo, com revogação imediata da sessão em `requireLogin()`.
*   Proteção HTTP (`.htaccess`) bloqueando acesso externo a `.env`, `.git`, `config/`, `app/`, `database.sql` e `migrate.php`.

### 4. Dashboard Operacional (`DashboardController`)
*   **Quadro de Serviços Agendados (Topo Esquerdo):** Exibe a escala para a data selecionada no calendário com janela de horário (`HH:MM–HH:MM`), duração (`Tempo de Serviço`), placa/veículo, badge de **Local do Serviço** (`Interno` ou `Externo`), técnico, cliente, tipo de reparo, motivo e botão contextual (*"Iniciar"*, *"Continuar"* ou *"Laudo PDF"*, respeitando as permissões do perfil).
*   **Calendário Mensal Interativo (Topo Direito):** Sincronizado no fuso horário `America/Sao_Paulo` (dia atual válido até as `23:59`), com navegação por dia/mês/ano, marcadores de agendamento e botão **"Hoje"** com contador de serviços pendentes/em andamento.
*   **Visão Personalizada por Permissão:** Usuários com `dashboard.visao_geral` veem toda a operação; sem ela, acompanham apenas os próprios serviços.

### 5. Gestão de Usuários (`UsuarioController`)
*   Controle granular (`usuarios.ver`, `criar`, `editar`, `status`, `gerenciar_admin`), carregamento dinâmico de todos os perfis ativos de `perfis_acesso` e exibição automática do seletor **Faixa de Horas / Turno** para qualquer perfil com permissão `servicos.atuar_tecnico`.
*   Proteção contra edição/desativação de contas administrativas por usuários sem `usuarios.gerenciar_admin`, bloqueio de autodesativação e tratamento amigável de login/e-mail duplicados.

### 6. Gestão de Faixas de Horas e Turnos (`FaixaHoraController`, `FaixaHora`)
*   **Múltiplas Faixas/Turnos (`/faixas-horas`):** Permite cadastrar quantas escalas forem necessárias e compartilhá-las entre um ou mais técnicos.
*   **Horários Independentes por Dia da Semana:** Abas individuais por dia (`Dom` a `Sáb`) na mesma faixa (ex.: Seg–Sex `08:00–12:00` e `13:00–18:00`; Sábado `08:00–13:00`).
*   **Três Tipos de Período:** **Serviço** (`Servico`), **Hora Extra** (`Hora Extra`, destaque âmbar) e **Intervalo** (`Intervalo`).
*   **Cobertura Obrigatória `00:00` às `23:59`:** Validação front-end e back-end sem lacunas nem sobreposições (nunca `00:00` como fim), com timeline visual 24h, resumo semanal, presets rápidos, cópia entre dias e preenchimento automático de intervalos.
*   **API de Disponibilidade (`/api/tecnicos-disponiveis`):** Filtra em tempo real os técnicos elegíveis nas 4 telas de agendamento.

### 7. Gestão de Veículos, Agendamento & Histórico (`VeiculoController`)
*   **Item de Serviço Alvo Obrigatório** (front-end e back-end).
*   **Tempo de Serviço (`duracao_minutos`, 30 em 30 min) e Bloqueio por Janela:** Mantém o técnico indisponível durante toda a janela `[início, início + duração)` (evitando sobreposição e invasão de intervalos). Ao concluir ou cancelar o serviço antecipadamente, o técnico é liberado de imediato.
*   **Local do Serviço (`Interno` / `Externo`):** Identifica atendimentos na loja ou externos (cliente) em todo o sistema e no PDF.
*   **Novo Serviço / Refazer e Dossiê (`/veiculos/visualizar/{id}`):** Preserva todos os dados cadastrais do veículo (`updateServiceSchedule`) e grava o `item_reparo_id` individualmente em cada vistoria sem sobrescrever o histórico anterior.

### 8. Gestão de Itens de Reparo (`ItemController`)
*   Catálogo de serviços (`Reparo de rachaduras` / `Troca completa`) e classificações de vidros com permissões granulares (`itens.ver`, `criar`, `editar`, `status`).

### 9. Execução de Vistorias e Laudo PDF (`VistoriaController`)
*   Checklist de campo com botões separados para **Tirar Foto (Câmera)** (`capture="environment"`, abrindo a câmera traseira diretamente no celular) e **Galeria** (seleção múltipla), carregamento e exclusão de fotos já salvas em rascunho, preservação automática de GPS, validação server-side de imagens Base64 (`0644`/`0775`) e regras de conclusão, bloqueio de assinatura em branco e trava de edição/cancelamento para serviços finalizados.
*   Laudo técnico A4 (`@media print`) personalizado com **Logo e Nome da Empresa**, CNPJ, **Local do Serviço**, **Tempo Previsto**, item preservado da OS, fotos, GPS e assinatura digital.

### 10. Ferramentas Universais de Tabela (`table-tools.js`) & Perfil Próprio (`PerfilController`)
*   Busca em tempo real, filtro de status e ordenação bidirecional (datas BR, números e textos) em todas as tabelas `.table`.
*   Menu dropdown no cabeçalho com **Ver Perfil (`/perfil`)**, **Trocar Senha (`/perfil/senha`)** com validação de senha atual e dupla confirmação, e **Sair (`/logout`)**.

---

## 🐛 Histórico de Evolução e Soluções (Troubleshooting)

*   **Fase Inicial (Problemas 1–8):** Padronização do layout verde V3, hash `BCRYPT` para PHP 8+, compressão client-side de fotos via Canvas, isolamento de credenciais em `.env`, desacoplamento em Models, módulo de agendamentos/calendário/dossiê, `PerfilController` com troca de senha e sidebar fixa.
*   **Estabilização e Segurança (Fase 1):** Remoção de `ALTER TABLE` por requisição (migração CLI `migrate.php`), `PDO::ATTR_EMULATE_PREPARES => false`, hardening de sessão, bloqueio de usuários inativos no login e sessão ativa, correção de RBAC no `UsuarioController`, correção da perda de dados em `storeNovoServico()`, imutabilidade de `item_reparo_id` por vistoria, persistência completa de fotos/GPS no rascunho, validação server-side de imagens/assinatura e fallback para ausência de `php-mbstring`.
*   **Faixas de Horas, Hora Extra, Fuso Horário, Duração e Local:** Módulo completo de turnos por dia da semana (`00:00–23:59`) com `Serviço`, `Hora Extra` e `Intervalo`; sincronização de fuso horário `America/Sao_Paulo` entre PHP e MySQL; bloqueio por janela de `Tempo de Serviço` (30 em 30 min) com liberação antecipada ao concluir; campo `Local do Serviço` (`Interno`/`Externo`) e obrigatoriedade do `Item de Serviço Alvo`.
*   **Perfis de Acesso Personalizáveis (RBAC Dinâmico):** Tabelas `perfis_acesso` e `perfil_permissoes`, conversão de `usuarios.perfil_acesso` para `VARCHAR(100)` + `perfil_id`, matriz granular com clonagem de perfis e permissão `servicos.atuar_tecnico` desacoplando o papel de técnico em campo do nome do perfil.
*   **Transformação White-Label e Configurações da Empresa:** Remoção completa da marca antiga em todo o código, assets e banco de dados (migrado para `sistema_vistoria`); criação das tabelas `empresa_config` e `empresa_login_imagens` e da tela `/empresa` com logo PNG, nome, endereço/Google Maps, CNPJ, 6 redes sociais, flags **Ignorar** individuais e slideshow de até 5 imagens `1920x1080` JPG otimizadas com transição suave configurável (`5s`, `10s` ou `15s`).
*   **Refinamento Visual de Etiquetas e Botões (UI/UX):** Remoção do aspecto de botão (fundo sólido, preenchimento, bordas e sombras) de todos os textos informativos não clicáveis (`.badge` e faixas no resumo semanal) em todas as telas — mantendo apenas a diferenciação por cor no texto (`--color-success-text`, `--color-warning-text`, `--color-primary`, `--color-danger`, etc.) e preservando intactos todos os botões clicáveis (`.btn`).
*   **Experiência Mobile e Acesso pelo Celular (PWA + Menu Gaveta):** Adicionado redirecionamento automático da raiz para `public/`, suporte a proxy HTTPS (`X-Forwarded-Proto`), manifesto PWA white-label (`/manifest.json` + ícone SVG fallback + meta tags iOS/Android), menu gaveta (*drawer*) com botão hambúrguer e backdrop em telas até `992px`, empilhamento automático de formulários/cards/tabelas sem rolagem horizontal, prevenção de zoom automático no iOS (`font-size: 16px`) e ajuste responsivo do modal de assinatura digital com rotação de tela.
*   **Captura Direta de Câmera + Galeria em Vistorias Mobile:** Separação de ações em todas as 4 etapas fotográficas de `executar.php` entre **Tirar Foto (Câmera)** (`capture="environment"`, sem `multiple` para abrir a câmera no Android/iOS) e **Galeria** (`multiple`), mantendo tolerância para retornos sem MIME type explícito.

---

## 🚀 Fluxo Operacional Recomendado

1. **Personalize a Empresa (`/empresa`):** Cadastre a Logo (PNG), Nome da Empresa, Endereço/Google Maps, CNPJ, Redes Sociais e até 5 imagens de fundo `1920x1080` JPG (ou marque *Ignorar* nos itens opcionais).
2. **Configure Perfis de Acesso (`/perfis`):** Use os 4 perfis padrão ou clique em **Clonar** para criar perfis sob medida (ex.: *Supervisor Técnico* marcando *Atuar como Técnico em Campo*, *Assistente Somente Leitura*, etc.).
3. **Configure Faixas de Horas (`/faixas-horas`):** Defina os dias da semana e blocos de `00:00` às `23:59` por dia (Serviço, Hora Extra e Intervalo).
4. **Cadastre Usuários (`/usuarios`):** Atribua o perfil desejado e, para perfis que atuam como Técnico, vincule a Faixa de Horas correspondente.
5. **Agende e Execute Serviços (`/veiculos` e `/vistorias`):** Cadastre veículos com **Item de Serviço Alvo**, **Data/Hora**, **Tempo de Serviço** e **Local (`Interno`/`Externo`)**, escolhendo entre os técnicos automaticamente filtrados por disponibilidade.
