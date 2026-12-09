// 1) GATO
let turno="X", celdas=Array(9).fill("");
const tab=document.getElementById("tablero"), estG=document.getElementById("estadoGato");
function crearGato(){tab.innerHTML=""; celdas.forEach((v,i)=>{let d=document.createElement("div"); d.className="celda"; d.textContent=v; d.onclick=()=>jugarGato(i); tab.appendChild(d)});}
function jugarGato(i){if(celdas[i]!="")return; celdas[i]=turno; if(ganarGato()){estG.textContent="¡Gana "+turno+"!"; setTimeout(reiniciarGato,800);} else{turno=turno=="X"?"O":"X"; estG.textContent="Turno: "+turno} crearGato();}
function ganarGato(){const g=[[0,1,2],[3,4,5],[6,7,8],[0,3,6],[1,4,7],[2,5,8],[0,4,8],[2,4,6]]; return g.some(c=>c.every(i=>celdas[i]==turno))}
function reiniciarGato(){celdas=Array(9).fill(""); turno="X"; estG.textContent="Turno: X"; crearGato();} crearGato();

// 2) ATRAPA PUNTO
let puntos=0, intClick; function iniciarClick(){puntos=0; document.getElementById("pts").textContent=0; document.getElementById("punto").style.display="block"; moverP(); clearInterval(intClick); intClick=setInterval(moverP,750);}
function moverP(){let a=document.getElementById("areaClick"), p=document.getElementById("punto"); p.style.left=Math.random()*(a.clientWidth-36)+"px"; p.style.top=Math.random()*(a.clientHeight-36)+"px";}
function sumar(){puntos++; document.getElementById("pts").textContent=puntos; moverP();}

// 3) DINO SALTO - NUEVO
const cvD=document.getElementById("dino"), ctxD=cvD.getContext("2d");
let dinoY=100, velY=0, gravedad=0.6, saltando=false, obstaculo={x:300, w:20, h:30}, ptsD=0, loopD, jugandoD=false;
function iniciarDino(){
  dinoY=100; velY=0; obstaculo.x=300; ptsD=0;
  document.getElementById("ptsDino").textContent=0;
  jugandoD=true; clearInterval(loopD);
  loopD=setInterval(dibujarDino, 20);
}
function dibujarDino(){
  ctxD.clearRect(0,0,300,150);
  // suelo
  ctxD.fillStyle="#233554"; ctxD.fillRect(0,125,300,5);
  // dino
  if(saltando){ velY+=gravedad; dinoY+=velY; if(dinoY>=100){ dinoY=100; saltando=false; velY=0; } }
  ctxD.fillStyle="#64ffda"; ctxD.fillRect(30, dinoY, 25, 25);
  // obstaculo
  obstaculo.x-=4; if(obstaculo.x<-20){ obstaculo.x=300+Math.random()*100; ptsD++; document.getElementById("ptsDino").textContent=ptsD; }
  ctxD.fillStyle="#ff6b6b"; ctxD.fillRect(obstaculo.x, 95, obstaculo.w, 30);
  // choque
  if(obstaculo.x<55 && obstaculo.x+obstaculo.w>30 && dinoY+25>95){ clearInterval(loopD); jugandoD=false; alert("¡Chocaste! Puntos: "+ptsD); }
}
cvD.addEventListener("click", ()=>{ if(jugandoD &&!saltando){ saltando=true; velY=-10; } });
cvD.addEventListener("touchstart", ()=>{ if(jugandoD &&!saltando){ saltando=true; velY=-10; } });

// 4) MEMORIA
const emojis=["🍎","🍎","🍌","🍌","🍓","🍓","🍇","🍇","🍒","🍒","🥝","🥝","🍑","🍑","🍍","🍍"]; let mem=[], volteadas=[], bloqueado=false;
function iniciarMem(){mem=[...emojis].sort(()=>Math.random()-0.5); volteadas=[]; document.getElementById("memoria").innerHTML=""; mem.forEach((e,i)=>{let c=document.createElement("div"); c.className="carta"; c.onclick=()=>voltear(i); document.getElementById("memoria").appendChild(c);}); document.getElementById("estadoMem").textContent="Encuentra los pares";}
function voltear(i){if(bloqueado)return; let cards=document.querySelectorAll(".carta"); if(cards[i].classList.contains("volteada"))return; cards[i].classList.add("volteada"); cards[i].textContent=mem[i]; volteadas.push(i); if(volteadas.length==2){bloqueado=true; let [a,b]=volteadas; if(mem[a]==mem[b]){volteadas=[]; bloqueado=false; if(document.querySelectorAll(".volteada").length==16) document.getElementById("estadoMem").textContent="¡Ganaste! 🎉";} else setTimeout(()=>{cards[a].classList.remove("volteada"); cards[a].textContent=""; cards[b].classList.remove("volteada"); cards[b].textContent=""; volteadas=[]; bloqueado=false;},600);}} iniciarMem();
