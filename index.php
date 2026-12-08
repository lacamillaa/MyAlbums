<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyAlbums</title>
    <link rel='stylesheet' href='style.css'>
</head>
<body>
    <?php
        require __DIR__ . '/imports.php';
    ?>
    <div>
        <div class="search-bar">
            <form method="get" action="<?php
                echo htmlspecialchars($_SERVER["PHP_SELF"]);
            ?>">
                <label for="query">Cerca: </label>
                <?php
                    echo "<input id='query' name='q' type='search'";
                    if (isset($_GET["q"]) && !empty($_GET["q"])) {
                        echo " disabled value='";
                        echo htmlspecialchars($_GET["q"]) . "'";
                    }
                    echo ">";
                ?>
                <input type="submit" value="Cerca">
                <button>
                    <a id="clear" href="<?= htmlspecialchars(strtok($_SERVER["REQUEST_URI"], "?")) ?>">Pulisci</a>
                </button>
            </form>
        </div>
        <?php
            $pages = ListCaller::pageCalls(
                "artist_albums", 10, "4QM5QCHicznALtX885CnZC",
                ["included" => ["album"]]
            );
        ?>
    </div>
    <?php
        require __DIR__ . '/footer.php';
    ?>
</body>
</html>