# SecureWeb

Plataforma simples de gestão de utilizadores (registo, login, área pessoal, mural, pesquisa, painel de administração, histórico de acessos) em **duas versões**: uma deliberadamente **vulnerável** e uma **segura**, com os mesmos testes aplicados a ambas.

> ⚠ A pasta `vulneravel/` é só para laboratório local e isolado (localhost). Nunca a publiques num servidor acessível.

Grupo: Pedro Dias (20230038), Kelvin Lamas (20220296), Subhan Haji (20240686)

## Estrutura
```
database.sql        esquema (secureweb_vuln e secureweb_seguro)
vulneravel/         versão com falhas propositadas
segura/             versão corrigida
testes/executar_testes.py   13 testes automáticos + 1 controlo (T00), iguais para as duas versões
docs/               resultados e guia de testes com OWASP ZAP
```

## Instalação com XAMPP
1. Copiar `vulneravel/` e `segura/` para `C:\xampp\htdocs\` (ficam em `http://localhost/vulneravel/` e `http://localhost/segura/`).
2. Arrancar **Apache** e **MySQL** no painel XAMPP.
3. Importar a base de dados: `C:\xampp\mysql\bin\mysql.exe -uroot < database.sql` (ou phpMyAdmin → Importar).
4. Criar os utilizadores de teste: `C:\xampp\php\php.exe vulneravel\instalar.php` e `C:\xampp\php\php.exe segura\instalar.php`.
5. Credenciais: `admin / Admin#2024`, `alice / alice123`, `bob / bob123`.

Ligação à BD por omissão: `root` sem palavra-passe em `localhost` (variáveis `DB_HOST`, `DB_USER`, `DB_PASS` para alterar).

## Falhas na versão vulnerável → correção na segura
| ID | Falha | Correção |
|----|-------|----------|
| T01/T02 | SQL Injection (login, pesquisa, perfil…) | Queries parametrizadas (`prepare`/`bind_param`) |
| T03/T04 | XSS armazenado (mural) e refletido (pesquisa) | `htmlspecialchars` em toda a saída + Content-Security-Policy |
| T05 | IDOR (`perfil.php?id=1`) | Perfil sempre derivado da sessão |
| T06 | Acesso ao admin com `?admin=1` | Verificação de perfil no servidor (`exigir_admin`) |
| T07 | Escalada de privilégios no registo (`perfil=admin`) | Perfil fixado no servidor + validação de entradas |
| T08 | CSRF | Token CSRF em todos os formulários POST, cookie `SameSite=Strict`; ações admin por POST |
| T09 | Erros SQL visíveis | Erros só no log, mensagens genéricas |
| T10 | Hash MD5 sem salt | `password_hash` / `password_verify` |
| T11 | Cookie de sessão sem flags | `HttpOnly`, `SameSite=Strict`, `Secure` em HTTPS |
| T12 | Session fixation | `use_strict_mode` + `session_regenerate_id(true)` no login |
| T13 | Força bruta | Máx. 5 falhas / 10 min por utilizador+IP (HTTP 429), tudo registado em `historico_acessos` |

Extras na segura: timeout de sessão (30 min), cabeçalhos `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, pesquisa sem expor emails, admin não se pode apagar a si próprio.

## Executar os testes
Com as duas versões a correr (ex.: `php -S localhost:8081 -t vulneravel` e `php -S localhost:8082 -t segura`, ou ajustar os URLs do XAMPP):
```bash
python3 testes/executar_testes.py http://localhost:8081 http://localhost:8082
```
(requer `requests` e o cliente `mysql` no PATH; só aceita alvos localhost.) O teste **T00** é um controlo: confirma que o login e a publicação legítimos funcionam nas duas versões (se falhar, os "PROTEGIDO" não provam nada). Resultado da última execução em `docs/resultados_testes.txt`.
## Testes com OWASP ZAP
Ver `docs/guia_zap.md`.
