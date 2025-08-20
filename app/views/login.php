<?php 
// app/views/login.php

// Ya arrancamos sesión en el controlador, aquí sólo recogemos el error:
$error = $_SESSION['auth_error'] ?? '';
unset($_SESSION['auth_error']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login – MPS</title>

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600&display=swap" rel="stylesheet" />

  <style>
    body {
      font-family: 'Montserrat', sans-serif;
    }

    /* Fondo resplandor detrás del logo MATCH */
    .match-glow::before {
      content: '';
      position: absolute;
      inset: 0;
      z-index: -1;
      background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, transparent 70%);
      filter: blur(20px);
      opacity: 0.7;
    }

    /* Borde resplandor individual alrededor de letras MATCH */
    .match-glow img {
      filter:
        drop-shadow(0 0 1px #ffffff)
        drop-shadow(0 0 2px #ffffff)
        drop-shadow(0 0 4px rgba(255,255,255,0.3));
    }

    .glow-box {
      box-shadow: 0 0 30px rgba(59, 130, 246, 0.25);
      transition: box-shadow 0.4s ease;
    }

    .glow-box:hover {
      box-shadow: 0 0 50px rgba(59, 130, 246, 0.5);
    }
  </style>
</head>

<body class="bg-gradient-to-b from-[#212A31] to-[#161E3C] min-h-screen flex flex-col items-center justify-center px-4">

  <!-- Logo MATCH con resplandor -->
  <div class="relative mb-14 match-glow">
    <img src="static/images/Match-b_alt.png" alt="Logo Match" class="w-64 mx-auto" />
  </div>

  <!-- Login Box -->
  <div class="bg-[#1C2431] rounded-xl max-w-md w-full p-8 glow-box text-white text-sm">

    <!-- Logo MPS con sombra azul -->
    <div class="flex justify-center mb-4">
      <img src="static/images/MPS_Negativo 5.png" alt="Logo MPS" class="w-36 drop-shadow-[0_0_12px_rgba(59,130,246,0.5)]">
    </div>

    <!-- Título -->
    <h2 class="text-center text-lg font-semibold mb-6">Inicio de sesión</h2>

    <!-- Error si existe -->
    <?php if ($error): ?>
      <div class="bg-red-100 text-red-700 px-4 py-2 rounded mb-4 text-center text-sm">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <!-- Formulario -->
    <form method="POST" action="login.php" class="space-y-4">
      <input type="text" name="usuario" placeholder="Usuario" required
        class="w-full rounded-full px-4 py-2 bg-gray-100 text-gray-800 outline-none focus:ring-2 focus:ring-blue-400" />

      <input type="password" name="password" placeholder="Contraseña" required
        class="w-full rounded-full px-4 py-2 bg-gray-100 text-gray-800 outline-none focus:ring-2 focus:ring-blue-400" />

      <button type="submit" name="login" value="1"
        class="w-full rounded-full py-2 bg-blue-500 hover:bg-blue-600 text-white font-semibold transition duration-300">
        Iniciar Sesión
      </button>
    </form>

    <footer class="text-center text-xs text-gray-400 mt-6">
      © <?= date('Y') ?> MPS Systems. Todos los derechos reservados.
    </footer>
  </div>

</body>
</html>
