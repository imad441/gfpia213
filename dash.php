<?php
require 'config.php';
session_start();

// Vérification de connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Chatbot - Dashboard</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f5f6fa;
      margin: 0;
      padding: 0;
    }
    .chat-container {
      width: 70%;
      margin: 40px auto;
      background: #fff;
      border-radius: 10px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
      display: flex;
      flex-direction: column;
      height: 80vh;
      overflow: hidden;
    }
    .chat-box {
      flex: 1;
      padding: 20px;
      overflow-y: auto;
    }
    .message {
      margin: 10px 0;
      max-width: 70%;
      padding: 12px;
      border-radius: 10px;
      line-height: 1.4;
      word-wrap: break-word;
    }
    .user {
      background: #4a90e2;
      color: #fff;
      margin-left: auto;
      text-align: right;
    }
    .bot {
      background: #e5e5ea;
      color: #000;
      margin-right: auto;
    }
    .input-box {
      display: flex;
      border-top: 1px solid #ddd;
    }
    .input-box input {
      flex: 1;
      padding: 15px;
      border: none;
      outline: none;
      font-size: 16px;
    }
    .input-box button {
      padding: 15px 20px;
      border: none;
      background: #4a90e2;
      color: #fff;
      font-size: 16px;
      cursor: pointer;
    }
    .input-box button:hover {
      background: #357ABD;
    }
    table {
      border-collapse: collapse;
      margin-top: 10px;
      width: 100%;
    }
    table th, table td {
      border: 1px solid #ccc;
      padding: 6px 10px;
      text-align: left;
    }
    table th {
      background: #f0f0f0;
    }
  </style>
</head>
<body>
  <div class="chat-container">
    <div class="chat-box" id="chat-box">
      <div class="message bot">👋 Bonjour — pose une question comme <b>"enseignant"</b>, <b>"matière"</b>, <b>"emploi du temps"</b>…</div>
    </div>
    <div class="input-box">
      <input type="text" id="user-input" placeholder="Écris ta question ici...">
      <button onclick="sendMessage()">Envoyer</button>
    </div>
  </div>

  <script>
    const apiUrl = "http://127.0.0.1:5000/chat";

    function addMessage(text, sender="bot") {
      const chatBox = document.getElementById("chat-box");
      const div = document.createElement("div");
      div.className = `message ${sender}`;
      div.innerHTML = text;
      chatBox.appendChild(div);
      chatBox.scrollTop = chatBox.scrollHeight;
    }

    function formatTable(data) {
      if (!Array.isArray(data) || data.length === 0) {
        return "<i>Aucun résultat trouvé.</i>";
      }
      const headers = Object.keys(data[0]);
      let html = "<table><tr>";
      headers.forEach(h => html += `<th>${h}</th>`);
      html += "</tr>";
      data.forEach(row => {
        html += "<tr>";
        headers.forEach(h => html += `<td>${row[h]}</td>`);
        html += "</tr>";
      });
      html += "</table>";
      return html;
    }

    async function sendMessage() {
      const input = document.getElementById("user-input");
      const text = input.value.trim();
      if (!text) return;
      addMessage(text, "user");
      input.value = "";

      try {
        const resp = await fetch(apiUrl, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ message: text })
        });

        if (!resp.ok) throw new Error("Erreur API " + resp.status);
        const data = await resp.json();

        if (typeof data.response === "string") {
          addMessage(data.response, "bot");
        } else {
          addMessage(formatTable(data.response), "bot");
        }
      } catch (e) {
        addMessage("❌ Erreur de connexion au chatbot: " + e.message, "bot");
      }
    }

    // touche Enter pour envoyer
    document.getElementById("user-input").addEventListener("keypress", e => {
      if (e.key === "Enter") sendMessage();
    });
  </script>
</body>
</html>
