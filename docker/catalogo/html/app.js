// app.js - Catalogo publico: lee datos/productos.json (exportado de MariaDB por importek-admin.sh)
const iconos = { 'Celulares': '📱', 'Accesorios moviles': '🔌', 'Audio': '🎧', 'Wearables': '⌚', 'Tablets': '💻', 'Gadgets innovadores': '🚁' };
let productos = [], categoria = 'Todas', pedido = JSON.parse(sessionStorage.getItem('pedido') || '{}');
const $ = id => document.getElementById(id);
const dinero = v => '$' + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2 });

function disponibilidad(p) {
  if (p.stock <= 0) return ['no', 'Agotado'];
  if (p.stock <= p.minimo) return ['pocas', 'Últimas unidades'];
  return ['si', 'Disponible'];
}

function pintar() {
  const q = $('buscar').value.trim().toLowerCase();
  const lista = productos.filter(p => (categoria === 'Todas' || p.categoria === categoria) &&
    (q === '' || `${p.nombre} ${p.marca} ${p.modelo} ${p.descripcion}`.toLowerCase().includes(q)));
  $('estado').textContent = `${lista.length} producto(s) · datos actualizados desde la bodega`;
  $('productos').innerHTML = lista.map(p => {
    const [c, t] = disponibilidad(p);
    return `<article class="tarjeta">
      <span class="icono">${iconos[p.categoria] || '📦'}</span>
      <span class="cat">${p.categoria} · ${p.marca}</span>
      <h3>${p.nombre}</h3><small>${p.descripcion}</small>
      <small>Importado de ${p.origen} · Garantía ${p.garantia} meses</small>
      <span class="disp ${c}">${t}</span>
      <span class="precio">${dinero(p.precio)}</span>
      <button data-sku="${p.sku}" ${p.stock <= 0 ? 'disabled' : ''}>${p.stock <= 0 ? 'Sin stock' : 'Agregar al pedido'}</button>
    </article>`;
  }).join('') || '<p>No hay productos que coincidan.</p>';
}

function pintarPedido() {
  const items = Object.entries(pedido).map(([sku, n]) => ({ p: productos.find(x => x.sku === sku), n })).filter(i => i.p);
  $('contador').textContent = items.reduce((a, i) => a + i.n, 0);
  $('lista-pedido').innerHTML = items.map(i => `<li><span>${i.n} × ${i.p.nombre}</span><span>${dinero(i.n * i.p.precio)} <button data-quitar="${i.p.sku}">✕</button></span></li>`).join('') || '<li>Aún no agregas productos.</li>';
  const total = items.reduce((a, i) => a + i.n * i.p.precio, 0);
  $('total').textContent = dinero(total);
  const cuerpo = items.map(i => `- ${i.n} x ${i.p.nombre} (${i.p.sku})`).join('\n') + `\nTotal referencial: ${dinero(total)}`;
  $('enviar').href = 'mailto:ventas@importek.local?subject=' + encodeURIComponent('Solicitud de cotizacion - Catalogo IMPORTEK') + '&body=' + encodeURIComponent(cuerpo);
  sessionStorage.setItem('pedido', JSON.stringify(pedido));
}

document.addEventListener('click', e => {
  const sku = e.target.dataset.sku, quitar = e.target.dataset.quitar;
  if (sku) { const p = productos.find(x => x.sku === sku); if ((pedido[sku] || 0) < p.stock) pedido[sku] = (pedido[sku] || 0) + 1; pintarPedido(); }
  if (quitar) { delete pedido[quitar]; pintarPedido(); }
  if (e.target.matches('#categorias button')) { categoria = e.target.textContent; document.querySelectorAll('#categorias button').forEach(b => b.classList.toggle('activa', b === e.target)); pintar(); }
});
$('buscar').addEventListener('input', pintar);
$('ver-carrito').addEventListener('click', e => { e.preventDefault(); $('panel').classList.remove('oculto'); });
$('cerrar').addEventListener('click', () => $('panel').classList.add('oculto'));

fetch('datos/productos.json', { cache: 'no-store' })
  .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
  .then(d => {
    productos = d.productos;
    $('generado').textContent = 'Inventario exportado: ' + d.generado;
    const cats = ['Todas', ...new Set(productos.map(p => p.categoria))];
    $('categorias').innerHTML = cats.map((c, i) => `<button class="${i ? '' : 'activa'}">${c}</button>`).join('');
    pintar(); pintarPedido();
  })
  .catch(() => { $('estado').textContent = 'El catálogo no está disponible en este momento. Intente más tarde.'; });
