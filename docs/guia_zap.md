# Guia de testes com OWASP ZAP (laboratório local)

1. Abrir o ZAP → *Automated Scan* → URL `http://localhost/vulneravel/` → **Attack**. Exportar o relatório (*Report → Generate*) como `zap_vulneravel.html`.
2. Para as áreas autenticadas: *Manual Explore* com o browser do ZAP, fazer login como `alice` e navegar por todas as páginas; ou definir um *Context* com autenticação por formulário (`login.php`, campos `username`/`password`).
3. Corrigir/mudar para a versão segura e **repetir exatamente** o mesmo scan em `http://localhost/segura/` → `zap_segura.html`.
4. Comparar alertas (SQL Injection, XSS, CSRF ausente, cookie sem HttpOnly/SameSite, CSP ausente, divulgação de erros) e juntar as capturas ao relatório.
5. Complementar com `python3 testes/executar_testes.py` (provas de conceito reproduzíveis).

Só testar alvos próprios em localhost.
