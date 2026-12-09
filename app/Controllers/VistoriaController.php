<?php

namespace app\Controllers;

use app\Core\Controller;
use app\Models\Vistoria;
use app\Models\FotoVistoria;
use app\Models\Veiculo;
use app\Models\Usuario;
use app\Models\FaixaHora;

class VistoriaController extends Controller {
    private const PHOTO_LIMITS = [
        'Pre-Reparo'  => ['min' => 5, 'max' => 10, 'postKey' => 'pre_reparo',  'label' => 'Pré-Serviço'],
        'Pos-Reparo'  => ['min' => 5, 'max' => 10, 'postKey' => 'pos_reparo',  'label' => 'Pós-Serviço'],
        'Item-Antes'  => ['min' => 1, 'max' => 5,  'postKey' => 'item_antes',  'label' => 'Item (Antes)'],
        'Item-Depois' => ['min' => 1, 'max' => 5,  'postKey' => 'item_depois', 'label' => 'Item (Depois)'],
    ];

    public function index() {
        $this->requireLogin();

        $isTecnico = isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'Técnico';
        $tecnicoId = $isTecnico ? ($_SESSION['user_id'] ?? null) : null;

        $hoje = date('Y-m-d');
        $agendadosHoje = Vistoria::getScheduledForDate($hoje, $tecnicoId);
        $vistorias = Vistoria::allWithDetails($tecnicoId);

        $data = [
            'pageTitle' => 'Histórico e Gestão de Serviços',
            'vistorias' => $vistorias,
            'agendadosHoje' => $agendadosHoje,
            'isTecnico' => $isTecnico
        ];

        $this->view('layout/header', $data);
        $this->view('vistorias/index', $data);
        $this->view('layout/footer');
    }

    public function create() {
        $this->requireLogin();

        $isTecnico = isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'Técnico';

        // Técnicos não iniciam serviços livres; operam estritamente através do quadro de agendamentos
        if ($isTecnico) {
            $this->redirect('/vistorias');
        }

        // Apenas veículos que NÃO possuem nenhum serviço registrado (em andamento, cancelado ou concluído)
        $veiculos = Veiculo::availableForNewService();
        $tecnicos = Usuario::getActiveTecnicos();

        $data = [
            'pageTitle' => 'Iniciar Novo Serviço',
            'veiculos' => $veiculos,
            'tecnicos' => $tecnicos
        ];

        $this->view('layout/header', $data);
        $this->view('vistorias/nova', $data);
        $this->view('layout/footer');
    }

    public function store() {
        $this->requireLogin();

        $isTecnico = isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'Técnico';
        if ($isTecnico) {
            $this->redirect('/vistorias');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tecnico_id = (int)($_POST['tecnico_id'] ?? 0);
            $veiculo_id = (int)($_POST['veiculo_id'] ?? 0);
            $dataAgendamento = !empty($_POST['data_agendamento']) ? $_POST['data_agendamento'] : null;
            $duracaoMinutos = FaixaHora::sanitizeDuracao($_POST['duracao_minutos'] ?? 60);
            $localServico = FaixaHora::sanitizeLocalServico($_POST['local_servico'] ?? 'Interno');
            $status = !empty($dataAgendamento) ? 'Agendado' : 'Em Andamento';

            $veiculo = Veiculo::findById($veiculo_id);
            if (!$veiculo || !$tecnico_id) {
                $_SESSION['flash_error'] = 'Selecione um veículo e um técnico válidos.';
                $this->redirect('/vistorias/nova');
            }

            if ($dataAgendamento) {
                $disp = FaixaHora::validarDisponibilidadeTecnico($tecnico_id, $dataAgendamento, null, $duracaoMinutos);
                if (!$disp['ok']) {
                    $_SESSION['flash_error'] = $disp['error'];
                    $this->redirect('/vistorias/nova');
                }
            }

            $itemReparoId = !empty($veiculo['item_reparo_id']) ? (int)$veiculo['item_reparo_id'] : null;

            Vistoria::create($veiculo_id, $tecnico_id, $dataAgendamento, $status, 'Primeiro Serviço', null, $itemReparoId, $duracaoMinutos, $localServico);

            $_SESSION['flash_success'] = 'Serviço registrado com sucesso!';
            $this->redirect('/vistorias');
        }
    }

    public function startScheduled($id) {
        $this->requireLogin();

        $id = (int)$id;
        $vistoria = Vistoria::findByIdWithDetails($id);

        if (!$vistoria) {
            $_SESSION['flash_error'] = 'Serviço não encontrado.';
            $this->redirect('/vistorias');
        }

        if (isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'Técnico' && (int)$vistoria['tecnico_id'] !== (int)$_SESSION['user_id']) {
            $_SESSION['flash_error'] = 'Acesso negado. Este serviço pertence a outro técnico.';
            $this->redirect('/vistorias');
        }

        if (in_array($vistoria['status'], ['Concluído', 'Cancelado'], true)) {
            $statusLabel = function_exists('mb_strtolower') ? mb_strtolower($vistoria['status'], 'UTF-8') : strtolower($vistoria['status']);
            $_SESSION['flash_error'] = 'Este serviço já foi ' . $statusLabel . ' e não pode ser iniciado novamente.';
            $this->redirect('/vistorias');
        }

        // Atualiza status para 'Em Andamento' e define data_inicio caso ainda esteja 'Agendado'
        if ($vistoria['status'] === 'Agendado') {
            Vistoria::startService($id);
        }

        $this->redirect('/vistorias/executar/' . $id);
    }

    public function execute($id) {
        $this->requireLogin();

        $id = (int)$id;
        $vistoria = Vistoria::findByIdWithDetails($id);

        if (!$vistoria) {
            $_SESSION['flash_error'] = 'Serviço não encontrado.';
            $this->redirect('/vistorias');
        }

        // Técnicos só podem acessar suas próprias vistorias
        if (isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'Técnico' && (int)$vistoria['tecnico_id'] !== (int)$_SESSION['user_id']) {
            $_SESSION['flash_error'] = 'Acesso negado. Este serviço pertence a outro técnico.';
            $this->redirect('/vistorias');
        }

        // Bloqueia edição de serviços já finalizados ou cancelados
        if ($vistoria['status'] === 'Concluído') {
            $_SESSION['flash_error'] = 'Este serviço já foi concluído e não pode mais ser editado.';
            $this->redirect('/vistorias');
        }
        if ($vistoria['status'] === 'Cancelado') {
            $_SESSION['flash_error'] = 'Este serviço foi cancelado e não pode ser editado.';
            $this->redirect('/vistorias');
        }

        // Carrega fotos já salvas em rascunhos anteriores
        $fotos = FotoVistoria::getByVistoriaId($id);
        $fotosExistentes = [
            'pre_reparo'  => [],
            'pos_reparo'  => [],
            'item_antes'  => [],
            'item_depois' => [],
        ];
        foreach ($fotos as $f) {
            if (isset(self::PHOTO_LIMITS[$f['tipo_foto']])) {
                $key = self::PHOTO_LIMITS[$f['tipo_foto']]['postKey'];
                $fotosExistentes[$key][] = [
                    'id' => (int)$f['id'],
                    'url' => BASE_URL . $f['caminho_arquivo'],
                ];
            }
        }

        $data = [
            'pageTitle' => 'Execução de Serviço - #' . $vistoria['id'],
            'vistoria' => $vistoria,
            'fotosExistentes' => $fotosExistentes
        ];

        $this->view('layout/header', $data);
        $this->view('vistorias/executar', $data);
        $this->view('layout/footer');
    }

    public function saveStep() {
        $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Verifica se o upload excedeu o post_max_size silenciosamente
            if (empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
                $_SESSION['flash_error'] = 'As fotos enviadas excedem o limite de tamanho permitido pelo servidor. Envie menos fotos por vez.';
                $this->redirect('/vistorias');
            }

            $vistoria_id = (int)($_POST['vistoria_id'] ?? 0);
            $vistoria = Vistoria::findByIdWithDetails($vistoria_id);

            if (!$vistoria) {
                $_SESSION['flash_error'] = 'Serviço não encontrado.';
                $this->redirect('/vistorias');
            }

            if (isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'Técnico' && (int)$vistoria['tecnico_id'] !== (int)$_SESSION['user_id']) {
                $_SESSION['flash_error'] = 'Acesso negado. Este serviço pertence a outro técnico.';
                $this->redirect('/vistorias');
            }

            if (in_array($vistoria['status'], ['Concluído', 'Cancelado'], true)) {
                $statusLabel = function_exists('mb_strtolower') ? mb_strtolower($vistoria['status'], 'UTF-8') : strtolower($vistoria['status']);
                $_SESSION['flash_error'] = 'Este serviço já está ' . $statusLabel . ' e não aceita alterações.';
                $this->redirect('/vistorias');
            }

            $dados_reparo = trim($_POST['dados_reparo'] ?? '');
            $assinaturaPost = trim($_POST['assinatura_digital'] ?? '');
            $assinatura = $assinaturaPost !== '' ? $assinaturaPost : ($vistoria['assinatura_digital'] ?? '');
            $wantsFinalize = (isset($_POST['finalizar']) && $_POST['finalizar'] === '1');

            // Valida formato da assinatura (se fornecida)
            if ($assinatura !== '' && strpos($assinatura, 'data:image/png;base64,') !== 0) {
                $assinatura = $vistoria['assinatura_digital'] ?? '';
            }

            // Preserva geolocalização já salva caso não tenha sido enviada novamente
            $latPost = isset($_POST['latitude']) ? trim((string)$_POST['latitude']) : '';
            $lngPost = isset($_POST['longitude']) ? trim((string)$_POST['longitude']) : '';

            $lat = $vistoria['latitude'] ?? null;
            $lng = $vistoria['longitude'] ?? null;
            if ($latPost !== '' && $lngPost !== '' && is_numeric($latPost) && is_numeric($lngPost)) {
                $latVal = (float)$latPost;
                $lngVal = (float)$lngPost;
                if ($latVal >= -90 && $latVal <= 90 && $lngVal >= -180 && $lngVal <= 180) {
                    $lat = $latVal;
                    $lng = $lngVal;
                }
            }

            $uploadDir = BASE_PATH . '/public/assets/img/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $realUploadDir = realpath($uploadDir);

            // 1. Remover fotos antigas marcadas para exclusão no rascunho
            $removeIds = $_POST['remove_fotos'] ?? [];
            if (is_array($removeIds)) {
                foreach ($removeIds as $rawFotoId) {
                    $fotoId = (int)$rawFotoId;
                    if ($fotoId <= 0) continue;

                    $foto = FotoVistoria::findByIdAndVistoria($fotoId, $vistoria_id);
                    if ($foto) {
                        FotoVistoria::deleteByIdAndVistoria($fotoId, $vistoria_id);
                        $diskPath = BASE_PATH . '/public' . $foto['caminho_arquivo'];
                        $realDiskPath = realpath($diskPath);
                        if ($realUploadDir && $realDiskPath && strpos($realDiskPath, $realUploadDir . DIRECTORY_SEPARATOR) === 0 && is_file($realDiskPath)) {
                            @unlink($realDiskPath);
                        }
                    }
                }
            }

            // 2. Processar novas fotos via Base64 com validação real de imagem
            $countsBeforeUpload = FotoVistoria::countByType($vistoria_id);
            $allowedTypes = [
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG  => 'png',
                IMAGETYPE_WEBP => 'webp',
            ];

            foreach (self::PHOTO_LIMITS as $dbTipo => $cfg) {
                $postKey = $cfg['postKey'];
                $maxAllowed = $cfg['max'];
                $currentCount = $countsBeforeUpload[$dbTipo] ?? 0;

                $base64Array = $_POST['base64_' . $postKey] ?? [];
                if (!is_array($base64Array)) continue;

                foreach ($base64Array as $base64String) {
                    if ($currentCount >= $maxAllowed) {
                        break;
                    }
                    if (!is_string($base64String) || !preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,/i', $base64String)) {
                        continue;
                    }

                    $parts = explode(',', $base64String, 2);
                    if (count($parts) !== 2) continue;

                    $imgData = base64_decode($parts[1], true);
                    if ($imgData === false || strlen($imgData) === 0 || strlen($imgData) > 10 * 1024 * 1024) {
                        continue;
                    }

                    $imgInfo = @getimagesizefromstring($imgData);
                    if ($imgInfo === false || !isset($allowedTypes[$imgInfo[2]])) {
                        continue;
                    }

                    $ext = $allowedTypes[$imgInfo[2]];
                    $fileName = time() . '_' . bin2hex(random_bytes(4)) . '_' . $postKey . '.' . $ext;
                    $destPath = $uploadDir . $fileName;

                    if (file_put_contents($destPath, $imgData) !== false) {
                        @chmod($destPath, 0644);
                        FotoVistoria::create($vistoria_id, $dbTipo, '/assets/img/' . $fileName);
                        $currentCount++;
                    }
                }
            }

            // 3. Validação server-side ao tentar concluir o serviço
            $status = 'Em Andamento';
            $errors = [];

            if ($wantsFinalize) {
                $finalCounts = FotoVistoria::countByType($vistoria_id);
                foreach (self::PHOTO_LIMITS as $dbTipo => $cfg) {
                    if (($finalCounts[$dbTipo] ?? 0) < $cfg['min']) {
                        $errors[] = "Envie no mínimo {$cfg['min']} foto(s) em {$cfg['label']} (atual: {$finalCounts[$dbTipo]}).";
                    }
                }
                if ($dados_reparo === '') {
                    $errors[] = 'Preencha os dados técnicos do serviço antes de concluir.';
                }
                if ($assinatura === '') {
                    $errors[] = 'A assinatura digital do cliente é obrigatória para concluir o serviço.';
                }

                if (empty($errors)) {
                    $status = 'Concluído';
                }
            }

            // 4. Salva os dados da vistoria (mesmo que falte algo para concluir, preserva o rascunho)
            Vistoria::saveExecution($vistoria_id, [
                'dados_reparo' => $dados_reparo,
                'assinatura_digital' => $assinatura,
                'status' => $status,
                'latitude' => $lat,
                'longitude' => $lng
            ]);

            if ($wantsFinalize && !empty($errors)) {
                $_SESSION['flash_error'] = 'Rascunho salvo, mas não foi possível concluir: ' . implode(' ', $errors);
                $this->redirect('/vistorias/executar/' . $vistoria_id);
            }

            if ($status === 'Concluído') {
                $_SESSION['flash_success'] = 'Serviço concluído com sucesso! O laudo PDF já está disponível.';
                $this->redirect('/vistorias');
            }

            $_SESSION['flash_success'] = 'Rascunho salvo com sucesso! Suas fotos e dados foram preservados.';
            $this->redirect('/vistorias/executar/' . $vistoria_id);
        }
    }

    public function pdf($id) {
        $this->requireLogin();

        $id = (int)$id;
        $vistoria = Vistoria::findByIdWithDetails($id);

        if (!$vistoria) {
            $_SESSION['flash_error'] = 'Serviço não encontrado.';
            $this->redirect('/vistorias');
        }

        // Técnicos só podem acessar suas próprias vistorias
        if (isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'Técnico' && (int)$vistoria['tecnico_id'] !== (int)$_SESSION['user_id']) {
            $_SESSION['flash_error'] = 'Acesso negado. Este serviço pertence a outro técnico.';
            $this->redirect('/vistorias');
        }

        // Fetch Fotos
        $fotos = FotoVistoria::getByVistoriaId($id);

        // Organize Fotos
        $fotosOrganizadas = [
            'Pre-Reparo' => [],
            'Pos-Reparo' => [],
            'Item-Antes' => [],
            'Item-Depois' => []
        ];

        foreach ($fotos as $f) {
            if (isset($fotosOrganizadas[$f['tipo_foto']])) {
                $fotosOrganizadas[$f['tipo_foto']][] = $f;
            }
        }

        $data = [
            'pageTitle' => 'Relatório de Serviço #' . $vistoria['id'],
            'vistoria' => $vistoria,
            'fotos' => $fotosOrganizadas
        ];

        // This view will be specifically styled for printing (A4 format)
        $this->view('vistorias/pdf', $data);
    }

    public function cancel($id) {
        $this->requireLogin();

        $id = (int)$id;
        $vistoria = Vistoria::findByIdWithDetails($id);

        if (!$vistoria) {
            $_SESSION['flash_error'] = 'Serviço não encontrado.';
            $this->redirect('/vistorias');
        }

        // Técnicos só podem cancelar seus próprios serviços
        if (isset($_SESSION['user_profile']) && $_SESSION['user_profile'] === 'Técnico' && (int)$vistoria['tecnico_id'] !== (int)$_SESSION['user_id']) {
            $_SESSION['flash_error'] = 'Acesso negado. Este serviço pertence a outro técnico.';
            $this->redirect('/vistorias');
        }

        if (in_array($vistoria['status'], ['Concluído', 'Cancelado'], true)) {
            $statusLabel = function_exists('mb_strtolower') ? mb_strtolower($vistoria['status'], 'UTF-8') : strtolower($vistoria['status']);
            $_SESSION['flash_error'] = 'Não é possível cancelar um serviço que já está ' . $statusLabel . '.';
            $this->redirect('/vistorias');
        }

        $motivo = trim($_GET['motivo'] ?? '');
        if ($motivo === '') {
            $_SESSION['flash_error'] = 'Informe o motivo do cancelamento.';
            $this->redirect('/vistorias/executar/' . $id);
        }

        Vistoria::cancel($id, $motivo);
        $_SESSION['flash_success'] = 'Serviço cancelado com sucesso.';

        $this->redirect('/vistorias');
    }
}
