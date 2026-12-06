<?php
if (!defined('MOVE_AUTH_INIT')) {
    http_response_code(404);
    exit;
}
function initialize_accounts(): void
{
    query('SELECT id FROM users LIMIT 1');
    query('SELECT id FROM admins LIMIT 1');
}
