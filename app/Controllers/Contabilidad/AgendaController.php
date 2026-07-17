<?php
declare(strict_types=1);
namespace App\Controllers\Contabilidad;
use App\Services\Contabilidad\AgendaService;
use function redirect;
use function view;
final class AgendaController
{
    private AgendaService $service;
    public function __construct(?AgendaService $service = null)
    {
        $this->service = $service ?? new AgendaService();
    }
    public function index(): void
    {
        $page = (int)($_GET['page'] ?? 1);
        $page = $page > 0 ? $page : 1;
        $perPage = 6;
        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'tipo' => trim((string)($_GET['tipo'] ?? '')),
            'page' => $page,
            'perPage' => $perPage,
        ];
        $result = $this->service->listado($filters);
        $items = $result['items'] ?? [];
        $total = (int)($result['total'] ?? 0);
        $notice = $this->pullFlash('notice');
        $errorNotice = $this->pullFlash('error');
        $formErrors = $this->pullFlashData('errors');
        $formOld = $this->pullFlashData('old');
        view('contabilidad/agenda/index', [
            'layout'        => 'layout_with_topbar',
            'title'         => 'Agenda de contactos',
            'filters'       => $filters,
            'items'         => $items,
            'total'         => $total,
            'page'          => $page,
            'perPage'       => $perPage,
            'notice'        => $notice,
            'errorNotice'   => $errorNotice,
            'formErrors'    => $formErrors,
            'formOld'       => $formOld,
            'extraStyles'   => [],
            'extraScripts'  => [],
        ]);
    }
    public function store(): void
    {
        $result = $this->service->guardar($_POST, $this->currentUserId());
        if (!$result['ok']) {
            $this->flashData('errors', $result['errors']);
            $this->flashData('old', $result['data']);
            $this->flash('error', 'Revisa los campos del formulario.');
            redirect('/contabilidad/agenda');
            return;
        }
        $this->flash('notice', 'Contacto actualizado correctamente.');
        redirect('/contabilidad/agenda');
    }
    public function changeStatus(int $id): void
    {
        $estado = (string)($_POST['estado'] ?? '');
        $result = $this->service->cambiarEstado($id, $estado);
        if ($result['ok']) {
            $this->flash('notice', 'Estado actualizado correctamente.');
        } else {
            $this->flash('error', $this->erroresComoTexto($result['errors']));
        }
        redirect('/contabilidad/agenda');
    }
    public function delete(int $id): void
    {
        if ($this->service->eliminar($id)) {
            $this->flash('notice', 'Contacto desactivado correctamente.');
        } else {
            $this->flash('error', 'No se pudo desactivar el contacto.');
        }
        redirect('/contabilidad/agenda');
    }
    public function export(): void
    {
        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'tipo' => trim((string)($_GET['tipo'] ?? '')),
        ];
        $rows = $this->service->datosParaExportar($filters);
        $format = strtolower((string)($_GET['format'] ?? 'vcf'));
        if ($format === 'xlsx') {
            $filename = 'agenda-contabilidad-' . date('Ymd') . '.xlsx';
            $headers = ['Nombre', 'Entidad', 'Rol', 'Teléfono', 'Correo', 'WhatsApp', 'Cargo', 'Tipo'];
            $data = [];
            foreach ($rows as $row) {
                $data[] = [
                    (string)($row['nombre'] ?? ''),
                    (string)($row['entidad'] ?? ''),
                    (string)($row['rol'] ?? ''),
                    (string)($row['telefono'] ?? ''),
                    (string)($row['correo'] ?? ''),
                    (string)($row['whatsapp'] ?? ''),
                    (string)($row['cargo'] ?? ''),
                    (string)($row['tipo'] ?? ''),
                ];
            }
            require_once __DIR__ . '/../../../app/Support/Export/SimpleTableXlsxBuilder.php';
            $xlsx = \App\Support\Export\SimpleTableXlsxBuilder::build(
                $headers,
                $data,
                'Agenda de Contactos Contabilidad',
                'Generado el'
            );
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($xlsx));
            header('Pragma: no-cache');
            header('Expires: 0');
            echo $xlsx;
            return;
        }
        if ($format === 'csv') {
            $filename = 'agenda-contabilidad-' . date('Ymd') . '.csv';
            $csv = $this->construirCsv($rows);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
            echo "\xEF\xBB\xBF";
            echo $csv;
            return;
        }
        $vcf = $this->construirVcf($rows);
        $filename = 'agenda-contabilidad-' . date('Ymd') . '.vcf';
        header('Content-Type: text/vcard; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($vcf));
        echo $vcf;
    }
    public function suggest(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $term = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        if ($term === '' || mb_strlen($term) < 2) {
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }
        $items = $this->service->sugerencias($term);
        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    }
    private function construirVcf(array $rows): string
    {
        $out = '';
        $rev = gmdate('Ymd\THis\Z');
        foreach ($rows as $row) {
            $nombre = (string)($row['nombre'] ?? '');
            $fn = $nombre !== '' ? $nombre : 'Contacto Agenda';
            [$family, $given, $add, $pref, $suf] = $this->vcfNameParts($nombre);
            $org = $row['entidad'] ?? '';
            $cargo = $row['cargo'] ?? '';
            $titulo = $row['rol'] ?? '';
            $nota = $row['tipo'] ?? '';
            $telefono = $row['telefono'] ?? '';
            $correo = $row['correo'] ?? '';
            $lineas = [
                'BEGIN:VCARD',
                'VERSION:3.0',
                'FN:' . $this->vcfEscape($fn),
                'N:' . $family . ';' . $given . ';' . $add . ';' . $pref . ';' . $suf,
            ];
            if ($org !== '') {
                $lineas[] = 'ORG:' . $this->vcfEscape($org);
            }
            if ($cargo !== '') {
                $lineas[] = 'ROLE:' . $this->vcfEscape($cargo);
            }
            if ($titulo !== '') {
                $lineas[] = 'TITLE:' . $this->vcfEscape($titulo);
            }
            if ($correo !== '') {
                $lineas[] = 'EMAIL;TYPE=WORK:' . $this->vcfEscape($correo);
            }
            if ($telefono !== '') {
                $lineas[] = 'TEL;TYPE=WORK,VOICE:' . $this->vcfEscape($telefono);
            }
            if ($nota !== '') {
                $lineas[] = 'NOTE:' . $this->vcfEscape($nota);
            }
            $lineas[] = 'CATEGORIES:Agenda HelpDesk,Contabilidad';
            $lineas[] = 'UID:agenda-contab-' . ($row['id'] ?? uniqid('', true)) . '@helpdesk';
            $lineas[] = 'REV:' . $rev;
            $lineas[] = 'END:VCARD';
            $out .= implode("\r\n", $lineas) . "\r\n";
        }
        return $out;
    }
    private function construirCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'w+');
        if ($handle === false) {
            return '';
        }
        fputcsv($handle, ['Nombre', 'Entidad', 'Rol', 'Teléfono', 'Correo', 'WhatsApp', 'Cargo', 'Tipo']);
        foreach ($rows as $row) {
            fputcsv($handle, [
                $row['nombre'] ?? '',
                $row['entidad'] ?? '',
                $row['rol'] ?? '',
                $row['telefono'] ?? '',
                $row['correo'] ?? '',
                $row['whatsapp'] ?? '',
                $row['cargo'] ?? '',
                $row['tipo'] ?? '',
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);
        return $csv;
    }
    private function vcfEscape(string $value): string
    {
        return str_replace(
            ["\\", ";", ",", "\r\n", "\n", "\r"],
            ["\\\\", "\\;", "\\,", "\\n", "\\n", ''],
            $value
        );
    }
    private function vcfNameParts(string $full): array
    {
        $full = trim(preg_replace('/\s+/', ' ', $full) ?? '');
        if ($full === '') {
            return ['', '', '', '', ''];
        }
        $parts = explode(' ', $full);
        $family = array_pop($parts) ?? '';
        $given = trim(implode(' ', $parts));
        return [
            $this->vcfEscape($family),
            $this->vcfEscape($given),
            '',
            '',
            '',
        ];
    }
    private function currentUserId(): ?int
    {
        if (!isset($_SESSION['auth']['id'])) {
            return null;
        }
        return (int)$_SESSION['auth']['id'];
    }
    private function flash(string $key, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['contab_agenda_flash_' . $key] = $message;
    }
    private function pullFlash(string $key): ?string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $fullKey = 'contab_agenda_flash_' . $key;
        if (!isset($_SESSION[$fullKey])) {
            return null;
        }
        $value = $_SESSION[$fullKey];
        unset($_SESSION[$fullKey]);
        return is_string($value) ? $value : null;
    }
    private function flashData(string $key, array $value): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['contab_agenda_flash_data_' . $key] = $value;
    }
    private function pullFlashData(string $key): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $fullKey = 'contab_agenda_flash_data_' . $key;
        if (!isset($_SESSION[$fullKey])) {
            return [];
        }
        $value = $_SESSION[$fullKey];
        unset($_SESSION[$fullKey]);
        return is_array($value) ? $value : [];
    }
    private function erroresComoTexto(array $errors): string
    {
        if (!$errors) {
            return 'No se pudo completar la operación.';
        }
        $partes = [];
        foreach ($errors as $campo => $mensaje) {
            if (!is_string($mensaje)) {
                continue;
            }
            $partes[] = ucfirst(str_replace('_', ' ', (string)$campo)) . ': ' . $mensaje;
        }
        return implode('. ', $partes);
    }
}
