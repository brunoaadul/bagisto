@extends('shop::layouts.master')

@section('page_title')
    {{ __('agent_ai::app.shop.agent.title') }}
@endsection

@section('content-wrapper')
    <div class="account-layout">
        <div class="account-head mb-15">
            <span class="back-icon">
                <a href="{{ route('shop.customer.profile.index') }}">
                    <i class="icon icon-menu-back"></i>
                </a>
            </span>

            <span class="account-heading">{{ __('agent_ai::app.shop.agent.title') }}</span>

            <span></span>
        </div>

        <div class="account-content">
            <div class="account-layout">
                <div class="account-items-list">
                    <div class="account-table-content">
                        <div class="agent-container">
                            <div class="agent-chat-container" id="agent-chat-container">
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
                                            {{ __('agent_ai::app.shop.agent.send_button') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const chatForm = document.getElementById('agent-chat-form');
            const chatMessages = document.getElementById('agent-chat-messages');
            const promptInput = document.getElementById('agent-prompt');
            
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
                .then(response => response.json())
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
        });
    </script>
@endpush

@push('css')
    <style>
        .agent-container {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .agent-chat-container {
            display: flex;
            flex-direction: column;
            height: 600px;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .agent-chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background-color: #f9f9f9;
        }
        
        .agent-chat-input {
            padding: 15px;
            background-color: #fff;
            border-top: 1px solid #ddd;
        }
        
        .agent-chat-input form {
            display: flex;
            gap: 10px;
        }
        
        .agent-chat-input .control-group {
            flex: 1;
            margin-bottom: 0;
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
            max-width: 70%;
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
    </style>
@endpush@extends('shop::layouts.master')

@section('page_title')
    {{ __('agent_ai::app.shop.agent.title') }}
@endsection

@section('content-wrapper')
    <div class="account-layout">
        <div class="account-head mb-15">
            <span class="back-icon">
                <a href="{{ route('shop.customer.profile.index') }}">
                    <i class="icon icon-menu-back"></i>
                </a>
            </span>

            <span class="account-heading">{{ __('agent_ai::app.shop.agent.title') }}</span>

            <span></span>
        </div>

        <div class="account-content">
            <div class="account-layout">
                <div class="account-items-list">
                    <div class="account-table-content">
                        <div class="agent-container">
                            <div class="agent-chat-container" id="agent-chat-container">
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
                                            {{ __('agent_ai::app.shop.agent.send_button') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const chatForm = document.getElementById('agent-chat-form');
            const chatMessages = document.getElementById('agent-chat-messages');
            const promptInput = document.getElementById('agent-prompt');
            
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
                .then(response => response.json())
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
        });
    </script>
@endpush

@push('css')
    <style>
        .agent-container {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .agent-chat-container {
            display: flex;
            flex-direction: column;
            height: 600px;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .agent-chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background-color: #f9f9f9;
        }
        
        .agent-chat-input {
            padding: 15px;
            background-color: #fff;
            border-top: 1px solid #ddd;
        }
        
        .agent-chat-input form {
            display: flex;
            gap: 10px;
        }
        
        .agent-chat-input .control-group {
            flex: 1;
            margin-bottom: 0;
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
            max-width: 70%;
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
    </style>
@endpush