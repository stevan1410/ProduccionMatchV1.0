// static/js/visita_stand.js
(function () {
  const $ = (s) => document.querySelector(s);

  // UI
  const cedula           = $("#cedula");
  const buscarBtn        = $("#buscarBtn");
  const searchMsg        = $("#searchMsg");

  const nombre           = $("#nombre");
  const nit              = $("#nit");
  const correo           = $("#correo");
  const celular          = $("#celular");

  const registrarBtn     = $("#registrarBtn");
  const mensaje          = $("#mensaje");

  const readerContainer  = $("#readerContainer");
  const readerDiv        = $("#reader");
  const pistolaContainer = $("#pistolaContainer");
  const pistolaInput     = $("#pistolaInput");

  // Estado
  let visitante = null;      // { id_detalle, nombre, cedula, correo, celular, nit }
  let marcasUsuario = [];    // array<string> marcas principales deducidas de usermarca
  let qrScanner = null;      // html5-qrcode instance

  // Helpers
  function limpiarUI() {
    searchMsg.textContent = "";
    mensaje.textContent   = "";
    nombre.value = nit.value = correo.value = celular.value = "";
    registrarBtn.classList.add("hidden");
    visitante = null;
    marcasUsuario = [];
  }

  // ==== BÚSQUEDA ====
  async function buscar() {
    limpiarUI();

    const v = (cedula.value || "").trim();
    if (!v) {
      searchMsg.textContent = "Digita o escanea la cédula.";
      return;
    }

    try {
      const url = "/eventmatch/app/controller/VisitaStandController.php?cedula=" + encodeURIComponent(v);
      const r   = await fetch(url, { credentials: "include" });
      const j   = await r.json();

      if (!j?.success) throw new Error(j?.message || "No fue posible buscar.");

      visitante     = j.visitante || null;
      marcasUsuario = Array.isArray(j.marcas_usuario) ? j.marcas_usuario : [];

      if (!visitante) {
        throw new Error("Visitante no encontrado.");
      }

      nombre.value  = visitante.nombre  || "";
      nit.value     = visitante.nit     || "";
      correo.value  = visitante.correo  || "";
      celular.value = visitante.celular || "";

      registrarBtn.classList.remove("hidden");

      if (!marcasUsuario.length) {
        mensaje.textContent = "⚠️ Tu usuario no tiene submarcas activas. Solicita asignación para poder registrar la visita.";
      } else if (marcasUsuario.length === 1) {
        mensaje.textContent = `Se registrará visita para la marca: ${marcasUsuario[0]}`;
      } else {
        mensaje.textContent = `Se registrarán visitas para ${marcasUsuario.length} marcas: ${marcasUsuario.join(", ")}`;
      }
    } catch (err) {
      searchMsg.textContent = err.message;
    }
  }

  // ==== REGISTRO ====
  async function registrar() {
    if (!visitante) {
      mensaje.textContent = "Primero busca una cédula válida.";
      return;
    }

    try {
      const body = new URLSearchParams({ cedula: visitante.cedula });
      const r = await fetch("/eventmatch/app/controller/VisitaStandController.php", {
        method: "POST",
        body,
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        credentials: "include",
      });
      const j = await r.json();

      if (!j?.success) throw new Error(j?.message || "No fue posible registrar.");

      const det = (j.resultado && Array.isArray(j.resultado.detalles))
        ? j.resultado.detalles.join(" • ")
        : "";

      mensaje.textContent =
        `✅ Visita registrada. Insertados: ${j.resultado?.insertados || 0}, ` +
        `Omitidos: ${j.resultado?.omitidos || 0}. ${det}`;

      registrarBtn.classList.add("hidden");
    } catch (err) {
      mensaje.textContent = "❌ " + err.message;
    }
  }

  // ==== MODO PISTOLA (lector como teclado) ====
  window.activarModoPistola = function () {
    readerContainer.style.display  = "none";
    detenerEscaneo();

    pistolaContainer.style.display = "block";
    pistolaInput.value = "";
    pistolaInput.focus();

    let buffer = "";
    let timer  = null;

    function flush() {
      const code = buffer.trim();
      buffer = "";
      if (code) {
        cedula.value = code.replace(/\D/g, "");
        buscar();
      }
    }

    // Evita crear múltiples listeners si reactivas el modo
    pistolaInput.onkeypress = function (e) {
      if (e.key === "Enter") {
        e.preventDefault();
        flush();
      }
    };

    pistolaInput.oninput = function () {
      buffer = pistolaInput.value;
      if (timer) clearTimeout(timer);
      timer = setTimeout(flush, 80); // burst típico del lector
    };
  };

  // ==== ESCANEO CÁMARA (QR / Códigos) ====
  window.iniciarEscaneo = async function () {
    pistolaContainer.style.display = "none";
    readerContainer.style.display  = "block";

    if (qrScanner) return; // ya iniciado

    // Carga html5-qrcode si no existe
    const scriptId = "html5qrcode-script";
    if (!document.getElementById(scriptId)) {
      const s = document.createElement("script");
      s.src   = "https://unpkg.com/html5-qrcode";
      s.id    = scriptId;
      document.body.appendChild(s);
      await new Promise((res) => (s.onload = res));
    }

    qrScanner = new Html5Qrcode("reader");
    const config = { fps: 10, qrbox: { width: 250, height: 250 } };

    const onSuccess = (decodedText) => {
      try {
        let val = decodedText;

        // Si viene como URL con ?cedula=...
        try {
          const u = new URL(decodedText);
          const c = u.searchParams.get("cedula");
          if (c) val = c;
        } catch (_) { /* no es URL, continúa */ }

        val = (val || "").replace(/\D/g, "");
        if (val) {
          cedula.value = val;
          buscar();
          detenerEscaneo();
          readerContainer.style.display = "none";
        }
      } catch (e) {
        console.error(e);
      }
    };

    const onFail = (_err) => { /* ignorar frames fallidos */ };

    const cameras = await Html5Qrcode.getCameras();
    const camId   = cameras && cameras.length ? cameras[0].id : undefined;
    if (!camId) {
      searchMsg.textContent = "No se encontraron cámaras en el dispositivo.";
      return;
    }
    qrScanner.start(camId, config, onSuccess, onFail);
  };

  function detenerEscaneo() {
    if (qrScanner) {
      try {
        qrScanner.stop().then(() => qrScanner.clear());
      } catch (_) {}
      qrScanner = null;
    }
  }

  // ==== Wiring ====
  buscarBtn?.addEventListener("click", buscar);

  if (cedula) {
    cedula.addEventListener("input", function () {
      this.value = this.value.replace(/\D/g, ""); // solo números
    });
    cedula.addEventListener("keypress", function (e) {
      if (e.key === "Enter") {
        e.preventDefault();
        buscar();
      }
    });
  }

  registrarBtn?.addEventListener("click", function (e) {
    e.preventDefault();
    registrar();
  });
})();
