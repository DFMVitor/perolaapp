<?php
session_start();
session_destroy();
header("Location: pa_login.php");
exit;
