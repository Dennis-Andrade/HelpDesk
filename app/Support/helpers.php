<?php
declare(strict_types=1);

if (!function_exists('view')) {
    function view(string $tpl, array $data = []): void {
        extract($data);
        $appDir  = dirname(__DIR__);
        $file    = $appDir . '/Views/' . $tpl . '.php';
        $layout  = isset($data['layout']) ? (string)$data['layout'] : 'layout';
        $layoutF = $appDir . '/Views/layouts/' . $layout . '.php';

        if (!is_file($file))   { http_response_code(500); echo "Vista no encontrada: {$tpl}"; return; }
        if (!is_file($layoutF)){ http_response_code(500); echo "Layout no encontrado: {$layout}"; return; }

        $___viewFile = $file;
        include $layoutF;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $to): void {
        header('Location: ' . $to, true, 302);
        exit;
    }
}
if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
        if (empty($_SESSION['_csrf'])) { $_SESSION['_csrf'] = bin2hex(random_bytes(16)); }
        return $_SESSION['_csrf'];
    }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): void {
        echo '<input type="hidden" name="_csrf" value="'.htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8').'">';
    }
}
if (!function_exists('csrf_verify')) {
    function csrf_verify(?string $token): bool {
        if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
        return isset($_SESSION['_csrf']) && is_string($token) && hash_equals($_SESSION['_csrf'], $token);
    }
}

if (!function_exists('ticket_view_slug')) {
    function ticket_view_slug(string $value): string
    {
        $normalized = mb_strtolower(trim($value), 'UTF-8');
        $normalized = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ñ'],
            ['a',  'e',  'i',  'o',  'u',  'n'],
            $normalized
        );
        $normalized = preg_replace('/[^a-z0-9]+/u', '-', $normalized);
        if ($normalized === null) {
            $normalized = '';
        }
        return trim($normalized, '-');
    }
}

if (!function_exists('ticket_view_status_class')) {
    function ticket_view_status_class(string $estado): string
    {
        $slug = ticket_view_slug($estado);
        return 'ticket-card__status--' . ($slug !== '' ? $slug : 'sin-valor');
    }
}

if (!function_exists('ticket_view_priority_class')) {
    function ticket_view_priority_class(string $prioridad): string
    {
        $slug = ticket_view_slug($prioridad);
        return 'ticket-card__priority--' . ($slug !== '' ? $slug : 'sin-valor');
    }
}

if (!function_exists('comercial_prioridad_label')) {
    function comercial_prioridad_label(string $prioridad): string
    {
        $map = [
            'Bajo' => 'Operativa',
            'Medio' => 'Media',
            'Alto' => 'Prioritaria',
            'Crítico' => 'Estratégica',
        ];
        return $map[$prioridad] ?? $prioridad;
    }
}

if (!function_exists('comercial_estado_label')) {
    function comercial_estado_label(string $estado): string
    {
        $map = [
            'Nuevo' => 'Registrado',
            'En progreso' => 'En ejecución',
            'Cerrado' => 'Finalizado',
        ];
        return $map[$estado] ?? $estado;
    }
}

if (!function_exists('ticket_view_format_datetime')) {
    function ticket_view_format_datetime(?string $value, string $format = 'd/m/Y H:i'): string
    {
        if ($value === null || trim($value) === '') {
            return '';
        }
        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return trim((string)$value);
        }
        return format_fecha_espanol($timestamp, $format);
    }
}

if (!function_exists('format_fecha_espanol')) {
    function format_fecha_espanol($timestamp, string $format = 'd/m/Y H:i'): string
    {
        if (!is_int($timestamp)) {
            $timestamp = strtotime((string)$timestamp);
            if ($timestamp === false) {
                return '';
            }
        }

        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
        ];

        $diasSemana = [
            0 => 'domingo', 1 => 'lunes', 2 => 'martes', 3 => 'miércoles',
            4 => 'jueves', 5 => 'viernes', 6 => 'sábado'
        ];

        $resultado = date($format, $timestamp);

        $mes = (int)date('n', $timestamp);
        $diaSemana = (int)date('w', $timestamp);

        $resultado = str_replace(
            ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'],
            $resultado
        );

        $resultado = str_replace(
            ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
            ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'],
            $resultado
        );

        return $resultado;
    }
}

if (!function_exists('get_server_datetime')) {
    function get_server_datetime(string $format = 'Y-m-d\TH:i'): string
    {
        return date($format);
    }
}

if (!function_exists('get_server_date')) {
    function get_server_date(string $format = 'Y-m-d'): string
    {
        return date($format);
    }
}

if (!function_exists('ticket_view_summary')) {
    function ticket_view_summary(?string $value, int $length = 160): string
    {
        if ($value === null) {
            return '';
        }
        $clean = trim($value);
        if ($clean === '') {
            return '';
        }
        $length = max(1, $length);
        if (mb_strlen($clean, 'UTF-8') <= $length) {
            return $clean;
        }
        return mb_substr($clean, 0, $length - 1, 'UTF-8') . '…';
    }
}

if (!function_exists('ent_render_pagination')) {
    function ent_render_pagination(array $config): void
    {
        $page  = isset($config['page']) ? (int)$config['page'] : 1;
        $pages = isset($config['pages']) ? (int)$config['pages'] : 1;
        $page  = max(1, $page);
        $pages = max(1, $pages);

        $prevDisabled = $page <= 1;
        $nextDisabled = $page >= $pages;

        $prevUrl   = (string)($config['prev_url'] ?? '#');
        $nextUrl   = (string)($config['next_url'] ?? '#');
        $className = trim((string)($config['class'] ?? 'pagination'));
        $ariaLabel = (string)($config['aria_label'] ?? 'Paginación');
        $prevLabel = (string)($config['prev_label'] ?? 'Anterior');
        $nextLabel = (string)($config['next_label'] ?? 'Siguiente');
        $infoLabel = (string)($config['info_label'] ?? ('Página ' . $page . ' de ' . $pages));
        $relPrev   = array_key_exists('rel_prev', $config) ? ($config['rel_prev'] === null ? null : (string)$config['rel_prev']) : 'prev';
        $relNext   = array_key_exists('rel_next', $config) ? ($config['rel_next'] === null ? null : (string)$config['rel_next']) : 'next';

        echo '<nav class="' . htmlspecialchars($className, ENT_QUOTES, 'UTF-8') . '" aria-label="' . htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8') . '">';
        if ($prevDisabled) {
            echo '<span class="disabled" aria-disabled="true">&laquo; ' . htmlspecialchars($prevLabel, ENT_QUOTES, 'UTF-8') . '</span>';
        } else {
            echo '<a href="' . htmlspecialchars($prevUrl, ENT_QUOTES, 'UTF-8') . '"';
            if ($relPrev !== null && $relPrev !== '') {
                echo ' rel="' . htmlspecialchars($relPrev, ENT_QUOTES, 'UTF-8') . '"';
            }
            echo '>&laquo; ' . htmlspecialchars($prevLabel, ENT_QUOTES, 'UTF-8') . '</a>';
        }

        echo '<span aria-live="polite">' . htmlspecialchars($infoLabel, ENT_QUOTES, 'UTF-8') . '</span>';

        if ($nextDisabled) {
            echo '<span class="disabled" aria-disabled="true">' . htmlspecialchars($nextLabel, ENT_QUOTES, 'UTF-8') . ' &raquo;</span>';
        } else {
            echo '<a href="' . htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') . '"';
            if ($relNext !== null && $relNext !== '') {
                echo ' rel="' . htmlspecialchars($relNext, ENT_QUOTES, 'UTF-8') . '"';
            }
            echo '>' . htmlspecialchars($nextLabel, ENT_QUOTES, 'UTF-8') . ' &raquo;</a>';
        }
        echo '</nav>';
    }
}
