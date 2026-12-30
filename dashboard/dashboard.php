<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
include("../config/conexion.php");

// Función auxiliar segura con sentencias preparadas
function ejecutarConsulta($conn, $sql, $types = "", $params = []) {
    $stmt = $conn->prepare($sql);
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}

// Vista activa validada por lista blanca
$vistasPermitidas = ['resumen', 'graficas', 'tramites', 'comentarios'];
$vistaActiva = $_GET['vista'] ?? 'resumen';
if (!in_array($vistaActiva, $vistasPermitidas, true)) {
    $vistaActiva = 'resumen';
}

// Validación estricta de filtros
$regexFecha = "/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/";
$fechaInicio = $_GET['fecha_inicio'] ?? '';
$fechaFin = $_GET['fecha_fin'] ?? '';
$tramiteFiltro = trim($_GET['tramite'] ?? '');

$condiciones = [];
$params = [];
$types = "";

if (preg_match($regexFecha, $fechaInicio) && preg_match($regexFecha, $fechaFin)) {
    $condiciones[] = "DATE(fecha_registro) BETWEEN ? AND ?";
    $params[] = $fechaInicio;
    $params[] = $fechaFin;
    $types .= "ss";
} else {
    $fechaInicio = '';
    $fechaFin = '';
}

if ($tramiteFiltro !== '') {
    $condiciones[] = "tramite = ?";
    $params[] = $tramiteFiltro;
    $types .= "s";
}

$where = count($condiciones) > 0 ? " WHERE " . implode(" AND ", $condiciones) : "";

// Lista de trámites disponibles para el filtro
$resListaTramites = $conn->query("SELECT DISTINCT tramite FROM encuestas ORDER BY tramite ASC");
$listaTramitesSelect = [];
while ($row = $resListaTramites->fetch_assoc()) {
    $listaTramitesSelect[] = $row['tramite'];
}

// 1. KPIs Generales
$sqlKpi = "SELECT COUNT(*) AS total, AVG(isc) AS promedio, MAX(isc) AS mejor, MIN(isc) AS peor FROM encuestas $where";
$datos = ejecutarConsulta($conn, $sqlKpi, $types, $params)->fetch_assoc();

$totalEncuestas = (int)($datos['total'] ?? 0);
$iscPromedio    = round((float)($datos['promedio'] ?? 0), 2);
$mejorIsc       = round((float)($datos['mejor'] ?? 0), 2);
$peorIsc        = round((float)($datos['peor'] ?? 0), 2);
$porcentaje     = $totalEncuestas > 0 ? round(($iscPromedio / 5) * 100, 1) : 0;

// 2. Promedio por los 5 criterios
$sqlPromedios = "SELECT
    AVG(oportunidad) AS oportunidad,
    AVG(claridad) AS claridad,
    AVG(accesibilidad) AS accesibilidad,
    AVG(efectividad) AS efectividad,
    AVG(confianza) AS confianza
    FROM encuestas $where";
$promedios = ejecutarConsulta($conn, $sqlPromedios, $types, $params)->fetch_assoc();

$atributos = [
    'Oportunidad'   => round((float)($promedios['oportunidad'] ?? 0), 2),
    'Claridad'      => round((float)($promedios['claridad'] ?? 0), 2),
    'Accesibilidad' => round((float)($promedios['accesibilidad'] ?? 0), 2),
    'Efectividad'   => round((float)($promedios['efectividad'] ?? 0), 2),
    'Confianza'     => round((float)($promedios['confianza'] ?? 0), 2),
];

$mejorAtributo = null;
$peorAtributo = null;
if ($totalEncuestas > 0) {
    $atributosOrdenados = $atributos;
    arsort($atributosOrdenados);
    $mejorAtributo = [array_key_first($atributosOrdenados), reset($atributosOrdenados)];
    asort($atributosOrdenados);
    $peorAtributo = [array_key_first($atributosOrdenados), reset($atributosOrdenados)];
}

// 3. Evolución temporal (últimos 15 días con registros)
$sqlTendencia = "SELECT fecha, promedio, total FROM (
    SELECT DATE(fecha_registro) AS fecha, ROUND(AVG(isc), 2) AS promedio, COUNT(*) AS total
    FROM encuestas $where
    GROUP BY DATE(fecha_registro)
    ORDER BY fecha DESC
    LIMIT 15
) AS sub ORDER BY fecha ASC";
$resTendencia = ejecutarConsulta($conn, $sqlTendencia, $types, $params);

$fechasTrend = [];
$valoresTrend = [];
while ($row = $resTendencia->fetch_assoc()) {
    $fechasTrend[] = date('d/m', strtotime($row['fecha']));
    $valoresTrend[] = (float)$row['promedio'];
}

// 4. Desempeño por trámite + detección de alertas (< 3.5)
$sqlTramites = "SELECT tramite, COUNT(*) AS cantidad, ROUND(AVG(isc), 2) AS promedio,
                ROUND(AVG(oportunidad), 2) AS oportunidad,
                ROUND(AVG(efectividad), 2) AS efectividad
                FROM encuestas $where
                GROUP BY tramite
                ORDER BY promedio ASC";
$resTramites = ejecutarConsulta($conn, $sqlTramites, $types, $params);

$tramitesData = [];
$tramitesCriticos = [];
while ($fila = $resTramites->fetch_assoc()) {
    $tramitesData[] = $fila;
    if ((float)$fila['promedio'] < 3.5) {
        $tramitesCriticos[] = $fila;
    }
}

// 5. Comentarios ciudadanos
$whereComentarios = $where === "" ? " WHERE TRIM(comentario) <> ''" : $where . " AND TRIM(comentario) <> ''";
$sqlComentarios = "SELECT tramite, comentario, fecha_registro, isc
                   FROM encuestas $whereComentarios
                   ORDER BY fecha_registro DESC
                   LIMIT 50";
$resComentarios = ejecutarConsulta($conn, $sqlComentarios, $types, $params);

$comentariosData = [];
while ($fila = $resComentarios->fetch_assoc()) {
    $comentariosData[] = $fila;
}

$exportUrl = "../exportar_excel.php?fecha_inicio=" . urlencode($fechaInicio)
           . "&fecha_fin=" . urlencode($fechaFin)
           . "&tramite=" . urlencode($tramiteFiltro);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel Administrativo | Satisfacción Ciudadana</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --gov-dark: #003366;
            --gov-primary: #004884;
            --gov-accent: #3366cc;
            --bg-body: #f1f5f9;
        }
        body {
            background: var(--bg-body);
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            color: #1e293b;
        }
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: linear-gradient(180deg, var(--gov-dark) 0%, var(--gov-primary) 100%);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1030;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 0.65rem;
            padding: 0.72rem 1rem;
            margin-bottom: 0.3rem;
            font-weight: 500;
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: #fff;
            background: rgba(255, 255, 255, 0.18);
        }
        .main-content {
            margin-left: 260px;
            padding: 1.75rem;
        }
        .card-clean {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }
        .table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 1px solid #e2e8f0;
        }
        .vista-panel {
            display: none;
            animation: fadeIn 0.2s ease-in-out;
        }
        .vista-panel.activa {
            display: block;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .mobile-tabs {
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            overflow-x: auto;
            white-space: nowrap;
        }
        .mobile-tabs .btn-tab {
            border: none;
            background: transparent;
            color: #475569;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 0.75rem 1rem;
            border-bottom: 3px solid transparent;
        }
        .mobile-tabs .btn-tab.active {
            color: var(--gov-primary);
            border-bottom-color: var(--gov-primary);
        }
        @media (max-width: 991.98px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 1rem; }
        }
    </style>
</head>
<body>

<!-- Sidebar Escritorio -->
<aside class="sidebar d-none d-lg-flex flex-column p-4">
    <div class="mb-4 pb-3 border-bottom border-white border-opacity-25">
        <div class="d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-bar-chart-steps fs-4 text-warning"></i>
            <span class="fw-bold fs-5">ISC Ibagué</span>
        </div>
        <small class="text-white-50">Panel de Percepción Ciudadana</small>
    </div>

    <nav class="nav flex-column mb-auto">
        <button type="button" class="nav-link js-nav-vista" data-vista="resumen">
            <i class="bi bi-speedometer2 me-2"></i>Resumen KPI
        </button>
        <button type="button" class="nav-link js-nav-vista" data-vista="graficas">
            <i class="bi bi-graph-up me-2"></i>Analítica Visual
        </button>
        <button type="button" class="nav-link js-nav-vista d-flex justify-content-between align-items-center" data-vista="tramites">
            <span><i class="bi bi-list-check me-2"></i>Trámites Evaluados</span>
            <?php if (count($tramitesCriticos) > 0): ?>
                <span class="badge bg-danger rounded-pill"><?= count($tramitesCriticos) ?></span>
            <?php endif; ?>
        </button>
        <button type="button" class="nav-link js-nav-vista d-flex justify-content-between align-items-center" data-vista="comentarios">
            <span><i class="bi bi-chat-dots me-2"></i>Comentarios</span>
            <span class="badge bg-light text-dark rounded-pill"><?= count($comentariosData) ?></span>
        </button>

        <hr class="border-white border-opacity-25 my-3">
        <a class="nav-link" href="../index.php" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>Ver Encuesta Pública</a>
        <a class="nav-link" href="<?= htmlspecialchars($exportUrl) ?>"><i class="bi bi-file-earmark-excel me-2"></i>Exportar a Excel</a>
    </nav>

    <div class="pt-3 border-top border-white border-opacity-25">
        <a href="logout.php" class="btn btn-outline-light w-100 rounded-pill btn-sm">
            <i class="bi bi-box-arrow-right me-1"></i> Cerrar Sesión
        </a>
    </div>
</aside>

<!-- Navbar y Tabs Móvil -->
<nav class="navbar navbar-dark d-lg-none px-3" style="background: var(--gov-primary);">
    <span class="navbar-brand fw-bold"><i class="bi bi-bar-chart-steps text-warning me-2"></i>ISC Ibagué</span>
    <div class="d-flex gap-2">
        <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel"></i></a>
        <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i></a>
    </div>
</nav>
<div class="mobile-tabs d-lg-none d-flex px-2">
    <button type="button" class="btn-tab js-nav-vista" data-vista="resumen">Resumen KPI</button>
    <button type="button" class="btn-tab js-nav-vista" data-vista="graficas">Analítica</button>
    <button type="button" class="btn-tab js-nav-vista" data-vista="tramites">Trámites</button>
    <button type="button" class="btn-tab js-nav-vista" data-vista="comentarios">Comentarios</button>
</div>

<!-- Contenido Principal -->
<main class="main-content">

    <!-- Cabecera dinámica -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-0" id="tituloSeccion">Resumen KPI · Satisfacción Ciudadana</h2>
            <p class="text-muted mb-0 small" id="subtituloSeccion">Indicadores principales del servicio digital</p>
        </div>
        <div class="d-none d-lg-flex gap-2">
            <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-success rounded-pill px-4 shadow-sm">
                <i class="bi bi-file-earmark-excel-fill me-2"></i>Exportar Excel
            </a>
        </div>
    </div>

    <!-- Barra de Filtros Global -->
    <div class="card-clean p-3 p-md-4 mb-4">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="vista" id="inputVista" value="<?= htmlspecialchars($vistaActiva) ?>">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Desde</label>
                <input type="date" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($fechaInicio) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Hasta</label>
                <input type="date" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($fechaFin) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Trámite</label>
                <select name="tramite" class="form-select">
                    <option value="">Todos los trámites</option>
                    <?php foreach ($listaTramitesSelect as $tr): ?>
                        <option value="<?= htmlspecialchars($tr) ?>" <?= $tramiteFiltro === $tr ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tr) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel-fill me-1"></i> Filtrar
                </button>
                <a href="dashboard.php?vista=<?= urlencode($vistaActiva) ?>" id="btnLimpiarFiltros" class="btn btn-outline-secondary" title="Limpiar filtros">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- =========================================================
         VISTA 1: RESUMEN KPI
         ========================================================= -->
    <section id="vista-resumen" class="vista-panel">
        <?php if (count($tramitesCriticos) > 0): ?>
        <div class="alert alert-danger border-0 rounded-4 shadow-sm d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4" role="alert">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-exclamation-triangle-fill fs-3"></i>
                <div>
                    <div class="fw-bold">Atención: <?= count($tramitesCriticos) ?> trámite(s) por debajo del umbral de 3.5</div>
                    <div class="small">
                        Trámites en alerta:
                        <?php
                        $nombresCriticos = array_map(fn($t) => htmlspecialchars($t['tramite']) . " ({$t['promedio']})", $tramitesCriticos);
                        echo implode(', ', $nombresCriticos);
                        ?>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" onclick="cambiarVista('tramites')">
                Revisar detalle
            </button>
        </div>
        <?php endif; ?>

        <!-- Tarjetas KPI -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card-clean p-3 h-100 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Total Encuestas</div>
                        <div class="fs-2 fw-bold mt-1"><?= $totalEncuestas ?></div>
                    </div>
                    <div class="kpi-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card-clean p-3 h-100 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">ISC Promedio</div>
                        <div class="fs-2 fw-bold mt-1"><?= $iscPromedio ?> <span class="fs-6 text-muted fw-normal">/ 5</span></div>
                    </div>
                    <div class="kpi-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-star-fill"></i>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card-clean p-3 h-100 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Satisfacción Global</div>
                        <div class="fs-2 fw-bold mt-1"><?= $porcentaje ?>%</div>
                    </div>
                    <div class="kpi-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-emoji-smile-fill"></i>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card-clean p-3 h-100 d-flex flex-row align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Rango (Peor / Mejor)</div>
                        <div class="fs-3 fw-bold mt-1">
                            <span class="text-danger"><?= $peorIsc ?></span>
                            <span class="text-muted fs-6">–</span>
                            <span class="text-success"><?= $mejorIsc ?></span>
                        </div>
                    </div>
                    <div class="kpi-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-activity"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Desglose rápido por atributo -->
        <div class="card-clean p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Desempeño por Atributo de Calidad</h6>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" onclick="cambiarVista('graficas')">
                    Ver gráficas detalladas <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
            <div class="row g-3">
                <?php foreach ($atributos as $nombre => $valor):
                    $pct = min(100, round(($valor / 5) * 100));
                    $barColor = $valor < 3.5 ? 'bg-danger' : ($valor >= 4.2 ? 'bg-success' : 'bg-warning');
                ?>
                <div class="col-md-6">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold"><?= $nombre ?></span>
                        <span class="fw-bold"><?= $valor ?> / 5</span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar <?= $barColor ?>" style="width: <?= $pct ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- =========================================================
         VISTA 2: ANALÍTICA VISUAL
         ========================================================= -->
    <section id="vista-graficas" class="vista-panel">
        <?php if ($totalEncuestas > 0): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card-clean p-3 d-flex align-items-center gap-3">
                    <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-trophy-fill"></i></div>
                    <div>
                        <div class="small text-muted text-uppercase fw-semibold">Atributo mejor evaluado</div>
                        <div class="fs-5 fw-bold"><?= $mejorAtributo[0] ?> <span class="text-success">(<?= $mejorAtributo[1] ?> / 5)</span></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-clean p-3 d-flex align-items-center gap-3">
                    <div class="kpi-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-tools"></i></div>
                    <div>
                        <div class="small text-muted text-uppercase fw-semibold">Mayor oportunidad de mejora</div>
                        <div class="fs-5 fw-bold"><?= $peorAtributo[0] ?> <span class="text-danger">(<?= $peorAtributo[1] ?> / 5)</span></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card-clean p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0 text-dark">Promedio por Atributo de Calidad</h6>
                        <span class="badge bg-light text-secondary border">Escala 1 a 5</span>
                    </div>
                    <div style="position: relative; height: 320px;">
                        <canvas id="graficaCriterios"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card-clean p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0 text-dark">Tendencia Diaria del ISC</h6>
                        <span class="badge bg-light text-secondary border">Últimos 15 días activos</span>
                    </div>
                    <?php if (count($fechasTrend) > 0): ?>
                        <div style="position: relative; height: 320px;">
                            <canvas id="graficaTendencia"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">Sin datos suficientes para mostrar tendencia.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         VISTA 3: TRÁMITES EVALUADOS
         ========================================================= -->
    <section id="vista-tramites" class="vista-panel">
        <div class="card-clean overflow-hidden">
            <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h6 class="fw-bold mb-0"><i class="bi bi-list-task text-primary me-2"></i>Desempeño Detallado por Trámite</h6>
                    <span class="small text-muted">Ordenado de menor a mayor calificación (umbral de alerta: 3.5)</span>
                </div>
                <div class="input-group" style="max-width: 280px;">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="buscarTramite" class="form-control" placeholder="Buscar trámite...">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tablaTramites">
                    <thead>
                        <tr>
                            <th>Trámite</th>
                            <th class="text-center">Evaluaciones</th>
                            <th class="text-center">Oportunidad</th>
                            <th class="text-center">Efectividad</th>
                            <th>Promedio ISC</th>
                            <th class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($tramitesData) === 0): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No hay encuestas registradas para este filtro.</td></tr>
                        <?php else: ?>
                            <?php foreach ($tramitesData as $fila):
                                $prom = (float)$fila['promedio'];
                                $esCritico = $prom < 3.5;
                                $barPct = min(100, round(($prom / 5) * 100));
                                $colorClass = $esCritico ? 'bg-danger' : ($prom >= 4.2 ? 'bg-success' : 'bg-warning');
                            ?>
                            <tr class="<?= $esCritico ? 'table-danger' : '' ?>">
                                <td class="fw-semibold"><?= htmlspecialchars($fila['tramite']) ?></td>
                                <td class="text-center"><span class="badge bg-secondary rounded-pill"><?= (int)$fila['cantidad'] ?></span></td>
                                <td class="text-center"><?= $fila['oportunidad'] ?></td>
                                <td class="text-center"><?= $fila['efectividad'] ?></td>
                                <td style="min-width: 160px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold"><?= $fila['promedio'] ?></span>
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar <?= $colorClass ?>" style="width: <?= $barPct ?>%;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if ($esCritico): ?>
                                        <span class="badge bg-danger">Alerta (&lt; 3.5)</span>
                                    <?php elseif ($prom >= 4.2): ?>
                                        <span class="badge bg-success">Óptimo</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Aceptable</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- =========================================================
         VISTA 4: COMENTARIOS CIUDADANOS
         ========================================================= -->
    <section id="vista-comentarios" class="vista-panel">
        <div class="card-clean overflow-hidden">
            <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h6 class="fw-bold mb-0"><i class="bi bi-chat-left-text-fill text-primary me-2"></i>Comentarios y Sugerencias Ciudadanas</h6>
                    <span class="small text-muted">Mostrando hasta los últimos 50 comentarios con texto</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <select id="filtroEstadoComentario" class="form-select form-select-sm" style="width: auto;">
                        <option value="">Todos los estados</option>
                        <option value="excelente">Excelente</option>
                        <option value="aceptable">Aceptable</option>
                        <option value="critico">Crítico</option>
                    </select>
                    <input type="text" id="buscarComentario" class="form-control form-control-sm" style="width: 220px;" placeholder="Buscar en comentarios...">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tablaComentarios">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Trámite</th>
                            <th class="text-center">ISC</th>
                            <th>Estado</th>
                            <th>Observación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($comentariosData) === 0): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No se encontraron comentarios en este periodo.</td></tr>
                        <?php else: ?>
                            <?php foreach ($comentariosData as $fila):
                                $estadoKey = $fila['isc'] >= 4 ? 'excelente' : ($fila['isc'] >= 3.5 ? 'aceptable' : 'critico');
                            ?>
                            <tr data-estado="<?= $estadoKey ?>">
                                <td class="text-muted small text-nowrap"><?= date('d/m/Y H:i', strtotime($fila['fecha_registro'])) ?></td>
                                <td class="fw-semibold small"><?= htmlspecialchars($fila['tramite']) ?></td>
                                <td class="text-center fw-bold"><?= round((float)$fila['isc'], 2) ?></td>
                                <td>
                                    <?php if ($estadoKey === 'excelente'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Excelente</span>
                                    <?php elseif ($estadoKey === 'aceptable'): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Aceptable</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Crítico</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-secondary fst-italic">"<?= htmlspecialchars($fila['comentario']) ?>"</td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

</main>

<script>
const metadatosVista = {
    resumen: {
        titulo: 'Resumen KPI · Satisfacción Ciudadana',
        subtitulo: 'Indicadores clave y estado general de los 5 atributos de calidad'
    },
    graficas: {
        titulo: 'Analítica Visual',
        subtitulo: 'Comparativo gráfico de atributos y evolución diaria del ISC'
    },
    tramites: {
        titulo: 'Trámites Evaluados',
        subtitulo: 'Ranking de desempeño por trámite y detección de alertas menores a 3.5'
    },
    comentarios: {
        titulo: 'Comentarios Ciudadanos',
        subtitulo: 'Observaciones cualitativas, sugerencias y reportes de los usuarios'
    }
};

let graficasIniciadas = false;
let chartCriterios = null;
let chartTendencia = null;

function inicializarGraficas() {
    if (graficasIniciadas) {
        if (chartCriterios) chartCriterios.resize();
        if (chartTendencia) chartTendencia.resize();
        return;
    }

    const ctxCriterios = document.getElementById('graficaCriterios');
    if (ctxCriterios) {
        chartCriterios = new Chart(ctxCriterios, {
            type: 'bar',
            data: {
                labels: ['Oportunidad', 'Claridad', 'Accesibilidad', 'Efectividad', 'Confianza'],
                datasets: [{
                    label: 'Promedio ISC',
                    backgroundColor: ['#004884', '#198754', '#0dcaf0', '#fd7e14', '#6f42c1'],
                    borderRadius: 8,
                    maxBarThickness: 56,
                    data: [
                        <?= $atributos['Oportunidad'] ?>,
                        <?= $atributos['Claridad'] ?>,
                        <?= $atributos['Accesibilidad'] ?>,
                        <?= $atributos['Efectividad'] ?>,
                        <?= $atributos['Confianza'] ?>
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, max: 5, grid: { borderDash: [4, 4] } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    <?php if (count($fechasTrend) > 0): ?>
    const ctxTendencia = document.getElementById('graficaTendencia');
    if (ctxTendencia) {
        chartTendencia = new Chart(ctxTendencia, {
            type: 'line',
            data: {
                labels: <?= json_encode($fechasTrend) ?>,
                datasets: [{
                    label: 'ISC Diario',
                    data: <?= json_encode($valoresTrend) ?>,
                    borderColor: '#3366cc',
                    backgroundColor: 'rgba(51, 102, 204, 0.14)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: '#004884'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, max: 5, grid: { borderDash: [4, 4] } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
    <?php endif; ?>

    graficasIniciadas = true;
}

function cambiarVista(vista, actualizarUrl = true) {
    if (!metadatosVista[vista]) vista = 'resumen';

    // Ocultar todas las vistas y mostrar la seleccionada
    document.querySelectorAll('.vista-panel').forEach(sec => sec.classList.remove('activa'));
    const panelObjetivo = document.getElementById('vista-' + vista);
    if (panelObjetivo) panelObjetivo.classList.add('activa');

    // Actualizar clase active en menú lateral y menú móvil
    document.querySelectorAll('.js-nav-vista').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.vista === vista);
    });

    // Actualizar título, subtítulo y campo oculto del formulario de filtros
    document.getElementById('tituloSeccion').textContent = metadatosVista[vista].titulo;
    document.getElementById('subtituloSeccion').textContent = metadatosVista[vista].subtitulo;
    document.getElementById('inputVista').value = vista;
    document.getElementById('btnLimpiarFiltros').href = 'dashboard.php?vista=' + encodeURIComponent(vista);

    // Actualizar URL sin recargar la página
    if (actualizarUrl) {
        const url = new URL(window.location.href);
        url.searchParams.set('vista', vista);
        window.history.replaceState({}, '', url);
    }

    // Renderizar o redimensionar gráficas cuando se abre Analítica Visual
    if (vista === 'graficas') {
        setTimeout(inicializarGraficas, 50);
    }
}

// Eventos de navegación del sidebar y móvil
document.querySelectorAll('.js-nav-vista').forEach(btn => {
    btn.addEventListener('click', () => cambiarVista(btn.dataset.vista));
});

// Buscador en vivo en Trámites Evaluados
const inputBuscarTramite = document.getElementById('buscarTramite');
if (inputBuscarTramite) {
    inputBuscarTramite.addEventListener('input', function() {
        const texto = this.value.toLowerCase();
        document.querySelectorAll('#tablaTramites tbody tr').forEach(fila => {
            fila.style.display = fila.textContent.toLowerCase().includes(texto) ? '' : 'none';
        });
    });
}

// Filtros en vivo en Comentarios
function filtrarComentarios() {
    const texto = (document.getElementById('buscarComentario')?.value || '').toLowerCase();
    const estado = document.getElementById('filtroEstadoComentario')?.value || '';

    document.querySelectorAll('#tablaComentarios tbody tr[data-estado]').forEach(fila => {
        const coincideTexto = fila.textContent.toLowerCase().includes(texto);
        const coincideEstado = estado === '' || fila.dataset.estado === estado;
        fila.style.display = (coincideTexto && coincideEstado) ? '' : 'none';
    });
}
document.getElementById('buscarComentario')?.addEventListener('input', filtrarComentarios);
document.getElementById('filtroEstadoComentario')?.addEventListener('change', filtrarComentarios);

// Inicializar en la vista activa al cargar
document.addEventListener('DOMContentLoaded', () => {
    cambiarVista('<?= $vistaActiva ?>', false);
});
</script>
</body>
</html>