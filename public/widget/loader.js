(function() {
    'use strict';
    
    // Get script tag and configuration
    const script = document.currentScript || document.querySelector('script[src*="loader.js"]');
    const config = {
        siteId: script.getAttribute('data-notetaker-site-id') || 'localhost',
        theme: script.getAttribute('data-notetaker-theme') || 'light',
        position: script.getAttribute('data-notetaker-position') || 'bottom-right',
        primaryColor: script.getAttribute('data-notetaker-primary-color') || '#667eea',
        apiUrl: script.getAttribute('data-notetaker-api-url') || '/api'
    };
    
    // Fetch site-specific configuration with cache busting
    fetch(`${config.apiUrl}/widget/config?site_id=${config.siteId}&_=${Date.now()}`)
        .then(response => {
            if (!response.ok) throw new Error('Failed to fetch config');
            return response.json();
        })
        .then(siteConfig => {
            console.log('Loaded widget config:', siteConfig);
            
            // Update config with server values
            Object.assign(config, {
                primaryColor: siteConfig.primaryColor || config.primaryColor,
                theme: siteConfig.theme || config.theme,
                position: siteConfig.position || config.position,
                greeting: siteConfig.greeting || 'Hello! How can I help you today?'
            });
            
            // Recreate widget with new config
            const existingWidget = document.getElementById('notetaker-widget');
            if (existingWidget) {
                existingWidget.remove();
            }
            
            // Add a small delay to ensure DOM is ready
            setTimeout(createWidget, 50);
        })
        .catch(error => {
            console.error('Error loading widget config:', error);
            // Fallback to default config
            createWidget();
        });
    
    // Create widget container
    function createWidget() {
        console.log('Creating widget with config:', config);
        
        const widgetContainer = document.createElement('div');
        widgetContainer.id = 'notetaker-widget';
        widgetContainer.setAttribute('data-theme', config.theme);
        widgetContainer.setAttribute('data-position', config.position);
        
        // Generate dynamic CSS
        const style = document.createElement('style');
        style.textContent = `
            :root {
                --primary-color: ${config.primaryColor};
                --primary-hover: ${adjustColor(config.primaryColor, -20)};
                --primary-active: ${adjustColor(config.primaryColor, -40)};
            }
            .notetaker-widget-button {
                background-color: ${config.primaryColor};
            }
            .notetaker-widget-button:hover {
                background-color: ${adjustColor(config.primaryColor, -20)};
            }
        `;
        document.head.appendChild(style);
        
        widgetContainer.innerHTML = `
            <div class="notetaker-widget-button" onclick="NoteTakerWidget.toggle()">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2C6.48 2 2 6.48 2 12C2 13.54 2.36 14.99 3.01 16.28L2 22L7.72 20.99C9.01 21.64 10.46 22 12 22C17.52 22 22 17.52 22 12C22 6.48 17.52 2 12 2Z" fill="currentColor"/>
                </svg>
            </div>
            <div class="notetaker-widget-chat" style="display: none;">
                <div class="notetaker-widget-header">
                    <h3>Chat Support</h3>
                    <button onclick="NoteTakerWidget.close()">&times;</button>
                </div>
                <div class="notetaker-widget-messages" id="notetaker-messages">
                    <div class="notetaker-message bot">
                        <div class="message-content">${config.greeting || 'Hello! How can I help you today?'}</div>
                    </div>
                </div>
                <div class="notetaker-widget-input">
                    <input type="text" id="notetaker-input" placeholder="Type your message..." onkeypress="NoteTakerWidget.handleKeyPress(event)">
                    <button onclick="NoteTakerWidget.sendMessage()">Send</button>
                </div>
            </div>
        `;
        
        // Add styles
        const styles = `
            #notetaker-widget {
                position: fixed;
                ${config.position.includes('right') ? 'right: 20px;' : 'left: 20px;'}
                ${config.position.includes('bottom') ? 'bottom: 20px;' : 'top: 20px;'}
                z-index: 10000;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            }
            
            .notetaker-widget-button {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                background: ${config.primaryColor};
                color: white;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transition: all 0.3s ease;
            }
            
            .notetaker-widget-button:hover {
                transform: scale(1.1);
            }
            
            .notetaker-widget-chat {
                width: 350px;
                height: 500px;
                background: white;
                border-radius: 12px;
                box-shadow: 0 8px 32px rgba(0,0,0,0.1);
                display: flex;
                flex-direction: column;
                margin-bottom: 10px;
            }
            
            .notetaker-widget-header {
                padding: 16px;
                background: ${config.primaryColor};
                color: white;
                border-radius: 12px 12px 0 0;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .notetaker-widget-header h3 {
                margin: 0;
                font-size: 16px;
            }
            
            .notetaker-widget-header button {
                background: none;
                border: none;
                color: white;
                font-size: 24px;
                cursor: pointer;
                padding: 0;
                width: 24px;
                height: 24px;
            }
            
            .notetaker-widget-messages {
                flex: 1;
                padding: 16px;
                overflow-y: auto;
            }
            
            .notetaker-message {
                margin-bottom: 12px;
                display: flex;
            }
            
            .notetaker-message.bot .message-content {
                background: #f1f3f4;
                color: #333;
                margin-right: 40px;
            }
            
            .notetaker-message.user .message-content {
                background: ${config.primaryColor};
                color: white;
                margin-left: 40px;
                margin-left: auto;
            }
            
            .message-content {
                padding: 8px 12px;
                border-radius: 18px;
                max-width: 80%;
                word-wrap: break-word;
            }
            
            .notetaker-widget-input {
                padding: 16px;
                border-top: 1px solid #eee;
                display: flex;
                gap: 8px;
            }
            
            .notetaker-widget-input input {
                flex: 1;
                padding: 8px 12px;
                border: 1px solid #ddd;
                border-radius: 20px;
                outline: none;
            }
            
            .notetaker-widget-input button {
                padding: 8px 16px;
                background: ${config.primaryColor};
                color: white;
                border: none;
                border-radius: 20px;
                cursor: pointer;
            }
        `;
        
        const styleSheet = document.createElement('style');
        styleSheet.textContent = styles;
        document.head.appendChild(styleSheet);
        document.body.appendChild(widgetContainer);
    }
    
    // Widget API
    window.NoteTakerWidget = {
        isOpen: false,
        
        toggle: function() {
            this.isOpen ? this.close() : this.open();
        },
        
        open: function() {
            const chat = document.querySelector('.notetaker-widget-chat');
            if (chat) {
                chat.style.display = 'flex';
                this.isOpen = true;
            }
        },
        
        close: function() {
            const chat = document.querySelector('.notetaker-widget-chat');
            if (chat) {
                chat.style.display = 'none';
                this.isOpen = false;
            }
        },
        
        sendMessage: function(message) {
            const input = document.getElementById('notetaker-input');
            const messagesContainer = document.getElementById('notetaker-messages');
            
            if (!message) {
                message = input.value.trim();
            }
            
            if (!message) return;
            
            // Add user message
            const userMessage = document.createElement('div');
            userMessage.className = 'notetaker-message user';
            userMessage.innerHTML = `<div class="message-content">${message}</div>`;
            messagesContainer.appendChild(userMessage);
            
            // Clear input
            if (input) input.value = '';
            
            // Scroll to bottom
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
            
            // Send to real API
            fetch(`${config.apiUrl}/chat`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    message: message,
                    site_id: config.siteId,
                    conversation_id: null
                })
            })
            .then(response => response.json())
            .then(data => {
                const botMessage = document.createElement('div');
                botMessage.className = 'notetaker-message bot';
                botMessage.innerHTML = `<div class="message-content">${data.response || 'Sorry, I could not process your request.'}</div>`;
                messagesContainer.appendChild(botMessage);
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            })
            .catch(error => {
                const botMessage = document.createElement('div');
                botMessage.className = 'notetaker-message bot';
                botMessage.innerHTML = `<div class="message-content">Sorry, I'm having trouble connecting. Please try again later.</div>`;
                messagesContainer.appendChild(botMessage);
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            });
        },
        
        handleKeyPress: function(event) {
            if (event.key === 'Enter') {
                this.sendMessage();
            }
        }
    };
    
    // Helper function to adjust color brightness
    function adjustColor(color, amount) {
        return '#' + color.replace(/^#/, '').replace(/../g, 
            color => ('0' + Math.min(255, Math.max(0, parseInt(color, 16) + amount)).toString(16)).substr(-2)
        );
    }
    
    // Initialize widget when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            // Small delay to ensure all styles are loaded
            setTimeout(createWidget, 100);
        });
    } else {
        setTimeout(createWidget, 100);
    }
})();
