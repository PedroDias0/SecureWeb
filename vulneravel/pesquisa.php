<?php require 'config.php';
if (!user_atual()) { header('Location: login.php'); exit; }
topo('Pesquisa de utilizadores');
$q = $_GET['q'] ?? '';
?>
<form method="get"><label>Nome <input name="q" value="<?= $q ?>"></label><button>Pesquisar</button></form>
<?php
if ($q !== '') {
  echo "<p>Resultados para: $q</p>";                                                  // VULN: XSS refletido
  $r = $db->query("SELECT id,username,email FROM utilizadores WHERE username LIKE '%$q%'"); // VULN: SQLi (UNION)
  if (!$r) echo "<p class='erro'>{$db->error}</p>";
  else { echo "<table><tr><th>ID</th><th>Utilizador</th><th>Email</th></tr>";
    while ($x = $r->fetch_row()) echo "<tr><td>{$x[0]}</td><td>{$x[1]}</td><td>{$x[2]}</td></tr>"; echo "</table>"; }
}
fundo();
