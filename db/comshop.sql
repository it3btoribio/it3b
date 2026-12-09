CREATE TABLE IF NOT EXISTS customers (
    customer_id INT PRIMARY KEY AUTO_INCREMENT,
    customer_name VARCHAR(50) NOT NULL UNIQUE,
    customer_age VARCHAR(100) NOT NULL,
    customer_contactnum VARCHAR(11) NOT NULL,
    customer_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS computers (
    computer_id INT PRIMARY KEY AUTO_INCREMENT,
    computer_name VARCHAR(50) NOT NULL UNIQUE,
    computer_added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    computer_status ENUM('available', 'unavailable') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transactions (

    transaction_id INT AUTO_INCREMENT PRIMARY KEY,

    customer_id INT NOT NULL,
    computer_id INT NOT NULL,

    transaction_start TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    transaction_end TIMESTAMP NULL
        DEFAULT NULL,

    transaction_duration TIMESTAMP NULL
        DEFAULT NULL,

    transaction_status ENUM('active', 'completed') DEFAULT 'active',
    
    CONSTRAINT fk_transaction_customer
        FOREIGN KEY (customer_id)
        REFERENCES customers(customer_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_transaction_computer
    FOREIGN KEY (computer_id)
    REFERENCES computers(computer_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE transactions
ADD COLUMN transaction_amount DECIMAL(10,2) DEFAULT NULL,
ADD COLUMN payment_status ENUM('unpaid', 'paid')
NOT NULL DEFAULT 'unpaid',
ADD COLUMN payment_date TIMESTAMP NULL DEFAULT NULL;


    -- Manager --

-- Computers --

    -- Select computers by computer_id
    SELECT * FROM computers
    ORDER BY computer_id ASC

-- Customers --
    
    -- Add a customer
    INSERT INTO customers
    (customer_name, customer_age, customer_contactnum)
    VALUES (?, ?, ?);

    -- Select customers by customer_id
    SELECT * FROM customers
    ORDER BY customer_id DESC;

-- History --

    -- Display transaction history by transaction end time
    SELECT
        t.transaction_id,
        c.customer_name,
        pc.computer_name,
        t.transaction_start,
        t.transaction_end,
        t.transaction_duration,
        t.transaction_status,
        t.transaction_amount,
        t.payment_status,
        t.payment_date
    FROM transactions t
    JOIN customers c
        ON t.customer_id = c.customer_id
    JOIN computers pc
        ON t.computer_id = pc.computer_id
    WHERE t.transaction_status = 'completed'
    ORDER BY t.transaction_end DESC;

-- Transactions --

    -- Update computer status
    UPDATE computers
    SET computer_status = 'unavailable'
     WHERE computer_id = ?
     AND computer_status = 'available';

    -- Add a transaction
    INSERT INTO transactions
    (customer_id, computer_id)
     VALUES (?, ?);

    -- Active transactions
    SELECT computer_id,
        CURRENT_TIMESTAMP AS end_time,
        CEIL(
            TIMESTAMPDIFF(
                SECOND,
                transaction_start,
                CURRENT_TIMESTAMP
            ) / 60
        ) AS elapsed_minutes
    FROM transactions
    WHERE transaction_id = ?
    AND transaction_status = 'active'
    FOR UPDATE;

    -- Update a transaction
    UPDATE transactions
    SET transaction_end = ?,
        transaction_duration = ?,
        transaction_amount = ?,
        payment_status = 'unpaid',
        transaction_status = 'completed'
    WHERE transaction_id = ?

    -- Update computer status
    UPDATE computers
        SET computer_status = 'available'
        WHERE computer_id = ?;

    -- Display transactions dashboard
    -- Customers
    SELECT * FROM customers;
    -- Computers
    SELECT * FROM computers
    WHERE computer_status = 'available';
    -- Active transactions
    SELECT
        t.transaction_id,
        c.customer_name,
        pc.computer_name,
        t.transaction_start,
        CEIL(
            TIMESTAMPDIFF(
                SECOND,
                t.transaction_start,
                CURRENT_TIMESTAMP
            ) / 60
        ) AS elapsed_minutes
    FROM transactions t
    JOIN customers c
        ON t.customer_id = c.customer_id
    JOIN computers pc
        ON t.computer_id = pc.computer_id
    WHERE t.transaction_status = 'active'
    ORDER BY t.transaction_start DESC;

-- Manager Dashboard --

    -- Update a transaction
    UPDATE transactions
        SET payment_status = 'paid',
            payment_date = CURRENT_TIMESTAMP
        WHERE transaction_id = ?
        AND transaction_status = 'completed'
        AND payment_status = 'unpaid'
        AND transaction_amount IS NOT NULL;

    -- Display manager dashboard summary
    -- Total Customers
    SELECT COUNT(*) FROM customers;
    -- Total Computers
    SELECT COUNT(*) FROM computers;
    -- Available Computers
    SELECT COUNT(*) FROM computers
    WHERE computer_status = 'available';
    -- Unavailable Computers
    SELECT COUNT(*) FROM computers
    WHERE computer_status = 'unavailable';
    -- Active Transactions
    SELECT COUNT(*) FROM transactions
    WHERE transaction_status = 'active';
    -- Completed Transactions
    SELECT COUNT(*) FROM transactions
    WHERE transaction_status = 'completed';

    -- Display payment summary
    -- Total Revenue
    SELECT COALESCE(SUM(transaction_amount), 0)
    FROM transactions
    WHERE payment_status = 'paid'
    AND transaction_status = 'completed';
    -- Todays's Revenue
    SELECT COALESCE(SUM(transaction_amount), 0)
    FROM transactions
    WHERE payment_status = 'paid'
    AND transaction_status = 'completed'
    AND DATE(payment_date) = CURDATE();
    -- Unpaid Amount
    SELECT COALESCE(SUM(transaction_amount), 0)
    FROM transactions
    WHERE payment_status = 'unpaid'
    AND transaction_status = 'completed';
    -- Total Paid Transactions
    SELECT COUNT(*) FROM transactions
    WHERE payment_status = 'paid'
    AND transaction_status = 'completed';
    -- Unpaid Transactions
    SELECT COUNT(*) FROM transactions
    WHERE payment_status = 'unpaid'
    AND transaction_status = 'completed'
    AND transaction_amount IS NOT NULL;

    -- Get Customer Payments
    SELECT
        t.transaction_id,
        c.customer_name,
        pc.computer_name,
        t.transaction_duration,
        t.transaction_amount,
        t.payment_status,
        t.payment_date
    FROM transactions t
    JOIN customers c
        ON t.customer_id = c.customer_id
    JOIN computers pc
        ON t.computer_id = pc.computer_id
    WHERE t.transaction_status = 'completed'
    AND t.transaction_amount IS NOT NULL
    ORDER BY t.transaction_id DESC;

-- 
-- 1. ADMIN - COMPUTER MANAGEMENT
-- 

-- 1.1 Add Computer
INSERT INTO computers (computer_name)
VALUES (?);


-- 1.2 Display All Computers
SELECT *
FROM computers
ORDER BY computer_id ASC;


-- 1.3 Get Computer by ID (Lock Record)
SELECT computer_id
FROM computers
WHERE computer_id = ?
FOR UPDATE;


-- 1.4 Check Active Transactions of a Computer
SELECT COUNT(*)
FROM transactions
WHERE computer_id = ?
AND transaction_status = 'active';


-- 1.5 Update Computer
UPDATE computers
SET computer_name = ?,
    computer_status = ?
WHERE computer_id = ?;


-- 1.6 Delete Computer
DELETE FROM computers
WHERE computer_id = ?;

-- 
-- 2. ADMIN - CUSTOMER 
-- 

-- 2.1 Add Customer
INSERT INTO customers
    (customer_name, customer_age, customer_contactnum)
VALUES
    (?, ?, ?);


-- 2.2 Display All Customers
SELECT *
FROM customers
ORDER BY customer_id DESC;


-- 2.3 Update Customer
UPDATE customers
SET customer_name = ?,
    customer_age = ?,
    customer_contactnum = ?
WHERE customer_id = ?;


-- 2.4 Delete Customer
DELETE FROM customers
WHERE customer_id = ?;

-- 
-- 3. ADMIN - DASHBOARD 
-- 

-- 3.1 Total Customers
SELECT COUNT(*)
FROM customers;


-- 3.2 Total Computers
SELECT COUNT(*)
FROM computers;


-- 3.3 Available Computers
SELECT COUNT(*)
FROM computers
WHERE computer_status = 'available';


-- 3.4 Unavailable Computers
SELECT COUNT(*)
FROM computers
WHERE computer_status = 'unavailable';


-- 3.5 Active Transactions
SELECT COUNT(*)
FROM transactions
WHERE transaction_status = 'active';


-- 3.6 Completed Transactions
SELECT COUNT(*)
FROM transactions
WHERE transaction_status = 'completed';

-- 
-- 4. ADMIN - PAYMENT 
-- 

-- 4.1 Total Revenue
SELECT COALESCE(SUM(transaction_amount), 0)
FROM transactions
WHERE payment_status = 'paid'
AND transaction_status = 'completed';


-- 4.2 Today's Revenue
SELECT COALESCE(SUM(transaction_amount), 0)
FROM transactions
WHERE payment_status = 'paid'
AND transaction_status = 'completed'
AND DATE(payment_date) = CURDATE();


-- 4.3 Total Unpaid Amount
SELECT COALESCE(SUM(transaction_amount), 0)
FROM transactions
WHERE payment_status = 'unpaid'
AND transaction_status = 'completed';


-- 4.4 Total Paid Transactions
SELECT COUNT(*)
FROM transactions
WHERE payment_status = 'paid'
AND transaction_status = 'completed';


-- 4.5 Total Unpaid Transactions
SELECT COUNT(*)
FROM transactions
WHERE payment_status = 'unpaid'
AND transaction_status = 'completed'
AND transaction_amount IS NOT NULL;


-- 4.6 Mark Transaction as Paid
UPDATE transactions
SET payment_status = 'paid',
    payment_date = CURRENT_TIMESTAMP
WHERE transaction_id = ?
AND transaction_status = 'completed'
AND payment_status = 'unpaid'
AND transaction_amount IS NOT NULL;

--
-- 5. ADMIN - CUSTOMER PAYMENT RECORDS
--

-- 5.1 Display Customer Payment Records
SELECT
    t.transaction_id,
    c.customer_name,
    pc.computer_name,
    t.transaction_duration,
    t.transaction_amount,
    t.payment_status,
    t.payment_date
FROM transactions t
JOIN customers c
    ON t.customer_id = c.customer_id
JOIN computers pc
    ON t.computer_id = pc.computer_id
WHERE t.transaction_status = 'completed'
AND t.transaction_amount IS NOT NULL
ORDER BY t.transaction_id DESC;

-- Added Maintenance Queries

ALTER TABLE computers
MODIFY computer_status
ENUM('available', 'unavailable', 'maintenance')
DEFAULT 'available';

