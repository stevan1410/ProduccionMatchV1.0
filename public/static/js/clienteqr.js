  let ultimoDeporte = ''; // 🔁 Variable global para impresión

  document.getElementById('form-cliente').addEventListener('submit', async function (e) {
    e.preventDefault();

    // 1. Obtener datos del formulario
    const formData = new FormData(e.target);
    const data = {};
    formData.forEach((value, key) => {
      data[key] = value.trim();
    });

    // 2. Enviar al backend (registrar cliente)
    try {
      const response = await fetch('../app/controller/clienteController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });

      const result = await response.json();

      if (!response.ok) {
        alert(result.error || 'Error desconocido al registrar cliente.');
        return;
      }

      alert(result.mensaje || 'Cliente registrado correctamente.');

      // 3. Generar código QR grande
      const jsonString = JSON.stringify(data);

      const qrContainer = document.getElementById('qrPreview');
      const qrImg = document.getElementById('qrImage');
      const downloadLink = document.getElementById('downloadQR');
      const actions = document.getElementById('qrActions');

      QRCode.toDataURL(jsonString, { width: 512, margin: 2 }, function (err, url) {
        if (err) {
          console.error('Error generando el QR:', err);
          return;
        }

        // Mostrar imagen QR
        qrImg.src = url;
        qrContainer.classList.remove('hidden');
        downloadLink.href = url;
        actions.classList.remove('hidden');

        // Mostrar deporte debajo del QR
        const deporteTexto = document.getElementById('deporteCliente');
        if (data.deporte) {
          deporteTexto.textContent = `Deporte: ${data.deporte}`;
          deporteTexto.classList.remove('hidden');
          ultimoDeporte = data.deporte; // 🔁 Guardar para imprimir
        } else {
          deporteTexto.textContent = '';
          deporteTexto.classList.add('hidden');
          ultimoDeporte = '';
        }
      });

      // 4. Limpiar el formulario
      e.target.reset();

    } catch (error) {
      console.error('Error en la solicitud:', error);
      alert('No se pudo registrar el cliente. Verifica tu conexión.');
    }
  });

 // 5. Función para imprimir QR
window.printQR = function () {
  const qrImg = document.getElementById('qrImage');
  const win = window.open('', '_blank');

  win.document.write(`
    <html>
      <head>
        <title>Imprimir QR</title>
      </head>
      <body style="text-align:center; font-family: Arial, sans-serif; background-color: #fff;">
        <h2 style="margin-top: 30px;">Código QR</h2>

        <div style="
          display: inline-block;
          background-color: #fef08a;
          border-radius: 12px;
          padding: 20px;
          box-shadow: 0 0 10px rgba(0,0,0,0.1);
          text-align: center;
        ">
          <img src="${qrImg.src}" style="width:300px; height:300px;" />
          ${ultimoDeporte ? `
            <div style="
              border: 2px solid #4285F4;
              background-color: #fff;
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
  `);

  win.document.close();
};
