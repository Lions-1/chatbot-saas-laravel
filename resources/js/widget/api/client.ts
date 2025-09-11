// API client for chat widget communication

import type { ApiRequest, ApiResponse, WidgetConfig } from '@/widget/types';

export class ChatAPIClient {
  private config: WidgetConfig;
  private abortController: AbortController | null = null;

  constructor(config: WidgetConfig) {
    this.config = config;
  }

  async sendMessage(request: ApiRequest): Promise<ApiResponse> {
    // Cancel any ongoing request
    if (this.abortController) {
      this.abortController.abort();
    }

    this.abortController = new AbortController();

    try {
      const response = await fetch(this.config.apiEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify(request),
        signal: this.abortController.signal,
      });

      if (!response.ok) {
        const errorData = await response.json().catch(() => null);
        throw new Error(
          errorData?.error || 
          errorData?.message || 
          `HTTP ${response.status}: ${response.statusText}`
        );
      }

      const data: ApiResponse = await response.json();
      return data;

    } catch (error) {
      if (error instanceof Error && error.name === 'AbortError') {
        throw new Error('Request was cancelled');
      }
      
      if (error instanceof TypeError && error.message.includes('fetch')) {
        throw new Error('Network error - please check your internet connection');
      }
      
      throw error;
    } finally {
      this.abortController = null;
    }
  }

  async sendFeedback(sessionId: string, rating: 'up' | 'down', comment?: string): Promise<void> {
    try {
      const feedbackEndpoint = this.config.apiEndpoint.replace('/chat', '/feedback');
      
      const response = await fetch(feedbackEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          session_id: sessionId,
          rating,
          comment
        }),
      });

      if (!response.ok) {
        console.warn('Failed to send feedback:', response.status);
      }
    } catch (error) {
      console.warn('Failed to send feedback:', error);
    }
  }

  async updateConsent(sessionId: string, siteId: string, consent: boolean): Promise<void> {
    try {
      const consentEndpoint = this.config.apiEndpoint.replace('/chat', '/consent');
      
      const response = await fetch(consentEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          session_id: sessionId,
          site_id: siteId,
          consent
        }),
      });

      if (!response.ok) {
        console.warn('Failed to update consent:', response.status);
      }
    } catch (error) {
      console.warn('Failed to update consent:', error);
    }
  }

  cancelRequest(): void {
    if (this.abortController) {
      this.abortController.abort();
      this.abortController = null;
    }
  }
}