let qrScanner;
let clienteActual = {};

document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('formCliente');
  const pistolaInput = document.getElementById('pistolaInput');
  const marcaId = document.getElementById('marca_id').value;
  const nombreMarca = document.getElementById('nombre_marca').value;

  // Enviar formulario
  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    if (!clienteActual || !clienteActual.cedula) {
      alert("Primero escanee un cliente válido con cédula.");
      return;
    }

    try {
      // Intentar registrar solo en la tabla de registro_marca
      const registroResp = await fetch('../app/controller/registroMarcaParticipacionController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          cliente_cedula: clienteActual.cedula,
          marca_id: marcaId
        })
      });

      const registroData = await registroResp.json();

      if (!registroResp.ok) throw new Error(registroData.error || 'Error al registrar participación.');

      document.getElementById('mensaje').textContent = "✅ Registro guardado exitosamente.";
      form.reset();
      clienteActual = {};

    } catch (error) {
      alert("❌ " + (error.message || "Ocurrió un error al guardar."));
    }
  });

  // Modo pistola
  if (pistolaInput) {
    let buffer = '';
    pistolaInput.addEventListener('input', function () {
      buffer = this.value;
      if (buffer.trim().endsWith('}')) {
        procesarTextoEscaneado(buffer.trim());
        this.value = '';
        this.disabled = true;
        buffer = '';
      }
    });
  }
});

function iniciarEscaneo() {
  const readerContainer = document.getElementById('readerContainer');
  const pistolaContainer = document.getElementById('pistolaContainer');

  readerContainer.style.display = 'block';
  pistolaContainer.style.display = 'none';

  if (qrScanner) return;

  qrScanner = new Html5Qrcode("reader");
  qrScanner.start(
    { facingMode: "environment" },
    { fps: 10, qrbox: 250 },
    onScanSuccess
  ).catch(err => {
    alert("No se pudo iniciar el escaneo con cámara: " + err);
    readerContainer.style.display = 'none';
    qrScanner = null;
  });
}

function onScanSuccess(decodedText) {
  procesarTextoEscaneado(decodedText);

  qrScanner.stop().then(() => {
    qrScanner.clear();
    qrScanner = null;
    document.getElementById('readerContainer').style.display = 'none';
  });
}

function procesarTextoEscaneado(texto) {
  try {
    let data = {};

    if (texto.trim().startsWith('{')) {
      data = JSON.parse(texto);

      if (data.nombre_apellidos && !data.nombre) {
        data.nombre = data.nombre_apellidos;
      }

    } else if (texto.includes('\t')) {
      const partes = texto.split('\t');
      data = {
        nombre: partes[0] || '',
        correo: partes[1] || '',
        empresa: partes[2] || '',
        nit: partes[3]?.replace(/[.\-]/g, '') || '',
        celular: partes[4] || '',
        cargo: partes[5] || '',
        deporte: partes[6] || '',
        cedula: partes[7] || '' // Asegúrate que venga en la posición correcta
      };
    }

    // Mostrar en campos del formulario
    document.getElementById('nombre').value = data.nombre || '';
    document.getElementById('correo').value = data.correo || '';
    document.getElementById('empresa').value = data.empresa || '';
    document.getElementById('nit').value = data.nit || '';
    document.getElementById('celular').value = data.celular || '';
    document.getElementById('cargo').value = data.cargo || '';
    document.getElementById('deporte').value = data.deporte || '';

    clienteActual = data;

  } catch (e) {
    alert("El código escaneado no contiene datos válidos.");
  }
}

function activarModoPistola() {
  const readerContainer = document.getElementById('readerContainer');
  const pistolaContainer = document.getElementById('pistolaContainer');
  const pistolaInput = document.getElementById('pistolaInput');

  if (qrScanner) {
    qrScanner.stop().then(() => {
      qrScanner.clear();
      qrScanner = null;
      readerContainer.style.display = 'none';
    }).catch(console.error);
  }

  pistolaContainer.style.display = 'block';
  pistolaInput.disabled = false;
  pistolaInput.focus();
}

window.iniciarEscaneo = iniciarEscaneo;
window.activarModoPistola = activarModoPistola;
