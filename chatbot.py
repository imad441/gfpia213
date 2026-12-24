import psycopg2
from flask import Flask, request, jsonify
from flask_cors import CORS
app = Flask(__name__)
CORS(app)

# Connexion PostgreSQL
def get_connection():
    return psycopg2.connect(
        dbname="edu_scheduler_db",
        user="imdcreed",      # adapte si besoin
        password = open("/etc/edu-scheduler.pass").read().strip(),  # adapte si besoin
        host="localhost",
        port="5432"
    )

# Mappage des intentions -> SQL
def map_message_to_sql(message: str):
    msg = message.lower()

    if "enseignant" in msg or "professeur" in msg:
        return """
            SELECT first_name, last_name, email, specialty
            FROM teachers
            ORDER BY last_name ASC
            LIMIT 10;
        """

    if "matiere" in msg or "cours" in msg or "subject" in msg:
        return """
            SELECT name, code, specialite, coefficient
            FROM subjects
            ORDER BY name ASC
            LIMIT 10;
        """

    if "salle" in msg or "room" in msg:
        return """
            SELECT name, capacity, room_type, specialty
            FROM rooms
            ORDER BY name ASC;
        """

    if "groupe" in msg:
        return """
            SELECT name, year, specialty
            FROM groups
            ORDER BY name ASC;
        """

    if "emploi du temps" in msg or "schedule" in msg:
        return """
            SELECT s.schedule_id, sub.name AS subject, r.name AS room,
                   g.name AS group_name, s.start_time, s.end_time
            FROM schedules s
            LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
            LEFT JOIN rooms r ON s.room_id = r.room_id
            LEFT JOIN groups g ON s.group_id = g.group_id
            ORDER BY s.start_time
            LIMIT 10;
        """

    if "formation" in msg:
        return """
            SELECT f.title, f.description, f.duration, l.name AS level
            FROM formations f
            LEFT JOIN levels l ON f.level_id = l.id
            ORDER BY f.created_at DESC
            LIMIT 10;
        """

    if "evenement" in msg or "event" in msg:
        return """
            SELECT title, description, event_date, location
            FROM events
            ORDER BY event_date DESC
            LIMIT 10;
        """

    # par défaut → pas reconnu
    return None


@app.route("/chat", methods=["POST"])
def chat():
    data = request.get_json()
    message = data.get("message", "")

    sql_query = map_message_to_sql(message)

    if not sql_query:
        return jsonify({
            "question": message,
            "response": "❌ Désolé, je n'ai pas compris la requête.",
            "sql_query": None
        })

    try:
        conn = get_connection()
        cur = conn.cursor()
        cur.execute(sql_query)
        rows = cur.fetchall()
        colnames = [desc[0] for desc in cur.description]
        cur.close()
        conn.close()

        results = [dict(zip(colnames, row)) for row in rows]

        return jsonify({
            "question": message,
            "response": results,
            "sql_query": sql_query.strip()
        })

    except Exception as e:
        return jsonify({
            "question": message,
            "error": str(e),
            "sql_query": sql_query.strip()
        })


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, debug=True)

