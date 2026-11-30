<?php
// Public list of departments (JSON). Used by register.html to fill the Department dropdown.
require_once __DIR__.'/includes/db.php';
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array_column(departments(), 'name'));
