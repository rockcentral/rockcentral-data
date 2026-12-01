<?php
// Development-only router for php -S. Production uses explicit, reviewed webserver rewrites.
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($path==='/comedian-assets/style.css'){header('Content-Type: text/css; charset=UTF-8');readfile(__DIR__.'/style.css');return true;}
require __DIR__.'/app.php';
