// public/static/js/asistencia_escarapela.js

document.addEventListener('DOMContentLoaded', () => {
  const searchForm     = document.getElementById('searchForm');
  const attendanceForm = document.getElementById('attendanceForm');
  const buscarBtn      = document.getElementById('buscarBtn');
  const cedulaInput    = document.getElementById('cedula');
  const registrarBtn   = document.getElementById('registrarBtn');
  const msgSearch      = document.getElementById('searchMsg');
  const msgAsis        = document.getElementById('mensaje');
  const imprimirBtn    = document.getElementById('imprimirEscarapela');

  let visitante = null;

  // 1) Búsqueda por cédula
  buscarBtn.addEventListener('click', () => {
    const ced = cedulaInput.value.trim();
    msgSearch.textContent = '';
    msgAsis.textContent   = '';
    imprimirBtn.classList.add('hidden');
    registrarBtn.classList.add('hidden');

    if (!ced) {
      msgSearch.textContent = 'Debes ingresar una cédula.';
      return;
    }

    fetch(`../app/controller/ObtenerDataController.php?cedula=${encodeURIComponent(ced)}`)
      .then(r => {
        if (!r.ok) throw new Error(`HTTP ${r.status}`);
        return r.json();
      })
      .then(json => {
        if (!json.success) throw new Error(json.message);
        visitante = json.data;

        // Rellenar campos
        document.getElementById('nombre').value   = visitante.nombre_completo;
        document.getElementById('nit').value      = visitante.nit;
        document.getElementById('correo').value   = visitante.correo || '';
        document.getElementById('celular').value = visitante.celular || '';

        registrarBtn.classList.remove('hidden');
      })
      .catch(err => {
        msgSearch.textContent = '❌ ' + err.message;
      });
  });

  // 2) Registro de asistencia
  attendanceForm.addEventListener('submit', async e => {
    e.preventDefault();
    msgAsis.textContent = '';
    imprimirBtn.classList.add('hidden');

    if (!visitante || !visitante.cedula) {
      return alert('Primero busca o escanea un visitante.');
    }

    try {
      const resp = await fetch(
        '../app/controller/registroAsistenciaController.php',
        {
          method: 'POST',
          headers: { 'Content-Type':'application/json' },
          body: JSON.stringify({ cedula: visitante.cedula })
        }
      );
      const json = await resp.json();
      if (!json.success) throw new Error(json.message);

      msgAsis.textContent = '✅ ' + json.message;
      attendanceForm.reset();
      registrarBtn.classList.add('hidden');

      // 3) Configurar botón de imprimir escarapela
      // 3) Configurar botón de imprimir escarapela
imprimirBtn.classList.remove('hidden');
imprimirBtn.onclick = async () => {
  try {
    // Vuelves a llamar al controlador para obtener TODOS los datos,
    // incluido id_deporte que hace falta para elegir la plantilla
    const res = await fetch(
      `../app/controller/EscarapelaController.php?cedula=${encodeURIComponent(visitante.cedula)}`
    );
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const json2 = await res.json();
    if (!json2.success) throw new Error(json2.message);

    // Llamas a la misma función que usa el módulo de imprimir:
    generarEscarapela(json2.data);

  } catch (err) {
    alert('No se pudo generar la escarapela:\n' + err.message);
  }
};


    } catch (err) {
      msgAsis.textContent = '❌ ' + err.message;
    }
  });

  // 4) Escaneo con cámara / pistola (igual que antes)
  window.iniciarEscaneo = () => {
    document.getElementById('readerContainer').style.display   = 'block';
    document.getElementById('pistolaContainer').style.display = 'none';
    if (typeof Html5Qrcode === 'undefined') {
      alert('Falta incluir html5-qrcode.');
      return;
    }
    const scanner = new Html5Qrcode('reader');
    scanner.start(
      { facingMode: 'environment' },
      { fps: 10, qrbox: 250 },
      decoded => {
        processScan(decoded);
        scanner.stop().then(() => {
          scanner.clear();
          document.getElementById('readerContainer').style.display = 'none';
        });
      },
      _err => {}
    ).catch(() => {
      alert('No se pudo abrir la cámara.');
      document.getElementById('readerContainer').style.display = 'none';
    });
  };

  window.activarModoPistola = () => {
    document.getElementById('readerContainer').style.display   = 'none';
    document.getElementById('pistolaContainer').style.display = 'block';
    document.getElementById('pistolaInput').focus();
  };

  document.getElementById('pistolaInput')?.addEventListener('input', function() {
    const txt = this.value.trim();
    if (txt.startsWith('{') && txt.endsWith('}')) {
      processScan(txt);
      this.value = '';
    }
  });

  function processScan(payload) {
    let data;
    try {
      data = typeof payload === 'string' ? JSON.parse(payload) : payload;
    } catch {
      return alert('QR inválido');
    }
    if (!data.cedula) {
      return alert('El QR no contiene cédula.');
    }
    cedulaInput.value = data.cedula;
    buscarBtn.click();
  }
});
