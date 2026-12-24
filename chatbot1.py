import psycopg2
from flask import Flask, request, jsonify
from flask_cors import CORS
from datetime import datetime

app = Flask(__name__)
CORS(app)

# Connexion PostgreSQL - CORRIGÉ
def get_connection():
    return psycopg2.connect(
        dbname="edu_scheduler_db",
        user="imdcreed",        # ← CORRIGÉ
        password = open("/etc/edu-scheduler.pass").read().strip(),    # ← CORRIGÉ
        host="localhost",
        port="5432"
    )

# Mappage des intentions -> SQL adapté à votre schéma - CORRIGÉ
def map_message_to_sql(message: str):
    msg = message.lower().strip()
    
    print(f"🔍 Analyse du message: '{message}'")  # Debug

    # AIDE - Doit être vérifié en premier
    if any(word in msg for word in ["aide", "help", "que peux-tu", "quoi demander", "commandes"]):
        print("✅ Intention détectée: AIDE")
        return "HELP"

    # Enseignants
    if any(word in msg for word in ["enseignant", "professeur", "prof", "teacher"]):
        print("✅ Intention détectée: ENSEIGNANTS")
        if any(word in msg for word in ["spécialité", "specialite", "specialty"]):
            return """
                SELECT first_name, last_name, email, specialty, phone
                FROM teachers
                WHERE specialty IS NOT NULL
                ORDER BY specialty, last_name
                LIMIT 15;
            """
        return """
            SELECT first_name, last_name, email, specialty, phone
            FROM teachers
            ORDER BY last_name, first_name
            LIMIT 15;
        """

    # Matières/Subjects
    if any(word in msg for word in ["matière", "matiere", "cours", "subject"]):
        print("✅ Intention détectée: MATIERES")
        if any(word in msg for word in ["coefficient", "coef"]):
            return """
                SELECT name, code, specialite, annee, coefficient, charge_horaire_s1, charge_horaire_s2
                FROM subjects
                ORDER BY coefficient DESC
                LIMIT 10;
            """
        return """
            SELECT name, code, specialite, annee, coefficient
            FROM subjects
            ORDER BY name
            LIMIT 10;
        """

    # Salles/Rooms
    if any(word in msg for word in ["salle", "room", "local"]):
        print("✅ Intention détectée: SALLES")
        if any(word in msg for word in ["capacité", "capacity"]):
            return """
                SELECT name, capacity, room_type, specialty
                FROM rooms
                ORDER BY capacity DESC
                LIMIT 10;
            """
        if "tp" in msg:
            return """
                SELECT name, capacity, room_type
                FROM rooms
                WHERE room_type = 'TP'
                ORDER BY name
                LIMIT 10;
            """
        return """
            SELECT name, capacity, room_type, specialty
            FROM rooms
            ORDER BY name
            LIMIT 10;
        """

    # Groupes
    if any(word in msg for word in ["groupe", "group", "classe"]):
        print("✅ Intention détectée: GROUPES")
        return """
            SELECT name, year, specialty, details
            FROM groups
            ORDER BY name
            LIMIT 10;
        """

    # Emploi du temps/Schedule
    if any(word in msg for word in ["emploi du temps", "emploi", "horaire", "schedule", "edt"]):
        print("✅ Intention détectée: EMPLOI DU TEMPS")
        if any(word in msg for word in ["aujourd'hui", "today"]):
            return """
                SELECT s.schedule_id, sub.name AS subject, r.name AS room,
                       g.name AS group_name, s.start_time, s.end_time,
                       t.first_name, t.last_name
                FROM schedules s
                LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
                LEFT JOIN rooms r ON s.room_id = r.room_id
                LEFT JOIN groups g ON s.group_id = g.group_id
                LEFT JOIN teachers t ON s.teacher_id = t.teacher_id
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

    # Affectations enseignants-salles
    if any(word in msg for word in ["affectation", "assignment", "permutation"]):
        print("✅ Intention détectée: AFFECTATIONS")
        return """
            SELECT tra.id, t.first_name, t.last_name, r.name as room_name,
                   tra.day_of_week, tra.start_time, tra.end_time
            FROM teacher_room_assignments tra
            JOIN teachers t ON tra.teacher_id = t.teacher_id
            JOIN rooms r ON tra.room_id = r.room_id
            ORDER BY tra.day_of_week, tra.start_time
            LIMIT 10;
        """

    # Formations
    if any(word in msg for word in ["formation", "training"]):
        print("✅ Intention détectée: FORMATIONS")
        return """
            SELECT f.title, f.description, f.duration, l.name AS level,
                   f.max_students, f.start_date, f.end_date
            FROM formations f
            LEFT JOIN levels l ON f.level_id = l.id
            ORDER BY f.start_date DESC
            LIMIT 10;
        """

    # Événements
    if any(word in msg for word in ["événement", "evenement", "event"]):
        print("✅ Intention détectée: EVENEMENTS")
        return """
            SELECT title, description, event_date, location
            FROM events
            WHERE event_date >= CURRENT_DATE
            ORDER BY event_date
            LIMIT 10;
        """

    # Niveaux
    if any(word in msg for word in ["niveau", "level"]):
        print("✅ Intention détectée: NIVEAUX")
        return """
            SELECT name, description, required_level
            FROM levels
            ORDER BY required_level;
        """

    # Utilisateurs
    if any(word in msg for word in ["utilisateur", "user", "étudiant", "student"]):
        print("✅ Intention détectée: UTILISATEURS")
        return """
            SELECT username, full_name, email, role, current_year, field, specialty
            FROM users
            ORDER BY role, username
            LIMIT 10;
        """

    # Recherche générale
    if any(word in msg for word in ["combien", "nombre", "count"]):
        print("✅ Intention détectée: STATISTIQUES")
        if "enseignant" in msg:
            return "SELECT COUNT(*) as total_enseignants FROM teachers;"
        if "salle" in msg:
            return "SELECT COUNT(*) as total_salles FROM rooms;"
        if any(word in msg for word in ["étudiant", "student"]):
            return "SELECT COUNT(*) as total_etudiants FROM users WHERE role = 'student';"
        if "groupe" in msg:
            return "SELECT COUNT(*) as total_groupes FROM groups;"

    print("❌ Aucune intention reconnue")
    return None

def format_response(results, query_type):
    """Formate la réponse de manière plus lisible"""
    if query_type == "HELP":
        help_text = """
🤖 **Je peux vous aider à trouver des informations sur :**

👨‍🏫 **Enseignants** - "liste des enseignants", "professeurs par spécialité"
📚 **Matières** - "liste des cours", "matières avec coefficients"
🏫 **Salles** - "salles disponibles", "salles de TP", "salles par capacité"
👥 **Groupes** - "liste des groupes", "classes par année"
📅 **Emploi du temps** - "emploi du temps", "cours aujourd'hui"
📋 **Affectations** - "affectations salles-professeurs"
🎓 **Formations** - "formations disponibles"
📢 **Événements** - "événements à venir"
📊 **Statistiques** - "combien d'enseignants", "nombre de salles"

*Posez-moi une question en français !*
        """
        return help_text.strip()

    if not results:
        return "Aucun résultat trouvé."

    response_lines = []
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
                line += f"**{key}**: {value} | "
        response_lines.append(line.rstrip(" | "))

    return "\n".join(response_lines)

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
            "response": "❌ Désolé, je n'ai pas compris votre demande. Tapez 'aide' pour voir ce que je peux faire.",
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
        print(f"📊 Exécution SQL: {sql_query[:100]}...")  # Debug
        cur.execute(sql_query)

        # Pour les requêtes COUNT
        if "COUNT(*)" in sql_query:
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
            else:
                response = f"📊 **Total :** {count}"

            return jsonify({
                "question": message,
                "response": response,
                "sql_query": sql_query.strip()
            })

        # Pour les autres requêtes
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
            "sql_query": sql_query.strip()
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
        conn.close()
        return jsonify({"status": "✅ Connecté à la base de données", "timestamp": datetime.now().isoformat()})
    except Exception as e:
        return jsonify({"status": "❌ Erreur de connexion", "error": str(e)}), 500

if __name__ == "__main__":
    print("🤖 Chatbot API démarré...")
    print("📊 Base de données: edu_scheduler_db")
    print("👤 Utilisateur: imdcreed")
    print("🌐 API disponible sur: http://localhost:5000")
    print("🔍 Testez avec: curl -X POST http://localhost:5000/chat -H 'Content-Type: application/json' -d '{\"message\":\"aide\"}'")
    app.run(host="0.0.0.0", port=5000, debug=True)
