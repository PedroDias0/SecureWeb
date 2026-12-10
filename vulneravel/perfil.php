<?php require 'config.php';
if (!user_atual()) { header('Location: login.php'); exit; }
$id = $_GET['id'] ?? $_SESSION['user']['id'];                                        // VULN: IDOR - qualquer id é aceite
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $bio = $_POST['bio'];
  $db->query("UPDATE utilizadores SET bio='$bio' WHERE id=$id");                      // VULN: SQLi + sem verificação de dono + sem CSRF
}
topo('Área pessoal');
$row = $db->query("SELECT * FROM utilizadores WHERE id=$id")->fetch_assoc();         // VULN: SQLi
if (!$row) { echo "<p>Utilizador não encontrado.</p>"; fundo(); exit; }
echo "<p>Utilizador: {$row['username']}<br>Email: {$row['email']}<br>Perfil: {$row['perfil']}<br>Bio: {$row['bio']}</p>"; // VULN: XSS
?>
<form method="post"><label>Bio <input name="bio" size="60"></label><button>Guardar</button></form>
<h2>Histórico de acessos</h2>
<table><tr><th>Data</th><th>IP</th><th>Sucesso</th></tr>
<?php
$h = $db->query("SELECT * FROM historico_acessos WHERE username='{$row['username']}' ORDER BY id DESC LIMIT 10");
while ($r = $h->fetch_assoc()) echo "<tr><td>{$r['criado_em']}</td><td>{$r['ip']}</td><td>" . ($r['sucesso'] ? 'sim' : 'não') . "</td></tr>";
echo "</table>"; fundo();
