# NoteTaker - AI-Powered Chatbot SaaS Platform

<p align="center">
  <img src="https://via.placeholder.com/400x100/667eea/ffffff?text=NoteTaker" alt="NoteTaker Logo">
</p>

<p align="center">
  <strong>Professional AI Chatbot Solution for Websites</strong><br>
  Easy to install, customize, and deploy on any website
</p>

## 🚀 Features

- **🤖 AI-Powered Conversations** - Intelligent responses using advanced AI models
- **📚 Knowledge Base Integration** - Upload documents, PDFs, and create FAQ pairs
- **🎨 Customizable Widget** - Match your brand colors and positioning
- **📊 Analytics Dashboard** - Track conversations, user satisfaction, and popular questions
- **🌍 Multi-language Support** - Built-in internationalization with RTL support
- **⚡ Real-time Streaming** - Live response streaming for better user experience
- **🔒 GDPR Compliant** - Data privacy controls and consent management
- **📱 Responsive Design** - Works perfectly on desktop and mobile devices

## 🛠️ Installation

### Quick Start (Recommended)

1. **Upload files** to your web server
2. **Navigate** to `http://yoursite.com/public/install.php`
3. **Follow the installation wizard**:
   - Check system requirements
   - Configure database (SQLite or MySQL)
   - Create admin account
   - Complete setup

### Manual Installation

```bash
# Clone or extract files
cd /path/to/your/webroot

# Install PHP dependencies (if composer available)
composer install --no-dev --optimize-autoloader

# Set permissions
chmod -R 755 storage bootstrap/cache
chmod 666 database/database.sqlite

# Run installation
php public/install.php
```

## 📋 System Requirements

- **PHP 8.2+** with extensions:
  - PDO (SQLite or MySQL)
  - mbstring, openssl, tokenizer
  - xml, ctype, json, bcmath
  - fileinfo, curl
- **Web Server** (Apache/Nginx)
- **Database** (SQLite recommended, MySQL supported)

## 🎯 Usage

### Admin Panel
Access your admin dashboard at `/admin` to:
- Manage knowledge base content
- Configure chatbot appearance
- View conversation analytics
- Customize responses and flows

### Widget Integration
Add the widget to any website:

```html
<script 
  src="http://yoursite.com/widget/loader.js"
  data-notetaker-site-id="your-site-id"
  data-notetaker-theme="light"
  data-notetaker-position="bottom-right">
</script>
```

## 🔧 Configuration

### Environment Variables
Key settings in `.env`:

```env
APP_NAME="NoteTaker"
APP_URL=http://localhost/notetaker/public

# Database
DB_CONNECTION=sqlite
DB_DATABASE=/path/to/database.sqlite

# NoteTaker Settings
NOTETAKER_SITE_NAME="Your Site Name"
NOTETAKER_DEFAULT_GREETING="Hello! How can I help?"
NOTETAKER_WIDGET_THEME="light"
NOTETAKER_PRIMARY_COLOR="#667eea"
```

## 📚 Documentation

- **[Installation Guide](INSTALLER_README.md)** - Detailed setup instructions
- **[Quick Start Guide](QUICK_START.md)** - Get up and running fast
- **[Setup Guide](SETUP_GUIDE.md)** - Advanced configuration options

## 🔒 Security

- Rate limiting on API endpoints
- CSRF protection on all forms
- SQL injection prevention
- XSS protection
- Secure session management

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

For support and questions:
- Check the documentation files
- Review the installation guides
- Ensure system requirements are met

---

**NoteTaker** - Making customer support intelligent and effortless.
