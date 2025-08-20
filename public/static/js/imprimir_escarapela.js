// public/static/js/imprimir_escarapela.js

document.addEventListener('DOMContentLoaded', () => {
  const form        = document.getElementById('formEscarapela');
  const msg         = document.getElementById('msgEscarapela');
  const preview     = document.getElementById('qrPreview');
  const spanNombre  = document.getElementById('qrNombre');
  const spanEmpresa = document.getElementById('qrEmpresa');
  const spanNIT     = document.getElementById('qrNIT');
  const qrCodeDiv   = document.getElementById('qrCode');
  const btnPDF      = document.getElementById('btnAbrirPDF');
  let currentVisitor = null;

  form.addEventListener('submit', async e => {
    e.preventDefault();
    msg.textContent = '';
    msg.className   = '';
    preview.classList.add('hidden');
    qrCodeDiv.innerHTML = '';
    currentVisitor = null;

    const cedula = form.cedula.value.trim();
    if (!cedula) {
      msg.textContent = 'Debe ingresar una cédula válida.';
      msg.className   = 'text-red-600';
      return;
    }

    try {
      const url = `../app/controller/EscarapelaController.php?cedula=${encodeURIComponent(cedula)}`;
      const res = await fetch(url);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const payload = await res.json();

      if (!payload.success) {
        msg.textContent = payload.message;
        msg.className   = 'text-red-600';
        return;
      }

      currentVisitor = payload.data;

      // Rellenamos la vista
      spanNombre.textContent  = currentVisitor.nombre;
      spanEmpresa.textContent = currentVisitor.empresa;
      spanNIT.textContent     = currentVisitor.nit;

      // Generamos el QR
      new QRCode(qrCodeDiv, {
        text: JSON.stringify(currentVisitor),
        width: 200,
        height: 200
      });

      preview.classList.remove('hidden');

    } catch (err) {
      console.error('Error al buscar visitante:', err);
      msg.textContent = 'Error de conexión o respuesta inválida.';
      msg.className   = 'text-red-600';
    }
  });

  btnPDF.addEventListener('click', () => {
    if (!currentVisitor) return;
    generarEscarapela(currentVisitor);
  });
});

//
// Exponemos la función de generación para que pueda ser llamada
// desde otros módulos (por ejemplo, el flujo de Asistencia).
//
window.generarEscarapela = async function(currentVisitor) {
  // 1) Map de plantillas por id_deporte
  const plantillaMap = {
    1: 'assets/Futbol.pdf',
    2: 'assets/Bolos.pdf',
    3: 'assets/Billar.pdf',
    4: 'assets/Tenis.pdf',
    5: 'assets/Squash.pdf',
    6: 'assets/Golf.pdf',
    7: 'assets/Atletismo.pdf',
  };
  const plantilla = plantillaMap[currentVisitor.id_deporte];
  if (!plantilla) {
    alert('No hay plantilla para el deporte seleccionado.');
    return;
  }

  try {
    // 2) Carga la plantilla
    const arrayBuffer = await fetch(plantilla)
      .then(r => { if (!r.ok) throw new Error(`Plantilla fetch HTTP ${r.status}`); return r.arrayBuffer(); });

    const pdfDoc = await PDFLib.PDFDocument.load(arrayBuffer);

    // ==== REGISTRA fontkit ====
    pdfDoc.registerFontkit(fontkit);

    // 3) Carga e incrusta las fuentes
    const boldPath    = 'assets/fonnts.com-Bebas_Neue_Pro_Bold.otf';
    const regularPath = 'assets/fonnts.com-Bebas_Neue_Pro_Regular.otf';
    const [boldBytes, regularBytes] = await Promise.all([
      fetch(boldPath).then(r => { if (!r.ok) throw new Error(`Bold font fetch HTTP ${r.status}`); return r.arrayBuffer(); }),
      fetch(regularPath).then(r => {
        if (r.ok) return r.arrayBuffer();
        console.warn('Regular font no encontrada, usando bold como fallback');
        return fetch(boldPath).then(r2 => r2.arrayBuffer());
      })
    ]);
    const boldFont    = await pdfDoc.embedFont(boldBytes);
    const regularFont = await pdfDoc.embedFont(regularBytes);

    const page = pdfDoc.getPages()[0];

    // 4) Insertar el QR
    const tempDiv = document.createElement('div');
    tempDiv.style.display = 'none';
    document.body.appendChild(tempDiv);
    new QRCode(tempDiv, {
      text: JSON.stringify(currentVisitor),
      width: 200,
      height: 200
    });
    const canvas = tempDiv.querySelector('canvas');
    const pngUrl = canvas.toDataURL('image/png');
    const pngImg = await pdfDoc.embedPng(pngUrl);
    document.body.removeChild(tempDiv);

    page.drawImage(pngImg, { x: 185, y: 30, width: 90, height: 90 });

    // 5) Dibujar textos con las fuentes y tamaños pedidos
    page.setFont(boldFont);
    page.setFontSize(17);
    page.drawText(currentVisitor.nombre, { x: 20, y: 110 });

    page.setFont(regularFont);
    page.setFontSize(14);
    page.drawText(currentVisitor.empresa, { x: 20, y: 86 });

    page.setFont(boldFont);
    page.setFontSize(14);
    page.drawText(currentVisitor.nit, { x: 20, y: 66 });

    // 6) Guardar y lanzar descarga
    const pdfBytes = await pdfDoc.save();
    const blob     = new Blob([pdfBytes], { type: 'application/pdf' });
    const link     = document.createElement('a');
    link.href      = URL.createObjectURL(blob);
    link.download  = `escarapela_${currentVisitor.cedula}.pdf`;
    document.body.appendChild(link);
    link.click();
    link.remove();

  } catch (err) {
    console.error('Error generando PDF con fuentes:', err);
    alert(`No se pudo generar el PDF:\n${err.message}`);
  }
};
