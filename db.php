<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $common = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if (DB_DRIVER === 'sqlite') {
        /* Zero-config mode: handy for quick Render demos (ephemeral disk). */
        $pdo = new PDO('sqlite:' . DB_SQLITE_PATH, null, null, $common);
        $pdo->exec('PRAGMA foreign_keys = ON');

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS menu_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT NOT NULL,
                category TEXT NOT NULL,
                price REAL NOT NULL,
                emoji TEXT NOT NULL DEFAULT '🍽️',
                image_url TEXT NOT NULL DEFAULT '',
                is_available INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        SQL);
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'customer',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        SQL);
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                phone TEXT NOT NULL,
                guests INTEGER NOT NULL,
                reserved_for TEXT NOT NULL,
                occasion TEXT NOT NULL DEFAULT '',
                notes TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL DEFAULT 'pending',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        SQL);
    } else {
        /* MySQL / MariaDB: local XAMPP (dbmspsa) or any cloud MySQL provider. */
        $options = $common;
        if (DB_SSL) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }

   $pdo = null;

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        $options
    );
} catch (PDOException $e) {
    // Silent bypass for development
    error_log('DB Connection failed: ' . $e->getMessage());
}
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS menu_items (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                description TEXT NOT NULL,
                category VARCHAR(100) NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                emoji VARCHAR(50) NOT NULL DEFAULT '🍽️',
                image_url VARCHAR(255) NOT NULL DEFAULT '',
                is_available TINYINT NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        SQL);
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'customer',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        SQL);
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS reservations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(190) NOT NULL,
                phone VARCHAR(40) NOT NULL,
                guests TINYINT UNSIGNED NOT NULL DEFAULT 2,
                reserved_for VARCHAR(16) NOT NULL,
                occasion VARCHAR(60) NOT NULL DEFAULT '',
                notes VARCHAR(500) NOT NULL DEFAULT '',
                status ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_res_email (email),
                INDEX idx_res_when (reserved_for)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        SQL);
    }

    $adminExists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role = ?');
    $adminExists->execute(['admin']);
    if ((int) $adminExists->fetchColumn() === 0) {
        $seedAdmin = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $seedAdmin->execute(['Kitchen Admin', 'osazedavid969@gmail.com', password_hash('Osaze@01', PASSWORD_DEFAULT), 'admin']);
    }

    $count = (int) $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
    if ($count === 0) {
        $seed = $pdo->prepare('INSERT INTO menu_items (name, description, category, price, emoji, image_url) VALUES (?, ?, ?, ?, ?, ?)');
        $items = [
            ['Golden Harvest Bowl', 'Roasted sweet potato, citrus grains, greens and tahini crunch.', 'Bowls', 12.50, '🥗', 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?ixlib=rb-4.0.3&auto=format&fit=crop&w=1170&q=80'],
            ['Smoky Garden Burger', 'Charred plant-based patty, tomato jam, crisp lettuce and herb aioli.', 'Mains', 14.00, '🍔', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?ixlib=rb-4.0.3&auto=format&fit=crop&w=1170&q=80'],
            ['Citrus Spark', 'Fresh orange, lime, ginger and a bright splash of sparkling water.', 'Drinks', 5.50, '🍊', 'https://images.unsplash.com/photo-1613478223719-2ab802602423?ixlib=rb-4.0.3&auto=format&fit=crop&w=1170&q=80'],
            ['Chocolate Cloud', 'Silky dark chocolate mousse with sea salt and toasted cacao nibs.', 'Desserts', 7.00, '🍫', 'https://images.unsplash.com/photo-1551024506-0bccd828d307?ixlib=rb-4.0.3&auto=format&fit=crop&w=1170&q=80'],
        ];
        foreach ($items as $item) {
            $seed->execute($item);
        }
    }

    return $pdo;
}
