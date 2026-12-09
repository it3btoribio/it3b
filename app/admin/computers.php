<?php

require '../../config/config.php';

$message = '';

// ADD COMPUTER
if (isset($_POST['add_computer'])) {

    $name = trim($_POST['computer_name']);

    try {

        $stmt = $pdo->prepare(
            "INSERT INTO computers (computer_name)
            VALUES (?)"
        );

        $stmt->execute([$name]);

        header("Location: computers.php");
        exit;

    } catch (PDOException $e) {
        $message = "Unable to add computer.";
    }
}


// UPDATE COMPUTER
if (isset($_POST['update_computer'])) {

    $id = (int) $_POST['computer_id'];
    $name = trim($_POST['computer_name']);
    $status = $_POST['computer_status'];

    try {

        if (!in_array($status, ['available', 'unavailable', 'maintenance'], true)) {
    throw new Exception("Invalid computer status.");
}
        $pdo->beginTransaction();

        // LOCK COMPUTER RECORD
        $stmt = $pdo->prepare(
            "SELECT computer_id FROM computers
            WHERE computer_id = ?
            FOR UPDATE"
        );

        $stmt->execute([$id]);

        if (!$stmt->fetch()) {
            throw new Exception("Computer not found.");
        }

        // CHECK ACTIVE TRANSACTIONS
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM transactions
            WHERE computer_id = ?
            AND transaction_status = 'active'"
        );

        $stmt->execute([$id]);

        $active = $stmt->fetchColumn();

        if ($active > 0) {
            throw new Exception("Computer has an active transaction.");
        }

        $stmt = $pdo->prepare(
            "UPDATE computers
            SET computer_name = ?,
                computer_status = ?
            WHERE computer_id = ?"
        );

        $stmt->execute([$name, $status, $id]);

        $pdo->commit();

        header("Location: computers.php");
        exit;

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $message = "Unable to update computer. Check its status or name.";
    }
}


// DELETE COMPUTER
if (isset($_POST['delete_computer'])) {

    $id = (int) $_POST['computer_id'];

    try {

        $stmt = $pdo->prepare(
            "DELETE FROM computers
            WHERE computer_id = ?"
        );

        $stmt->execute([$id]);

        header("Location: computers.php");
        exit;

    } catch (PDOException $e) {
        $message = "Cannot delete computer with transaction records.";
    }
}


// GET COMPUTERS
$computers = $pdo->query(
    "SELECT * FROM computers
    ORDER BY computer_id ASC"
)->fetchAll();

if (isset($_POST['maintenance'])) {

    $computerId = $_POST['computer_id'];

    $stmt = $pdo->prepare(
        "UPDATE computers
        SET computer_status = 'maintenance'
        WHERE computer_id = ?
        AND computer_status = 'available'"
    );

    $stmt->execute([$computerId]);

    header("Location: computers.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Computers</title>
</head>
<body>

    <?php include '../../includes/navbar.php'; ?>

    <h1>Manage Computers</h1>

    <p><?= htmlspecialchars($message) ?></p>

    <h2>Add Computer</h2>

    <form method="POST">

        <input type="text"
            name="computer_name"
            placeholder="Computer Name"
            maxlength="50"
            required>

        <button type="submit" name="add_computer">
            Add Computer
        </button>

    </form>

    <h2>Computer List</h2>

    <table border="1" cellpadding="10">

        <tr>
            <th>ID</th>
            <th>Computer Name</th>
            <th>Status</th>
            <th>Date Added</th>
            <th>Actions</th>
        </tr>

        <?php foreach ($computers as $computer): ?>

        <tr>

            <td><?= $computer['computer_id'] ?></td>

            <td colspan="2">

                <form method="POST">

                    <input type="hidden"
                        name="computer_id"
                        value="<?= $computer['computer_id'] ?>">

                    <input type="text"
                        name="computer_name"
                        maxlength="50"
                        value="<?= htmlspecialchars($computer['computer_name']) ?>"
                        required>

                    <select name="computer_status">

                        <option value="available"
                            <?= $computer['computer_status'] === 'available'
                                ? 'selected' : '' ?>>
                            Available
                        </option>

                        <option value="unavailable"
                            <?= $computer['computer_status'] === 'unavailable'
                                ? 'selected' : '' ?>>
                            Unavailable
                        </option>

                    </select>
                    

                    <button type="submit" name="update_computer">
                        Update
                    </button>

                </form>

            </td>

            <td><?= $computer['computer_added_at'] ?></td>

            <td>

                <form method="POST">

                    <input type="hidden"
                        name="computer_id"
                        value="<?= $computer['computer_id'] ?>">

                    <button type="submit"
                            name="delete_computer"
                            onclick="return confirm('Delete this computer?')">
                        Delete
                    </button>

                </form>

            </td>

        </tr>

        <?php endforeach; ?>

    </table>

</body>
</html>