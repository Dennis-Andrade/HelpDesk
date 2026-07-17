<?php
$role = $_SESSION['auth']['role'] ?? null;
$demoLinksPath = dirname(__DIR__, 2) . '/../config/demo_links.php';
$demoLinks = is_file($demoLinksPath) ? require $demoLinksPath : [];
if (!is_array($demoLinks)) {
    $demoLinks = [];
}

$sistemasItems = [
    ['href' => '/sistemas/dashboard', 'label' => 'Dashboard'],
    ['href' => '/sistemas/tickets', 'label' => 'Tickets de soporte'],
    ['href' => '/sistemas/entidades', 'label' => 'Entidades'],
    ['href' => '/sistemas/inventario', 'label' => 'Actas de entrega'],
    ['href' => '/sistemas/cronograma', 'label' => 'Cronograma de sistemas'],
    ['href' => '/sistemas/documentacion', 'label' => 'Biblioteca técnica'],
];

foreach ($demoLinks as $link) {
    if (!is_array($link)) {
        continue;
    }
    $href = isset($link['href']) ? (string)$link['href'] : '';
    $label = isset($link['label']) ? (string)$link['label'] : '';
    if ($href === '' || $label === '') {
        continue;
    }
    $sistemasItems[] = [
        'href'      => $href,
        'label'     => $label,
        'external'  => true,
        'class'     => 'nav-item--external',
    ];
}

$comercialBaseItems = [
    ['href' => '/comercial/dashboard', 'label' => 'Dashboard'],
    ['href' => '/comercial/alertas', 'label' => 'Notificaciones'],
    ['href' => '/comercial/gestion', 'label' => 'Gestión Comercial'],
    ['href' => '/comercial/gestion/historial-seguimientos', 'label' => 'Historial Seguimientos', 'class' => 'nav-item--submenu'],
    ['href' => '/comercial/entidades', 'label' => 'Entidades'],
    ['href' => '/comercial/prospectos', 'label' => 'Prospectos'],
    ['href' => '/comercial/contratos', 'label' => 'Contratos digitales'],
    ['href' => '/comercial/agenda', 'label' => 'Agenda de Contactos'],
    ['href' => '/comercial/seguimiento', 'label' => 'Cronograma Comercial'],
    ['href' => '/comercial/pendientes', 'label' => 'Agenda Pendientes', 'class' => 'nav-item--submenu'],
    ['href' => '/comercial/gestiones-entidades/tickets', 'label' => 'Gestiones Entidades'],
];

if ($role === 'redes') {
    $comercialBaseItems[] = ['href' => '/comercial/documentacion', 'label' => 'Biblioteca digital'];
}

$menuSections = [
    'comercial' => [
        'title' => 'Comercial',
        'items' => $comercialBaseItems,
    ],
    'cumplimiento' => [
        'title' => 'Cumplimiento',
        'items' => [
            ['href' => '/cumplimiento/dashboard', 'label' => 'Dashboard'],
            ['href' => '/cumplimiento/tickets', 'label' => 'Solicitudes de asistencia'],
            ['href' => '/cumplimiento/entidades', 'label' => 'Entidades'],
            ['href' => '/comercial/agenda', 'label' => 'Contactos'],
            ['href' => '/cumplimiento/documentacion', 'label' => 'Biblioteca digital'],
            ['href' => '/cumplimiento/cronograma', 'label' => 'Cronograma'],
            ['href' => 'http://75.119.156.128:8081/demo', 'label' => 'SISPLA', 'external' => true],
            ['href' => 'https://zoom.us/myhome', 'label' => 'Zoom', 'external' => true],
        ],
    ],
    'contabilidad' => [
        'title' => 'Contabilidad',
        'items' => [
            ['href' => '/contabilidad/dashboard', 'label' => 'Dashboard'],
            ['href' => '/contabilidad/entidades', 'label' => 'Entidades'],
            ['href' => '/contabilidad/contratos', 'label' => 'Contratos digitales'],
            ['href' => '/contabilidad/facturacion', 'label' => 'Datos de facturación'],
            ['href' => '/contabilidad/inventario', 'label' => 'Actas de entrega'],
            ['href' => '/contabilidad/documentacion', 'label' => 'Biblioteca técnica'],
            ['href' => '/contabilidad/seguimiento', 'label' => 'Reporte Actividades'],
            ['href' => '/contabilidad/pendientes', 'label' => 'Agenda Pendientes', 'class' => 'nav-item--submenu'],
            ['href' => '/contabilidad/tickets', 'label' => 'Solicitudes'],
            ['href' => '/contabilidad/switch', 'label' => 'Switch'],
        ],
    ],
    'sistemas' => [
        'title' => 'Sistemas',
        'items' => $sistemasItems,
    ],
    'providencias' => [
        'title' => 'Providencias',
        'items' => [
            ['href' => '/providencias/dashboard', 'label' => 'Dashboard'],
            ['href' => '/providencias/digitadores', 'label' => 'Digitadores'],
            ['href' => '/providencias/entidades', 'label' => 'Entidades'],
            ['href' => '/providencias/tickets', 'label' => 'Tickets'],
            ['href' => '/providencias/seguimiento', 'label' => 'Seguimiento'],
            ['href' => 'http://194.163.161.250/', 'label' => 'Listas de Control', 'external' => true],
        ],
    ],
    'rrhh' => [
        'title' => 'Talento Humano',
        'items' => [
            ['href' => '/rrhh/dashboard', 'label' => 'Dashboard'],
            ['href' => '/rrhh/entidades', 'label' => 'Entidades'],
            ['href' => '/rrhh/empleados', 'label' => 'Empleados'],
            ['href' => '/rrhh/pagos', 'label' => 'Historial de Pagos'],
            ['href' => '/rrhh/capacitaciones', 'label' => 'Capacitaciones'],
            ['href' => '/rrhh/seguimiento', 'label' => 'Seguimiento'],
            ['href' => '/rrhh/tickets', 'label' => 'Solicitudes y Memorandums'],
        ],
    ],
    'redes' => [
        'title' => 'Redes Sociales',
        'items' => [
            ['href' => '/redes/dashboard', 'label' => 'Dashboard'],
            ['href' => '/redes/entidades', 'label' => 'Entidades'],
            ['href' => '/redes/compliance', 'label' => 'Monitoreo PEPs'],
            ['href' => '/redes/llamadas', 'label' => 'Registro de llamadas'],
            ['href' => '/redes/documentacion', 'label' => 'Biblioteca digital'],
            ['href' => '/redes/cronograma', 'label' => 'Cronograma'],
        ],
    ],
    'superusuario' => [
        'title' => 'Superusuario',
        'items' => [
            ['href' => '/superusuario/dashboard', 'label' => 'Usuarios'],
        ],
    ],
    'gerencia' => [
        'title' => 'Gerencia',
        'items' => [
            ['href' => '/gerencia/dashboard', 'label' => 'Dashboard'],
            ['href' => '/gerencia/administracion', 'label' => 'Administracion'],
        ],
    ],
];

$visibilityMap = [
    'comercial'     => ['comercial'],
    'redes'         => ['redes'],
    'contabilidad'  => ['contabilidad'],
    'sistemas'      => ['sistemas'],
    'cumplimiento'  => ['cumplimiento'],
    'providencias'  => ['providencias'],
    'rrhh'          => ['rrhh'],
    'superusuario'  => array_keys($menuSections),
    'gerencia'      => ['gerencia'],
    'administrador' => array_keys($menuSections),
];

$visibleSections = $visibilityMap[$role ?? ''] ?? array_keys($menuSections);
if (empty($visibleSections)) {
    $visibleSections = array_keys($menuSections);
}

$currentPath = $_SERVER['REQUEST_URI'] ?? '';
$currentPath = is_string($currentPath) ? $currentPath : '';
$parsedPath = is_string($currentPath) ? parse_url($currentPath, PHP_URL_PATH) : '';
$pathOnly = is_string($parsedPath) ? $parsedPath : '';
$currentModule = null;
if (strpos($pathOnly, '/contabilidad') === 0) {
    $currentModule = 'contabilidad';
} elseif (strpos($pathOnly, '/comercial') === 0) {
    $currentModule = 'comercial';
} elseif (strpos($pathOnly, '/sistemas') === 0) {
    $currentModule = 'sistemas';
} elseif (strpos($pathOnly, '/cumplimiento') === 0) {
    $currentModule = 'cumplimiento';
} elseif (strpos($pathOnly, '/providencias') === 0) {
    $currentModule = 'providencias';
} elseif (strpos($pathOnly, '/rrhh') === 0) {
    $currentModule = 'rrhh';
} elseif (strpos($pathOnly, '/redes') === 0) {
    $currentModule = 'redes';
} elseif (strpos($pathOnly, '/superusuario') === 0) {
    $currentModule = 'superusuario';
} elseif (strpos($pathOnly, '/gerencia') === 0) {
    $currentModule = 'gerencia';
}

$brandLabel = 'Helpdesk';
if ($currentModule !== null) {
    $brandLabel .= '/' . ucfirst($currentModule);
} else {
    $roleModuleMap = [
        'comercial'    => 'comercial',
        'redes'        => 'redes',
        'contabilidad' => 'contabilidad',
        'sistemas'     => 'sistemas',
        'cumplimiento' => 'cumplimiento',
        'providencias' => 'providencias',
        'rrhh'         => 'rrhh',
    ];
    if (isset($roleModuleMap[$role ?? ''])) {
        $currentModule = $roleModuleMap[$role];
        $brandLabel .= '/' . ucfirst((string)$currentModule);
    }
}
$isSuperusuario = $role === 'superusuario';
$isAdministrador = $role === 'administrador';
$isGerencia = $role === 'gerencia';
$useGroupedNav = $isSuperusuario || $isAdministrador;
?>
<aside class="sidebar">
  <img src="/img/logoblanco.png" alt="Logo">
  <br></br>
  <div class="brand">
    <span><?= htmlspecialchars($brandLabel, ENT_QUOTES, 'UTF-8') ?></span>
  </div>
  <nav>
    <?php foreach ($visibleSections as $sectionKey): ?>
      <?php if (!isset($menuSections[$sectionKey])) { continue; } ?>
      <?php $section = $menuSections[$sectionKey]; ?>
      <?php if ($useGroupedNav): ?>
        <?php
          $sectionId = 'nav-section-' . $sectionKey;
          $isOpen = $currentModule !== null && $sectionKey === $currentModule;
        ?>
        <button class="nav-group nav-group--toggle" type="button" data-nav-toggle="<?= htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8') ?>" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>">
          <?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?>
        </button>
        <div id="<?= htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8') ?>" class="nav-group__items<?= $isOpen ? ' is-open' : '' ?>">
          <?php foreach ($section['items'] as $navItem): ?>
            <?php
              $href = isset($navItem['href']) ? (string)$navItem['href'] : '#';
              $label = isset($navItem['label']) ? (string)$navItem['label'] : '';
              $isExternal = !empty($navItem['external']);
              $linkClass = 'nav-item';
              if (!empty($navItem['class']) && is_string($navItem['class'])) {
                  $linkClass .= ' ' . $navItem['class'];
              }

              $isActive = false;
              if (!$isExternal && $pathOnly !== '' && $href !== '#') {
                  $hrefPath = parse_url($href, PHP_URL_PATH);
                  if ($hrefPath === $pathOnly) {
                      $isActive = true;
                  } elseif ($pathOnly !== '/' && $hrefPath !== '/' && strpos($pathOnly, $hrefPath) === 0) {
                      $pathSegments = explode('/', trim($pathOnly, '/'));
                      $hrefSegments = explode('/', trim($hrefPath, '/'));
                      if (count($hrefSegments) >= 2 && count($pathSegments) >= 2) {
                          if ($pathSegments[0] === $hrefSegments[0] && $pathSegments[1] === $hrefSegments[1]) {
                              $isActive = true;
                          }
                      }
                  }
              }

              if ($isActive) {
                  $linkClass .= ' nav-item--active';
              }

              $extraAttrs = $isExternal ? ' target="_blank" rel="noopener"' : '';
            ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="<?= htmlspecialchars($linkClass, ENT_QUOTES, 'UTF-8') ?>"<?= $extraAttrs ?>>
              <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?><?php if ($isExternal): ?><span class="nav-item__external" aria-hidden="true">&nearr;</span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <?php
          $hideHeading = $currentModule !== null
            && in_array($sectionKey, ['comercial', 'contabilidad'], true)
            && $sectionKey === $currentModule;
        ?>
        <?php if (!$hideHeading): ?>
          <div class="nav-group"><?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php foreach ($section['items'] as $navItem): ?>
          <?php
            $href = isset($navItem['href']) ? (string)$navItem['href'] : '#';
            $label = isset($navItem['label']) ? (string)$navItem['label'] : '';
            $isExternal = !empty($navItem['external']);
            $linkClass = 'nav-item';
            if (!empty($navItem['class']) && is_string($navItem['class'])) {
                $linkClass .= ' ' . $navItem['class'];
            }

            $isActive = false;
            if (!$isExternal && $pathOnly !== '' && $href !== '#') {
                $hrefPath = parse_url($href, PHP_URL_PATH);
                if ($hrefPath === $pathOnly) {
                    $isActive = true;
                } elseif ($pathOnly !== '/' && $hrefPath !== '/' && strpos($pathOnly, $hrefPath) === 0) {
                    $pathSegments = explode('/', trim($pathOnly, '/'));
                    $hrefSegments = explode('/', trim($hrefPath, '/'));
                    if (count($hrefSegments) >= 2 && count($pathSegments) >= 2) {
                        if ($pathSegments[0] === $hrefSegments[0] && $pathSegments[1] === $hrefSegments[1]) {
                            $isActive = true;
                        }
                    }
                }
            }

            if ($isActive) {
                $linkClass .= ' nav-item--active';
            }

            $extraAttrs = $isExternal ? ' target="_blank" rel="noopener"' : '';
          ?>
          <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="<?= htmlspecialchars($linkClass, ENT_QUOTES, 'UTF-8') ?>"<?= $extraAttrs ?>>
            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?><?php if ($isExternal): ?><span class="nav-item__external" aria-hidden="true">&nearr;</span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endforeach; ?>

    <div class="nav-group">Sesión</div>
    <?php if (!empty($_SESSION['auth'])): ?>
      <div class="btnlogout">
        <a href="/logout" class="nav-item">Salir</a>
      </div>
    <?php else: ?>
      <a href="/login" class="nav-item">Ingresar</a>
    <?php endif; ?>
  </nav>
</aside>
