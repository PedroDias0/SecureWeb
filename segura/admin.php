<?php require 'config.php'; exigir_admin();           // verificação do perfil no servidor, com a sessão
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_validar();
  $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT); $acao = $_POST['acao'] ?? '';
  if ($id && $id !== user_atual()['id']) {
    if ($acao === 'apagar') { $st = $db->prepare("DELETE FROM utilizadores WHERE id=?"); $st->bind_param('i', $id); $st->execute(); }
    elseif ($acao === 'promover') { $st = $db->prepare("UPDATE utilizadores SET perfil='admin' WHERE id=?"); $st->bind_param('i', $id); $st->execute(); }
  }
}
topo('Painel de administração');
echo "<table><tr><th>ID</th><th>Utilizador</th><th>Email</th><th>Perfil</th><th>Ações</th></tr>";
$r = $db->query("SELECT id,username,email,perfil FROM utilizadores");
while ($u = $r->fetch_assoc()) {
  echo "<tr><td>" . (int)$u['id'] . "</td><td>" . e($u['username']) . "</td><td>" . e($u['email']) . "</td><td>" . e($u['perfil']) . "</td><td>";
  if ((int)$u['id'] !== user_atual()['id'])
    foreach (['promover', 'apagar'] as $a)
      echo "<form method='post' class='inline'>" . csrf_campo() . "<input type='hidden' name='id' value='" . (int)$u['id'] . "'><input type='hidden' name='acao' value='$a'><button>$a</button></form> ";
  echo "</td></tr>";
}
echo "</table><h2>Histórico de acessos (global)</h2><table><tr><th>Data</th><th>Utilizador</th><th>IP</th><th>OK</th></tr>";
$h = $db->query("SELECT criado_em,username,ip,sucesso FROM historico_acessos ORDER BY id DESC LIMIT 30");
while ($x = $h->fetch_assoc()) echo "<tr><td>" . e($x['criado_em']) . "</td><td>" . e($x['username']) . "</td><td>" . e($x['ip']) . "</td><td>" . (int)$x['sucesso'] . "</td></tr>";
echo "</table>"; fundo();
