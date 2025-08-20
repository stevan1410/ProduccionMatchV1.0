<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Registro Cliente</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
  :root {
      --text: #1e1f24;
      --background: #161E3C;
      --primary: #fff;
      --secondary: #f4f5f9;
      --accent: #F0D837;
      --accent-hover: #e5c823;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: "Poppins", sans-serif;
      background: var(--background);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }

    .page-grid {
      width: 100%;
      max-width: 1024px;
      background: var(--primary);
      border-radius: 0.75rem;
      display: grid;
      overflow: hidden;
      min-height: 40rem;
      display: none;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    }

    @media (min-width: 768px) {
      .page-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    .banner,
    .form-wrapper {
      padding: 2rem;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .banner {
      background: var(--secondary);
      order: 2;
    }

    .banner img {
      width: 250px;
      max-width: 100%;
    }

    .form-section {
      width: 100%;
      max-width: 480px;
    }

    .header {
      margin-bottom: 2rem;
    }

    .header h1 {
      font-size: 1.5rem;
      font-weight: 600;
    }

    .header p {
      opacity: 0.8;
    }

    .form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1rem;
    }

    @media (max-width: 640px) {
      .form-grid {
        grid-template-columns: 1fr;
      }

      .full-width,
      .terms {
        grid-column: span 1 !important;
      }
    }

    .field {
      display: flex;
      flex-direction: column;
      gap: 0.3rem;
      margin-bottom: 1rem;
    }

    .field input {
      padding: 0 1rem;
      line-height: 48px;
      border-radius: 0.5rem;
      border: none;
      background: #e9f0fe;
      box-shadow: 0 0 0 2px #eee;
      font-family: inherit;
    }

    .btn {
      border: none;
      border-radius: 0.5rem;
      width: 100%;
      padding: 0.75rem;
      font-weight: 600;
      font-size: 1rem;
      margin-top: 1rem;
      cursor: pointer;
      transition: 0.3s ease;
    }

    .btn-primary {
      background-color: var(--accent);
      color: var(--text);
    }

    .btn-primary:hover {
      background-color: var(--accent-hover);
    }

    .footer {
      margin-top: 1rem;
      text-align: center;
      font-size: 0.9rem;
    }

    .full-width {
      grid-column: span 2;
    }

    .terms {
      margin-top: 1rem;
      grid-column: span 2;
    }

    .terms label {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.9rem;
    }

    .terms a {
      color: var(--accent);
      text-decoration: underline;
    }

    .terms input[type="checkbox"] {
      accent-color: var(--accent);
    }

    #politica-modal {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.6);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 50;
    }

    .modal-box {
      background: white;
      padding: 2rem;
      border-radius: 0.75rem;
      width: 90%;
      max-width: 500px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    }

    .modal-box h2 {
      font-size: 1.2rem;
      font-weight: 600;
      margin-bottom: 1rem;
    }

    .modal-box p {
      margin-bottom: 1.5rem;
      font-size: 0.95rem;
      color: #444;
    }

    .modal-box button {
      background-color: var(--accent);
      color: var(--background);
      border: none;
      padding: 0.6rem 1.2rem;
      border-radius: 0.4rem;
      cursor: pointer;
      font-weight: 600;
    }

    .modal-box button:hover {
      background-color: var(--accent-hover);
    }

    .modal {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.6);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 50;
    }

    .modal-content {
      background: white;
      padding: 2rem;
      border-radius: 8px;
      max-width: 480px;
      text-align: center;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
    }
  </style>
</head>
<body>

<!-- Modal inicial -->
<div id="politica-modal">
  <div class="modal-box">
    <h2>Política de Tratamiento de Datos</h2>
    <p>
      Al diligenciar este formulario, aceptas que tus datos sean utilizados para gestionar tu ingreso al evento.
      Serán tratados conforme a la Ley de Protección de Datos Personales. No compartiremos tu información con terceros.
    </p>
    <button onclick="aceptarPolitica()">Aceptar</button>
  </div>
</div>

<!-- Modal términos -->
<div class="modal" id="dataModal">
  <div class="modal-content">
    <h3>Política de Tratamiento de Datos</h3>
    <p>
      Al diligenciar este formulario, aceptas que tus datos sean utilizados para gestionar tu ingreso al evento. Serán tratados conforme a la Ley de Protección de Datos Personales.
      <br><br>
      No compartiremos tu información con terceros. Puedes consultar nuestra política completa en el sitio oficial.
    </p>
    <button onclick="cerrarModal()">Aceptar</button>
  </div>
</div>
<!-- Formulario -->
<div class="page-grid" id="formulario"> 
  <section class="banner">
    <div style="display: flex; flex-direction: column; align-items: center; padding-top: 3rem;">
      <!-- Logo más grande -->
      <img src="static/images/Match-b_alt.png" alt="Logo" style="width: 220px; margin-bottom: 3rem;">

      <!-- Esfera (mantiene su tamaño original) -->
      <img src="https://blogger.googleusercontent.com/img/a/AVvXsEghdXVxxAlp1t_cKedjD8EZ9toGFYAPe_c40Sdogsj12fzOjV65u4rsHBVo7jnViKGu7pFKEncx3FcIh9GAJqz0IXOwuX1HW5hA_9uy58L4bOj-uZUWTysmgi9WMf1FTdD_EmL2xeVFsJhSf3gr8c5tiGX8frQdZtUv1ny-LEui0HDr0RmCCmY0bUaA" alt="Decoración" style="width: 250px;">
    </div>
  </section>


    <section class="form-wrapper">
   <form id="preregForm" class="form-section">
        <div class="header">
          <h1>Registro de Cliente</h1>
          <p>Por favor completa tus datos para ingresar</p>
        </div>

        <div class="form-grid">
          <!-- CÉDULA -->
          <div class="field">
  <label>Cédula</label>
  <input type="text" id="cedula" name="cedula" placeholder="Ej: 1023321234" required>
</div>
          <!-- Nombre -->
         <div class="field">
  <label>Nombre completo</label>
  <input type="text" id="nombre" name="nombre" placeholder="Ej: Juan Pérez" required>
</div>
          <!-- Empresa -->
          <div class="field">
            <label>Empresa</label>
            <input type="text" name="empresa" placeholder="Ej: Mi Empresa S.A." required>
          </div>
          <!-- NIT -->
         <div class="field">
  <label>NIT</label>
  <input type="text" id="nit" name="nit" placeholder="Sin dígitos de verificación" required>
</div>

          <!-- Cargo -->
          <div class="field">
            <label>Cargo</label>
            <input type="text" name="cargo" placeholder="Ej: Gerente">
          </div>
          <!-- Deporte -->
          <div class="field">
  <label>Deporte</label>
  <input type="text" id="deporte" name="deporte" placeholder="Ej: Fútbol">
</div>
          <!-- Celular -->
          <div class="field">
  <label>Celular</label>
  <input type="tel" id="celular" name="celular" placeholder="Ej: +57 3001234567">
</div>
          <!-- Correo -->
          <div class="field full-width">
            <label>Correo Electrónico</label>
            <input type="email" name="correo" placeholder="Ej: cliente@email.com" required>
          </div>

          <div class="terms">
            <label>
              <input type="checkbox" required>
              <span>Acepto los <a href="#" id="verTerminos">términos y condiciones</a></span>
            </label>
          </div>

          <button id="submitBtn" type="submit" class="btn btn-primary full-width">
            Completar Registro
          </button>
        </div>
      </form>
    </section>
  </div>
<!-- Scripts de modal -->
  <script>
    function aceptarPolitica() {
      document.getElementById("politica-modal").style.display = "none";
      document.getElementById("formulario").style.display = "grid";
    }
    const modal = document.getElementById('dataModal');
    document.getElementById('verTerminos').addEventListener('click', e => {
      e.preventDefault();
      modal.style.display = 'flex';
    });
    function cerrarModal() {
      modal.style.display = 'none';
    }
    window.addEventListener('DOMContentLoaded', () => {
      document.getElementById("politica-modal").style.display = "flex";
    });
  </script>

  <!-- Script de preregistro -->
  <script src="static/js/preregistro.js"></script>

  <script>
  // Solo números
  const soloNumeros = (e) => {
    e.target.value = e.target.value.replace(/[^\d]/g, '');
  };

  // Solo letras y espacios
  const soloLetras = (e) => {
    e.target.value = e.target.value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]/g, '');
  };

  // Cédula (números)
  document.getElementById('cedula').addEventListener('input', soloNumeros);

  // Nombre (letras)
  document.getElementById('nombre').addEventListener('input', soloLetras);

  // NIT (números)
  document.getElementById('nit').addEventListener('input', soloNumeros);

  // Deporte (letras)
  document.getElementById('deporte').addEventListener('input', soloLetras);

  // Celular (solo dígitos, permite "+")
  document.getElementById('celular').addEventListener('input', function(e) {
    this.value = this.value.replace(/[^\d+]/g, '');
  });
</script>


</body>
</html>
