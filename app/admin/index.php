<?php

require_once __DIR__ . '/../../config/config.php';


// MARK TRANSACTION AS PAID
if (isset($_POST['mark_paid'])) {

    $transactionId = (int) $_POST['transaction_id'];

    $stmt = $pdo->prepare(
        "UPDATE transactions
        SET payment_status = 'paid',
            payment_date = CURRENT_TIMESTAMP
        WHERE transaction_id = ?
        AND transaction_status = 'completed'
        AND payment_status = 'unpaid'
        AND transaction_amount IS NOT NULL"
    );

    $stmt->execute([$transactionId]);

    header("Location: index.php");
    exit;
}


$totalCustomers = $pdo->query(
    "SELECT COUNT(*) FROM customers"
)->fetchColumn();

$totalComputers = $pdo->query(
    "SELECT COUNT(*) FROM computers"
)->fetchColumn();

$availableComputers = $pdo->query(
    "SELECT COUNT(*) FROM computers
    WHERE computer_status = 'available'"
)->fetchColumn();

$unavailableComputers = $pdo->query(
    "SELECT COUNT(*) FROM computers
    WHERE computer_status = 'unavailable'"
)->fetchColumn();

$maintenanceComputers = $pdo->query(
    "SELECT COUNT(*) FROM computers
    WHERE computer_status = 'maintenance'"
)->fetchColumn();

$activeTransactions = $pdo->query(
    "SELECT COUNT(*) FROM transactions
    WHERE transaction_status = 'active'"
)->fetchColumn();

$completedTransactions = $pdo->query(
    "SELECT COUNT(*) FROM transactions
    WHERE transaction_status = 'completed'"
)->fetchColumn();


// TOTAL REVENUE
$totalRevenue = $pdo->query(
    "SELECT COALESCE(SUM(transaction_amount), 0)
    FROM transactions
    WHERE payment_status = 'paid'
    AND transaction_status = 'completed'"
)->fetchColumn();


// TODAY'S REVENUE
$todayRevenue = $pdo->query(
    "SELECT COALESCE(SUM(transaction_amount), 0)
    FROM transactions
    WHERE payment_status = 'paid'
    AND transaction_status = 'completed'
    AND DATE(payment_date) = CURDATE()"
)->fetchColumn();


// TOTAL UNPAID AMOUNT
$unpaidAmount = $pdo->query(
    "SELECT COALESCE(SUM(transaction_amount), 0)
    FROM transactions
    WHERE payment_status = 'unpaid'
    AND transaction_status = 'completed'"
)->fetchColumn();


// TOTAL PAID TRANSACTIONS
$paidTransactions = $pdo->query(
    "SELECT COUNT(*) FROM transactions
    WHERE payment_status = 'paid'
    AND transaction_status = 'completed'"
)->fetchColumn();


// TOTAL UNPAID TRANSACTIONS
$unpaidTransactions = $pdo->query(
    "SELECT COUNT(*) FROM transactions
    WHERE payment_status = 'unpaid'
    AND transaction_status = 'completed'
    AND transaction_amount IS NOT NULL"
)->fetchColumn();


// GET CUSTOMER PAYMENTS
$payments = $pdo->query(
    "SELECT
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
    ORDER BY t.transaction_id DESC"
)->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manager Dashboard</title>
</head>
<body>

    <?php include '../../includes/navbar.php'; ?>

    <h1>Manager Dashboard</h1>

    <p>Total Customers: <?= $totalCustomers ?></p>

    <p>Total Computers: <?= $totalComputers ?></p>

    <p>Available Computers: <?= $availableComputers ?></p>

    <p>Unavailable Computers: <?= $unavailableComputers ?></p>

    <p>Maintenance Computers: <?= $maintenanceComputers ?></p>

    <p>Active Transactions: <?= $activeTransactions ?></p>

    <p>Completed Transactions: <?= $completedTransactions ?></p>

    <hr>



    <h2>Payment Summary</h2>

    <p>
        Total Revenue:
        PHP <?= number_format($totalRevenue, 2) ?>
    </p>

    <p>
        Today's Revenue:
        PHP <?= number_format($todayRevenue, 2) ?>
    </p>

    <p>
        Total Unpaid Amount:
        PHP <?= number_format($unpaidAmount, 2) ?>
    </p>

    <p>Paid Transactions: <?= $paidTransactions ?></p>

    <p>Unpaid Transactions: <?= $unpaidTransactions ?></p>

    <hr>

            </td>
        </tr>

    </table>

</body>
</html>