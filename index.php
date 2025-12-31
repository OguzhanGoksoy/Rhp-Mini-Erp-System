<?php
session_start();

// Eğer zaten giriş yaptıysa direkt ana menüye gönder
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: anamenu.php");
    exit;
}

// Hatalı giriş mesajı için değişken
$error = "";

// Form gönderildiyse
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Buraya kendi kullanıcı adı ve şifreni yaz
    $valid_username = "admin";
    $valid_password = "1234";

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === $valid_username && $password === $valid_password) {
        // Giriş başarılı
        $_SESSION['logged_in'] = true;
        $_SESSION['username']  = $username;

        header("Location: anamenu.php");
        exit;
    } else {
        $error = "Kullanıcı adı veya şifre hatalı!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Stok Uygulaması - Giriş</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #e9eef3;
            margin: 0;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .login-container {
            width: 400px;
            background: #fff;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        h1 {
            text-align: center;
            margin-top: 0;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            font-size: 14px;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
            box-sizing: border-box;
        }

        .login-btn {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            color: #fff;
            background: #1976d2;
            transition: 0.25s ease;
            margin-top: 5px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.25);
            opacity: 0.95;
        }

        .error {
            margin-top: 10px;
            color: #c62828;
            font-size: 14px;
            text-align: center;
        }

        .info {
            margin-top: 15px;
            font-size: 12px;
            color: #777;
            text-align: center;
        }
    </style>
</head>
<body>
<div class="login-container">
    <h1>📦 Stok Uygulaması</h1>

    <form method="post" action="index.php">
        <div class="form-group">
            <label for="username">Kullanıcı Adı</label>
            <input type="text" id="username" name="username" required autocomplete="username">
        </div>

        <div class="form-group">
            <label for="password">Şifre</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>

        <button type="submit" class="login-btn">Giriş Yap</button>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="info">
            Örnek giriş: <strong>admin / 1234</strong><br>
            (Gerçekte bunları PHP içinden değiştir.)
        </div>
    </form>
</div>
</body>
</html>
