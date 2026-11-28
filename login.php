<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyAlbums | Login</title>
</head>
<body>
    <?php
        require __DIR__ . "/db.php";
    ?>
    <form method='post' action='<?php
        echo htmlspecialchars($_SERVER["PHP_SELF"]);
    ?>'>
        <input type='email' name='email'>
        <input type='password' name='password'>
        <input type='submit' value='Entra'>
    </form>
    <?php
        if (isset($_POST, $_POST["email"], $_POST["password"])) {
            // verifica le credenziali
            $statement = $pdo->prepare("SELECT * FROM utenti WHERE Email = ?");
            $statement->execute([$_POST["email"]]);
            $result = $statement->fetch();
            if (password_verify($_POST["password"], $result["Password"])) {
                echo "Password corretta";
            }
        }
    ?>
</body>
</html>