// DOM renderer for the chat widget interface

import type { WidgetState, ChatMessage } from '@/widget/types';
import { WidgetStateManager } from '@/widget/core/state';
import { ThemeManager } from '@/widget/utils/theme';

export class WidgetRenderer {
  private stateManager: WidgetStateManager;
  private themeManager: ThemeManager;
  private container: HTMLElement | null = null;
  private widgetElement: HTMLElement | null = null;
  
  // Event handlers - to be set by parent widget
  public onSendMessage: ((message: string) => void) | null = null;
  public onToggleWidget: (() => void) | null = null;
  public onMinimizeWidget: (() => void) | null = null;
  public onClearChat: (() => void) | null = null;
  public onGiveConsent: ((consent: boolean) => void) | null = null;
  public onSendFeedback: ((messageId: string, rating: 'up' | 'down', comment?: string) => void) | null = null;

  constructor(stateManager: WidgetStateManager, themeManager: ThemeManager) {
    this.stateManager = stateManager;
    this.themeManager = themeManager;
  }

  mount(container: HTMLElement): void {
    this.container = container;
    this.render(this.stateManager.getState());
  }

  unmount(): void {
    if (this.widgetElement) {
      this.widgetElement.remove();
      this.widgetElement = null;
    }
    this.container = null;
    this.themeManager.destroy();
  }

  render(state: WidgetState): void {
    if (!this.container) return;

    if (!this.widgetElement) {
      this.createWidget(state);
    } else {
      this.updateWidget(state);
    }
  }

  private createWidget(state: WidgetState): void {
    if (!this.container) return;

    this.widgetElement = document.createElement('div');
    this.widgetElement.className = 'chat-widget';
    this.widgetElement.innerHTML = this.getWidgetHTML(state);
    
    // Set position based on config
    const positionClass = this.getPositionClass(state.config.position?.placement || 'bottom-right');
    this.widgetElement.classList.add(positionClass);

    this.container.appendChild(this.widgetElement);
    this.attachEventListeners(state);
  }

  private updateWidget(state: WidgetState): void {
    if (!this.widgetElement) return;

    // Update widget content
    this.widgetElement.innerHTML = this.getWidgetHTML(state);
    this.attachEventListeners(state);

    // Update classes based on state
    const windowElement = this.widgetElement.querySelector('.chat-widget-window') as HTMLElement;
    if (windowElement) {
      windowElement.classList.toggle('open', state.isOpen);
      windowElement.classList.toggle('minimized', state.isMinimized);
    }
  }

  private getPositionClass(placement: string): string {
    return `chat-widget-container position-${placement}`;
  }

  private getWidgetHTML(state: WidgetState): string {
    const triggerIcon = state.isOpen ? '×' : '💬';
    const messages = state.session?.messages || [];
    const showConsent = state.config.privacy?.enableGDPRConsent && !state.consentStatus;

    return `
      <div class="chat-widget-container">
        ${this.getTriggerHTML(triggerIcon)}
        ${state.isOpen ? this.getWindowHTML(state, messages, showConsent) : ''}
      </div>
    `;
  }

  private getTriggerHTML(icon: string): string {
    return `
      <button class="chat-widget-trigger" data-action="toggle">
        ${icon}
      </button>
    `;
  }

  private getWindowHTML(state: WidgetState, messages: ChatMessage[], showConsent: boolean): string {
    return `
      <div class="chat-widget-window open">
        ${this.getHeaderHTML(state)}
        ${this.getMessagesHTML(messages, state)}
        ${state.error ? this.getErrorHTML(state.error) : ''}
        ${showConsent ? this.getConsentHTML(state) : this.getInputHTML(state)}
      </div>
    `;
  }

  private getHeaderHTML(state: WidgetState): string {
    const title = state.config.features?.welcomeMessage?.split('\n')[0] || 'Chat Support';
    
    return `
      <div class="chat-widget-header">
        <div class="chat-widget-header-title">${this.escapeHtml(title)}</div>
        <div class="chat-widget-header-actions">
          <button class="chat-widget-header-button" data-action="minimize" title="Minimize">
            −
          </button>
          <button class="chat-widget-header-button" data-action="close" title="Close">
            ×
          </button>
        </div>
      </div>
    `;
  }

  private getMessagesHTML(messages: ChatMessage[], state: WidgetState): string {
    const messagesHTML = messages.map(msg => this.getMessageHTML(msg)).join('');
    const typingHTML = state.isLoading ? this.getTypingHTML() : '';

    return `
      <div class="chat-widget-messages">
        ${messagesHTML}
        ${typingHTML}
      </div>
    `;
  }

  private getMessageHTML(message: ChatMessage): string {
    const timeStr = this.formatTime(message.timestamp);
    const content = this.formatMessageContent(message.content);
    
    return `
      <div class="chat-widget-message ${message.role}" data-message-id="${message.id}">
        <div class="chat-widget-message-content">
          ${content}
        </div>
        <div class="chat-widget-message-time">${timeStr}</div>
        ${message.role === 'assistant' ? this.getFeedbackHTML(message.id) : ''}
      </div>
    `;
  }

  private getFeedbackHTML(messageId: string): string {
    return `
      <div class="chat-widget-message-feedback">
        <button class="chat-widget-feedback-button" data-action="feedback" data-message-id="${messageId}" data-rating="up" title="Helpful">
          👍
        </button>
        <button class="chat-widget-feedback-button" data-action="feedback" data-message-id="${messageId}" data-rating="down" title="Not helpful">
          👎
        </button>
      </div>
    `;
  }

  private getTypingHTML(): string {
    return `
      <div class="chat-widget-typing">
        <span>AI is typing</span>
        <div class="chat-widget-typing-dots">
          <span>.</span><span>.</span><span>.</span>
        </div>
      </div>
    `;
  }

  private getErrorHTML(error: string): string {
    return `
      <div class="chat-widget-error">
        ${this.escapeHtml(error)}
      </div>
    `;
  }

  private getConsentHTML(state: WidgetState): string {
    const message = state.config.privacy?.consentMessage || 
      'We use cookies and collect data to improve your experience. Do you consent to data processing?';
    
    return `
      <div class="chat-widget-consent">
        <p>${this.escapeHtml(message)}</p>
        <div class="chat-widget-consent-actions">
          <button class="chat-widget-consent-button" data-action="consent" data-consent="true">
            Accept
          </button>
          <button class="chat-widget-consent-button secondary" data-action="consent" data-consent="false">
            Decline
          </button>
        </div>
      </div>
    `;
  }

  private getInputHTML(state: WidgetState): string {
    const placeholder = state.config.features?.placeholder || 'Type your message...';
    const disabled = state.isLoading || !state.session ? 'disabled' : '';
    
    return `
      <div class="chat-widget-input-container">
        <textarea 
          class="chat-widget-input" 
          placeholder="${this.escapeHtml(placeholder)}"
          rows="1"
          ${disabled}
          data-input="message"
        ></textarea>
        <button 
          class="chat-widget-send-button" 
          data-action="send"
          ${disabled}
        >
          ${state.isLoading ? '...' : 'Send'}
        </button>
      </div>
    `;
  }

  private attachEventListeners(state: WidgetState): void {
    if (!this.widgetElement) return;

    // Toggle widget
    const triggerBtn = this.widgetElement.querySelector('[data-action="toggle"]');
    triggerBtn?.addEventListener('click', () => this.onToggleWidget?.());

    // Close widget
    const closeBtn = this.widgetElement.querySelector('[data-action="close"]');
    closeBtn?.addEventListener('click', () => this.onToggleWidget?.());

    // Minimize widget
    const minimizeBtn = this.widgetElement.querySelector('[data-action="minimize"]');
    minimizeBtn?.addEventListener('click', () => this.onMinimizeWidget?.());

    // Send message
    const sendBtn = this.widgetElement.querySelector('[data-action="send"]') as HTMLButtonElement;
    const messageInput = this.widgetElement.querySelector('[data-input="message"]') as HTMLTextAreaElement;

    if (sendBtn && messageInput) {
      const sendMessage = () => {
        const message = messageInput.value.trim();
        if (message && !state.isLoading) {
          this.onSendMessage?.(message);
          messageInput.value = '';
          messageInput.style.height = 'auto';
        }
      };

      sendBtn.addEventListener('click', sendMessage);
      
      messageInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
          e.preventDefault();
          sendMessage();
        }
      });

      // Auto-resize textarea
      messageInput.addEventListener('input', () => {
        messageInput.style.height = 'auto';
        messageInput.style.height = Math.min(messageInput.scrollHeight, 100) + 'px';
      });
    }

    // Consent buttons
    const consentButtons = this.widgetElement.querySelectorAll('[data-action="consent"]');
    consentButtons.forEach(btn => {
      btn.addEventListener('click', (e) => {
        const target = e.target as HTMLElement;
        const consent = target.dataset.consent === 'true';
        this.onGiveConsent?.(consent);
      });
    });

    // Feedback buttons
    const feedbackButtons = this.widgetElement.querySelectorAll('[data-action="feedback"]');
    feedbackButtons.forEach(btn => {
      btn.addEventListener('click', (e) => {
        const target = e.target as HTMLElement;
        const messageId = target.dataset.messageId!;
        const rating = target.dataset.rating as 'up' | 'down';
        this.onSendFeedback?.(messageId, rating);
        
        // Visual feedback
        target.style.opacity = '0.5';
        (target as HTMLButtonElement).disabled = true;
      });
    });
  }

  private formatMessageContent(content: string): string {
    // Basic markdown-like formatting for links and basic formatting
    return content
      .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
      .replace(/\*(.*?)\*/g, '<em>$1</em>')
      .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>')
      .replace(/\n/g, '<br>');
  }

  private formatTime(timestamp: Date): string {
    const now = new Date();
    const diff = now.getTime() - timestamp.getTime();
    const minutes = Math.floor(diff / 60000);
    
    if (minutes < 1) return 'just now';
    if (minutes < 60) return `${minutes}m ago`;
    
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h ago`;
    
    return timestamp.toLocaleDateString();
  }

  private escapeHtml(text: string): string {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }
}