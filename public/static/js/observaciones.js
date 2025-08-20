// public/static/js/observaciones.js
// Maneja modal de observaciones: abrir, listar y crear comentario

(function () {
  const CTRL_OBS = '/eventmatch/app/controller/ObservacionOCController.php';

  const $modal   = document.getElementById('modalObservaciones');
  const $overlay = $modal?.firstElementChild;
  const $chat    = document.getElementById('chatObs');
  const $titleId = document.getElementById('modalOcId');
  const $form    = document.getElementById('formObs');
  const $idOc    = document.getElementById('obsIdOc');
  const $txt     = document.getElementById('obsComentario');
  const $btnSend = document.getElementById('btnEnviarObs');
  const $btnClose= document.getElementById('btnCerrarModal');

  function openModal(idOc) {
    if (!$modal) return;
    $modal.classList.remove('hidden');
    $idOc.value = String(idOc);
    $titleId.textContent = `#${idOc}`;
    renderChatSkeleton();
    cargarObservaciones(idOc);
  }

  function closeModal() {
    if ($modal) $modal.classList.add('hidden');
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

    // Meta (usuario • fecha)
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

    // Mensaje (comentario)
    const msg = document.createElement('div');
    msg.className = 'text-sm whitespace-pre-wrap';
    msg.textContent = it.comentario || ''; // <-- AQUÍ se muestra el texto

    bubble.appendChild(meta);
    bubble.appendChild(msg);
    wrap.appendChild(bubble);
    $chat.appendChild(wrap);
  }

  $chat.scrollTop = $chat.scrollHeight;
}


  async function cargarObservaciones(idOc) {
    try {
      const r = await fetch(`${CTRL_OBS}?id_oc=${encodeURIComponent(idOc)}`, { credentials: 'same-origin' });
      if (!r.ok) throw 0;
      const ct = r.headers.get('content-type') || '';
      if (!ct.includes('application/json')) throw 0;
      const j = await r.json();
      const items = Array.isArray(j) ? j : (j.data ?? []);
      renderChat(items);

      // Actualiza contador del botón "Ver (N)" si vino en payload
      if (Array.isArray(items)) {
        const btn = document.querySelector(`.btn-ver-obs[data-oc="${CSS.escape(String(idOc))}"]`);
        if (btn) btn.textContent = `Ver (${items.length})`;
      }
    } catch {
      renderChat([]);
    }
  }

  async function enviarComentario(e) {
    e.preventDefault();
    const idOc = ($idOc?.value || '').trim();
    const comentario = ($txt?.value || '').trim();
    if (!idOc || comentario.length < 2) return;

    $btnSend.disabled = true;

    try {
      const fd = new FormData($form);
      const r = await fetch(CTRL_OBS, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      });
      const j = await r.json();
      if (!j?.success) {
        alert(j?.message || 'No se pudo guardar el comentario');
      } else {
        $txt.value = '';
        await cargarObservaciones(idOc);
        // Notifica a otros scripts si quieren refrescar el listado
        document.dispatchEvent(new CustomEvent('observaciones-actualizadas', { detail: { idOc } }));
      }
    } catch (err) {
      console.error(err);
      alert('Error de conexión');
    } finally {
      $btnSend.disabled = false;
    }
  }

  // Delegación para abrir el modal desde la tabla (botón .btn-ver-obs)
  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.btn-ver-obs');
    if (!btn) return;
    const idOc = btn.getAttribute('data-oc');
    if (!idOc) return;
    openModal(idOc);
  });

  // Cierre de modal
  $btnClose?.addEventListener('click', closeModal);
  $overlay?.addEventListener('click', closeModal);

  // Submit del comentario
  $form?.addEventListener('submit', enviarComentario);
})();
