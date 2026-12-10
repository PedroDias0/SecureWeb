<?php require 'config.php'; topo('SecureWeb');
echo "<p>Plataforma de gestão de utilizadores (versão <b>segura</b>).</p>";
if ($u = user_atual()) echo "<p>Sessão iniciada como <b>" . e($u['username']) . "</b>.</p>";
fundo();
