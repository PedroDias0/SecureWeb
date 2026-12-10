<?php require 'config.php';
// Só aceita POST com token CSRF: um link ou imagem noutro site não consegue terminar a sessão.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
csrf_validar();
$_SESSION = [];
if (ini_get('session.use_cookies')) { $c = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'], $c['secure'], $c['httponly']); }
session_destroy(); header('Location: index.php');
