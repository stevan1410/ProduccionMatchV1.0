async function generateBoletaPDF(boletas, nombre, cedula) {
  const urlTpl           = '/match/public/assets/BOLETA.pdf';
  const existingPdfBytes = await fetch(urlTpl).then(r => r.arrayBuffer());
  const { PDFDocument, rgb, StandardFonts } = PDFLib;

  // Sólo cargamos la plantilla una vez
  const tplDoc = await PDFDocument.load(existingPdfBytes);
  const pdfDoc = await PDFDocument.create();
  const font   = await pdfDoc.embedFont(StandardFonts.HelveticaBold);

  for (let cons of boletas) {
    // COPIAR la página plantilla **dentro** del bucle
    const [templatePage] = await pdfDoc.copyPages(tplDoc, [0]);
    const page = pdfDoc.addPage(templatePage);

    const { height }  = page.getSize();
    const textoConsec = String(cons).padStart(4, '0');

    // Nombre
    page.drawText(nombre, {
      x: 475,
      y: 165,
      size: 10,
      font,
      color: rgb(0, 0, 0),
    });

    // Cédula
    page.drawText(cedula, {
      x: 480,
      y: 110,
      size: 14,
      font,
      color: rgb(0, 0, 0),
    });

    // Consecutivo real
    page.drawText(textoConsec, {
      x: 480,
      y: 47,
      size: 14,
      font,
      color: rgb(0, 0, 0),
    });
  }

  // Serializar y abrir
  const pdfBytes = await pdfDoc.save();
  const blob     = new Blob([pdfBytes], { type: 'application/pdf' });
  window.open(URL.createObjectURL(blob));
}


// 2) Lógica de la página y formulario
document.addEventListener('DOMContentLoaded', () => {
  const form            = document.getElementById('formBoleta');
  const kpiCount        = document.getElementById('kpiCount');
  const modal           = document.getElementById('modalResumen');
  const resCedula       = document.getElementById('resCedula');
  const resConsecutivos = document.getElementById('resConsecutivos');
  const monedaToggle    = document.getElementById('monedaToggle');
  const reimprimirBtn   = document.getElementById('reimprimirBtn');
  const label           = document.getElementById('labelMoneda');
  const dot             = label.querySelector('.dot');

  async function updateKPI() {
    try {
      const resp = await fetch('/match/app/controller/TotalBoletasController.php');
      const data = await resp.json();
      if (resp.ok && data.totalBoletas != null) {
        kpiCount.textContent = data.totalBoletas;
      }
    } catch (err) {
      console.error('Error al obtener KPI:', err);
    }
  }
  updateKPI();

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const payload = {
      numeroFactura: form.numeroFactura.value,
      montoFactura:  parseFloat(form.montoFactura.value),
      cedulaCliente: form.cedulaCliente.value,
      tipo_moneda:   monedaToggle.checked ? 'USD' : 'COP'
    };

    try {
      const resp = await fetch('/match/app/controller/BoletaController.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(payload),
      });
      const data = await resp.json();
      if (!resp.ok) throw new Error(data.error || 'Error en servidor');

      // Mostrar modal
      resCedula.textContent = payload.cedulaCliente;
      resConsecutivos.innerHTML = '';
      if (data.boletas?.length) {
        data.boletas.forEach(id => {
          const li = document.createElement('li');
          li.textContent = String(id).padStart(4, '0');
          resConsecutivos.appendChild(li);
        });
      }
      if (data.message) {
        const li = document.createElement('li');
        li.textContent = data.message;
        resConsecutivos.appendChild(li);
      }
      modal.classList.remove('hidden');

      // Generar PDF con nombre y cédula separados
      generateBoletaPDF(
        data.boletas,
        data.clienteNombre,
        payload.cedulaCliente
      );

      updateKPI();
    } catch (err) {
      alert('Hubo un problema: ' + err.message);
    }
  });

  monedaToggle.addEventListener('change', () => {
    if (monedaToggle.checked) {
      dot.style.transform = 'translateX(100%)';
      label.classList.replace('bg-green-500','bg-blue-500');
    } else {
      dot.style.transform = 'translateX(0)';
      label.classList.replace('bg-blue-500','bg-green-500');
    }
  });
});
