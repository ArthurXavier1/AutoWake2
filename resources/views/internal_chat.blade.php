<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp AutoWake</title>
    <link rel="icon" href="img/Icon.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #e5ddd5;
            margin: 0;
            padding: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .chat-container {
            width: 100%;
            max-width: 400px;
            height: 100vh;
            background-color: #f0f2f5;
            display: flex;
            flex-direction: column;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .chat-header {
            background-color: #075e54;
            color: white;
            padding: 15px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .chat-header img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 15px;
        }
        .chat-header h3 {
            margin: 0;
            font-size: 18px;
        }
        .chat-messages {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
            background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><text fill="%23f0f0f0" font-size="20" y="50%">💬</text></svg>');
            background-size: 50px 50px;
            background-repeat: repeat;
        }
        .message {
            margin-bottom: 10px;
            padding: 8px 12px;
            border-radius: 8px;
            max-width: 70%;
            word-wrap: break-word;
            position: relative;
            font-size: 14px;
        }
        .message.sent {
            background-color: #dcf8c6;
            color: #303030;
            align-self: flex-end;
            margin-left: auto;
            border-bottom-right-radius: 2px;
        }
        .message.received {
            background-color: white;
            color: #303030;
            align-self: flex-start;
            border-bottom-left-radius: 2px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        .message .user-name {
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 4px;
            color: #075e54;
        }
        .message .timestamp {
            font-size: 11px;
            color: #999;
            margin-top: 4px;
            text-align: right;
        }
        .chat-input {
            display: flex;
            padding: 10px;
            background-color: #f0f2f5;
            border-top: 1px solid #e0e0e0;
        }
        .chat-input input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 25px;
            outline: none;
            font-size: 14px;
        }
        .chat-input button {
            margin-left: 10px;
            padding: 10px 15px;
            background-color: #25d366;
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .chat-input button:hover {
            background-color: #128c7e;
        }
        .chat-input button i {
            font-size: 18px;
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <img src="img/Icon.png" alt="AutoWake">
            <h3>WhatsApp AutoWake</h3>
        </div>
        <div class="chat-messages" id="chat-messages">
            @foreach($messages as $message)
                <div class="message {{ $message->user_id == auth()->id() ? 'sent' : 'received' }}">
                    <div class="user-name">{{ $message->user->name }}</div>
                    <div>{{ $message->message }}</div>
                    <div class="timestamp">{{ $message->created_at->format('H:i') }}</div>
                </div>
            @endforeach
        </div>
        <div class="chat-input">
            <input type="text" id="message-input" placeholder="Digite uma mensagem...">
            <button id="send-button"><i class="bi bi-send"></i></button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const chatMessages = document.getElementById('chat-messages');
        const messageInput = document.getElementById('message-input');
        const sendButton = document.getElementById('send-button');
        let lastMessageId = {{ $messages->last() ? $messages->last()->id : 0 }};

        function addMessage(message) {
            const messageDiv = document.createElement('div');
            messageDiv.classList.add('message', message.user_id == {{ auth()->id() }} ? 'sent' : 'received');
            messageDiv.innerHTML = `
                <div class="user-name">${message.user.name}</div>
                <div>${message.message}</div>
                <div class="timestamp">${new Date(message.created_at).toLocaleTimeString('pt-BR', {hour: '2-digit', minute:'2-digit'})}</div>
            `;
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function sendMessage() {
            const message = messageInput.value.trim();
            if (message) {
                fetch('/internal-chat/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ message: message })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        messageInput.value = '';
                        fetchMessages(); // Refresh messages after sending
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function fetchMessages() {
            fetch('/internal-chat/messages')
            .then(response => response.json())
            .then(messages => {
                // Clear existing messages
                chatMessages.innerHTML = '';
                messages.forEach(message => {
                    addMessage(message);
                });
                // Update lastMessageId
                if (messages.length > 0) {
                    lastMessageId = messages[messages.length - 1].id;
                }
            })
            .catch(error => console.error('Error:', error));
        }

        sendButton.addEventListener('click', sendMessage);
        messageInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });

        // Poll for new messages every 3 seconds
        setInterval(fetchMessages, 3000);
    </script>
</body>
</html>
