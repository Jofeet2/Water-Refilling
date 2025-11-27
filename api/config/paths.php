<?php
function base_url($path = '') {
    // 1. Vercel (Production)
    if (getenv('VERCEL') || $_SERVER['HTTP_HOST'] == 'eauclaire.vercel.app') {
        return "/" . ltrim($path, '/');
    }
    // 2. Localhost (Smart Detection)
    $root = substr($_SERVER['SCRIPT_NAME'], 0, strpos($_SERVER['SCRIPT_NAME'], '/api'));
    return "http://" . $_SERVER['HTTP_HOST'] . $root . "/" . ltrim($path, '/');
}
?>