<?php
    $imports = [
        "/auth.php",
        "/db.php",
        "/oop.php",
        "/navbar.php",
        "/error-div.php",
        "/spotify-auth.php",
        "/page-display.php"
    ];
    foreach ($imports as $import) {
        require __DIR__ . $import;
    }
?>