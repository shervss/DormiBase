<?php
/** Ends the login session. */
require 'includes/init.php';
if (form_submitted()) {
    $_SESSION = [];
    session_destroy();
}
redirect('login.php');
