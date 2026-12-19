CREATE TABLE
    IF NOT EXISTS reservations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        reservation_date DATE NOT NULL,
        reservation_time TIME NOT NULL,
        guests INT NOT NULL,
        special_request TEXT,
        status VARCHAR(20) NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

CREATE TABLE
    IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_name VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL
    );

CREATE TABLE
    IF NOT EXISTS dishes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category VARCHAR(50) NOT NULL,
        name VARCHAR(100) NOT NULL,
        description VARCHAR(255),
        price INT NOT NULL,
        sold_out TINYINT NOT NULL DEFAULT 0,
        sort INT NOT NULL DEFAULT 0
    );

CREATE TABLE
    IF NOT EXISTS dish_options (
        id INT AUTO_INCREMENT PRIMARY KEY,
        dish_id INT NOT NULL,
        kind ENUM ('size', 'side', 'extra') NOT NULL,
        name VARCHAR(50) NOT NULL,
        price INT NOT NULL DEFAULT 0,
        FOREIGN KEY (dish_id) REFERENCES dishes (id) ON DELETE CASCADE
    );

CREATE TABLE
    IF NOT EXISTS settings (
        k VARCHAR(50) PRIMARY KEY,
        v VARCHAR(255) NOT NULL
    );

INSERT IGNORE INTO settings
VALUES
    ('total_seats', '40');

INSERT IGNORE INTO dishes (id, category, name, description, price, sort)
VALUES
    (
        1,
        'Fish',
        'Fried tilapia',
        'Whole tilapia with kachumbari.',
        25000,
        1
    ),
    (
        2,
        'Chicken',
        'Chicken stew',
        'Slow-cooked in tomato and onion.',
        18000,
        2
    ),
    (
        3,
        'Local plates',
        'Beans and greens',
        'A filling vegetable plate.',
        8000,
        3
    ),
    (
        4,
        'Drinks',
        'Passion juice',
        'Freshly squeezed.',
        4000,
        4
    );

INSERT IGNORE INTO dish_options (id, dish_id, kind, name, price)
VALUES
    (1, 1, 'size', 'Regular', 0),
    (2, 1, 'size', 'Large', 8000),
    (3, 1, 'side', 'Chips', 0),
    (4, 1, 'side', 'Matooke', 0),
    (5, 1, 'extra', 'Avocado', 2000),
    (6, 2, 'side', 'Rice', 0),
    (7, 2, 'side', 'Posho', 0),
    (8, 3, 'side', 'Matooke', 0),
    (9, 3, 'side', 'Rice', 0);