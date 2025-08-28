# LogsReader PHP Setup Guide

## 1. Prerequisites
- Existing Apache 2.4+ installation
- PHP 7.4 or higher
- PHP Extensions:
  - sockets (for WebSocket support)
  - fileinfo
  - json

## 2. Installation Steps

### 2.1 Copy Files
1. Copy the files to your web server's directory:
```bash
# Example (adjust the paths according to your setup)
xcopy /E /I c:\Projects\remote_logs-main\logslive\* c:\your\path\to\logslive\
```

### 2.2 Configure Apache Directory

1. Add this directory configuration to your existing Apache configuration (httpd.conf):
```apache
<Directory "c:/your/path/to/logslive">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

Note: Replace "c:/your/path/to/logslive" with your actual path where you placed the application.

3. Create .htaccess file in the logreader directory:
```apache
Options +FollowSymLinks
RewriteEngine On

# Redirect all requests to index.php except for assets and api
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteCond %{REQUEST_URI} !^/assets/
RewriteCond %{REQUEST_URI} !^/api/
RewriteRule ^(.*)$ index.php [L,QSA]
```

### 2.3 Network Share Access

1. Mount the SMB share as a network drive:
```powershell
# Create a persistent network drive mapping
net use X: \\10.12.100.19\t$ /PERSISTENT:YES
```

2. Update PHP configuration (php.ini):
```ini
; Enable required extensions
extension=sockets
extension=fileinfo

; Increase timeout for network operations
default_socket_timeout = 60
max_execution_time = 300

; Allow URL file access (for SMB)
allow_url_fopen = On
```

### 2.4 WebSocket Server Setup

1. Install WebSocket server dependencies:
```bash
composer require cboden/ratchet
```

2. Start the WebSocket server:
```bash
php websocket_server.php
```

### 2.5 Configure the Application

1. Update config.php with your settings:
```php
// Map the network share path
define('LOG_DIRECTORY', 'X:/ACT/Logs/ACTSentinel/');
// or use the direct SMB path
define('LOG_DIRECTORY', '/run/user/1000/gvfs/smb-share:server=10.12.100.19,share=t$/ACT/Logs/ACTSentinel/');
```

2. Set proper permissions:
```bash
# For Windows, adjust the path to match your installation:
icacls "c:\your\path\to\logslive" /grant "NETWORK SERVICE":(OI)(CI)F
```

## 3. Testing the Installation

1. After making changes to Apache configuration, restart Apache to apply them:
```bash
httpd -k restart
```

2. Access the application through your existing localhost:
```
http://localhost/logslive
```

2. Check the logs:
- Open browser console (F12) for any JavaScript errors
- Check Apache error logs
- Check PHP error logs

## 4. Troubleshooting

### 4.1 SMB Share Access Issues
- Verify network connectivity to the SMB server
- Check credentials and permissions
- Test file access using:
```php
<?php
$testFile = LOG_DIRECTORY . '/' . LOG_FILE;
if (file_exists($testFile)) {
    echo "File accessible";
} else {
    echo "Cannot access file";
}
```

### 4.2 Real-time Updates Not Working
- Verify WebSocket server is running
- Check browser console for connection errors
- Verify firewall allows WebSocket connections

### 4.3 Permission Issues
- Check Apache process permissions
- Verify network share mounting
- Check file system permissions

## 5. Maintenance

### 5.1 Log Rotation
The application automatically handles daily log files based on the pattern:
```
ACTSentinel[YYYYMMDD].log
```

### 5.2 Performance Optimization
- Monitor memory usage
- Adjust MAX_ENTRIES in config.php if needed
- Consider implementing log caching for large files

## 6. Security Considerations

1. Protect sensitive information:
```apache
# Add to .htaccess
<Files "config.php">
    Order allow,deny
    Deny from all
</Files>
```

2. Implement authentication if needed
3. Keep PHP and Apache updated
4. Regular security audits

## 7. Support

For issues or questions:
1. Check Apache error logs
2. Check PHP error logs
3. Verify network connectivity
4. Test file permissions
