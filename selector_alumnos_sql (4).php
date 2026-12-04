<?php
declare(strict_types=1);
session_start();

/*
 * Selector de alumnos y equipos - PHP + sesiones.
 * Requiere PHP 7.4 o superior. Guarda los datos en la sesión del navegador.
 * Las fotos se almacenan como Data URL en la sesión; para grupos grandes conviene usar archivos.
 */
if (!isset($_SESSION['selected_ids'])) $_SESSION['selected_ids'] = [];
if (!isset($_SESSION['teams'])) $_SESSION['teams'] = [];
if (!isset($_SESSION['selected_teams'])) $_SESSION['selected_teams'] = [];
if (!isset($_SESSION['limit'])) $_SESSION['limit'] = 5;
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

/* Conexión a la base de datos local de XAMPP/phpMyAdmin.
   Si tu usuario o contraseña de MySQL son diferentes, cámbialos aquí. */
$dbHost = '127.0.0.1';
$dbName = 'calificaciones';
$dbUser = 'root';
$dbPass = '';
$students = [];
$dbError = '';
try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $rows = $pdo->query('SELECT * FROM alumnos')->fetchAll();
    foreach ($rows as $row) {
        $lower = array_change_key_case($row, CASE_LOWER);
        $idKey = null;
        foreach (['id', 'id_alumno', 'idalumno', 'matricula', 'no_control', 'numero_control'] as $candidate) {
            if (array_key_exists($candidate, $lower)) { $idKey = $candidate; break; }
        }
        $nameKey = null;
        foreach (['nombre_completo', 'nombrecompleto', 'nombre', 'name', 'alumno', 'estudiante'] as $candidate) {
            if (array_key_exists($candidate, $lower)) { $nameKey = $candidate; break; }
        }
        $id = $idKey !== null ? (int)$lower[$idKey] : null;
        if ($nameKey !== null) {
            $name = trim((string)$lower[$nameKey]);
            foreach (['apellido_paterno', 'apellidopaterno', 'apellido_materno', 'apellidomaterno'] as $surnameKey) {
                if (isset($lower[$surnameKey]) && trim((string)$lower[$surnameKey]) !== '') $name .= ' ' . trim((string)$lower[$surnameKey]);
            }
        } else {
            $name = '';
            foreach ($row as $key => $value) {
                if (stripos((string)$key, 'nombre') !== false || stripos((string)$key, 'alumno') !== false) {
                    if (is_scalar($value) && trim((string)$value) !== '') { $name = trim((string)$value); break; }
                }
            }
        }
        if ($id === null || $id <= 0) {
            // Si la tabla no tiene una columna ID reconocible, se usa una clave estable basada en el nombre.
            $id = (int)(sprintf('%u', crc32(mb_strtolower($name, 'UTF-8'))) % 2000000000) + 1;
        }
        if ($name !== '') $students[] = ['id' => $id, 'name' => $name, 'photo' => ''];
    }
} catch (Throwable $ex) {
    $dbError = 'No se pudo leer la tabla calificaciones.alumnos. Verifica la conexión y los nombres de las columnas.';
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function redirect_self(): never {
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}
function flash(string $message, string $type = 'info'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
function get_student_index(array $students, int $id): int {
    foreach ($students as $i => $student) if ((int)$student['id'] === $id) return $i;
    return -1;
}
function valid_image_upload(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('No se pudo subir la imagen.');
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) throw new RuntimeException('La foto debe pesar máximo 3 MB.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) throw new RuntimeException('Usa una imagen JPG, PNG, GIF o WEBP.');
    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file['tmp_name']));
}
function initials(string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $result = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            preg_match('/^./us', $part, $m);
            $result .= mb_strtoupper($m[0] ?? substr($part, 0, 1), 'UTF-8');
        }
    }
    return $result ?: '?';
}
function mix_array(array $items): array {
    shuffle($items);
    return $items;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('La sesión de seguridad expiró. Recarga la página e inténtalo de nuevo.');
        }
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'set_limit') {
            $newLimit = filter_var($_POST['student_limit'] ?? null, FILTER_VALIDATE_INT);
            if ($newLimit === false || $newLimit < 1) throw new RuntimeException('El límite debe ser un número entero mayor que cero.');
            if ($students && $newLimit > count($students)) throw new RuntimeException('El límite no puede ser mayor que la cantidad de alumnos registrados (' . count($students) . ').');
            $_SESSION['limit'] = $newLimit;
            flash('Límite actualizado a ' . $newLimit . ' alumnos.', 'success');
        } elseif ($action === 'draw_student') {
            // La selección de alumnos debe ser independiente del sorteo de equipos.
            unset($_SESSION['last_team']);
            $limit = (int)$_SESSION['limit'];
            if (count($_SESSION['selected_ids']) >= $limit) throw new RuntimeException("Ya se alcanzó el límite de {$limit} alumnos seleccionados.");
            $available = array_values(array_filter($students, fn($s) => !in_array((int)$s['id'], $_SESSION['selected_ids'], true)));
            if (!$available) throw new RuntimeException('No quedan alumnos disponibles. Agrega alumnos o reinicia las selecciones.');
            $winner = $available[random_int(0, count($available) - 1)];
            $_SESSION['selected_ids'][] = (int)$winner['id'];
            $_SESSION['last_winner'] = (int)$winner['id'];
            unset($_SESSION['last_team']);
        } elseif ($action === 'reset_students') {
            $_SESSION['selected_ids'] = [];
            unset($_SESSION['last_winner']);
            flash('Las selecciones de alumnos se reiniciaron.', 'success');
        } elseif ($action === 'create_teams') {
            $size = filter_var($_POST['team_size'] ?? null, FILTER_VALIDATE_INT);
                        if (!$students) throw new RuntimeException('No hay alumnos en la tabla SQL para crear equipos.');
            if ($size === false || $size < 1) throw new RuntimeException('Escribe una cantidad válida de alumnos por equipo.');
            if ($size > count($students)) throw new RuntimeException('No puedes formar equipos más grandes que la lista de alumnos.');
            $shuffled = mix_array($students);
            $teams = [];
            foreach (array_chunk($shuffled, $size) as $team) $teams[] = array_map(fn($s) => (int)$s['id'], $team);
            $_SESSION['teams'] = $teams;
            $_SESSION['selected_teams'] = [];
            unset($_SESSION['last_team'], $_SESSION['last_winner']);
            flash('Equipos creados correctamente.', 'success');
        } elseif ($action === 'draw_team') {
            // Al sortear un equipo, no mostrar el resultado anterior de un alumno.
            unset($_SESSION['last_winner']);
            $teams = $_SESSION['teams'];
            if (!$teams) throw new RuntimeException('Primero crea los equipos.');
            $available = array_values(array_filter(array_keys($teams), fn($i) => !in_array($i, $_SESSION['selected_teams'], true)));
            if (!$available) throw new RuntimeException('Todos los equipos ya participaron. Reinicia el sorteo de equipos.');
            $index = $available[random_int(0, count($available) - 1)];
            $_SESSION['selected_teams'][] = $index;
            $_SESSION['last_team'] = $index;
            unset($_SESSION['last_winner']);
        } elseif ($action === 'reset_teams') {
            $_SESSION['selected_teams'] = [];
            unset($_SESSION['last_team']);
            flash('El sorteo de equipos se reinició.', 'success');
        } else {
            throw new RuntimeException('Acción no reconocida.');
        }
    } catch (Throwable $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect_self();
}

$validStudentIds = array_map(fn($s) => (int)$s['id'], $students);
$_SESSION['selected_ids'] = array_values(array_intersect(array_map('intval', $_SESSION['selected_ids']), $validStudentIds));
$selectedIds = $_SESSION['selected_ids'];
$limit = (int)$_SESSION['limit'];
$teams = $_SESSION['teams'];
$selectedTeams = $_SESSION['selected_teams'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
// Mostrar el resultado del sorteo una sola vez; al actualizar o abrir de nuevo,
// no se volverán a mostrar ventanas de sorteos anteriores.
$lastWinner = null;
if (isset($_SESSION['last_winner'])) {
    $idx = get_student_index($students, (int)$_SESSION['last_winner']);
    if ($idx >= 0) $lastWinner = $students[$idx];
    unset($_SESSION['last_winner']);
}
$lastTeamIndex = isset($_SESSION['last_team']) ? (int)$_SESSION['last_team'] : null;
$lastTeam = ($lastTeamIndex !== null && isset($teams[$lastTeamIndex])) ? $teams[$lastTeamIndex] : null;
unset($_SESSION['last_team']);
function student_by_id(array $students, int $id): ?array {
    foreach ($students as $s) if ((int)$s['id'] === $id) return $s;
    return null;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Selector aleatorio de alumnos - PHP</title>
<style>

  :root { --olive:#173b2d; --olive2:#24543f; --gold:#e5b650; --gold-light:#ffd783; --ink:#101b18; --paper:#f3f1e8; --slate:#36434a; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:Arial,Helvetica,sans-serif; color:#17221d; min-height:100vh; background:linear-gradient(135deg,#d9ddcf,#f3f1e8 48%,#c6d0c3); }
  header { text-align:center; padding:26px 16px 22px; color:#fff; background:linear-gradient(110deg,#6d1f38,#6d1f38 58%,#101b18); border-bottom:5px solid var(--gold); box-shadow:0 5px 18px #101b1840; position:relative; overflow:hidden; }
  header:before { content:""; position:absolute; inset:0; opacity:.12; background:repeating-linear-gradient(135deg,transparent 0 18px,#9ca98f 18px 30px,transparent 30px 45px); pointer-events:none; }
  .school-logo { position:absolute; left:22px; top:50%; transform:translateY(-50%); width:92px; height:92px; object-fit:contain; background:#fff; border-radius:8px; padding:4px; z-index:2; }
  header h1, header p { margin-left:105px; margin-right:12px; }
  @media(max-width:560px) {
    .school-logo { width:62px; height:62px; left:10px; top:12px; transform:none; }
    header { padding:86px 12px 18px; }
    header h1, header p { margin-left:0; margin-right:0; }
    header p { letter-spacing:1px; font-size:.85rem; }
  }
  header h1 { position:relative; margin:0 0 8px; font-size:clamp(1.45rem,4vw,2.35rem); letter-spacing:1px; text-transform:uppercase; }
  header p { position:relative; margin:0; color:var(--gold-light); font-weight:800; letter-spacing:2px; }
  main { width:min(1150px,94%); margin:24px auto 40px; }
  .panel { background:#ffffffed; border:1px solid #c6cbbf; border-top:4px solid var(--olive2); border-radius:13px; padding:20px; margin-bottom:20px; box-shadow:0 10px 30px #18251b1a; }
  h2 { margin:0 0 15px; color:var(--olive); text-transform:uppercase; letter-spacing:.4px; }
  .controls { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:12px; align-items:end; }
  label { display:block; font-weight:700; font-size:.93rem; margin-bottom:6px; color:#26382f; }
  input,button { font:inherit; }
  input[type="text"], input[type="number"], input[type="file"] { width:100%; padding:12px; border:1px solid #aeb8ad; border-radius:7px; background:#fff; }
  input:focus { outline:3px solid #e9cb83; border-color:#8b6b22; }
  button { border:1px solid transparent; border-radius:7px; padding:12px 16px; font-weight:800; cursor:pointer; transition:transform .15s,filter .15s; text-transform:uppercase; }
  button:hover { filter:brightness(1.06); transform:translateY(-1px); }
  button:focus-visible { outline:3px solid #6d1f38; outline-offset:2px; }
  .primary { color:#172019; background:linear-gradient(100deg,#fff,#fff); border-color:#6d1f38; }
  .pink { color:white; background:linear-gradient(100deg,#6D1F38,#123628); border-color:#0d2a20; }
  .muted { color:#fff; background:#3c494f; border-color:#27343a; }
  .danger { color:#862d25; background:#fbe7df; border-color:#e6b8ab; padding:8px 10px; }
  .actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:14px; }
  .hint { color:#5e6a60; font-size:.9rem; margin:10px 0 0; }
  .stats { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px; }
  .stat { background:#e5ebdf; border-left:4px solid var(--gold); border-radius:6px; padding:10px 14px; color:#244431; font-weight:800; }
  .student-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(190px,1fr)); gap:14px; }
  .student-card { background:#fff; border:1px solid #cbd0c8; border-radius:9px; padding:14px; text-align:center; position:relative; }
  .student-card.selected { border:2px solid #2d6849; background:#edf5eb; }
  .photo { width:104px; height:104px; border-radius:8px; margin:0 auto 10px; display:flex; align-items:center; justify-content:center; overflow:hidden; background:linear-gradient(135deg,#d9dfd3,#aebbad); color:#173b2d; font-weight:800; font-size:1.8rem; border:3px solid #c9a24a; }
  .photo img { width:100%; height:100%; object-fit:cover; }
  .student-card h3 { margin:7px 0; overflow-wrap:anywhere; }
  .student-card small { color:#476451; font-weight:700; }
  .student-card .card-actions { margin-top:10px; display:flex; gap:6px; justify-content:center; flex-wrap:wrap; }
  .card-actions button { font-size:.75rem; padding:8px 10px; }
  .empty { text-align:center; padding:28px 10px; color:#647067; border:2px dashed #aeb8ad; border-radius:9px; }
  .selected-list { display:flex; gap:9px; flex-wrap:wrap; padding:0; list-style:none; }
  .selected-list li { background:#e1ecdf; color:#1c5135; border:1px solid #b8cfb7; padding:9px 12px; border-radius:5px; font-weight:700; }
  .overlay { position:fixed; inset:0; z-index:20; background:#07120fe8; display:none; align-items:center; justify-content:center; padding:18px; }
  .overlay.show { display:flex; }
  .modal { width:min(520px,100%); background:linear-gradient(145deg,#f9f8f0,#e5e8dc); border:4px solid var(--gold); border-radius:15px; padding:28px; text-align:center; box-shadow:0 25px 80px #0009; animation:pop .25s ease-out; }
  @keyframes pop { from { opacity:0; transform:scale(.85); } to { opacity:1; transform:scale(1); } }
  .modal .photo { width:150px; height:150px; font-size:2.4rem; border-radius:9px; }
  .modal.rolling { animation: suspense .22s ease-in-out infinite alternate; }
  .modal.rolling .photo { animation: roulettePhoto .35s ease-in-out infinite alternate; filter: saturate(1.2); }
  .modal.revealed .photo { animation: winnerReveal .7s cubic-bezier(.2,1.6,.4,1) both; box-shadow:0 0 0 7px #e5b65055, 0 0 28px #e5b650; }
  .modal.revealed .ribbon { animation: ribbonReveal .55s ease-out both; }
  @keyframes suspense { from { transform:scale(.99) rotate(-.4deg); } to { transform:scale(1.01) rotate(.4deg); } }
  @keyframes roulettePhoto { from { transform:scale(.96) rotate(-3deg); } to { transform:scale(1.04) rotate(3deg); } }
  @keyframes winnerReveal { 0% { transform:scale(.45) rotate(-12deg); opacity:.25; } 70% { transform:scale(1.12) rotate(4deg); } 100% { transform:scale(1) rotate(0); opacity:1; } }
  @keyframes ribbonReveal { 0% { transform:translateY(-18px); opacity:0; } 100% { transform:translateY(0); opacity:1; } }
  @media (prefers-reduced-motion: reduce) { .modal.rolling, .modal.rolling .photo, .modal.revealed .photo, .modal.revealed .ribbon { animation:none; } }
  .modal h2 { font-size:1.7rem; margin:10px 0; }
  .ribbon { display:inline-block; background:#173b2d; color:#ffd783; border:1px solid #c49a3c; border-radius:4px; padding:9px 14px; font-weight:900; margin-bottom:15px; letter-spacing:1px; }
  .modal p { color:#536258; }
  footer { text-align:center; padding:0 15px 25px; color:#34463a; font-size:.85rem; }
  @media(max-width:500px) { .panel { padding:15px; } .student-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px; } .student-card { padding:10px 7px; } .photo { width:82px;height:82px; } }

  /* Función añadida: creación de equipos */
  .teams-result { margin-top:20px; }
  .teams-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:12px; }
  .team-card { background:#fff; border:1px solid #cbd0c8; border-top:4px solid var(--gold); border-radius:9px; padding:14px; }
  .team-title { display:flex; justify-content:space-between; gap:8px; align-items:center; color:var(--olive); margin-bottom:10px; font-weight:900; }
  .team-title small { color:#5e6a60; font-weight:700; }
  .team-member { background:#e5ebdf; border-radius:6px; padding:9px 10px; margin-top:7px; overflow-wrap:anywhere; }
  .team-modal-label { text-align:left; margin-top:16px; }
  .team-winner-members { margin:14px 0 4px; padding:0; list-style:none; }
  .team-winner-members li { background:#e5ebdf; border-radius:6px; padding:8px; margin:6px 0; font-weight:700; }


.notice { padding:12px 14px; margin:0 0 18px; border-radius:8px; font-weight:700; }
.notice.success { background:#e1ecdf; color:#1c5135; border:1px solid #b8cfb7; }
.notice.error { background:#fbe7df; color:#862d25; border:1px solid #e6b8ab; }
.notice.winner { background:#fff0c9; color:#5c4511; border:1px solid #e5b650; }
.notice.team_winner { background:#e8e2f4; color:#43315f; border:1px solid #b7a6d7; }
.inline-form { display:inline; }
.photo-upload { display:none; }
.student-card .card-actions form { display:inline; }

  .limit-form { display:flex; flex-wrap:wrap; align-items:end; gap:10px; margin:16px 0; padding:14px; border:1px solid #d8dfd2; border-radius:10px; background:#f7f9f5; }
  .limit-form label { font-weight:800; color:var(--olive); }
  .limit-form input[type="number"] { width:110px; padding:10px; border:1px solid #cbd0c8; border-radius:7px; font:inherit; }

</style>
</head>
<body>
<header>
<img class="school-logo" src="data:image/webp;base64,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" alt="Logotipo del Bachillerato Militarizado Reynosa">
  <h1> Bachillerato Estatal Tecnologico de Reynosa</h1>
  <p>DISCIPLINA • HONRADEZ • IGUALDAD</p>
</header>
<main>
<?php if ($dbError !== ''): ?>
  <div class="notice error" role="alert"><?= e($dbError) ?> Revisa que MySQL esté iniciado y que la base de datos se llame <strong>calificaciones</strong> y la tabla <strong>alumnos</strong>.</div>
<?php endif; ?>
<?php if ($flash): ?>
  <div class="notice <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<section class="panel">
  <h2>🎲 Selección y equipos</h2>
  <div class="stats"><div class="stat">Alumnos cargados desde SQL: <span><?= count($students) ?></span></div>
  <div class="stat">Seleccionados: <span><?= count($selectedIds) ?></span>/<span><?= $limit ?></span></div>
  <div class="stat">Disponibles: <span><?= count(array_filter($students, fn($s) => !in_array((int)$s['id'], $selectedIds, true))) ?></span></div></div>
  <form method="post" class="limit-form">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="set_limit">
    <label for="student_limit">Límite de alumnos a seleccionar</label>
    <input id="student_limit" name="student_limit" type="number" min="1" <?= count($students) ? 'max="' . count($students) . '"' : '' ?> value="<?= $limit ?>" required>
    <button class="primary" type="submit">Guardar límite</button>
  </form>
  <div class="actions">
    <form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="draw_student"><button class="pink" type="submit">🎲 Seleccionar alumno al azar</button></form>
    <form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="reset_students"><button class="muted" type="submit">↻ Reiniciar selecciones</button></form>
    <button class="pink" type="button" id="openTeamsBtn">👥 Crear equipos</button>
  </div>
  <p class="hint">La lista se obtiene directamente de la tabla SQL <strong>calificaciones.alumnos</strong>. Cuando agregues alumnos en phpMyAdmin, aparecerán al actualizar esta página.</p>
</section>

<section class="panel">
  <h2>📋 Lista de alumnos</h2>
  <div class="stats">
    <div class="stat">Alumnos: <span><?= count($students) ?></span></div>
    <div class="stat">Seleccionados: <span><?= count($selectedIds) ?></span>/<span><?= $limit ?></span></div>
    <div class="stat">Disponibles: <span><?= count(array_filter($students, fn($s) => !in_array((int)$s['id'], $selectedIds, true))) ?></span></div>
  </div>
  <div class="student-grid">
  <?php if (!$students): ?>
    <div class="empty" style="grid-column:1/-1">Agrega los nombres de tus alumnos para comenzar.</div>
  <?php else: foreach ($students as $student): $isSelected = in_array((int)$student['id'], $selectedIds, true); ?>
    <article class="student-card <?= $isSelected ? 'selected' : '' ?>">
      <div class="photo"><?= e(initials($student['name'])) ?></div>
      <h3><?= e($student['name']) ?></h3>
      <small><?= $isSelected ? '✓ Ya seleccionado' : 'Pendiente' ?></small>
    </article>
  <?php endforeach; endif; ?>
  </div>
</section>

<section class="panel">
  <h2>✅ Registro de seleccionados</h2>
  <p class="hint">Aquí aparecerán en orden los alumnos que hayan salido sorteados.</p>
  <?php if (!$selectedIds): ?><div class="empty">Todavía no se ha seleccionado ningún alumno.</div>
  <?php else: ?><ol class="selected-list"><?php foreach ($selectedIds as $id): $s = student_by_id($students, (int)$id); if ($s): ?><li><?= e($s['name']) ?></li><?php endif; endforeach; ?></ol><?php endif; ?>
</section>

<section class="panel teams-result" id="teamsPanel" <?= $teams ? '' : 'hidden' ?>>
  <h2>👥 Equipos creados</h2>
  <p class="hint"><?= count($students) ?> alumnos distribuidos aleatoriamente en <?= count($teams) ?> equipos.</p>
  <div class="actions">
    <form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="draw_team"><button class="pink" type="submit">🎲 Seleccionar equipo al azar</button></form>
    <form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="reset_teams"><button class="muted" type="submit">↻ Reiniciar sorteo de equipos</button></form>
  </div>
  <div class="teams-grid">
  <?php foreach ($teams as $i => $team): ?>
    <article class="team-card"><div class="team-title"><span>Equipo <?= $i + 1 ?></span><small><?= count($team) ?> <?= count($team) === 1 ? 'alumno' : 'alumnos' ?><?= in_array($i, $selectedTeams, true) ? ' • Sorteado' : '' ?></small></div>
    <?php foreach ($team as $id): $s = student_by_id($students, (int)$id); if ($s): ?><div class="team-member"><?= e($s['name']) ?></div><?php endif; endforeach; ?>
    </article>
  <?php endforeach; ?>
  </div>
</section>

</main>
<footer>Formando jóvenes con valores, para un mejor futuro. • Los alumnos se leen desde la base de datos MySQL calificaciones.alumnos.</footer>

<?php if ($lastWinner): ?>
<div class="overlay show" role="dialog" aria-modal="true">
  <div class="modal revealed">
    <div class="ribbon">🎉 ¡ALUMNO SELECCIONADO!</div>
    <div class="photo"><?php if ($lastWinner['photo']): ?><img src="<?= e($lastWinner['photo']) ?>" alt="Foto de <?= e($lastWinner['name']) ?>"><?php else: ?><?= e(initials($lastWinner['name'])) ?><?php endif; ?></div>
    <h2><?= e($lastWinner['name']) ?></h2>
    <p>🎉 Selección <?= count($selectedIds) ?> de <?= $limit ?></p>
    <button class="primary" type="button" onclick="this.closest('.overlay').remove()">Continuar</button>
  </div>
</div>
<?php endif; ?>
<?php if ($lastTeam !== null): ?>
<div class="overlay show" role="dialog" aria-modal="true">
  <div class="modal revealed">
    <div class="ribbon">🏆 ¡EQUIPO SELECCIONADO!</div>
    <div class="photo">🏆</div><h2>¡Equipo <?= $lastTeamIndex + 1 ?>!</h2>
    <p>Participación <?= count($selectedTeams) ?> de <?= count($teams) ?></p>
    <ul class="team-winner-members"><?php foreach ($lastTeam as $id): $s = student_by_id($students, (int)$id); if ($s): ?><li><?= e($s['name']) ?></li><?php endif; endforeach; ?></ul>
    <button class="primary" type="button" onclick="this.closest('.overlay').remove()">Continuar</button>
  </div>
</div>
<?php endif; ?>

<div id="teamsOverlay" class="overlay" role="dialog" aria-modal="true" aria-labelledby="teamsModalTitle">
  <div class="modal"><div class="ribbon">👥 ORGANIZACIÓN DE EQUIPOS</div><h2 id="teamsModalTitle">Crear equipos</h2><p>Elige cuántos alumnos tendrá cada equipo.</p>
    <form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="create_teams">
      <label class="team-modal-label" for="team_size">Alumnos por equipo</label><input id="team_size" name="team_size" type="number" min="1" step="1" placeholder="Ej. 4" required>
      <div class="actions" style="justify-content:center"><button class="muted" type="button" id="cancelTeamsBtn">Cancelar</button><button class="primary" type="submit">Crear equipos</button></div>
    </form>
  </div>
</div>
<script>
document.getElementById('openTeamsBtn').addEventListener('click', function () {
  document.getElementById('teamsOverlay').classList.add('show');
  document.getElementById('team_size').focus();
});
document.getElementById('cancelTeamsBtn').addEventListener('click', function () {
  document.getElementById('teamsOverlay').classList.remove('show');
});
document.getElementById('teamsOverlay').addEventListener('click', function (event) {
  if (event.target === this) this.classList.remove('show');
});
document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') document.getElementById('teamsOverlay').classList.remove('show');
});
</script>
</body>
</html>
