<?php
/** Returns the dashboard numbers as JSON. dashboard.js asks for this every 15 seconds. */
require 'includes/init.php';
require 'includes/dashboard_data.php';
require_role('admin', 'caretaker');

header('Content-Type: application/json');
header('Cache-Control: no-store');
echo json_encode(get_dashboard_data(selected_month()));
