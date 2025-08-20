let ultimoNombre = '';
  let ultimoDeporte = '';

  document.getElementById('form-consulta').addEventListener('submit', async function (e) {
    e.preventDefault();
    const cedula = e.target.cedula.value.trim();

    if (!cedula) return alert("Debe ingresar una cédula.");

    try {
      const res = await fetch(`../app/controller/clienteConsultaController.php?cedula=${cedula}`);
      const data = await res.json();

      if (!res.ok) {
        alert(data.error || "Cliente no encontrado.");
        return;
      }

      // Guardar datos globales
      ultimoNombre = data.nombre || '';
      ultimoDeporte = data.deporte || '';

      // Generar QR
      const qrData = JSON.stringify(data);
      const qrImg = document.getElementById('qrImagenConsulta');
      const qrBox = document.getElementById('qrConsulta');
      const btnPrint = document.getElementById('btnPrint');

      QRCode.toDataURL(qrData, { width: 256, margin: 1 }, (err, url) => {
        if (err) return console.error("QR error:", err);
        qrImg.src = url;
        qrBox.classList.remove('hidden');
        btnPrint.classList.remove('hidden');
      });

    } catch (err) {
      console.error(err);
      alert("Error al consultar cliente.");
    }
  });

  window.printQR = function () {
    const qrImg = document.getElementById('qrImagenConsulta');
    const win = window.open('', '_blank');

    const html = `
      <html>
        <head>
          <title>Imprimir QR</title>
        </head>
        <body style="text-align:center; font-family: Arial, sans-serif; background-color: #fff;">
          <h2 style="margin-top: 30px;">Código QR</h2>

          <div style="
            display: inline-block;
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
          ">
            ${ultimoNombre ? `
              <div style="
                border: 2px solid #3b82f6;
                background-color:rgb(233, 240, 249);
                border-radius: 8px;
                padding: 8px 16px;
                margin-bottom: 20px;
                display: inline-block;
              ">
                <p style="
                  color:rgb(108, 137, 236);
                  font-size: 16px;
                  font-weight: bold;
                  margin: 0;
                ">
                  Nombre: ${ultimoNombre}
                </p>
              </div>
            ` : ''}

            <img src="${qrImg.src}" style="width:300px; height:300px;" />

            ${ultimoDeporte ? `
              <div style="
                border: 2px solid #4285F4;
                background-color:rgb(111, 161, 242);
                border-radius: 8px;
                padding: 8px 16px;
                margin-top: 20px;
                display: block;
                width: fit-content;
                margin-left: auto;
                margin-right: auto;
              ">
                <p style="
                  color: #000;
                  font-size: 16px;
                  font-weight: bold;
                  margin: 0;
                ">
                  Deporte: ${ultimoDeporte}
                </p>
              </div>
            ` : ''}
          </div>

          <script>window.onload = function(){ window.print(); }</script>
        </body>
      </html>
    `;

    win.document.write(html);
    win.document.close();
  };