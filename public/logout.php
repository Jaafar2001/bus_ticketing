<?php
require __DIR__ . '/../src/bootstrap.php';
if (is_post()) {
    $_SESSION = [];
    session_regenerate_id(true);
}
redirect('index.php');
