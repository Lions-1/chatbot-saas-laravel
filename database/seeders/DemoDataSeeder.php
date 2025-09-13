<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Site;
use App\Models\KbDocument;
use App\Models\KbChunk;
use App\Models\FaqPair;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Flow;
use App\Models\Setting;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create demo admin user
        $user = User::create([
            'name' => 'Demo Admin',
            'email' => 'admin@demo.com',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ]);

        // Create demo site
        $site = Site::create([
            'owner_user_id' => $user->id,
            'domain' => 'demo.chatbot.com',
            'settings_json' => json_encode([
                'widget_theme' => 'auto',
                'widget_position' => 'bottom-right',
                'primary_color' => '#3b82f6',
                'welcome_message' => 'Hi! How can I help you today?',
                'placeholder_text' => 'Type your message...',
                'confidence_threshold' => 0.62,
                'max_response_length' => 1300,
                'enable_citations' => true,
                'enable_voice' => true,
                'languages' => ['en', 'fr', 'ar'],
                'retention_days' => 60,
                'pii_redaction' => true,
            ]),
        ]);

        // Create demo knowledge base documents
        $documents = [
            [
                'title' => 'Getting Started Guide',
                'content' => "# Getting Started with Our Platform\n\nWelcome to our comprehensive chatbot platform! This guide will help you get started quickly.\n\n## Quick Setup\n\n1. **Create Your Account**: Sign up with your email address\n2. **Configure Your Site**: Set your domain and preferences\n3. **Add Knowledge Base**: Upload documents or configure web crawling\n4. **Embed Widget**: Copy the embed code to your website\n\n## Key Features\n\n- **Smart Responses**: AI-powered answers with citations\n- **Multi-language Support**: English, French, and Arabic\n- **Analytics Dashboard**: Track conversations and performance\n- **GDPR Compliant**: Built-in privacy controls\n\n## Support\n\nIf you need help, contact our support team at support@example.com or use the chat widget on our website.",
                'url' => 'https://demo.chatbot.com/docs/getting-started'
            ],
            [
                'title' => 'Pricing Information',
                'content' => "# Pricing Plans\n\nChoose the plan that fits your needs:\n\n## Starter Plan - $29/month\n- Up to 1,000 conversations/month\n- 1 website\n- Basic analytics\n- Email support\n\n## Professional Plan - $99/month\n- Up to 10,000 conversations/month\n- 5 websites\n- Advanced analytics\n- Priority support\n- Custom branding\n\n## Enterprise Plan - Custom\n- Unlimited conversations\n- Unlimited websites\n- White-label solution\n- Dedicated support\n- Custom integrations\n\n## Free Trial\n\nTry any plan free for 14 days. No credit card required!\n\n## Payment Methods\n\nWe accept all major credit cards, PayPal, and bank transfers for Enterprise plans.",
                'url' => 'https://demo.chatbot.com/pricing'
            ],
            [
                'title' => 'API Documentation',
                'content' => "# API Reference\n\nOur REST API allows you to integrate chatbot functionality into your applications.\n\n## Authentication\n\nUse API keys for authentication:\n```\nAuthorization: Bearer YOUR_API_KEY\n```\n\n## Endpoints\n\n### Chat API\n- `POST /api/chat` - Send a message\n- `GET /api/chat/stream` - Stream responses\n- `POST /api/feedback` - Submit feedback\n\n### Knowledge Base API\n- `GET /api/kb/documents` - List documents\n- `POST /api/kb/upload` - Upload document\n- `DELETE /api/kb/documents/{id}` - Delete document\n\n## Rate Limits\n\n- Chat API: 60 requests per minute\n- Admin API: 100 requests per minute\n\n## SDKs\n\nOfficial SDKs available for:\n- JavaScript/Node.js\n- Python\n- PHP\n- Ruby",
                'url' => 'https://demo.chatbot.com/docs/api'
            ]
        ];

        foreach ($documents as $docData) {
            $document = KbDocument::create([
                'site_id' => $site->id,
                'source_type' => 'crawl',
                'url_or_path' => $docData['url'],
                'status' => 'completed',
                'lang' => 'en',
                'hash' => hash('sha256', $docData['content']),
                'fetched_at' => now(),
            ]);

            // Create chunks for each document
            $chunks = $this->chunkContent($docData['content']);
            foreach ($chunks as $index => $chunkText) {
                KbChunk::create([
                    'doc_id' => $document->id,
                    'ordinal' => $index,
                    'text_md' => $chunkText,
                    'tokens' => str_word_count($chunkText) * 1.3, // Approximate token count
                    'lang' => 'en',
                ]);
            }
        }

        // Create FAQ pairs
        $faqs = [
            [
                'question' => 'How do I get started?',
                'answer' => 'Getting started is easy! Simply sign up for an account, configure your site settings, add your knowledge base content, and embed our widget on your website. The whole process takes less than 10 minutes.',
                'tags' => ['getting-started', 'setup']
            ],
            [
                'question' => 'What languages do you support?',
                'answer' => 'We currently support English, French, and Arabic. The chatbot automatically detects the user\'s language and responds accordingly. More languages are coming soon!',
                'tags' => ['languages', 'internationalization']
            ],
            [
                'question' => 'Is there a free trial?',
                'answer' => 'Yes! We offer a 14-day free trial for all plans. No credit card required. You can test all features and see how our chatbot works with your content.',
                'tags' => ['pricing', 'trial']
            ],
            [
                'question' => 'How does the AI work?',
                'answer' => 'Our AI uses advanced natural language processing to understand user questions and find relevant information from your knowledge base. It provides accurate answers with citations, so users know where the information comes from.',
                'tags' => ['ai', 'technology']
            ],
            [
                'question' => 'Can I customize the widget appearance?',
                'answer' => 'Absolutely! You can customize colors, position, welcome messages, and more. Professional and Enterprise plans include advanced customization options and custom branding.',
                'tags' => ['customization', 'widget']
            ],
            [
                'question' => 'Is my data secure?',
                'answer' => 'Yes, security is our top priority. We use enterprise-grade encryption, GDPR-compliant data handling, and offer features like PII redaction and data retention controls.',
                'tags' => ['security', 'privacy', 'gdpr']
            ]
        ];

        foreach ($faqs as $faqData) {
            FaqPair::create([
                'site_id' => $site->id,
                'question' => $faqData['question'],
                'answer_md' => $faqData['answer'],
                'language' => 'en',
                'tags' => json_encode($faqData['tags']),
            ]);
        }

        // Create demo conversations
        $conversations = [
            [
                'session_id' => 'demo_session_1',
                'locale' => 'en',
                'messages' => [
                    ['role' => 'user', 'content' => 'How do I get started with your platform?'],
                    ['role' => 'assistant', 'content' => 'Getting started is easy! Simply sign up for an account, configure your site settings, add your knowledge base content, and embed our widget on your website. The whole process takes less than 10 minutes.\n\nHere are the key steps:\n1. Create your account\n2. Set up your site configuration\n3. Add your knowledge base\n4. Embed the widget\n\nWould you like more details about any of these steps?', 'confidence' => 0.95, 'citations' => [['title' => 'Getting Started Guide', 'url' => 'https://demo.chatbot.com/docs/getting-started']]]
                ]
            ],
            [
                'session_id' => 'demo_session_2',
                'locale' => 'en',
                'messages' => [
                    ['role' => 'user', 'content' => 'What are your pricing plans?'],
                    ['role' => 'assistant', 'content' => 'We offer three main pricing plans:\n\n**Starter Plan - $29/month**\n- Up to 1,000 conversations/month\n- 1 website\n- Basic analytics\n- Email support\n\n**Professional Plan - $99/month**\n- Up to 10,000 conversations/month\n- 5 websites\n- Advanced analytics\n- Priority support\n- Custom branding\n\n**Enterprise Plan - Custom pricing**\n- Unlimited conversations\n- Unlimited websites\n- White-label solution\n- Dedicated support\n\nWe also offer a 14-day free trial for all plans!', 'confidence' => 0.98, 'citations' => [['title' => 'Pricing Information', 'url' => 'https://demo.chatbot.com/pricing']]]
                ]
            ]
        ];

        foreach ($conversations as $convData) {
            $conversation = Conversation::create([
                'site_id' => $site->id,
                'session_id_hash' => hash('sha256', $convData['session_id']),
                'locale' => $convData['locale'],
                'consent_flag' => true,
            ]);

            foreach ($convData['messages'] as $msgData) {
                Message::create([
                    'conversation_id' => $conversation->id,
                    'role' => $msgData['role'],
                    'content_md' => $msgData['content'],
                    'citations_json' => isset($msgData['citations']) ? json_encode($msgData['citations']) : null,
                    'confidence' => $msgData['confidence'] ?? null,
                    'provider_used' => $msgData['role'] === 'assistant' ? 'kb-only' : null,
                ]);
            }
        }

        // Create demo flows
        $flows = [
            [
                'title' => 'Track Order',
                'graph_json' => json_encode([
                    'nodes' => [
                        [
                            'id' => 'trigger',
                            'type' => 'trigger',
                            'data' => ['keywords' => ['track order', 'order status', 'where is my order']],
                            'position' => ['x' => 100, 'y' => 100]
                        ],
                        [
                            'id' => 'form',
                            'type' => 'form',
                            'data' => [
                                'fields' => [
                                    ['name' => 'order_number', 'type' => 'text', 'label' => 'Order Number', 'required' => true],
                                    ['name' => 'email', 'type' => 'email', 'label' => 'Email Address', 'required' => true]
                                ]
                            ],
                            'position' => ['x' => 300, 'y' => 100]
                        ],
                        [
                            'id' => 'action',
                            'type' => 'webhook',
                            'data' => [
                                'url' => 'https://api.example.com/orders/track',
                                'method' => 'POST',
                                'response_template' => 'Your order #{order_number} is {status}. Estimated delivery: {delivery_date}'
                            ],
                            'position' => ['x' => 500, 'y' => 100]
                        ]
                    ],
                    'edges' => [
                        ['source' => 'trigger', 'target' => 'form'],
                        ['source' => 'form', 'target' => 'action']
                    ]
                ])
            ],
            [
                'title' => 'Book Consultation',
                'graph_json' => json_encode([
                    'nodes' => [
                        [
                            'id' => 'trigger',
                            'type' => 'trigger',
                            'data' => ['keywords' => ['book consultation', 'schedule meeting', 'talk to expert']],
                            'position' => ['x' => 100, 'y' => 100]
                        ],
                        [
                            'id' => 'form',
                            'type' => 'form',
                            'data' => [
                                'fields' => [
                                    ['name' => 'name', 'type' => 'text', 'label' => 'Full Name', 'required' => true],
                                    ['name' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true],
                                    ['name' => 'phone', 'type' => 'tel', 'label' => 'Phone Number', 'required' => false],
                                    ['name' => 'preferred_time', 'type' => 'select', 'label' => 'Preferred Time', 'options' => ['Morning', 'Afternoon', 'Evening']]
                                ]
                            ],
                            'position' => ['x' => 300, 'y' => 100]
                        ],
                        [
                            'id' => 'calendar',
                            'type' => 'calendar',
                            'data' => [
                                'calendar_id' => 'demo@example.com',
                                'duration' => 30,
                                'title' => 'Consultation with {name}',
                                'description' => 'Phone: {phone}\nPreferred time: {preferred_time}'
                            ],
                            'position' => ['x' => 500, 'y' => 100]
                        ]
                    ],
                    'edges' => [
                        ['source' => 'trigger', 'target' => 'form'],
                        ['source' => 'form', 'target' => 'calendar']
                    ]
                ])
            ]
        ];

        foreach ($flows as $flowData) {
            Flow::create([
                'site_id' => $site->id,
                'title' => $flowData['title'],
                'graph_json' => $flowData['graph_json'],
            ]);
        }

        // Create site settings
        $settings = [
            ['key' => 'openai_api_key', 'value_json' => json_encode('')],
            ['key' => 'embedding_provider', 'value_json' => json_encode('none')],
            ['key' => 'chat_mode', 'value_json' => json_encode('kb-only')],
            ['key' => 'max_tokens', 'value_json' => json_encode(1500)],
            ['key' => 'temperature', 'value_json' => json_encode(0.7)],
            ['key' => 'system_prompt', 'value_json' => json_encode('You are a helpful assistant. Always provide accurate information based on the knowledge base and include citations.')],
        ];

        foreach ($settings as $settingData) {
            Setting::create([
                'site_id' => $site->id,
                'key' => $settingData['key'],
                'value_json' => $settingData['value_json'],
            ]);
        }

        $this->command->info('Demo data seeded successfully!');
        $this->command->info('Demo admin login: admin@demo.com / password123');
        $this->command->info('Demo site: demo.chatbot.com');
    }

    /**
     * Split content into chunks for knowledge base
     */
    private function chunkContent(string $content, int $maxTokens = 450): array
    {
        $chunks = [];
        $paragraphs = explode("\n\n", $content);
        $currentChunk = '';
        
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if (empty($paragraph)) continue;
            
            $paragraphTokens = str_word_count($paragraph) * 1.3; // Approximate tokens
            $currentTokens = str_word_count($currentChunk) * 1.3;
            
            if ($currentTokens + $paragraphTokens > $maxTokens && !empty($currentChunk)) {
                $chunks[] = trim($currentChunk);
                $currentChunk = $paragraph;
            } else {
                $currentChunk .= ($currentChunk ? "\n\n" : '') . $paragraph;
            }
        }
        
        if (!empty($currentChunk)) {
            $chunks[] = trim($currentChunk);
        }
        
        return $chunks;
    }
}
