<?php
/**
 * Selector aleatorio de alumnos
 * Bachillerato Estatal Tecnológico de Reynosa
 * Archivo PHP listo para servir en Apache/Nginx con PHP.
 */
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Selector aleatorio de alumnos</title>
<style>
  :root { --olive:#173b2d; --olive2:#24543f; --gold:#e5b650; --gold-light:#ffd783; --ink:#101b18; --paper:#f3f1e8; --slate:#36434a; --red:#8b1a1a; --red2:#a82222; --red-dark:#5c0f0f; --red-light:#c94a4a; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:Arial,Helvetica,sans-serif; color:#17221d; min-height:100vh; background:linear-gradient(135deg,#d9ddcf,#f3f1e8 48%,#c6d0c3); }
  header { text-align:center; padding:26px 16px 22px; color:#fff; background:linear-gradient(110deg,#3d0a0a,#8b1a1a 58%,#5c0f0f); border-bottom:5px solid #c94a4a; box-shadow:0 5px 18px #3d0a0a40; position:relative; overflow:hidden; }
  header:before { content:""; position:absolute; inset:0; opacity:.12; background:repeating-linear-gradient(135deg,transparent 0 18px,#a85a5a 18px 30px,transparent 30px 45px); pointer-events:none; }
  .school-logo { position:absolute; left:22px; top:50%; transform:translateY(-50%); width:92px; height:92px; object-fit:contain; background:#fff; border-radius:8px; padding:4px; z-index:2; }
  header h1, header p { margin-left:105px; margin-right:12px; }
  @media(max-width:560px) {
    .school-logo { width:62px; height:62px; left:10px; top:12px; transform:none; }
    header { padding:86px 12px 18px; }
    header h1, header p { margin-left:0; margin-right:0; }
    header p { letter-spacing:1px; font-size:.85rem; }
  }
  header h1 { position:relative; margin:0 0 8px; font-size:clamp(1.45rem,4vw,2.35rem); letter-spacing:1px; text-transform:uppercase; }
  header p { position:relative; margin:0; color:#ffb3b3; font-weight:800; letter-spacing:2px; }
  main { width:min(1150px,94%); margin:24px auto 40px; }
  .panel { background:#ffffffed; border:1px solid #c6cbbf; border-top:4px solid var(--olive2); border-radius:13px; padding:20px; margin-bottom:20px; box-shadow:0 10px 30px #18251b1a; }
  h2 { margin:0 0 15px; color:var(--olive); text-transform:uppercase; letter-spacing:.4px; }
  .controls { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:12px; align-items:end; }
  label { display:block; font-weight:700; font-size:.93rem; margin-bottom:6px; color:#26382f; }
  input,button { font:inherit; }
  input[type="text"], input[type="number"], input[type="file"] { width:100%; padding:12px; border:1px solid #aeb8ad; border-radius:7px; background:#fff; }
  input:focus { outline:3px solid #c94a4a; border-color:#8b1a1a; }
  button { border:1px solid transparent; border-radius:7px; padding:12px 16px; font-weight:800; cursor:pointer; transition:transform .15s,filter .15s; text-transform:uppercase; }
  button:hover { filter:brightness(1.06); transform:translateY(-1px); }
  button:focus-visible { outline:3px solid #c94a4a; outline-offset:2px; }
  .primary { color:#fff; background:linear-gradient(100deg,#c94a4a,#8b1a1a); border-color:#6b1212; }
  .pink { color:white; background:linear-gradient(100deg,#a82222,#5c0f0f); border-color:#3d0a0a; }
  .muted { color:#fff; background:#5a3a3a; border-color:#3d2525; }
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
  .modal { width:min(520px,100%); background:linear-gradient(145deg,#f9f8f0,#e5e8dc); border:4px solid #8b1a1a; border-radius:15px; padding:28px; text-align:center; box-shadow:0 25px 80px #0009; animation:pop .25s ease-out; }
  @keyframes pop { from { opacity:0; transform:scale(.85); } to { opacity:1; transform:scale(1); } }
  .modal .photo { width:150px; height:150px; font-size:2.4rem; border-radius:9px; }
  .modal.rolling { animation: suspense .22s ease-in-out infinite alternate; }
  .modal.rolling .photo { animation: roulettePhoto .35s ease-in-out infinite alternate; filter: saturate(1.2); }
  .modal.revealed .photo { animation: winnerReveal .7s cubic-bezier(.2,1.6,.4,1) both; box-shadow:0 0 0 7px #c94a4a55, 0 0 28px #c94a4a; }
  .modal.revealed .ribbon { animation: ribbonReveal .55s ease-out both; }
  @keyframes suspense { from { transform:scale(.99) rotate(-.4deg); } to { transform:scale(1.01) rotate(.4deg); } }
  @keyframes roulettePhoto { from { transform:scale(.96) rotate(-3deg); } to { transform:scale(1.04) rotate(3deg); } }
  @keyframes winnerReveal { 0% { transform:scale(.45) rotate(-12deg); opacity:.25; } 70% { transform:scale(1.12) rotate(4deg); } 100% { transform:scale(1) rotate(0); opacity:1; } }
  @keyframes ribbonReveal { 0% { transform:translateY(-18px); opacity:0; } 100% { transform:translateY(0); opacity:1; } }
  @media (prefers-reduced-motion: reduce) { .modal.rolling, .modal.rolling .photo, .modal.revealed .photo, .modal.revealed .ribbon { animation:none; } }
  .modal h2 { font-size:1.7rem; margin:10px 0; }
  .ribbon { display:inline-block; background:#8b1a1a; color:#ffd0d0; border:1px solid #c94a4a; border-radius:4px; padding:9px 14px; font-weight:900; margin-bottom:15px; letter-spacing:1px; }
  .modal p { color:#536258; }
  footer { text-align:center; padding:0 15px 25px; color:#34463a; font-size:.85rem; }
  @media(max-width:500px) { .panel { padding:15px; } .student-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px; } .student-card { padding:10px 7px; } .photo { width:82px;height:82px; } }

  /* Función añadida: creación de equipos */
  .teams-result { margin-top:20px; }
  .teams-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:12px; }
  .team-card { background:#fff; border:1px solid #cbd0c8; border-top:4px solid #8b1a1a; border-radius:9px; padding:14px; }
  .team-title { display:flex; justify-content:space-between; gap:8px; align-items:center; color:var(--olive); margin-bottom:10px; font-weight:900; }
  .team-title small { color:#5e6a60; font-weight:700; }
  .team-member { background:#e5ebdf; border-radius:6px; padding:9px 10px; margin-top:7px; overflow-wrap:anywhere; }
  .team-modal-label { text-align:left; margin-top:16px; }
  .team-winner-members { margin:14px 0 4px; padding:0; list-style:none; }
  .team-winner-members li { background:#e5ebdf; border-radius:6px; padding:8px; margin:6px 0; font-weight:700; }

</style>
</head>
<body>
<header>
  <img class="school-logo" src="data:image/webp;base64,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" alt="Logotipo del Bachillerato Militarizado Reynosa">
  <h1> Bachillerato Estatal Tecnologico de Reynosa</h1>
  <p>DISCIPLINA • HONRADEZ • IGUALDAD</p>
</header>
<main>
  <section class="panel">
    <h2>Configuración de selección</h2>
    <div class="controls">
      <div>
        <label for="studentName">Nombre del alumno</label>
        <input id="studentName" type="text" placeholder="Ej. María López" maxlength="80">
      </div>
      <div>
        <label for="studentPhoto">Foto del alumno (opcional)</label>
        <input id="studentPhoto" type="file" accept="image/*">
      </div>
      <div>
        <label for="limit">Límite de alumnos seleccionados</label>
        <input id="limit" type="number" min="1" max="500" value="5">
      </div>
    </div>
    <div class="actions">
      <button class="primary" id="addBtn">Agregar alumno</button>
      <button class="pink" id="drawBtn">Seleccionar al azar</button>
      <button class="muted" id="resetBtn">Reiniciar selecciones</button>
      <button class="pink" id="openTeamsBtn" type="button">Crear equipos</button>
    </div>
    <p class="hint">Puedes agregar fotos desde tu computadora. Si no agregas una, se mostrará un espacio con las iniciales del alumno. Las selecciones no se repiten hasta reiniciar.</p>
  </section>

  <section class="panel">
    <h2>Lista de cadetes / alumnos</h2>
    <div class="stats">
      <div class="stat">Alumnos: <span id="totalCount">0</span></div>
      <div class="stat">Seleccionados: <span id="selectedCount">0</span>/<span id="limitLabel">5</span></div>
      <div class="stat">Disponibles: <span id="availableCount">0</span></div>
    </div>
    <div id="studentGrid" class="student-grid"></div>
  </section>

  <section class="panel">
    <h2>Registro de seleccionados</h2>
    <p class="hint">Aquí aparecerán en orden los alumnos que hayan salido sorteados.</p>
    <ol id="selectedList" class="selected-list"></ol>
    <div id="selectedEmpty" class="empty">Todavía no se ha seleccionado ningún alumno.</div>
  </section>

  <!-- Sección añadida para mostrar los equipos creados -->
  <section class="panel teams-result" id="teamsPanel" hidden>
    <h2>Equipos creados</h2>
    <p class="hint" id="teamsSummary"></p>
    <div class="actions"><button class="pink" id="drawTeamBtn" type="button">Seleccionar equipo al azar</button><button class="muted" id="resetTeamsBtn" type="button">Reiniciar sorteo de equipos</button></div>
    <div class="teams-grid" id="teamsGrid"></div>
  </section>
</main>
<footer>Formando jóvenes con valores, para un mejor futuro. • La lista no se guarda al cerrar o recargar la página.</footer>

<div id="overlay" class="overlay" role="dialog" aria-modal="true" aria-labelledby="winnerName">
  <div class="modal">
    <div class="ribbon">¡ALUMNO SELECCIONADO!</div>
    <div id="winnerPhoto" class="photo">?</div>
    <h2 id="winnerName">Nombre del alumno</h2>
    <p id="winnerNumber"></p>
    <button class="primary" id="closeModal">Continuar</button>
  </div>
</div>

<!-- Ventana añadida para configurar la creación de equipos -->
<div id="teamsOverlay" class="overlay" role="dialog" aria-modal="true" aria-labelledby="teamsModalTitle">
  <div class="modal">
    <div class="ribbon">ORGANIZACIÓN DE EQUIPOS</div>
    <h2 id="teamsModalTitle">Crear equipos</h2>
    <p>Elige cuántos alumnos tendrá cada equipo.</p>
    <label class="team-modal-label" for="teamSize">Alumnos por equipo</label>
    <input id="teamSize" type="number" min="1" step="1" placeholder="Ej. 4">
    <div class="actions" style="justify-content:center">
      <button class="muted" id="cancelTeamsBtn" type="button">Cancelar</button>
      <button class="primary" id="createTeamsBtn" type="button">Crear equipos</button>
    </div>
  </div>
</div>

<!-- Ventana de resultado para el sorteo aleatorio de equipos -->
<div id="teamWinnerOverlay" class="overlay" role="dialog" aria-modal="true" aria-labelledby="teamWinnerName">
  <div class="modal" id="teamWinnerModal">
    <div class="ribbon">¡EQUIPO SELECCIONADO!</div>
    <div id="teamWinnerPhoto" class="photo">EQ</div>
    <h2 id="teamWinnerName">Equipo seleccionado</h2>
    <p id="teamWinnerNumber"></p>
    <ul id="teamWinnerMembers" class="team-winner-members"></ul>
    <button class="primary" id="closeTeamWinnerBtn" type="button">Continuar</button>
  </div>
</div>

<script>
const API = 'api.php';
  let students = [];
  let selectedIds = [];
  let createdTeams = [];
  const selectedTeamIndexes = [];
  let teamDrawingInProgress = false;
  let drawingInProgress = false;
  const $ = id => document.getElementById(id);

  async function api(action, data = null) {
    const opts = { method: data ? 'POST' : 'GET' };
    let url = API + '?action=' + encodeURIComponent(action);
    if (data) {
      opts.headers = { 'Content-Type': 'application/json' };
      opts.body = JSON.stringify({ action, ...data });
    }
    const res = await fetch(url, opts);
    const json = await res.json().catch(() => ({ ok: false, error: 'Respuesta inválida del servidor' }));
    if (!json.ok) {
      throw new Error(json.error || 'Error en la API');
    }
    return json;
  }

  function initials(name) {
    return name.trim().split(/\s+/).slice(0, 2).map(part => part[0] || '').join('').toUpperCase();
  }
  function photoMarkup(student) {
    if (student.photo) return `<img src="${student.photo}" alt="Foto de ${escapeHtml(student.name)}">`;
    return escapeHtml(initials(student.name) || '?');
  }
  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
  }

  function render() {
    const grid = $('studentGrid');
    grid.innerHTML = '';
    if (!students.length) {
      grid.innerHTML = '<div class="empty" style="grid-column:1/-1">Agrega los nombres de tus alumnos para comenzar.</div>';
    } else {
      students.forEach(student => {
        const wasSelected = selectedIds.includes(student.id);
        const card = document.createElement('article');
        card.className = 'student-card' + (wasSelected ? ' selected' : '');
        card.innerHTML = `
          <div class="photo">${photoMarkup(student)}</div>
          <h3>${escapeHtml(student.name)}</h3>
          <small>${wasSelected ? 'Ya seleccionado' : 'Pendiente'}</small>
          <div class="card-actions">
            <button class="muted photoBtn" type="button">Cambiar foto</button>
            <button class="danger deleteBtn" type="button">Eliminar</button>
          </div>`;
        card.querySelector('.photoBtn').addEventListener('click', () => choosePhoto(student.id));
        card.querySelector('.deleteBtn').addEventListener('click', () => deleteStudent(student.id));
        grid.appendChild(card);
      });
    }
    const limit = getLimit();
    $('totalCount').textContent = students.length;
    $('selectedCount').textContent = selectedIds.length;
    $('limitLabel').textContent = limit;
    $('availableCount').textContent = students.filter(s => !selectedIds.includes(s.id)).length;
    $('selectedList').innerHTML = '';
    selectedIds.forEach((id, index) => {
      const student = students.find(s => s.id === id);
      if (!student) return;
      const li = document.createElement('li');
      li.textContent = `${index + 1}. ${student.name}`;
      $('selectedList').appendChild(li);
    });
    $('selectedEmpty').style.display = selectedIds.some(id => students.some(s => s.id === id)) ? 'none' : 'block';
  }

  function getLimit() {
    const value = Number.parseInt($('limit').value, 10);
    return Number.isFinite(value) ? Math.min(500, Math.max(1, value)) : 5;
  }

  async function loadStudents() {
    try {
      const data = await api('list');
      students = data.students || [];
      selectedIds = students.filter(s => s.selected).map(s => s.id);
      if (data.limit) {
        $('limit').value = data.limit;
      }
      render();
    } catch (err) {
      alert('No se pudieron cargar los alumnos: ' + err.message);
    }
  }

  async function addStudent() {
    const name = $('studentName').value.trim();
    if (!name) { alert('Escribe el nombre del alumno.'); $('studentName').focus(); return; }

    const file = $('studentPhoto').files[0];
    const send = async (photo) => {
      try {
        const data = await api('add', { name, photo: photo || '' });
        students.push(data.student);
        $('studentName').value = '';
        $('studentPhoto').value = '';
        render();
        $('studentName').focus();
      } catch (err) {
        alert(err.message);
      }
    };

    if (file) {
      if (!file.type.startsWith('image/')) { alert('Selecciona un archivo de imagen.'); return; }
      const reader = new FileReader();
      reader.onload = () => send(reader.result);
      reader.readAsDataURL(file);
    } else {
      send('');
    }
  }

  function choosePhoto(id) {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.addEventListener('change', () => {
      const file = input.files[0];
      if (!file) return;
      if (!file.type.startsWith('image/')) { alert('Selecciona un archivo de imagen.'); return; }
      const reader = new FileReader();
      reader.onload = async () => {
        try {
          await api('update_photo', { id, photo: reader.result });
          const student = students.find(s => s.id === id);
          if (student) {
            student.photo = reader.result;
            render();
          }
        } catch (err) {
          alert(err.message);
        }
      };
      reader.readAsDataURL(file);
    });
    input.click();
  }

  async function deleteStudent(id) {
    const student = students.find(s => s.id === id);
    if (!student) return;
    if (!confirm(`¿Eliminar a ${student.name} de la lista?`)) return;
    try {
      await api('delete', { id });
      students = students.filter(s => s.id !== id);
      const selectedIndex = selectedIds.indexOf(id);
      if (selectedIndex >= 0) selectedIds.splice(selectedIndex, 1);
      render();
    } catch (err) {
      alert(err.message);
    }
  }

  async function drawStudent() {
    if (drawingInProgress) return;
    const limit = getLimit();
    if (selectedIds.length >= limit) {
      alert(`Ya se alcanzó el límite de ${limit} alumnos seleccionados. Puedes aumentar el límite o reiniciar las selecciones.`);
      return;
    }
    const available = students.filter(s => !selectedIds.includes(s.id));
    if (!available.length) {
      alert('Ya todos los alumnos de la lista fueron seleccionados. Agrega más alumnos o reinicia las selecciones.');
      return;
    }

    drawingInProgress = true;
    $('drawBtn').disabled = true;
    $('drawBtn').style.opacity = '.65';
    const winner = available[Math.floor(Math.random() * available.length)];
    const modal = document.querySelector('#overlay .modal');
    modal.classList.remove('revealed');
    modal.classList.add('rolling');
    $('winnerName').textContent = 'Sorteando alumno...';
    $('winnerNumber').textContent = 'Preparando selección';
    $('winnerPhoto').textContent = '?';
    $('overlay').classList.add('show');
    render();

    const roulette = setInterval(() => {
      const candidate = available[Math.floor(Math.random() * available.length)];
      $('winnerName').textContent = candidate.name;
      $('winnerPhoto').innerHTML = photoMarkup(candidate);
    }, 100);

    setTimeout(async () => {
      clearInterval(roulette);
      try {
        await api('set_selected', { id: winner.id, selected: true });
        selectedIds.push(winner.id);
        const st = students.find(s => s.id === winner.id);
        if (st) st.selected = true;
      } catch (err) {
        alert(err.message);
      }
      $('winnerPhoto').innerHTML = photoMarkup(winner);
      $('winnerName').textContent = winner.name;
      $('winnerNumber').textContent = `Selección ${selectedIds.length} de ${limit}`;
      modal.classList.remove('rolling');
      modal.classList.add('revealed');
      drawingInProgress = false;
      $('drawBtn').disabled = false;
      $('drawBtn').style.opacity = '';
      $('closeModal').focus();
      render();
    }, 1600);
  }

  async function resetSelections() {
    if (!selectedIds.length) { alert('Todavía no hay selecciones que reiniciar.'); return; }
    if (!confirm('¿Quieres borrar la lista de seleccionados y permitir que vuelvan a salir?')) return;
    try {
      await api('reset_selections');
      selectedIds.length = 0;
      students.forEach(s => { s.selected = false; });
      render();
    } catch (err) {
      alert(err.message);
    }
  }

  async function saveLimit() {
    const limit = getLimit();
    try {
      await api('set_limit', { limit });
      render();
    } catch (err) {
      // silencioso si falla el límite; la UI sigue
      render();
    }
  }

  $('addBtn').addEventListener('click', addStudent);
  $('drawBtn').addEventListener('click', drawStudent);
  $('resetBtn').addEventListener('click', resetSelections);
  $('closeModal').addEventListener('click', () => {
    if (drawingInProgress) return;
    document.querySelector('#overlay .modal').classList.remove('revealed', 'rolling');
    $('overlay').classList.remove('show');
    if (selectedIds.length < getLimit() && students.some(student => !selectedIds.includes(student.id))) {
      drawStudent();
    }
  });
  $('overlay').addEventListener('click', event => {
    if (event.target === $('overlay') && !drawingInProgress) {
      document.querySelector('#overlay .modal').classList.remove('revealed', 'rolling');
      $('overlay').classList.remove('show');
    }
  });
  $('studentName').addEventListener('keydown', event => { if (event.key === 'Enter') addStudent(); });
  $('limit').addEventListener('change', saveLimit);

  // ===== Equipos (solo en memoria de la sesión del navegador) =====
  function openTeamsModal() {
    if (!students.length) {
      alert('Agrega alumnos a la lista antes de crear equipos.');
      return;
    }
    $('teamsOverlay').classList.add('show');
    $('teamSize').focus();
  }

  function closeTeamsModal() {
    $('teamsOverlay').classList.remove('show');
  }

  function createTeams() {
    const size = Number.parseInt($('teamSize').value, 10);

    if (!Number.isInteger(size) || size < 1) {
      alert('Escribe una cantidad válida de alumnos por equipo.');
      $('teamSize').focus();
      return;
    }

    if (!students.length) {
      alert('No hay alumnos registrados.');
      closeTeamsModal();
      return;
    }

    if (size > students.length) {
      alert('No puedes formar equipos de ' + size +
        ' alumnos porque solo hay ' + students.length + ' alumnos registrados.');
      return;
    }

    const shuffled = [...students];
    for (let i = shuffled.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
    }

    const teams = [];
    for (let i = 0; i < shuffled.length; i += size) {
      teams.push(shuffled.slice(i, i + size));
    }
    createdTeams = teams;
    selectedTeamIndexes.length = 0;
    renderTeams();
    closeTeamsModal();
    $('teamSize').value = '';
    $('teamsPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function renderTeams() {
    const grid = $('teamsGrid');
    grid.innerHTML = '';

    if (!createdTeams.length) {
      $('teamsPanel').hidden = true;
      $('teamsSummary').textContent = '';
      return;
    }

    createdTeams.forEach((team, index) => {
      const card = document.createElement('article');
      card.className = 'team-card';

      const title = document.createElement('div');
      title.className = 'team-title';

      const teamName = document.createElement('span');
      teamName.textContent = 'Equipo ' + (index + 1);

      const count = document.createElement('small');
      count.textContent = team.length + (team.length === 1 ? ' alumno' : ' alumnos');

      title.append(teamName, count);
      card.appendChild(title);

      team.forEach(student => {
        const member = document.createElement('div');
        member.className = 'team-member';
        member.textContent = student.name;
        card.appendChild(member);
      });

      const actions = document.createElement('div');
      actions.className = 'card-actions';
      actions.style.marginTop = '10px';
      const delBtn = document.createElement('button');
      delBtn.className = 'danger';
      delBtn.type = 'button';
      delBtn.textContent = 'Eliminar';
      delBtn.addEventListener('click', () => deleteTeam(index));
      actions.appendChild(delBtn);
      card.appendChild(actions);

      grid.appendChild(card);
    });

    const totalMembers = createdTeams.reduce((sum, t) => sum + t.length, 0);
    $('teamsSummary').textContent = totalMembers +
      ' alumnos en ' + createdTeams.length + ' equipos.';
    $('teamsPanel').hidden = false;
    $('drawTeamBtn').disabled = false;
    $('drawTeamBtn').style.opacity = '';
  }

  function deleteTeam(index) {
    if (index < 0 || index >= createdTeams.length) return;
    const label = 'Equipo ' + (index + 1);
    if (!confirm('¿Eliminar ' + label + ' de la lista?')) return;

    createdTeams.splice(index, 1);

    const nextSelected = [];
    selectedTeamIndexes.forEach(i => {
      if (i < index) nextSelected.push(i);
      else if (i > index) nextSelected.push(i - 1);
    });
    selectedTeamIndexes.length = 0;
    selectedTeamIndexes.push(...nextSelected);

    renderTeams();
  }

  function drawTeam() {
    if (teamDrawingInProgress) return;
    if (!createdTeams.length) {
      alert('Primero crea los equipos para poder sortear uno.');
      return;
    }
    const availableIndexes = createdTeams.map((_, index) => index)
      .filter(index => !selectedTeamIndexes.includes(index));
    if (!availableIndexes.length) {
      alert('Todos los equipos ya participaron. Presiona “Reiniciar sorteo de equipos” para volver a sortearlos.');
      return;
    }

    teamDrawingInProgress = true;
    $('drawTeamBtn').disabled = true;
    $('drawTeamBtn').style.opacity = '.65';
    const winnerIndex = availableIndexes[Math.floor(Math.random() * availableIndexes.length)];
    const modal = $('teamWinnerModal');
    modal.classList.remove('revealed');
    modal.classList.add('rolling');
    $('teamWinnerName').textContent = 'Sorteando equipo...';
    $('teamWinnerNumber').textContent = 'Preparando selección';
    $('teamWinnerPhoto').textContent = 'EQ';
    $('teamWinnerMembers').innerHTML = '';
    $('teamWinnerOverlay').classList.add('show');

    let roulette = setInterval(() => {
      const randomIndex = availableIndexes[Math.floor(Math.random() * availableIndexes.length)];
      $('teamWinnerName').textContent = 'Equipo ' + (randomIndex + 1);
    }, 100);

    setTimeout(() => {
      clearInterval(roulette);
      selectedTeamIndexes.push(winnerIndex);
      const winnerTeam = createdTeams[winnerIndex];
      $('teamWinnerPhoto').textContent = 'EQ';
      $('teamWinnerName').textContent = '¡Equipo ' + (winnerIndex + 1) + '!';
      $('teamWinnerNumber').textContent = `Participación ${selectedTeamIndexes.length} de ${createdTeams.length}`;
      const members = $('teamWinnerMembers');
      winnerTeam.forEach(student => {
        const item = document.createElement('li');
        item.textContent = student.name;
        members.appendChild(item);
      });
      modal.classList.remove('rolling');
      modal.classList.add('revealed');
      teamDrawingInProgress = false;
      $('drawTeamBtn').disabled = false;
      $('drawTeamBtn').style.opacity = '';
      $('closeTeamWinnerBtn').focus();
    }, 1600);
  }

  function closeTeamWinner() {
    if (teamDrawingInProgress) return;
    $('teamWinnerModal').classList.remove('revealed', 'rolling');
    $('teamWinnerOverlay').classList.remove('show');
  }

  function resetTeamDraw() {
    if (!createdTeams.length) { alert('Primero crea los equipos.'); return; }
    if (!selectedTeamIndexes.length) { alert('Todavía no se ha sorteado ningún equipo.'); return; }
    if (!confirm('¿Quieres permitir que todos los equipos puedan volver a salir sorteados?')) return;
    selectedTeamIndexes.length = 0;
    alert('Sorteo de equipos reiniciado. Todos los equipos están disponibles.');
  }

  $('drawTeamBtn').addEventListener('click', drawTeam);
  $('resetTeamsBtn').addEventListener('click', resetTeamDraw);
  $('closeTeamWinnerBtn').addEventListener('click', closeTeamWinner);
  $('teamWinnerOverlay').addEventListener('click', event => {
    if (event.target === $('teamWinnerOverlay')) closeTeamWinner();
  });
  $('openTeamsBtn').addEventListener('click', openTeamsModal);
  $('cancelTeamsBtn').addEventListener('click', closeTeamsModal);
  $('createTeamsBtn').addEventListener('click', createTeams);
  $('teamsOverlay').addEventListener('click', event => {
    if (event.target === $('teamsOverlay')) closeTeamsModal();
  });
  $('teamSize').addEventListener('keydown', event => {
    if (event.key === 'Enter') createTeams();
    if (event.key === 'Escape') closeTeamsModal();
  });

  loadStudents();

</script>
</body>
</html>
