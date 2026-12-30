<?php
session_start();

// 1. Mostrar pantalla de confirmación tras redirección exitosa (evita duplicados al recargar)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (($_GET['estado'] ?? '') === 'ok' && isset($_SESSION['encuesta_resultado'])) {
        $resultado = $_SESSION['encuesta_resultado'];
        $guardadoExitoso = true;
        $errores = [];
    } else {
        header("Location: ../index.php");
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include("../config/conexion.php");

    // Catálogo válido de trámites (sincronizado con index.php)
    $tramitesPermitidos = [
        'PQRSDF',
        'PQRS',
        'SISBEN',
        'YO SAPEO LA CORRUPCION',
        'IMPUESTO PREDIAL',
        'PAGO ESTAMPILLAS',
        'CERTIFICACIONES CONTRATOS',
        'CERTIFICADO RESIDENCIA',
        'CERTIFICADO ESTRATIFICACION',
        'USO DE SUELO',
        'CONCEPTO SANITARIO',
        'TRAMITE BOMBEROS',
        'JUNTAS ACCION COMUNAL',
        'CERTIFICADOS',
        'OTRO'
    ];

    $errores = [];
    $guardadoExitoso = false;

    // Validar trámite
    $tramite = strtoupper(trim($_POST['tramite'] ?? ''));
    if ($tramite === '' || !in_array($tramite, $tramitesPermitidos, true)) {
        $errores[] = "El trámite seleccionado no es válido.";
    }

    // Validar las 5 calificaciones en rango entero 1 a 5
    $camposCalificacion = [
        'oportunidad'   => 'Oportunidad',
        'claridad'      => 'Claridad',
        'accesibilidad' => 'Accesibilidad',
        'efectividad'   => 'Efectividad',
        'confianza'     => 'Confianza'
    ];

    $valores = [];
    foreach ($camposCalificacion as $campo => $etiqueta) {
        $val = filter_var(
            $_POST[$campo] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 5]]
        );
        if ($val === false) {
            $errores[] = "La calificación de {$etiqueta} debe estar entre 1 y 5.";
        } else {
            $valores[$campo] = $val;
        }
    }

    // Limpiar y limitar comentario opcional a 500 caracteres
    $comentario = trim($_POST['comentario'] ?? '');
    if (function_exists('mb_substr')) {
        $comentario = mb_substr($comentario, 0, 500, 'UTF-8');
    } else {
        $comentario = substr($comentario, 0, 500);
    }

    if (empty($errores)) {
        $isc = round((
            $valores['oportunidad'] +
            $valores['claridad'] +
            $valores['accesibilidad'] +
            $valores['efectividad'] +
            $valores['confianza']
        ) / 5, 2);

        $iscPorcentaje = round(($isc / 5) * 100, 1);

        $sql = "INSERT INTO encuestas (
                    tramite, oportunidad, claridad, accesibilidad,
                    efectividad, confianza, comentario, isc
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param(
                "siiiiisd",
                $tramite,
                $valores['oportunidad'],
                $valores['claridad'],
                $valores['accesibilidad'],
                $valores['efectividad'],
                $valores['confianza'],
                $comentario,
                $isc
            );

            if ($stmt->execute()) {
                $stmt->close();
                $conn->close();

                $_SESSION['encuesta_resultado'] = [
                    'tramite'       => $tramite,
                    'isc'           => $isc,
                    'iscPorcentaje' => $iscPorcentaje
                ];

                header("Location: guardar.php?estado=ok");
                exit;
            } else {
                error_log("Error al ejecutar INSERT en encuestas: " . $stmt->error);
                $errores[] = "No fue posible registrar su evaluación en este momento. Intente nuevamente.";
            }
            $stmt->close();
        } else {
            error_log("Error al preparar consulta en encuestas: " . $conn->error);
            $errores[] = "Ocurrió un error interno de conexión. Intente nuevamente más tarde.";
        }
    }

    $conn->close();
} else {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado de la Encuesta | Alcaldía de Ibagué</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --gov-primary: #004884;
            --gov-secondary: #3366cc;
        }
        body {
            background-color: #f2f5f9;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .gov-top-bar {
            background: var(--gov-primary);
            height: 6px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
        }
        .status-icon {
            width: 82px;
            height: 82px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 px-3">
<div class="gov-top-bar"></div>

<?php if ($guardadoExitoso): ?>
    <div class="card shadow-lg border-0 rounded-4 mx-auto w-100" style="max-width: 520px;">
        <div class="card-body p-4 p-md-5 text-center">
            <div class="status-icon bg-success bg-opacity-10 text-success mb-3">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <h2 class="fw-bold text-dark mb-2">¡Gracias por participar!</h2>
            <p class="text-muted mb-4">
                Su calificación para <strong><?= htmlspecialchars($resultado['tramite'], ENT_QUOTES, 'UTF-8') ?></strong> fue registrada de forma anónima.
            </p>

            <div class="p-3 bg-light border rounded-3 text-start mb-4">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                    <span class="fw-semibold text-secondary">Índice de Satisfacción (ISC)</span>
                    <span class="badge bg-primary fs-6 rounded-pill"><?= number_format((float)$resultado['isc'], 2) ?> / 5.00</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-semibold text-secondary">Nivel de Satisfacción</span>
                    <span class="badge bg-success fs-6 rounded-pill"><?= $resultado['iscPorcentaje'] ?>%</span>
                </div>
            </div>

            <a href="../index.php" class="btn btn-primary btn-lg w-100 rounded-pill shadow-sm fw-bold" style="background: var(--gov-primary); border-color: var(--gov-primary);">
                <i class="bi bi-arrow-left-circle me-2"></i>Volver al inicio
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-lg border-0 rounded-4 mx-auto w-100" style="max-width: 520px;">
        <div class="card-body p-4 p-md-5 text-center">
            <div class="status-icon bg-danger bg-opacity-10 text-danger mb-3">
                <i class="bi bi-exclamation-octagon-fill"></i>
            </div>
            <h3 class="fw-bold text-danger mb-3">No se pudo guardar la encuesta</h3>
            <div class="alert alert-danger text-start small rounded-3 mb-4">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errores as $err): ?>
                        <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a href="../index.php" class="btn btn-outline-danger btn-lg w-100 rounded-pill fw-bold">
                <i class="bi bi-arrow-counterclockwise me-2"></i>Volver al formulario
            </a>
        </div>
    </div>
<?php endif; ?>

</body>
</html>