<?php
// Cria utilizadores de teste. Executar: php instalar.php
require __DIR__ . '/config.php';
foreach (["utilizadores","mensagens","historico_acessos"] as $t) $db->query("TRUNCATE TABLE $t");
$seed = [['admin','admin@secureweb.local','Admin#2024','admin'],['alice','alice@secureweb.local','alice123','user'],['bob','bob@secureweb.local','bob123','user']];
foreach ($seed as [$u,$e,$p,$r]) {
  $h = md5($p); // VULN: hash fraco, sem salt
  $db->query("INSERT INTO utilizadores (username,email,password,perfil) VALUES ('$u','$e','$h','$r')");
}
echo "Instalado (vulneravel).\n";
