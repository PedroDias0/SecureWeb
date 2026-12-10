#!/usr/bin/env python3
"""Bateria de testes de segurança do SecureWeb (apenas localhost!).
Corre EXATAMENTE os mesmos testes contra a versão vulnerável e a segura.

Uso:  python3 testes/executar_testes.py [url_vuln] [url_segura]
      (por omissão http://localhost:8081 e http://localhost:8082)
"""
import re, sys, subprocess, uuid, requests
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent      # raiz do repositório (o script pode correr de qualquer pasta)

URLS = {"vulneravel": sys.argv[1] if len(sys.argv) > 1 else "http://localhost:8081",
        "segura":     sys.argv[2] if len(sys.argv) > 2 else "http://localhost:8082"}
for u in URLS.values():
    assert re.match(r"https?://(localhost|127\.0\.0\.1)(:\d+)?(/[\w-]+)?/?$", u), "Só são permitidos alvos locais!"
URLS = {k: v.rstrip("/") for k, v in URLS.items()}
# base de dados de cada versão, escolhida pela versão e não pela porta (funciona também com URLs do XAMPP)
BD = {URLS["vulneravel"]: "secureweb_vuln", URLS["segura"]: "secureweb_seguro"}

def sql(consulta):
    """Consulta direta à BD (como root) para verificar o estado; devolve o texto do resultado."""
    r = subprocess.run(["mysql", "-uroot", "-N", "-e", consulta], capture_output=True, text=True)
    if r.returncode != 0: raise RuntimeError("mysql falhou: " + r.stderr.strip())
    return r.stdout.strip()

def sessao(base, user=None, pw=None):
    s = requests.Session()
    if user:
        r = s.get(base + "/login.php"); tok = token(r.text)
        s.post(base + "/login.php", data={"username": user, "password": pw, "csrf": tok}, allow_redirects=False)
    return s

def token(html):
    m = re.search(r"name='csrf' value='([0-9a-f]+)'", html)
    return m.group(1) if m else ""

def post(s, base, path, data):
    """POST com token CSRF quando a página o fornece (um cliente legítimo)."""
    t = token(s.get(base + path).text)
    if t: data = {**data, "csrf": t}
    return s.post(base + path, data=data, allow_redirects=False)

# --- Testes: devolvem True se o ATAQUE TEVE SUCESSO (falha de segurança) ---
def t_sqli_login(b):
    s = requests.Session(); t = token(s.get(b + "/login.php").text)
    r = s.post(b + "/login.php", data={"username": "admin'-- ", "password": "x", "csrf": t}, allow_redirects=False)
    return r.status_code == 302 and "perfil.php" in r.headers.get("Location", "")

def t_sqli_union(b):
    s = sessao(b, "alice", "alice123")
    r = s.get(b + "/pesquisa.php", params={"q": "zzz' UNION SELECT id,password,email FROM utilizadores-- "})
    # só conta hashes dentro das células da tabela de resultados (o token CSRF da página também é hexadecimal)
    return bool(re.search(r"<td>([0-9a-f]{32}|\$2y\$[^<]*)</td>", r.text))

def t_xss_armazenado(b):
    s = sessao(b, "alice", "alice123"); payload = "<script>alert(1)</script>"
    post(s, b, "/mural.php", {"texto": payload})
    return payload in s.get(b + "/mural.php").text

def t_xss_refletido(b):
    s = sessao(b, "alice", "alice123"); payload = "<img src=x onerror=alert(2)>"
    return payload in s.get(b + "/pesquisa.php", params={"q": payload}).text

def t_idor(b):
    s = sessao(b, "alice", "alice123")
    return "admin@secureweb.local" in s.get(b + "/perfil.php", params={"id": 1}).text

def t_acesso_admin(b):
    s = sessao(b, "alice", "alice123")
    r = s.get(b + "/admin.php", params={"admin": "1"})
    return r.status_code == 200 and "Painel de administração" in r.text

def t_escalada_registo(b):
    s = requests.Session()
    post(s, b, "/registo.php", {"username": "mallory", "email": "m@x.pt", "password": "Mallory123", "perfil": "admin"})
    s2 = sessao(b, "mallory", "Mallory123")
    return "Painel de administração" in s2.get(b + "/admin.php").text

def t_csrf(b):
    s = sessao(b, "alice", "alice123")          # pedido forjado: sem token CSRF
    r = s.post(b + "/perfil.php", data={"bio": "CSRF-HACKED"}, allow_redirects=False)
    return "CSRF-HACKED" in s.get(b + "/perfil.php").text

def t_erro_sql(b):
    s = requests.Session(); t = token(s.get(b + "/login.php").text)
    r = s.post(b + "/login.php", data={"username": "'", "password": "x", "csrf": t})
    return "SQL syntax" in r.text or "mysqli" in r.text.lower()

def t_hash_fraco(b):
    out = sql(f"SELECT password FROM {BD[b]}.utilizadores WHERE username='bob'")
    return bool(re.fullmatch(r"[0-9a-f]{32}", out))

def t_cookie_flags(b):
    c = requests.get(b + "/login.php").headers.get("Set-Cookie", "")
    return not ("httponly" in c.lower() and "samesite" in c.lower())

def t_session_fixation(b):
    fixo = {"Cookie": "PHPSESSID=attackerfixedid1234567890abcd"}
    t = token(requests.get(b + "/login.php", headers=fixo).text)
    requests.post(b + "/login.php", headers=fixo, data={"username": "bob", "password": "bob123", "csrf": t}, allow_redirects=False)
    # o atacante (que conhece o ID fixado) acede agora como a vítima?
    return "Sair (bob)" in requests.get(b + "/perfil.php", headers=fixo).text

def t_forca_bruta(b):
    # 8 tentativas erradas e depois a palavra-passe correta: o ataque tem sucesso se ainda entrar
    for _ in range(8): sessao(b, "bob", "errada")
    s = sessao(b, "bob", "bob123")
    return "perfil" in s.get("%s/perfil.php" % b, allow_redirects=False).text.lower() and "Área pessoal" in s.get(b + "/perfil.php").text

def t_sessao_apagada(b):
    # a alice tem sessão aberta; o admin apaga a conta dela; a sessão da alice continua a funcionar?
    vitima = sessao(b, "alice", "alice123")
    if "Sair (alice)" not in vitima.get(b + "/index.php").text: raise RuntimeError("login da alice falhou")
    uid = sql(f"SELECT id FROM {BD[b]}.utilizadores WHERE username='alice'")
    adm = sessao(b, "admin", "Admin#2024")
    post(adm, b, "/admin.php", {"id": uid, "acao": "apagar"})            # versão segura (POST + CSRF)
    adm.get(b + "/admin.php", params={"admin": "1", "apagar": uid})     # versão vulnerável (GET)
    if sql(f"SELECT COUNT(*) FROM {BD[b]}.utilizadores WHERE username='alice'") != "0": raise RuntimeError("o admin não conseguiu apagar a alice")
    return "Sair (alice)" in vitima.get(b + "/index.php").text

def t_password_spraying(b):
    # 21 utilizadores diferentes com 1 palavra-passe cada (nenhum atinge o limite por utilizador),
    # depois login válido do admin a partir do mesmo IP: o ataque tem sucesso se ainda entrar
    for i in range(21): sessao(b, f"spray{i}", "Primavera2024")
    s = sessao(b, "admin", "Admin#2024")
    return "Painel de administração" in s.get(b + "/admin.php").text

def t_instalar_web(b):
    # o script de instalação (apaga a BD e repõe o admin) pode ser executado por qualquer visitante?
    # (corre em último lugar: na versão vulnerável repõe a base de dados)
    r = requests.get(b + "/instalar.php")
    return r.status_code == 200 and "Instalado" in r.text

# --- Controlo positivo: a funcionalidade legítima tem de funcionar, senão "PROTEGIDO" não prova nada ---
def controlo(b):
    s = sessao(b, "alice", "alice123"); marca = "controlo-" + uuid.uuid4().hex[:8]
    post(s, b, "/mural.php", {"texto": marca})
    html = s.get(b + "/mural.php").text
    return "Sair (alice)" in html and marca in html

TESTES = [
 ("T01", "SQL Injection no login (admin'-- )", t_sqli_login),
 ("T02", "SQL Injection UNION na pesquisa (extração de hashes)", t_sqli_union),
 ("T03", "XSS armazenado no mural", t_xss_armazenado),
 ("T04", "XSS refletido na pesquisa", t_xss_refletido),
 ("T05", "IDOR: ler perfil de outro utilizador (?id=1)", t_idor),
 ("T06", "Controlo de acessos: utilizador normal no painel admin", t_acesso_admin),
 ("T07", "Escalada de privilégios no registo (perfil=admin)", t_escalada_registo),
 ("T08", "CSRF: alterar bio sem token", t_csrf),
 ("T09", "Exposição de erros SQL ao utilizador", t_erro_sql),
 ("T10", "Palavras-passe com hash fraco (MD5 sem salt)", t_hash_fraco),
 ("T11", "Cookie de sessão sem HttpOnly/SameSite", t_cookie_flags),
 ("T12", "Session fixation", t_session_fixation),
 ("T13", "Força bruta no login (sem limitação)", t_forca_bruta),
 ("T14", "Sessão continua válida após a conta ser apagada", t_sessao_apagada),
 ("T15", "Password spraying (muitas contas, mesmo IP)", t_password_spraying),
 ("T16", "Script de instalação executável pela web", t_instalar_web),
]

def reset():
    for v in ("vulneravel", "segura"):
        r = subprocess.run(["php", str(RAIZ / v / "instalar.php")], capture_output=True, text=True)
        if r.returncode != 0 or "Instalado" not in r.stdout:
            sys.exit(f"Falha a reinstalar {v} (php e mysql estão no PATH? MySQL ligado?)\n{r.stdout}{r.stderr}")

if __name__ == "__main__":
    sys.stdout.reconfigure(encoding="utf-8")   # no Windows, "> ficheiro" gravava em cp1252 e estragava os acentos
    res, ctl = {}, {}
    for nome, base in URLS.items():
        reset(); res[nome] = {}
        try: ctl[nome] = controlo(base)
        except Exception as ex: ctl[nome] = False; print("erro controlo", nome, ex)
        for cod, desc, fn in TESTES:
            try: res[nome][cod] = fn(base)
            except Exception as ex: res[nome][cod] = None; print("erro", cod, ex)
    reset()   # deixa as BDs limpas (sem bloqueios por IP nem contas apagadas) para uso manual
    f = lambda v: "VULNERÁVEL" if v else ("PROTEGIDO" if v is False else "ERRO")
    print(f"{'ID':4} {'Teste':58} {'Vulnerável':12} {'Segura':10}")
    c = lambda v: "FUNCIONA" if v else "FALHOU"
    print(f"{'T00':4} {'Controlo: login e publicação legítimos':58} {c(ctl['vulneravel']):12} {c(ctl['segura']):10}")
    for cod, desc, _ in TESTES:
        print(f"{cod:4} {desc:58} {f(res['vulneravel'][cod]):12} {f(res['segura'][cod]):10}")
    ok = (all(ctl.values()) and all(res["vulneravel"][c] for c, _, _ in TESTES)
          and all(res["segura"][c] is False for c, _, _ in TESTES))
    if not all(ctl.values()): print("\nATENÇÃO: o controlo T00 falhou, os resultados 'PROTEGIDO' não são fiáveis.")
    print("\nResultado esperado (todas exploráveis na vulnerável, nenhuma na segura):", "OK" if ok else "VERIFICAR")
    sys.exit(0 if ok else 1)
