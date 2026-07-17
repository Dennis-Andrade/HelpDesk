<?php
declare(strict_types=1);

namespace App\Repositories\Gerencia;

use App\Repositories\BaseRepository;
use PDO;
use RuntimeException;

final class TicketsRepository extends BaseRepository
{
    private function departamentos(): array
    {
        return [
            ['key' => 'comercial', 'label' => 'Comercial', 'table' => 'public.comercial_tickets', 'route' => '/comercial/gestion/ver'],
            ['key' => 'contabilidad', 'label' => 'Contabilidad', 'table' => 'public.contabilidad_tickets', 'route' => '/contabilidad/tickets/ver'],
            ['key' => 'cumplimiento', 'label' => 'Cumplimiento', 'table' => 'public.cumplimiento_tickets', 'route' => '/cumplimiento/tickets/ver'],
            ['key' => 'providencias', 'label' => 'Providencias', 'table' => 'public.providencias_tickets', 'route' => '/providencias/tickets/ver'],
            ['key' => 'rrhh', 'label' => 'Talento Humano', 'table' => 'public.rrhh_tickets', 'route' => '/rrhh/tickets/ver'],
            ['key' => 'redes', 'label' => 'Redes Sociales', 'table' => 'public.redes_tickets', 'route' => '/redes/tickets/ver'],
            ['key' => 'sistemas', 'label' => 'Sistemas', 'table' => 'public.sistemas_tickets', 'route' => '/sistemas/tickets/ver'],
        ];
    }

    public function listadoDepartamentos(): array
    {
        $items = [];
        foreach ($this->departamentos() as $depto) {
            $items[] = [
                'key' => $depto['key'],
                'label' => $depto['label'],
            ];
        }
        return $items;
    }

    public function buscar(array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(60, $perPage));
        $offset = ($page - 1) * $perPage;

        $departamento = isset($filters['departamento']) ? trim((string)$filters['departamento']) : '';
        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';

        $unions = [];
        foreach ($this->departamentos() as $depto) {
            if ($departamento !== '' && $departamento !== $depto['key']) {
                continue;
            }
            $unions[] = 'SELECT '
                . $this->quote($depto['key']) . ' AS departamento_key,'
                . $this->quote($depto['label']) . ' AS departamento_nombre,'
                . ' t.id, t.codigo, t.asunto, t.estado, t.prioridad, t.fecha_apertura, t.id_cooperativa,'
                . ' coop.nombre AS cooperativa,'
                . ' t.responsable_id, resp.nombre_completo AS responsable_nombre'
                . ' FROM ' . $depto['table'] . ' t'
                . ' INNER JOIN public.cooperativas coop ON coop.id_cooperativa = t.id_cooperativa'
                . ' LEFT JOIN public.usuarios resp ON resp.id_usuario = t.responsable_id';
        }

        if (!$unions) {
            return [
                'items' => [],
                'total' => 0,
                'page' => $page,
                'perPage' => $perPage,
            ];
        }

        $baseSql = '(' . implode(' UNION ALL ', $unions) . ') AS tickets';
        $bindings = [];
        $where = [];

        if ($q !== '') {
            $where[] = '(tickets.codigo ILIKE :q OR tickets.asunto ILIKE :q OR tickets.cooperativa ILIKE :q)';
            $bindings[':q'] = ['%' . $q . '%', PDO::PARAM_STR];
        }

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $countSql = 'SELECT COUNT(*) AS total FROM ' . $baseSql . $whereSql;
        try {
            $row = $this->db->fetch($countSql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudieron contar los tickets.', 0, $e);
        }

        $total = $row ? (int)$row['total'] : 0;
        if ($total === 0) {
            return [
                'items' => [],
                'total' => 0,
                'page' => $page,
                'perPage' => $perPage,
            ];
        }

        $bindings[':limit'] = [$perPage, PDO::PARAM_INT];
        $bindings[':offset'] = [$offset, PDO::PARAM_INT];

        $sql = 'SELECT * FROM ' . $baseSql . $whereSql
            . ' ORDER BY fecha_apertura DESC, id DESC'
            . ' LIMIT :limit OFFSET :offset';

        try {
            $rows = $this->db->fetchAll($sql, $bindings);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudieron obtener los tickets.', 0, $e);
        }

        $routes = $this->routesMap();
        $items = [];
        foreach ($rows as $row) {
            $key = isset($row['departamento_key']) ? (string)$row['departamento_key'] : '';
            $route = isset($routes[$key]) ? $routes[$key] : '';
            $row['ticket_url'] = $route !== '' && isset($row['id']) ? $route . '?id=' . (int)$row['id'] : '';
            $items[] = $row;
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }

    public function resumen(): array
    {
        $unions = [];
        foreach ($this->departamentos() as $depto) {
            $unions[] = 'SELECT '
                . $this->quote($depto['key']) . ' AS departamento_key,'
                . $this->quote($depto['label']) . ' AS departamento_nombre'
                . ' FROM ' . $depto['table'];
        }

        if (!$unions) {
            return [];
        }

        $sql = 'SELECT departamento_key, departamento_nombre, COUNT(*) AS total'
            . ' FROM (' . implode(' UNION ALL ', $unions) . ') AS tickets'
            . ' GROUP BY departamento_key, departamento_nombre'
            . ' ORDER BY departamento_nombre ASC';

        try {
            $rows = $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el resumen de tickets.', 0, $e);
        }

        $items = [];
        foreach ($rows as $row) {
            if (!isset($row['departamento_key'], $row['departamento_nombre'])) {
                continue;
            }
            $items[] = [
                'key' => (string)$row['departamento_key'],
                'label' => (string)$row['departamento_nombre'],
                'total' => isset($row['total']) ? (int)$row['total'] : 0,
            ];
        }
        return $items;
    }

    public function buscarTicket(string $departamentoKey, int $ticketId): ?array
    {
        if ($ticketId <= 0) {
            return null;
        }
        $map = [];
        foreach ($this->departamentos() as $depto) {
            $map[$depto['key']] = $depto;
        }
        if (!isset($map[$departamentoKey])) {
            return null;
        }
        $depto = $map[$departamentoKey];
        $sql = 'SELECT t.id, t.codigo, t.asunto, t.responsable_id, t.id_cooperativa, resp.nombre_completo AS responsable_nombre'
            . ' FROM ' . $depto['table'] . ' t'
            . ' LEFT JOIN public.usuarios resp ON resp.id_usuario = t.responsable_id'
            . ' WHERE t.id = :id LIMIT 1';

        try {
            $row = $this->db->fetch($sql, [':id' => [$ticketId, PDO::PARAM_INT]]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo obtener el ticket.', 0, $e);
        }

        if (!$row) {
            return null;
        }

        $row['departamento_key'] = $depto['key'];
        $row['departamento_nombre'] = $depto['label'];
        $row['ticket_url'] = $depto['route'] . '?id=' . (int)$ticketId;
        return $row;
    }

    private function routesMap(): array
    {
        $map = [];
        foreach ($this->departamentos() as $depto) {
            $map[$depto['key']] = $depto['route'];
        }
        return $map;
    }

    private function quote(string $value): string
    {
        return $this->db->getPdo()->quote($value);
    }
}
