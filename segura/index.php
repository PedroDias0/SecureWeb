<?php require 'config.php'; topo('');
$u = user_atual();
?>
<section class="hero">
  <p class="eyebrow">A tua conta, com proteção</p>
  <h1><?= $u ? 'Bem-vindo de volta, ' . e($u['username']) . '.' : 'Uma experiência simples. Segurança em cada passo.' ?></h1>
  <p>Gere a tua conta, partilha mensagens e consulta informação com controlos pensados para proteger os teus dados.</p>
  <div class="actions">
    <?php if ($u): ?>
      <a href="perfil.php">Abrir área pessoal</a><a class="secondary" href="mural.php">Ir para o mural</a>
    <?php else: ?>
      <a href="registo.php">Criar conta</a><a class="secondary" href="login.php">Já tenho conta</a>
    <?php endif; ?>
  </div>
</section>
<section class="feature-grid" aria-label="Funcionalidades">
  <article class="feature"><strong>Conta protegida</strong><p>Os teus dados pessoais ficam associados à tua sessão.</p></article>
  <article class="feature"><strong>Pesquisa simples</strong><p>Encontra utilizadores sem expor informação privada.</p></article>
  <article class="feature"><strong>Atividade transparente</strong><p>Consulta o histórico de acessos na tua área pessoal.</p></article>
</section>
<?php fundo(); ?>
