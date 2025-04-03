@php
    $position = config('agent_ai.chat_bubble.position', 'bottom-right');
    $autoOpen = config('agent_ai.chat_bubble.auto_open', false);

    // Set position classes
    $containerClass = 'agent-chat-bubble-container';
    $windowClass = 'agent-chat-window';

    if ($position === 'bottom-left') {
        $containerClass .= ' bottom-left';
        $windowClass .= ' bottom-left';
    } elseif ($position === 'top-right') {
        $containerClass .= ' top-right';
        $windowClass .= ' top-right';
    } elseif ($position === 'top-left') {
        $containerClass .= ' top-left';
        $windowClass .= ' top-left';
    }

    // Set auto-open class
    if ($autoOpen) {
        $windowClass .= ' active';
    }
@endphp

<div id="agent-chat-bubble-container" class="{{ $containerClass }}">
    <!-- Chat Bubble Button -->
    <div id="agent-chat-bubble-button" class="agent-chat-bubble-button" title="{{ __('agent_ai::app.shop.agent.chat_bubble_tooltip') }}">
        <i class="icon chat-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
        </i>
        <span class="agent-chat-bubble-label">{{ __('agent_ai::app.shop.agent.chat_bubble_title') }}</span>
    </div>

    <!-- Chat Window -->
    <div id="agent-chat-window" class="{{ $windowClass }}">
        <div class="agent-chat-header">
            <div class="agent-chat-title">{{ __('agent_ai::app.shop.agent.title') }}</div>
            <div class="agent-chat-close" id="agent-chat-close">
                <i class="icon close-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </i>
            </div>
        </div>
        <div class="agent-chat-messages" id="agent-chat-messages">
            <div class="agent-message">
                <div class="agent-message-content">
                    {{ __('agent_ai::app.shop.agent.welcome_message') }}
                </div>
            </div>
        </div>
        <div class="agent-chat-input">
            <form id="agent-chat-form">
                <div class="control-group">
                    <input
                        type="text"
                        class="control"
                        id="agent-prompt"
                        name="prompt"
                        placeholder="{{ __('agent_ai::app.shop.agent.prompt_placeholder') }}"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="icon send-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </i>
                </button>
            </form>
        </div>
    </div>
</div>

<style>
    .agent-chat-bubble-container {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
    }

    /* Position variants */
    .agent-chat-bubble-container.bottom-left {
        right: auto;
        left: 20px;
    }

    .agent-chat-bubble-container.top-right {
        bottom: auto;
        top: 20px;
    }

    .agent-chat-bubble-container.top-left {
        bottom: auto;
        top: 20px;
        right: auto;
        left: 20px;
    }

    .agent-chat-bubble-button {
        display: flex;
        align-items: center;
        background-color: #0041ff;
        border-radius: 30px;
        cursor: pointer;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease;
        padding: 12px 20px;
    }

    .agent-chat-bubble-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
    }

    .agent-chat-bubble-button .chat-icon {
        color: white;
        margin-right: 8px;
    }

    .agent-chat-bubble-label {
        color: white;
        font-weight: 500;
        font-size: 14px;
    }

    .agent-chat-window {
        position: absolute;
        bottom: 80px;
        right: 0;
        width: 350px;
        height: 500px;
        background-color: white;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        display: none;
        transition: all 0.3s ease;
    }

    /* Position variants for chat window */
    .agent-chat-window.bottom-left {
        right: auto;
        left: 0;
    }

    .agent-chat-window.top-right {
        bottom: auto;
        top: 80px;
    }

    .agent-chat-window.top-left {
        bottom: auto;
        top: 80px;
        right: auto;
        left: 0;
    }

    .agent-chat-window.active {
        display: flex;
    }

    .agent-chat-header {
        padding: 15px;
        background-color: #0041ff;
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .agent-chat-title {
        font-weight: bold;
    }

    .agent-chat-close {
        cursor: pointer;
    }

    .agent-chat-close .close-icon {
        color: white;
    }

    .agent-chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 15px;
        background-color: #f9f9f9;
    }

    .agent-chat-input {
        padding: 10px;
        background-color: white;
        border-top: 1px solid #eee;
    }

    .agent-chat-input form {
        display: flex;
        gap: 10px;
    }

    .agent-chat-input .control-group {
        flex: 1;
        margin-bottom: 0;
    }

    .agent-chat-input .btn {
        padding: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .agent-message, .user-message {
        margin-bottom: 15px;
        display: flex;
    }

    .agent-message {
        justify-content: flex-start;
    }

    .user-message {
        justify-content: flex-end;
    }

    .agent-message-content, .user-message-content {
        padding: 10px 15px;
        border-radius: 18px;
        max-width: 80%;
        word-wrap: break-word;
    }

    .agent-message-content {
        background-color: #e6f2ff;
        border-bottom-left-radius: 5px;
    }

    .user-message-content {
        background-color: #dcf8c6;
        border-bottom-right-radius: 5px;
    }

    .agent-loading .agent-message-content {
        background-color: #f0f0f0;
        font-style: italic;
    }

    .agent-error .agent-message-content {
        background-color: #ffebee;
        color: #d32f2f;
    }

    /* Responsive adjustments */
    @media (max-width: 480px) {
        .agent-chat-window {
            width: 300px;
            right: 0;
            bottom: 70px;
        }

        .agent-chat-bubble-button {
            padding: 10px 16px;
        }

        .agent-chat-bubble-label {
            font-size: 12px;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const chatBubbleButton = document.getElementById('agent-chat-bubble-button');
        const chatWindow = document.getElementById('agent-chat-window');
        const chatClose = document.getElementById('agent-chat-close');
        const chatForm = document.getElementById('agent-chat-form');
        const chatMessages = document.getElementById('agent-chat-messages');
        const promptInput = document.getElementById('agent-prompt');

        // Toggle chat window
        chatBubbleButton.addEventListener('click', function() {
            chatWindow.classList.toggle('active');
            if (chatWindow.classList.contains('active')) {
                promptInput.focus();

                // Scroll to bottom of messages
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        });

        // Close chat window
        chatClose.addEventListener('click', function() {
            chatWindow.classList.remove('active');
        });

        // Handle form submission
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const prompt = promptInput.value.trim();

            if (!prompt) return;

            // Add user message to chat
            addMessage(prompt, 'user');

            // Clear input
            promptInput.value = '';

            // Show loading indicator
            addMessage('Thinking...', 'agent', 'agent-loading');

            // Send request to server
            fetch('{{ route('agent_ai.process') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ prompt })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                // Remove loading message
                const loadingMessage = document.querySelector('.agent-loading');
                if (loadingMessage) {
                    loadingMessage.remove();
                }

                // Add response to chat
                addMessage(data.response, 'agent');
            })
            .catch(error => {
                // Remove loading message
                const loadingMessage = document.querySelector('.agent-loading');
                if (loadingMessage) {
                    loadingMessage.remove();
                }

                // Add error message
                addMessage('Sorry, something went wrong. Please try again.', 'agent', 'agent-error');
                console.error('Error:', error);
            });
        });

        function addMessage(message, type, className = '') {
            const messageDiv = document.createElement('div');
            messageDiv.className = `${type}-message ${className}`;

            const contentDiv = document.createElement('div');
            contentDiv.className = `${type}-message-content`;
            contentDiv.textContent = message;

            messageDiv.appendChild(contentDiv);
            chatMessages.appendChild(messageDiv);

            // Scroll to bottom
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Save chat history to session storage
        function saveChat() {
            const messages = chatMessages.innerHTML;
            sessionStorage.setItem('agentAIChatHistory', messages);
        }

        // Load chat history from session storage
        function loadChat() {
            const savedChat = sessionStorage.getItem('agentAIChatHistory');
            if (savedChat) {
                chatMessages.innerHTML = savedChat;
            }
        }

        // Save chat when window is closed or refreshed
        window.addEventListener('beforeunload', saveChat);

        // Load chat when page is loaded
        loadChat();
    });
</script>