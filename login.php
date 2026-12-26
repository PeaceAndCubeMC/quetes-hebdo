<?php

require_once __DIR__ . "/vendor/autoload.php";

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

session_start();

if (isset($_POST) && isset($_POST["username"]) && isset($_POST["password"])) {
    $username = $_POST["username"];
    $password = $_POST["password"];

    if (hash_equals($_ENV["USERNAME"], $username) && hash_equals($_ENV["PASSWORD"], $password)) {
        session_regenerate_id(true);
        $_SESSION["username"] = $username;
        $_SESSION["loggedin"] = true;
        header("Location: index.php");
        exit();
    } else {
        $error = "Identifiants incorrects.";
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/ico" href="./favicon.ico" />
    <link rel="stylesheet" href="styles.css" />
    <title>Connexion - PeaceAndCube</title>
</head>
<body>
    <h1>Se connecter</h1>

    <form action="login.php" method="post">
        <div>
            <label for="username">Nom d'utilisateur</label>
            <input type="text" id="username" name="username" placeholder="Nom d'utilisateur" required>
        </div>
        <div>
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" placeholder="Mot de passe" required>
        </div>
        <?php if (isset($error)): ?>
            <p style="color: #dc3545;">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </p>
        <?php endif; ?>
        <div>
            <input type="submit" value="Se connecter">
        </div>
    </form>

</body>
</html>
