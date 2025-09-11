// Core widget types and interfaces

export interface WidgetConfig {
  siteId: string;
  apiEndpoint: string;
  theme?: WidgetTheme;
  position?: WidgetPosition;
  features?: WidgetFeatures;
  privacy?: PrivacySettings;
  locale?: string;
}

export interface WidgetTheme {
  primaryColor?: string;
  secondaryColor?: string;
  textColor?: string;
  backgroundColor?: string;
  borderRadius?: string;
  fontFamily?: string;
  customCSS?: string;
}

export interface WidgetPosition {
  placement: 'bottom-right' | 'bottom-left' | 'top-right' | 'top-left' | 'center';
  offsetX?: number;
  offsetY?: number;
  zIndex?: number;
}

export interface WidgetFeatures {
  enableTypingIndicator?: boolean;
  enableMessageHistory?: boolean;
  enableFileUpload?: boolean;
  enableFeedback?: boolean;
  maxMessageLength?: number;
  placeholder?: string;
  welcomeMessage?: string;
}

export interface PrivacySettings {
  enableGDPRConsent?: boolean;
  consentMessage?: string;
  privacyPolicyUrl?: string;
  dataRetentionDays?: number;
}

export interface ChatMessage {
  id: string;
  role: 'user' | 'assistant' | 'system';
  content: string;
  contentMd?: string;
  timestamp: Date;
  citations?: Citation[];
  confidence?: number;
  isTyping?: boolean;
}

export interface Citation {
  title: string;
  url?: string;
  snippet?: string;
}

export interface ChatSession {
  sessionId: string;
  messages: ChatMessage[];
  isActive: boolean;
  consentGiven?: boolean;
  lastActivity: Date;
}

export interface ApiResponse {
  answer_md: string;
  citations?: Citation[];
  confidence?: number;
  provider_used?: string;
  error?: string;
}

export interface ApiRequest {
  message: string;
  session_id: string;
  site_id: string;
  locale?: string;
}

export interface WidgetState {
  isOpen: boolean;
  isMinimized: boolean;
  isLoading: boolean;
  session: ChatSession | null;
  config: WidgetConfig;
  error: string | null;
  consentStatus: 'pending' | 'accepted' | 'declined' | null;
}

export type WidgetEvent = 
  | { type: 'TOGGLE_WIDGET' }
  | { type: 'MINIMIZE_WIDGET' }
  | { type: 'SEND_MESSAGE'; payload: { message: string } }
  | { type: 'RECEIVE_MESSAGE'; payload: { message: ChatMessage } }
  | { type: 'SET_LOADING'; payload: { isLoading: boolean } }
  | { type: 'SET_ERROR'; payload: { error: string | null } }
  | { type: 'SET_CONSENT'; payload: { consent: boolean } }
  | { type: 'CLEAR_CHAT' }
  | { type: 'UPDATE_CONFIG'; payload: { config: Partial<WidgetConfig> } };