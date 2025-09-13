# Quick Start - Test NoteTaker in 5 Minutes

## Step 1: Install XAMPP (5 minutes)

1. **Download XAMPP**
   - Go to: https://www.apachefriends.org/download.html
   - Download XAMPP for Windows (includes PHP 8.2, MySQL, Apache)
   - Install with default settings

2. **Start Services**
   - Open XAMPP Control Panel
   - Click "Start" for Apache and MySQL

## Step 2: Setup NoteTaker (2 minutes)

1. **Copy Project**
   ```cmd
   # Copy the NoteTaker folder to XAMPP's web directory
   xcopy "C:\Users\Ayman\Downloads\NoteTaker\NoteTaker" "C:\xampp\htdocs\notetaker" /E /I
   ```

2. **Create Database File**
   ```cmd
   # Create the SQLite database file
   mkdir "C:\xampp\htdocs\notetaker\database"
   echo. > "C:\xampp\htdocs\notetaker\database\database.sqlite"
   ```

## Step 3: Run Installation (3 minutes)

1. **Open Browser**
   - Go to: http://localhost/notetaker/install.php

2. **Follow Installation Wizard**
   - Environment Check: Should pass ✅
   - Database: Select SQLite (default)
   - Admin Account: Create your admin user
   - Settings: Use defaults
   - Complete installation

## Step 4: Test Everything

### Test the Demo Page
- Visit: http://localhost/notetaker/demo.html
- Click "Try the Chatbot" button
- Ask: "How do I get started?"

### Test Admin Panel
- Visit: http://localhost/notetaker/admin
- Login with your admin credentials
- Explore the dashboard

### Test API
- Visit: http://localhost/notetaker/api/health
- Should return JSON status

## Alternative: Use Online PHP Playground

If you can't install XAMPP, you can test the core functionality:

1. **Upload to Online Service**
   - Use services like: https://replit.com or https://codesandbox.io
   - Create a new PHP project
   - Upload the NoteTaker files

2. **Quick Test Script**
   Create a simple test file to verify the code works:

```php
<?php
// test.php - Simple test script
require_once 'vendor/autoload.php';

echo "NoteTaker Test\n";
echo "PHP Version: " . PHP_VERSION . "\n";

// Test basic Laravel components
try {
    $app = require_once 'bootstrap/app.php';
    echo "✅ Laravel app loads successfully\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
```

## What You'll See Working

1. **Installation Wizard** - Complete setup process
2. **Chat Widget** - Interactive chatbot on demo page
3. **Admin Dashboard** - Management interface
4. **API Endpoints** - RESTful API responses
5. **Knowledge Base** - FAQ and document search
6. **Flow Editor** - Visual automation builder

## Troubleshooting

**Port 80 in use?**
- Change Apache port in XAMPP to 8080
- Access via: http://localhost:8080/notetaker/

**Database errors?**
- Ensure database/database.sqlite file exists
- Check file permissions

**Widget not loading?**
- The widget files are pre-built in the repo
- Should work without npm build step

## Next Steps After Testing

1. **Customize Content** - Add your own FAQ pairs
2. **Configure Settings** - Adjust appearance and behavior  
3. **Deploy to Production** - Use proper hosting when ready
4. **Integrate with Website** - Embed the widget code
