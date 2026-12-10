<?php require 'config.php'; topo('SecureWeb');
echo "<p>Plataforma de gestão de utilizadores (versão <b>vulnerável</b> para laboratório).</p>";
if ($u = user_atual()) echo "<p>Sessão iniciada como <b>{$u['username']}</b>.</p>";
fundo();
