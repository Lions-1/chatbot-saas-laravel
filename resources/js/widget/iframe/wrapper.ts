// Iframe wrapper for secure widget isolation

import type { WidgetConfig } from '../types';

export interface IframeMessage {
  type: string;
  payload?: any;
  widgetId: string;
}

export class IframeWidgetWrapper {
  private config: WidgetConfig;
  private iframe: HTMLIFrameElement | null = null;
  private container: HTMLElement | null = null;
  private messageHandlers: Map<string, Function[]> = new Map();
  private widgetId: string;
  private scriptOrigin: string;

  constructor(config: WidgetConfig, container?: HTMLElement | string) {
    this.config = config;
    this.widgetId = `widget_${config.siteId}_${Date.now()}`;
    
    // Get the script origin from config (set by embed script) for cross-origin support
    this.scriptOrigin = (config as any)._scriptOrigin || window.location.origin;
    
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
    this.createIframe();
    this.setupMessageHandler();
    this.injectStyles();
  }

  private createIframe(): void {
    if (!this.container) {
      console.error('IframeWidgetWrapper: No container found');
      return;
    }

    this.iframe = document.createElement('iframe');
    this.iframe.style.cssText = `
      border: none;
      background: transparent;
      position: fixed;
      bottom: 20px;
      right: 20px;
      width: 380px;
      height: 600px;
      max-width: calc(100vw - 40px);
      max-height: calc(100vh - 40px);
      z-index: 999999;
      pointer-events: auto;
    `;

    // Security: Add sandbox attributes for enhanced security
    this.iframe.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox allow-storage-access-by-user-activation');
    
    // Security: Add additional security attributes
    this.iframe.setAttribute('loading', 'lazy');
    this.iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
    
    // Set iframe source to our Laravel endpoint using script origin for cross-origin support
    const iframeUrl = new URL(`/widget/${this.config.siteId}/iframe`, this.scriptOrigin);
    iframeUrl.searchParams.set('config', btoa(JSON.stringify(this.config)));
    iframeUrl.searchParams.set('widgetId', this.widgetId);
    
    this.iframe.src = iframeUrl.toString();
    this.iframe.title = 'Chat Widget';
    this.iframe.setAttribute('aria-label', 'Chat Support Widget');

    this.container.appendChild(this.iframe);
  }

  private setupMessageHandler(): void {
    window.addEventListener('message', (event) => {
      // Enhanced security: Verify origin with multiple checks
      if (!this.isValidOrigin(event.origin)) {
        console.warn('ChatWidget: Blocked message from invalid origin:', event.origin);
        return;
      }

      const message: IframeMessage = event.data;
      
      // Verify this message is for our widget and has valid structure
      if (!this.isValidMessage(message)) {
        return;
      }

      this.handleMessage(message);
    });
  }

  private isValidOrigin(origin: string): boolean {
    try {
      const originUrl = new URL(origin);
      const scriptOriginUrl = new URL(this.scriptOrigin);
      
      // Always allow messages from the iframe origin (Laravel app origin)
      if (origin === this.scriptOrigin) {
        return true;
      }
      
      // Allow same origin as host page (for backwards compatibility)
      if (origin === window.location.origin) {
        return true;
      }
      
      // Check if origin matches the expected iframe source domain (Laravel app)
      const allowedDomains = [
        scriptOriginUrl.hostname,  // Laravel app domain
        // Add any CDN or subdomain patterns here if needed
      ];
      
      // For development environments, also allow localhost with different ports
      if (process.env.NODE_ENV === 'development') {
        if ((scriptOriginUrl.hostname === 'localhost' || scriptOriginUrl.hostname === '127.0.0.1') && 
            (originUrl.hostname === 'localhost' || originUrl.hostname === '127.0.0.1')) {
          return true;
        }
      }
      
      // Check against allowed domains
      return allowedDomains.some(domain => {
        // Allow exact match or subdomain match
        return originUrl.hostname === domain || 
               originUrl.hostname.endsWith('.' + domain);
      });
      
    } catch (e) {
      console.warn('IframeWidgetWrapper: Invalid origin URL:', origin, e);
      return false;
    }
  }

  private isValidMessage(message: any): message is IframeMessage {
    // Basic message validation
    if (!message || typeof message !== 'object') {
      return false;
    }
    
    // Verify this message is for our widget
    if (!message.widgetId || message.widgetId !== this.widgetId) {
      return false;
    }
    
    // Verify message has required type field
    if (!message.type || typeof message.type !== 'string') {
      return false;
    }
    
    // Whitelist allowed message types for security
    const allowedTypes = [
      'widget:resize',
      'widget:position', 
      'widget:visibility',
      'widget:ready',
      'widget:error',
      'widget:consent-declined',
      'widget:state'
    ];
    
    return allowedTypes.includes(message.type);
  }

  private handleMessage(message: IframeMessage): void {
    const handlers = this.messageHandlers.get(message.type);
    if (handlers) {
      handlers.forEach(handler => handler(message.payload));
    }

    // Handle built-in message types
    switch (message.type) {
      case 'widget:resize':
        this.handleResize(message.payload);
        break;
        
      case 'widget:position':
        this.handlePosition(message.payload);
        break;
        
      case 'widget:visibility':
        this.handleVisibility(message.payload);
        break;
        
      case 'widget:ready':
        this.handleReady();
        break;
    }
  }

  private handleResize(payload: { width: number; height: number }): void {
    if (this.iframe) {
      this.iframe.style.width = `${payload.width}px`;
      this.iframe.style.height = `${payload.height}px`;
    }
  }

  private handlePosition(payload: { placement: string; offsetX?: number; offsetY?: number }): void {
    if (!this.iframe) return;

    const { placement, offsetX = 20, offsetY = 20 } = payload;
    
    // Reset positioning
    this.iframe.style.top = 'auto';
    this.iframe.style.right = 'auto';
    this.iframe.style.bottom = 'auto';
    this.iframe.style.left = 'auto';

    switch (placement) {
      case 'bottom-right':
        this.iframe.style.bottom = `${offsetY}px`;
        this.iframe.style.right = `${offsetX}px`;
        break;
      case 'bottom-left':
        this.iframe.style.bottom = `${offsetY}px`;
        this.iframe.style.left = `${offsetX}px`;
        break;
      case 'top-right':
        this.iframe.style.top = `${offsetY}px`;
        this.iframe.style.right = `${offsetX}px`;
        break;
      case 'top-left':
        this.iframe.style.top = `${offsetY}px`;
        this.iframe.style.left = `${offsetX}px`;
        break;
      case 'center':
        this.iframe.style.top = '50%';
        this.iframe.style.left = '50%';
        this.iframe.style.transform = 'translate(-50%, -50%)';
        break;
    }
  }

  private handleVisibility(payload: { visible: boolean }): void {
    if (this.iframe) {
      this.iframe.style.display = payload.visible ? 'block' : 'none';
    }
  }

  private handleReady(): void {
    // Send initial config to iframe
    this.sendMessage('config:init', {
      config: this.config,
      widgetId: this.widgetId
    });
  }

  private injectStyles(): void {
    // Inject CSS to handle mobile responsiveness for iframe
    const styleId = `iframe-widget-styles-${this.widgetId}`;
    
    if (document.getElementById(styleId)) return;

    const style = document.createElement('style');
    style.id = styleId;
    style.textContent = `
      @media (max-width: 480px) {
        iframe[title="Chat Widget"] {
          width: 100vw !important;
          height: 100vh !important;
          top: 0 !important;
          left: 0 !important;
          right: auto !important;
          bottom: auto !important;
          transform: none !important;
        }
      }
    `;
    
    document.head.appendChild(style);
  }

  // Public API methods
  public sendMessage(type: string, payload?: any): void {
    if (this.iframe && this.iframe.contentWindow) {
      const message: IframeMessage = {
        type,
        payload,
        widgetId: this.widgetId
      };
      
      this.iframe.contentWindow.postMessage(message, this.scriptOrigin);
    }
  }

  public on(messageType: string, handler: Function): () => void {
    if (!this.messageHandlers.has(messageType)) {
      this.messageHandlers.set(messageType, []);
    }
    
    this.messageHandlers.get(messageType)!.push(handler);
    
    // Return unsubscribe function
    return () => {
      const handlers = this.messageHandlers.get(messageType);
      if (handlers) {
        const index = handlers.indexOf(handler);
        if (index > -1) {
          handlers.splice(index, 1);
        }
      }
    };
  }

  public open(): void {
    this.sendMessage('widget:open');
  }

  public close(): void {
    this.sendMessage('widget:close');
  }

  public toggle(): void {
    this.sendMessage('widget:toggle');
  }

  public updateConfig(config: Partial<WidgetConfig>): void {
    this.config = { ...this.config, ...config };
    this.sendMessage('config:update', { config: this.config });
  }

  public destroy(): void {
    if (this.iframe) {
      this.iframe.remove();
      this.iframe = null;
    }

    // Remove injected styles
    const styleElement = document.getElementById(`iframe-widget-styles-${this.widgetId}`);
    if (styleElement) {
      styleElement.remove();
    }

    this.messageHandlers.clear();
    this.container = null;
  }
}

// Export for global usage
declare global {
  interface Window {
    IframeWidgetWrapper: typeof IframeWidgetWrapper;
  }
}

if (typeof window !== 'undefined') {
  window.IframeWidgetWrapper = IframeWidgetWrapper;
}