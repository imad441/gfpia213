# monitoring.py
import logging
from datetime import datetime

class AssistantLogger:
    def __init__(self):
        logging.basicConfig(
            filename='/var/log/ai_assistant.log',
            level=logging.INFO,
            format='%(asctime)s - %(levelname)s - %(message)s'
        )
    
    def log_query(self, user_id, question, response, success=True):
        log_entry = {
            'timestamp': datetime.now().isoformat(),
            'user_id': user_id,
            'question': question,
            'response': response,
            'success': success
        }
        
        if success:
            logging.info(f"Query from user {user_id}: {question}")
        else:
            logging.error(f"Failed query from user {user_id}: {question} - Error: {response}")
        
        # Sauvegarder aussi dans la base de données
        self.save_to_db(log_entry)
    
    def save_to_db(self, log_entry):
        # Implémenter la sauvegarde dans la table de logs
        pass
