<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title></title>
    <link rel='stylesheet' href='style.css'>
</head>
<body>
    <?php
        require __DIR__ . '/imports.php';
    ?>
    <div class='display-main'>
        <?php
            if (isset($_GET["id"])) {
                $data = [];
                if (
                    isset($_SESSION["call_cache"])
                    && ($_SESSION["call_cache"]["id"] ?? "") == $_GET["id"]
                ) {
                    $data = $_SESSION["call_cache"];
                }
                else {
                    $caller = new AlbumCaller();
                    $caller->setID($_GET["id"]);
                    $data = $caller->makeAPICall();
                }
                $album = ItemConstructor::buildItem($data);
                echo $album->HTML(["view" => "album"]);
            } else {
                echo errorDiv("Questo album non esiste");
            }
        ?>
    </div>
    <?php
        require __DIR__ . '/footer.php';
    ?>
</body>
</html>