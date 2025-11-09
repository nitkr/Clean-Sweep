# Clean Sweep

A standalone PHP script designed to help with WordPress malware cleanup by re-installing plugins from the official WordPress.org repository.

## Purpose

During malware cleanup operations, WordPress plugins may become compromised. This tool allows you to:

- Identify all plugins installed from WordPress.org
- Create a complete backup of existing plugins
- Download and install the latest versions from the official repository
- Maintain a detailed log of all operations

## Key Features

- ✅ **Standalone Operation**: Works even when WordPress admin is inaccessible
- ✅ **Automatic Backup**: Creates timestamped backups before making changes
- ✅ **Repository Validation**: Only re-installs plugins from WordPress.org
- ✅ **Detailed Logging**: Comprehensive logs for audit trails
- ✅ **Browser & CLI Support**: Can be run via web browser or command line
- ✅ **Safety Checks**: Validates file permissions and WordPress bootstrap

## Usage

### Method 1: Web Browser (Recommended for most users)

1. **Upload the script**: Copy `clean-sweep.php` to your WordPress root directory (same level as `wp-config.php`)
2. **Run via browser**: Navigate to `http://yoursite.com/clean-sweep.php`
3. **Monitor progress**: Watch the real-time output in your browser
4. **Check results**: Review the generated log file and backup directory

### Method 2: Command Line (Advanced users)

```bash
# Upload the script to WordPress root directory
php clean-sweep.php
```

## What the Script Does

### **Two-Phase Process:**

**Phase 1: Analysis (Page Load)**
1. **Bootstraps WordPress**: Loads WordPress core functions without full initialization
2. **Plugin Discovery**: Scans all installed plugins and identifies WordPress.org plugins
3. **Analysis Display**: Shows comprehensive summary with plugin lists and safety warnings
4. **Manual Confirmation**: Displays prominent start button requiring user confirmation

**Phase 2: Re-installation (Button Click)**
1. **Backup Creation**: Creates complete backup of `wp-content/plugins/` with timestamp
2. **Bulk Re-installation**: Downloads latest versions from WordPress.org API
3. **Progress Tracking**: Real-time progress indicators and status updates
4. **Results Summary**: Detailed table showing success/failure for each plugin
5. **Final Verification**: Confirms all plugins are properly installed and accessible
6. **Cleanup**: Removes old plugin files and extracts new versions
7. **Logging**: Maintains detailed logs of all operations

## Safety Precautions

### Before Running:
- ✅ **Backup your database**: Use tools like phpMyAdmin or WP-CLI
- ✅ **Backup wp-content directory**: Especially themes and uploads
- ✅ **Test on staging**: If possible, test on a staging environment first
- ✅ **Check file permissions**: Ensure web server can write to `wp-content/plugins/`

### During Execution:
- 🔄 **Monitor progress**: Watch for errors in real-time
- 🛑 **Stop if issues**: The script will abort on critical errors
- 📝 **Review logs**: Check the generated log file for any warnings

### After Completion:
- ✅ **Hello Dolly removal**: Note that Hello Dolly demo plugin was automatically removed
- ✅ **Re-activate plugins**: Use WordPress admin to re-activate plugins
- ✅ **Test functionality**: Verify your site works correctly
- ✅ **Clean up**: Remove the script and backup files after successful cleanup

## Output Files

The script generates two types of files:

### Log Files
- Format: `plugin-reinstall-log-YYYY-MM-DD-HH-II-SS.txt`
- Contains: Detailed timestamped logs of all operations
- Location: WordPress root directory

### Backup Directories
- Format: `wp-content/plugins-backup-YYYY-MM-DD-HH-II-SS/`
- Contains: Complete copy of plugins directory before changes
- Location: WordPress root directory (same level as `wp-content/`)

## Security Features

- **IP Restriction**: Uncomment and configure IP whitelist for production use
- **Repository Validation**: Only processes plugins from WordPress.org
- **Error Handling**: Comprehensive error checking and graceful failures
- **Filesystem Safety**: Uses WordPress filesystem API for compatibility

## Requirements

- PHP 7.0 or higher
- WordPress 4.0 or higher
- Write permissions to `wp-content/plugins/`
- Internet connection for downloading plugins
- Access to WordPress admin include files (`wp-admin/includes/`)

## Malware Cleanup Compatibility

### ✅ **When the Script WILL Work:**
- Malware is **only in plugins/themes** (not WordPress core)
- WordPress core files are **intact and functional**
- `wp-load.php` is **accessible and executable**
- Database connection is **working**
- Web server/PHP is **running normally**
- File permissions allow **writing to wp-content/plugins/**

### ❌ **When the Script WON'T Work:**
- Malware has **corrupted WordPress core files**
- `wp-load.php` is **missing, corrupted, or inaccessible**
- Database connection is **broken or credentials compromised**
- Web server/PHP is **completely down**
- File permissions are **locked down preventing any writes**

### 🔧 **Recommended Malware Cleanup Workflow:**
1. **Isolate the site** - Take offline or restrict access
2. **Scan and identify** - Determine malware location and scope
3. **Backup everything** - Database, files, offsite storage
4. **Clean core files** - If corrupted, restore from clean WordPress install
5. **Run this script** - Re-install plugins from trusted sources
6. **Manual review** - Check each re-installed plugin
7. **Re-activate plugins** - Through WordPress admin
8. **Full security audit** - Change passwords, update everything
9. **Monitor and test** - Ensure site functions correctly

## Limitations

- Only re-installs plugins from WordPress.org (not premium/custom plugins)
- Does not handle plugin database migrations (rare, but possible)
- Does not update WordPress core or themes
- Requires functional WordPress core and database access

## Troubleshooting

### Common Issues:

**"Could not find wp-load.php"**
- Ensure the script is in your WordPress root directory
- Check file permissions on `wp-load.php`

**"Plugins directory is not writable"**
- Check file permissions: `chmod 755 wp-content/plugins/`
- Ensure web server user has write access

**"Failed to download plugin"**
- Check internet connection
- Verify WordPress.org API is accessible
- Check PHP timeout settings for large plugins

**Script times out**
- Run via command line instead of browser
- Increase PHP `max_execution_time`
- Process plugins in smaller batches (modify script)

### Recovery:
- Restore from backup directory if needed
- Check error logs for specific issues

## Customization

### IP Restrictions
Uncomment and modify the IP restriction code:
```php
$allowed_ips = ['127.0.0.1', '::1', 'YOUR_IP_HERE'];
```

### Batch Processing
For very large sites, modify the script to process plugins in batches.

### Custom Logging
Modify `log_message()` function for different logging destinations.

## Support

This script is provided as-is for malware cleanup assistance. Always:

1. Test on a development environment first
2. Have complete backups before running
3. Monitor execution closely
4. Verify site functionality after completion

## License

This script is released under the MIT License. Use at your own risk.
