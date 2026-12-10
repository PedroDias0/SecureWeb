<?php require 'config.php'; exigir_login();
$uid = user_atual()['id'];                                   // sempre o utilizador da sessão (sem IDOR)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_validar();
  $bio = mb_substr(trim($_POST['bio'] ?? ''), 0, 500);
  $st = $db->prepare("UPDATE utilizadores SET bio=? WHERE id=?"); $st->bind_param('si', $bio, $uid); $st->execute();
}
topo('Área pessoal');
$st = $db->prepare("SELECT username,email,perfil,bio FROM utilizadores WHERE id=?"); $st->bind_param('i', $uid); $st->execute();
$row = $st->get_result()->fetch_assoc();
echo "<p>Utilizador: " . e($row['username']) . "<br>Email: " . e($row['email']) . "<br>Perfil: " . e($row['perfil']) . "<br>Bio: " . e($row['bio']) . "</p>";
?>
<form method="post"><?= csrf_campo() ?><label>Bio <input name="bio" size="60" maxlength="500"></label><button>Guardar</button></form>
<h2>Histórico de acessos</h2>
<table><tr><th>Data</th><th>IP</th><th>Sucesso</th></tr>
<?php
$st = $db->prepare("SELECT criado_em,ip,sucesso FROM historico_acessos WHERE username=? ORDER BY id DESC LIMIT 10");
$st->bind_param('s', $row['username']); $st->execute(); $h = $st->get_result();
while ($r = $h->fetch_assoc()) echo "<tr><td>" . e($r['criado_em']) . "</td><td>" . e($r['ip']) . "</td><td>" . ($r['sucesso'] ? 'sim' : 'não') . "</td></tr>";
echo "</table>"; fundo();
