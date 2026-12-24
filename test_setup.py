# test_setup.py

import psycopg2
from psycopg2 import sql
import langchain

def test_postgres():
    try:
        # ⚠️ adapte ces infos à ta config PostgreSQL
        conn = psycopg2.connect(
            dbname="edu_scheduler_db",
            user="postgres",
            password = open("/etc/edu-scheduler.pass").read().strip(),
            host="localhost",
            port="5432"
        )
        cur = conn.cursor()
        cur.execute("SELECT version();")
        version = cur.fetchone()
        print("[✅] Connexion PostgreSQL OK :", version[0])
        cur.close()
        conn.close()
    except Exception as e:
        print("[❌] Erreur connexion PostgreSQL :", e)

def test_langchain():
    try:
        print("[✅] LangChain importé correctement !")
        print("    Version :", langchain.__version__)
    except Exception as e:
        print("[❌] Erreur LangChain :", e)

if __name__ == "__main__":
    print("=== Test de l'environnement Python ===")
    test_postgres()
    test_langchain()
