// js/app.js - Actualiza indicadores, grafica y estado de servicios cada 2 s desde api/metricas.php
const canvas = document.getElementById('grafica');
const serie = { cpu: [], ram: [], disco: [] };
const color = { cpu: '#2563eb', ram: '#16a34a', disco: '#ff6b1a' };
const PUNTOS = 60;

function dibujar() {
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  const w = canvas.width = canvas.clientWidth, h = canvas.height = 210;
  ctx.clearRect(0, 0, w, h);
  ctx.strokeStyle = '#e2e8f0'; ctx.fillStyle = '#94a3b8'; ctx.font = '11px Segoe UI, Arial';
  [0, 25, 50, 75, 100].forEach(p => {
    const y = h - 20 - (p / 100) * (h - 30);
    ctx.beginPath(); ctx.moveTo(32, y); ctx.lineTo(w, y); ctx.stroke(); ctx.fillText(p + '%', 0, y + 4);
  });
  Object.keys(serie).forEach(k => {
    const d = serie[k]; if (d.length < 2) return;
    ctx.beginPath(); ctx.lineWidth = 2.5; ctx.strokeStyle = color[k];
    d.forEach((v, i) => { const x = 32 + (i / (PUNTOS - 1)) * (w - 32), y = h - 20 - (v / 100) * (h - 30); i ? ctx.lineTo(x, y) : ctx.moveTo(x, y); });
    ctx.stroke();
  });
  ctx.fillText('últimos 2 minutos', w - 100, h - 4);
}

function poner(id, texto) { const el = document.getElementById(id); if (el) el.textContent = texto; }
function ancho(id, v) { const el = document.getElementById(id); if (el && v !== null) el.style.width = Math.min(v, 100) + '%'; }

async function actualizar() {
  try {
    const r = await fetch('api/metricas.php', { cache: 'no-store' });
    if (r.status === 401) { location.href = 'login.php?expirada=1'; return; }
    const m = await r.json();
    poner('reloj', m.hora);
    if (!canvas) return;
    poner('v-cpu', m.cpu + ' %'); poner('v-ram', m.ram + ' %'); poner('d-ram', m.ram_detalle);
    poner('v-disco', m.disco + ' %'); poner('v-carga', m.carga); poner('v-uptime', m.uptime);
    ancho('b-cpu', m.cpu); ancho('b-ram', m.ram); ancho('b-disco', m.disco);
    ['cpu', 'ram', 'disco'].forEach(k => { if (m[k] !== null) { serie[k].push(m[k]); if (serie[k].length > PUNTOS) serie[k].shift(); } });
    dibujar();
    let ok = 0;
    m.servicios.forEach(s => {
      const li = document.querySelector(`#lista-servicios li[data-id="${s.id}"] .estado`);
      if (s.activo) ok++;
      if (li) { li.textContent = s.activo ? 'Operativo' : 'Detenido'; li.className = 'estado ' + (s.activo ? 'operativo' : 'detenido'); }
    });
    poner('v-servicios', `${ok} de ${m.servicios.length}`);
  } catch (e) { console.error('Sin respuesta de api/metricas.php', e); }
}
actualizar();
setInterval(actualizar, 2000);
window.addEventListener('resize', dibujar);
