<?php
// config/email.php

return [
    // Host SMTP de Office 365
    'host'       => 'smtp.office365.com',

    // Credenciales de tu cuenta en Office 365
    'username'   => 'intranetmps@mps.com.co',
    'password'   => 'TcGWf8msTky$v*t4WD',

    // Tipo de cifrado: STARTTLS
    // (PHPMailer espera 'tls' o 'ssl', pero para Office 365 es TLS en el puerto 587)
    'encryption' => 'tls',

    // Puerto SMTP para Office 365 + STARTTLS
    'port'       => 587,

    // “De” (From) – debe coincidir con la cuenta que estás autenticando
    'from_email' => 'intranetmps@mps.com.co',
    'from_name'  => 'Sistema de Reservas MPS',

    // Destinatario de copia (por ejemplo, tu área de soporte o administrador)
    'support_email' => 'aprendizti@mps.com.co',
];
