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
        <div class="display-main">
            <?php
                $q = trim($_GET["q"] ?? "");
                $page = max(1, (int)($_GET["page"] ?? 1));
                $data = null;
                if ($q !== "") {
                    $cache = $_SESSION["search_cache"] ?? null;
                    if ($cache !== null && $cache["q"] === $q) {
                        $data = $cache["data"];
                    }
                    else {
                        $data = ListCaller::pageCalls("query_search", 10, 0, [
                            "query"     => $q,
                            "types"     => ["album"],
                            "max_pages" => 5
                        ]);
                        $_SESSION["search_cache"] = ["q" => $q, "data" => $data];
                    }
                    echo PageDisplayer::pageDisplay($data, [
                        "q"             => $q,
                        "categories"    => ["album"],
                    ], $page);
                }
            ?>
        </div>
    </div>
    <?php
        require __DIR__ . '/footer.php';
    ?>
</body>
</html>