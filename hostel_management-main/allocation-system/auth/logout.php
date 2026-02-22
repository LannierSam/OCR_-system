<?php
session_start();
session_destroy();
header("Location: /allocation-system/auth/login.php");
exit();