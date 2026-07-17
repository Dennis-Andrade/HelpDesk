<?php
declare(strict_types=1);

namespace App\Controllers\Contabilidad;

use App\Repositories\Comercial\EntidadRepository;
use App\Repositories\Contabilidad\ContratoRepository;
use App\Repositories\Contabilidad\HistorialRepository;
use App\Repositories\Auth\UserRepository;
use App\Repositories\Shared\NotificacionesRepository;
use App\Repositories\Shared\FileRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Services\Shared\FileService;
use App\Support\ZipHelper;
use App\Support\Logger;
use function redirect;
use function view;
use function bin2hex;
use function file_get_contents;
use function is_dir;
use function is_uploaded_file;
use function json_decode;
use function json_encode;
use function mkdir;
use function move_uploaded_file;
use function pathinfo;
use function random_bytes;
use function realpath;
use function str_replace;
use function basename;
use function finfo_close;
use function finfo_file;
use function finfo_open;

final class ContratosController
{
    private const IVA_RATE = 0.15;

    private ContratoRepository $contratos;
    private EntidadRepository $entidades;
    private HistorialRepository $historial;
    private UserRepository $usuarios;
    private NotificacionesRepository $notificaciones;

    public function __construct(
        ?ContratoRepository $contratos = null,
        ?EntidadRepository $entidades = null,
        ?HistorialRepository $historial = null
    ) {
        $this->contratos  = $contratos ?? new ContratoRepository();
        $this->entidades  = $entidades ?? new EntidadRepository();
        $this->historial  = $historial ?? new HistorialRepository();
        $this->usuarios = new UserRepository();
        $this->notificaciones = new NotificacionesRepository();
    }

    private function getModuleFromUrl(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($uri, '/comercial/') === 0) {
            return 'comercial';
        }
        return 'contabilidad';
    }

    private function getModulePath(): string
    {
        $module = $this->getModuleFromUrl();
        return '/' . $module . '/contratos';
    }

    private function getModuleLabel(): string
    {
        $module = $this->getModuleFromUrl();
        return ucfirst($module);
    }

    private function getViewPath(): string
    {
        $module = $this->getModuleFromUrl();
        return $module . '/contratos';
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager   = Pagination::fromRequest($filters, 1, 9, 0);
        $result  = $this->contratos->paginate($filters, $pager->page, $pager->perPage);

        $toast = null;
        if (isset($_GET['created'])) {
            $toast = ['variant' => 'success', 'message' => 'Contrato registrado correctamente.'];
        } elseif (isset($_GET['updated'])) {
            $toast = ['variant' => 'success', 'message' => 'Contrato actualizado correctamente.'];
        } elseif (isset($_GET['deleted'])) {
            $toast = ['variant' => 'success', 'message' => 'Contrato eliminado correctamente.'];
        }

        $modulePath = $this->getModulePath();
        $moduleLabel = $this->getModuleLabel();
        $viewPath = $this->getViewPath();

        $this->notificarPagosVencidos($result['items'], $modulePath);
        $anexosByContrato = $this->cargarAnexosContrato($result['items']);

        view($viewPath . '/index', [
            'layout' => 'layout_with_topbar',
            'title'      => 'Contratos digitales',
            'crumbs'     => Breadcrumbs::make([
                ['href' => $modulePath, 'label' => $moduleLabel],
                ['label' => 'Contratos digitales'],
            ]),
            'items'      => $result['items'],
            'total'      => $result['total'],
            'page'       => $result['page'],
            'perPage'    => $result['perPage'],
            'filters'    => $filters,
            'servicios'  => $this->contratos->servicios(),
            'redes'      => $this->contratos->redes(),
            'tiposContrato' => $this->tiposContrato(),
            'historialEstados' => $this->historial->estados(),
            'toast'      => $toast,
            'anexosByContrato' => $anexosByContrato,
                    'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function suggest(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $term = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        if ($term === '' || mb_strlen($term) < 2) {
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $items = $this->contratos->sugerenciasBusqueda($term, 12);
        } catch (RuntimeException $e) {
            $items = [];
        }

        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function createForm(): void
    {
        $modulePath = $this->getModulePath();
        $moduleLabel = $this->getModuleLabel();
        $viewPath = $this->getViewPath();
        $moduleBase = '/' . $this->getModuleFromUrl();

        $crumbs = Breadcrumbs::make([
            ['href' => $moduleBase, 'label' => $moduleLabel],
            ['href' => $modulePath, 'label' => 'Contratos digitales'],
            ['label' => 'Nuevo contrato'],
        ]);

        view($viewPath . '/create', [
            'layout' => 'layout_with_topbar',
            'title'      => 'Nuevo contrato',
            'crumbs'     => $crumbs,
            'entidades'  => $this->entidades->listadoLigero(),
            'servicios'  => $this->contratos->servicios(),
            'redes'      => $this->contratos->redes(),
            'estados'    => $this->contratos->estadosPago(),
            'periodos'   => $this->periodos(),
            'tiposContrato' => $this->tiposContrato(),
            'archivosContrato' => [],
            'action'     => $modulePath,
                    'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function create(): void
    {
        $modulePath = $this->getModulePath();
        $moduleLabel = $this->getModuleLabel();
        $viewPath = $this->getViewPath();
        $moduleBase = '/' . $this->getModuleFromUrl();

        $parsed = $this->parseInput($_POST, $_FILES ?? []);
        if ($parsed['errors']) {
            http_response_code(422);
            $crumbs = Breadcrumbs::make([
                ['href' => $moduleBase, 'label' => $moduleLabel],
                ['href' => $modulePath, 'label' => 'Contratos digitales'],
                ['label' => 'Nuevo contrato'],
            ]);
            view($viewPath . '/create', [
                'layout' => 'layout_with_topbar',
                'title'      => 'Nuevo contrato',
                'crumbs'     => $crumbs,
                'entidades'  => $this->entidades->listadoLigero(),
                'servicios'  => $this->contratos->servicios(),
                'redes'      => $this->contratos->redes(),
                'estados'    => $this->contratos->estadosPago(),
                'periodos'   => $this->periodos(),
                'tiposContrato' => $this->tiposContrato(),
                'errors'     => $parsed['errors'],
                'old'        => $parsed['data'],
                'archivosContrato' => [],
                'action'     => $modulePath,
                        'extraStyles'  => [],
            'extraScripts' => [],
        ]);
            return;
        }

        try {
            $contratoId = $this->contratos->create($parsed['data']);
        } catch (\Throwable $e) {
            Logger::error($e, 'ContratosController::create');
            http_response_code(500);
            echo 'No se pudo registrar el contrato.';
            return;
        }

        $this->guardarAnexos($contratoId, $_FILES ?? []);

        redirect($modulePath . '?created=1');
    }

    public function editForm(): void
    {
        $modulePath = $this->getModulePath();
        $moduleLabel = $this->getModuleLabel();
        $viewPath = $this->getViewPath();
        $moduleBase = '/' . $this->getModuleFromUrl();

        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) {
            redirect($modulePath);
            return;
        }

        $item = $this->contratos->find($id);
        if ($item === null) {
            redirect($modulePath);
            return;
        }

        $fileRepo = new FileRepository();
        $archivosContrato = $fileRepo->buscarPorEntidad('contrataciones_servicios', $id);

        $crumbs = Breadcrumbs::make([
            ['href' => $moduleBase, 'label' => $moduleLabel],
            ['href' => $modulePath, 'label' => 'Contratos digitales'],
            ['label' => 'Editar contrato'],
        ]);

        view($viewPath . '/edit', [
            'layout' => 'layout_with_topbar',
            'title'      => 'Editar contrato',
            'crumbs'     => $crumbs,
            'item'       => $item,
            'entidades'  => $this->entidades->listadoLigero(),
            'servicios'  => $this->contratos->servicios(),
            'redes'      => $this->contratos->redes(),
            'estados'    => $this->contratos->estadosPago(),
            'periodos'   => $this->periodos(),
            'tiposContrato' => $this->tiposContrato(),
            'archivosContrato' => $archivosContrato,
            'action'     => $modulePath . '/' . $id,
                    'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function update($id): void
    {
        $modulePath = $this->getModulePath();
        $moduleLabel = $this->getModuleLabel();
        $viewPath = $this->getViewPath();
        $moduleBase = '/' . $this->getModuleFromUrl();

        $id = (int)$id;
        if ($id < 1) {
            redirect($modulePath);
            return;
        }

        $parsed = $this->parseInput($_POST, $_FILES ?? [], $id);
        if ($parsed['errors']) {
            http_response_code(422);
            $crumbs = Breadcrumbs::make([
                ['href' => $moduleBase, 'label' => $moduleLabel],
                ['href' => $modulePath, 'label' => 'Contratos digitales'],
                ['label' => 'Editar contrato'],
            ]);
            $fileRepo = new FileRepository();
            $archivosContrato = $fileRepo->buscarPorEntidad('contrataciones_servicios', $id);
            view($viewPath . '/edit', [
                'layout' => 'layout_with_topbar',
                'title'      => 'Editar contrato',
                'crumbs'     => $crumbs,
                'item'       => array_merge($parsed['data'], ['id' => $id]),
                'entidades'  => $this->entidades->listadoLigero(),
                'servicios'  => $this->contratos->servicios(),
                'redes'      => $this->contratos->redes(),
                'estados'    => $this->contratos->estadosPago(),
                'periodos'   => $this->periodos(),
                'tiposContrato' => $this->tiposContrato(),
                'errors'     => $parsed['errors'],
                'archivosContrato' => $archivosContrato,
                'action'     => $modulePath . '/' . $id,
                        'extraStyles'  => [],
            'extraScripts' => [],
        ]);
            return;
        }

        try {
            $this->contratos->update($id, $parsed['data']);
        } catch (\Throwable $e) {
            Logger::error($e, 'ContratosController::update');
            http_response_code(500);
            echo 'No se pudo actualizar el contrato.';
            return;
        }

        $this->guardarAnexos($id, $_FILES ?? []);

        redirect($modulePath . '?updated=1');
    }

    public function delete(): void
    {
        $modulePath = $this->getModulePath();

        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            redirect($modulePath);
            return;
        }

        try {
            $this->contratos->delete($id);
        } catch (\Throwable $e) {
            Logger::error($e, 'ContratosController::delete');
            redirect($modulePath . '?error=1');
            return;
        }

        redirect($modulePath . '?deleted=1');
    }

    public function createRed(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        $body = [];
        $raw = file_get_contents('php://input');
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }
        if (empty($body)) {
            $body = $_POST;
        }

        $codigo = isset($body['codigo']) ? strtoupper(trim((string)$body['codigo'])) : '';
        $nombre = isset($body['nombre']) ? trim((string)$body['nombre']) : '';

        if ($codigo === '' || $nombre === '') {
            http_response_code(422);
            echo json_encode([
                'ok'     => false,
                'errors' => ['general' => 'Debes indicar el código y el nombre de la red.'],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $nuevaRed = $this->contratos->crearRed($codigo, $nombre);
            $listaRedes = $this->contratos->redes();
        } catch (\Throwable $e) {
            Logger::error($e, 'ContratosController::createRed');
            http_response_code(500);
            echo json_encode([
                'ok'     => false,
                'errors' => ['general' => 'No se pudo registrar la red.'],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode([
            'ok'    => true,
            'red'   => $nuevaRed,
            'redes' => $listaRedes,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function downloadDocumento($id): void
    {
        $contratoId = (int)$id;
        if ($contratoId < 1) {
            http_response_code(404);
            echo 'Documento no encontrado';
            return;
        }

        $contrato = $this->contratos->find($contratoId);
        if ($contrato === null) {
            http_response_code(404);
            echo 'Documento no encontrado';
            return;
        }

        $documentoPath = trim((string)($contrato['documento_contable'] ?? ''));
        if ($documentoPath === '') {
            http_response_code(404);
            echo 'Documento no encontrado';
            return;
        }

        $storageRoot = rtrim(dirname(__DIR__, 3) . '/storage', '/');
        $fullPath = $this->resolveDocumentoPath($documentoPath, $storageRoot);
        if ($fullPath === null || !is_file($fullPath)) {
            http_response_code(404);
            echo 'Documento no encontrado';
            return;
        }

        $filename = basename($fullPath);
        $mime = mime_content_type($fullPath);
        if ($mime === false || $mime === '') {
            $mime = 'application/octet-stream';
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($fullPath));
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=86400');
        readfile($fullPath);
        exit;
    }

    public function downloadAdjuntoContrato($id): void
    {
        $idArchivo = (int)$id;
        if ($idArchivo < 1) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }

        $fileRepo = new FileRepository();
        $archivo = $fileRepo->buscarPorId($idArchivo);
        $tipoEntidad = isset($archivo) ? (string)($archivo['tipo_entidad'] ?? '') : '';
        if ($archivo === null || $tipoEntidad !== 'contrataciones_servicios') {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }

        $contratoId = isset($archivo['id_entidad']) ? (int)$archivo['id_entidad'] : 0;
        if ($contratoId < 1) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }

        $contrato = $this->contratos->find($contratoId);
        if ($contrato === null) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }

        $storageRoot = rtrim(dirname(__DIR__, 3) . '/storage', '/');
        $resolved = $this->resolveFilePath($archivo, $storageRoot);
        if ($resolved === null) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            return;
        }

        $fullPath = $resolved['full'];
        $filename = isset($archivo['nombre_original']) && $archivo['nombre_original'] !== ''
            ? (string)$archivo['nombre_original']
            : basename($fullPath);
        $mime = isset($archivo['mime_type']) ? (string)$archivo['mime_type'] : '';
        if ($mime === '') {
            $detected = mime_content_type($fullPath);
            $mime = $detected !== false && $detected !== '' ? $detected : 'application/octet-stream';
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($fullPath));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=86400');
        readfile($fullPath);
        exit;
    }

    public function downloadAnexos($id): void
    {
        $contratoId = (int)$id;
        if ($contratoId < 1) {
            http_response_code(404);
            echo 'No hay anexos disponibles';
            return;
        }

        $contrato = $this->contratos->find($contratoId);
        if ($contrato === null) {
            http_response_code(404);
            echo 'No hay anexos disponibles';
            return;
        }

        $fileRepo = new FileRepository();
        $archivos = $fileRepo->buscarPorEntidad('contrataciones_servicios', $contratoId);
        if (!$archivos) {
            http_response_code(404);
            echo 'No hay anexos disponibles';
            return;
        }

        $storageRoot = rtrim(dirname(__DIR__, 3) . '/storage', '/');
        $files = [];
        foreach ($archivos as $archivo) {
            $resolved = $this->resolveFilePath($archivo, $storageRoot);
            if ($resolved === null) {
                continue;
            }
            $fullPath = $resolved['full'];
            $nombre = isset($archivo['nombre_original']) && $archivo['nombre_original'] !== ''
                ? (string)$archivo['nombre_original']
                : basename($fullPath);
            $files[] = ['path' => $fullPath, 'name' => $nombre];
        }

        if (!$files) {
            http_response_code(404);
            echo 'No hay anexos disponibles';
            return;
        }

        $zipPath = sys_get_temp_dir() . '/anexos_contrato_' . bin2hex(random_bytes(8)) . '.zip';
        $usedNames = [];
        $added = 0;
        if (class_exists('\\ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                foreach ($files as $file) {
                    $nombre = ZipHelper::uniqueName($file['name'], $usedNames);
                    if ($zip->addFile($file['path'], $nombre)) {
                        $added++;
                    }
                }
                $zip->close();
            }
        }

        if ($added < 1) {
            $zipBody = ZipHelper::buildZipContent($files, $usedNames);
            if ($zipBody === null) {
                http_response_code(500);
                echo 'No se pudo generar el archivo.';
                return;
            }
            $filename = 'anexos_contrato_' . $contratoId . '_' . date('Ymd_His') . '.zip';
            header('Content-Type: application/zip');
            header('Content-Length: ' . strlen($zipBody));
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=86400');
            echo $zipBody;
            return;
        }

        if (!is_file($zipPath)) {
            http_response_code(500);
            echo 'No se pudo generar el archivo.';
            return;
        }

        $filename = 'anexos_contrato_' . $contratoId . '_' . date('Ymd_His') . '.zip';
        header('Content-Type: application/zip');
        header('Content-Length: ' . (string)filesize($zipPath));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=86400');
        readfile($zipPath);
        if (is_file($zipPath)) {
            unlink($zipPath);
        }
        exit;
    }

    public function notificar($id): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $id = (int)$id;
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'errors' => ['Contrato inválido.']]);
            return;
        }

        $contrato = $this->contratos->find($id);
        if ($contrato === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'errors' => ['Contrato no encontrado.']]);
            return;
        }

        $faltantes = $contrato['datos_faltantes'] ?? [];
        if (!$faltantes || !is_array($faltantes)) {
            echo json_encode(['ok' => false, 'errors' => ['El contrato ya tiene la información completa.']]);
            return;
        }

        $ids = $this->usuarios->listarIdsPorRol('comercial');
        if (!$ids) {
            echo json_encode(['ok' => false, 'errors' => ['No hay usuarios comerciales activos.']]);
            return;
        }

        $nombreEntidad = (string)($contrato['cooperativa'] ?? 'Entidad');
        $entidadId = (int)($contrato['id_cooperativa'] ?? 0);
        $detalle = implode(', ', $faltantes);
        $titulo = 'Datos incompletos para facturación';
        $mensaje = $nombreEntidad . ' requiere actualizar: ' . $detalle;
        $url = '/comercial/entidades/editar?id=' . $entidadId;

        try {
            foreach ($ids as $usuarioId) {
                $this->notificaciones->crear((int)$usuarioId, 'facturacion', $titulo, $mensaje, $url);
            }
        } catch (\Throwable $e) {
            Logger::error($e, 'ContratosController::notificar');
            http_response_code(500);
            echo json_encode(['ok' => false, 'errors' => ['No se pudo enviar la notificación.']]);
            return;
        }

        echo json_encode(['ok' => true]);
    }

    private function notificarPagosVencidos(array $items, string $modulePath): void
    {
        if (!$items) {
            return;
        }

        if (strpos($modulePath, '/contabilidad') !== 0) {
            return;
        }

        $ids = $this->usuarios->listarIdsPorRol('contabilidad');
        if (!$ids) {
            return;
        }

        try {
            foreach ($items as $item) {
                $alertaId = isset($item['pago_vencido_id']) ? (int)$item['pago_vencido_id'] : 0;
                if ($alertaId <= 0) {
                    continue;
                }

                $entidad = (string)($item['cooperativa'] ?? 'Entidad');
                $periodo = (string)($item['pago_vencido_periodo'] ?? '');
                $titulo = 'Pago vencido';
                $mensaje = $periodo !== ''
                    ? 'El contrato de ' . $entidad . ' tiene un pago vencido del periodo ' . $periodo . '.'
                    : 'El contrato de ' . $entidad . ' tiene un pago vencido.';
                $url = $modulePath . '/editar?id=' . (int)($item['id'] ?? 0);

                foreach ($ids as $usuarioId) {
                    $this->notificaciones->crearSiNoExiste((int)$usuarioId, 'pago_vencido', $titulo, $mensaje, $url, $alertaId);
                }
            }
        } catch (\Throwable $e) {
            return;
        }
    }

    private function periodos(): array
    {
        return ['Mensual', 'Trimestral', 'Semestral', 'Anual', 'Indefinido'];
    }

    private function tiposContrato(): array
    {
        return ['Mensual', 'Trimestral', 'Semestral', 'Anual', 'Indefinido'];
    }

    private function parseInput(array $post, array $files, ?int $contractId = null): array
    {
        $activoSeleccion = $post['activo'] ?? null;
        $activo = true;
        if ($activoSeleccion !== null) {
            $valor = strtolower((string)$activoSeleccion);
            $activo = !in_array($valor, ['0', 'false', 'off'], true);
        }

        $serviciosSeleccionados = $post['servicios'] ?? $post['servicios_ids'] ?? [];
        if (!is_array($serviciosSeleccionados)) {
            $serviciosSeleccionados = [$serviciosSeleccionados];
        }
        $serviciosSeleccionados = array_values(array_unique(array_filter(
            array_map('intval', $serviciosSeleccionados),
            static fn($id) => $id > 0
        )));

        $servicioPrincipal = isset($post['id_servicio']) ? (int)$post['id_servicio'] : 0;
        if ($servicioPrincipal <= 0 && !empty($serviciosSeleccionados)) {
            $servicioPrincipal = $serviciosSeleccionados[0];
        }

        $tipoContratoInput = trim((string)($post['tipo_contrato'] ?? ''));
        $fechaContratacionInput = trim((string)($post['fecha_contratacion'] ?? ''));
        $fechaCaducidadInput = trim((string)($post['fecha_caducidad'] ?? ''));
        $caducidadIndefinida = strcasecmp($tipoContratoInput, 'Indefinido') === 0;
        $fechaCaducidadCalculada = $caducidadIndefinida ? null : $fechaCaducidadInput;
        if (!$caducidadIndefinida && $fechaCaducidadInput === '') {
            $fechaCalculada = $this->calcularCaducidad($tipoContratoInput, $fechaContratacionInput);
            $fechaCaducidadCalculada = $fechaCalculada ?? '';
        }

        $data = [
            'id_cooperativa'     => isset($post['id_cooperativa']) ? (int)$post['id_cooperativa'] : 0,
            'id_servicio'        => $servicioPrincipal,
            'servicios_ids'      => $serviciosSeleccionados,
            'periodo_facturacion'=> trim((string)($post['periodo'] ?? '')),
            'tipo_contrato'      => $tipoContratoInput,
            'terminacion_contrato'=> trim((string)($post['terminacion_contrato'] ?? '')),
            'estado_pago'        => trim((string)($post['estado'] ?? 'pendiente')),
            'activo'             => $activo,
            'fecha_contratacion' => $fechaContratacionInput,
            'fecha_caducidad'    => $caducidadIndefinida ? null : $fechaCaducidadCalculada,
            'fecha_desvinculacion'=> trim((string)($post['fecha_desvinculacion'] ?? '')),
            'fecha_finalizacion' => trim((string)($post['fecha_finalizacion'] ?? '')),
            'numero_licencias'   => null,
            'licencias_sic_matrix'=> 0,
            'licencias_sic_gratis'=> 0,
            'fecha_ultimo_pago'  => trim((string)($post['fecha_ultimo_pago'] ?? '')),
            'codigo_red'         => trim((string)($post['codigo_red'] ?? '')),
            'observaciones'      => trim((string)($post['observaciones'] ?? '')),
            'caducidad_indefinida'=> $caducidadIndefinida,
        ];

        $valorIndividual = $this->nullableFloat($post['valor_individual'] ?? null);
        if ($valorIndividual !== null) {
            $valorIndividual = max(0.0, $valorIndividual);
        }
        $valorGrupal = $this->nullableFloat($post['valor_grupal'] ?? null);
        if ($valorGrupal !== null) {
            $valorGrupal = max(0.0, $valorGrupal);
        }

        $serviciosConLicencias = ContratoRepository::SERVICES_WITH_LICENSES;
        $usaLicencias = in_array($servicioPrincipal, $serviciosConLicencias, true);
        if (!$usaLicencias) {
            foreach ($serviciosSeleccionados as $servicioId) {
                if (in_array($servicioId, $serviciosConLicencias, true)) {
                    $usaLicencias = true;
                    break;
                }
            }
        }

        $totalLicencias = null;
        if ($usaLicencias) {
            $licenciasGratis = isset($post['sic_licencias_gratis']) ? (int)$post['sic_licencias_gratis'] : (int)($post['sic_licencias_incluidas'] ?? 0);
            $licenciasAdicionales = isset($post['sic_licencias_adicionales']) ? (int)$post['sic_licencias_adicionales'] : 0;
            $licenciasGratis = max(0, $licenciasGratis);
            $licenciasAdicionales = max(0, $licenciasAdicionales);
            $data['licencias_sic_gratis'] = $licenciasGratis;
            $data['licencias_sic_matrix'] = $licenciasAdicionales;
            $totalLicencias = $licenciasGratis + $licenciasAdicionales;
        }
        if ($totalLicencias !== null) {
            $totalLicencias = max(0, $totalLicencias);
            if ($totalLicencias === 0) {
                $totalLicencias = null;
            }
        }
        if (!$usaLicencias) {
            $data['licencias_sic_gratis'] = 0;
            $data['licencias_sic_matrix'] = 0;
            $valorIndividual = null;
            $valorGrupal = null;
        }
        if ($totalLicencias !== null && $totalLicencias <= 0) {
            $totalLicencias = null;
        }
        $data['numero_licencias'] = $totalLicencias;

        $rawIva = $post['iva_porcentaje'] ?? null;
        if ($rawIva === null || $rawIva === '') {
            $ivaPorcentaje = self::IVA_RATE * 100;
        } else {
            $ivaPorcentaje = $this->toFloat($rawIva);
            if ($ivaPorcentaje < 0) {
                $ivaPorcentaje = 0.0;
            }
            if ($ivaPorcentaje > 100) {
                $ivaPorcentaje = 100.0;
            }
        }
        $ivaPorcentaje = round($ivaPorcentaje, 2);

        $valorBase = $this->toFloat($post['valor_base'] ?? $post['valor_contratado'] ?? 0);
        if ($valorBase < 0) {
            $valorBase = 0;
        }

        if ($usaLicencias && $valorIndividual !== null && $valorIndividual > 0 && $totalLicencias !== null && $totalLicencias > 0) {
            $licenciasTotalFloat = (float)$totalLicencias;
            $valorCalculado = round($valorIndividual * $licenciasTotalFloat, 2);
            if ($valorGrupal === null || $valorGrupal <= 0.0) {
                $valorGrupal = $valorCalculado;
            }
            if ($valorGrupal > 0.0 && ($valorBase <= 0.0 || abs($valorBase - $valorGrupal) < 0.01)) {
                $valorBase = $valorGrupal;
            }
        }

        $valorIva  = $this->toFloat($post['valor_iva'] ?? ($valorBase * ($ivaPorcentaje / 100)));
        if ($valorBase > 0 && $valorIva <= 0) {
            $valorIva = round($valorBase * ($ivaPorcentaje / 100), 2);
        }
        $valorTotal = $this->toFloat($post['valor_total'] ?? ($valorBase + $valorIva));
        if ($valorBase > 0 && $valorTotal <= 0) {
            $valorTotal = round($valorBase + $valorIva, 2);
        }
        $valorIva = max(0.0, $valorIva);
        $valorTotal = max(0.0, $valorTotal);

        $data['valor_base']       = $valorBase;
        $data['valor_contratado'] = $valorBase;
        $data['valor_iva']        = $valorIva;
        $data['valor_total']      = $valorTotal;
        $data['valor_individual'] = $valorIndividual;
        $data['valor_grupal']     = $valorGrupal;
        $data['iva_porcentaje']   = $ivaPorcentaje;

        $errors = [];
        if ($data['id_cooperativa'] <= 0) {
            $errors['id_cooperativa'] = 'Selecciona la entidad.';
        }
        if ($data['id_servicio'] <= 0) {
            $errors['id_servicio'] = 'Selecciona al menos un servicio.';
        }
        if ($data['fecha_contratacion'] === '') {
            $errors['fecha_contratacion'] = 'Define la fecha de suscripción.';
        }
        if ($valorBase <= 0) {
            $errors['valor_base'] = 'Ingresa un monto base válido.';
        }
        if ($data['periodo_facturacion'] === '') {
            $errors['periodo_facturacion'] = 'Selecciona el periodo de facturación.';
        }
        if ($data['terminacion_contrato'] !== '') {
            $data['terminacion_contrato'] = substr($data['terminacion_contrato'], 0, 255);
        }
        $tiposContrato = $this->tiposContrato();
        if ($data['tipo_contrato'] === '' || !in_array($data['tipo_contrato'], $tiposContrato, true)) {
            $errors['tipo_contrato'] = 'Selecciona el tipo de contrato.';
        }

        if ($data['fecha_finalizacion'] !== '') {
            $normalizada = $this->parseDate($data['fecha_finalizacion']);
            if ($normalizada === null) {
            $errors['fecha_finalizacion'] = 'Define una fecha de terminación válida (AAAA-MM-DD).';
        } else {
            $data['fecha_finalizacion'] = $normalizada;
        }
    } else {
        $data['fecha_finalizacion'] = null;
    }

    $fechaValidaciones = [
        'fecha_contratacion'  => 'Define una fecha de suscripción válida.',
        'fecha_caducidad'     => 'Ingresa una fecha de caducidad válida.',
        'fecha_desvinculacion'=> 'Ingresa una fecha de desvinculación válida.',
        'fecha_ultimo_pago'   => 'Define una fecha de último pago válida.',
    ];

    foreach ($fechaValidaciones as $campo => $mensaje) {
        if ($campo === 'fecha_caducidad' && $caducidadIndefinida) {
            $data[$campo] = null;
            continue;
        }
        if ($data[$campo] === '') {
            $data[$campo] = null;
            continue;
        }
        $normalizada = $this->parseDate((string)$data[$campo]);
            if ($normalizada === null) {
                $errors[$campo] = $mensaje;
            } else {
                $data[$campo] = $normalizada;
            }
        }

        $documentoPath = null;
        if (isset($files['documento']) && is_array($files['documento']) && ($files['documento']['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_NO_FILE) {
            $upload = $this->handleUpload($files['documento'], $contractId);
            if ($upload['error'] !== null) {
                $errors['documento'] = $upload['error'];
            } else {
                $documentoPath = $upload['path'];
            }
        } elseif ($contractId !== null) {
            $existing = $this->contratos->find($contractId);
            if ($existing !== null) {
                $documentoPath = $existing['documento_contable'] ?? null;
            }
        }

        $data['documento_contable'] = $documentoPath;

        return ['data' => $data, 'errors' => $errors];
    }

    private function calcularCaducidad(string $tipoContrato, string $fechaContratacion): ?string
    {
        $tipo = strtolower(trim($tipoContrato));
        $fecha = trim($fechaContratacion);
        if ($tipo === '' || $fecha === '') {
            return null;
        }
        $base = date_create($fecha);
        if (!$base) {
            return null;
        }
        switch ($tipo) {
            case 'mensual':
                $base->modify('+1 month');
                break;
            case 'trimestral':
                $base->modify('+3 months');
                break;
            case 'semestral':
                $base->modify('+6 months');
                break;
            case 'anual':
                $base->modify('+1 year');
                break;
            default:
                return null;
        }
        return $base->format('Y-m-d');
    }

    private function cargarAnexosContrato(array $items): array
    {
        $ids = [];
        foreach ($items as $item) {
            $id = isset($item['id']) ? (int)$item['id'] : 0;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        if (!$ids) {
            return [];
        }

        $fileRepo = new FileRepository();
        $archivos = $fileRepo->buscarPorEntidades('contrataciones_servicios', $ids);
        if (!$archivos) {
            return [];
        }

        $map = [];
        foreach ($archivos as $archivo) {
            $entidadId = isset($archivo['id_entidad']) ? (int)$archivo['id_entidad'] : 0;
            if ($entidadId < 1) {
                continue;
            }
            if (!isset($map[$entidadId])) {
                $map[$entidadId] = [];
            }
            $map[$entidadId][] = $archivo;
        }

        return $map;
    }

    private function guardarAnexos(int $contratoId, array $files): void
    {
        if ($contratoId < 1) {
            return;
        }
        if (!isset($files['anexos'])) {
            return;
        }

        $lista = $this->normalizarLista($files['anexos']);
        if (!$lista) {
            return;
        }

        $service = new FileService();
        $userId = $this->currentUserId();

        foreach ($lista as $archivo) {
            try {
                $service->guardar(
                    $archivo,
                    'contabilidad',
                    'contratos',
                    'contrataciones_servicios',
                    $contratoId,
                    $userId
                );
            } catch (\Throwable $e) {
                Logger::error($e, 'ContratosController::guardarAnexos');
            }
        }
    }

    private function normalizarLista($raw): array
    {
        if (!is_array($raw) || !isset($raw['name'])) {
            return [];
        }
        if (!is_array($raw['name'])) {
            if ((int)($raw['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                return [];
            }
            return [$raw];
        }

        $files = [];
        $count = count($raw['name']);
        for ($i = 0; $i < $count; $i += 1) {
            $error = (int)($raw['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name' => $raw['name'][$i] ?? '',
                'type' => $raw['type'][$i] ?? '',
                'tmp_name' => $raw['tmp_name'][$i] ?? '',
                'error' => $error,
                'size' => $raw['size'][$i] ?? 0,
            ];
        }
        return $files;
    }

    private function resolveDocumentoPath(string $path, string $storageRoot): ?string
    {
        $relative = ltrim($path, '/');
        if ($relative !== '' && strpos($relative, 'storage/') === 0) {
            $relative = substr($relative, 8);
        }
        if ($relative !== '') {
            $full = $storageRoot . '/' . $relative;
            if (is_file($full)) {
                return $full;
            }
        }

        $basename = basename($relative !== '' ? $relative : $path);
        if ($basename !== '') {
            $candidate = $storageRoot . '/contabilidad/contratos/' . $basename;
            if (is_file($candidate)) {
                return $candidate;
            }
            $candidate = $storageRoot . '/comercial/contratos/' . $basename;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function resolveFilePath(array $archivo, string $storagePath): ?array
    {
        $relative = isset($archivo['ruta_relativa']) ? (string)$archivo['ruta_relativa'] : '';
        $relative = ltrim($relative, '/');
        if ($relative !== '' && strpos($relative, 'storage/') === 0) {
            $relative = substr($relative, 8);
        }
        $nombre = isset($archivo['nombre_almacenado']) ? (string)$archivo['nombre_almacenado'] : '';
        $entidadId = isset($archivo['id_entidad']) ? (int)$archivo['id_entidad'] : 0;
        $createdAt = isset($archivo['created_at']) ? (string)$archivo['created_at'] : '';
        $modulo = isset($archivo['modulo']) ? (string)$archivo['modulo'] : '';
        $submodulo = isset($archivo['submodulo']) ? (string)$archivo['submodulo'] : '';

        $candidates = [];
        if ($relative !== '') {
            $candidates[] = $relative;
            if ($nombre !== '' && substr($relative, -strlen($nombre)) !== $nombre) {
                $candidates[] = rtrim($relative, '/') . '/' . $nombre;
            }
        }

        $timestamp = $createdAt !== '' ? strtotime($createdAt) : false;
        $year = $timestamp !== false ? date('Y', $timestamp) : '';
        $month = $timestamp !== false ? date('m', $timestamp) : '';

        if ($modulo !== '' && $submodulo !== '' && $nombre !== '') {
            if ($year !== '' && $month !== '' && $entidadId > 0) {
                $candidates[] = $modulo . '/' . $submodulo . '/' . $year . '/' . $month . '/' . $entidadId . '/' . $nombre;
            }
            if ($year !== '' && $month !== '') {
                $candidates[] = $modulo . '/' . $submodulo . '/' . $year . '/' . $month . '/' . $nombre;
            }
            if ($entidadId > 0) {
                $candidates[] = $modulo . '/' . $submodulo . '/' . $entidadId . '/' . $nombre;
            }
            $candidates[] = $modulo . '/' . $submodulo . '/' . $nombre;
        }

        if ($nombre !== '') {
            if ($year !== '' && $month !== '' && $entidadId > 0) {
                $candidates[] = 'contratos/' . $year . '/' . $month . '/' . $entidadId . '/' . $nombre;
            }
            if ($entidadId > 0) {
                $candidates[] = 'contratos/' . $entidadId . '/' . $nombre;
            }
            $candidates[] = 'contratos/' . $nombre;
        }

        foreach ($candidates as $candidate) {
            $candidate = ltrim($candidate, '/');
            $fullPath = $storagePath . '/' . $candidate;
            if (is_file($fullPath)) {
                return ['full' => $fullPath, 'relative' => $candidate];
            }
            $gzPath = $fullPath . '.gz';
            if (is_file($gzPath)) {
                return ['full' => $gzPath, 'relative' => $candidate . '.gz'];
            }
        }

        return null;
    }

    private function currentUserId(): int
    {
        return (int)($_SESSION['auth']['id'] ?? 0);
    }

    private function parseDate(string $value): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }
        $dt = date_create($trimmed);
        return $dt instanceof \DateTimeInterface ? $dt->format('Y-m-d') : null;
    }

    private function handleUpload(array $file, ?int $contractId = null): array
    {
        if (($file['error'] ?? \UPLOAD_ERR_NO_FILE) !== \UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'No se pudo cargar el comprobante.'];
        }

        $tmpName = $file['tmp_name'] ?? null;
        if ($tmpName === null || !is_uploaded_file($tmpName)) {
            return ['path' => null, 'error' => 'Archivo inválido.'];
        }

        $sizeBytes = isset($file['size']) ? (int)$file['size'] : 0;
        if ($sizeBytes > 0 && $sizeBytes > 15 * 1024 * 1024) {
            return ['path' => null, 'error' => 'El comprobante supera el máximo permitido (15 MB).'];
        }

        $allowedMime = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/tiff',
        ];
        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(\FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $tmpName) ?: null;
                finfo_close($finfo);
            }
        }
        if (is_string($mime) && $mime !== '' && !in_array($mime, $allowedMime, true)) {
            return ['path' => null, 'error' => 'Solo se permiten PDF o imágenes (JPG, PNG, GIF, WEBP, TIFF).'];
        }

        $extension = pathinfo($file['name'] ?? 'comprobante', PATHINFO_EXTENSION);
        $safeExt   = $extension !== '' ? '.' . strtolower($extension) : '';
        $targetDir = $this->storagePath();
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return ['path' => null, 'error' => 'No se pudo crear el directorio para documentos.'];
        }

        $fileName = 'contrato_' . ($contractId ?? time()) . '_' . bin2hex(random_bytes(6)) . $safeExt;
        $destination = $targetDir . '/' . $fileName;

        if (!move_uploaded_file($tmpName, $destination)) {
            return ['path' => null, 'error' => 'No se pudo guardar el comprobante.'];
        }

        return ['path' => $this->relativeStoragePath($destination), 'error' => null];
    }

    private function storagePath(): string
    {
        $root = realpath(__DIR__ . '/../../../storage') ?: (__DIR__ . '/../../../storage');
        $normalized = rtrim(str_replace('\\', '/', $root), '/');
        return $normalized . '/contabilidad/contratos';
    }

    private function relativeStoragePath(string $absolutePath): string
    {
        $storageRoot = realpath(__DIR__ . '/../../../storage') ?: (__DIR__ . '/../../../storage');
        $normalizedRoot = rtrim(str_replace('\\', '/', $storageRoot), '/');
        $realPath = realpath($absolutePath) ?: $absolutePath;
        $normalizedPath = str_replace('\\', '/', $realPath);
        if (strpos($normalizedPath, $normalizedRoot) === 0) {
            return ltrim(substr($normalizedPath, strlen($normalizedRoot)), '/');
        }

        $defaultRelative = 'contabilidad/contratos/' . basename($absolutePath);
        return ltrim(str_replace('\\', '/', $defaultRelative), '/');
    }

    private function toFloat($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        return (float)str_replace(',', '.', (string)$value);
    }

    private function nullableFloat($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        return $this->toFloat($value);
    }
}
