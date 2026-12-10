<?php
session_start();
require_once __DIR__ . "/config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        die("Қауіпсіздік қатесі!");
    }

    $name = trim($_POST["name"] ?? "");

    if ($name === "" || mb_strlen($name) > 100) {
        $message = "Атыңды дұрыс енгіз.";
    } else {
        $stmt = $pdo->prepare(
            "UPDATE users SET name = ? WHERE id = ?"
        );
        $stmt->execute([$name, $userId]);

        $message = "Профиль сәтті жаңартылды!";
    }
}

$stmt = $pdo->prepare(
    "SELECT name, email, created_at FROM users WHERE id = ?"
);
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Пайдаланушы табылмады.");
}

?>

<!DOCTYPE html>
<html lang="kk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Менің профилім | Digital Twin</title>

    <style>
        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f4f3fc;
            color: #292746;
        }

        .container {
            max-width: 500px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 18px;
            box-shadow: 0 5px 25px #00000010;
        }

        h1 {
            color: #7067e8;
        }

        label {
            display: block;
            margin-top: 18px;
            margin-bottom: 7px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 9px;
            box-sizing: border-box;
        }

        button {
            margin-top: 22px;
            padding: 13px;
            width: 100%;
            border: none;
            border-radius: 9px;
            background: #7067e8;
            color: white;
            cursor: pointer;
        }

        .message {
            padding: 12px;
            background: #eeeaff;
            border-radius: 9px;
        }

        a {
            color: #7067e8;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>👤 Менің профилім</h1>

    <p>Digital Twin жеке кабинетіне қош келдің!</p>

    <?php if ($message !== ""): ?>
        <p class="message">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label>Аты-жөні</label>

        <input
            type="text"
            name="name"
            maxlength="100"
            required
            value="<?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label>Email</label>

        <input
            type="email"
            value="<?= htmlspecialchars($user["email"], ENT_QUOTES, "UTF-8") ?>"
            disabled
        >

        <label>Тіркелген күні</label>

        <input
            type="text"
            value="<?= htmlspecialchars($user["created_at"], ENT_QUOTES, "UTF-8") ?>"
            disabled
        >

        <button type="submit">Профильді сақтау</button>

    </form>

    <p style="margin-top:25px;">
        <a href="dashboard.php">← Басты бетке қайту</a>
    </p>

</div>

</body>
</html>