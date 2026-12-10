<?php require 'config.php';
// VULN: controlo de acessos baseado em parâmetro controlado pelo cliente / cookie; utilizadores normais podem aceder com ?admin=1
if (!user_atual()) { header('Location: login.php'); exit; }
if (($_GET['admin'] ?? '') !== '1' && $_SESSION['user']['perfil'] !== 'admin') { die('Acesso negado'); }
if (isset($_GET['apagar'])) { $db->query("DELETE FROM utilizadores WHERE id=" . $_GET['apagar']); }   // VULN: ação por GET, sem CSRF, SQLi
if (isset($_GET['promover'])) { $db->query("UPDATE utilizadores SET perfil='admin' WHERE id=" . $_GET['promover']); }
topo('Painel de administração');
echo "<table><tr><th>ID</th><th>Utilizador</th><th>Email</th><th>Perfil</th><th>Hash</th><th>Ações</th></tr>";
$r = $db->query("SELECT * FROM utilizadores");
while ($u = $r->fetch_assoc())
  echo "<tr><td>{$u['id']}</td><td>{$u['username']}</td><td>{$u['email']}</td><td>{$u['perfil']}</td><td>{$u['password']}</td><td><a href='?admin=1&promover={$u['id']}'>promover</a> <a href='?admin=1&apagar={$u['id']}'>apagar</a></td></tr>";
echo "</table><h2>Histórico de acessos (global)</h2><table><tr><th>Data</th><th>Utilizador</th><th>IP</th><th>OK</th></tr>";
$h = $db->query("SELECT * FROM historico_acessos ORDER BY id DESC LIMIT 30");
while ($x = $h->fetch_assoc()) echo "<tr><td>{$x['criado_em']}</td><td>{$x['username']}</td><td>{$x['ip']}</td><td>{$x['sucesso']}</td></tr>";
echo "</table>"; fundo();
