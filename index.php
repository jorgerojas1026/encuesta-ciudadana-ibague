<?php
$tramitePre = strtoupper(trim($_GET['tramite'] ?? ''));

$preguntas = [
    [
        'name' => 'oportunidad',
        'titulo' => 'Oportunidad y tiempo de respuesta',
        'texto' => '¿Cómo califica el tiempo que le tomó realizar y obtener respuesta de su trámite?',
        'opciones' => [
            1 => ['emoji' => '😡', 'label' => 'Muy lento', 'desc' => 'Excesivo e interrumpió mi trámite.'],
            2 => ['emoji' => '🙁', 'label' => 'Lento', 'desc' => 'Tomó más tiempo y causó demoras.'],
            3 => ['emoji' => '😐', 'label' => 'Moderado', 'desc' => 'Aceptable, pero podría ser más ágil.'],
            4 => ['emoji' => '🙂', 'label' => 'Rápido', 'desc' => 'Adecuado y dentro de lo esperado.'],
            5 => ['emoji' => '😃', 'label' => 'Muy rápido', 'desc' => 'Inmediato y superó mis expectativas.'],
        ]
    ],
    [
        'name' => 'claridad',
        'titulo' => 'Claridad de la información',
        'texto' => '¿Considera que el lenguaje y estructura del formulario facilitan la comprensión?',
        'opciones' => [
            1 => ['emoji' => '😡', 'label' => 'Muy difícil', 'desc' => 'Confuso e induce al error.'],
            2 => ['emoji' => '🙁', 'label' => 'Difícil', 'desc' => 'Complejo y requiere apoyo.'],
            3 => ['emoji' => '😐', 'label' => 'Moderado', 'desc' => 'Aceptable, pero genera dudas.'],
            4 => ['emoji' => '🙂', 'label' => 'Fácil', 'desc' => 'Comprensible, con margen de mejora.'],
            5 => ['emoji' => '😃', 'label' => 'Muy fácil', 'desc' => 'Claro, ordenado y sin ayuda.'],
        ]
    ],
    [
        'name' => 'accesibilidad',
        'titulo' => 'Accesibilidad y facilidad',
        'texto' => '¿Qué tan fácil fue localizar la información de trámites y servicios en el portal?',
        'opciones' => [
            1 => ['emoji' => '😡', 'label' => 'Muy difícil', 'desc' => 'No lo encontré sin ayuda.'],
            2 => ['emoji' => '🙁', 'label' => 'Difícil', 'desc' => 'Costó encontrar lo que buscaba.'],
            3 => ['emoji' => '😐', 'label' => 'Moderado', 'desc' => 'Tomó algo de tiempo ubicarlo.'],
            4 => ['emoji' => '🙂', 'label' => 'Fácil', 'desc' => 'Lo encontré sin problemas.'],
            5 => ['emoji' => '😃', 'label' => 'Muy fácil', 'desc' => 'Acceso inmediato e intuitivo.'],
        ]
    ],
    [
        'name' => 'efectividad',
        'titulo' => 'Efectividad de la solución',
        'texto' => '¿Su requerimiento se resolvió satisfactoriamente al finalizar el trámite?',
        'opciones' => [
            1 => ['emoji' => '😡', 'label' => 'Muy insatisfecho', 'desc' => 'Proceso frustrante sin solución.'],
            2 => ['emoji' => '🙁', 'label' => 'Insatisfecho', 'desc' => 'No se resolvió como esperaba.'],
            3 => ['emoji' => '😐', 'label' => 'Moderado', 'desc' => 'Se resolvió parcialmente.'],
            4 => ['emoji' => '🙂', 'label' => 'Satisfecho', 'desc' => 'Se resolvió con leves inconvenientes.'],
            5 => ['emoji' => '😃', 'label' => 'Muy satisfecho', 'desc' => 'Se resolvió por completo.'],
        ]
    ],
    [
        'name' => 'confianza',
        'titulo' => 'Confianza y seguridad',
        'texto' => '¿Qué nivel de confianza le genera realizar trámites y compartir datos en este portal?',
        'opciones' => [
            1 => ['emoji' => '😡', 'label' => 'Muy bajo', 'desc' => 'Desconfianza e inseguridad.'],
            2 => ['emoji' => '🙁', 'label' => 'Bajo', 'desc' => 'No me genera tranquilidad.'],
            3 => ['emoji' => '😐', 'label' => 'Moderado', 'desc' => 'Genera ciertas dudas.'],
            4 => ['emoji' => '🙂', 'label' => 'Alto', 'desc' => 'Confiable, aunque puede mejorar.'],
            5 => ['emoji' => '😃', 'label' => 'Muy alto', 'desc' => 'Siento total seguridad y respaldo.'],
        ]
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Encuesta de Satisfacción Ciudadana | Alcaldía de Ibagué</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --gov-primary: #004884;
            --gov-secondary: #3366cc;
            --gov-accent: #f3b229;
            --bg-soft: #f2f5f9;
        }
        body {
            background: var(--bg-soft);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            color: #2c3e50;
        }
        .gov-top-bar {
            background: var(--gov-primary);
            height: 6px;
        }
        .encuesta-wrapper {
            max-width: 820px;
            margin: 0 auto;
        }
        .hero-header {
            background: linear-gradient(135deg, var(--gov-primary), var(--gov-secondary));
            color: #fff;
            border-radius: 1.25rem 1.25rem 0 0;
        }
        .progress-sticky {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(6px);
            border-bottom: 1px solid #e9ecef;
        }
        .question-block {
            background: #fff;
            border: 1px solid #e6ebf1;
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 1.25rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .question-block.missing {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.15);
        }
        .question-badge {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gov-secondary);
            background: #e8f0fe;
            padding: 0.25rem 0.65rem;
            border-radius: 999px;
        }
        .likert-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 0.6rem;
        }
        .likert-option input[type="radio"] {
            display: none;
        }
        .likert-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 0.85rem 0.4rem;
            border: 2px solid #e2e8f0;
            border-radius: 0.85rem;
            background: #f8fafc;
            cursor: pointer;
            height: 100%;
            transition: all 0.18s ease;
            user-select: none;
        }
        .likert-card:hover {
            border-color: var(--gov-secondary);
            background: #f0f6ff;
            transform: translateY(-2px);
        }
        .likert-emoji {
            font-size: 1.85rem;
            line-height: 1.1;
            margin-bottom: 0.35rem;
        }
        .likert-score {
            font-size: 0.75rem;
            font-weight: 700;
            color: #64748b;
        }
        .likert-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #334155;
            line-height: 1.15;
        }
        .likert-option input:checked + .likert-card {
            border-color: var(--gov-secondary);
            background: #eaf2ff;
            box-shadow: 0 6px 14px rgba(51, 102, 204, 0.18);
            transform: translateY(-2px);
        }
        .likert-option input:checked + .likert-card .likert-label,
        .likert-option input:checked + .likert-card .likert-score {
            color: var(--gov-primary);
        }
        .selected-feedback {
            font-size: 0.88rem;
            min-height: 1.4rem;
            color: #475569;
        }
        @media (max-width: 576px) {
            .likert-grid {
                grid-template-columns: repeat(5, 1fr);
                gap: 0.35rem;
            }
            .likert-card {
                padding: 0.6rem 0.2rem;
            }
            .likert-emoji {
                font-size: 1.45rem;
            }
            .likert-label {
                font-size: 0.68rem;
            }
        }
    </style>
</head>
<body>
<div class="gov-top-bar"></div>

<div class="container encuesta-wrapper py-4 py-md-5">
    <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
        
        <!-- Encabezado -->
        <div class="hero-header p-4 p-md-5 text-center">
            <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2 mb-3">
                <i class="bi bi-building-check me-1"></i> Alcaldía de Ibagué · Sede Electrónica
            </span>
            <h1 class="h2 fw-bold mb-2">Encuesta de Satisfacción Ciudadana</h1>
            <p class="mb-0 text-white-50">Tu calificación es 100% anónima y nos toma menos de 1 minuto mejorar nuestros trámites en línea.</p>
        </div>

        <!-- Barra de progreso -->
        <div class="progress-sticky px-4 py-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small fw-semibold text-secondary">Progreso de la encuesta</span>
                <span class="small fw-bold text-primary" id="progressText">0 de 6 completadas</span>
            </div>
            <div class="progress" style="height: 8px;">
                <div class="progress-bar bg-primary progress-bar-striped progress-bar-animated" id="progressBar" style="width: 0%;"></div>
            </div>
        </div>

        <!-- Cuerpo del formulario -->
        <div class="card-body p-3 p-md-5 bg-light bg-opacity-50">
            <form action="encuestas/guardar.php" method="POST" id="formEncuesta" novalidate>

                <!-- Selección de Trámite -->
                <div class="question-block" data-field="tramite">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="question-badge">Paso 1 · Servicio</span>
                        <span class="text-danger small fw-semibold">* Obligatorio</span>
                    </div>
                    <label for="tramite" class="form-label fs-5 fw-bold text-dark mb-3">
                        ¿Qué trámite o servicio digital realizó?
                    </label>
                    <select name="tramite" id="tramite" class="form-select form-select-lg" required>
                        <option value="" disabled <?= $tramitePre === '' ? 'selected' : '' ?>>Seleccione el trámite realizado...</option>
                        <optgroup label="Atención al Ciudadano">
                            <option value="PQRSDF" <?= $tramitePre === 'PQRSDF' ? 'selected' : '' ?>>PQRSDF (Peticiones, Quejas, Reclamos)</option>
                            <option value="SISBEN" <?= $tramitePre === 'SISBEN' ? 'selected' : '' ?>>SISBÉN</option>
                            <option value="YO SAPEO LA CORRUPCION" <?= $tramitePre === 'YO SAPEO LA CORRUPCION' ? 'selected' : '' ?>>Canal Yo Sapeo la Corrupción</option>
                        </optgroup>
                        <optgroup label="Tributario y Contratación">
                            <option value="IMPUESTO PREDIAL" <?= $tramitePre === 'IMPUESTO PREDIAL' ? 'selected' : '' ?>>Impuesto Predial</option>
                            <option value="PAGO ESTAMPILLAS" <?= $tramitePre === 'PAGO ESTAMPILLAS' ? 'selected' : '' ?>>Pago de Estampillas</option>
                            <option value="CERTIFICACIONES CONTRATOS" <?= $tramitePre === 'CERTIFICACIONES CONTRATOS' ? 'selected' : '' ?>>Certificaciones de Contratos</option>
                        </optgroup>
                        <optgroup label="Gobierno, Planeación y Salud">
                            <option value="CERTIFICADO RESIDENCIA" <?= $tramitePre === 'CERTIFICADO RESIDENCIA' ? 'selected' : '' ?>>Certificado de Residencia</option>
                            <option value="CERTIFICADO ESTRATIFICACION" <?= $tramitePre === 'CERTIFICADO ESTRATIFICACION' ? 'selected' : '' ?>>Certificado de Estratificación</option>
                            <option value="USO DE SUELO" <?= $tramitePre === 'USO DE SUELO' ? 'selected' : '' ?>>Consulta de Uso de Suelo / POT</option>
                            <option value="CONCEPTO SANITARIO" <?= $tramitePre === 'CONCEPTO SANITARIO' ? 'selected' : '' ?>>Concepto Sanitario / Expendios</option>
                            <option value="TRAMITE BOMBEROS" <?= $tramitePre === 'TRAMITE BOMBEROS' ? 'selected' : '' ?>>Trámite de Bomberos</option>
                            <option value="JUNTAS ACCION COMUNAL" <?= $tramitePre === 'JUNTAS ACCION COMUNAL' ? 'selected' : '' ?>>Trámites JAL y JAC</option>
                            <option value="CERTIFICADOS" <?= $tramitePre === 'CERTIFICADOS' ? 'selected' : '' ?>>Otros Certificados / Permisos</option>
                        </optgroup>
                        <optgroup label="General">
                            <option value="OTRO" <?= $tramitePre === 'OTRO' ? 'selected' : '' ?>>Otro trámite o servicio</option>
                        </optgroup>
                    </select>
                </div>

                <!-- 5 Métricas con Escala Likert Visual -->
                <?php foreach ($preguntas as $index => $p): ?>
                <div class="question-block" data-field="<?= $p['name'] ?>">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="question-badge">Criterio <?= $index + 1 ?> · <?= $p['titulo'] ?></span>
                        <span class="text-danger small fw-semibold">* Obligatorio</span>
                    </div>
                    <p class="fs-5 fw-bold text-dark mb-3"><?= $p['texto'] ?></p>

                    <div class="likert-grid">
                        <?php foreach ($p['opciones'] as $valor => $op): ?>
                        <label class="likert-option">
                            <input
                                type="radio"
                                name="<?= $p['name'] ?>"
                                value="<?= $valor ?>"
                                data-desc="<?= htmlspecialchars($op['desc']) ?>"
                                required
                            >
                            <div class="likert-card">
                                <span class="likert-emoji"><?= $op['emoji'] ?></span>
                                <span class="likert-score"><?= $valor ?></span>
                                <span class="likert-label"><?= $op['label'] ?></span>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="selected-feedback mt-2 text-center fw-medium" id="desc-<?= $p['name'] ?>">
                        <span class="text-muted small">Seleccione una calificación del 1 al 5</span>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Comentarios cualitativos -->
                <div class="question-block">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="question-badge">Observaciones</span>
                        <span class="text-muted small">Opcional</span>
                    </div>
                    <label for="comentario" class="form-label fs-5 fw-bold text-dark mb-2">
                        ¿Desea reportar alguna falla técnica o sugerencia de mejora?
                    </label>
                    <textarea
                        name="comentario"
                        id="comentario"
                        class="form-control"
                        rows="3"
                        maxlength="500"
                        placeholder="Cuéntenos brevemente cómo podemos mejorar su experiencia..."
                    ></textarea>
                    <div class="text-end small text-muted mt-1"><span id="charCount">0</span> / 500 caracteres</div>
                </div>

                <!-- Botón de envío -->
                <button type="submit" class="btn btn-success btn-lg w-100 rounded-pill py-3 fw-bold shadow-sm">
                    <i class="bi bi-send-check-fill me-2"></i>Enviar Calificación
                </button>
                <p class="text-center text-muted small mt-3 mb-0">
                    <i class="bi bi-shield-lock-fill me-1"></i> Sus respuestas se almacenan de forma anónima bajo la Política de Gobierno Digital.
                </p>
            </form>
        </div>
    </div>
</div>

<script>
const camposRequeridos = ['tramite', 'oportunidad', 'claridad', 'accesibilidad', 'efectividad', 'confianza'];

function actualizarProgreso() {
    let completados = 0;
    const tramiteVal = document.getElementById('tramite').value;
    if (tramiteVal) completados++;

    camposRequeridos.slice(1).forEach(nombre => {
        if (document.querySelector(`input[name="${nombre}"]:checked`)) {
            completados++;
        }
    });

    const pct = Math.round((completados / camposRequeridos.length) * 100);
    document.getElementById('progressBar').style.width = pct + '%';
    document.getElementById('progressText').textContent = `${completados} de ${camposRequeridos.length} completadas`;
}

document.getElementById('tramite').addEventListener('change', function() {
    this.closest('.question-block').classList.remove('missing');
    actualizarProgreso();
});

document.querySelectorAll('input[type="radio"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const block = this.closest('.question-block');
        block.classList.remove('missing');
        const feedback = document.getElementById('desc-' + this.name);
        if (feedback) {
            feedback.innerHTML = `<i class="bi bi-check-circle-fill text-primary me-1"></i> ${this.dataset.desc}`;
        }
        actualizarProgreso();
    });
});

document.getElementById('comentario').addEventListener('input', function() {
    document.getElementById('charCount').textContent = this.value.length;
});

document.getElementById('formEncuesta').addEventListener('submit', function(e) {
    let primerFaltante = null;

    camposRequeridos.forEach(campo => {
        const block = document.querySelector(`.question-block[data-field="${campo}"]`);
        const valido = campo === 'tramite'
            ? document.getElementById('tramite').value !== ''
            : document.querySelector(`input[name="${campo}"]:checked`) !== null;

        if (!valido) {
            block.classList.add('missing');
            if (!primerFaltante) primerFaltante = block;
        } else {
            block.classList.remove('missing');
        }
    });

    if (primerFaltante) {
        e.preventDefault();
        primerFaltante.scrollIntoView({ behavior: 'smooth', block: 'center' });
        Swal.fire({
            icon: 'warning',
            title: 'Faltan preguntas por responder',
            text: 'Por favor complete los campos resaltados antes de enviar su evaluación.',
            confirmButtonColor: '#004884'
        });
    }
});

actualizarProgreso();
</script>
</body>
</html>