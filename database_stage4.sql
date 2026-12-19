ALTER TABLE dishes
ADD COLUMN stock INT NULL;

CREATE TABLE
    IF NOT EXISTS expenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        day DATE NOT NULL,
        label VARCHAR(100) NOT NULL,
        amount INT NOT NULL
    );