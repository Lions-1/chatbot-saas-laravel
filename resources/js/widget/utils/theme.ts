// Theme management for widget styling

import type { WidgetTheme } from '@/widget/types';

export class ThemeManager {
  private theme: WidgetTheme;
  private styleElement: HTMLStyleElement | null = null;

  constructor(theme: WidgetTheme = {}) {
    this.theme = {
      primaryColor: '#007bff',
      secondaryColor: '#6c757d',
      textColor: '#333333',
      backgroundColor: '#ffffff',
      borderRadius: '8px',
      fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
      ...theme
    };
    
    this.createStyles();
  }

  updateTheme(newTheme: WidgetTheme): void {
    this.theme = { ...this.theme, ...newTheme };
    this.createStyles();
  }

  private createStyles(): void {
    // Remove existing styles
    if (this.styleElement) {
      this.styleElement.remove();
    }

    // Create new style element
    this.styleElement = document.createElement('style');
    this.styleElement.setAttribute('data-widget-styles', 'true');
    
    const css = this.generateCSS();
    this.styleElement.textContent = css;
    
    document.head.appendChild(this.styleElement);
  }

  private generateCSS(): string {
    const vars = {
      '--widget-primary-color': this.theme.primaryColor!,
      '--widget-secondary-color': this.theme.secondaryColor!,
      '--widget-text-color': this.theme.textColor!,
      '--widget-bg-color': this.theme.backgroundColor!,
      '--widget-border-radius': this.theme.borderRadius!,
      '--widget-font-family': this.theme.fontFamily!,
    };

    const cssVars = Object.entries(vars)
      .map(([key, value]) => `${key}: ${value};`)
      .join(' ');

    return `
      .chat-widget {
        ${cssVars}
        font-family: var(--widget-font-family);
        color: var(--widget-text-color);
        line-height: 1.5;
        box-sizing: border-box;
        z-index: 999999;
      }

      .chat-widget *,
      .chat-widget *::before,
      .chat-widget *::after {
        box-sizing: border-box;
      }

      .chat-widget-container {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 380px;
        max-width: calc(100vw - 40px);
        max-height: calc(100vh - 40px);
        font-family: var(--widget-font-family);
        z-index: 999999;
      }

      .chat-widget-trigger {
        position: absolute;
        bottom: 0;
        right: 0;
        width: 60px;
        height: 60px;
        background: var(--widget-primary-color);
        border: none;
        border-radius: 50%;
        color: white;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
      }

      .chat-widget-trigger:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
      }

      .chat-widget-window {
        position: absolute;
        bottom: 80px;
        right: 0;
        width: 100%;
        height: 500px;
        background: var(--widget-bg-color);
        border-radius: var(--widget-border-radius);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transform: scale(0.95);
        opacity: 0;
        transition: transform 0.2s ease, opacity 0.2s ease;
      }

      .chat-widget-window.open {
        transform: scale(1);
        opacity: 1;
      }

      .chat-widget-header {
        background: var(--widget-primary-color);
        color: white;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-weight: 600;
      }

      .chat-widget-header-title {
        font-size: 16px;
      }

      .chat-widget-header-actions {
        display: flex;
        gap: 8px;
      }

      .chat-widget-header-button {
        background: none;
        border: none;
        color: white;
        cursor: pointer;
        padding: 4px;
        border-radius: 4px;
        transition: background-color 0.2s ease;
        font-size: 16px;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
      }

      .chat-widget-header-button:hover {
        background: rgba(255, 255, 255, 0.1);
      }

      .chat-widget-messages {
        flex: 1;
        overflow-y: auto;
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 12px;
      }

      .chat-widget-message {
        display: flex;
        flex-direction: column;
        max-width: 85%;
      }

      .chat-widget-message.user {
        align-items: flex-end;
        align-self: flex-end;
      }

      .chat-widget-message.assistant {
        align-items: flex-start;
        align-self: flex-start;
      }

      .chat-widget-message-content {
        padding: 12px 16px;
        border-radius: var(--widget-border-radius);
        font-size: 14px;
        line-height: 1.4;
        word-wrap: break-word;
      }

      .chat-widget-message.user .chat-widget-message-content {
        background: var(--widget-primary-color);
        color: white;
      }

      .chat-widget-message.assistant .chat-widget-message-content {
        background: #f1f3f4;
        color: var(--widget-text-color);
      }

      .chat-widget-message-time {
        font-size: 11px;
        color: var(--widget-secondary-color);
        margin-top: 4px;
        padding: 0 4px;
      }

      .chat-widget-input-container {
        padding: 16px;
        border-top: 1px solid #e9ecef;
        display: flex;
        gap: 8px;
      }

      .chat-widget-input {
        flex: 1;
        border: 1px solid #e9ecef;
        border-radius: calc(var(--widget-border-radius) / 2);
        padding: 12px;
        font-size: 14px;
        font-family: var(--widget-font-family);
        resize: none;
        outline: none;
        transition: border-color 0.2s ease;
        max-height: 100px;
        min-height: 44px;
      }

      .chat-widget-input:focus {
        border-color: var(--widget-primary-color);
      }

      .chat-widget-send-button {
        background: var(--widget-primary-color);
        color: white;
        border: none;
        border-radius: calc(var(--widget-border-radius) / 2);
        padding: 12px 16px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        transition: background-color 0.2s ease;
        min-width: 60px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
      }

      .chat-widget-send-button:hover {
        background: color-mix(in srgb, var(--widget-primary-color) 90%, black);
      }

      .chat-widget-send-button:disabled {
        background: var(--widget-secondary-color);
        cursor: not-allowed;
      }

      .chat-widget-typing {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 16px;
        color: var(--widget-secondary-color);
        font-size: 14px;
        font-style: italic;
      }

      .chat-widget-error {
        background: #f8d7da;
        color: #721c24;
        padding: 12px 16px;
        margin: 0 16px;
        border-radius: calc(var(--widget-border-radius) / 2);
        font-size: 14px;
        border: 1px solid #f5c6cb;
      }

      .chat-widget-consent {
        padding: 16px;
        background: #fff3cd;
        border-top: 1px solid #ffeaa7;
        font-size: 14px;
        line-height: 1.4;
      }

      .chat-widget-consent-actions {
        margin-top: 12px;
        display: flex;
        gap: 8px;
      }

      .chat-widget-consent-button {
        padding: 8px 16px;
        border: 1px solid var(--widget-primary-color);
        border-radius: calc(var(--widget-border-radius) / 2);
        background: var(--widget-primary-color);
        color: white;
        cursor: pointer;
        font-size: 13px;
        transition: all 0.2s ease;
      }

      .chat-widget-consent-button.secondary {
        background: transparent;
        color: var(--widget-primary-color);
      }

      .chat-widget-consent-button:hover {
        transform: translateY(-1px);
      }

      @media (max-width: 480px) {
        .chat-widget-container {
          width: 100%;
          height: 100%;
          bottom: 0;
          right: 0;
          max-width: 100vw;
          max-height: 100vh;
        }

        .chat-widget-window {
          bottom: 0;
          height: calc(100vh - 80px);
          border-radius: var(--widget-border-radius) var(--widget-border-radius) 0 0;
        }

        .chat-widget-trigger {
          position: fixed;
          bottom: 20px;
          right: 20px;
        }
      }

      ${this.theme.customCSS || ''}
    `;
  }

  destroy(): void {
    if (this.styleElement) {
      this.styleElement.remove();
      this.styleElement = null;
    }
  }
}