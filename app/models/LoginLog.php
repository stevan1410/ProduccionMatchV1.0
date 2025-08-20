<?php
// app/models/LoginLog.php

/**
 * Modelo LoginLog
 * Registra eventos de autenticación: login_ok, login_fail, logout.
 */
class LoginLog
{
    private PDO $pdo;

    /**
     * @param PDO $pdo Conexión PDO
     */
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Registra un evento genérico de login.
     *
     * @param string      $accion    'login_ok' | 'login_fail' | 'logout'
     * @param int|null    $idUser
     * @param string|null $username
     * @param string|null $detalle   Texto con causa del fallo u observaciones
     * @return bool
     */
    public function log(string $accion, ?int $idUser, ?string $username, ?string $detalle = null): bool
    {
        $sql = "INSERT INTO login_log
                  (id_user, username, accion, ip_address, user_agent, detalle)
                VALUES
                  (:id_user, :username, :accion, :ip_address, :user_agent, :detalle)";
        $stmt = $this->pdo->prepare($sql);

        [$ip, $ua] = [$this->getClientIp(), $this->getUserAgent()];

        return $stmt->execute([
            ':id_user'   => $idUser,
            ':username'  => $username,
            ':accion'    => $accion,
            ':ip_address'=> $ip,
            ':user_agent'=> $ua,
            ':detalle'   => $detalle,
        ]);
    }

    /**
     * Atajo: login exitoso.
     */
    public function logLoginOk(int $idUser, string $username): bool
    {
        return $this->log('login_ok', $idUser, $username, null);
    }

    /**
     * Atajo: login fallido con detalle de causa.
     */
    public function logLoginFail(?string $username, string $causa): bool
    {
        return $this->log('login_fail', null, $username, $causa);
    }

    /**
     * Atajo: cierre de sesión.
     */
    public function logLogout(int $idUser, string $username): bool
    {
        return $this->log('logout', $idUser, $username, null);
    }

    /**
     * IP del cliente (IPv4/IPv6)
     */
    private function getClientIp(): ?string
    {
        foreach ([
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        ] as $k) {
            if (!empty($_SERVER[$k])) {
                $ip = trim(explode(',', $_SERVER[$k])[0]);
                return substr($ip, 0, 45);
            }
        }
        return null;
    }

    /**
     * User‑Agent truncado a 255 caracteres.
     */
    private function getUserAgent(): ?string
    {
        return isset($_SERVER['HTTP_USER_AGENT'])
            ? substr((string)$_SERVER['HTTP_USER_AGENT'], 0, 255)
            : null;
    }
}
