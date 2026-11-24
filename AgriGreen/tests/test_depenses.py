"""Test automatisé pour le module Dépenses agricoles (CRUD, validation, CSRF, sécurité/rôles)."""
import html
import os
import re
import subprocess
import sys
import tempfile
import uuid
from contextlib import contextmanager
from pathlib import Path
from urllib.parse import urlencode

ROOT = Path(__file__).resolve().parents[1]
CGI = Path(sys.argv[1] if len(sys.argv) > 1 else "php-cgi").resolve()
PHP = CGI.with_name("php.exe" if os.name == "nt" else "php")


class Browser:
    def __init__(self, temp_dir, env):
        self.temp_dir = temp_dir
        self.env = env
        self.cookie = ""

    def request(self, page, fields=None, status=200):
        params = {}
        target = page
        if "?" in target:
            p, q = target.split("?", 1)
            params["page"] = p
            for item in q.split("&"):
                if "=" in item:
                    k, v = item.split("=", 1)
                    params[k] = v
        elif "&" in target:
            parts = target.split("&")
            params["page"] = parts[0]
            for item in parts[1:]:
                if "=" in item:
                    k, v = item.split("=", 1)
                    params[k] = v
        else:
            params["page"] = target

        payload = urlencode(fields or {}).encode()
        env = dict(self.env, REQUEST_METHOD="GET" if fields is None else "POST",
                   QUERY_STRING=urlencode(params), SCRIPT_FILENAME=str(ROOT / "index.php"),
                   REDIRECT_STATUS="1", SCRIPT_NAME="/index.php", SERVER_PROTOCOL="HTTP/1.1",
                   CONTENT_TYPE="application/x-www-form-urlencoded", CONTENT_LENGTH=str(len(payload)),
                   HTTP_COOKIE=self.cookie)
        result = subprocess.run([CGI, "-d", "session.save_path=" + self.temp_dir], cwd=ROOT, env=env,
                                input=payload, capture_output=True)
        if result.returncode != 0:
            print("STDERR:", result.stderr.decode("utf-8", errors="replace"))
            print("STDOUT:", result.stdout.decode("utf-8", errors="replace")[:600])
            sys.exit(1)
        head, body = result.stdout.decode("utf-8").replace("\r\n", "\n").split("\n\n", 1)
        match = re.search(r"^Status: (\d+)", head, re.M)
        actual = int(match[1]) if match else 200
        assert actual == status, f"Page: {page}, Expected: {status}, Got: {actual}, Body: {body[:400]}"
        assert not result.stderr, result.stderr
        cookie = re.search(r"^Set-Cookie: (agrigreen_mysql_session=[^;\n]+)", head, re.M)
        if cookie:
            self.cookie = cookie[1]
        return body, head

    def csrf(self, page="depenses"):
        body, _ = self.request(page)
        tokens = re.findall(r'name="csrf" value="([^"]+)"', body)
        assert tokens, f"No CSRF token found on {page}"
        return html.unescape(tokens[-1])

    def post(self, page, token_page=None, status=303, **fields):
        token = self.csrf(token_page or page)
        return self.request(page, dict(csrf=token, **fields), status)


def credentials(name):
    return dict(name=name, email=name + "@example.test", password="Password123")


@contextmanager
def test_database():
    name = "agrigreen_test_" + uuid.uuid4().hex
    server = os.environ.get("AGRIGREEN_TEST_SERVER", "mysql:host=127.0.0.1;port=3306;charset=utf8mb4")
    env = dict(os.environ, AGRIGREEN_DSN=server + ";dbname=" + name)
    def ddl(operation):
        script = 'require "config/database.php"; Database::connect($argv[1])->exec($argv[2]);'
        subprocess.run([PHP, "-r", script, server, operation + " DATABASE " + name], env=env, cwd=ROOT, check=True)
    ddl("CREATE")
    try:
        yield env
    finally:
        ddl("DROP")


def run_tests():
    with tempfile.TemporaryDirectory(dir=ROOT.parent) as temp, test_database() as ENV:
        def setup(*args):
            subprocess.run([PHP, ROOT / "tools/setup.php", *args], env=ENV, check=True, capture_output=True)

        setup("install")

        alice = Browser(temp, ENV)
        bob = Browser(temp, ENV)
        admin = Browser(temp, ENV)

        # 1. Non connecté -> redirection connexion
        _, head = alice.request("depenses", status=303)
        assert "Location: index.php?page=connexion" in head, "Unauthenticated user must be redirected to login"

        # Inscription et connexion
        for browser, name in [(alice, "alice_farmer"), (bob, "bob_farmer"), (admin, "admin_user")]:
            browser.post("inscription", role="admin" if "admin" in name else "user", **credentials(name))

        setup("admin", "admin_user@example.test")

        for browser, name in [(alice, "alice_farmer"), (bob, "bob_farmer"), (admin, "admin_user")]:
            browser.post("connexion", email=name + "@example.test", password="Password123")

        # 2. Alice accède à la page dépenses
        body, _ = alice.request("depenses")
        assert "Dépenses agricoles" in body
        assert "Enregistrer une nouvelle dépense" in body

        # 3. Validation serveur - Tests d'entrées invalides
        # Montant <= 0
        alice.post("depenses", action="create", date_depense="2026-11-20", categorie_id="1",
                   montant="-10.00", description="Essai négatif", status=303)
        body, _ = alice.request("depenses")
        assert "Le montant doit être strictement supérieur à 0" in body

        # Montant non numérique
        alice.post("depenses", action="create", date_depense="2026-11-20", categorie_id="1",
                   montant="abc", description="Essai texte", status=303)
        body, _ = alice.request("depenses")
        assert "Le montant doit être une valeur numérique" in body

        # Date vide
        alice.post("depenses", action="create", date_depense="", categorie_id="1",
                   montant="50.00", description="Date vide", status=303)
        body, _ = alice.request("depenses")
        assert "La date de la dépense est obligatoire" in body

        # Catégorie inexistante
        alice.post("depenses", action="create", date_depense="2026-11-20", categorie_id="999",
                   montant="50.00", description="Cat inexistante", status=303)
        body, _ = alice.request("depenses")
        assert "La catégorie sélectionnée est inexistante" in body

        # Description vide
        alice.post("depenses", action="create", date_depense="2026-11-20", categorie_id="1",
                   montant="50.00", description="   ", status=303)
        body, _ = alice.request("depenses")
        assert "La description est obligatoire" in body

        # Description > 255 caractères
        long_desc = "X" * 260
        alice.post("depenses", action="create", date_depense="2026-11-20", categorie_id="1",
                   montant="50.00", description=long_desc, status=303)
        body, _ = alice.request("depenses")
        assert "ne doit pas dépasser 255 caractères" in body

        # 4. Création valide par Alice
        alice.post("depenses", action="create", date_depense="2026-11-24", categorie_id="1",
                   montant="150.50", description="Achat Gazole Tracteur", status=303)
        body, _ = alice.request("depenses")
        assert "Dépense enregistrée avec succès" in body
        assert "Achat Gazole Tracteur" in body
        assert "150,50 DT" in body

        # Récupération de l'id de la dépense d'Alice
        match = re.search(r'href="index\.php\?page=depense-edit&(?:amp;)?id=(\d+)"', body)
        assert match, "Edit link not found for Alice's expense: " + body[:600]
        alice_expense_id = match[1]

        # 5. Isolation des données : Bob ne doit PAS voir la dépense d'Alice
        bob_body, _ = bob.request("depenses")
        assert "Achat Gazole Tracteur" not in bob_body

        # 6. Sécurité : Bob tente de modifier la dépense d'Alice (GET) -> 403 Forbidden
        bob.request("depense-edit&id=" + alice_expense_id, status=403)

        # Bob tente de modifier la dépense d'Alice (POST) -> 403 Forbidden
        bob.post("depense-edit&id=" + alice_expense_id, token_page="depenses", status=403,
                 action="update", id=alice_expense_id, date_depense="2026-11-24", categorie_id="1",
                 montant="999.00", description="Piratage par Bob")

        # Bob tente de supprimer la dépense d'Alice (POST) -> 403 Forbidden
        bob.post("depense-delete", token_page="depenses", status=403,
                 id=alice_expense_id)

        # Vérifier que la dépense d'Alice est toujours intacte
        body, _ = alice.request("depenses")
        assert "Achat Gazole Tracteur" in body

        # 7. Alice modifie sa propre dépense
        # Formulaire pré-rempli
        edit_body, _ = alice.request("depense-edit&id=" + alice_expense_id)
        assert "Achat Gazole Tracteur" in edit_body
        assert "150.5" in edit_body or "150,5" in edit_body

        # Alice met à jour avec succès
        alice.post("depense-edit&id=" + alice_expense_id, token_page="depense-edit&id=" + alice_expense_id,
                   action="update", id=alice_expense_id, date_depense="2026-11-24", categorie_id="3",
                   montant="185.00", description="Achat Engrais Biologique", status=303)
        body, _ = alice.request("depenses")
        assert "Dépense modifiée avec succès" in body
        assert "Achat Engrais Biologique" in body
        assert "185,00 DT" in body

        # 8. Protection CSRF
        # Soumission sans token ou avec faux token
        alice.request("depenses", {"csrf": "faux_token", "action": "create", "date_depense": "2026-11-24",
                                   "categorie_id": "1", "montant": "10.00", "description": "CSRF fail"}, 403)
        alice.request("depense-delete", {"csrf": "faux_token", "id": alice_expense_id}, 403)

        # 9. Dépense inexistante
        _, head = alice.request("depense-edit&id=99999", status=303)
        assert "Location: index.php?page=depenses" in head
        body, _ = alice.request("depenses")
        assert "Dépense introuvable" in body

        # 10. Suppression sécurisée (POST obligatoire, GET interdit)
        alice.request("depense-delete", status=405)

        # 11. Administrateur peut voir et modifier la dépense d'Alice
        admin_body, _ = admin.request("depenses")
        assert "Achat Engrais Biologique" in admin_body
        assert "alice_farmer" in admin_body

        # Admin modifie la dépense d'Alice
        admin.post("depense-edit&id=" + alice_expense_id, token_page="depense-edit&id=" + alice_expense_id,
                   action="update", id=alice_expense_id, date_depense="2026-11-24", categorie_id="1",
                   montant="200.00", description="Gazole validé par Admin", status=303)
        body, _ = admin.request("depenses")
        assert "Dépense modifiée avec succès" in body
        assert "Gazole validé par Admin" in body

        # 12. Alice supprime sa dépense (POST)
        alice.post("depense-delete", token_page="depenses", id=alice_expense_id, status=303)
        body, _ = alice.request("depenses")
        assert "Dépense supprimée avec succès" in body
        assert "Gazole validé par Admin" not in body

        print("TOUS LES TESTS DU MODULE DÉPENSES SONT PASSÉS AVEC SUCCÈS (CRUD, Sécurité, Rôles, CSRF, Validations).")


if __name__ == "__main__":
    run_tests()
