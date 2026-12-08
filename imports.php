<?php
    $imports = [
        "/auth.php",
        "/db.php",
        "/oop.php",
        "/navbar.php"
    ];
    foreach ($imports as $import) {
        require __DIR__ . $import;
    }
?>