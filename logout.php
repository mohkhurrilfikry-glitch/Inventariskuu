<?php
session_start();
$_SESSION = [];
session_unset();
session_destroy();

// Dikembalikan dengan tegas ke halaman index.php
header("Location: /");
exit;
?>