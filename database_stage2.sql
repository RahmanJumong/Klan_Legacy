CREATE TABLE
    IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token CHAR(32) NOT NULL UNIQUE,
        customer_name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        type ENUM ('delivery', 'pickup') NOT NULL,
        payment ENUM ('cash', 'momo') NOT NULL,
        momo_txn VARCHAR(40),
        lat DECIMAL(9, 6),
        lng DECIMAL(9, 6),
        landmark VARCHAR(255),
        km DECIMAL(5, 1),
        fee INT NOT NULL DEFAULT 0,
        total INT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'Placed',
        cancel_reason VARCHAR(255),
        rider_id INT,
        cash_collected INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

CREATE TABLE
    IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        dish_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        details VARCHAR(255),
        qty INT NOT NULL,
        unit_price INT NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
    );

INSERT IGNORE INTO settings
VALUES
    ('rest_lat', '-0.3380'),
    ('rest_lng', '31.7340'),
    ('delivery_bands', '2:2000,5:4000,10:7000'),
    ('ordering_paused', '0'),
    ('momo_code', '000000');