// Main widget class that orchestrates all components

import type { WidgetConfig, ChatMessage, ApiRequest } from '@/widget/types';
import { WidgetStateManager } from './state';
import { ChatAPIClient } from '@/widget/api/client';
import { WidgetRenderer } from '@/widget/components/renderer';
import { ThemeManager } from '@/widget/utils/theme';

export class ChatWidget {
  private stateManager: WidgetStateManager;
  private apiClient: ChatAPIClient;
  private renderer: WidgetRenderer;
  private themeManager: ThemeManager;
  private container: HTMLElement | null = null;

  constructor(config: WidgetConfig, container?: HTMLElement | string) {
    this.stateManager = new WidgetStateManager(config);
    this.apiClient = new ChatAPIClient(config);
    this.themeManager = new ThemeManager(config.theme);
    this.renderer = new WidgetRenderer(this.stateManager, this.themeManager);

    // Set up container
    if (container) {
      if (typeof container === 'string') {
        this.container = document.querySelector(container);
      } else {
        this.container = container;
      }
    } else {
      this.container = document.body;
    }

    this.init();
  }

  private init(): void {
    this.setupEventHandlers();
    this.render();
    
    // Check for required consent
    const state = this.stateManager.getState();
    if (state.config.privacy?.enableGDPRConsent && !state.consentStatus) {
      this.stateManager.dispatch({ type: 'SET_CONSENT', payload: { consent: false } });
    }
  }

  private setupEventHandlers(): void {
    this.stateManager.subscribe((state) => {
      this.renderer.render(state);
    });

    this.renderer.onSendMessage = async (message: string) => {
      await this.sendMessage(message);
    };

    this.renderer.onToggleWidget = () => {
      this.stateManager.dispatch({ type: 'TOGGLE_WIDGET' });
    };

    this.renderer.onMinimizeWidget = () => {
      this.stateManager.dispatch({ type: 'MINIMIZE_WIDGET' });
    };

    this.renderer.onClearChat = () => {
      this.stateManager.dispatch({ type: 'CLEAR_CHAT' });
    };

    this.renderer.onGiveConsent = (consent: boolean) => {
      this.stateManager.dispatch({ type: 'SET_CONSENT', payload: { consent } });
      
      // Send consent to API
      const state = this.stateManager.getState();
      if (state.session) {
        this.apiClient.updateConsent(
          state.session.sessionId,
          state.config.siteId,
          consent
        );
      }
    };

    this.renderer.onSendFeedback = (messageId: string, rating: 'up' | 'down', comment?: string) => {
      const state = this.stateManager.getState();
      if (state.session) {
        this.apiClient.sendFeedback(state.session.sessionId, rating, comment);
      }
    };
  }

  private async sendMessage(message: string): Promise<void> {
    const state = this.stateManager.getState();
    
    if (!state.session) {
      this.stateManager.dispatch({ type: 'SET_ERROR', payload: { error: 'No active session' } });
      return;
    }

    // Check message length
    const maxLength = state.config.features?.maxMessageLength || 2000;
    if (message.length > maxLength) {
      this.stateManager.dispatch({ 
        type: 'SET_ERROR', 
        payload: { error: `Message too long. Maximum ${maxLength} characters allowed.` } 
      });
      return;
    }

    // Clear any existing error
    this.stateManager.dispatch({ type: 'SET_ERROR', payload: { error: null } });
    
    // Add user message to chat
    this.stateManager.dispatch({ type: 'SEND_MESSAGE', payload: { message } });

    try {
      const request: ApiRequest = {
        message,
        session_id: state.session.sessionId,
        site_id: state.config.siteId,
        locale: state.config.locale
      };

      const response = await this.apiClient.sendMessage(request);

      // Create assistant message
      const assistantMessage: ChatMessage = {
        id: `msg_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`,
        role: 'assistant',
        content: response.answer_md,
        contentMd: response.answer_md,
        timestamp: new Date(),
        citations: response.citations,
        confidence: response.confidence
      };

      this.stateManager.dispatch({ 
        type: 'RECEIVE_MESSAGE', 
        payload: { message: assistantMessage } 
      });

    } catch (error) {
      const errorMessage = error instanceof Error ? error.message : 'Failed to send message';
      this.stateManager.dispatch({ type: 'SET_ERROR', payload: { error: errorMessage } });
    }
  }

  private render(): void {
    if (!this.container) {
      console.error('ChatWidget: No container found');
      return;
    }

    this.renderer.mount(this.container);
  }

  // Public API methods
  open(): void {
    const state = this.stateManager.getState();
    if (!state.isOpen) {
      this.stateManager.dispatch({ type: 'TOGGLE_WIDGET' });
    }
  }

  close(): void {
    const state = this.stateManager.getState();
    if (state.isOpen) {
      this.stateManager.dispatch({ type: 'TOGGLE_WIDGET' });
    }
  }

  toggle(): void {
    this.stateManager.dispatch({ type: 'TOGGLE_WIDGET' });
  }

  minimize(): void {
    this.stateManager.dispatch({ type: 'MINIMIZE_WIDGET' });
  }

  clearChat(): void {
    this.stateManager.dispatch({ type: 'CLEAR_CHAT' });
  }

  updateConfig(config: Partial<WidgetConfig>): void {
    this.stateManager.dispatch({ type: 'UPDATE_CONFIG', payload: { config } });
    
    if (config.theme) {
      this.themeManager.updateTheme(config.theme);
    }
  }

  destroy(): void {
    this.apiClient.cancelRequest();
    this.stateManager.destroy();
    this.renderer.unmount();
  }

  // Getters
  get state() {
    return this.stateManager.getState();
  }

  get isOpen() {
    return this.stateManager.getState().isOpen;
  }

  get isMinimized() {
    return this.stateManager.getState().isMinimized;
  }
}