<?php

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Database
 * Inicializa Eloquent ORM standalone (sin Laravel).
 * Se llama una única vez desde el Front Controller (index.php).
 */
class Database
{
    /**
     * Arranca la conexión MySQL y registra Eloquent globalmente.
     */
    public static function boot(): void
    {
        $capsule = new Capsule();

        $capsule->addConnection([
            'driver'    => 'mysql',
            'host'      => '127.0.0.1',
            'port'      => '3306',
            'database'  => 'suplos_licitaciones',
            'username'  => 'root',   // Cambiar si las credenciales son distintas
            'password'  => '',       // Vacío por defecto en XAMPP
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ]);

        // Hace que los modelos puedan usar DB:: estáticamente
        $capsule->setAsGlobal();

        // Arranca el ORM
        $capsule->bootEloquent();
    }
}
