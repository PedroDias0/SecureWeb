<?php require 'config.php'; exigir_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_validar();
  $t = mb_substr(trim($_POST['texto'] ?? ''), 0, 500); $uid = user_atual()['id'];
  if ($t !== '') { $st = $db->prepare("INSERT INTO mensagens (utilizador_id,texto) VALUES (?,?)"); $st->bind_param('is', $uid, $t); $st->execute(); }
}
topo('Mural de mensagens');
?>
<form method="post"><?= csrf_campo() ?><label>Mensagem <input name="texto" size="60" maxlength="500"></label><button>Publicar</button></form>
<?php
$r = $db->query("SELECT m.texto,m.criado_em,u.username FROM mensagens m JOIN utilizadores u ON u.id=m.utilizador_id ORDER BY m.id DESC");
while ($m = $r->fetch_assoc()) echo "<div class='msg'><b>" . e($m['username']) . "</b> (" . e($m['criado_em']) . "): " . e($m['texto']) . "</div>";
fundo();
