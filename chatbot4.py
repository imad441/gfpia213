# chatbot_enhanced_stats.py
import psycopg2
import numpy as np
from flask import Flask, request, jsonify
from flask_cors import CORS
from datetime import datetime, timedelta
import json
import math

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

# Fonction pour calculer l'écart-type si PostgreSQL ne le supporte pas
def calculate_stddev(values):
    if not values:
        return 0
    mean = sum(values) / len(values)
    variance = sum((x - mean) ** 2 for x in values) / len(values)
    return math.sqrt(variance)

# Mappage des intentions -> SQL avec fonctions statistiques
def map_message_to_sql(message: str):
    msg = message.lower().strip()
    print(f"🔍 Analyse du message: '{message}'")

    # === STATISTIQUES AVANCÉES (MAX, MIN, AVG, STDDEV) ===
    if any(word in msg for word in ["maximum", "minimum", "moyenne", "écart-type", "ecart type", "statistique", "stats"]):
        print("✅ Intention détectée: STATISTIQUES AVANCÉES")

        # === POUR LES MATIÈRES ===
        if "matière" in msg or "subject" in msg or "cours" in msg:
            if "coefficient" in msg:
                return """
                    SELECT 
                        COUNT(*) AS nombre_matières,
                        MAX(coefficient) AS coefficient_maximum,
                        MIN(coefficient) AS coefficient_minimum,
                        AVG(coefficient) AS coefficient_moyen,
                        STDDEV(coefficient) AS coefficient_ecart_type,
                        SUM(coefficient) AS coefficient_total
                    FROM subjects
                    WHERE coefficient IS NOT NULL;
                """
            
            if "charge horaire" in msg or "heures" in msg:
                return """
                    SELECT 
                        COUNT(*) AS nombre_matières,
                        MAX(charge_horaire_s1 + charge_horaire_s2) AS heures_total_maximum,
                        MIN(charge_horaire_s1 + charge_horaire_s2) AS heures_total_minimum,
                        AVG(charge_horaire_s1 + charge_horaire_s2) AS heures_total_moyen,
                        STDDEV(charge_horaire_s1 + charge_horaire_s2) AS heures_total_ecart_type,
                        SUM(charge_horaire_s1 + charge_horaire_s2) AS heures_total_somme
                    FROM subjects
                    WHERE charge_horaire_s1 IS NOT NULL AND charge_horaire_s2 IS NOT NULL;
                """

        # === POUR LES SALLES ===
        if "salle" in msg or "room" in msg:
            if "capacité" in msg or "capacity" in msg:
                return """
                    SELECT 
                        COUNT(*) AS nombre_salles,
                        MAX(capacity) AS capacité_maximum,
                        MIN(capacity) AS capacité_minimum,
                        AVG(capacity) AS capacité_moyenne,
                        STDDEV(capacity) AS capacité_ecart_type,
                        SUM(capacity) AS capacité_totale
                    FROM rooms
                    WHERE capacity IS NOT NULL;
                """
            
            if "utilisation" in msg:
                return """
                    SELECT 
                        r.name AS salle,
                        r.capacity AS capacité,
                        COUNT(s.schedule_id) AS nombre_cours,
                        MAX(r.capacity) OVER() AS capacité_max_système,
                        MIN(r.capacity) OVER() AS capacité_min_système,
                        AVG(r.capacity) OVER() AS capacité_moyenne_système
                    FROM rooms r
                    LEFT JOIN schedules s ON r.room_id = s.room_id
                    GROUP BY r.room_id, r.name, r.capacity
                    ORDER BY nombre_cours DESC;
                """

        # === POUR LES ENSEIGNANTS ===
        if "enseignant" in msg or "professeur" in msg or "teacher" in msg:
            if "charge" in msg or "cours" in msg:
                return """
                    SELECT 
                        COUNT(DISTINCT t.teacher_id) AS nombre_enseignants,
                        MAX(cours_count) AS cours_maximum,
                        MIN(cours_count) AS cours_minimum,
                        AVG(cours_count) AS cours_moyen,
                        STDDEV(cours_count) AS cours_ecart_type
                    FROM (
                        SELECT 
                            t.teacher_id,
                            COUNT(s.schedule_id) AS cours_count
                        FROM teachers t
                        LEFT JOIN schedules s ON t.teacher_id = s.teacher_id
                        GROUP BY t.teacher_id
                    ) AS cours_par_enseignant;
                """
            
            if "spécialité" in msg or "specialty" in msg:
                return """
                    SELECT 
                        specialty AS spécialité,
                        COUNT(*) AS nombre_enseignants,
                        MAX(LENGTH(first_name || last_name)) AS nom_longueur_max,
                        MIN(LENGTH(first_name || last_name)) AS nom_longueur_min,
                        AVG(LENGTH(first_name || last_name)) AS nom_longueur_moyenne
                    FROM teachers
                    WHERE specialty IS NOT NULL
                    GROUP BY specialty
                    HAVING COUNT(*) > 1;
                """

        # === POUR LES GROUPES ===
        if "groupe" in msg or "group" in msg:
            return """
                SELECT 
                    COUNT(*) AS nombre_groupes,
                    MAX(year) AS année_maximum,
                    MIN(year) AS année_minimum,
                    AVG(year) AS année_moyenne,
                    STDDEV(year) AS année_ecart_type,
                    COUNT(DISTINCT specialty) AS spécialités_uniques
                FROM groups
                WHERE year IS NOT NULL;
            """

        # === POUR LES EMPLOIS DU TEMPS ===
        if "emploi du temps" in msg or "schedule" in msg or "horaire" in msg:
            if "durée" in msg or "duration" in msg:
                return """
                    SELECT 
                        COUNT(*) AS nombre_cours,
                        MAX(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_max_heures,
                        MIN(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_min_heures,
                        AVG(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_moyenne_heures,
                        STDDEV(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_ecart_type_heures,
                        SUM(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_totale_heures
                    FROM schedules
                    WHERE start_time IS NOT NULL AND end_time IS NOT NULL
                    AND end_time > start_time;
                """
            
            if "par jour" in msg or "daily" in msg:
                return """
                    SELECT 
                        DATE(start_time) AS jour,
                        COUNT(*) AS nombre_cours,
                        MAX(EXTRACT(HOUR FROM end_time) - EXTRACT(HOUR FROM start_time)) AS durée_max_jour,
                        MIN(EXTRACT(HOUR FROM end_time) - EXTRACT(HOUR FROM start_time)) AS durée_min_jour,
                        AVG(EXTRACT(HOUR FROM end_time) - EXTRACT(HOUR FROM start_time)) AS durée_moyenne_jour
                    FROM schedules
                    WHERE start_time IS NOT NULL
                    GROUP BY DATE(start_time)
                    ORDER BY jour DESC
                    LIMIT 7;
                """

        # === STATISTIQUES GÉNÉRALES DU SYSTÈME ===
        if "système" in msg or "global" in msg or "général" in msg:
            return """
                SELECT 
                    (SELECT COUNT(*) FROM teachers) AS total_enseignants,
                    (SELECT COUNT(*) FROM subjects) AS total_matieres,
                    (SELECT COUNT(*) FROM rooms) AS total_salles,
                    (SELECT COUNT(*) FROM groups) AS total_groupes,
                    (SELECT COUNT(*) FROM schedules) AS total_cours,
                    (SELECT MAX(capacity) FROM rooms) AS capacité_salle_max,
                    (SELECT AVG(coefficient) FROM subjects) AS coefficient_moyen,
                    (SELECT STDDEV(coefficient) FROM subjects WHERE coefficient IS NOT NULL) AS coefficient_ecart_type;
            """

    # === ANALYSE DES DISTRIBUTIONS ===
    if any(word in msg for word in ["distribution", "histogramme", "fréquence", "frequence"]):
        print("✅ Intention détectée: ANALYSE DES DISTRIBUTIONS")
        
        if "coefficient" in msg:
            return """
                SELECT 
                    coefficient AS valeur,
                    COUNT(*) AS fréquence,
                    COUNT(*) * 100.0 / (SELECT COUNT(*) FROM subjects) AS pourcentage
                FROM subjects
                WHERE coefficient IS NOT NULL
                GROUP BY coefficient
                ORDER BY coefficient;
            """
        
        if "capacité" in msg:
            return """
                SELECT 
                    CASE 
                        WHEN capacity <= 20 THEN '0-20'
                        WHEN capacity <= 50 THEN '21-50'
                        WHEN capacity <= 100 THEN '51-100'
                        ELSE '100+'
                    END AS tranche_capacité,
                    COUNT(*) AS nombre_salles,
                    AVG(capacity) AS capacité_moyenne_tranche
                FROM rooms
                WHERE capacity IS NOT NULL
                GROUP BY tranche_capacité
                ORDER BY MIN(capacity);
            """
        
        if "année" in msg or "year" in msg:
            return """
                SELECT 
                    year AS année,
                    COUNT(*) AS nombre_groupes,
                    STRING_AGG(name, ', ') AS groupes
                FROM groups
                WHERE year IS NOT NULL
                GROUP BY year
                ORDER BY year;
            """

    # === COMPARAISONS AVANCÉES ===
    if any(word in msg for word in ["comparer", "différence", "ratio", "pourcentage"]):
        print("✅ Intention détectée: COMPARAISONS")
        
        if "salles" in msg and "type" in msg:
            return """
                SELECT 
                    room_type AS type_salle,
                    COUNT(*) AS nombre,
                    AVG(capacity) AS capacité_moyenne,
                    MAX(capacity) AS capacité_max,
                    MIN(capacity) AS capacité_min,
                    COUNT(*) * 100.0 / (SELECT COUNT(*) FROM rooms) AS pourcentage_total
                FROM rooms
                GROUP BY room_type
                ORDER BY nombre DESC;
            """
        
        if "spécialités" in msg:
            return """
                SELECT 
                    specialty AS spécialité,
                    COUNT(*) AS nombre_enseignants,
                    AVG((SELECT COUNT(*) FROM schedules s WHERE s.teacher_id = t.teacher_id)) AS cours_moyen_par_enseignant,
                    COUNT(*) * 100.0 / (SELECT COUNT(*) FROM teachers) AS pourcentage
                FROM teachers t
                WHERE specialty IS NOT NULL
                GROUP BY specialty
                ORDER BY nombre_enseignants DESC;
            """

    # === TENDANCES TEMPORELLES ===
    if any(word in msg for word in ["tendance", "évolution", "mois", "semaine", "année"]):
        print("✅ Intention détectée: TENDANCES TEMPORELLES")
        
        return """
            SELECT 
                DATE_TRUNC('month', start_time) AS mois,
                COUNT(*) AS nombre_cours,
                AVG(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_moyenne_heures,
                MAX(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_max_heures,
                MIN(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_min_heures
            FROM schedules
            WHERE start_time IS NOT NULL
            GROUP BY DATE_TRUNC('month', start_time)
            ORDER BY mois DESC
            LIMIT 12;
        """

    # === RAPPORTS DÉTAILLÉS AVEC STATISTIQUES ===
    if any(word in msg for word in ["rapport", "détaillé", "summary", "synthèse"]):
        print("✅ Intention détectée: RAPPORTS STATISTIQUES")
        
        return """
            SELECT 
                'ENSEIGNANTS' AS catégorie,
                COUNT(*) AS total,
                MAX(LENGTH(email)) AS email_longueur_max,
                MIN(LENGTH(email)) AS email_longueur_min,
                AVG(LENGTH(email)) AS email_longueur_moyenne
            FROM teachers
            UNION ALL
            SELECT 
                'MATIÈRES',
                COUNT(*),
                MAX(coefficient),
                MIN(coefficient),
                AVG(coefficient)
            FROM subjects
            UNION ALL
            SELECT 
                'SALLES',
                COUNT(*),
                MAX(capacity),
                MIN(capacity),
                AVG(capacity)
            FROM rooms
            UNION ALL
            SELECT 
                'GROUPES',
                COUNT(*),
                MAX(year),
                MIN(year),
                AVG(year)
            FROM groups
            UNION ALL
            SELECT 
                'COURS PLANIFIÉS',
                COUNT(*),
                MAX(EXTRACT(EPOCH FROM (end_time - start_time))/3600),
                MIN(EXTRACT(EPOCH FROM (end_time - start_time))/3600),
                AVG(EXTRACT(EPOCH FROM (end_time - start_time))/3600)
            FROM schedules
            WHERE start_time > CURRENT_TIMESTAMP;
        """

    # === TESTS STATISTIQUES SIMPLES ===
    if any(word in msg for word in ["test", "variance", "médiane", "quartile"]):
        print("✅ Intention détectée: TESTS STATISTIQUES")
        
        # Pour les coefficients
        if "coefficient" in msg:
            return """
                WITH stats AS (
                    SELECT 
                        coefficient,
                        NTILE(4) OVER (ORDER BY coefficient) AS quartile,
                        ROW_NUMBER() OVER (ORDER BY coefficient) AS row_num,
                        COUNT(*) OVER() AS total_count
                    FROM subjects
                    WHERE coefficient IS NOT NULL
                )
                SELECT 
                    'Premier quartile (Q1)' AS statistique,
                    MIN(coefficient) AS valeur
                FROM stats
                WHERE quartile = 1
                UNION ALL
                SELECT 
                    'Médiane (Q2)',
                    MIN(coefficient)
                FROM stats
                WHERE row_num = CEIL(total_count/2.0)
                UNION ALL
                SELECT 
                    'Troisième quartile (Q3)',
                    MIN(coefficient)
                FROM stats
                WHERE quartile = 3
                UNION ALL
                SELECT 
                    'Étendue',
                    MAX(coefficient) - MIN(coefficient)
                FROM subjects
                WHERE coefficient IS NOT NULL;
            """

    # === ANOMALIES ET VALEURS EXTRÊMES ===
    if any(word in msg for word in ["anomalie", "extrême", "outlier", "inhabituel"]):
        print("✅ Intention détectée: DÉTECTION D'ANOMALIES")
        
        if "coefficient" in msg:
            return """
                WITH coefficient_stats AS (
                    SELECT 
                        AVG(coefficient) AS moyenne,
                        STDDEV(coefficient) AS ecart_type
                    FROM subjects
                    WHERE coefficient IS NOT NULL
                )
                SELECT 
                    s.name AS matière,
                    s.coefficient,
                    CASE 
                        WHEN s.coefficient > cs.moyenne + 2*cs.ecart_type THEN 'Valeur très élevée'
                        WHEN s.coefficient < cs.moyenne - 2*cs.ecart_type THEN 'Valeur très basse'
                        ELSE 'Dans la norme'
                    END AS statut
                FROM subjects s, coefficient_stats cs
                WHERE s.coefficient IS NOT NULL
                ORDER BY ABS(s.coefficient - cs.moyenne) DESC
                LIMIT 10;
            """
        
        if "capacité" in msg:
            return """
                WITH capacité_stats AS (
                    SELECT 
                        AVG(capacity) AS moyenne,
                        STDDEV(capacity) AS ecart_type
                    FROM rooms
                    WHERE capacity IS NOT NULL
                )
                SELECT 
                    r.name AS salle,
                    r.capacity AS capacité,
                    r.room_type AS type,
                    CASE 
                        WHEN r.capacity > cs.moyenne + 2*cs.ecart_type THEN 'Capacité exceptionnelle'
                        WHEN r.capacity < cs.moyenne - 2*cs.ecart_type THEN 'Capacité très réduite'
                        ELSE 'Capacité normale'
                    END AS évaluation
                FROM rooms r, capacité_stats cs
                WHERE r.capacity IS NOT NULL
                ORDER BY ABS(r.capacity - cs.moyenne) DESC
                LIMIT 10;
            """

    # === REQUÊTES EXISTANTES (conservées pour compatibilité) ===
    # ... (les autres fonctions restent les mêmes que dans votre code original)
    
    # AIDE
    if any(word in msg for word in ["aide", "help", "que peux-tu", "commandes", "statistiques"]):
        print("✅ Intention détectée: AIDE")
        return "HELP"

    # Enseignants
    if any(word in msg for word in ["enseignant", "professeur", "prof", "teacher"]):
        print("✅ Intention détectée: ENSEIGNANTS")
        # ... (code existant)

    # Matières
    if any(word in msg for word in ["matière", "matiere", "cours", "subject"]):
        print("✅ Intention détectée: MATIERES")
        # ... (code existant)

    # Salles
    if any(word in msg for word in ["salle", "room", "local"]):
        print("✅ Intention détectée: SALLES")
        # ... (code existant)

    # Emploi du temps
    if any(word in msg for word in ["emploi du temps", "emploi", "horaire", "schedule", "edt"]):
        print("✅ Intention détectée: EMPLOI DU TEMPS")
        # ... (code existant)

    # Statistiques simples
    if any(word in msg for word in ["combien", "nombre", "count", "total"]):
        print("✅ Intention détectée: STATISTIQUES")
        # ... (code existant)

    print("❌ Aucune intention reconnue")
    return None

def format_response(results, query_type):
    """Formate la réponse avec mise en forme spéciale pour les statistiques"""
    if query_type == "HELP":
        help_text = """
🤖 **CHATBOT STATISTIQUE AVANCÉ - Fonctionnalités**

📊 **FONCTIONS STATISTIQUES DISPONIBLES:**
• **MAX()** - Valeur maximale
• **MIN()** - Valeur minimale  
• **AVG()** - Moyenne (moyenne arithmétique)
• **STDDEV()** - Écart-type (dispersion des données)

📈 **EXEMPLES DE REQUÊTES STATISTIQUES:**

**Pour les matières:**
• "Maximum des coefficients de matière"
• "Moyenne et écart-type des charges horaires"
• "Statistiques des coefficients"

**Pour les salles:**
• "Capacité maximum et minimum des salles"
• "Moyenne et écart-type des capacités"
• "Distribution des capacités de salle"

**Pour les enseignants:**
• "Nombre maximum de cours par enseignant"
• "Moyenne de cours par enseignant"
• "Écart-type de la charge des enseignants"

**Pour les groupes:**
• "Année maximum et minimum des groupes"
• "Moyenne d'année des groupes"
• "Statistiques générales des groupes"

**Pour les emplois du temps:**
• "Durée maximum d'un cours"
• "Moyenne de durée des cours"
• "Écart-type des durées de cours"

**Analyses avancées:**
• "Distribution des coefficients"
• "Détection d'anomalies dans les capacités"
• "Tendances temporelles des cours"
• "Comparaison par type de salle"
• "Rapport statistique complet du système"

📋 **COMMANDES GÉNÉRALES:**
• "Aide" - Voir ce message
• "Statistiques globales" - Vue d'ensemble
• "Rapport détaillé" - Synthèse complète

💡 **ASTUCES:**
• Utilisez des termes comme "maximum", "minimum", "moyenne", "écart-type"
• Spécifiez l'entité: "matière", "salle", "enseignant", "groupe"
• Demandez des "distributions" ou "tendances" pour des analyses détaillées

*Posez-moi une question statistique en français !*
        """
        return help_text.strip()

    if not results:
        return "Aucun résultat trouvé."

    # Formatage spécial pour les résultats statistiques
    if isinstance(results, list) and len(results) > 0:
        response_lines = []
        response_lines.append(f"📊 **{len(results)} résultat(s) statistique(s)**\n")

        for row in results:
            line = ""
            for key, value in row.items():
                if value is not None:
                    # Formatage amélioré pour les valeurs statistiques
                    if isinstance(value, float):
                        if "ecart_type" in key.lower() or "stddev" in key.lower():
                            value = f"{value:.4f}"
                        elif any(term in key.lower() for term in ['moyen', 'avg', 'average', 'pourcentage']):
                            value = f"{value:.2f}"
                        else:
                            value = f"{value:.2f}"
                    
                    # Ajout d'icônes pour les statistiques
                    icon = ""
                    if "max" in key.lower():
                        icon = "📈 "
                    elif "min" in key.lower():
                        icon = "📉 "
                    elif "moyen" in key.lower() or "avg" in key.lower():
                        icon = "⚖️ "
                    elif "ecart_type" in key.lower() or "stddev" in key.lower():
                        icon = "📐 "
                    elif "total" in key.lower() or "sum" in key.lower():
                        icon = "🧮 "
                    elif "nombre" in key.lower() or "count" in key.lower():
                        icon = "🔢 "
                    
                    # Nom de colonne plus lisible
                    readable_key = key.replace('_', ' ').title()
                    
                    line += f"{icon}**{readable_key}**: {value}\n"
            
            if line:
                response_lines.append(line.strip())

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
            "response": "❌ Désolé, je n'ai pas compris votre demande. Tapez 'aide' pour voir les fonctionnalités statistiques avancées.",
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
        print(f"📊 Exécution SQL: {sql_query[:200]}...")

        cur.execute(sql_query)
        rows = cur.fetchall()
        colnames = [desc[0] for desc in cur.description]
        cur.close()
        conn.close()

        results = [dict(zip(colnames, row)) for row in rows]
        print(f"📄 Résultats trouvés: {len(results)} lignes")

        formatted_response = format_response(results, "STATS")

        return jsonify({
            "question": message,
            "response": formatted_response,
            "sql_query": sql_query.strip(),
            "results_count": len(results)
        })

    except Exception as e:
        print(f"❌ Erreur: {str(e)}")
        return jsonify({
            "question": message,
            "error": f"❌ Erreur de base de données: {str(e)}",
            "sql_query": sql_query.strip()
        })

@app.route("/stats/summary", methods=["GET"])
def get_stats_summary():
    """Endpoint pour obtenir un résumé statistique complet"""
    try:
        conn = get_connection()
        cur = conn.cursor()

        # Récupérer toutes les statistiques en une seule requête
        cur.execute("""
            -- Statistiques des enseignants
            SELECT 'Enseignants' AS catégorie,
                   COUNT(*) AS total,
                   MAX(LENGTH(first_name || ' ' || last_name)) AS nom_longueur_max,
                   MIN(LENGTH(first_name || ' ' || last_name)) AS nom_longueur_min,
                   AVG(LENGTH(first_name || ' ' || last_name)) AS nom_longueur_moyenne,
                   COUNT(DISTINCT specialty) AS spécialités_uniques
            FROM teachers
            
            UNION ALL
            
            -- Statistiques des matières
            SELECT 'Matières',
                   COUNT(*) AS total,
                   MAX(coefficient) AS coefficient_max,
                   MIN(coefficient) AS coefficient_min,
                   AVG(coefficient) AS coefficient_moyen,
                   COUNT(DISTINCT specialite) AS spécialités_uniques
            FROM subjects
            
            UNION ALL
            
            -- Statistiques des salles
            SELECT 'Salles',
                   COUNT(*) AS total,
                   MAX(capacity) AS capacité_max,
                   MIN(capacity) AS capacité_min,
                   AVG(capacity) AS capacité_moyenne,
                   COUNT(DISTINCT room_type) AS types_uniques
            FROM rooms
            
            UNION ALL
            
            -- Statistiques des groupes
            SELECT 'Groupes',
                   COUNT(*) AS total,
                   MAX(year) AS année_max,
                   MIN(year) AS année_min,
                   AVG(year) AS année_moyenne,
                   COUNT(DISTINCT specialty) AS spécialités_uniques
            FROM groups
            
            UNION ALL
            
            -- Statistiques des emplois du temps
            SELECT 'Cours planifiés',
                   COUNT(*) AS total,
                   MAX(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_max_heures,
                   MIN(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_min_heures,
                   AVG(EXTRACT(EPOCH FROM (end_time - start_time))/3600) AS durée_moyenne_heures,
                   COUNT(DISTINCT DATE(start_time)) AS jours_uniques
            FROM schedules
            WHERE start_time > CURRENT_TIMESTAMP;
        """)

        rows = cur.fetchall()
        colnames = [desc[0] for desc in cur.description]
        
        # Calcul des écarts-types séparément (car UNION ALL ne permet pas STDDEV facilement)
        cur.execute("""
            SELECT 
                (SELECT STDDEV(coefficient) FROM subjects WHERE coefficient IS NOT NULL) AS ecart_type_coefficient,
                (SELECT STDDEV(capacity) FROM rooms WHERE capacity IS NOT NULL) AS ecart_type_capacité,
                (SELECT STDDEV(year) FROM groups WHERE year IS NOT NULL) AS ecart_type_année;
        """)
        stddevs = cur.fetchone()
        
        cur.close()
        conn.close()

        results = [dict(zip(colnames, row)) for row in rows]
        
        # Ajouter les écarts-types aux résultats
        if stddevs:
            results.append({
                'catégorie': 'Écarts-types',
                'total': 'N/A',
                'nom_longueur_max': f'{stddevs[0]:.2f}',
                'nom_longueur_min': f'{stddevs[1]:.2f}',
                'nom_longueur_moyenne': f'{stddevs[2]:.2f}',
                'spécialités_uniques': 'N/A'
            })

        return jsonify({
            "statistics_summary": results,
            "timestamp": datetime.now().isoformat()
        })

    except Exception as e:
        return jsonify({"error": str(e)}), 500

if __name__ == "__main__":
    print("🤖 Chatbot API STATISTIQUE AVANCÉ démarré...")
    print("📊 Base de données: edu_scheduler_db")
    print("👤 Utilisateur: imdcreed")
    print("📈 Fonctions statistiques: MAX, MIN, AVG, STDDEV")
    print("📊 Analyses: Distributions, Tendances, Anomalies")
    print("🌐 API disponible sur: http://localhost:5000")
    print("📋 Endpoints:")
    print("  POST /chat - Chatbot principal")
    print("  GET  /stats/summary - Résumé statistique")
    print("  GET  /health - Vérification santé")
    print("\n🔍 Testez avec: curl -X POST http://localhost:5000/chat -H 'Content-Type: application/json' -d '{\"message\":\"maximum des coefficients\"}'")
    app.run(host="0.0.0.0", port=5000, debug=True)
