# chatbot_enhanced.py
import psycopg2
from flask import Flask, request, jsonify
from flask_cors import CORS
from datetime import datetime, timedelta
import json

app = Flask(__name__)
CORS(app)

# Connexion PostgreSQL
def get_connection():
    return psycopg2.connect(
        dbname="edu_scheduler_db",
        user="imdcreed",
        password = open("/etc/edu-scheduler.pass").read().strip(),
        host="localhost",
        port="5432"
    )

# Mappage des intentions -> SQL avec fonctions avancées
def map_message_to_sql(message: str):
    msg = message.lower().strip()
    print(f"🔍 Analyse du message: '{message}'")

    # === AIDE ===
    if any(word in msg for word in ["aide", "help", "que peux-tu", "commandes"]):
        print("✅ Intention détectée: AIDE")
        return "HELP"

    # === STATISTIQUES AVANCÉES (GROUP BY, AGGRÉGATS) ===
    if any(word in msg for word in ["statistique", "moyenne", "total", "maximum", "minimum", "agrégat"]):
        print("✅ Intention détectée: STATISTIQUES AVANCÉES")
        
        if "charge horaire" in msg or "heures" in msg:
            return """
                SELECT 
                    specialty AS spécialité,
                    COUNT(*) AS nombre_matieres,
                    AVG(coefficient) AS coefficient_moyen,
                    SUM(charge_horaire_s1 + charge_horaire_s2) AS total_heures,
                    MAX(charge_horaire_s1) AS max_heures_s1,
                    MIN(charge_horaire_s2) AS min_heures_s2
                FROM subjects 
                WHERE charge_horaire_s1 IS NOT NULL 
                GROUP BY specialty 
                HAVING COUNT(*) > 1
                ORDER BY total_heures DESC;
            """
        
        if "salle" in msg and "utilisation" in msg:
            return """
                SELECT 
                    r.name AS salle,
                    r.capacity AS capacité,
                    r.room_type AS type_salle,
                    COUNT(s.schedule_id) AS nombre_cours,
                    AVG(r.capacity) AS capacité_moyenne
                FROM rooms r
                LEFT JOIN schedules s ON r.room_id = s.room_id
                GROUP BY r.room_id, r.name, r.capacity, r.room_type
                HAVING COUNT(s.schedule_id) > 0
                ORDER BY nombre_cours DESC;
            """
        
        if "enseignant" in msg and "charge" in msg:
            return """
                SELECT 
                    t.first_name || ' ' || t.last_name AS enseignant,
                    t.specialty AS spécialité,
                    COUNT(s.schedule_id) AS nombre_cours,
                    SUM(EXTRACT(HOUR FROM (s.end_time - s.start_time))) AS total_heures
                FROM teachers t
                LEFT JOIN schedules s ON t.teacher_id = s.teacher_id
                WHERE s.start_time IS NOT NULL
                GROUP BY t.teacher_id, t.first_name, t.last_name, t.specialty
                HAVING COUNT(s.schedule_id) > 0
                ORDER BY total_heures DESC;
            """

    # === SOUS-REQUÊTES (SUBQUERIES) ===
    if any(word in msg for word in ["sous-requête", "subquery", "le plus", "le moins", "supérieur à"]):
        print("✅ Intention détectée: SOUS-REQUÊTES")
        
        if "salles les plus utilisées" in msg:
            return """
                SELECT r.name, r.capacity, r.room_type,
                       (SELECT COUNT(*) 
                        FROM schedules s2 
                        WHERE s2.room_id = r.room_id) AS nombre_cours
                FROM rooms r
                WHERE (SELECT COUNT(*) 
                       FROM schedules s3 
                       WHERE s3.room_id = r.room_id) > 0
                ORDER BY nombre_cours DESC
                LIMIT 10;
            """
        
        if "enseignants avec plus de cours" in msg:
            return """
                SELECT t.first_name, t.last_name, t.specialty,
                       (SELECT COUNT(*) 
                        FROM schedules s 
                        WHERE s.teacher_id = t.teacher_id) AS nombre_cours
                FROM teachers t
                WHERE EXISTS (
                    SELECT 1 
                    FROM schedules s2 
                    WHERE s2.teacher_id = t.teacher_id
                )
                ORDER BY nombre_cours DESC
                LIMIT 10;
            """

    # === JOINTURES AVANCÉES (OUTER JOINS) ===
    if any(word in msg for word in ["sans cours", "non utilisé", "disponible", "vide"]):
        print("✅ Intention détectée: JOINTURES AVANCÉES")
        
        if "salles sans cours" in msg:
            return """
                SELECT r.name, r.capacity, r.room_type
                FROM rooms r
                LEFT JOIN schedules s ON r.room_id = s.room_id
                WHERE s.room_id IS NULL
                ORDER BY r.capacity DESC;
            """
        
        if "enseignants sans cours" in msg:
            return """
                SELECT t.first_name, t.last_name, t.specialty
                FROM teachers t
                LEFT JOIN schedules s ON t.teacher_id = s.teacher_id
                WHERE s.teacher_id IS NULL
                ORDER BY t.last_name;
            """

    # === LOGIQUE CONDITIONNELLE (CASE) ===
    if any(word in msg for word in ["catégorie", "niveau", "classification", "priorité"]):
        print("✅ Intention détectée: LOGIQUE CONDITIONNELLE")
        
        if "niveau de charge" in msg:
            return """
                SELECT 
                    name AS matière,
                    coefficient,
                    charge_horaire_s1 + charge_horaire_s2 AS total_heures,
                    CASE 
                        WHEN (charge_horaire_s1 + charge_horaire_s2) > 60 THEN 'Élevée'
                        WHEN (charge_horaire_s1 + charge_horaire_s2) > 30 THEN 'Moyenne'
                        ELSE 'Faible'
                    END AS niveau_charge,
                    CASE 
                        WHEN coefficient >= 4 THEN 'Prioritaire'
                        WHEN coefficient >= 2 THEN 'Standard'
                        ELSE 'Secondaire'
                    END AS priorité
                FROM subjects
                WHERE charge_horaire_s1 IS NOT NULL 
                ORDER BY total_heures DESC;
            """
        
        if "type de salle" in msg:
            return """
                SELECT 
                    name AS salle,
                    capacity AS capacité,
                    CASE 
                        WHEN capacity > 100 THEN 'Amphithéâtre'
                        WHEN capacity > 50 THEN 'Grande salle'
                        WHEN capacity > 20 THEN 'Salle standard'
                        ELSE 'Petite salle'
                    END AS type_salle,
                    CASE 
                        WHEN room_type = 'TP' THEN 'Travaux pratiques'
                        WHEN room_type = 'TD' THEN 'Travaux dirigés'
                        WHEN room_type = 'COURS' THEN 'Cours magistral'
                        ELSE 'Autre'
                    END AS description_type
                FROM rooms
                ORDER BY capacity DESC;
            """

    # === VUES ET MÉTADONNÉES ===
    if any(word in msg for word in ["vue", "view", "métadonnée", "metadata", "schéma"]):
        print("✅ Intention détectée: MÉTADONNÉES")
        
        if "liste des tables" in msg:
            return """
                SELECT table_name, table_type 
                FROM information_schema.tables 
                WHERE table_schema = 'public'
                ORDER BY table_name;
            """
        
        if "colonnes" in msg and "schedules" in msg:
            return """
                SELECT column_name, data_type, is_nullable
                FROM information_schema.columns
                WHERE table_name = 'schedules'
                ORDER BY ordinal_position;
            """

    # === REQUÊTES COMPLEXES MULTI-JOINTURES ===
    if any(word in msg for word in ["emploi du temps détaillé", "planning complet", "agenda"]):
        print("✅ Intention détectée: REQUÊTES COMPLEXES")
        return """
            SELECT 
                s.schedule_id,
                TO_CHAR(s.start_time, 'DD/MM/YYYY HH24:MI') AS début,
                TO_CHAR(s.end_time, 'DD/MM/YYYY HH24:MI') AS fin,
                sub.name AS matière,
                t.first_name || ' ' || t.last_name AS enseignant,
                r.name AS salle,
                g.name AS groupe,
                CASE 
                    WHEN EXTRACT(HOUR FROM (s.end_time - s.start_time)) > 2 THEN 'Long'
                    WHEN EXTRACT(HOUR FROM (s.end_time - s.start_time)) > 1 THEN 'Moyen'
                    ELSE 'Court'
                END AS durée_type
            FROM schedules s
            LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
            LEFT JOIN teachers t ON s.teacher_id = t.teacher_id
            LEFT JOIN rooms r ON s.room_id = r.room_id
            LEFT JOIN groups g ON s.group_id = g.group_id
            WHERE s.start_time >= CURRENT_DATE
            ORDER BY s.start_time, r.name
            LIMIT 20;
        """

    # === ENSEIGNANTS (EXISTANT - AMÉLIORÉ) ===
    if any(word in msg for word in ["enseignant", "professeur", "prof", "teacher"]):
        print("✅ Intention détectée: ENSEIGNANTS")
        
        if "spécialité" in msg:
            return """
                SELECT specialty AS spécialité,
                       COUNT(*) AS nombre_enseignants,
                       STRING_AGG(first_name || ' ' || last_name, ', ') AS enseignants
                FROM teachers
                WHERE specialty IS NOT NULL
                GROUP BY specialty
                ORDER BY nombre_enseignants DESC;
            """
        
        return """
            SELECT first_name, last_name, email, specialty, phone,
                   (SELECT COUNT(*) 
                    FROM schedules s 
                    WHERE s.teacher_id = t.teacher_id) AS nombre_cours
            FROM teachers t
            ORDER BY nombre_cours DESC NULLS LAST, last_name
            LIMIT 15;
        """

    # === MATIÈRES (EXISTANT - AMÉLIORÉ) ===
    if any(word in msg for word in ["matière", "matiere", "cours", "subject"]):
        print("✅ Intention détectée: MATIERES")
        
        if "coefficient" in msg:
            return """
                SELECT name, code, specialite, coefficient,
                       charge_horaire_s1 + charge_horaire_s2 AS total_heures,
                       CASE 
                           WHEN coefficient >= 4 THEN '★★★'
                           WHEN coefficient >= 2 THEN '★★'
                           ELSE '★'
                       END AS importance
                FROM subjects
                ORDER BY coefficient DESC, total_heures DESC
                LIMIT 10;
            """
        
        return """
            SELECT name, code, specialite, annee, coefficient,
                   charge_horaire_s1, charge_horaire_s2
            FROM subjects
            ORDER BY name
            LIMIT 10;
        """

    # === SALLES (EXISTANT - AMÉLIORÉ) ===
    if any(word in msg for word in ["salle", "room", "local"]):
        print("✅ Intention détectée: SALLES")
        
        if "capacité" in msg:
            return """
                SELECT name, capacity, room_type, specialty,
                       CASE 
                           WHEN capacity > 100 THEN 'Très grande'
                           WHEN capacity > 50 THEN 'Grande'
                           WHEN capacity > 20 THEN 'Moyenne'
                           ELSE 'Petite'
                       END AS taille,
                       (SELECT COUNT(*) 
                        FROM schedules s 
                        WHERE s.room_id = r.room_id) AS utilisation
                FROM rooms r
                ORDER BY capacity DESC
                LIMIT 10;
            """
        
        return """
            SELECT name, capacity, room_type, specialty
            FROM rooms
            ORDER BY name
            LIMIT 10;
        """

    # === EMPLOI DU TEMPS (EXISTANT - AMÉLIORÉ) ===
    if any(word in msg for word in ["emploi du temps", "emploi", "horaire", "schedule", "edt"]):
        print("✅ Intention détectée: EMPLOI DU TEMPS")
        
        if "aujourd'hui" in msg:
            return """
                SELECT 
                    TO_CHAR(s.start_time, 'HH24:MI') AS début,
                    TO_CHAR(s.end_time, 'HH24:MI') AS fin,
                    sub.name AS matière,
                    t.first_name || ' ' || t.last_name AS enseignant,
                    r.name AS salle,
                    g.name AS groupe,
                    EXTRACT(HOUR FROM (s.end_time - s.start_time)) AS durée_heures
                FROM schedules s
                LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
                LEFT JOIN teachers t ON s.teacher_id = t.teacher_id
                LEFT JOIN rooms r ON s.room_id = r.room_id
                LEFT JOIN groups g ON s.group_id = g.group_id
                WHERE DATE(s.start_time) = CURRENT_DATE
                ORDER BY s.start_time
                LIMIT 10;
            """
        
        return """
            SELECT s.schedule_id, sub.name AS subject, r.name AS room,
                   g.name AS group_name, s.start_time, s.end_time,
                   t.first_name, t.last_name
            FROM schedules s
            LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
            LEFT JOIN rooms r ON s.room_id = r.room_id
            LEFT JOIN groups g ON s.group_id = g.group_id
            LEFT JOIN teachers t ON s.teacher_id = t.teacher_id
            ORDER BY s.start_time
            LIMIT 10;
        """

    # === STATISTIQUES SIMPLES (EXISTANT) ===
    if any(word in msg for word in ["combien", "nombre", "count", "total"]):
        print("✅ Intention détectée: STATISTIQUES")
        if "enseignant" in msg:
            return "SELECT COUNT(*) as total_enseignants FROM teachers;"
        if "salle" in msg:
            return "SELECT COUNT(*) as total_salles FROM rooms;"
        if any(word in msg for word in ["étudiant", "student"]):
            return "SELECT COUNT(*) as total_etudiants FROM users WHERE role = 'student';"
        if "groupe" in msg:
            return "SELECT COUNT(*) as total_groupes FROM groups;"
        if "cours" in msg:
            return "SELECT COUNT(*) as total_cours FROM schedules WHERE start_time >= CURRENT_DATE;"

    print("❌ Aucune intention reconnue")
    return None

def format_response(results, query_type):
    """Formate la réponse de manière plus lisible"""
    if query_type == "HELP":
        help_text = """
🤖 **Je peux vous aider avec des requêtes SQL avancées :**

📊 **STATISTIQUES AVANCÉES**
• "Statistiques des charges horaires par spécialité"
• "Utilisation des salles avec agrégats"
• "Charge des enseignants avec GROUP BY"

🔍 **SOUS-REQUÊTES**  
• "Salles les plus utilisées avec sous-requêtes"
• "Enseignants avec le plus de cours"

📈 **JOINTURES AVANCÉES**
• "Salles sans cours (LEFT JOIN)"
• "Enseignants sans affectation"

🎯 **LOGIQUE CONDITIONNELLE**
• "Niveau de charge des matières (CASE)"
• "Classification des salles par capacité"

📋 **VUES ET MÉTADONNÉES**
• "Liste des tables du schéma"
• "Structure de la table schedules"

👨‍🏫 **ENSEIGNANTS AVANCÉS**
• "Enseignants par spécialité avec regroupement"
• "Nombre de cours par enseignant"

📚 **MATIÈRES ENRICHIES**
• "Matières avec coefficients et priorités"
• "Charge horaire totale par matière"

🏫 **SALLES INTELLIGENTES**
• "Salles classées par capacité et utilisation"
• "Statistiques d'utilisation des salles"

📅 **EMPLOIS DU TEMPS DÉTAILLÉS**
• "Planning complet avec calcul de durée"
• "Cours d'aujourd'hui avec détails"

*Posez-moi une question en français !*
        """
        return help_text.strip()

    if not results:
        return "Aucun résultat trouvé."

    # Formatage spécial pour les résultats complexes
    if isinstance(results, list) and len(results) > 0:
        response_lines = []
        
        # En-tête avec le nombre de résultats
        response_lines.append(f"📊 **{len(results)} résultat(s) trouvé(s)**\n")
        
        for row in results:
            line = ""
            for key, value in row.items():
                if value is not None:
                    # Formatage des dates et heures
                    if isinstance(value, datetime):
                        if "time" in key.lower():
                            value = value.strftime('%H:%M')
                        else:
                            value = value.strftime('%d/%m/%Y %H:%M')
                    # Formatage des nombres décimaux
                    elif isinstance(value, float):
                        value = f"{value:.2f}"
                    
                    line += f"**{key}**: {value} | "
            response_lines.append(line.rstrip(" | "))
        
        return "\n".join(response_lines)
    
    return str(results)

@app.route("/chat", methods=["POST"])
def chat():
    data = request.get_json()
    message = data.get("message", "").strip()

    print(f"📨 Message reçu: '{message}'")

    if not message:
        return jsonify({
            "response": "❌ Veuillez poser une question.",
            "sql_query": None
        })

    sql_query = map_message_to_sql(message)

    if not sql_query:
        return jsonify({
            "question": message,
            "response": "❌ Désolé, je n'ai pas compris votre demande. Tapez 'aide' pour voir les fonctionnalités avancées.",
            "sql_query": None
        })

    if sql_query == "HELP":
        return jsonify({
            "question": message,
            "response": format_response([], "HELP"),
            "sql_query": None
        })

    try:
        conn = get_connection()
        cur = conn.cursor()
        print(f"📊 Exécution SQL: {sql_query[:200]}...")  # Debug
        
        cur.execute(sql_query)

        # Pour les requêtes COUNT simples
        if "COUNT(*)" in sql_query and "FROM" in sql_query and "GROUP BY" not in sql_query:
            result = cur.fetchone()
            count = result[0] if result else 0
            cur.close()
            conn.close()

            # Déterminer le type de compte
            if "enseignant" in message.lower():
                response = f"👨‍🏫 **Nombre total d'enseignants :** {count}"
            elif "salle" in message.lower():
                response = f"🏫 **Nombre total de salles :** {count}"
            elif any(word in message.lower() for word in ["étudiant", "student"]):
                response = f"👥 **Nombre total d'étudiants :** {count}"
            elif "groupe" in message.lower():
                response = f"📚 **Nombre total de groupes :** {count}"
            elif "cours" in message.lower():
                response = f"📅 **Nombre total de cours à venir :** {count}"
            else:
                response = f"📊 **Total :** {count}"

            return jsonify({
                "question": message,
                "response": response,
                "sql_query": sql_query.strip()
            })

        # Pour toutes les autres requêtes
        rows = cur.fetchall()
        colnames = [desc[0] for desc in cur.description]
        cur.close()
        conn.close()

        results = [dict(zip(colnames, row)) for row in rows]
        print(f"📄 Résultats trouvés: {len(results)} lignes")  # Debug

        formatted_response = format_response(results, "DATA")

        return jsonify({
            "question": message,
            "response": formatted_response,
            "sql_query": sql_query.strip(),
            "results_count": len(results)
        })

    except Exception as e:
        print(f"❌ Erreur: {str(e)}")  # Debug
        return jsonify({
            "question": message,
            "error": f"❌ Erreur de base de données: {str(e)}",
            "sql_query": sql_query.strip()
        })

@app.route("/health", methods=["GET"])
def health_check():
    """Endpoint pour vérifier que l'API fonctionne"""
    try:
        conn = get_connection()
        cur = conn.cursor()
        # Test des fonctions avancées
        cur.execute("SELECT version(), current_database(), current_user")
        db_info = cur.fetchone()
        cur.close()
        conn.close()
        
        return jsonify({
            "status": "✅ Connecté à la base de données",
            "database": db_info[1],
            "user": db_info[2],
            "mysql_version": db_info[0],
            "timestamp": datetime.now().isoformat()
        })
    except Exception as e:
        return jsonify({"status": "❌ Erreur de connexion", "error": str(e)}), 500

@app.route("/schema", methods=["GET"])
def get_schema_info():
    """Endpoint pour obtenir des informations sur le schéma"""
    try:
        conn = get_connection()
        cur = conn.cursor()
        
        # Récupérer la liste des tables
        cur.execute("""
            SELECT table_name, table_type 
            FROM information_schema.tables 
            WHERE table_schema = 'public'
            ORDER BY table_name
        """)
        tables = cur.fetchall()
        
        schema_info = {}
        for table in tables:
            table_name = table[0]
            cur.execute(f"""
                SELECT column_name, data_type, is_nullable
                FROM information_schema.columns
                WHERE table_name = '{table_name}'
                ORDER BY ordinal_position
            """)
            columns = cur.fetchall()
            schema_info[table_name] = columns
        
        cur.close()
        conn.close()
        
        return jsonify({
            "schema": schema_info,
            "total_tables": len(tables)
        })
        
    except Exception as e:
        return jsonify({"error": str(e)}), 500

if __name__ == "__main__":
    print("🤖 Chatbot API AVANCÉ démarré...")
    print("📊 Base de données: edu_scheduler_db")
    print("👤 Utilisateur: imdcreed")
    print("🚀 Fonctionnalités: GROUP BY, Sous-requêtes, Jointures, CASE, Agrégats")
    print("🌐 API disponible sur: http://localhost:5000")
    print("🔍 Testez avec: curl -X POST http://localhost:5000/chat -H 'Content-Type: application/json' -d '{\"message\":\"aide\"}'")
    app.run(host="0.0.0.0", port=5000, debug=True)
