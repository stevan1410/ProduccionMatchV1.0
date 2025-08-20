// public/static/js/observaciones_cartera.js
// Chat de observaciones para Cartera (abrir, listar y crear comentarios)

(() => {
  // Puedes sobreescribir desde la vista con:
  // <script>window.OBS_CTRL='/eventmatch/app/controller/ObservacionOCCarteraController.php'</script>
  const CTRL_OBS = window.OBS_CTRL || '/eventmatch/app/controller/ObservacionOCCarteraController.php';

  // Polyfill muy simple por si el navegador no tiene CSS.escape
  if (typeof window.CSS === 'undefined') window.CSS = {};
  if (typeof window.CSS.escape !== 'function') {
    window.CSS.escape = (sel) => String(sel).replace(/([ #;.?+*~\':"!^$[\]()=>|/@])/g, '\\$1');
  }

  // -------- Helpers DOM --------
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  // Referencias (se asignan tras ensureModal)
  let $modal, $overlay, $chat, $titleId, $form, $idOc, $txt, $btnSend, $btnClose;

  // Crea el modal si no existe
  function ensureModal() {
    $modal = $('#modalObservaciones');
    if ($modal) {
      wireRefs();
      return;
    }

    const tpl = document.createElement('div');
    tpl.innerHTML = `
      <div id="modalObservaciones" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/40"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4">
          <div class="w-full max-w-2xl bg-white rounded-lg shadow-xl overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 border-b">
              <h3 class="font-semibold text-gray-800">
                Observaciones de la orden <span id="modalOcId" class="text-gray-500"></span>
              </h3>
              <button id="btnCerrarModal" class="text-gray-500 hover:text-gray-800" title="Cerrar">&times;</button>
            </div>
            <div id="chatObs" class="p-4 h-96 overflow-y-auto bg-gray-50 space-y-3"></div>
            <div class="border-t p-3">
              <form id="formObs" class="flex gap-2 items-start">
                <input type="hidden" name="id_oc" id="obsIdOc">
                <input type="hidden" name="origen" value="cartera">
                <textarea
                  name="comentario"
                  id="obsComentario"
                  rows="2"
                  class="flex-1 border rounded px-3 py-2 text-sm"
                  placeholder="Escribe tu comentario..."
                  required
                  minlength="2"
                ></textarea>
                <button
                  type="submit"
                  id="btnEnviarObs"
                  class="shrink-0 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded"
                >Enviar</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    `.trim();
    document.body.appendChild(tpl.firstChild);
    wireRefs();
  }

  function wireRefs() {
    $modal    = $('#modalObservaciones');
    $overlay  = $modal?.firstElementChild || null;
    $chat     = $('#chatObs');
    $titleId  = $('#modalOcId');
    $form     = $('#formObs');
    $idOc     = $('#obsIdOc');
    $txt      = $('#obsComentario');
    $btnSend  = $('#btnEnviarObs');
    $btnClose = $('#btnCerrarModal');

    // Eventos que no dependan de cada apertura
    $btnClose?.addEventListener('click', closeModal);
    $overlay?.addEventListener('click', (e) => { if (e.target === e.currentTarget) closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
    $form?.addEventListener('submit', enviarComentario);
  }

  // -------- Modal --------
  function openModal(idOc) {
    ensureModal();
    if (!$modal) return;
    $modal.classList.remove('hidden');
    $idOc.value = String(idOc);
    $titleId.textContent = `#${idOc}`;
    renderChatSkeleton();
    cargarObservaciones(idOc);
  }

  function closeModal() {
    $modal?.classList.add('hidden');
  }

  function renderChatSkeleton() {
    if ($chat) $chat.innerHTML = `<div class="text-center text-sm text-gray-500 py-8">Cargando observaciones...</div>`;
  }

  function renderChat(items) {
    if (!$chat) return;
    $chat.innerHTML = '';
    if (!Array.isArray(items) || !items.length) {
      $chat.innerHTML = `<div class="text-center text-sm text-gray-500 py-8">Sin observaciones.</div>`;
      return;
    }

    for (const it of items) {
      const isVentas = (it.origen || '').toLowerCase() === 'ventas';

      const wrap = document.createElement('div');
      wrap.className = `flex ${isVentas ? 'justify-end' : 'justify-start'}`;

      const bubble = document.createElement('div');
      bubble.className = `
        max-w-[80%] rounded-2xl px-4 py-2 shadow
        ${isVentas ? 'bg-blue-600 text-white rounded-br-sm' : 'bg-white text-gray-800 border rounded-bl-sm'}
      `.trim();

      const meta = document.createElement('div');
      meta.className = 'text-xs opacity-80 mb-1';

      const u = document.createElement('span');
      u.className = 'font-semibold';
      u.textContent = it.usuario || (isVentas ? 'Ventas' : 'Cartera');

      const sep = document.createTextNode(' • ');
      const f = document.createElement('span');
      f.textContent = it.fecha || '';

      meta.appendChild(u);
      meta.appendChild(sep);
      meta.appendChild(f);

      const msg = document.createElement('div');
      msg.className = 'text-sm whitespace-pre-wrap';
      msg.textContent = it.comentario || '';

      bubble.appendChild(meta);
      bubble.appendChild(msg);
      wrap.appendChild(bubble);
      $chat.appendChild(wrap);
    }

    $chat.scrollTop = $chat.scrollHeight;
  }

  // -------- API --------
  async function cargarObservaciones(idOc) {
    try {
      const r = await fetch(`${CTRL_OBS}?id_oc=${encodeURIComponent(idOc)}`, { credentials: 'same-origin' });
      if (!r.ok) {
        const txt = await r.text().catch(() => '');
        console.error('GET observaciones falló:', r.status, txt);
        throw new Error(txt || `HTTP ${r.status}`);
      }
      const ct = r.headers.get('content-type') || '';
      if (!ct.includes('application/json')) {
        const txt = await r.text().catch(() => '');
        throw new Error(`Respuesta no JSON: ${txt.slice(0, 200)}`);
      }
      const j = await r.json();
      const items = Array.isArray(j) ? j : (j.data ?? []);
      renderChat(items);

      // Actualiza contador del botón "Ver (N)" si existe
      const btn = document.querySelector(`.btn-ver-obs[data-oc="${CSS.escape(String(idOc))}"]`);
      if (btn && Array.isArray(items)) btn.textContent = `Ver (${items.length})`;
    } catch (e) {
      console.error(e);
      renderChat([]);
    }
  }

  async function enviarComentario(e) {
    e.preventDefault();
    const idOc = ($idOc?.value || '').trim();
    const comentario = ($txt?.value || '').trim();
    if (!idOc || comentario.length < 2) return;

    // Forzamos origen=cartera en el form antes de enviar
    const origenInput = $form?.querySelector('input[name="origen"]');
    if (origenInput) origenInput.value = 'cartera';

    if ($btnSend) $btnSend.disabled = true;

    try {
      const fd = new FormData($form);
      const r = await fetch(CTRL_OBS, { method: 'POST', body: fd, credentials: 'same-origin' });
      const txt = await r.text();
      let j; try { j = JSON.parse(txt); } catch { j = null; }

      if (!r.ok || !j?.success) {
        console.error('POST observación falló:', r.status, txt);
        alert((j && j.message) ? j.message : 'No se pudo guardar el comentario.');
        return;
      }

      $txt.value = '';
      await cargarObservaciones(idOc);

      // Notifica a otros scripts si quieren refrescar un listado
      document.dispatchEvent(new CustomEvent('observaciones-actualizadas', { detail: { idOc } }));
    } catch (err) {
      console.error(err);
      alert('Error de conexión');
    } finally {
      if ($btnSend) $btnSend.disabled = false;
    }
  }

  // -------- Delegación: abrir modal desde botones de la tabla --------
  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.btn-ver-obs');
    if (!btn) return;
    const idOc = btn.getAttribute('data-oc');
    if (idOc) openModal(idOc);
  });

  // API global opcional para abrir programáticamente
  window.OBS_open = openModal;

  // Inicializa referencias si el modal ya existe en el DOM
  document.addEventListener('DOMContentLoaded', ensureModal);
})();
