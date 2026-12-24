<?php
session_start();

// Vérification de connexion (adapter selon ton système)
if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit();
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Dashboard — Chatbot Intelligent</title>
  <style>
    :root {
      --primary: #2563eb;
      --primary-dark: #1d4ed8;
      --secondary: #64748b;
      --success: #10b981;
      --warning: #f59e0b;
      --danger: #ef4444;
      --light: #f8fafc;
      --dark: #1e293b;
    }

    body {
      font-family: 'Segoe UI', system-ui, sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      margin:0;
      padding:20px;
      min-height: 100vh;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1fr 300px;
      gap: 20px;
    }

    .chatbox {
      background: #fff;
      padding: 25px;
      border-radius: 16px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.1);
      display: flex;
      flex-direction: column;
      height: calc(100vh - 40px);
    }

    .sidebar {
      background: #fff;
      padding: 20px;
      border-radius: 16px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.1);
      height: fit-content;
    }

    .messages {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 16px;
      flex: 1;
      overflow-y: auto;
      margin-bottom: 16px;
      background: #fafbfc;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .msg {
      display: flex;
      max-width: 85%;
    }

    .msg.user {
      align-self: flex-end;
      flex-direction: row-reverse;
    }

    .msg .bubble {
      padding: 12px 16px;
      border-radius: 18px;
      line-height: 1.4;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      word-break: break-word;
      max-width: 100%;
    }

    .msg.user .bubble {
      background: var(--primary);
      color: white;
      border-bottom-right-radius: 6px;
    }

    .msg.bot .bubble {
      background: white;
      border: 1px solid #e2e8f0;
      border-bottom-left-radius: 6px;
    }

    .controls {
      display: flex;
      gap: 12px;
      align-items: center;
    }

    input[type="text"] {
      flex: 1;
      padding: 12px 16px;
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      font-size: 14px;
      transition: all 0.3s ease;
    }

    input[type="text"]:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    button {
      padding: 12px 20px;
      border: none;
      background: var(--primary);
      color: #fff;
      border-radius: 12px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    button:hover {
      background: var(--primary-dark);
      transform: translateY(-1px);
    }

    button:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      transform: none;
    }

    /* Style des tables avancées */
    .data-table {
      width: 100%;
      border-collapse: collapse;
      margin: 12px 0;
      font-size: 14px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      border-radius: 8px;
      overflow: hidden;
    }

    .data-table th, .data-table td {
      border: 1px solid #e2e8f0;
      padding: 10px 12px;
      text-align: left;
    }

    .data-table th {
      background: var(--primary);
      color: white;
      font-weight: 600;
      position: sticky;
      top: 0;
    }

    .data-table tr:nth-child(even) {
      background: #f8fafc;
    }

    .data-table tr:hover {
      background: #f1f5f9;
    }

    /* Format pour les données brutes */
    .raw-data {
      font-family: monospace;
      font-size: 12px;
      background: #f8fafc;
      padding: 12px;
      border-radius: 8px;
      border-left: 4px solid #64748b;
      overflow-x: auto;
      white-space: pre-wrap;
      max-height: 300px;
      overflow-y: auto;
    }

    /* Quick actions */
    .quick-actions {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin-bottom: 20px;
    }

    .quick-btn {
      padding: 10px 12px;
      background: var(--light);
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      cursor: pointer;
      font-size: 12px;
      text-align: center;
      transition: all 0.3s ease;
    }

    .quick-btn:hover {
      background: var(--primary);
      color: white;
      transform: translateY(-1px);
    }

    /* Statistiques */
    .stats-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin-bottom: 20px;
    }

    .stat-card {
      background: var(--light);
      padding: 12px;
      border-radius: 10px;
      text-align: center;
      border-left: 4px solid var(--primary);
    }

    .stat-number {
      font-size: 18px;
      font-weight: bold;
      color: var(--primary);
    }

    .stat-label {
      font-size: 11px;
      color: var(--secondary);
      margin-top: 4px;
    }

    /* Typing indicator */
    .typing-indicator {
      display: none;
      padding: 12px 16px;
      background: white;
      border: 1px solid #e2e8f0;
      border-radius: 18px;
      border-bottom-left-radius: 6px;
      align-self: flex-start;
    }

    .typing-dots {
      display: flex;
      gap: 4px;
    }

    .typing-dot {
      width: 6px;
      height: 6px;
      background: var(--secondary);
      border-radius: 50%;
      animation: typing 1.4s infinite ease-in-out;
    }

    .typing-dot:nth-child(1) { animation-delay: -0.32s; }
    .typing-dot:nth-child(2) { animation-delay: -0.16s; }

    @keyframes typing {
      0%, 80%, 100% { transform: scale(0.8); opacity: 0.5; }
      40% { transform: scale(1); opacity: 1; }
    }

    /* Message d'information */
    .info-message {
      background: #dbeafe;
      border: 1px solid #93c5fd;
      border-radius: 10px;
      padding: 12px 16px;
      margin: 10px 0;
      font-size: 14px;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .container {
        grid-template-columns: 1fr;
      }

      .sidebar {
        order: -1;
      }

      .msg {
        max-width: 90%;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="chatbox">
      <h2 style="margin: 0 0 20px 0; color: var(--dark); display: flex; align-items: center; gap: 10px;">
        <span>🤖 Assistant Intelligent</span>
        <span style="font-size: 12px; background: var(--primary); color: white; padding: 4px 8px; border-radius: 20px;">SQL Avancé</span>
      </h2>

      <div id="messages" class="messages">
        <!-- Messages apparaîtront ici -->
      </div>

      <div class="typing-indicator" id="typingIndicator">
        <div class="typing-dots">
          <div class="typing-dot"></div>
          <div class="typing-dot"></div>
          <div class="typing-dot"></div>
        </div>
      </div>

      <div class="controls">
        <input id="inputMessage" type="text" placeholder="Posez une question en français (ex: statistiques avancées, salles sans cours, niveau de charge des matières...)" />
        <button id="sendBtn">Envoyer</button>
      </div>
    </div>

    <div class="sidebar">
      <h3 style="margin-top: 0; color: var(--dark);">🚀 Actions Rapides</h3>

      <div class="quick-actions">
        <div class="quick-btn" onclick="quickAction('stats_teachers')">📊 Stats Enseignants</div>
        <div class="quick-btn" onclick="quickAction('stats_rooms')">🏫 Stats Salles</div>
        <div class="quick-btn" onclick="quickAction('empty_rooms')">🔍 Salles Libres</div>
        <div class="quick-btn" onclick="quickAction('workload')">📚 Charge Horaires</div>
        <div class="quick-btn" onclick="quickAction('today_schedule')">📅 Aujourd'hui</div>
        <div class="quick-btn" onclick="quickAction('complex_schedule')">🕒 Planning Complet</div>
        <div class="quick-btn" onclick="quickAction('room_usage')">📈 Utilisation Salles</div>
        <div class="quick-btn" onclick="quickAction('subject_priority')">🎯 Priorité Matières</div>
      </div>

      <div class="info-message">
        <strong>💡 Fonctionnalités Avancées :</strong><br>
        • GROUP BY & Agrégats<br>
        • Sous-requêtes<br>
        • Jointures complexes<br>
        • Logique conditionnelle
      </div>

      <div style="margin-top: 20px;">
        <h4 style="margin-bottom: 10px; color: var(--dark);">📋 Exemples de Requêtes</h4>
        <div style="font-size: 12px; color: var(--secondary); line-height: 1.4;">
          "Statistiques des charges horaires par spécialité"<br>
          "Salles les plus utilisées avec sous-requêtes"<br>
          "Niveau de charge des matières"<br>
          "Enseignants sans cours cette semaine"<br>
          "Classification des salles par capacité"
        </div>
      </div>
    </div>
  </div>

<script>
const apiUrl = "http://127.0.0.1:5000/chat";
const messagesEl = document.getElementById("messages");
const input = document.getElementById("inputMessage");
const sendBtn = document.getElementById("sendBtn");
const typingIndicator = document.getElementById("typingIndicator");

// Messages d'accueil personnalisés
const welcomeMessages = [
  "Bonjour 👋 Je suis votre assistant SQL intelligent !",
  "Je peux exécuter des requêtes complexes avec GROUP BY, sous-requêtes, jointures avancées et logique conditionnelle.",
  "Utilisez les boutons rapides ou posez-moi directement vos questions analytiques."
];

function showTyping() {
  typingIndicator.style.display = 'block';
  messagesEl.scrollTop = messagesEl.scrollHeight;
}

function hideTyping() {
  typingIndicator.style.display = 'none';
}

function addMessage(text, who = "bot") {
  const div = document.createElement("div");
  div.className = "msg " + who;

  const bubble = document.createElement("div");
  bubble.className = "bubble";

  // Détection et traitement du type de contenu
  if (typeof text === 'string') {
    // Vérifier si c'est du JSON
    try {
      const parsed = JSON.parse(text);
      if (Array.isArray(parsed) && parsed.length > 0 && typeof parsed[0] === 'object') {
        bubble.innerHTML = renderTable(parsed);
      } else {
        bubble.innerHTML = formatText(text);
      }
    } catch (e) {
      // Si ce n'est pas du JSON, vérifier le format
      if (text.includes('|') && text.includes(':')) {
        // Format détecté : "name: 9003B | capacity: 14 | room_type: TP | specialty: "
        bubble.innerHTML = formatRawData(text);
      } else if (text.includes('<table>') || text.includes('<tr>') || text.includes('<td>')) {
        // Contient déjà du HTML de table
        bubble.innerHTML = text;
      } else {
        // Texte simple
        bubble.innerHTML = formatText(text);
      }
    }
  } else if (Array.isArray(text)) {
    // C'est déjà un tableau
    bubble.innerHTML = renderTable(text);
  } else if (typeof text === 'object') {
    // C'est un objet, on tente de le convertir en tableau
    if (Array.isArray(text.response)) {
      bubble.innerHTML = renderTable(text.response);
    } else if (text.response) {
      bubble.innerHTML = formatText(text.response);
    } else {
      bubble.innerHTML = formatText(JSON.stringify(text, null, 2));
    }
  }

  div.appendChild(bubble);
  messagesEl.appendChild(div);
  messagesEl.scrollTop = messagesEl.scrollHeight;
}

function formatText(text) {
  return text
    .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
    .replace(/\*(.*?)\*/g, '<em>$1</em>')
    .replace(/```(.*?)```/gs, '<div class="raw-data">$1</div>')
    .replace(/`([^`]+)`/g, '<code>$1</code>')
    .replace(/\n/g, '<br>');
}

function formatRawData(text) {
  const lines = text.split('\n').filter(line => line.trim());
  if (lines.length === 0) {
    return '<div class="raw-data">Aucune donnée</div>';
  }
  
  // Détecter si c'est une liste d'objets
  const firstLine = lines[0];
  if (firstLine.includes('|') && firstLine.includes(':')) {
    let html = '<div class="raw-data">';
    lines.forEach(line => {
      // Nettoyer et formater la ligne
      const cleanLine = line.trim()
        .replace(/\|/g, ' | ')
        .replace(/:/g, ': ')
        .replace(/\s+/g, ' ');
      html += cleanLine + '<br>';
    });
    html += '</div>';
    return html;
  }
  
  return formatText(text);
}

function renderTable(data) {
  if (!Array.isArray(data) || data.length === 0) {
    return "<div style='padding: 10px; background: #fef2f2; border-radius: 8px; color: #dc2626;'><i>❌ Aucun résultat trouvé</i></div>";
  }

  let table = `<div style="overflow-x: auto;"><table class="data-table"><thead><tr>`;

  // En-têtes (prendre les clés du premier objet)
  const firstRow = data[0];
  Object.keys(firstRow).forEach(key => {
    table += `<th>${formatHeader(key)}</th>`;
  });
  table += "</tr></thead><tbody>";

  // Lignes avec formatage conditionnel
  data.forEach(row => {
    table += "<tr>";
    Object.values(row).forEach(val => {
      table += `<td>${formatCellValue(val)}</td>`;
    });
    table += "</tr>";
  });

  table += `</tbody></table>
            <div style="font-size: 12px; color: var(--secondary); margin-top: 8px; text-align: center;">
              📊 ${data.length} résultat(s) trouvé(s)
            </div></div>`;
  return table;
}

function formatHeader(key) {
  // Améliorer l'affichage des en-têtes
  return key
    .replace(/_/g, ' ')
    .replace(/\b\w/g, l => l.toUpperCase());
}

function formatCellValue(val) {
  if (val === null || val === undefined || val === '') {
    return `<span style="color: var(--danger); font-style: italic;">null</span>`;
  }
  
  if (typeof val === 'number') {
    // Formatage des nombres
    if (Number.isInteger(val)) {
      return val.toLocaleString();
    } else {
      return val.toFixed(2);
    }
  }
  
  if (typeof val === 'boolean') {
    return val ? '✅ Oui' : '❌ Non';
  }
  
  // Échapper le HTML pour la sécurité
  return escapeHtml(String(val));
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

async function sendMessage() {
  const text = input.value.trim();
  if (!text) return;

  addMessage(text, "user");
  input.value = "";
  sendBtn.disabled = true;
  showTyping();

  try {
    const resp = await fetch(apiUrl, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ message: text })
    });

    const data = await resp.json();
    hideTyping();

    if (data.error) {
      addMessage(`❌ <strong>Erreur SQL:</strong><br>${formatText(data.error)}`, "bot");
    } else if (data.response) {
      addMessage(data.response, "bot");
    } else {
      addMessage("✅ Requête exécutée avec succès", "bot");
    }
  } catch (err) {
    hideTyping();
    addMessage(`⚠️ <strong>Erreur de connexion:</strong><br>Impossible de contacter le serveur chatbot (${err.message})`, "bot");
  } finally {
    sendBtn.disabled = false;
    input.focus();
  }
}

// Actions rapides
function quickAction(action) {
  const actions = {
    'stats_teachers': "Statistiques avancées des enseignants avec nombre de cours",
    'stats_rooms': "Statistiques d'utilisation des salles avec agrégats",
    'empty_rooms': "Salles sans cours cette semaine (LEFT JOIN)",
    'workload': "Charge horaire des matières avec classification (CASE)",
    'today_schedule': "Emploi du temps d'aujourd'hui avec durée calculée",
    'complex_schedule': "Planning complet avec tous les détails",
    'room_usage': "Salles les plus utilisées avec sous-requêtes",
    'subject_priority': "Niveau de priorité des matières avec coefficients"
  };

  input.value = actions[action];
  sendMessage();
}

// Gestion des événements
sendBtn.addEventListener("click", sendMessage);
input.addEventListener("keydown", e => {
  if (e.key === "Enter") sendMessage();
});

// Message d'accueil progressif
setTimeout(() => {
  welcomeMessages.forEach((msg, index) => {
    setTimeout(() => {
      addMessage(msg, "bot");
    }, index * 800);
  });
}, 500);

// Focus automatique sur l'input
setTimeout(() => input.focus(), 2000);

// Gestion des erreurs de connexion
fetch(apiUrl.replace('/chat', '/health'))
  .then(response => response.json())
  .then(data => {
    console.log('✅ Serveur chatbot connecté:', data);
  })
  .catch(error => {
    addMessage("⚠️ <strong>Attention:</strong> Le serveur chatbot semble hors ligne. Démarrez-le avec: <code>python3 chatbot_enhanced.py</code>", "bot");
  });
</script>
</body>
</html>
