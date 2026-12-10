<?php
// Cria utilizadores de teste. Executar: php instalar.php
require __DIR__ . '/config.php';
foreach (["utilizadores","mensagens","historico_acessos"] as $t) $db->query("TRUNCATE TABLE $t");
$st = $db->prepare("INSERT INTO utilizadores (username,email,password,perfil) VALUES (?,?,?,?)");
foreach ([['admin','admin@secureweb.local','Admin#2024','admin'],['alice','alice@secureweb.local','alice123','user'],['bob','bob@secureweb.local','bob123','user']] as [$u,$m,$p,$r]) {
  $h = password_hash($p, PASSWORD_DEFAULT);   // bcrypt/argon com salt
  $st->bind_param('ssss', $u, $m, $h, $r); $st->execute();
}
echo "Instalado (segura).\n";
