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
        <?php
            // funzione helper: stampa le <option> segnando quella selezionata
            function renderOptions(array $options, string $current): void {
                foreach ($options as $value => $label) {
                    $selected = ($value === $current) ? " selected" : "";
                    echo "<option value='" . htmlspecialchars($value) . "'$selected>"
                    . htmlspecialchars($label) . "</option>\n";
                }
            }
            $viewOptions = ["grid" => "Griglia", "list" => "Elenco"];
            $sortOptions = [
                "added"        => "Aggiunti di recente",
                "alphabetical" => "Ordine alfabetico",
                "creator"      => "Creatore",
            ];
            $typeOptions = [
                "all"    => "Tutti",
                "album"  => "Album",
                "artist" => "Artisti",
                "song"   => "Canzoni",
            ];

            // valori letti dall'URL, con fallback ai default se non validi
            $view = $_GET["view"] ?? "grid";
            $sort = $_GET["sort"] ?? "alphabetical";
            $type = $_GET["type"] ?? "album";

            if (!isset($viewOptions[$view])) $view = "grid";
            if (!isset($sortOptions[$sort])) $sort = "alphabetical";
            if (!isset($typeOptions[$type])) $type = "album";
        ?>
        <div id="view-select">
            <form method="get" action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>">
                <label for="view">Visualizzazione: </label>
                <select id="view" name="view">
                    <?php renderOptions($viewOptions, $view); ?>
                </select>

                <label for="sort">Ordina per: </label>
                <select id="sort" name="sort">
                    <?php renderOptions($sortOptions, $sort); ?>
                </select>

                <label for="type">Tipo: </label>
                <select id="type" name="type">
                    <?php renderOptions($typeOptions, $type); ?>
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
            $statement = $pdo->prepare($query);
            $params = [$user];
            if ($type != "all") $params[1] = $type;
            $statement->execute($params);
            $results = $statement->fetchAll();
            $n = count($results);
            $cols = max(1, min($n, 5));
            $rows = max(1, (int)ceil($n / $cols));
            $viewClass = $view === "grid" ? "view-grid" : "view-list";
            $viewStyle = $view === "grid" ? "--colonne: $cols; --righe: $rows;" : "";
        ?>
        <div id="view-items" class="<?=$viewClass ?>" style="<?= $viewStyle ?>">
            <?php
                if ($n == 0) {
                    echo "<p>Nessun risultato trovato</p>";
                }
                else {
                    foreach ($results as $result) {
                        echo "<div id='" . $result["ItemID"] . "'>";
                        if ($result["ItemType"] == "artist") {
                            echo "<p>" . $result["ArtistName"] . "</p>";
                        }
                        else {
                            echo "<p>" . $result["Title"] . "</p>";
                        }
                        echo "</div>";
                    }
                }
            ?>
        </div>
    </div>
    <?php
        require __DIR__ . '/footer.php';
    ?>
</body>
</html>