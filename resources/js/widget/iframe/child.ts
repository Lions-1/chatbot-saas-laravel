// Child iframe script for handling widget communication

import { ChatWidget } from '../core/widget';
import type { WidgetConfig } from '../types';

export interface IframeMessage {
  type: string;
  payload?: any;
  widgetId: string;
}

export class IframeChildManager {
  private widget: ChatWidget | null = null;
  private widgetId: string | null = null;
  private parentOrigin: string;

  constructor() {
    this.parentOrigin = document.referrer ? new URL(document.referrer).origin : window.location.origin;
    
    // Extract widgetId from URL parameters to fix handshake deadlock
    const urlParams = new URLSearchParams(window.location.search);
    this.widgetId = urlParams.get('widgetId');
    
    if (!this.widgetId) {
      console.error('ChatWidget Child: No widgetId found in URL parameters');
      return;
    }
    
    this.init();
  }

  private init(): void {
    this.setupMessageHandler();
    this.sendReady();
  }

  private setupMessageHandler(): void {
    window.addEventListener('message', (event) => {
      // Enhanced security: Verify origin with multiple checks
      if (!this.isValidOrigin(event.origin)) {
        console.warn('ChatWidget Child: Blocked message from invalid origin:', event.origin);
        return;
      }

      const message: IframeMessage = event.data;
      if (!this.isValidMessage(message)) {
        return;
      }

      this.handleMessage(message);
    });
  }

  private isValidOrigin(origin: string): boolean {
    // Always allow parent origin
    if (origin === this.parentOrigin) {
      return true;
    }
    
    // For development environments, also allow localhost with different ports
    if (process.env.NODE_ENV === 'development') {
      try {
        const parentHost = new URL(this.parentOrigin).hostname;
        const messageHost = new URL(origin).hostname;
        if ((parentHost === 'localhost' || parentHost === '127.0.0.1') && 
            (messageHost === 'localhost' || messageHost === '127.0.0.1')) {
          return true;
        }
      } catch (e) {
        return false;
      }
    }
    
    return false;
  }

  private isValidMessage(message: any): message is IframeMessage {
    // Basic message validation
    if (!message || typeof message !== 'object') {
      return false;
    }
    
    // Verify message has required type field
    if (!message.type || typeof message.type !== 'string') {
      return false;
    }
    
    // Whitelist allowed message types for security
    const allowedTypes = [
      'config:init',
      'config:update',
      'widget:open',
      'widget:close',
      'widget:toggle'
    ];
    
    return allowedTypes.includes(message.type);
  }

  private handleMessage(message: IframeMessage): void {
    switch (message.type) {
      case 'config:init':
        this.handleInit(message.payload);
        break;
        
      case 'config:update':
        this.handleConfigUpdate(message.payload);
        break;
        
      case 'widget:open':
        this.widget?.open();
        break;
        
      case 'widget:close':
        this.widget?.close();
        break;
        
      case 'widget:toggle':
        this.widget?.toggle();
        break;
    }
  }

  private handleInit(payload: { config: WidgetConfig; widgetId: string }): void {
    this.widgetId = payload.widgetId;
    
    // Initialize widget
    this.widget = new ChatWidget(payload.config);
    
    // Set up widget event listeners for communication with parent
    this.setupWidgetListeners();
  }

  private handleConfigUpdate(payload: { config: Partial<WidgetConfig> }): void {
    if (this.widget) {
      this.widget.updateConfig(payload.config);
    }
  }

  private setupWidgetListeners(): void {
    if (!this.widget) return;

    // Listen for widget state changes and communicate with parent
    const originalStateManager = (this.widget as any).stateManager;
    
    if (originalStateManager) {
      originalStateManager.subscribe((state: any) => {
        // Notify parent of widget state changes
        this.sendToParent('widget:state', {
          isOpen: state.isOpen,
          isMinimized: state.isMinimized,
          isLoading: state.isLoading
        });

        // Handle position changes
        if (state.config.position) {
          this.sendToParent('widget:position', state.config.position);
        }

        // Handle visibility
        this.sendToParent('widget:visibility', { visible: state.isOpen });
      });
    }
  }

  private sendReady(): void {
    this.sendToParent('widget:ready');
  }

  private sendToParent(type: string, payload?: any): void {
    if (window.parent && this.widgetId) {
      const message: IframeMessage = {
        type,
        payload,
        widgetId: this.widgetId
      };
      
      window.parent.postMessage(message, this.parentOrigin);
    } else {
      console.warn('ChatWidget Child: Cannot send message - missing parent or widgetId', {
        hasParent: !!window.parent,
        hasWidgetId: !!this.widgetId,
        type
      });
    }
  }
}

// Auto-initialize if we're in an iframe
if (window.self !== window.top) {
  new IframeChildManager();
}