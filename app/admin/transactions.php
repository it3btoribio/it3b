<?php

require '../../config/config.php';
require_once '../../includes/pricing.php';

// GET ALL TRANSACTIONS
$transactions = $pdo->query(
    "SELECT
        t.transaction_id,
        c.customer_name,
        pc.computer_name,
        t.transaction_start,
        t.transaction_end,
        COALESCE(
            t.transaction_duration,
            CEIL(
                TIMESTAMPDIFF(
                    SECOND,
                    t.transaction_start,
                    COALESCE(t.transaction_end, CURRENT_TIMESTAMP)
                ) / 60
            )
        ) AS duration_minutes,
        t.transaction_status,
        t.transaction_amount,
        t.payment_status,
        t.payment_date
    FROM transactions t
    JOIN customers c
        ON t.customer_id = c.customer_id
    JOIN computers pc
        ON t.computer_id = pc.computer_id
    ORDER BY t.transaction_start DESC"
    )->fetchAll();
    
    
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Transactions/History</title>
</head>
<body>

    <?php include '../../includes/navbar.php'; ?>

    <h1>All Transactions</h1>

    <a href="export.php">Export CSV</a>

    <hr>

    <table border="1" cellpadding="10">

        <tr>
            <th>Transaction ID</th>
            <th>Customer</th>
            <th>Computer</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Duration</th>
            <th>Status</th>
            <th>Amount</th>
            <th>Payment Status</th>
            <th>Payment Date</th>
        </tr>

        <?php foreach ($transactions as $transaction): ?>

        <tr>

            <td><?= $transaction['transaction_id'] ?></td>

            <td><?= htmlspecialchars($transaction['customer_name']) ?></td>

            <td><?= htmlspecialchars($transaction['computer_name']) ?></td>

            <td><?= $transaction['transaction_start'] ?></td>

            <td><?= $transaction['transaction_end'] ?? 'Ongoing' ?></td>

            <td><?= $transaction['duration_minutes'] ?> minutes</td>

            <td><?= ucfirst($transaction['transaction_status']) ?></td>

            <td>

                <?php if ($transaction['transaction_status'] === 'active'): ?>

                    PHP <?= number_format(
                        calculatePrice($transaction['duration_minutes']), 2
                    ) ?> (Estimated)

                <?php elseif ($transaction['transaction_amount'] !== null): ?>

                    PHP <?= number_format(
                        $transaction['transaction_amount'], 2
                    ) ?>

                <?php else: ?>

                    Not Recorded

                <?php endif; ?>

            </td>

            <td>

                <?php if ($transaction['transaction_status'] === 'active'): ?>

                    Ongoing

                <?php elseif ($transaction['transaction_amount'] === null): ?>

                    Not Recorded

                <?php else: ?>

                    <?= ucfirst($transaction['payment_status']) ?>

                <?php endif; ?>

            </td>

            <td><?= $transaction['payment_date'] ?? 'N/A' ?></td>

        </tr>

        <?php endforeach; ?>

    </table>

</body>
</html>