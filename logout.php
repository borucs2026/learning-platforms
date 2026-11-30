<?php
require_once __DIR__.'/includes/db.php';
session_unset();
session_destroy();
redirect('login.html?success=loggedout');
