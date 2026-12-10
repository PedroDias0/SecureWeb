<?php require 'config.php'; exigir_login();
topo('Pesquisa de utilizadores');
$q = mb_substr(trim($_GET['q'] ?? ''), 0, 50);
?>
<form method="get"><label>Nome <input name="q" value="<?= e($q) ?>" maxlength="50"></label><button>Pesquisar</button></form>
<?php
if ($q !== '') {
  echo "<p>Resultados para: " . e($q) . "</p>";
  $like = '%' . addcslashes($q, '%_\\') . '%';
  $st = $db->prepare("SELECT id,username FROM utilizadores WHERE username LIKE ?");   // sem emails de outros utilizadores
  $st->bind_param('s', $like); $st->execute(); $r = $st->get_result();
  echo "<table><tr><th>ID</th><th>Utilizador</th></tr>";
  while ($x = $r->fetch_assoc()) echo "<tr><td>" . (int)$x['id'] . "</td><td>" . e($x['username']) . "</td></tr>";
  echo "</table>";
}
fundo();
