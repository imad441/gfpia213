<?php
session_start();


//if (!isset($_SESSION['user_id'])) {
  //  header('Location: index.html');
    //exit();
//}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Dashboard — Chatbot</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f5f5f5; margin:0; padding:20px; }
    .chatbox { max-width:900px; margin:auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 4px 10px rgba(0,0,0,0.1); }
    .messages { border:1px solid #ddd; border-radius:6px; padding:12px; height:400px; overflow-y:auto; margin-bottom:12px; background:#fafafa; }
    .msg { margin-bottom:10px; }
    .msg.user { text-align:right; }
    .msg .bubble { display:inline-block; padding:8px 12px; border-radius:12px; max-width:75%; }
    .msg.user .bubble { background:#d1e9ff; }
    .msg.bot .bubble { background:#eee; }
    .controls { display:flex; gap:8px; }
    input[type="text"] { flex:1; padding:10px; border:1px solid #ccc; border-radius:8px; }
    button { padding:10px 16px; border:none; background:#2563eb; color:#fff; border-radius:8px; cursor:pointer; }
    .help-message { white-space: pre-line; line-height: 1.5; }
  </style>
</head>
<body>
  <div class="chatbox">
    <h2>Assistant IA Éducatif</h2>
    <div id="messages" class="messages"></div>
    <div class="controls">
      <input id="inputMessage" type="text" placeholder="Pose une question (ex: aide, enseignants, salles...)" />
      <button id="sendBtn">Envoyer</button>
    </div>
  </div>

<script>
const apiUrl = "http://127.0.0.1:5000/chat";
const messagesEl = document.getElementById("messages");
const input = document.getElementById("inputMessage");
const sendBtn = document.getElementById("sendBtn");

function addMessage(text, who = "bot") {
  const div = document.createElement("div");
  div.className = "msg " + who;
  const bubble = document.createElement("div");
  bubble.className = "bubble";
  
  if (who === "bot") {
    bubble.classList.add("help-message");
    // Convertir les retours à la ligne en <br>
    bubble.innerHTML = text.replace(/\n/g, '<br>');
  } else {
    bubble.textContent = text;
  }
  
  div.appendChild(bubble);
  messagesEl.appendChild(div);
  messagesEl.scrollTop = messagesEl.scrollHeight;
}

async function sendMessage() {
  const text = input.value.trim();
  if (!text) return;
  
  addMessage(text, "user");
  input.value = "";
  sendBtn.disabled = true;

  try {
    const response = await fetch(apiUrl, {
      method: "POST",
      headers: { 
        "Content-Type": "application/json"
      },
      body: JSON.stringify({ message: text })
    });

    if (!response.ok) {
      throw new Error(`Erreur HTTP: ${response.status}`);
    }

    const data = await response.json();
    
    console.log("Réponse API:", data); // Pour debug
    
    if (data.error) {
      addMessage("❌ Erreur: " + data.error, "bot");
    } else if (data.response) {
      addMessage(data.response, "bot");
    } else {
      addMessage("Réponse inattendue", "bot");
    }
  } catch (error) {
    console.error("Erreur:", error);
    addMessage("⚠️ Erreur de connexion au chatbot", "bot");
  } finally {
    sendBtn.disabled = false;
    input.focus();
  }
}

// Événements
sendBtn.addEventListener("click", sendMessage);
input.addEventListener("keypress", (e) => {
  if (e.key === "Enter") sendMessage();
});

// Message d'accueil
addMessage("🤖 Bonjour ! Je suis votre assistant éducatif.\n\nTapez 'aide' pour voir ce que je peux faire pour vous.", "bot");
</script>
</body>
</html>
