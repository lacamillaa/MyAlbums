<?php
    function errorDiv(string $error) {
        $result = "<div class='error-div'><h6>";
        $result .= htmlspecialchars_decode($error);
        $result .= "</h6></div>";
    }
?>