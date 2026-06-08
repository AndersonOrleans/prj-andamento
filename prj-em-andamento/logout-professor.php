<?php
session_start();
session_destroy();
header("Location: /prj-em-andamento/login.php");
exit;
?>