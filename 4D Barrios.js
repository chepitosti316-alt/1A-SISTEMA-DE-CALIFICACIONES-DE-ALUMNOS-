// PARTE 2: BOTONES
// Aquí se conectan los botones y controles con las funciones del programa.
// Los botones se encuentran dibujados en diseño.html.

$("dateInput").value=today();$("todayLabel").textContent=new Date().toLocaleDateString("es-MX",{weekday:"long",year:"numeric",month:"long",day:"numeric"});
$("groupSelect").onchange=e=>{selectedGroup=Number(e.target.value);render()};$("dateInput").onchange=render;$("searchInput").oninput=renderAttendance;window.addEventListener("resize",()=>{if(view==="attendance"&&group())drawCharts(group())});
$("addGroupBtn").onclick=()=>addGroup();$("addStudentBtn").onclick=()=>addStudent();
document.querySelectorAll(".nav").forEach(b=>b.onclick=()=>{view=b.dataset.view;render()});
document.addEventListener("click",e=>{let t=e.target.closest("button, .group-card");if(!t)return;
if(t.dataset.view){view=t.dataset.view;render();return}
if(t.dataset.pick){selectedGroup=Number(t.dataset.pick);render();return}
if(t.id==="newGroupCard"){addGroup();return}
if(t.dataset.status){setStatus(Number(selectedGroup),Number(t.dataset.status));return}
if(t.dataset.editGroup){addGroup(data.groups.find(g=>g.id===Number(t.dataset.editGroup)));return}
if(t.dataset.deleteGroup){deleteGroup(Number(t.dataset.deleteGroup));return}
if(t.dataset.editStudent){editStudent(Number(t.dataset.editStudent));return}
if(t.dataset.deleteStudent){deleteStudent(Number(t.dataset.deleteStudent));return}
if(t.id==="managementAdd"){view==="groups"?addGroup():addStudent();return}
if(t.id==="exportCsv")exportCSV()
});
document.addEventListener("change",e=>{if(e.target.id==="manageGroup"){selectedGroup=Number(e.target.value);renderManagement()}});
render();
