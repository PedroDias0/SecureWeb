<?php
// Cria utilizadores de teste. Executar SÓ pela linha de comandos: php instalar.php
// Pela web devolve 404: caso contrário qualquer visitante podia apagar a BD e repor a palavra-passe do admin.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
const BD_ADMIN = true;   // usa o utilizador administrador da BD (TRUNCATE exige mais privilégios que a aplicação tem)
require __DIR__ . '/config.php';
$db->query("SET FOREIGN_KEY_CHECKS=0");
foreach (["mensagens","utilizadores","historico_acessos"] as $t) $db->query("TRUNCATE TABLE $t");
$db->query("SET FOREIGN_KEY_CHECKS=1");
$st = $db->prepare("INSERT INTO utilizadores (username,email,password,perfil) VALUES (?,?,?,?)");
foreach ([['admin','admin@secureweb.local','Admin#2024','admin'],['alice','alice@secureweb.local','alice123','user'],['bob','bob@secureweb.local','bob123','user']] as [$u,$m,$p,$r]) {
  $h = password_hash($p, PASSWORD_DEFAULT);   // bcrypt/argon com salt
  $st->bind_param('ssss', $u, $m, $h, $r); $st->execute();
}
echo "Instalado (segura).\n";
