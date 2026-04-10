<?php
session_start();
// Cart sudah tersimpan di database, tidak perlu dihapus
session_destroy();
header("Location: index.php");
exit();
?>