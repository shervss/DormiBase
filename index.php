<?php
/** Sends visitors to the login page, or to the home page of their role. */
require 'includes/init.php';
$user = current_user();
redirect($user ? home_page($user) : 'login.php');
