<?php require 'config.php'; topo('Login');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = $_POST['username']; $p = md5($_POST['password']);
  $sql = "SELECT * FROM utilizadores WHERE username='$u' AND password='$p'";          // VULN: SQL Injection (ex.: admin'-- )
  $res = $db->query($sql);
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  if ($res && $row = $res->fetch_assoc()) {
    $_SESSION['user'] = $row;                                                        // VULN: sem session_regenerate_id; guarda hash na sessão
    $db->query("INSERT INTO historico_acessos (username,ip,sucesso) VALUES ('$u','$ip',1)");
    header('Location: perfil.php'); exit;
  }
  $db->query("INSERT INTO historico_acessos (username,ip,sucesso) VALUES ('$u','$ip',0)");
  echo "<p class='erro'>Credenciais inválidas. " . ($res ? '' : $db->error) . "</p>";   // VULN: revela erro SQL; sem limite de tentativas
}
?>
<form method="post">
  <label>Utilizador <input name="username"></label>
  <label>Palavra-passe <input type="password" name="password"></label>
  <button>Entrar</button>
</form>
<?php fundo();
