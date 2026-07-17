<?php
declare(strict_types=1);
namespace App\Services\Contabilidad;
use App\Repositories\Shared\ContactosEntidadRepository;
use App\Services\Shared\ContactosEntidadService;
final class AgendaService
{
    private ContactosEntidadRepository $repository;
    private ContactosEntidadService $contactos;
    public function __construct(?ContactosEntidadRepository $repository = null, ?ContactosEntidadService $contactos = null)
    {
        $this->repository = $repository ?? new ContactosEntidadRepository();
        $this->contactos = $contactos ?? new ContactosEntidadService();
    }
    public function listado(array $filters): array
    {
        $term = trim((string)($filters['q'] ?? ''));
        $tipo = $this->normalizarTipo($filters['tipo'] ?? $filters['tipo_entidad'] ?? null);
        $page = isset($filters['page']) ? (int)$filters['page'] : 1;
        $perPage = isset($filters['perPage']) ? (int)$filters['perPage'] : 30;
        return $this->repository->listarAgenda('contabilidad', $term, $tipo, $page, $perPage);
    }
    public function datosParaExportar(array $filters): array
    {
        $term = trim((string)($filters['q'] ?? ''));
        $tipo = $this->normalizarTipo($filters['tipo'] ?? $filters['tipo_entidad'] ?? null);
        $result = $this->repository->listarAgenda('contabilidad', $term, $tipo, 1, 5000);
        return $this->flattenAgenda($result['items'] ?? []);
    }
    public function sugerencias(string $term): array
    {
        $term = trim($term);
        if ($term === '' || mb_strlen($term) < 2) {
            return [];
        }
        $result = $this->repository->listarAgenda('contabilidad', $term, null, 1, 10);
        $items = $result['items'] ?? [];
        $suggestions = [];
        foreach ($items as $item) {
            $nombre = (string)($item['nombre'] ?? '');
            $tipo = (string)($item['tipo_entidad'] ?? '');
            $label = $nombre !== '' ? $nombre : 'Agenda';
            if ($tipo !== '') {
                $label .= ' · ' . ucfirst($tipo);
            }
            $suggestions[] = [
                'term' => $nombre !== '' ? $nombre : $label,
                'label' => $label,
            ];
        }
        return $suggestions;
    }
    public function guardar(array $input, ?int $userId): array
    {
        $errors = [];
        $tipo = $this->normalizarTipo($input['tipo_entidad'] ?? null);
        if ($tipo === null) {
            $errors['tipo_entidad'] = 'Selecciona una entidad válida.';
        }
        $entidadId = isset($input['entidad_id']) ? (int)$input['entidad_id'] : 0;
        if ($entidadId <= 0) {
            $errors['entidad_id'] = 'Selecciona una entidad válida.';
        }
        $rol = trim((string)($input['rol'] ?? ''));
        $rolesValidos = ['representante_legal', 'oficial_cumplimiento', 'sistemas'];
        if (!in_array($rol, $rolesValidos, true)) {
            $errors['rol'] = 'Selecciona un rol válido.';
        }
        $nombre = trim((string)($input['nombre'] ?? ''));
        if ($nombre === '') {
            $errors['nombre'] = 'El nombre es obligatorio.';
        }
        $telefono = trim((string)($input['telefono'] ?? ''));
        if ($telefono !== '') {
            $telefono = preg_replace('/\D+/', '', $telefono) ?? '';
            if ($telefono === '' || strlen($telefono) < 7 || strlen($telefono) > 13) {
                $errors['telefono'] = 'El teléfono debe tener entre 7 y 13 dígitos.';
            }
        }
        $correo = trim((string)($input['correo'] ?? ''));
        if ($correo !== '' && filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            $errors['correo'] = 'Ingresa un correo válido.';
        }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors, 'data' => $input];
        }
        $payload = [
            'nombre' => $nombre,
            'telefono' => $telefono !== '' ? $telefono : null,
            'correo' => $correo !== '' ? $correo : null,
            'cargo' => $input['cargo'] ?? null,
            'whatsapp' => $input['whatsapp'] ?? null,
            'notas' => $input['notas'] ?? null,
        ];
        $id = $this->contactos->guardar('contabilidad', $tipo, $entidadId, $rol, $payload, $userId);
        return ['ok' => true, 'errors' => [], 'id' => $id];
    }
    public function cambiarEstado(int $id, string $estado): array
    {
        $estado = strtolower(trim($estado));
        if ($estado !== 'activo' && $estado !== 'inactivo') {
            return ['ok' => false, 'errors' => ['estado' => 'Estado inválido']];
        }
        $activo = $estado === 'activo';
        $this->repository->cambiarEstado($id, $activo);
        return ['ok' => true, 'errors' => []];
    }
    public function eliminar(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $this->repository->cambiarEstado($id, false);
        return true;
    }
    private function normalizarTipo($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        if ($value === 'cooperativa') {
            return 'entidad';
        }
        $map = [
            'entidad' => 'entidad',
            'prospecto' => 'prospecto',
        ];
        return $map[$value] ?? null;
    }
    private function flattenAgenda(array $items): array
    {
        $rows = [];
        foreach ($items as $item) {
            $entidad = (string)($item['nombre'] ?? '');
            $tipo = (string)($item['tipo_entidad'] ?? '');
            $roles = [
                'Representante legal' => $item['representante_legal'] ?? [],
                'Oficial de cumplimiento' => $item['oficial_cumplimiento'] ?? [],
                'Sistemas' => $item['sistemas'] ?? [],
            ];
            foreach ($roles as $rolNombre => $contacto) {
                $nombre = isset($contacto['nombre']) ? trim((string)$contacto['nombre']) : '';
                if ($nombre === '') {
                    continue;
                }
                $rows[] = [
                    'id' => isset($contacto['id']) ? (int)$contacto['id'] : ($item['entidad_id'] ?? null),
                    'nombre' => $nombre,
                    'entidad' => $entidad,
                    'rol' => $rolNombre,
                    'telefono' => (string)($contacto['telefono'] ?? ''),
                    'correo' => (string)($contacto['correo'] ?? ''),
                    'whatsapp' => (string)($contacto['whatsapp'] ?? ''),
                    'cargo' => (string)($contacto['cargo'] ?? ''),
                    'tipo' => $tipo,
                ];
            }
        }
        return $rows;
    }
}
