// State management for the chat widget

import type { WidgetState, WidgetEvent, WidgetConfig, ChatMessage, ChatSession } from '@/widget/types';
import { generateSessionId } from '@/widget/utils/uuid';
import { storage } from '@/widget/utils/storage';

export class WidgetStateManager {
  private state: WidgetState;
  private listeners: Set<(state: WidgetState) => void> = new Set();

  constructor(config: WidgetConfig) {
    this.state = {
      isOpen: false,
      isMinimized: false,
      isLoading: false,
      session: this.loadSession(config.siteId),
      config,
      error: null,
      consentStatus: storage.getItem(`consent_${config.siteId}`, null)
    };
  }

  private loadSession(siteId: string): ChatSession | null {
    const sessionData = storage.getItem(`session_${siteId}`, null);
    if (sessionData) {
      return {
        ...sessionData,
        messages: sessionData.messages.map((msg: any) => ({
          ...msg,
          timestamp: new Date(msg.timestamp)
        })),
        lastActivity: new Date(sessionData.lastActivity)
      };
    }
    return null;
  }

  private saveSession(): void {
    if (this.state.session) {
      storage.setItem(`session_${this.state.config.siteId}`, this.state.session);
    }
  }

  private saveConsent(): void {
    if (this.state.consentStatus) {
      storage.setItem(`consent_${this.state.config.siteId}`, this.state.consentStatus);
    }
  }

  getState(): WidgetState {
    return { ...this.state };
  }

  subscribe(listener: (state: WidgetState) => void): () => void {
    this.listeners.add(listener);
    return () => this.listeners.delete(listener);
  }

  private emit(): void {
    this.listeners.forEach(listener => listener(this.getState()));
  }

  dispatch(event: WidgetEvent): void {
    const prevState = { ...this.state };

    switch (event.type) {
      case 'TOGGLE_WIDGET':
        this.state.isOpen = !this.state.isOpen;
        if (this.state.isOpen && !this.state.session) {
          this.state.session = this.createNewSession();
        }
        break;

      case 'MINIMIZE_WIDGET':
        this.state.isMinimized = !this.state.isMinimized;
        break;

      case 'SEND_MESSAGE':
        if (this.state.session) {
          const userMessage: ChatMessage = {
            id: `msg_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`,
            role: 'user',
            content: event.payload.message,
            timestamp: new Date()
          };
          this.state.session.messages.push(userMessage);
          this.state.session.lastActivity = new Date();
          this.state.isLoading = true;
          this.saveSession();
        }
        break;

      case 'RECEIVE_MESSAGE':
        if (this.state.session) {
          this.state.session.messages.push(event.payload.message);
          this.state.session.lastActivity = new Date();
          this.state.isLoading = false;
          this.saveSession();
        }
        break;

      case 'SET_LOADING':
        this.state.isLoading = event.payload.isLoading;
        break;

      case 'SET_ERROR':
        this.state.error = event.payload.error;
        this.state.isLoading = false;
        break;

      case 'SET_CONSENT':
        this.state.consentStatus = event.payload.consent ? 'accepted' : 'declined';
        if (this.state.session) {
          this.state.session.consentGiven = event.payload.consent;
          this.saveSession();
        }
        this.saveConsent();
        break;

      case 'CLEAR_CHAT':
        if (this.state.session) {
          this.state.session.messages = [];
          this.saveSession();
        }
        break;

      case 'UPDATE_CONFIG':
        this.state.config = { ...this.state.config, ...event.payload.config };
        break;
    }

    this.emit();
  }

  private createNewSession(): ChatSession {
    const session: ChatSession = {
      sessionId: generateSessionId(),
      messages: [],
      isActive: true,
      lastActivity: new Date(),
      consentGiven: this.state.consentStatus === 'accepted'
    };

    // Add welcome message if configured
    if (this.state.config.features?.welcomeMessage) {
      session.messages.push({
        id: `welcome_${Date.now()}`,
        role: 'assistant',
        content: this.state.config.features.welcomeMessage,
        timestamp: new Date()
      });
    }

    return session;
  }

  destroy(): void {
    this.listeners.clear();
  }
}