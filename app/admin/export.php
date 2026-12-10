<?php

require '../../config/config.php';

$exportTransactions = $pdo->query(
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
    ORDER BY t.transaction_start DESC");

        $rows = $exportTransactions->fetchAll(PDO::FETCH_ASSOC);

        logActivity(
            $pdo,
            $_SESSION['customer'],
            $_SESSION['computer'],
            'export_transactions',
            'success'
        );
        
        exportCsv(
            'transactions',
            [
                'Transaction ID','Customer ID','Computer ID', 'Start Time',
                'End Time','Duration','Status','Amount', 'Payment Status', 'Payment Date'
            ],
            $rows
        );

        exit;

?>
