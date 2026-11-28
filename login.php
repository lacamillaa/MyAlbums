<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyAlbums | Login</title>
</head>
<body>
    <?php
        ini_set('display_errors', '1');
        error_reporting(E_ALL);
        $host = getenv('DB_HOST');
        $user = getenv('DB_USER');
        $password = getenv('DB_PASSWORD');
        $dbname = getenv('DB_NAME');

        try {
            $conn = new mysqli($host, $user, $password, $dbname);
            $conn->set_charset('utf8mb4');
            $_SERVER["connection"] = $conn;
        } catch (mysqli_sql_exception $e) {
            echo "Connection failed: " . $e->getMessage();
        }
    ?>    
</body>
</html>