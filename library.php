<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyAlbums | Libreria</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php
        require __DIR__ . '/auth.php';
        require __DIR__ . '/db.php';
        require __DIR__ . '/navbar.php';
    ?>
    <div>
        <?php
            $results = [];
            // prendi gli elementi nella libreria
            $view = $_GET["view"] ?? "grid";
            $sort = $_GET["sort"] ?? "alphabetical";
            $type = $_GET["type"] ?? "album";
        ?>
        <h2>La tua libreria</h2>
        <div id="view_select">
            <form method='get' action='<?php
                echo htmlspecialchars($_SERVER["PHP_SELF"]);
            ?>'>
                <label for="view">Visualizzazione: </label>
                <select id="view" name="view">
                    <option value="grid">Griglia</option>
                    <option value="list">Elenco</option>
                </select>
                <label for="sort">Ordina per: </label>
                <select id="sort" name="sort">
                    <option value="added">Aggiunti di recente</option>
                    <option value="alphabetical">Ordine alfabetico</option>
                    <option value="creator">Create da</option>
                </select>
                <label for="type">Tipo: </label>
                <select id="type" name="type">
                    <option value="all">Tutti</option>
                    <option value="album">Album</option>
                    <option value="artist">Artisti</option>
                    <option value="song">Canzoni</option>
                </select>
                <input type="submit" value="Ricarica">
            </form>
        </div>
        <?php
            // effettua la query
            $user = $_SESSION["user_id"];
            $query = "SELECT * FROM libreria INNER JOIN items 
            ON libreria.ItemID = items.itemID 
            WHERE libreria.UserID = ? "
            . ($type == "all" ? ";" : "AND items.ItemType = ?;");
            echo $query;
            $statement = $pdo->prepare($query);
            $params = [$user];
            if ($type != "all") $params[1] = $type;
            $statement->execute($params);
            $results = $statement->fetchAll();
            if (count($results) == 0) {
                echo "<p>Nessun elemento trovato</p>";
            } else {
                foreach ($results as $row) {
                    echo "<p>";
                    var_dump($row);
                    echo "</p>";
                }
            }
        ?>
    </div>
    <?php
        require __DIR__ . '/footer.php';
    ?>
</body>
</html>