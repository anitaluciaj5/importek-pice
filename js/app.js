// js/app.js - Actualiza indicadores y graficas cada segundo consultando api/metricas.php
const historial = { cpu: [], ram: [], disco: [] };
const colores = { cpu: '#2563eb', ram: '#16a34a', disco: '#f97316' };

function dibujar(id, datos, color) {
  const canvas = document.getElementById(id);
  const ctx = canvas.getContext('2d');
  const w = canvas.width = canvas.clientWidth;
  const h = canvas.height = canvas.clientHeight;
  ctx.clearRect(0, 0, w, h);
  if (datos.length < 2) return;
  const x = i => (i / 29) * w;
  const y = v => h - (v / 100) * (h - 10) - 5;
  ctx.beginPath();
  datos.forEach((v, i) => i ? ctx.lineTo(x(i), y(v)) : ctx.moveTo(x(i), y(v)));
  ctx.strokeStyle = color; ctx.lineWidth = 3; ctx.stroke();
  ctx.lineTo(x(datos.length - 1), h); ctx.lineTo(0, h); ctx.closePath();
  const degradado = ctx.createLinearGradient(0, 0, 0, h);
  degradado.addColorStop(0, color + '55'); degradado.addColorStop(1, color + '00');
  ctx.fillStyle = degradado; ctx.fill();
}

async function actualizar() {
  try {
    const r = await fetch('api/metricas.php', { cache: 'no-store' });
    const m = await r.json();
    ['cpu', 'ram', 'disco'].forEach(k => {
      if (m[k] === null) return;
      document.getElementById('v-' + k).textContent = m[k] + '%';
      document.getElementById('g-' + k).textContent = m[k] + '%';
      document.getElementById('b-' + k).style.width = m[k] + '%';
      historial[k].push(m[k]);
      if (historial[k].length > 30) historial[k].shift();
      dibujar('c-' + k, historial[k], colores[k]);
    });
    if (m.carga !== null) document.getElementById('v-carga').textContent = m.carga;
    document.getElementById('v-uptime').textContent = m.uptime;
    document.getElementById('v-hora').textContent = m.hora;
  } catch (e) {
    console.error('No se pudo leer api/metricas.php', e);
  }
}
actualizar();
setInterval(actualizar, 1000);
