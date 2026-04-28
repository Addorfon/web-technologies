<?php
require_once __DIR__ . "/db.php";

function ensure_lab4_tables($conn)
{
    $queries = array(
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            login VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            reg_date DATE NOT NULL,
            email VARCHAR(120) NOT NULL UNIQUE,
            photo VARCHAR(255) DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            category VARCHAR(100) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL,
            image_url VARCHAR(255) DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            status VARCHAR(40) NOT NULL DEFAULT 'new',
            CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS order_items (
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL DEFAULT 1,
            price DECIMAL(10,2) NOT NULL,
            PRIMARY KEY (order_id, product_id),
            CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS guestbook (
            id INT AUTO_INCREMENT PRIMARY KEY,
            author VARCHAR(80) NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    foreach ($queries as $sql) {
        if (!$conn->query($sql)) {
            die("Ошибка создания таблиц: " . $conn->error);
        }
    }

    $check = $conn->query("SELECT COUNT(*) AS cnt FROM products");
    if ($check && ($row = $check->fetch_assoc()) && (int)$row['cnt'] === 0) {
        $seed = array(
            array("Тур в Стамбул", "Экскурсионные", "5 дней, отель 4*, завтраки, трансфер из аэропорта", 48900, "https://images.unsplash.com/photo-1524231757912-21f4fe3a7200?auto=format&fit=crop&w=900&q=80"),
            array("Пляжный тур в Хургаду", "Пляжные", "7 дней, all inclusive, первая линия", 62900, "https://images.unsplash.com/photo-1573843981267-be1999ff37cd?auto=format&fit=crop&w=900&q=80"),
            array("Уикенд в Санкт-Петербурге", "Городские", "3 дня, центр города, экскурсионная программа", 27900, "https://images.unsplash.com/photo-1533526512255-0cf9b0f206f6?auto=format&fit=crop&w=900&q=80"),
            array("Тур в Анталию", "Пляжные", "10 дней, семейный отель 5*, аквапарк", 85900, "https://images.unsplash.com/photo-1512453979798-5ea266f8880c?auto=format&fit=crop&w=900&q=80"),
            array("Каир и пирамиды", "Экскурсионные", "4 дня, экскурсии с гидом и входные билеты", 53900, "https://images.unsplash.com/photo-1539768942893-daf53e448371?auto=format&fit=crop&w=900&q=80")
        );

        $stmt = $conn->prepare("INSERT INTO products (name, category, description, price, image_url) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            foreach ($seed as $item) {
                $stmt->bind_param("sssds", $item[0], $item[1], $item[2], $item[3], $item[4]);
                $stmt->execute();
            }
            $stmt->close();
        }
    }
}

function is_authorized()
{
    return !empty($_SESSION['user_id']);
}

function require_auth()
{
    if (!is_authorized()) {
        header("Location: login.php");
        exit;
    }
}

ensure_lab4_tables($conn);
