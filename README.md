# SecureWeb

Plataforma simples de gestão de utilizadores (registo, login, área pessoal, mural, pesquisa, painel de administração, histórico de acessos) em **duas versões**: uma deliberadamente **vulnerável** e uma **segura**, com os mesmos testes aplicados a ambas.

> ⚠ A pasta `vulneravel/` é só para laboratório local e isolado (localhost). Nunca a publiques num servidor acessível.

Grupo: Pedro Dias (20230038), Kelvin Lamas (20220296), Subhan Haji (20240686)

## Estrutura
```
database.sql        esquema (secureweb_vuln e secureweb_seguro)
vulneravel/         versão com falhas propositadas
segura/             versão corrigida
testes/executar_testes.py   16 testes automáticos + 1 controlo, iguais para as duas versões
docs/               resultados e guia de testes com OWASP ZAP
```

## Instalação com XAMPP
1. Copiar `vulneravel/` e `segura/` para `C:\xampp\htdocs\` (ficam em `http://localhost/vulneravel/` e `http://localhost/segura/`).
2. Arrancar **Apache** e **MySQL** no painel XAMPP.
3. Importar a base de dados: `C:\xampp\mysql\bin\mysql.exe -uroot < database.sql` (ou phpMyAdmin → Importar).
4. Criar os utilizadores de teste: `C:\xampp\php\php.exe vulneravel\instalar.php` e `C:\xampp\php\php.exe segura\instalar.php` (só funcionam pela linha de comandos).
5. Credenciais: `admin / Admin#2024`, `alice / alice123`, `bob / bob123`.

Ligação à BD por omissão:
- **vulnerável:** `root` sem palavra-passe (variáveis `DB_HOST`, `DB_USER`, `DB_PASS` para alterar);
- **segura:** utilizador próprio `secureweb_app`, só com `SELECT/INSERT/UPDATE/DELETE` em `secureweb_seguro`, criado pelo `database.sql` (palavra-passe de laboratório `SecureWeb#App2024`; numa instalação real trocar e definir em `DB_PASS`). O `instalar.php` usa o administrador da BD (`DB_ADMIN_USER`/`DB_ADMIN_PASS`, por omissão `root` sem palavra-passe).

> Se já tinhas a BD importada de uma versão anterior, volta a importar o `database.sql` e a correr os dois `instalar.php`: a versão segura precisa do utilizador `secureweb_app` e da chave estrangeira.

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
| T14 | Sessão de conta apagada continua ativa | Utilizador revalidado na BD em cada pedido (conta apagada perde a sessão; mudanças de perfil têm efeito imediato) |
| T15 | Password spraying (muitas contas a partir do mesmo IP) | Limite adicional por IP (20 falhas / 10 min) e por utilizador em qualquer IP (15 falhas / 10 min) |
| T16 | `instalar.php` executável pela web (apaga a BD e repõe o admin) | Só corre pela linha de comandos; pela web devolve 404 |

Extras na segura: timeout de sessão (30 min), cabeçalhos `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, pesquisa sem expor emails, admin não se pode apagar a si próprio, utilizador da BD com privilégio mínimo, chave estrangeira `mensagens → utilizadores` (`ON DELETE CASCADE`), logout por POST com token CSRF.

Limitação conhecida: o limite por utilizador (T15) permite a um atacante bloquear temporariamente uma conta alheia durante 10 minutos; é o compromisso habitual entre proteger contra força bruta e evitar negação de serviço.

## Executar os testes
Com as duas versões a correr (ex.: `php -S localhost:8081 -t vulneravel` e `php -S localhost:8082 -t segura`, ou ajustar os URLs do XAMPP):
```bash
python3 testes/executar_testes.py http://localhost:8081 http://localhost:8082
```
(requer `requests`, e `php` e `mysql` no PATH; só aceita alvos localhost; pode correr a partir de qualquer pasta.) Também funciona com os URLs do XAMPP, ex.: `http://localhost/vulneravel http://localhost/segura`, mas o `php -S localhost` é preferível porque só aceita ligações do próprio PC.

O teste **T00** é um controlo: confirma que o login e a publicação legítimos funcionam nas duas versões. Se falhar, os "PROTEGIDO" não provam nada e o resultado final é "VERIFICAR". Os testes T14–T16 alteram dados (apagam a alice, bloqueiam o IP durante 10 min, reinstalam a vulnerável), por isso correm no fim e o script reinstala tudo antes de cada versão. Resultado da última execução em `docs/resultados_testes.txt`.
## Testes com OWASP ZAP
Ver `docs/guia_zap.md`.
