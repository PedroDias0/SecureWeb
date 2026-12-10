<?php require 'config.php';
// Três limites na mesma janela de tempo:
//  - utilizador + IP: força bruta clássica contra uma conta;
//  - só IP: password spraying (poucas palavras-passe contra muitas contas);
//  - só utilizador: ataque distribuído por vários IPs contra uma conta.
// (O limite por utilizador permite a um atacante bloquear temporariamente uma conta alheia;
//  por isso é mais alto que o de utilizador + IP e expira ao fim da janela.)
function bloqueado($db, $u, $ip) {
  $j = JANELA_MINUTOS;
  $st = $db->prepare("SELECT
      SUM(username=? AND ip=?), SUM(ip=?), SUM(username=?)
    FROM historico_acessos WHERE sucesso=0 AND criado_em > (NOW() - INTERVAL $j MINUTE)");
  $st->bind_param('ssss', $u, $ip, $ip, $u); $st->execute(); $st->bind_result($user_ip, $so_ip, $so_user); $st->fetch(); $st->close();
  return (int)$user_ip >= MAX_TENTATIVAS || (int)$so_ip >= MAX_TENTATIVAS_IP || (int)$so_user >= MAX_TENTATIVAS_USER;
}
function regista($db, $u, $ip, $ok) {
  $st = $db->prepare("INSERT INTO historico_acessos (username,ip,sucesso) VALUES (?,?,?)");
  $st->bind_param('ssi', $u, $ip, $ok); $st->execute(); $st->close();
}
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_validar();
  $u = substr(trim($_POST['username'] ?? ''), 0, 50); $p = $_POST['password'] ?? ''; $ip = ip_cliente();
  if (bloqueado($db, $u, $ip)) { http_response_code(429); $msg = 'Demasiadas tentativas. Tente novamente dentro de ' . JANELA_MINUTOS . ' minutos.'; }
  else {
    $st = $db->prepare("SELECT id,username,email,password,perfil FROM utilizadores WHERE username=?");
    $st->bind_param('s', $u); $st->execute();
    $row = $st->get_result()->fetch_assoc();
    // verifica sempre um hash para não revelar (por tempo) se o utilizador existe
    $hash = $row['password'] ?? '$2y$10$WQGhxCxthCSZgUK7uwj1T.y.pf7syGZctFQNmzSOf1nwXjEXQbutK';  // hash bcrypt válido de um valor aleatório
    if (password_verify($p, $hash) && $row) {
      session_regenerate_id(true);                            // previne session fixation
      $_SESSION['user'] = ['id' => (int)$row['id'], 'username' => $row['username'], 'perfil' => $row['perfil']];
      unset($_SESSION['csrf']);
      regista($db, $u, $ip, 1);
      header('Location: perfil.php'); exit;
    }
    regista($db, $u, $ip, 0);
    $msg = 'Credenciais inválidas.';                          // mensagem genérica
  }
}
topo('Login');
if ($msg) echo "<p class='erro'>" . e($msg) . "</p>";
?>
<form method="post"><?= csrf_campo() ?>
  <label>Utilizador <input name="username" maxlength="50"></label>
  <label>Palavra-passe <input type="password" name="password"></label>
  <button>Entrar</button>
</form>
<?php fundo();
