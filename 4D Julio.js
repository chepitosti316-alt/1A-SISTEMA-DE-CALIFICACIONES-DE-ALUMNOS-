// PARTE 3: FUNCIONALIDAD
// Aquí se guardan los datos y se definen las funciones del programa.
// Incluye grupos, alumnos, asistencias, gráficas, edición, eliminación y exportación.


const statuses=["Presente","Ausente","Justificado"];
const statusClass=s=>s.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"");
const today=()=>{let d=new Date();return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,"0")}-${String(d.getDate()).padStart(2,"0")}`};
const initial={groups:[
{id:1,name:"1°A",color:"#dbeafe",students:[{id:11,name:"Ana García"},{id:12,name:"Juan López"},{id:13,name:"María Pérez"},{id:14,name:"Carlos Díaz"},{id:15,name:"Sofía Ramírez"},{id:16,name:"Luis Vázquez"},{id:17,name:"Elena Torres"},{id:18,name:"José González"},{id:19,name:"Paula Aguilar"},{id:20,name:"Roberto Moreno"}]},
{id:2,name:"1°B",color:"#d1fae5",students:[{id:21,name:"Diego Hernández"},{id:22,name:"Valeria Cruz"},{id:23,name:"Mateo Flores"}]},
{id:3,name:"2°A",color:"#ede9fe",students:[{id:31,name:"Camila Reyes"},{id:32,name:"Emiliano Ortiz"}]},
{id:4,name:"3°A",color:"#fce7f3",students:[{id:41,name:"Regina Morales"},{id:42,name:"Santiago Ruiz"}]}
],attendance:{}};
let data;try{data=JSON.parse(localStorage.getItem("attendanceAppData"))||initial}catch(e){data=initial}
let selectedGroup=data.groups[0]?.id||null,view="attendance";
const $=id=>document.getElementById(id);
function save(){localStorage.setItem("attendanceAppData",JSON.stringify(data))}
function group(){return data.groups.find(g=>g.id===Number(selectedGroup))}
function key(gid,sid,date=$("dateInput").value){return `${date}_${gid}_${sid}`}
function status(gid,sid){return data.attendance[key(gid,sid)]||"Presente"}
function setStatus(gid,sid){let old=status(gid,sid),next=statuses[(statuses.indexOf(old)+1)%statuses.length];data.attendance[key(gid,sid)]=next;save();render()}
function initials(name){return name.split(/\s+/).slice(0,2).map(x=>x[0]).join("").toUpperCase()}
function esc(s){return String(s).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]))}
function renderSelect(){$("groupSelect").innerHTML=data.groups.map(g=>`<option value="${g.id}" ${g.id===Number(selectedGroup)?"selected":""}>${esc(g.name)}</option>`).join("")}
function renderGroups(){$("groupCards").innerHTML=data.groups.map(g=>`<div class="group-card ${g.id===Number(selectedGroup)?"selected":""}" style="background:${g.color}66;border-color:${g.color}" data-pick="${g.id}"><span class="group-tools"><button class="mini" title="Editar grupo" data-edit-group="${g.id}">✎</button><button class="mini" title="Eliminar grupo" data-delete-group="${g.id}">▤</button></span><div class="group-name">● &nbsp;${esc(g.name)}</div><div class="group-count">${g.students.length} alumnos</div></div>`).join("")+`<button class="group-card" id="newGroupCard" style="background:white;border-style:dashed;text-align:center">＋<br>Nuevo grupo</button>`}

function drawCharts(g){
  const counts=statuses.map(st=>g.students.filter(s=>status(g.id,s.id)===st).length);
  const colors=["#16a36a","#e04458","#e6a11a"];
  const canvas=$("attendanceChart"), pie=$("percentageChart");
  if(!canvas||!pie)return;
  function prep(c){const r=c.getBoundingClientRect(),ratio=window.devicePixelRatio||1;c.width=Math.max(280,r.width)*ratio;c.height=220*ratio;const x=c.getContext("2d");x.scale(ratio,ratio);return {x,w:Math.max(280,r.width),h:220};}
  let {x,w,h}=prep(canvas);x.clearRect(0,0,w,h);
  const max=Math.max(1,...counts),left=28,right=12,top=16,bottom=32,usableW=w-left-right,usableH=h-top-bottom;
  x.font="11px Arial";x.textAlign="right";x.fillStyle="#827184";x.strokeStyle="#eadde4";
  for(let i=0;i<=4;i++){let y=top+usableH*i/4;x.beginPath();x.moveTo(left,y);x.lineTo(w-right,y);x.stroke();x.fillText(String(Math.round(max*(1-i/4))),left-7,y+4);}
  const slot=usableW/3,bw=Math.min(48,slot*.52);
  counts.forEach((v,i)=>{let bh=v/max*(usableH-5),xx=left+slot*i+(slot-bw)/2,yy=top+usableH-bh;x.fillStyle=colors[i];x.beginPath();x.roundRect(xx,yy,bw,bh,5);x.fill();x.fillStyle="#493747";x.textAlign="center";x.font="bold 12px Arial";x.fillText(String(v),xx+bw/2,Math.max(12,yy-5));x.font="11px Arial";x.fillStyle="#6c5c6b";x.fillText(statuses[i],xx+bw/2,h-10);});
  ({x,w,h}=prep(pie));x.clearRect(0,0,w,h);let total=counts.reduce((a,b)=>a+b,0),cx=w/2,cy=104,r=70,inner=42;
  if(!total){x.fillStyle="#eee5eb";x.beginPath();x.arc(cx,cy,r,0,Math.PI*2);x.fill();}
  else {let angle=-Math.PI/2;counts.forEach((v,i)=>{if(!v)return;let next=angle+v/total*Math.PI*2;x.beginPath();x.moveTo(cx,cy);x.arc(cx,cy,r,angle,next);x.closePath();x.fillStyle=colors[i];x.fill();angle=next;});}
  x.globalCompositeOperation="destination-out";x.beginPath();x.arc(cx,cy,inner,0,Math.PI*2);x.fill();x.globalCompositeOperation="source-over";
  x.textAlign="center";x.fillStyle="#382333";x.font="bold 22px Arial";x.fillText(total?Math.round(counts[0]/total*100)+"%":"0%",cx,cy+2);x.font="11px Arial";x.fillStyle="#827184";x.fillText("presentes",cx,cy+18);
  $("chartSummary").textContent=`${counts[0]} presentes · ${counts[1]} ausentes · ${counts[2]} justificados · ${total} alumnos`;
}

function renderAttendance(){
renderSelect();renderGroups();let g=group();$("tableTitle").textContent="Lista de alumnos"+(g?" - "+g.name:"");
if(!g){$("studentRows").innerHTML='<tr><td colspan="4" class="empty">Agrega un grupo para comenzar.</td></tr>';$("stats").innerHTML="";return}
let query=$("searchInput").value.toLowerCase(),students=g.students.filter(s=>s.name.toLowerCase().includes(query));
$("studentRows").innerHTML=students.length?students.map((s,i)=>{let st=status(g.id,s.id);let hue=(s.id*47)%360;return `<tr><td>${i+1}</td><td><div class="student"><span class="avatar" style="background:hsl(${hue} 60% 52%)">${initials(s.name)}</span>${esc(s.name)}</div></td><td><button class="status-btn ${statusClass(st)}" data-status="${s.id}" title="Clic para cambiar estado">${st}</button></td><td class="actions"><button class="mini" title="Editar alumno" data-edit-student="${s.id}">✎</button><button class="mini" title="Eliminar alumno" data-delete-student="${s.id}">🗑</button></td></tr>`}).join(""):'<tr><td colspan="4" class="empty">No se encontraron alumnos.</td></tr>';
let counts=statuses.map(st=>[st,g.students.filter(s=>status(g.id,s.id)===st).length]);$("stats").innerHTML=counts.map(([st,n])=>`<div class="stat"><span>${st}</span><b>${n}</b></div>`).join("");drawCharts(g);
}
function renderManagement(){
$("managementTitle").textContent=view==="groups"?"Administrar grupos":view==="students"?"Administrar alumnos":"Reporte de asistencia";
$("managementAdd").textContent=view==="groups"?"＋ Agregar grupo":"＋ Agregar alumno";
if(view==="groups")$("managementContent").innerHTML=`<div class="groups">${data.groups.map(g=>`<div class="group-card" style="background:${g.color}66;border-color:${g.color}"><b>${esc(g.name)}</b><div class="group-count">${g.students.length} alumnos</div><p><button class="btn" data-edit-group="${g.id}">Editar</button> <button class="btn danger" data-delete-group="${g.id}">Eliminar</button></p></div>`).join("")}</div>`;
if(view==="students"){let g=group();$("managementContent").innerHTML=`<label class="field">Grupo<select id="manageGroup">${data.groups.map(x=>`<option value="${x.id}" ${x.id===Number(selectedGroup)?"selected":""}>${esc(x.name)}</option>`).join("")}</select></label><br>`+(g?g.students.map(s=>`<div class="sectionhead"><span>${esc(s.name)}</span><span><button class="btn" data-edit-student="${s.id}">Editar</button> <button class="btn danger" data-delete-student="${s.id}">Eliminar</button></span></div>`).join(""):'Sin grupos todavía.')}
if(view==="reports"){let g=group();$("managementAdd").classList.add("hidden");$("managementContent").innerHTML=`<label class="field">Fecha del reporte<input type="date" id="reportDate" value="${$("dateInput").value}"></label><br><button class="btn primary" id="exportCsv">Exportar CSV</button><div class="table-wrap" style="margin-top:14px"><table><thead><tr><th>Alumno</th><th>Presente</th><th>Ausente</th><th>Justificado</th></tr></thead><tbody>${g?g.students.map(s=>`<tr><td>${esc(s.name)}</td>${statuses.map(st=>`<td>${status(g.id,s.id,$("dateInput").value)===st?"✓":"—"}</td>`).join("")}</tr>`).join(""):""}</tbody></table></div>`}else $("managementAdd").classList.remove("hidden");
}
function render(){ $("attendanceView").classList.toggle("hidden",view!=="attendance");$("managementView").classList.toggle("hidden",view==="attendance");$("pageTitle").textContent=view==="attendance"?"Asistencias":view==="groups"?"Grupos":view==="students"?"Alumnos":"Reportes";document.querySelectorAll(".nav").forEach(b=>b.classList.toggle("active",b.dataset.view===view));if(view==="attendance")renderAttendance();else renderManagement()}
function openModal(title,fields,onSave){$("modalRoot").innerHTML=`<div class="modal-back"><form class="modal" id="editForm"><h2>${title}</h2>${fields}<div class="modal-actions"><button type="button" class="btn" id="cancelModal">Cancelar</button><button class="btn primary" type="submit">Guardar</button></div></form></div>`;$("cancelModal").onclick=()=>$("modalRoot").innerHTML="";$("editForm").onsubmit=e=>{e.preventDefault();onSave(new FormData(e.target));$("modalRoot").innerHTML="";save();render()}}
function addGroup(g=null){openModal(g?"Editar grupo":"Nuevo grupo",`<label class="field">Nombre del grupo<input name="name" required maxlength="35" value="${g?esc(g.name):""}" placeholder="Ej. 1°A"></label><label class="field">Color del grupo<input name="color" type="color" value="${g?g.color:"#dbeafe"}"></label>`,f=>{if(g){g.name=f.get("name").trim();g.color=f.get("color")}else{let id=Date.now();data.groups.push({id,name:f.get("name").trim(),color:f.get("color"),students:[]});selectedGroup=id}})}
function addStudent(s=null){if(!group()){alert("Primero crea o selecciona un grupo.");return}openModal(s?"Editar alumno":"Nuevo alumno",`<label class="field">Nombre completo<input name="name" required maxlength="80" value="${s?esc(s.name):""}" placeholder="Nombre y apellidos"></label><label class="field">Grupo<select name="group">${data.groups.map(g=>`<option value="${g.id}" ${g.id===Number(selectedGroup)?"selected":""}>${esc(g.name)}</option>`).join("")}</select></label>`,f=>{let target=data.groups.find(g=>g.id===Number(f.get("group")));if(s){for(let g of data.groups)g.students=g.students.filter(x=>x.id!==s.id);s.name=f.get("name").trim();target.students.push(s)}else target.students.push({id:Date.now(),name:f.get("name").trim()});selectedGroup=target.id})}
function deleteGroup(id){let g=data.groups.find(x=>x.id===id);if(!g)return;if(!confirm(`¿Eliminar el grupo ${g.name} y sus alumnos?`))return;data.groups=data.groups.filter(x=>x.id!==id);if(!data.groups.some(x=>x.id===Number(selectedGroup)))selectedGroup=data.groups[0]?.id||null;save();render()}
function editStudent(id){let s;for(let g of data.groups){s=g.students.find(x=>x.id===id);if(s)break}if(s)addStudent(s)}
function deleteStudent(id){let s;for(let g of data.groups){s=g.students.find(x=>x.id===id);if(s){if(!confirm(`¿Eliminar a ${s.name}?`))return;g.students=g.students.filter(x=>x.id!==id);break}}save();render()}
function exportCSV(){let g=group();if(!g)return;let date=$("reportDate")?.value||$("dateInput").value;let rows=[["Alumno","Fecha","Asistencia"],...g.students.map(s=>[s.name,date,status(g.id,s.id,date)])];let csv=rows.map(r=>r.map(v=>`"${String(v).replace(/"/g,'""')}"`).join(",")).join("\r\n");let a=document.createElement("a");a.href=URL.createObjectURL(new Blob(["\ufeff"+csv],{type:"text/csv;charset=utf-8;"}));a.download=`asistencia-${g.name}-${date}.csv`;a.click();URL.revokeObjectURL(a.href)}

render();
