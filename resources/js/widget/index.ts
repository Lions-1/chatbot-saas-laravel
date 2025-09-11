// Main entry point for the chat widget

import { ChatWidget } from './core/widget';
import type { WidgetConfig } from './types';

// Global widget instance registry
interface ChatWidgetGlobal {
  widgets: Map<string, ChatWidget>;
  init: (config: WidgetConfig, container?: HTMLElement | string) => ChatWidget;
  destroy: (siteId: string) => void;
  destroyAll: () => void;
}

// Create global widget manager
const ChatWidgetManager: ChatWidgetGlobal = {
  widgets: new Map(),

  init(config: WidgetConfig, container?: HTMLElement | string): ChatWidget {
    // Destroy existing widget for this site if it exists
    if (this.widgets.has(config.siteId)) {
      this.destroy(config.siteId);
    }

    // Create new widget instance
    const widget = new ChatWidget(config, container);
    this.widgets.set(config.siteId, widget);
    
    return widget;
  },

  destroy(siteId: string): void {
    const widget = this.widgets.get(siteId);
    if (widget) {
      widget.destroy();
      this.widgets.delete(siteId);
    }
  },

  destroyAll(): void {
    this.widgets.forEach(widget => widget.destroy());
    this.widgets.clear();
  }
};

// Make it available globally for embed scripts
declare global {
  interface Window {
    ChatWidget: typeof ChatWidgetManager;
    ChatWidgetConfig?: WidgetConfig;
  }
}

// Auto-initialize if config is provided in window
if (typeof window !== 'undefined') {
  window.ChatWidget = ChatWidgetManager;
  
  // Auto-init if config is provided
  if (window.ChatWidgetConfig) {
    ChatWidgetManager.init(window.ChatWidgetConfig);
  }
}

// Export for ES module usage
export { ChatWidget, ChatWidgetManager };
export * from './types';

// Default export for convenience
export default ChatWidgetManager;