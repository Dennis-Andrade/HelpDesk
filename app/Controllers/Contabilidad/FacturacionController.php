<?php
declare(strict_types=1);

namespace App\Controllers\Contabilidad;

use App\Repositories\Comercial\EntidadRepository;
use App\Repositories\Contabilidad\FacturacionRepository;
use App\Services\Shared\Breadcrumbs;
use App\Services\Shared\Pagination;
use App\Services\Shared\UbicacionesService;
use App\Services\Contabilidad\CronogramaService;
use App\Support\Logger;
use function redirect;
use function view;

final class FacturacionController
{
    private FacturacionRepository $facturacion;
    private EntidadRepository $entidades;
    private UbicacionesService $ubicaciones;
    private CronogramaService $cronograma;

    public function __construct(
        ?FacturacionRepository $facturacion = null,
        ?EntidadRepository $entidades = null,
        ?UbicacionesService $ubicaciones = null,
        ?CronogramaService $cronograma = null
    ) {
        $this->facturacion = $facturacion ?? new FacturacionRepository();
        $this->entidades   = $entidades ?? new EntidadRepository();
        $this->ubicaciones = $ubicaciones ?? new UbicacionesService();
        $this->cronograma  = $cronograma ?? new CronogramaService();
    }

    public function index(): void
    {
        $filters = is_array($_GET) ? $_GET : [];
        $pager   = Pagination::fromRequest($filters, 1, 10, 0);
        $result  = $this->facturacion->paginate($filters, $pager->page, $pager->perPage);
        $provinciaId = isset($filters['provincia']) ? (int)$filters['provincia'] : 0;
        $cantones = $provinciaId > 0 ? $this->ubicaciones->cantones($provinciaId) : [];

        $toast = null;
        if (isset($_GET['saved'])) {
            $toast = ['variant' => 'success', 'message' => 'Datos de facturación guardados correctamente.'];
        }

        view('contabilidad/facturacion/index', [
            'layout' => 'layout_with_topbar',
            'title'      => 'Datos de facturación',
            'crumbs'     => Breadcrumbs::make([
                ['href' => '/contabilidad', 'label' => 'Contabilidad'],
                ['label' => 'Datos de facturación'],
            ]),
            'items'      => $result['items'],
            'total'      => $result['total'],
            'page'       => $result['page'],
            'perPage'    => $result['perPage'],
            'filters'    => $filters,
            'provincias' => $this->ubicaciones->provincias(),
            'cantones'   => $cantones,
            'toast'      => $toast,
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
            $items = $this->facturacion->sugerenciasBusqueda($term, 12);
        } catch (RuntimeException $e) {
            $items = [];
        }

        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function editForm(): void
    {
        $cooperativaId = isset($_GET['cooperativa']) ? (int)$_GET['cooperativa'] : 0;
        if ($cooperativaId < 1) {
            redirect('/contabilidad/facturacion');
            return;
        }
        $seccion = isset($_GET['seccion']) ? trim((string)$_GET['seccion']) : '';
        if (!in_array($seccion, ['entidad', 'contacto'], true)) {
            $seccion = '';
        }

        $registro = $this->facturacion->findByCooperativa($cooperativaId);
        $entidad = $this->entidades->findDetalles($cooperativaId);
        if ($registro === null) {
            $registro = [
                'id_cooperativa' => $cooperativaId,
                'cooperativa'    => $entidad['nombre'] ?? $this->findCooperativaNombre($cooperativaId),
            ];
        }
        $registro = $this->mergeEntidadFacturacion($registro, $entidad);

        $provId  = $registro['provincia_id'] ?? null;
        $cantones = $provId ? $this->ubicaciones->cantones((int)$provId) : [];

        view('contabilidad/facturacion/edit', [
            'layout' => 'layout_with_topbar',
            'title'       => 'Editar datos de facturación',
            'crumbs'      => Breadcrumbs::make([
                ['href' => '/contabilidad', 'label' => 'Contabilidad'],
                ['href' => '/contabilidad/facturacion', 'label' => 'Datos de facturación'],
                ['label' => 'Editar'],
            ]),
            'item'        => $registro,
            'entidades'   => $this->entidades->listadoLigero(),
            'provincias'  => $this->ubicaciones->provincias(),
            'cantones'    => $cantones,
            'action'      => '/contabilidad/facturacion/guardar',
            'seccion'     => $seccion,
                    'extraStyles'  => [],
            'extraScripts' => [],
        ]);
    }

    public function save(): void
    {
        $cooperativaId = isset($_POST['id_cooperativa']) ? (int)$_POST['id_cooperativa'] : 0;
        if ($cooperativaId < 1) {
            redirect('/contabilidad/facturacion');
            return;
        }
        $seccion = isset($_POST['seccion']) ? trim((string)$_POST['seccion']) : '';
        if (!in_array($seccion, ['entidad', 'contacto'], true)) {
            $seccion = '';
        }

        $antes = $this->facturacion->findByCooperativa($cooperativaId);
        $parsed = $this->parseInput($_POST, $seccion);
        if ($parsed['errors']) {
            http_response_code(422);
            $registro = $this->facturacion->findByCooperativa($cooperativaId) ?? ['id_cooperativa' => $cooperativaId];
            view('contabilidad/facturacion/edit', [
                'layout' => 'layout_with_topbar',
                'title'       => 'Editar datos de facturación',
                'crumbs'      => Breadcrumbs::make([
                    ['href' => '/contabilidad', 'label' => 'Contabilidad'],
                    ['href' => '/contabilidad/facturacion', 'label' => 'Datos de facturación'],
                    ['label' => 'Editar'],
                ]),
                'item'        => array_merge($registro, $parsed['data']),
                'entidades'   => $this->entidades->listadoLigero(),
                'provincias'  => $this->ubicaciones->provincias(),
                'cantones'    => $parsed['data']['provincia_id'] ? $this->ubicaciones->cantones((int)$parsed['data']['provincia_id']) : [],
                'errors'      => $parsed['errors'],
                'action'      => '/contabilidad/facturacion/guardar',
                'seccion'     => $seccion,
                        'extraStyles'  => [],
            'extraScripts' => [],
        ]);
            return;
        }

        try {
            if ($seccion !== 'contacto') {
                $this->entidades->updateRuc($cooperativaId, $parsed['data']['ruc'] !== '' ? $parsed['data']['ruc'] : null);
            }
            $this->facturacion->save($cooperativaId, $parsed['data']);
        } catch (\Throwable $e) {
            Logger::error($e, 'FacturacionController::save');
            http_response_code(500);
            echo 'No se pudieron guardar los datos de facturación.';
            return;
        }

        $cambios = $this->listarCambios($antes, $parsed['data']);
        if ($cambios) {
            $entidadNombre = $antes['cooperativa'] ?? $this->findCooperativaNombre($cooperativaId);
            $descripcion = ($antes ? 'Actualización' : 'Registro') . ' de datos de facturación';
            if ($antes) {
                $descripcion .= ': ' . implode(', ', $cambios);
            }
            $this->cronograma->registrar([
                'id_cooperativa' => $cooperativaId,
                'tipo' => 'Facturación',
                'descripcion' => trim($descripcion),
                'observaciones' => $entidadNombre !== '' ? 'Entidad: ' . $entidadNombre : '',
                'responsable_id' => $this->currentUserId(),
                'creado_por' => $this->currentUserId(),
            ]);
        }

        redirect('/contabilidad/facturacion?saved=1');
    }

    private function parseInput(array $source, string $seccion = ''): array
    {
        $digits = static function ($value): string {
            $filtered = preg_replace('/\D+/', '', (string)$value);
            return $filtered ?? '';
        };

        $data = [
            'ruc'                   => $digits($source['ruc'] ?? $source['nit'] ?? ''),
            'direccion'             => trim((string)($source['direccion'] ?? '')),
            'provincia'             => trim((string)($source['provincia'] ?? '')),
            'canton'                => trim((string)($source['canton'] ?? '')),
            'provincia_id'          => $source['provincia_id'] !== '' ? (int)$source['provincia_id'] : null,
            'canton_id'             => $source['canton_id'] !== '' ? (int)$source['canton_id'] : null,
            'email1'                => trim((string)($source['email1'] ?? '')),
            'email2'                => trim((string)($source['email2'] ?? '')),
            'email3'                => trim((string)($source['email3'] ?? '')),
            'email4'                => trim((string)($source['email4'] ?? '')),
            'email5'                => trim((string)($source['email5'] ?? '')),
            'tel_fijo1'             => trim((string)($source['tel_fijo1'] ?? '')),
            'tel_fijo2'             => trim((string)($source['tel_fijo2'] ?? '')),
            'tel_fijo3'             => trim((string)($source['tel_fijo3'] ?? '')),
            'tel_cel1'              => trim((string)($source['tel_cel1'] ?? '')),
            'tel_cel2'              => trim((string)($source['tel_cel2'] ?? '')),
            'tel_cel3'              => trim((string)($source['tel_cel3'] ?? '')),
            'contabilidad_nombre'   => trim((string)($source['contabilidad_nombre'] ?? '')),
            'contabilidad_telefono' => trim((string)($source['contabilidad_telefono'] ?? '')),
            'representante_legal_nombre' => trim((string)($source['representante_legal_nombre'] ?? '')),
            'representante_legal_email' => trim((string)($source['representante_legal_email'] ?? '')),
            'representante_legal_telefono' => trim((string)($source['representante_legal_telefono'] ?? '')),
        ];

        $errors = [];

        if ($seccion !== 'contacto') {
            if ($data['ruc'] === '') {
                $errors['ruc'] = 'Ingresa el RUC o la cédula de la entidad.';
            } elseif (strlen($data['ruc']) < 10 || strlen($data['ruc']) > 13) {
                $errors['ruc'] = 'El RUC o la cédula debe tener entre 10 y 13 dígitos.';
            }

            if ($data['direccion'] === '') {
                $errors['direccion'] = 'Ingresa la dirección de facturación.';
            }

            $emailPrincipal = $data['email1'];
            if ($emailPrincipal === '' && $data['email2'] === '' && $data['email3'] === '' && $data['email4'] === '' && $data['email5'] === '') {
                $errors['email1'] = 'Ingresa al menos un correo electrónico corporativo.';
            }

            if ($emailPrincipal !== '' && !filter_var($emailPrincipal, FILTER_VALIDATE_EMAIL)) {
                $errors['email1'] = 'Correo electrónico inválido.';
            }
        }

        if ($seccion !== 'entidad') {
            if ($data['contabilidad_telefono'] !== '' && !preg_match('/^\+?[0-9]{6,15}$/', $data['contabilidad_telefono'])) {
                $errors['contabilidad_telefono'] = 'Número de teléfono inválido.';
            }
            if ($data['representante_legal_email'] !== '' && !filter_var($data['representante_legal_email'], FILTER_VALIDATE_EMAIL)) {
                $errors['representante_legal_email'] = 'Correo electrónico inválido.';
            }
            if ($data['representante_legal_telefono'] !== '' && !preg_match('/^\+?[0-9]{6,15}$/', $data['representante_legal_telefono'])) {
                $errors['representante_legal_telefono'] = 'Número de teléfono inválido.';
            }
        }

        return ['data' => $data, 'errors' => $errors];
    }

    private function findCooperativaNombre(int $id): string
    {
        foreach ($this->entidades->listadoLigero() as $entidad) {
            if ((int)($entidad['id'] ?? 0) === $id) {
                return (string)($entidad['nombre'] ?? '');
            }
        }
        return '';
    }

    private function listarCambios(?array $antes, array $data): array
    {
        $raw = is_array($antes['raw'] ?? null) ? $antes['raw'] : [];
        $map = [
            'ruc' => 'RUC / Cédula',
            'direccion' => 'Dirección',
            'provincia' => 'Provincia',
            'canton' => 'Cantón',
            'provincia_id' => 'Provincia',
            'canton_id' => 'Cantón',
            'email1' => 'Correos',
            'email2' => 'Correos',
            'email3' => 'Correos',
            'email4' => 'Correos',
            'email5' => 'Correos',
            'tel_fijo1' => 'Teléfono fijo',
            'tel_fijo2' => 'Teléfono fijo',
            'tel_fijo3' => 'Teléfono fijo',
            'tel_cel1' => 'Teléfono celular',
            'tel_cel2' => 'Teléfono celular',
            'tel_cel3' => 'Teléfono celular',
            'contabilidad_nombre' => 'Contacto contable',
            'contabilidad_telefono' => 'Teléfono contacto',
            'representante_legal_nombre' => 'Representante legal',
            'representante_legal_email' => 'Representante legal',
            'representante_legal_telefono' => 'Representante legal',
        ];

        $labels = [];
        foreach ($map as $key => $label) {
            $prev = array_key_exists($key, $raw) ? trim((string)$raw[$key]) : '';
            $next = array_key_exists($key, $data) ? trim((string)$data[$key]) : '';
            if ($prev !== $next) {
                $labels[$label] = true;
            }
        }

        return array_keys($labels);
    }

    private function currentUserId(): int
    {
        return isset($_SESSION['auth']['id']) ? (int)$_SESSION['auth']['id'] : 0;
    }

    private function mergeEntidadFacturacion(array $registro, ?array $entidad): array
    {
        if (!$entidad) {
            return $registro;
        }

        if (($registro['cooperativa'] ?? '') === '' && !empty($entidad['nombre'])) {
            $registro['cooperativa'] = $entidad['nombre'];
        }
        if (($registro['ruc'] ?? '') === '' && !empty($entidad['ruc'])) {
            $registro['ruc'] = $entidad['ruc'];
        }

        $direccion = trim((string)($entidad['direccion_facturacion'] ?? ''));
        if ($direccion === '') {
            $calle = trim((string)($entidad['direccion_calle'] ?? ''));
            $inter = trim((string)($entidad['direccion_interseccion'] ?? ''));
            $direccion = trim($calle . ' ' . $inter);
        }
        if (($registro['direccion'] ?? '') === '' && $direccion !== '') {
            $registro['direccion'] = $direccion;
        }

        if (empty($registro['provincia_id']) && !empty($entidad['provincia_id'])) {
            $registro['provincia_id'] = (int)$entidad['provincia_id'];
        }
        if (empty($registro['canton_id']) && !empty($entidad['canton_id'])) {
            $registro['canton_id'] = (int)$entidad['canton_id'];
        }
        if (($registro['provincia'] ?? '') === '' && !empty($entidad['provincia'])) {
            $registro['provincia'] = $entidad['provincia'];
        }
        if (($registro['canton'] ?? '') === '' && !empty($entidad['canton'])) {
            $registro['canton'] = $entidad['canton'];
        }

        if (($registro['email1'] ?? '') === '' && !empty($entidad['email'])) {
            $registro['email1'] = $entidad['email'];
        }

        if (($registro['tel_fijo1'] ?? '') === '' && !empty($entidad['telefono_fijo_1'])) {
            $registro['tel_fijo1'] = $entidad['telefono_fijo_1'];
        }
        if (($registro['tel_cel1'] ?? '') === '' && !empty($entidad['telefono_movil'])) {
            $registro['tel_cel1'] = $entidad['telefono_movil'];
        }
        return $registro;
    }
}
