<?php require 'config.php'; topo('');
$u = user_atual();
?>
<section class="hero laboratory">
  <p class="eyebrow">Ambiente de testes isolado</p>
  <h1><?= $u ? "Bem-vindo de volta, {$u['username']}." : 'Explora a plataforma em ambiente de laboratório.' ?></h1>
  <p>Esta versão foi criada para demonstrar falhas de segurança em testes controlados. Usa-a apenas localmente e nunca a publiques num servidor acessível.</p>
  <div class="actions">
    <?php if ($u): ?>
      <a href="perfil.php">Abrir área pessoal</a><a class="secondary" href="mural.php">Ir para o mural</a>
    <?php else: ?>
      <a href="registo.php">Criar conta de teste</a><a class="secondary" href="login.php">Entrar</a>
    <?php endif; ?>
  </div>
</section>
<section class="feature-grid" aria-label="Funcionalidades">
  <article class="feature"><strong>Área pessoal</strong><p>Consulta o perfil e o histórico de acessos da conta de teste.</p></article>
  <article class="feature"><strong>Mural</strong><p>Publica mensagens e observa a apresentação do conteúdo.</p></article>
  <article class="feature"><strong>Pesquisa</strong><p>Experimenta a pesquisa de utilizadores no laboratório local.</p></article>
</section>
<?php fundo(); ?>
