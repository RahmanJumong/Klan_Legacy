ALTER TABLE dishes
ADD COLUMN image VARCHAR(120) NULL;

UPDATE dishes
SET
    image = '1.jpg'
WHERE
    id = 1
    AND image IS NULL;