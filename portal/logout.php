<?php
require __DIR__ . '/lib/bootstrap.php';
if (is_post()) {
    require_csrf();
    sign_out();
}
redirect('/portal/login.php');
