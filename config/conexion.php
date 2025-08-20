<?php
class Conexion {
    private static array $config = [
        'ejecutivo' => [
            'host' => 'localhost',
            'db'   => 'eventmatch',
            'user' => 'ejecutivo',
            'pass' => 'Sistemas12345',
        ],
        'admin' => [
            'host' => 'localhost',
            'db'   => 'eventmatch',
            'user' => 'admin',
            'pass' => 'V4n4h3im*84+',
        ]
    ];

    public static function getPDO(string $perfil = 'ejecutivo'): PDO {
        if (!isset(self::$config[$perfil])) {
            throw new InvalidArgumentException("Perfil de conexión no válido: $perfil");
        }

        $conf = self::$config[$perfil];
        $dsn = "mysql:host={$conf['host']}:3306;dbname={$conf['db']};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ];

        try {
            return new PDO($dsn, $conf['user'], $conf['pass'], $options);
        } catch (PDOException $e) {
            die("Error de conexión ($perfil): " . $e->getMessage());
        }
    }
}
?>
