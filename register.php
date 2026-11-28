<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyAlbums | Registrati</title>
</head>
<?php
    require __DIR__ . "/db.php";
    function h($s) {
        return htmlspecialchars($s, ENT_QUOTES, "UTF-8");
    }
    
    $errore = "";
    $stage = 0;
    $email = strtolower(trim($_POST["email"] ?? ""));
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $nome = trim($_POST["nome"] ?? "");
    $cognome = trim($_POST["cognome"] ?? "");

    if (isset($_POST["stage"])) {
        $inviato = max(0, min(3, (int)$_POST["stage"]));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errore = "Email non valida.";
            $stage = 0;
        } else {
            $stmt = $pdo->prepare("SELECT Email FROM utenti WHERE Email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errore = "Questa email è già in uso.";
                $stage = 0;
            }
        }

        if ($errore === "" && $inviato >= 1) {
            if (!preg_match('/^[A-Za-z0-9_.]{5,25}$/', $username)) {
                $errore = "Username non valido (5-25 caratteri: lettere, numeri, _, .).";
                $stage = 1;
            } else {
                $stmt = $pdo->prepare("SELECT Username FROM utenti WHERE Username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    $errore = "Questo username è già in uso.";
                    $stage = 1;
                }
            }
        }

        if ($errore === "" && $inviato >= 2) {
            if (strlen($password) < 8 || strlen($password) > 40) {
                $errore = "La password deve essere compresa tra gli 8 e i 40 caratteri.";
                $stage = 2;
            }
            else if (!preg_match('/^[A-Za-z0-9!?#@,;.:-_]{8,40}$/', $password)) {
                $errore = "Password non valida. Caratteri permessi: lettere, numeri, !?#@,;.:-_";
                $stage = 2;
            }
        }

        if ($errore === "" && $inviato >= 3) {
            if (strlen($nome) == 0) {
                $errore = "Nome non valido";
                $stage = 3;
            }
            else if (strlen($cognome) == 0) {
                $errore = "Cognome non valido";
                $stage = 3;
            }
            else if (!preg_match('/^[A-Za-z\s]+$/', $nome)
                || !preg_match('/^[A-Za-z\s]+$/', $cognome)) {
                $errore = "Caratteri permessi: lettere e spazi";
                $stage = 3;
            }
            else if (strlen($nome) > 30) {
                $errore = "Il nome deve avere massimo 30 caratteri";
                $stage = 3;
            }
            else if (strlen($cognome) > 30) {
                $errore = "Il cognome deve avere massimo 30 caratteri";
                $stage = 3;
            }
            else {
                try {
                    $statement = $pdo->prepare("INSERT INTO utenti(`Email`, `Nome`,"
                    . " `Cognome`, `Username`, `Password`) VALUES (?, ?, ?, ?, ?)");
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $statement->execute([$email, $nome, $cognome, $username, $hash]);
                    header("Location: login.php");
                } catch (PDOException $e) {
                    $errore = "Errore durante la registrazione";
                    $stage = 0;
                }
            }
        }

        if ($errore === "" && $inviato < 3) {
            $stage = $inviato + 1;
        }
    }
?>
<body>
    <form method="post" action="<?= h($_SERVER["PHP_SELF"]) ?>">
        <input type="hidden" name="stage" value="<?= $stage ?>">
        <?php
            if ($stage == 0) {
                echo "<label for='email'>Email: </label>";
                echo "<input type='text' name='email' id='email'>";
            }
            else {
                echo "<input type='hidden' name='email' value='";
                echo $email . "'>";
            }

            if ($stage == 1) {
                echo "<label for='username'>Username: </label>";
                echo "<input type='text' name='username' id='username'>";
            }
            else if ($stage > 1) {
                echo "<input type='hidden' name='username' value='";
                echo $username . "'>";
            }

            if ($stage == 2) {
                echo "<label for='password'>Password: </label>";
                echo "<input type='password' name='password' id='password'>";
            }
            else if ($stage > 2) {
                echo "<input type='hidden' name='password' value='";
                echo $password . "'>";
            }

            if ($stage == 3) {
                echo "<label for='nome'>Nome: </label>";
                echo "<input type='text' name='nome' id='nome'>";
                echo "<label for='cognome'>Cognome: </label>";
                echo "<input type='text' name='cognome' id='cognome'>";
            }

            if ($errore) {
                echo "<p><b>Errore:</b> " . $errore . "</p>";
            }

            echo "<input type='submit' value='";
            echo $stage == 3 ? 'Registrati' : 'Successivo';
            echo "'>";
        ?>
    </form>
</body>
</html>