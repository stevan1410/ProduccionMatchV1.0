<!-- Fuente moderna -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

<h2 class="titulo-pagina">
  <span class="icono">✔</span> Imprimir Escarapela
</h2>

<div class="contenedor-flex">
  <!-- Formulario de búsqueda -->
  <form id="formEscarapela" class="tarjeta">
    <label class="block">
      <span class="text-sm text-gray-700">Buscar por cédula</span>
      <div class="input-wrapper">
        <span class="icono-input">🔍</span>
        <input type="text" name="cedula" id="cedula" placeholder="Ingrese la cédula" maxlength="15" required>
      </div>
    </label>

    <button type="submit" class="btn-principal">
      Buscar y Generar QR
    </button>

    <div id="msgEscarapela" class="mensaje"></div>
  </form>

  <!-- Vista previa QR -->
  <div id="qrPreview" class="tarjeta hidden">
    <h3 class="subtitulo">Datos del Visitante:</h3>
    <p><strong>Nombre:</strong> <span id="qrNombre"></span></p>
    <p><strong>Empresa:</strong> <span id="qrEmpresa"></span></p>
    <p><strong>NIT:</strong> <span id="qrNIT"></span></p>

    <div id="qrCode" class="qr-contenedor"></div>

    <button id="btnAbrirPDF" class="btn-secundario">
      Abrir PDF con Escarapela
    </button>
  </div>
</div>

<style>
  html, body {
    margin: 0;
    padding: 0;
    height: 100%;
    min-height: 100%;
    background: linear-gradient(to bottom, #F3F7F8, #9ABBC6);
    background-attachment: fixed;
    font-family: 'Poppins', sans-serif;
  }

  #app, .main-wrapper, .content-wrapper {
    background: transparent !important;
    min-height: 100%;
  }

  .titulo-pagina {
    text-align: center;
    font-size: 2rem;
    font-weight: 600;
    color: #3C5562;
    margin-bottom: 2rem;
    margin-top: 1rem;
  }

  .titulo-pagina .icono {
    font-size: 1.5rem;
    margin-right: 0.5rem;
    color: #446677;
  }

  .contenedor-flex {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    gap: 2rem;
    flex-wrap: wrap;
    padding: 0 1rem;
  }

  .tarjeta {
    flex: 1 1 350px;
    max-width: 400px;
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0px 4px 12px rgba(0,0,0,0.08);
    border: 1px solid #E0E6EA;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .tarjeta:hover {
    transform: translateY(-2px);
    box-shadow: 0px 6px 16px rgba(0,0,0,0.12);
  }

  .input-wrapper {
    position: relative;
    margin-top: 0.5rem;
  }

  .input-wrapper input {
    width: 100%;
    padding: 0.6rem 0.8rem 0.6rem 2rem;
    border: 1px solid #C4D8DD;
    border-radius: 8px;
    font-size: 0.95rem;
    outline: none;
    transition: border-color 0.2s;
  }

  .input-wrapper input:focus {
    border-color: #446677;
  }

  .icono-input {
    position: absolute;
    top: 50%;
    left: 0.6rem;
    transform: translateY(-50%);
    font-size: 1rem;
    color: #6A96A6;
  }

  .btn-principal {
    background-color: #446677;
    color: white;
    padding: 0.7rem 1rem;
    border-radius: 8px;
    font-weight: 600;
    width: 100%;
    margin-top: 1rem;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
  }

  .btn-principal:hover {
    background-color: #3C5562;
  }

  .btn-secundario {
    background-color: #3C5562;
    color: white;
    padding: 0.7rem 1rem;
    border-radius: 8px;
    font-weight: 600;
    width: 100%;
    margin-top: 1.5rem;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
  }

  .btn-secundario:hover {
    background-color: #2F3F48;
  }

  .subtitulo {
    font-size: 1rem;
    font-weight: 600;
    color: #6A96A6;
    margin-bottom: 0.8rem;
  }

  .qr-contenedor {
    margin-top: 1rem;
    display: flex;
    justify-content: center;
  }

  .mensaje {
    text-align: center;
    font-size: 0.85rem;
    color: #666;
    margin-top: 0.5rem;
  }
</style>

<script src="https://unpkg.com/@pdf-lib/fontkit/dist/fontkit.umd.js"></script>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script src="https://unpkg.com/pdf-lib/dist/pdf-lib.min.js"></script>
<script src="static/js/imprimir_escarapela.js"></script>
<script>
  // Validación para solo números y máximo 15 dígitos
  document.getElementById('cedula').addEventListener('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 15);
  });
</script>
