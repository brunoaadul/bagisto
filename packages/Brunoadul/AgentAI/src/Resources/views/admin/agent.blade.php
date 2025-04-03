@extends('admin::layouts.content')

@section('page_title')
    {{ __('agent_ai::app.admin.agent.title') }}
@endsection

@section('content')
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h1>{{ __('agent_ai::app.admin.agent.title') }}</h1>
            </div>
        </div>

        <div class="page-content">
            <div class="agent-container">
                <div class="agent-chat-container" id="agent-chat-container">
                    <div class="agent-chat-messages" id="agent-chat-messages">
                        <div class="agent-message">
                            <div class="agent-message-content">
                                {{ __('agent_ai::app.admin.agent.welcome_message') }}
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
                                    placeholder="{{ __('agent_ai::app.admin.agent.prompt_placeholder') }}"
                                    required
                                >
                            </div>
                            
                            <div class="control-group">
                                <input 
                                    type="number" 
                                    class="control" 
                                    id="customer-id" 
                                    name="customer_id" 
                                    placeholder="{{ __('agent_ai::app.admin.agent.customer_id_placeholder') }}"
                                >
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                {{ __('agent_ai::app.admin.agent.send_button') }}
                            </button>
                        </form>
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
            const customerIdInput = document.getElementById('customer-id');
            
            chatForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const prompt = promptInput.value.trim();
                const customerId = customerIdInput.value.trim();
                
                if (!prompt) return;
                
                // Add user message to chat
                addMessage(prompt, 'user');
                
                // Clear prompt input
                promptInput.value = '';
                
                // Show loading indicator
                addMessage('Thinking...', 'agent', 'agent-loading');
                
                // Prepare request data
                const requestData = { prompt };
                if (customerId) {
                    requestData.customer_id = parseInt(customerId);
                }
                
                // Send request to server
                fetch('{{ route('admin.agent_ai.process') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(requestData)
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
            margin-bottom: 0;
        }
        
        .agent-chat-input .control-group:first-child {
            flex: 1;
        }
        
        .agent-chat-input .control-group:nth-child(2) {
            width: 150px;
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
@endpush@extends('admin::layouts.content')

@section('page_title')
    {{ __('agent_ai::app.admin.agent.title') }}
@endsection

@section('content')
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h1>{{ __('agent_ai::app.admin.agent.title') }}</h1>
            </div>
        </div>

        <div class="page-content">
            <div class="agent-container">
                <div class="agent-chat-container" id="agent-chat-container">
                    <div class="agent-chat-messages" id="agent-chat-messages">
                        <div class="agent-message">
                            <div class="agent-message-content">
                                {{ __('agent_ai::app.admin.agent.welcome_message') }}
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
                                    placeholder="{{ __('agent_ai::app.admin.agent.prompt_placeholder') }}"
                                    required
                                >
                            </div>
                            
                            <div class="control-group">
                                <input 
                                    type="number" 
                                    class="control" 
                                    id="customer-id" 
                                    name="customer_id" 
                                    placeholder="{{ __('agent_ai::app.admin.agent.customer_id_placeholder') }}"
                                >
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                {{ __('agent_ai::app.admin.agent.send_button') }}
                            </button>
                        </form>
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
            const customerIdInput = document.getElementById('customer-id');
            
            chatForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const prompt = promptInput.value.trim();
                const customerId = customerIdInput.value.trim();
                
                if (!prompt) return;
                
                // Add user message to chat
                addMessage(prompt, 'user');
                
                // Clear prompt input
                promptInput.value = '';
                
                // Show loading indicator
                addMessage('Thinking...', 'agent', 'agent-loading');
                
                // Prepare request data
                const requestData = { prompt };
                if (customerId) {
                    requestData.customer_id = parseInt(customerId);
                }
                
                // Send request to server
                fetch('{{ route('admin.agent_ai.process') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(requestData)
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
            margin-bottom: 0;
        }
        
        .agent-chat-input .control-group:first-child {
            flex: 1;
        }
        
        .agent-chat-input .control-group:nth-child(2) {
            width: 150px;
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