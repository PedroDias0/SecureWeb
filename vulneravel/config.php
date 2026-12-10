<?php
// VERSÃO VULNERÁVEL - USAR APENAS EM LABORATÓRIO LOCAL E ISOLADO (localhost).
error_reporting(E_ALL);
ini_set('display_errors', 1);          // VULN: expõe erros SQL/paths
mysqli_report(MYSQLI_REPORT_OFF);     // VULN: erros SQL devolvidos em texto
session_start();                        // VULN: cookie sem HttpOnly/SameSite, sem regenerar ID

$db = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', 'secureweb_vuln');
if ($db->connect_error) { die('Erro de ligação: ' . $db->connect_error); }
$db->set_charset('utf8mb4');

function user_atual() { return $_SESSION['user'] ?? null; }
function topo($titulo) {
  $u = user_atual();
  echo "<!DOCTYPE html><html lang='pt'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width, initial-scale=1'><meta name='theme-color' content='#f4f8f6'><title>$titulo - SecureWeb (VULNERÁVEL)</title><link rel='stylesheet' href='style.css'></head><body>";
  echo "<div class='aviso'>⚠ VERSÃO VULNERÁVEL — apenas para laboratório local</div><nav aria-label='Navegação principal'><a href='index.php'>Início</a>";
  if ($u) {
    echo "<a href='perfil.php'>Área pessoal</a><a href='mural.php'>Mural</a><a href='pesquisa.php'>Pesquisa</a>";
    if ($u['perfil'] === 'admin') echo "<a href='admin.php'>Admin</a>";
    echo "<a href='logout.php'>Sair ({$u['username']})</a>";
  } else echo "<a href='login.php'>Login</a><a href='registo.php'>Registo</a>";
  echo "</nav><main>";
  if ($titulo !== '') echo "<h1>$titulo</h1>";
}
function fundo() { echo "</main><footer>SecureWeb <span aria-hidden='true'>·</span> Versão de laboratório local</footer></body></html>"; }
