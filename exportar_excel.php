<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    exit("Acceso denegado.");
}

include("config/conexion.php");

// Función auxiliar para sanitizar celdas y prevenir Formula Injection en Excel
function limpiarCeldaExcel($valor) {
    $texto = trim((string)$valor);
    if ($texto !== '' && in_array($texto[0], ['=', '+', '-', '@'], true)) {
        $texto = "'" . $texto;
    }
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

// Validación estricta de filtros
$regexFecha = "/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/";
$fechaInicio   = $_GET['fecha_inicio'] ?? '';
$fechaFin      = $_GET['fecha_fin'] ?? '';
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

$sql = "SELECT
            fecha_registro,
            tramite,
            oportunidad,
            claridad,
            accesibilidad,
            efectividad,
            confianza,
            isc,
            comentario
        FROM encuestas
        $where
        ORDER BY fecha_registro DESC";

$stmt = $conn->prepare($sql);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Nombre de archivo dinámico
$nombreArchivo = "Reporte_Satisfaccion_" . date('Y-m-d');
if ($tramiteFiltro !== '') {
    $slugTramite = preg_replace('/[^A-Za-z0-9_-]+/', '_', $tramiteFiltro);
    $nombreArchivo .= "_" . $slugTramite;
}
$nombreArchivo .= ".xls";

// Cabeceras HTTP para descarga en Excel con soporte UTF-8
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"" . $nombreArchivo . "\"");
header("Pragma: no-cache");
header("Expires: 0");

// BOM UTF-8 para evitar errores con tildes y eñes en Excel
echo "\xEF\xBB\xBF";

$rangoTexto = ($fechaInicio !== '' && $fechaFin !== '')
    ? "$fechaInicio al $fechaFin"
    : "Histórico completo";
$tramiteTexto = $tramiteFiltro !== '' ? $tramiteFiltro : "Todos los trámites";

$totalRegistros = 0;
$sumaIsc = 0.0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .titulo { background-color: #004884; color: #ffffff; font-size: 15px; font-weight: bold; text-align: center; }
        .subtitulo { background-color: #e2e8f0; color: #1e293b; font-weight: bold; }
        .encabezado { background-color: #3366cc; color: #ffffff; font-weight: bold; text-align: center; }
        .centro { text-align: center; }
        .critico { background-color: #fee2e2; color: #991b1b; font-weight: bold; text-align: center; }
        .aceptable { background-color: #fef3c7; color: #92400e; font-weight: bold; text-align: center; }
        .excelente { background-color: #dcfce7; color: #166534; font-weight: bold; text-align: center; }
        .resumen { background-color: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
<table>
    <tr>
        <td colspan="10" class="titulo">Alcaldía de Ibagué - Reporte de Satisfacción Ciudadana (ISC)</td>
    </tr>
    <tr>
        <td colspan="4" class="subtitulo">Periodo: <?= limpiarCeldaExcel($rangoTexto) ?></td>
        <td colspan="3" class="subtitulo">Trámite: <?= limpiarCeldaExcel($tramiteTexto) ?></td>
        <td colspan="3" class="subtitulo">Generado: <?= date('d/m/Y H:i') ?></td>
    </tr>
    <tr>
        <th class="encabezado">Fecha de Registro</th>
        <th class="encabezado">Trámite</th>
        <th class="encabezado">Oportunidad</th>
        <th class="encabezado">Claridad</th>
        <th class="encabezado">Accesibilidad</th>
        <th class="encabezado">Efectividad</th>
        <th class="encabezado">Confianza</th>
        <th class="encabezado">ISC</th>
        <th class="encabezado">Estado</th>
        <th class="encabezado">Comentario</th>
    </tr>
    <?php if ($result->num_rows === 0): ?>
    <tr>
        <td colspan="10" class="centro">No se encontraron registros para los filtros seleccionados.</td>
    </tr>
    <?php else: ?>
        <?php while ($fila = $result->fetch_assoc()):
            $iscVal = (float)$fila['isc'];
            $totalRegistros++;
            $sumaIsc += $iscVal;

            if ($iscVal >= 4.0) {
                $estadoTexto = 'Excelente';
                $claseEstado = 'excelente';
            } elseif ($iscVal >= 3.5) {
                $estadoTexto = 'Aceptable';
                $claseEstado = 'aceptable';
            } else {
                $estadoTexto = 'Crítico';
                $claseEstado = 'critico';
            }
        ?>
        <tr>
            <td class="centro"><?= limpiarCeldaExcel($fila['fecha_registro']) ?></td>
            <td><?= limpiarCeldaExcel($fila['tramite']) ?></td>
            <td class="centro"><?= (int)$fila['oportunidad'] ?></td>
            <td class="centro"><?= (int)$fila['claridad'] ?></td>
            <td class="centro"><?= (int)$fila['accesibilidad'] ?></td>
            <td class="centro"><?= (int)$fila['efectividad'] ?></td>
            <td class="centro"><?= (int)$fila['confianza'] ?></td>
            <td class="centro"><?= number_format($iscVal, 2, '.', '') ?></td>
            <td class="<?= $claseEstado ?>"><?= $estadoTexto ?></td>
            <td><?= limpiarCeldaExcel($fila['comentario']) ?></td>
        </tr>
        <?php endwhile; ?>
        <tr class="resumen">
            <td colspan="7">Total de encuestas exportadas: <?= $totalRegistros ?></td>
            <td class="centro"><?= number_format($sumaIsc / $totalRegistros, 2, '.', '') ?></td>
            <td colspan="2">Promedio general ISC del reporte</td>
        </tr>
    <?php endif; ?>
</table>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>