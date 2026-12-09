<?php
require_once __DIR__ . '/config/config.php';


if(isset($_SESSION['user_id'])){
    header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
    exit;
}

$error='';

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    $error = 'Invalid login credentials';

    if ($login === '' || $password === ''){

        //Log incomplete login attempt
        logActivity(
            $pdo, 
            null, 
            $login, 
            'login', 
            'failed'
        );

    
    } else{

        $result = loginUser($pdo, $login, $password);

        if($result === true){

            //Log successful login attempt
            logActivity(
                $pdo,$_SESSION['user_id'],
                $_SESSION['user_email'],
                'login',
                'success'
            );
            
            header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
            exit;

        }elseif($result === 'active_session'){
                echo 'This account is already logged in on another device';


            $error = 'This account is already logged in on another device';

        } else{

            $error = 'Invalid login credentials';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>

    <style>
    .login-container{
        width:300px;
        margin:30px auto;
        text-align:center;
    }

    .login-container input{
        width:100%;
        padding:8px;
        box-sizing:border-box;
    }

    .login-container button{
        padding:8px 20px;
    }
</style>
</head>
<h1>Computer Shop By The Team</h1>
<hr>

<div class="login-container">

    <h1>Login</h1>

    <form method="POST">

        <label>Username</label>
        <br>
        <input type="text" name="login" required>

        <br><br>

        <label>Password</label>
        <br>
        <input type="password" name="password" required>

        <br><br>

        <button type="submit">Sign In</button>

    </form>

</div>
    <?php if ($error !== ''): ?>
    <p>
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

    <?php if(isset($_GET['timeout'])): ?>
        <p> Your session has expired due to inactivity. Please login again </p>
    <?php endif; ?>

</body>
</html>