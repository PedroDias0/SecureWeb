<?php require 'config.php';
if (!user_atual()) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $t = $_POST['texto']; $uid = $_SESSION['user']['id'];
  $db->query("INSERT INTO mensagens (utilizador_id,texto) VALUES ($uid,'$t')");      // VULN: SQLi + XSS armazenado
}
topo('Mural de mensagens');
?>
<form method="post"><label>Mensagem <input name="texto" size="60"></label><button>Publicar</button></form>
<?php
$r = $db->query("SELECT m.*, u.username FROM mensagens m JOIN utilizadores u ON u.id=m.utilizador_id ORDER BY m.id DESC");
while ($m = $r->fetch_assoc()) echo "<div class='msg'><b>{$m['username']}</b> ({$m['criado_em']}): {$m['texto']}</div>"; // VULN: XSS armazenado
fundo();
