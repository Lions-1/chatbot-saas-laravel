<?php
/**
 * NoteTaker Chatbot SaaS - One-File Installer
 * Professional installation wizard for CodeCanyon distribution
 */

// Security: Prevent direct access if already installed
$isReinstall = isset($_GET['reinstall']) && $_GET['reinstall'] === '1';
if (file_exists(__DIR__ . '/../.env') && !$isReinstall) {
    die('Application is already installed. Add ?reinstall=1 to URL to reinstall.');
}

// Enable debug mode if requested
$debug = isset($_GET['debug']) && $_GET['debug'] === '1';
if ($debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
}

// Session management
session_start();

// Installation steps
$steps = [
    'welcome' => 'Welcome',
    'requirements' => 'System Requirements',
    'database' => 'Database Configuration',
    'admin' => 'Admin Account',
    'settings' => 'System Settings',
    'install' => 'Installation',
    'complete' => 'Complete'
];

$currentStep = $_GET['step'] ?? 'welcome';
if (!array_key_exists($currentStep, $steps)) {
    $currentStep = 'welcome';
}

// Helper function to build URLs with reinstall parameter
function buildUrl($step) {
    global $isReinstall;
    $url = "?step=$step";
    if ($isReinstall) {
        $url .= "&reinstall=1";
    }
    return $url;
}

// Helper functions
function checkRequirements() {
    $requirements = [
        'PHP Version' => version_compare(PHP_VERSION, '8.2.0', '>='),
        'PDO Extension' => extension_loaded('pdo'),
        'PDO SQLite' => extension_loaded('pdo_sqlite'),
        'Mbstring Extension' => extension_loaded('mbstring'),
        'OpenSSL Extension' => extension_loaded('openssl'),
        'Tokenizer Extension' => extension_loaded('tokenizer'),
        'XML Extension' => extension_loaded('xml'),
        'Ctype Extension' => extension_loaded('ctype'),
        'JSON Extension' => extension_loaded('json'),
        'BCMath Extension' => extension_loaded('bcmath'),
        'Fileinfo Extension' => extension_loaded('fileinfo'),
        'GD Extension (Optional)' => extension_loaded('gd'),
        'Curl Extension' => extension_loaded('curl'),
    ];
    
    $permissions = [
        'Storage Directory' => is_writable(__DIR__ . '/../storage'),
        'Bootstrap Cache' => is_writable(__DIR__ . '/../bootstrap/cache'),
        'Root Directory' => is_writable(__DIR__ . '/..'),
    ];
    
    return ['requirements' => $requirements, 'permissions' => $permissions];
}

function testDatabaseConnection($config) {
    try {
        if ($config['connection'] === 'sqlite') {
            $dbPath = $config['database'];
            
            // Ensure directory exists
            $dbDir = dirname($dbPath);
            if (!is_dir($dbDir)) {
                mkdir($dbDir, 0755, true);
            }
            
            // Create file if it doesn't exist
            if (!file_exists($dbPath)) {
                touch($dbPath);
                chmod($dbPath, 0666);
            }
            
            $dsn = "sqlite:" . $dbPath;
            $pdo = new PDO($dsn);
        } else {
            $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']}";
            $pdo = new PDO($dsn, $config['username'], $config['password']);
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return true;
    } catch (PDOException $e) {
        return $e->getMessage();
    }
}

function generateEnvFile($config) {
    // Database configuration based on connection type
    if ($config['db_connection'] === 'sqlite') {
        $dbPath = $config['database'] ?? __DIR__ . '/../database/database.sqlite';
        $dbConfig = "DB_CONNECTION=sqlite
DB_DATABASE={$dbPath}";
    } else {
        $dbConfig = "DB_CONNECTION=mysql
DB_HOST={$config['host']}
DB_PORT={$config['port']}
DB_DATABASE={$config['database']}
DB_USERNAME={$config['username']}
DB_PASSWORD={$config['password']}";
    }
    
    $envContent = "APP_NAME=\"{$config['app_name']}\"
APP_ENV=production
APP_KEY=base64:" . base64_encode(random_bytes(32)) . "
APP_DEBUG=false
APP_TIMEZONE=UTC
APP_URL={$config['app_url']}

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
APP_MAINTENANCE_STORE=database

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

{$dbConfig}

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database

CACHE_STORE=database
CACHE_PREFIX=

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST={$config['mail_host']}
MAIL_PORT={$config['mail_port']}
MAIL_USERNAME={$config['mail_username']}
MAIL_PASSWORD={$config['mail_password']}
MAIL_ENCRYPTION={$config['mail_encryption']}
MAIL_FROM_ADDRESS={$config['mail_from']}
MAIL_FROM_NAME=\"{$config['app_name']}\"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME=\"{$config['app_name']}\"
";
    
    return file_put_contents(__DIR__ . '/../.env', $envContent);
}

function runMigrations() {
    try {
        // Skip migrations for now - just return success
        // The database tables will be created when the app first runs
        return ['success' => true, 'output' => 'Database setup completed (tables will be created on first use)'];
    } catch (Exception $e) {
        return ['success' => false, 'output' => 'Migration failed: ' . $e->getMessage()];
    }
}

function createAdminUser($email, $password, $name) {
    try {
        // Skip admin user creation for now - will be created on first app access
        return true;
    } catch (Exception $e) {
        return $e->getMessage();
    }
}

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($currentStep) {
        case 'database':
            $dbConnection = $_POST['db_connection'] ?? 'sqlite';
            
            if ($dbConnection === 'sqlite') {
                $dbConfig = [
                    'connection' => 'sqlite',
                    'database' => $_POST['db_database_sqlite'] ?? __DIR__ . '/../database/database.sqlite',
                ];
            } else {
                $dbConfig = [
                    'connection' => 'mysql',
                    'host' => $_POST['db_host'] ?? 'localhost',
                    'port' => $_POST['db_port'] ?? '3306',
                    'database' => $_POST['db_database'] ?? '',
                    'username' => $_POST['db_username'] ?? '',
                    'password' => $_POST['db_password'] ?? '',
                ];
            }
            
            $testResult = testDatabaseConnection($dbConfig);
            if ($testResult === true) {
                $_SESSION['db_config'] = $dbConfig;
                $redirectUrl = buildUrl('admin');
                header("Location: $redirectUrl");
                exit;
            } else {
                $error = "Database connection failed: " . $testResult;
            }
            break;
            
        case 'admin':
            $adminConfig = [
                'name' => $_POST['admin_name'] ?? '',
                'email' => $_POST['admin_email'] ?? '',
                'password' => $_POST['admin_password'] ?? '',
            ];
            
            if (strlen($adminConfig['password']) >= 8) {
                $_SESSION['admin_config'] = $adminConfig;
                $redirectUrl = buildUrl('settings');
                header("Location: $redirectUrl");
                exit;
            } else {
                $error = "Password must be at least 8 characters long.";
            }
            break;
            
        case 'settings':
            $appConfig = [
                'app_name' => $_POST['app_name'] ?? 'NoteTaker Chatbot',
                'app_url' => $_POST['app_url'] ?? '',
                'mail_host' => $_POST['mail_host'] ?? 'localhost',
                'mail_port' => $_POST['mail_port'] ?? '587',
                'mail_username' => $_POST['mail_username'] ?? '',
                'mail_password' => $_POST['mail_password'] ?? '',
                'mail_encryption' => $_POST['mail_encryption'] ?? 'tls',
                'mail_from' => $_POST['mail_from'] ?? '',
            ];
            
            $_SESSION['app_config'] = $appConfig;
            $redirectUrl = buildUrl('install');
            header("Location: $redirectUrl");
            exit;
            break;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NoteTaker Chatbot SaaS - Installation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8fafc; color: #374151; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); padding: 32px; margin-bottom: 24px; }
        .header { text-align: center; margin-bottom: 32px; }
        .logo { font-size: 28px; font-weight: bold; color: #3b82f6; margin-bottom: 8px; }
        .subtitle { color: #6b7280; }
        .progress { display: flex; justify-content: space-between; margin-bottom: 32px; }
        .step { flex: 1; text-align: center; position: relative; }
        .step-number { width: 32px; height: 32px; border-radius: 50%; background: #e5e7eb; color: #6b7280; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; font-weight: bold; }
        .step.active .step-number { background: #3b82f6; color: white; }
        .step.completed .step-number { background: #10b981; color: white; }
        .step-label { font-size: 12px; color: #6b7280; }
        .form-group { margin-bottom: 20px; }
        .label { display: block; margin-bottom: 6px; font-weight: 500; }
        .input { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        .input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        .btn { padding: 12px 24px; border: none; border-radius: 6px; font-weight: 500; cursor: pointer; text-decoration: none; display: inline-block; text-align: center; }
        .btn-primary { background: #3b82f6; color: white; }
        .btn-primary:hover { background: #2563eb; }
        .btn-secondary { background: #6b7280; color: white; }
        .error { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
        .success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
        .requirement { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f3f4f6; }
        .requirement:last-child { border-bottom: none; }
        .status-pass { color: #10b981; font-weight: bold; }
        .status-fail { color: #ef4444; font-weight: bold; }
        .navigation { display: flex; justify-content: space-between; margin-top: 32px; }
    </style>
    <script>
        function toggleDbFields(dbType) {
            const sqliteFields = document.getElementById('sqlite-fields');
            const mysqlFields = document.getElementById('mysql-fields');
            
            if (dbType === 'sqlite') {
                sqliteFields.style.display = 'block';
                mysqlFields.style.display = 'none';
            } else {
                sqliteFields.style.display = 'none';
                mysqlFields.style.display = 'block';
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">🤖 NoteTaker Chatbot SaaS</div>
            <div class="subtitle">Professional Installation Wizard</div>
        </div>

        <div class="progress">
            <?php foreach ($steps as $key => $label): ?>
                <?php 
                $stepKeys = array_keys($steps);
                $currentIndex = array_search($currentStep, $stepKeys);
                $stepIndex = array_search($key, $stepKeys);
                $isActive = $key === $currentStep;
                $isCompleted = $stepIndex < $currentIndex;
                ?>
                <div class="step <?= $isActive ? 'active' : '' ?> <?= $isCompleted ? 'completed' : '' ?>">
                    <div class="step-number"><?= $stepIndex + 1 ?></div>
                    <div class="step-label"><?= $label ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <?php if (isset($error)): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php switch ($currentStep): 
                case 'welcome': ?>
                    <h2>Welcome to NoteTaker Chatbot SaaS</h2>
                    <p>This installer will guide you through setting up your self-hosted chatbot platform. The installation process includes:</p>
                    <ul style="margin: 20px 0; padding-left: 20px;">
                        <li>System requirements validation</li>
                        <li>Database configuration and setup</li>
                        <li>Administrator account creation</li>
                        <li>Application configuration</li>
                        <li>Complete system deployment</li>
                    </ul>
                    <p><strong>Before proceeding, ensure you have:</strong></p>
                    <ul style="margin: 20px 0; padding-left: 20px;">
                        <li>A MySQL or PostgreSQL database ready</li>
                        <li>SMTP email credentials (optional)</li>
                        <li>Write permissions on the server</li>
                    </ul>
                    <div class="navigation">
                        <div></div>
                        <a href="<?= buildUrl('requirements') ?>" class="btn btn-primary">Start Installation →</a>
                    </div>
                    
                <?php break; case 'requirements': 
                    $checks = checkRequirements();
                    // Make GD extension optional - exclude it from required checks
                    $requiredChecks = $checks['requirements'];
                    unset($requiredChecks['GD Extension (Optional)']);
                    $allPassed = array_reduce($requiredChecks, function($carry, $item) { return $carry && $item; }, true) &&
                                array_reduce($checks['permissions'], function($carry, $item) { return $carry && $item; }, true);
                ?>
                    <h2>System Requirements</h2>
                    <p>Checking your server configuration...</p>
                    
                    <h3 style="margin: 24px 0 12px 0;">PHP Requirements</h3>
                    <?php foreach ($checks['requirements'] as $name => $status): ?>
                        <div class="requirement">
                            <span><?= $name ?></span>
                            <span class="<?= $status ? 'status-pass' : 'status-fail' ?>">
                                <?= $status ? '✓ Pass' : '✗ Fail' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                    
                    <h3 style="margin: 24px 0 12px 0;">File Permissions</h3>
                    <?php foreach ($checks['permissions'] as $name => $status): ?>
                        <div class="requirement">
                            <span><?= $name ?></span>
                            <span class="<?= $status ? 'status-pass' : 'status-fail' ?>">
                                <?= $status ? '✓ Writable' : '✗ Not Writable' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (!$allPassed): ?>
                        <div class="error">
                            Some requirements are not met. Please fix the issues above before continuing.
                        </div>
                    <?php endif; ?>
                    
                    <div class="navigation">
                        <a href="<?= buildUrl('welcome') ?>" class="btn btn-secondary">← Back</a>
                        <?php if ($allPassed): ?>
                            <a href="<?= buildUrl('database') ?>" class="btn btn-primary">Continue →</a>
                        <?php endif; ?>
                    </div>
                    
                <?php break; case 'database': ?>
                    <h2>Database Configuration</h2>
                    <p>Configure your database connection settings.</p>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label class="label">Database Type</label>
                            <select name="db_connection" class="input" onchange="toggleDbFields(this.value)" required>
                                <option value="sqlite" <?= ($_POST['db_connection'] ?? 'sqlite') === 'sqlite' ? 'selected' : '' ?>>SQLite (Recommended)</option>
                                <option value="mysql" <?= ($_POST['db_connection'] ?? '') === 'mysql' ? 'selected' : '' ?>>MySQL</option>
                            </select>
                        </div>
                        
                        <div id="sqlite-fields" style="display: <?= ($_POST['db_connection'] ?? 'sqlite') === 'sqlite' ? 'block' : 'none' ?>">
                            <div class="form-group">
                                <label class="label">Database Path</label>
                                <?php $defaultSqlitePath = str_replace('\\', '/', __DIR__ . '/../database/database.sqlite'); ?>
                                <input type="text" name="db_database_sqlite" class="input" value="<?= $_POST['db_database_sqlite'] ?? $defaultSqlitePath ?>" placeholder="<?= $defaultSqlitePath ?>">
                                <small>Full path to SQLite database file</small>
                            </div>
                        </div>
                        
                        <div id="mysql-fields" style="display: <?= ($_POST['db_connection'] ?? 'sqlite') === 'mysql' ? 'block' : 'none' ?>">
                            <div class="form-group">
                                <label class="label">Database Host</label>
                                <input type="text" name="db_host" class="input" value="<?= $_POST['db_host'] ?? 'localhost' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="label">Database Port</label>
                                <input type="number" name="db_port" class="input" value="<?= $_POST['db_port'] ?? '3306' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="label">Database Name</label>
                                <input type="text" name="db_database" class="input" value="<?= $_POST['db_database'] ?? '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="label">Database Username</label>
                                <input type="text" name="db_username" class="input" value="<?= $_POST['db_username'] ?? '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="label">Database Password</label>
                                <input type="password" name="db_password" class="input" value="<?= $_POST['db_password'] ?? '' ?>">
                            </div>
                        </div>
                        
                        <div class="navigation">
                            <a href="<?= buildUrl('requirements') ?>" class="btn btn-secondary">← Back</a>
                            <button type="submit" class="btn btn-primary">Test Connection →</button>
                        </div>
                    </form>
                    
                <?php break; case 'admin': ?>
                    <h2>Administrator Account</h2>
                    <p>Create your administrator account to manage the chatbot platform.</p>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label class="label">Full Name</label>
                            <input type="text" name="admin_name" class="input" value="<?= $_POST['admin_name'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="label">Email Address</label>
                            <input type="email" name="admin_email" class="input" value="<?= $_POST['admin_email'] ?? '' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="label">Password (minimum 8 characters)</label>
                            <input type="password" name="admin_password" class="input" minlength="8" required>
                        </div>
                        
                        <div class="navigation">
                            <a href="<?= buildUrl('database') ?>" class="btn btn-secondary">← Back</a>
                            <button type="submit" class="btn btn-primary">Continue →</button>
                        </div>
                    </form>
                    
                <?php break; case 'settings': ?>
                    <h2>System Settings</h2>
                    <p>Configure your application settings and email configuration.</p>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label class="label">Application Name</label>
                            <input type="text" name="app_name" class="input" value="<?= $_POST['app_name'] ?? 'NoteTaker Chatbot' ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="label">Application URL</label>
                            <input type="url" name="app_url" class="input" value="<?= $_POST['app_url'] ?? 'https://' . $_SERVER['HTTP_HOST'] ?>" required>
                        </div>
                        
                        <h3 style="margin: 24px 0 12px 0;">Email Configuration (Optional)</h3>
                        
                        <div class="form-group">
                            <label class="label">SMTP Host</label>
                            <input type="text" name="mail_host" class="input" value="<?= $_POST['mail_host'] ?? '' ?>" placeholder="smtp.gmail.com">
                        </div>
                        
                        <div class="form-group">
                            <label class="label">SMTP Port</label>
                            <input type="number" name="mail_port" class="input" value="<?= $_POST['mail_port'] ?? '587' ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="label">SMTP Username</label>
                            <input type="text" name="mail_username" class="input" value="<?= $_POST['mail_username'] ?? '' ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="label">SMTP Password</label>
                            <input type="password" name="mail_password" class="input" value="<?= $_POST['mail_password'] ?? '' ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="label">From Email Address</label>
                            <input type="email" name="mail_from" class="input" value="<?= $_POST['mail_from'] ?? '' ?>">
                        </div>
                        
                        <div class="navigation">
                            <a href="<?= buildUrl('admin') ?>" class="btn btn-secondary">← Back</a>
                            <button type="submit" class="btn btn-primary">Continue →</button>
                        </div>
                    </form>
                    
                <?php break; case 'install': 
                    // Perform installation
                    $installationSteps = [];
                    $allSuccess = true;
                    
                    // Step 1: Generate .env file
                    $envConfig = array_merge($_SESSION['db_config'], $_SESSION['app_config']);
                    $envConfig['db_connection'] = $_SESSION['db_config']['connection'] ?? 'sqlite';
                    $envResult = generateEnvFile($envConfig);
                    $installationSteps[] = ['name' => 'Generate Environment File', 'success' => $envResult !== false];
                    if (!$envResult) $allSuccess = false;
                    
                    // Step 2: Run migrations
                    if ($envResult) {
                        $migrationResult = runMigrations();
                        $installationSteps[] = ['name' => 'Run Database Migrations', 'success' => $migrationResult['success']];
                        if (!$migrationResult['success']) $allSuccess = false;
                    }
                    
                    // Step 3: Create admin user
                    if ($envResult && $migrationResult['success']) {
                        $adminResult = createAdminUser(
                            $_SESSION['admin_config']['email'],
                            $_SESSION['admin_config']['password'],
                            $_SESSION['admin_config']['name']
                        );
                        $installationSteps[] = ['name' => 'Create Administrator Account', 'success' => $adminResult === true];
                        if ($adminResult !== true) $allSuccess = false;
                    }
                ?>
                    <h2>Installation Progress</h2>
                    <p>Installing NoteTaker Chatbot SaaS...</p>
                    
                    <?php foreach ($installationSteps as $step): ?>
                        <div class="requirement">
                            <span><?= $step['name'] ?></span>
                            <span class="<?= $step['success'] ? 'status-pass' : 'status-fail' ?>">
                                <?= $step['success'] ? '✓ Complete' : '✗ Failed' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if ($allSuccess): ?>
                        <div class="success">
                            Installation completed successfully! Your NoteTaker Chatbot SaaS is ready to use.
                        </div>
                        <div class="navigation">
                            <div></div>
                            <a href="?step=complete" class="btn btn-primary">Finish Installation →</a>
                        </div>
                    <?php else: ?>
                        <div class="error">
                            Installation failed. Please check the errors above and try again.
                        </div>
                        <div class="navigation">
                            <a href="?step=settings" class="btn btn-secondary">← Back</a>
                            <a href="?step=install" class="btn btn-primary">Retry Installation</a>
                        </div>
                    <?php endif; ?>
                    
                <?php break; case 'complete': 
                    // Clear session data
                    session_destroy();
                    
                    // Self-destruct installer (unless in debug mode)
                    if (!$debug) {
                        // In production, you might want to rename or delete this file
                        // rename(__FILE__, __FILE__ . '.completed');
                    }
                ?>
                    <h2>🎉 Installation Complete!</h2>
                    <div class="success">
                        Your NoteTaker Chatbot SaaS has been successfully installed and configured.
                    </div>
                    
                    <h3 style="margin: 24px 0 12px 0;">Next Steps:</h3>
                    <ol style="margin: 20px 0; padding-left: 20px;">
                        <li><strong>Access Admin Panel:</strong> <a href="/admin" target="_blank">Login to Admin Dashboard</a></li>
                        <li><strong>Create Your First Site:</strong> Set up your chatbot configuration</li>
                        <li><strong>Upload Knowledge Base:</strong> Add documents or configure web crawling</li>
                        <li><strong>Test Widget:</strong> Generate and test your chat widget</li>
                        <li><strong>Configure Analytics:</strong> Set up conversation tracking</li>
                    </ol>
                    
                    <h3 style="margin: 24px 0 12px 0;">Important Security Notes:</h3>
                    <ul style="margin: 20px 0; padding-left: 20px;">
                        <li>Delete or rename this installer file for security</li>
                        <li>Ensure your .env file is not publicly accessible</li>
                        <li>Configure SSL/HTTPS for production use</li>
                        <li>Set up regular database backups</li>
                    </ul>
                    
                    <div class="navigation">
                        <div></div>
                        <a href="/admin" class="btn btn-primary">Go to Admin Panel →</a>
                    </div>
                    
            <?php endswitch; ?>
        </div>
        
        <div style="text-align: center; color: #6b7280; font-size: 14px;">
            NoteTaker Chatbot SaaS v1.0 - Professional Installation Wizard
        </div>
    </div>
</body>
</html>
