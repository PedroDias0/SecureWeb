<?php
// VERSÃO SEGURA
error_reporting(E_ALL);
ini_set('display_errors', 0);                 // não expõe erros ao utilizador
ini_set('log_errors', 1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Cabeçalhos de segurança
header("Content-Security-Policy: default-src 'self'; style-src 'self'; frame-ancestors 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header_remove('X-Powered-By');

// Sessão protegida
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict',
                           'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
if (isset($_SESSION['ultima_atividade']) && time() - $_SESSION['ultima_atividade'] > 1800) { // timeout 30 min
  session_unset(); session_destroy(); session_start();
}
$_SESSION['ultima_atividade'] = time();

// Privilégio mínimo: a aplicação liga-se com um utilizador que só pode SELECT/INSERT/UPDATE/DELETE
// (criado em database.sql). Só o instalar.php (linha de comandos) usa o administrador (root).
try {
  if (defined('BD_ADMIN')) { $bd_user = getenv('DB_ADMIN_USER') ?: 'root'; $bd_pass = getenv('DB_ADMIN_PASS') ?: ''; }
  else { $bd_user = getenv('DB_USER') ?: 'secureweb_app'; $bd_pass = getenv('DB_PASS') ?: 'SecureWeb#App2024'; }
  $db = new mysqli(getenv('DB_HOST') ?: 'localhost', $bd_user, $bd_pass, 'secureweb_seguro');
  $db->set_charset('utf8mb4');
} catch (Throwable $e) { error_log($e->getMessage()); http_response_code(500); die('Erro interno.'); }

// Revalida o utilizador da sessão em cada pedido: contas apagadas perdem a sessão
// e alterações de perfil (ex.: promoção) têm efeito imediato.
if (isset($_SESSION['user'])) {
  $st = $db->prepare("SELECT username, perfil FROM utilizadores WHERE id=?");
  $st->bind_param('i', $_SESSION['user']['id']); $st->execute();
  $atual = $st->get_result()->fetch_assoc(); $st->close();
  if ($atual) { $_SESSION['user']['username'] = $atual['username']; $_SESSION['user']['perfil'] = $atual['perfil']; }
  else { $_SESSION = []; session_regenerate_id(true); }
}

const MAX_TENTATIVAS = 5;           // falhas permitidas por utilizador + IP
const MAX_TENTATIVAS_IP = 20;       // falhas permitidas por IP (qualquer utilizador: trava password spraying)
const MAX_TENTATIVAS_USER = 15;     // falhas permitidas por utilizador (qualquer IP: trava ataques distribuídos)
const JANELA_MINUTOS = 10;          // janela de contagem

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function user_atual() { return $_SESSION['user'] ?? null; }
function csrf_token() { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_campo() { return "<input type='hidden' name='csrf' value='" . e(csrf_token()) . "'>"; }
function csrf_validar() {
  if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) { http_response_code(403); die('Pedido inválido (CSRF).'); }
}
function exigir_login() { if (!user_atual()) { header('Location: login.php'); exit; } }
function exigir_admin() {
  exigir_login();
  if (user_atual()['perfil'] !== 'admin') { http_response_code(403); die('Acesso negado.'); }
}
function ip_cliente() { return $_SERVER['REMOTE_ADDR'] ?? ''; }

function topo($titulo) {
  $u = user_atual();
  echo "<!DOCTYPE html><html lang='pt'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width, initial-scale=1'><meta name='theme-color' content='#f4f8f6'><title>" . e($titulo) . " - SecureWeb</title><link rel='stylesheet' href='style.css'></head><body>";
  echo "<div class='aviso seguro'>SecureWeb · Ambiente protegido</div><nav aria-label='Navegação principal'><a href='index.php'>Início</a>";
  if ($u) {
    echo "<a href='perfil.php'>Área pessoal</a><a href='mural.php'>Mural</a><a href='pesquisa.php'>Pesquisa</a>";
    if ($u['perfil'] === 'admin') echo "<a href='admin.php'>Admin</a>";
    // logout por POST com token CSRF (um link GET podia ser forjado por outro site)
    echo "<form method='post' action='logout.php' class='inline'>" . csrf_campo() . "<button class='link'>Sair (" . e($u['username']) . ")</button></form>";
  } else echo "<a href='login.php'>Login</a><a href='registo.php'>Registo</a>";
  echo "</nav><main>";
  if ($titulo !== '') echo "<h1>" . e($titulo) . "</h1>";
}
function fundo() { echo "</main><footer>SecureWeb <span aria-hidden='true'>·</span> Segurança e privacidade em primeiro lugar</footer></body></html>"; }
