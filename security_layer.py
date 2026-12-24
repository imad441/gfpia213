# security_layer.py
import re

class QueryValidator:
    @staticmethod
    def validate_sql_query(query):
        """
        Valide que la requête SQL est sécuritaire
        """
        # Liste des commandes dangereuses à bloquer
        dangerous_patterns = [
            r'\bDROP\b', r'\bDELETE\b', r'\bUPDATE\b', r'\bINSERT\b',
            r'\bALTER\b', r'\bTRUNCATE\b', r'\bCREATE\b', r'\bEXEC\b',
            r'\bUNION\b.*\bSELECT\b', r';.*--', r'/\*.*\*/'
        ]
        
        for pattern in dangerous_patterns:
            if re.search(pattern, query, re.IGNORECASE):
                return False
        
        # S'assurer que c'est une requête SELECT
        if not re.match(r'^\s*SELECT', query, re.IGNORECASE):
            return False
            
        return True

    @staticmethod
    def add_safety_limits(query):
        """
        Ajoute des limites de sécurité aux requêtes
        """
        if 'LIMIT' not in query.upper():
            if 'WHERE' in query.upper():
                query += ' LIMIT 100'
            else:
                query = query.replace(';', ' LIMIT 100;')
        return query
