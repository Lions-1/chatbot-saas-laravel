# NoteTaker Setup Guide

## Quick Start Options

### Option 1: Using XAMPP (Recommended for Windows)

1. **Download and Install XAMPP**
   - Download from: https://www.apachefriends.org/download.html
   - Install with Apache, MySQL, and PHP enabled

2. **Setup Project**
   ```bash
   # Copy NoteTaker folder to XAMPP htdocs
   copy "C:\Users\Ayman\Downloads\NoteTaker\NoteTaker" "C:\xampp\htdocs\notetaker"
   
   # Start XAMPP Control Panel
   # Start Apache and MySQL services
   ```

3. **Access Installation**
   - Open browser: http://localhost/notetaker/install.php
   - Follow the installation wizard

### Option 2: Using Laravel Sail (Docker)

1. **Install Docker Desktop**
   - Download from: https://www.docker.com/products/docker-desktop

2. **Setup with Sail**
   ```bash
   cd "C:\Users\Ayman\Downloads\NoteTaker\NoteTaker"
   
   # Install Composer dependencies (if you have Composer)
   composer install
   
   # Or use Docker to install
   docker run --rm -v ${PWD}:/app composer install
   
   # Start Sail
   ./vendor/bin/sail up -d
   ```

### Option 3: Using PHP Built-in Server (Requires PHP)

1. **Install PHP 8.2+**
   - Download from: https://windows.php.net/download/
   - Add to PATH environment variable

2. **Setup Database**
   ```bash
   # Install dependencies
   composer install
   
   # Copy environment file
   copy .env.example .env
   
   # Generate app key
   php artisan key:generate
   
   # Run migrations
   php artisan migrate
   
   # Seed demo data
   php artisan db:seed --class=DemoDataSeeder
   
   # Build widget
   npm install
   npm run build
   node build-widget.mjs
   
   # Start server
   php artisan serve
   ```

## Testing the Application

### 1. Installation Wizard
- Visit: http://localhost/install.php (or your local URL)
- Complete the setup wizard:
  - Environment check
  - Database configuration
  - Admin account creation
  - System settings

### 2. Admin Dashboard
- Login at: http://localhost/admin
- Use credentials created during installation
- Explore:
  - Sites management
  - Knowledge base
  - Analytics
  - Flow editor

### 3. Widget Demo
- Visit: http://localhost/demo.html
- Test the chat widget
- Try different questions

### 4. API Testing
- Use the OpenAPI spec at: /docs/openapi.yaml
- Test endpoints with Postman or similar tool
- Try chat API: POST /api/chat

## Database Setup

### SQLite (Default - No setup required)
```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

### MySQL
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=notetaker
DB_USERNAME=root
DB_PASSWORD=
```

## Environment Variables

Key settings in `.env`:
```env
APP_NAME="NoteTaker"
APP_URL=http://localhost

# Database
DB_CONNECTION=sqlite

# Optional: OpenAI for hybrid mode
OPENAI_API_KEY=your_openai_key_here

# Mail (for notifications)
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_email
MAIL_PASSWORD=your_password
```

## Troubleshooting

### Common Issues

1. **PHP not found**
   - Install PHP 8.2+ or use XAMPP
   - Add PHP to system PATH

2. **Composer not found**
   - Install Composer from: https://getcomposer.org/
   - Or use Docker method above

3. **Database connection failed**
   - Check database credentials in .env
   - Ensure database server is running
   - For SQLite, ensure database/database.sqlite exists

4. **Widget not loading**
   - Run: `npm run build` and `node build-widget.mjs`
   - Check browser console for errors
   - Verify widget assets in public/widget/

5. **Permission errors**
   - Ensure storage/ and bootstrap/cache/ are writable
   - On Windows: Right-click → Properties → Security → Full Control

## Testing Checklist

- [ ] Installation wizard completes successfully
- [ ] Admin login works
- [ ] Chat widget loads on demo page
- [ ] Chat responses work (try: "How do I get started?")
- [ ] Admin dashboard accessible
- [ ] Knowledge base management works
- [ ] Flow editor loads
- [ ] API endpoints respond correctly

## Next Steps

1. **Customize Content**
   - Add your own FAQ pairs
   - Upload knowledge base documents
   - Configure site settings

2. **Embed Widget**
   - Copy embed code from admin panel
   - Test on your website
   - Customize appearance

3. **Production Deployment**
   - Use proper web server (Apache/Nginx)
   - Configure SSL certificate
   - Set up proper database
   - Configure email settings
   - Enable caching and queues
