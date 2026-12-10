<?php require 'config.php'; topo('Registo');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = $_POST['username']; $e = $_POST['email']; $p = md5($_POST['password']);   // VULN: MD5, sem validação
  $perfil = $_POST['perfil'] ?? 'user';                                            // VULN: mass assignment (perfil vindo do cliente)
  $r = $db->query("INSERT INTO utilizadores (username,email,password,perfil) VALUES ('$u','$e','$p','$perfil')"); // VULN: SQLi
  echo $r ? "<p class='ok'>Registo efetuado.</p>" : "<p class='erro'>Erro: {$db->error}</p>";
}
?>
<form method="post">
  <label>Utilizador <input name="username" required></label>
  <label>Email <input name="email" required></label>
  <label>Palavra-passe <input type="password" name="password" required></label>
  <button>Registar</button>
</form>
<?php fundo();
