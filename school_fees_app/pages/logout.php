<?php
session_start();
session_unset();
session_destroy();
header('Location: /myproject/school_fees_app/pages/login.php');
exit;
