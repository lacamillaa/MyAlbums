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
        <input type='text' name='email'>
        <input type='password' name='password'>
        <input type='submit' value='Entra'>
    </form>
    <form method='post' action='./register.php'>
        <p>Non hai un account? </p>
        <input type='submit' value='Registrati'>
    </form>
    <?php
        if (isset($_POST, $_POST["email"], $_POST["password"])) {
            if (!filter_var(trim($_POST["email"] ?? ""), FILTER_VALIDATE_EMAIL)) {
                echo "<b>Errore: </b> email non valida";
            }
            else {
                // verifica le credenziali
                $statement = $pdo->prepare("SELECT * FROM utenti WHERE Email = ?");
                $statement->execute([$_POST["email"]]);
                $results = $statement->fetchAll();
                if (count($results) == 0) {
                    echo "<b>Errore: </b> questa email non è registrata";
                }
                else if (password_verify($_POST["password"], $results[0]["Password"])) {
                    echo "Password corretta";
                }
                else {
                    echo "<b>Errore: </b> password errata";
                }
            }
        }
    ?>
</body>
</html>