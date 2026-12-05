<?php
// For the PHP built-in server: php -S localhost:8000 router.php
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('~(^|/)(lib|database|partials|docker|\.[^/]*)(/|$)|Dockerfile$|render\.yaml$|\.(sql|md|txt|log)$|router\.php$|^/uploads/.*\.ph~i', $path)) {
    http_response_code(404);
    exit('Not found');
}
return false;
