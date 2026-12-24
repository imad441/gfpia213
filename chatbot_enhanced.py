import psycopg2
from flask import Flask, request, jsonify
from flask_cors import CORS
from datetime import datetime

app = Flask(__name__)
CORS(app)

def get_connection():
    return psycopg2.connect(
        dbname="edu_scheduler_db",
        user="imdcreed",
        password = open("/etc/edu-scheduler.pass").read().strip(),
        host="localhost",
        port="5432"
    )

def map_message_to_sql(message: str):
    """Version améliorée avec toutes les commandes"""
    msg = message.lower().strip()
    
    print(f"🔍 Analyse: '{message}'")
    
    # 1. AIDE
    if any(word in msg for word in ["aide", "help", "commandes", "que peux-tu", "help"]):
        return "HELP"
    
    # 2. SALLES SANS COURS CETTE SEMAINE (free_rooms)
    if any(word in msg for word in ["salles sans cours", "salles libres", "salles disponibles", "free_rooms", "salles non utilisées"]):
        print("✅ Commande: free_rooms")
        return """
            SELECT 
                r.room_id,
                r.name as salle,
                r.capacity as capacite,
                r.room_type as type_salle,
                r.specialty as specialite,
                COUNT(DISTINCT s2.schedule_id) as total_cours_passes,
                MAX(s2.end_time) as dernier_cours
            FROM rooms r
            LEFT JOIN schedules s ON s.room_id = r.room_id
                AND s.start_time >= CURRENT_DATE
                AND s.end_time <= CURRENT_DATE + INTERVAL '7 days'
            LEFT JOIN schedules s2 ON s2.room_id = r.room_id
                AND s2.end_time < CURRENT_DATE
            WHERE s.schedule_id IS NULL
            GROUP BY r.room_id, r.name, r.capacity, r.room_type, r.specialty
            ORDER BY r.name
        """
    
    # 3. CHARGE HORAIRE MATIERES (subject_priority)
    if any(word in msg for word in ["charge horaire", "priorité matières", "subject_priority", "coefficient", "niveau priorité", "classification"]):
        print("✅ Commande: subject_priority")
        return """
            SELECT 
                subject_id,
                name as matiere,
                code,
                specialite,
                annee,
                coefficient,
                charge_horaire_s1,
                charge_horaire_s2,
                (charge_horaire_s1 + COALESCE(charge_horaire_s2, 0)) as charge_totale,
                CASE
                    WHEN coefficient >= 2 AND (charge_horaire_s1 + COALESCE(charge_horaire_s2, 0)) > 30 
                        THEN 'PRIORITÉ MAXIMALE'
                    WHEN coefficient >= 2 
                        THEN 'HAUTE PRIORITÉ'
                    WHEN coefficient >= 1 
                        THEN 'MOYENNE PRIORITÉ'
                    ELSE 'BASSE PRIORITÉ'
                END as niveau_priorite,
                CASE
                    WHEN (charge_horaire_s1 + COALESCE(charge_horaire_s2, 0)) > 40 THEN 'Charge très élevée'
                    WHEN (charge_horaire_s1 + COALESCE(charge_horaire_s2, 0)) > 20 THEN 'Charge élevée'
                    WHEN (charge_horaire_s1 + COALESCE(charge_horaire_s2, 0)) > 10 THEN 'Charge modérée'
                    ELSE 'Charge légère'
                END as classification_charge
            FROM subjects
            ORDER BY 
                CASE 
                    WHEN coefficient >= 2 THEN 1
                    WHEN coefficient >= 1 THEN 2
                    ELSE 3
                END,
                (charge_horaire_s1 + COALESCE(charge_horaire_s2, 0)) DESC
        """
    
    # 4. STATISTIQUES ENSEIGNANTS (teacher_stats)
    if any(word in msg for word in ["statistiques enseignants", "stats profs", "teacher_stats", "statistiques avancées enseignants", "nombre cours enseignants"]):
        print("✅ Commande: teacher_stats")
        return """
            SELECT 
                t.teacher_id,
                t.first_name as prenom,
                t.last_name as nom,
                t.email,
                t.specialty as specialite,
                COUNT(DISTINCT ts.subject_id) as nombre_matieres,
                COALESCE(SUM(ts.cours + ts.td + ts.tp), 0) as total_heures_assignees,
                COUNT(DISTINCT s.schedule_id) as nombre_cours_planifies,
                COALESCE(SUM(
                    EXTRACT(EPOCH FROM (s.end_time - s.start_time)) / 3600
                ), 0) as heures_enseignees_reelles,
                COALESCE(t.cours, 0) as heures_cours_attribuees,
                COALESCE(t.td, 0) as heures_td_attribuees,
                COALESCE(t.tp, 0) as heures_tp_attribuees,
                STRING_AGG(DISTINCT sub.name, ', ') FILTER (WHERE sub.name IS NOT NULL) as liste_matieres,
                ROUND(
                    CASE 
                        WHEN COALESCE(SUM(ts.cours + ts.td + ts.tp), 0) > 0 
                        THEN (COUNT(DISTINCT s.schedule_id) * 100.0) / 
                             (COALESCE(SUM(ts.cours + ts.td + ts.tp), 1) / 2)
                        ELSE 0 
                    END, 2
                ) as taux_realisation_percent
            FROM teachers t
            LEFT JOIN teacher_subjects ts ON t.teacher_id = ts.teacher_id
            LEFT JOIN subjects sub ON ts.subject_id = sub.subject_id
            LEFT JOIN schedules s ON s.teacher_id = t.teacher_id
            GROUP BY t.teacher_id, t.first_name, t.last_name, t.email, t.specialty, t.cours, t.td, t.tp
            ORDER BY total_heures_assignees DESC
        """
    
    # 5. STATISTIQUES SALLES (room_stats)
    if any(word in msg for word in ["statistiques salles", "room_stats", "utilisation salles", "agrégats salles", "salles plus utilisées"]):
        print("✅ Commande: room_stats")
        return """
            SELECT 
                r.room_id,
                r.name as salle,
                r.capacity as capacite,
                r.room_type as type_salle,
                r.specialty as specialite,
                COUNT(DISTINCT s.schedule_id) as nombre_cours,
                COUNT(DISTINCT tra.id) as nombre_assignations,
                COALESCE(SUM(
                    EXTRACT(EPOCH FROM (s.end_time - s.start_time)) / 3600
                ), 0) as heures_utilisation,
                COALESCE(
                    STRING_AGG(DISTINCT t.last_name || ' ' || t.first_name, ', ') 
                    FILTER (WHERE t.last_name IS NOT NULL),
                    'Aucun'
                ) as enseignants_assignes,
                CASE 
                    WHEN COUNT(DISTINCT s.schedule_id) = 0 THEN 'Non utilisée'
                    WHEN COUNT(DISTINCT s.schedule_id) < 5 THEN 'Peu utilisée'
                    WHEN COUNT(DISTINCT s.schedule_id) < 15 THEN 'Modérément utilisée'
                    ELSE 'Très utilisée'
                END as niveau_utilisation
            FROM rooms r
            LEFT JOIN schedules s ON s.room_id = r.room_id
            LEFT JOIN teacher_room_assignments tra ON tra.room_id = r.room_id
            LEFT JOIN teachers t ON tra.teacher_id = t.teacher_id
            GROUP BY r.room_id, r.name, r.capacity, r.room_type, r.specialty
            ORDER BY heures_utilisation DESC
        """
    
    # 6. EMPLOI DU TEMPS AJOURD'HUI (today_schedule)
    if any(word in msg for word in ["aujourd'hui", "today", "cours aujourd'hui", "emploi aujourd'hui", "edt aujourd'hui"]):
        print("✅ Commande: today_schedule")
        return """
            SELECT 
                s.schedule_id,
                sub.name as matiere,
                r.name as salle,
                g.name as groupe,
                CONCAT(t.first_name, ' ', t.last_name) as enseignant,
                TO_CHAR(s.start_time, 'HH24:MI') as heure_debut,
                TO_CHAR(s.end_time, 'HH24:MI') as heure_fin,
                ROUND(
                    EXTRACT(EPOCH FROM (s.end_time - s.start_time)) / 3600,
                    2
                ) as duree_heures,
                EXTRACT(HOUR FROM s.start_time) as heure_num,
                CASE 
                    WHEN s.start_time < CURRENT_TIMESTAMP AND s.end_time > CURRENT_TIMESTAMP 
                    THEN 'EN COURS'
                    WHEN s.start_time > CURRENT_TIMESTAMP 
                    THEN 'À VENIR'
                    ELSE 'TERMINÉ'
                END as statut
            FROM schedules s
            LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
            LEFT JOIN rooms r ON s.room_id = r.room_id
            LEFT JOIN groups g ON s.group_id = g.group_id
            LEFT JOIN teachers t ON s.teacher_id = t.teacher_id
            WHERE DATE(s.start_time) = CURRENT_DATE
            ORDER BY s.start_time
        """
    
    # 7. PLANNING COMPLET (full_schedule)
    if any(word in msg for word in ["planning complet", "full_schedule", "tous les cours", "emploi temps complet", "tous horaires"]):
        print("✅ Commande: full_schedule")
        return """
            SELECT 
                s.schedule_id,
                sub.name as matiere,
                sub.code as code_matiere,
                r.name as salle,
                g.name as groupe,
                CONCAT(t.first_name, ' ', t.last_name) as enseignant,
                TO_CHAR(s.start_time, 'DD/MM/YYYY HH24:MI') as debut,
                TO_CHAR(s.end_time, 'DD/MM/YYYY HH24:MI') as fin,
                ROUND(
                    EXTRACT(EPOCH FROM (s.end_time - s.start_time)) / 3600,
                    2
                ) as duree_heures,
                s.year as annee_scolaire,
                s.specialty as specialite,
                EXTRACT(DOW FROM s.start_time) as jour_semaine,
                CASE EXTRACT(DOW FROM s.start_time)
                    WHEN 0 THEN 'Dimanche'
                    WHEN 1 THEN 'Lundi'
                    WHEN 2 THEN 'Mardi'
                    WHEN 3 THEN 'Mercredi'
                    WHEN 4 THEN 'Jeudi'
                    WHEN 5 THEN 'Vendredi'
                    WHEN 6 THEN 'Samedi'
                END as jour_nom
            FROM schedules s
            LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
            LEFT JOIN rooms r ON s.room_id = r.room_id
            LEFT JOIN groups g ON s.group_id = g.group_id
            LEFT JOIN teachers t ON s.teacher_id = t.teacher_id
            WHERE s.start_time IS NOT NULL
            ORDER BY s.start_time
            LIMIT 20
        """
    
    # 8. SALLES PLUS UTILISÉES (most_used_rooms)
    if any(word in msg for word in ["salles plus utilisées", "most_used_rooms", "top salles", "salles fréquentes", "sous-requêtes salles"]):
        print("✅ Commande: most_used_rooms")
        return """
            SELECT 
                r.name as salle,
                r.capacity as capacite,
                r.room_type as type_salle,
                COUNT(s.schedule_id) as nombre_utilisations,
                COALESCE(SUM(
                    EXTRACT(EPOCH FROM (s.end_time - s.start_time)) / 3600
                ), 0) as total_heures,
                ROUND(
                    COUNT(s.schedule_id) * 100.0 / NULLIF((
                        SELECT COUNT(*) FROM schedules 
                        WHERE start_time >= CURRENT_DATE - INTERVAL '30 days'
                    ), 0), 2
                ) as pourcentage_utilisation_30j
            FROM rooms r
            LEFT JOIN schedules s ON s.room_id = r.room_id
                AND s.start_time >= CURRENT_DATE - INTERVAL '30 days'
            GROUP BY r.room_id, r.name, r.capacity, r.room_type
            HAVING COUNT(s.schedule_id) > 0
            ORDER BY total_heures DESC
            LIMIT 10
        """
    
    # 9. CHARGE ENSEIGNANTS PAR SPÉCIALITÉ (teacher_load_by_specialty)
    if any(word in msg for word in ["charge enseignants", "teacher_load", "charge par spécialité", "heures par spécialité"]):
        print("✅ Commande: teacher_load_by_specialty")
        return """
            SELECT 
                t.specialty as specialite,
                COUNT(DISTINCT t.teacher_id) as nombre_enseignants,
                COUNT(DISTINCT ts.subject_id) as total_matieres,
                SUM(ts.cours + ts.td + ts.tp) as total_heures,
                ROUND(AVG(ts.cours + ts.td + ts.tp), 2) as moyenne_heures_par_enseignant,
                COUNT(DISTINCT s.schedule_id) as total_cours_planifies,
                ROUND(
                    COUNT(DISTINCT s.schedule_id) * 100.0 / 
                    NULLIF(SUM(ts.cours + ts.td + ts.tp) / 2, 0),
                    2
                ) as taux_realisation_moyen
            FROM teachers t
            LEFT JOIN teacher_subjects ts ON t.teacher_id = ts.teacher_id
            LEFT JOIN schedules s ON s.teacher_id = t.teacher_id
            WHERE t.specialty IS NOT NULL AND t.specialty != ''
            GROUP BY t.specialty
            ORDER BY total_heures DESC
        """
    
    # 10. CONFLITS PLANNING (schedule_conflicts)
    if any(word in msg for word in ["conflits", "schedule_conflicts", "doubles réservations", "conflits planning", "salles doubles"]):
        print("✅ Commande: schedule_conflicts")
        return """
            SELECT 
                s1.schedule_id as id_cours_1,
                s2.schedule_id as id_cours_2,
                r.name as salle,
                TO_CHAR(s1.start_time, 'DD/MM HH24:MI') as debut_1,
                TO_CHAR(s1.end_time, 'DD/MM HH24:MI') as fin_1,
                TO_CHAR(s2.start_time, 'DD/MM HH24:MI') as debut_2,
                TO_CHAR(s2.end_time, 'DD/MM HH24:MI') as fin_2,
                sub1.name as matiere_1,
                sub2.name as matiere_2,
                CONCAT(t1.first_name, ' ', t1.last_name) as enseignant_1,
                CONCAT(t2.first_name, ' ', t2.last_name) as enseignant_2
            FROM schedules s1
            JOIN schedules s2 ON s1.room_id = s2.room_id
                AND s1.schedule_id < s2.schedule_id
                AND s1.start_time < s2.end_time
                AND s1.end_time > s2.start_time
            LEFT JOIN rooms r ON s1.room_id = r.room_id
            LEFT JOIN subjects sub1 ON s1.subject_id = sub1.subject_id
            LEFT JOIN subjects sub2 ON s2.subject_id = sub2.subject_id
            LEFT JOIN teachers t1 ON s1.teacher_id = t1.teacher_id
            LEFT JOIN teachers t2 ON s2.teacher_id = t2.teacher_id
            ORDER BY s1.start_time
            LIMIT 10
        """
    
    # 11. STATISTIQUES SYSTÈME (system_stats)
    if any(word in msg for word in ["statistiques système", "system_stats", "global stats", "nombre total", "compteurs"]):
        print("✅ Commande: system_stats")
        return """
            SELECT 
                'Utilisateurs' as categorie,
                COUNT(*) as total
            FROM users
            UNION ALL
            SELECT 
                'Enseignants' as categorie,
                COUNT(*) as total
            FROM teachers
            UNION ALL
            SELECT 
                'Matières' as categorie,
                COUNT(*) as total
            FROM subjects
            UNION ALL
            SELECT 
                'Salles' as categorie,
                COUNT(*) as total
            FROM rooms
            UNION ALL
            SELECT 
                'Groupes' as categorie,
                COUNT(*) as total
            FROM groups
            UNION ALL
            SELECT 
                'Cours planifiés' as categorie,
                COUNT(*) as total
            FROM schedules
            UNION ALL
            SELECT 
                'Assignations enseignants-matières' as categorie,
                COUNT(*) as total
            FROM teacher_subjects
            ORDER BY total DESC
        """
    
    # 12. MATIÈRES PAR SPÉCIALITÉ ANNÉE (subjects_by_specialty_year)
    if any(word in msg for word in ["matières par spécialité", "subjects_by_specialty", "matières par année", "groupement matières"]):
        print("✅ Commande: subjects_by_specialty_year")
        return """
            SELECT 
                specialite,
                annee,
                COUNT(*) as nombre_matieres,
                SUM(coefficient) as total_coefficients,
                SUM(charge_horaire_s1 + COALESCE(charge_horaire_s2, 0)) as total_heures,
                ROUND(AVG(coefficient), 2) as coefficient_moyen,
                ROUND(AVG(charge_horaire_s1 + COALESCE(charge_horaire_s2, 0)), 2) as heures_moyennes
            FROM subjects
            WHERE specialite IS NOT NULL AND annee IS NOT NULL
            GROUP BY specialite, annee
            ORDER BY specialite, annee
        """
    
    # INTENTIONS DE BASE (garder vos anciennes)
    
    # Enseignants
    if any(word in msg for word in ["enseignant", "professeur", "prof", "teacher"]):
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
    
    # Matières
    if any(word in msg for word in ["matière", "matiere", "cours", "subject"]):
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
    
    # Salles
    if any(word in msg for word in ["salle", "room", "local"]):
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
    
    print("❌ Aucune intention reconnue")
    return None

def format_help_response():
    """Message d'aide complet"""
    return """
🤖 **ASSISTANT SQL INTELLIGENT** - Commandes disponibles :

📊 **STATISTIQUES AVANCÉES** :
• "Statistiques enseignants" - Stats complètes avec nombre de cours
• "Statistiques salles" - Utilisation et agrégats des salles  
• "Statistiques système" - Compteurs globaux
• "Charge horaire matières" - Priorité et classification
• "Salles plus utilisées" - Top 10 avec sous-requêtes

📅 **PLANNING & EMPLOI DU TEMPS** :
• "Salles sans cours cette semaine" - LEFT JOIN avancé
• "Emploi du temps aujourd'hui" - Cours du jour avec durée
• "Planning complet" - Tous les cours avec détails
• "Conflits planning" - Doubles réservations de salles

👨‍🏫 **ENSEIGNANTS & MATIÈRES** :
• "Charge enseignants par spécialité" - Répartition heures
• "Matières par spécialité année" - Groupements statistiques

🏫 **SALLES & RESSOURCES** :
• "Liste des salles" - Salles par capacité/type
• "Salles de TP" - Filtrage par type

📋 **BASES DE DONNÉES** :
• "Liste des enseignants" - Fiche complète
• "Liste des matières" - Avec coefficients
• "Liste des groupes" - Groupes d'étudiants

💡 *Posez votre question en français naturel !*
    """

@app.route("/chat", methods=["POST"])
def chat():
    data = request.get_json()
    message = data.get("message", "").strip()

    if not message:
        return jsonify({"response": "❌ Veuillez poser une question."})

    sql_query = map_message_to_sql(message)

    if sql_query == "HELP":
        return jsonify({"response": format_help_response()})

    if not sql_query:
        return jsonify({
            "response": "❌ Désolé, je n'ai pas compris. Tapez 'aide' pour voir toutes les commandes."
        })

    try:
        conn = get_connection()
        cur = conn.cursor()
        print(f"📊 Exécution SQL...")
        cur.execute(sql_query)
        
        rows = cur.fetchall()
        colnames = [desc[0] for desc in cur.description]
        cur.close()
        conn.close()

        if not rows:
            return jsonify({"response": "📭 Aucun résultat trouvé."})

        # Formatage des résultats
        response_lines = []
        for row in rows:
            line = ""
            for i, value in enumerate(row):
                if value is not None:
                    # Formatage des dates
                    if isinstance(value, datetime):
                        value = value.strftime('%d/%m/%Y %H:%M')
                    line += f"**{colnames[i]}**: {value} | "
            response_lines.append(line.rstrip(" | "))

        response_text = "\n".join(response_lines)
        
        # Ajouter un résumé
        summary = f"\n\n📊 **Total: {len(rows)} résultat(s)**"
        if len(rows) >= 10:
            summary += " (limité aux premiers résultats)"
        
        return jsonify({
            "response": response_text + summary,
            "count": len(rows)
        })

    except Exception as e:
        print(f"❌ Erreur SQL: {str(e)}")
        return jsonify({
            "response": f"❌ Erreur de base de données: {str(e)}"
        })

@app.route("/health", methods=["GET"])
def health_check():
    try:
        conn = get_connection()
        conn.close()
        return jsonify({"status": "✅ Connecté à PostgreSQL", "timestamp": datetime.now().isoformat()})
    except Exception as e:
        return jsonify({"status": "❌ Erreur connexion", "error": str(e)}), 500

if __name__ == "__main__":
    print("🚀 Chatbot Enhanced démarré sur http://localhost:5000")
    print("🤖 Tapez 'aide' pour voir toutes les commandes disponibles")
    app.run(host="0.0.0.0", port=5000, debug=True)
