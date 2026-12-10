<?php require 'config.php'; topo('Registo');
$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_validar();
  $u = trim($_POST['username'] ?? ''); $m = trim($_POST['email'] ?? ''); $p = $_POST['password'] ?? '';
  if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $u)) $erros[] = 'Utilizador: 3-30 caracteres (letras, números, _).';
  if (!filter_var($m, FILTER_VALIDATE_EMAIL) || strlen($m) > 100) $erros[] = 'Email inválido.';
  if (strlen($p) < 8 || !preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) $erros[] = 'Palavra-passe: mínimo 8 caracteres, com letras e números.';
  if (!$erros) {
    $st = $db->prepare("SELECT id FROM utilizadores WHERE username=?"); $st->bind_param('s', $u); $st->execute();
    if ($st->get_result()->num_rows) $erros[] = 'Utilizador já existe.';
    else {
      $h = password_hash($p, PASSWORD_DEFAULT); $perfil = 'user';   // perfil nunca vem do cliente
      $st = $db->prepare("INSERT INTO utilizadores (username,email,password,perfil) VALUES (?,?,?,?)");
      $st->bind_param('ssss', $u, $m, $h, $perfil); $st->execute();
      echo "<p class='ok'>Registo efetuado.</p>";
    }
  }
  foreach ($erros as $x) echo "<p class='erro'>" . e($x) . "</p>";
}
?>
<form method="post"><?= csrf_campo() ?>
  <label>Utilizador <input name="username" required maxlength="30"></label>
  <label>Email <input type="email" name="email" required maxlength="100"></label>
  <label>Palavra-passe <input type="password" name="password" required minlength="8"></label>
  <button>Registar</button>
</form>
<?php fundo();
