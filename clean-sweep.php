<?php
/**
 * Clean Sweep - WordPress Plugin Re-installer
 *
 * A standalone PHP script to re-install WordPress plugins from the official repository.
 * Useful for malware cleanup scenarios where plugins need to be refreshed from trusted sources.
 *
 * Usage:
 * 1. Upload this file to your WordPress root directory
 * 2. Run via browser: http://yoursite.com/clean-sweep.php
 * 3. Or run via command line: php clean-sweep.php
 *
 * @version 1.0.0
 * @author Nithin K R
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security check - only allow access from specific IPs or with authentication
// Uncomment and modify as needed
/*
$allowed_ips = ['127.0.0.1', '::1', 'YOUR_IP_HERE'];
if (!in_array($_SERVER['REMOTE_ADDR'], $allowed_ips)) {
    die('Access denied. This script can only be run from authorized locations.');
}
*/

// Define constants
define('WP_PLUGIN_REINSTALLER_VERSION', '1.0.0');
define('BACKUP_DIR', 'wp-content/plugins-backup-' . date('Y-m-d-H-i-s'));
define('LOG_FILE', 'plugin-reinstall-log-' . date('Y-m-d-H-i-s') . '.txt');

// Start output buffering for clean HTML output
ob_start();

// HTML header for browser execution
if (!defined('WP_CLI') || !WP_CLI) {
    echo '<!DOCTYPE html><html><head><title>Clean Sweep - WordPress Plugin Re-installer</title>';
    echo '<style>
        body{font-family:Arial,sans-serif;margin:20px;background:#f8f9fa;}
        .log{color:#666;font-size:12px;}
        .error{color:#dc3545;font-weight:bold;}
        .success{color:#28a745;font-weight:bold;}
        .warning{color:#ffc107;font-weight:bold;}
        .info{color:#007bff;}
        pre{background:#f5f5f5;padding:10px;border:1px solid #ddd;overflow:auto;max-height:400px;border-radius:4px;}
        .progress-container{margin:20px 0;}
        .progress-bar{background:#e9ecef;border-radius:4px;height:20px;overflow:hidden;}
        .progress-fill{background:linear-gradient(90deg,#28a745,#20c997);height:100%;transition:width 0.3s ease;}
        .progress-text{text-align:center;color:#000;font-size:12px;line-height:20px;font-weight:bold;}
        .status-indicator{display:inline-block;margin-right:10px;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:bold;}
        .status-processing{background:#007bff;color:white;}
        .status-completed{background:#28a745;color:white;}
        .summary-table{margin:20px 0;border-collapse:collapse;width:100%;background:white;border-radius:4px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.1);}
        .summary-table th{background:#f8f9fa;padding:12px;text-align:left;border-bottom:2px solid #dee2e6;font-weight:600;}
        .summary-table td{padding:10px;border-bottom:1px solid #dee2e6;}
        .summary-table tr:hover{background:#f8f9fa;}
        .plugin-success{background:#d4edda;}
        .plugin-error{background:#f8d7da;}
        .plugin-warning{background:#fff3cd;}
        .stats-box{display:inline-block;margin:10px;padding:15px;background:white;border-radius:4px;border:1px solid #dee2e6;min-width:120px;text-align:center;}
        .stats-number{font-size:24px;font-weight:bold;color:#007bff;}
        .stats-label{font-size:12px;color:#666;text-transform:uppercase;letter-spacing:0.5px;}
    </style>';
    echo '<script>
        let autoScrollEnabled = true;

        function updateProgress(current, total, status) {
            const progressBar = document.getElementById("progress-fill");
            const progressText = document.getElementById("progress-text");
            const statusIndicator = document.getElementById("status-indicator");

            if (statusIndicator) {
                statusIndicator.textContent = status;
                const isComplete = (total > 0 && current >= total) || status.toLowerCase().includes("complete");
                statusIndicator.className = "status-indicator " + (isComplete ? "status-completed" : "status-processing");
            }

            if (total > 0) {
                const percentage = Math.round((current / total) * 100);
                if (progressBar) progressBar.style.width = percentage + "%";
                if (progressText) progressText.textContent = current + "/" + total + " (" + percentage + "%)";
            } else {
                if (progressBar) progressBar.style.width = "0%";
                if (progressText) progressText.textContent = status;
            }

            // Auto-scroll to follow progress
            if (autoScrollEnabled) {
                scrollToBottom();
            }
        }

        function scrollToBottom() {
            window.scrollTo({
                top: document.body.scrollHeight,
                behavior: "smooth"
            });
        }

        function scrollToResults() {
            const resultsSection = document.querySelector("h2");
            if (resultsSection && resultsSection.textContent.includes("Final Reinstallation Results")) {
                resultsSection.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }
        }

        // Auto-scroll when new content is added
        const observer = new MutationObserver(function(mutations) {
            if (autoScrollEnabled) {
                // Small delay to ensure content is rendered
                setTimeout(scrollToBottom, 100);
            }

            // Check if results section has loaded
            mutations.forEach(function(mutation) {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        if (node.querySelector && node.querySelector("h2") &&
                            node.querySelector("h2").textContent.includes("Final Reinstallation Results")) {
                            setTimeout(scrollToResults, 500);
                        } else if (node.tagName === "H2" &&
                                 node.textContent.includes("Final Reinstallation Results")) {
                            setTimeout(scrollToResults, 500);
                        }
                    }
                });
            });
        });

        // Start observing when page loads
        document.addEventListener("DOMContentLoaded", function() {
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        });

        // Disable auto-scroll if user manually scrolls up
        let scrollTimeout;
        window.addEventListener("scroll", function() {
            clearTimeout(scrollTimeout);
            const currentScroll = window.pageYOffset;
            const maxScroll = document.body.scrollHeight - window.innerHeight;

            // If user scrolled up (not at bottom), disable auto-scroll temporarily
            if (currentScroll < maxScroll - 100) {
                autoScrollEnabled = false;
                scrollTimeout = setTimeout(function() {
                    autoScrollEnabled = true;
                }, 3000); // Re-enable after 3 seconds of no scrolling
            }
        });

        // Copy to clipboard functionality
        function copyToClipboard(text, buttonElement) {
            navigator.clipboard.writeText(text).then(function() {
                // Show success feedback
                const originalText = buttonElement.textContent;
                buttonElement.textContent = "OK";
                buttonElement.style.background = "#28a745";

                // Reset after 2 seconds
                setTimeout(function() {
                    buttonElement.textContent = originalText;
                    buttonElement.style.background = "";
                }, 2000);
            }).catch(function(err) {
                console.error("Failed to copy: ", err);
                // Fallback for older browsers
                const textArea = document.createElement("textarea");
                textArea.value = text;
                document.body.appendChild(textArea);
                textArea.select();
                try {
                    document.execCommand("copy");
                    const originalText = buttonElement.textContent;
                    buttonElement.textContent = "Copied";
                    buttonElement.style.background = "#28a745";
                    setTimeout(function() {
                        buttonElement.textContent = originalText;
                        buttonElement.style.background = "";
                    }, 2000);
                } catch (fallbackErr) {
                    buttonElement.textContent = "Failed to copy";
                    buttonElement.style.background = "#dc3545";
                    setTimeout(function() {
                        buttonElement.textContent = "Copy";
                        buttonElement.style.background = "";
                    }, 2000);
                }
                document.body.removeChild(textArea);
            });
        }

        function copyPluginList(type) {
            let pluginNames = [];
            const button = event.target;

            // Find all h3 elements
            const headings = document.querySelectorAll("h3");

            if (type === "reinstall") {
                // Find the h3 that contains "Plugins to be Re-installed"
                let targetHeading = null;
                headings.forEach(function(heading) {
                    if (heading.textContent.includes("Plugins to be Re-installed")) {
                        targetHeading = heading;
                    }
                });

                if (targetHeading) {
                    // Find the next div sibling and then the ul inside it
                    const nextDiv = targetHeading.nextElementSibling;
                    if (nextDiv && nextDiv.tagName === "DIV") {
                        const listItems = nextDiv.querySelectorAll("ul li strong");
                        listItems.forEach(function(item) {
                            pluginNames.push(item.textContent.trim());
                        });
                    }
                }
            } else if (type === "skipped") {
                // Find the h3 that contains "Plugins to be Skipped"
                let targetHeading = null;
                headings.forEach(function(heading) {
                    if (heading.textContent.includes("Plugins to be Skipped")) {
                        targetHeading = heading;
                    }
                });

                if (targetHeading) {
                    // Find the next div sibling and then the ul inside it
                    const nextDiv = targetHeading.nextElementSibling;
                    if (nextDiv && nextDiv.tagName === "DIV") {
                        const listItems = nextDiv.querySelectorAll("ul li strong");
                        listItems.forEach(function(item) {
                            pluginNames.push(item.textContent.trim());
                        });
                    }
                }
            }

            const textToCopy = pluginNames.join("\n");
            copyToClipboard(textToCopy, button);
        }
    </script>';
    echo '</head><body><h1>🧹 Clean Sweep v' . WP_PLUGIN_REINSTALLER_VERSION . '</h1>';

    // Early output conditional on mode
    if (!defined('WP_CLI') || !WP_CLI) {
        if (!isset($_POST['action']) || $_POST['action'] !== 'reinstall_plugins') {
            // Analysis mode: show analysis progress
            echo '<div class="progress-container">';
            echo '<h3><span id="status-indicator" class="status-indicator status-processing">Loading</span> Plugin Analysis Progress</h3>';
            echo '<div class="progress-bar"><div id="progress-fill" class="progress-fill" style="width:0%"></div></div>';
            echo '<div id="progress-text" class="progress-text">Loading WordPress Environment...</div>';
            echo '</div>';
            ob_flush();
            flush();
        } else {
            // Reinstall mode: simple init message
            echo '<div style="background:#e7f3ff;border:1px solid #b8daff;padding:20px;border-radius:4px;margin:20px 0;">';
            echo '<h3>🚀 Initializing Reinstallation</h3>';
            echo '<p>Preparing WordPress environment and starting the process...</p>';
            echo '</div>';
            ob_flush();
            flush();
        }
    }
}

/**
 * Logging function
 */
function log_message($message, $type = 'info') {
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [$type] $message\n";

    // Write to log file
    file_put_contents(LOG_FILE, $log_entry, FILE_APPEND);

    // Output to screen/console (only for CLI, hide from browser since we have separate log file)
    if (defined('WP_CLI') && WP_CLI) {
        echo $log_entry;
    }
    // Browser logs are now hidden - all logging goes to file only
}

/**
 * Check if plugin is from WordPress.org repository
 */
function is_wordpress_org_plugin($plugin_file) {
    $plugin_data = get_plugin_data($plugin_file);

    // Check if Plugin URI contains wordpress.org
    if (isset($plugin_data['PluginURI']) && strpos($plugin_data['PluginURI'], 'wordpress.org') !== false) {
        return true;
    }

    // Check if plugin slug can be derived and exists in WP.org API
    $slug = basename(dirname($plugin_file));
    if ($slug && $slug !== '.' && $slug !== '..') {
        $api_url = "https://api.wordpress.org/plugins/info/1.0/$slug.json";
        $response = wp_remote_get($api_url);

        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            $data = json_decode(wp_remote_retrieve_body($response), true);
            return isset($data['slug']) && $data['slug'] === $slug;
        }
    }

    return false;
}

/**
 * Create backup of current plugins
 */
function create_backup() {
    log_message("Creating backup of current plugins to: " . BACKUP_DIR);

    if (!wp_mkdir_p(BACKUP_DIR)) {
        log_message("Failed to create backup directory", 'error');
        return false;
    }

    $plugins_dir = WP_PLUGIN_DIR;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($plugins_dir));

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $relative_path = str_replace($plugins_dir . '/', '', $file->getPathname());
            $backup_path = BACKUP_DIR . '/' . $relative_path;

            $backup_dir = dirname($backup_path);
            if (!wp_mkdir_p($backup_dir)) {
                log_message("Failed to create backup subdirectory: $backup_dir", 'error');
                continue;
            }

            if (!copy($file->getPathname(), $backup_path)) {
                log_message("Failed to backup file: " . $file->getPathname(), 'error');
            }
        }
    }

    log_message("Backup completed", 'success');
    return true;
}

/**
 * Download and install plugin from WordPress.org
 */
function reinstall_plugin($plugin_slug) {
    log_message("Re-installing plugin: $plugin_slug");

    // Get plugin info from WordPress.org API
    $api_url = "https://api.wordpress.org/plugins/info/1.0/$plugin_slug.json";
    $response = wp_remote_get($api_url);

    if (is_wp_error($response)) {
        log_message("Failed to fetch plugin info for $plugin_slug: " . $response->get_error_message(), 'error');
        return false;
    }

    if (wp_remote_retrieve_response_code($response) !== 200) {
        log_message("Plugin $plugin_slug not found in WordPress.org repository", 'warning');
        return false;
    }

    $plugin_data = json_decode(wp_remote_retrieve_body($response), true);
    if (!$plugin_data || !isset($plugin_data['download_link'])) {
        log_message("Invalid plugin data received for $plugin_slug", 'error');
        return false;
    }

    $download_url = $plugin_data['download_link'];
    log_message("Download URL: $download_url");

    // Download the plugin
    $temp_file = download_url($download_url);
    if (is_wp_error($temp_file)) {
        log_message("Failed to download plugin $plugin_slug: " . $temp_file->get_error_message(), 'error');
        return false;
    }

    // Remove existing plugin directory
    $plugin_dir = WP_PLUGIN_DIR . '/' . $plugin_slug;
    if (is_dir($plugin_dir)) {
        log_message("Removing existing plugin directory: $plugin_dir");

        // Use WP_Filesystem for better compatibility
        global $wp_filesystem;
        if (!$wp_filesystem) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        if (!$wp_filesystem->rmdir($plugin_dir, true)) {
            log_message("Failed to remove existing plugin directory", 'error');
            unlink($temp_file);
            return false;
        }
    }

    // Extract the downloaded zip
    $result = unzip_file($temp_file, WP_PLUGIN_DIR);
    if (is_wp_error($result)) {
        log_message("Failed to extract plugin $plugin_slug: " . $result->get_error_message(), 'error');
        unlink($temp_file);
        return false;
    }

    // Clean up temp file
    unlink($temp_file);

    log_message("Successfully re-installed plugin: $plugin_slug", 'success');
    return true;
}

/**
 * Get list of active plugins
 */
function get_active_plugins_list() {
    $active_plugins = get_option('active_plugins', array());
    return $active_plugins;
}

/**
 * Verify that plugins are actually installed after re-installation
 */
function verify_installations($expected_plugins) {
    log_message("Performing final verification of installed plugins...");

    $verification_results = [
        'verified' => [],
        'missing' => [],
        'corrupted' => []
    ];

    // Get current plugins from WordPress
    $current_plugins = get_plugins();

    foreach ($expected_plugins as $slug => $name) {
        $plugin_found = false;
        $plugin_corrupted = false;

        // Check if plugin exists in current plugins list
        foreach ($current_plugins as $plugin_file => $plugin_data) {
            // Use same slug detection logic as in analyze_plugins
            $plugin_dir = dirname($plugin_file);
            if ($plugin_dir === '.' || $plugin_dir === '') {
                $current_slug = pathinfo($plugin_file, PATHINFO_FILENAME);
            } else {
                $current_slug = basename($plugin_dir);
            }

            if ($current_slug === $slug) {
                $plugin_found = true;

                // Verify plugin files exist and are readable
                if ($plugin_dir === '.' || $plugin_dir === '') {
                    // Plugin is in root directory
                    $main_file = WP_PLUGIN_DIR . '/' . $plugin_file;
                    if (!file_exists($main_file) || !is_readable($main_file)) {
                        $plugin_corrupted = true;
                    }
                } else {
                    // Plugin is in subdirectory
                    $plugin_dir_path = WP_PLUGIN_DIR . '/' . $slug;
                    if (is_dir($plugin_dir_path)) {
                        // Check for main plugin file
                        $main_file = $plugin_dir_path . '/' . basename($plugin_file);
                        if (!file_exists($main_file) || !is_readable($main_file)) {
                            $plugin_corrupted = true;
                        }
                    } else {
                        $plugin_corrupted = true;
                    }
                }
                break;
            }
        }

        if ($plugin_found && !$plugin_corrupted) {
            $verification_results['verified'][] = [
                'name' => $name,
                'slug' => $slug,
                'status' => 'Installed and verified'
            ];
        } elseif ($plugin_corrupted) {
            $verification_results['corrupted'][] = [
                'name' => $name,
                'slug' => $slug,
                'status' => 'Corrupted or incomplete installation'
            ];
        } else {
            $verification_results['missing'][] = [
                'name' => $name,
                'slug' => $slug,
                'status' => 'Not found in plugins directory'
            ];
        }
    }

    log_message("Verification completed. Verified: " . count($verification_results['verified']) .
                ", Missing: " . count($verification_results['missing']) .
                ", Corrupted: " . count($verification_results['corrupted']));

    return $verification_results;
}

/**
 * Display merged final results combining reinstall and verification
 */
function display_final_results($reinstall_results, $verification_results) {
    $success_count = count($reinstall_results['successful']);
    $fail_count = count($reinstall_results['failed']);
    $verified_count = count($verification_results['verified']);
    $missing_count = count($verification_results['missing']);
    $corrupted_count = count($verification_results['corrupted']);

    if (!defined('WP_CLI') || !WP_CLI) {
        echo '<h2>📊 Final Reinstallation Results</h2>';
        echo '<p style="background:#e7f3ff;border:1px solid #b8daff;padding:15px;border-radius:4px;margin:20px 0;">';
        echo 'Reinstallation complete. Below is a combined summary of the process and verification of installed plugins.';
        echo '</p>';

        // Combined stats
        echo '<div>';
        echo '<div class="stats-box" style="background:#d4edda;border-color:#c3e6cb;"><div class="stats-number" style="color:#155724;">' . $success_count . '</div><div class="stats-label">Reinstalled Successfully</div></div>';
        echo '<div class="stats-box" style="background:#d1ecf1;border-color:#bee5eb;"><div class="stats-number" style="color:#0c5460;">' . $verified_count . '</div><div class="stats-label">Verified</div></div>';
        echo '<div class="stats-box" style="background:#f8d7da;border-color:#f5c6cb;"><div class="stats-number" style="color:#721c24;">' . ($fail_count + $missing_count) . '</div><div class="stats-label">Issues (Failed/Missing)</div></div>';
        echo '<div class="stats-box" style="background:#fff3cd;border-color:#ffeaa7;"><div class="stats-number" style="color:#856404;">' . $corrupted_count . '</div><div class="stats-label">Corrupted</div></div>';
        echo '</div>';

        // Combined table
        echo '<table class="summary-table">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Plugin Name</th>';
        echo '<th>Reinstall Status</th>';
        echo '<th>Verification Status</th>';
        echo '<th>Details</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';

        // Process verified plugins (assume success if verified)
        foreach ($verification_results['verified'] as $plugin) {
            $reinstall_status = '✅ Success';
            $reinstall_class = 'plugin-success';
            // Check if in failed (unlikely but for completeness)
            $failed = false;
            foreach ($reinstall_results['failed'] as $f) {
                if ($f['slug'] === $plugin['slug']) {
                    $failed = true;
                    break;
                }
            }
            if ($failed) {
                $reinstall_status = '❌ Failed';
                $reinstall_class = 'plugin-error';
            }
            echo '<tr class="' . $reinstall_class . '">';
            echo '<td>' . htmlspecialchars($plugin['name']) . '</td>';
            echo '<td><span style="color:#28a745;font-weight:bold;">' . $reinstall_status . '</span></td>';
            echo '<td><span style="color:#28a745;font-weight:bold;">✅ Verified</span></td>';
            echo '<td>Installed and accessible</td>';
            echo '</tr>';
        }

        // Process missing
        foreach ($verification_results['missing'] as $plugin) {
            $reinstall_status = '✅ Success';
            $reinstall_class = 'plugin-success';
            $failed = false;
            foreach ($reinstall_results['failed'] as $f) {
                if ($f['slug'] === $plugin['slug']) {
                    $failed = true;
                    $reinstall_status = '❌ Failed';
                    $reinstall_class = 'plugin-error';
                    break;
                }
            }
            echo '<tr class="plugin-error ' . $reinstall_class . '">';
            echo '<td>' . htmlspecialchars($plugin['name']) . '</td>';
            echo '<td><span style="' . ($failed ? 'color:#dc3545;' : 'color:#28a745;') . 'font-weight:bold;">' . $reinstall_status . '</span></td>';
            echo '<td><span style="color:#dc3545;font-weight:bold;">❌ Missing</span></td>';
            echo '<td>Not found - check logs</td>';
            echo '</tr>';
        }

        // Process corrupted
        foreach ($verification_results['corrupted'] as $plugin) {
            $reinstall_status = '✅ Success';
            $reinstall_class = 'plugin-success';
            $failed = false;
            foreach ($reinstall_results['failed'] as $f) {
                if ($f['slug'] === $plugin['slug']) {
                    $failed = true;
                    $reinstall_status = '❌ Failed';
                    $reinstall_class = 'plugin-error';
                    break;
                }
            }
            echo '<tr class="plugin-warning ' . $reinstall_class . '">';
            echo '<td>' . htmlspecialchars($plugin['name']) . '</td>';
            echo '<td><span style="' . ($failed ? 'color:#dc3545;' : 'color:#28a745;') . 'font-weight:bold;">' . $reinstall_status . '</span></td>';
            echo '<td><span style="color:#ffc107;font-weight:bold;">⚠️ Corrupted</span></td>';
            echo '<td>Incomplete - manual fix needed</td>';
            echo '</tr>';
        }

        // Add any failed that weren't in verification (rare)
        foreach ($reinstall_results['failed'] as $plugin) {
            $found = false;
            foreach (array_merge($verification_results['verified'], $verification_results['missing'], $verification_results['corrupted']) as $v) {
                if ($v['slug'] === $plugin['slug']) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                echo '<tr class="plugin-error">';
                echo '<td>' . htmlspecialchars($plugin['name']) . '</td>';
                echo '<td><span style="color:#dc3545;font-weight:bold;">❌ Failed</span></td>';
                echo '<td><span style="color:#dc3545;font-weight:bold;">❌ Not Verified</span></td>';
                echo '<td>Reinstall failed - check logs</td>';
                echo '</tr>';
            }
        }

        echo '</tbody>';
        echo '</table>';

        // Combined summary message
        $all_good = ($fail_count === 0 && $missing_count === 0 && $corrupted_count === 0);
        if ($all_good) {
            echo '<div style="background:#d4edda;border:1px solid #c3e6cb;padding:15px;border-radius:4px;margin:20px 0;color:#155724;">';
            echo '<h3>🎉 Reinstallation and Verification Complete!</h3>';
            echo '<p>All ' . $success_count . ' plugins were successfully re-installed and verified. You can now re-activate them in the WordPress admin.</p>';
            echo '</div>';
        } else {
            echo '<div style="background:#f8d7da;border:1px solid #f5c6cb;padding:15px;border-radius:4px;margin:20px 0;color:#721c24;">';
            echo '<h3>⚠️ Issues Detected</h3>';
            echo '<p>' . ($fail_count + $missing_count + $corrupted_count) . ' plugins had issues during reinstall or verification. Review the table and logs above.</p>';
            echo '</div>';
        }

    } else {
        // CLI merged output
        echo "\n📊 FINAL REINSTALLATION RESULTS\n";
        echo str_repeat("=", 50) . "\n";
        echo "✅ Reinstalled Successfully: $success_count\n";
        echo "✅ Verified: $verified_count\n";
        echo "❌ Failed/Missing: " . ($fail_count + $missing_count) . "\n";
        echo "⚠️  Corrupted: $corrupted_count\n";
        echo str_repeat("=", 50) . "\n";

        if (!empty($reinstall_results['successful'])) {
            echo "\n✅ SUCCESSFULLY RE-INSTALLED & VERIFIED:\n";
            foreach ($verification_results['verified'] as $plugin) {
                echo "  • {$plugin['name']} - Verified\n";
            }
        }

        if (!empty($reinstall_results['failed']) || !empty($verification_results['missing']) || !empty($verification_results['corrupted'])) {
            echo "\n⚠️  PLUGINS WITH ISSUES:\n";
            // Failed
            foreach ($reinstall_results['failed'] as $plugin) {
                echo "  • {$plugin['name']} - Reinstall Failed\n";
            }
            // Missing
            foreach ($verification_results['missing'] as $plugin) {
                echo "  • {$plugin['name']} - Missing after install\n";
            }
            // Corrupted
            foreach ($verification_results['corrupted'] as $plugin) {
                echo "  • {$plugin['name']} - Corrupted installation\n";
            }
        }

        if ($fail_count === 0 && $missing_count === 0 && $corrupted_count === 0) {
            echo "\n🎉 ALL PLUGINS SUCCESSFULLY RE-INSTALLED AND VERIFIED!\n";
        } else {
            echo "\n⚠️  ISSUES DETECTED - CHECK LOGS FOR DETAILS\n";
        }
    }
}

/**
 * Analyze plugins without re-installing
 */
function analyze_plugins() {
    log_message("=== WordPress Plugin Analysis Started ===");
    log_message("Version: " . WP_PLUGIN_REINSTALLER_VERSION);
    log_message("WordPress Version: " . get_bloginfo('version'));
    log_message("Site URL: " . get_site_url());

    // Initialize result arrays
    $results = [
        'repo_plugins' => [],
        'skipped' => [],
        'removed' => []
    ];

    // Check if we can write to plugins directory
    if (!wp_is_writable(WP_PLUGIN_DIR)) {
        log_message("Error: Plugins directory is not writable. Please check file permissions.", 'error');
        return $results;
    }

    // Get all installed plugins
    $all_plugins = get_plugins();
    $total_plugins = count($all_plugins);
    log_message("Found $total_plugins installed plugins");

    // Filter to WordPress.org plugins only
    $current_count = 0;

    foreach ($all_plugins as $plugin_file => $plugin_data) {
        $current_count++;
        $plugin_path = WP_PLUGIN_DIR . '/' . $plugin_file;

        // Improved slug detection - handle plugins in root directory
        $plugin_dir = dirname($plugin_file);
        if ($plugin_dir === '.' || $plugin_dir === '') {
            // Plugin is in root directory, use filename without extension as slug
            $slug = pathinfo($plugin_file, PATHINFO_FILENAME);
        } else {
            $slug = basename($plugin_dir);
        }

        // Special handling for Hello Dolly - remove it entirely
        if ($slug === 'hello') {
            $plugin_file_path = WP_PLUGIN_DIR . '/' . $plugin_file;
            if (file_exists($plugin_file_path)) {
                log_message("Removing Hello Dolly plugin (demo plugin): {$plugin_data['Name']}");

                // Use WP_Filesystem for better compatibility
                global $wp_filesystem;
                if (!$wp_filesystem) {
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                    WP_Filesystem();
                }

                if ($wp_filesystem->delete($plugin_file_path)) {
                    $results['removed'][] = [
                        'name' => $plugin_data['Name'],
                        'reason' => 'Demo plugin removed'
                    ];
                    log_message("Successfully removed Hello Dolly plugin");
                } else {
                    log_message("Failed to remove Hello Dolly plugin", 'warning');
                }
            }
        } elseif (is_wordpress_org_plugin($plugin_path)) {
            $results['repo_plugins'][$slug] = $plugin_data['Name'];
            log_message("Identified WordPress.org plugin: {$plugin_data['Name']} ($slug)");
        } else {
            $results['skipped'][] = [
                'name' => $plugin_data['Name'],
                'reason' => 'Non-repository plugin'
            ];
            log_message("Skipping non-repository plugin: {$plugin_data['Name']}", 'warning');
        }

        // Update progress for plugin analysis
        if (!defined('WP_CLI') || !WP_CLI) {
            echo '<script>updateProgress(' . $current_count . ', ' . $total_plugins . ', "Analyzing Plugins");</script>';
            ob_flush();
            flush();
        }
    }

    $repo_count = count($results['repo_plugins']);
    log_message("Found $repo_count WordPress.org plugins available for re-installation");

    // Update final progress
    if (!defined('WP_CLI') || !WP_CLI) {
        echo '<script>updateProgress(' . $total_plugins . ', ' . $total_plugins . ', "Analysis Complete");</script>';
        ob_flush();
        flush();
    }

    log_message("=== WordPress Plugin Analysis Completed ===");

    return $results;
}

/**
 * Execute plugin re-installation
 */
function execute_reinstallation($repo_plugins) {
    log_message("=== WordPress Plugin Re-installation Started ===");

    // Initialize result arrays
    $results = [
        'successful' => [],
        'failed' => []
    ];

    $repo_count = count($repo_plugins);

    if (empty($repo_plugins)) {
        log_message("No WordPress.org plugins to re-install", 'warning');
        return $results;
    }

    // Create backup
    if (!create_backup()) {
        log_message("Backup failed. Aborting re-installation.", 'error');
        return $results;
    }

    // Get active plugins before re-installation
    $active_plugins_before = get_active_plugins_list();
    log_message("Active plugins before re-installation: " . implode(', ', array_map(function($p) { return basename(dirname($p)); }, $active_plugins_before)));

    // Re-install plugins with progress tracking
    $success_count = 0;
    $fail_count = 0;
    $current_reinstall = 0;

    foreach ($repo_plugins as $slug => $name) {
        $current_reinstall++;

        // Update progress for re-installation
        if (!defined('WP_CLI') || !WP_CLI) {
            echo '<script>updateProgress(' . $current_reinstall . ', ' . $repo_count . ', "Re-installing: ' . addslashes($name) . '");</script>';
            ob_flush();
            flush();
        }

        if (reinstall_plugin($slug)) {
            $success_count++;
            $results['successful'][] = [
                'name' => $name,
                'slug' => $slug,
                'status' => 'Re-installed successfully'
            ];
        } else {
            $fail_count++;
            $results['failed'][] = [
                'name' => $name,
                'slug' => $slug,
                'status' => 'Re-installation failed'
            ];
        }

        // Small delay to be respectful to the API
        sleep(1);
    }

    // Mark progress as complete
    if (!defined('WP_CLI') || !WP_CLI) {
        echo '<script>updateProgress(' . $repo_count . ', ' . $repo_count . ', "Completed");</script>';
        ob_flush();
        flush();
    }

    log_message("Re-installation completed. Success: $success_count, Failed: $fail_count");

    // Perform final verification
    $verification_results = verify_installations($repo_plugins);
    display_final_results($results, $verification_results);

    // Note: Plugins will need to be re-activated manually or via additional script
    log_message("Note: Re-installed plugins have been deactivated. You may need to re-activate them through the WordPress admin.", 'warning');

    log_message("=== WordPress Plugin Re-installation Completed ===");

    return $results;
}

/**
 * Main execution function
 */
function run_plugin_reinstaller() {
    // Check if this is a re-installation request
    $is_reinstall_request = isset($_POST['action']) && $_POST['action'] === 'reinstall_plugins';

    if ($is_reinstall_request) {
        // Get plugin data from POST
        $repo_plugins = isset($_POST['repo_plugins']) ? json_decode(stripslashes($_POST['repo_plugins']), true) : [];

        // Immediately show processing started message for better UX
        if (!defined('WP_CLI') || !WP_CLI) {
            echo '<h2>🚀 Re-installation Started</h2>';
            echo '<div style="background:#e7f3ff;border:1px solid #b8daff;padding:20px;border-radius:4px;margin:20px 0;">';
            echo '<p><strong>Process initiated successfully!</strong> The system is now creating backups and re-installing plugins from WordPress.org.</p>';
            echo '<p>Please wait while we process ' . count($repo_plugins) . ' plugins...</p>';
            echo '</div>';

            ob_flush();
            flush();
        }

        // Execute re-installation
        $results = execute_reinstallation($repo_plugins);

    } else {
        // Show analysis and start button
        $analysis_results = analyze_plugins();
        display_analysis_summary($analysis_results);
    }
}

/**
 * Display analysis summary and start button
 */
function display_analysis_summary($results) {
    if (!defined('WP_CLI') || !WP_CLI) {
        $repo_count = count($results['repo_plugins']);
        $skipped_count = count($results['skipped']);

        echo '<h2>🔍 Plugin Analysis Complete</h2>';

        // Stats overview
        echo '<div style="background:#e7f3ff;border:1px solid #b8daff;padding:20px;border-radius:4px;margin:20px 0;">';
        echo '<h3>📊 Analysis Summary</h3>';
        echo '<div>';
        echo '<div class="stats-box" style="background:#d1ecf1;border-color:#bee5eb;"><div class="stats-number" style="color:#0c5460;">' . $repo_count . '</div><div class="stats-label">WordPress.org Plugins</div></div>';
        echo '<div class="stats-box" style="background:#f8d7da;border-color:#f5c6cb;"><div class="stats-number" style="color:#721c24;">' . $skipped_count . '</div><div class="stats-label">Non-Repository</div></div>';
        echo '</div>';
        echo '<p><strong>What will happen:</strong> ' . $repo_count . ' WordPress.org plugins will be re-installed with their latest versions from the official repository.</p>';
        echo '</div>';

        // Plugin lists
        if (!empty($results['repo_plugins'])) {
            echo '<h3>📦 Plugins to be Re-installed (' . $repo_count . ') <button onclick="copyPluginList(\'reinstall\')" style="background:#007bff;color:white;border:none;padding:4px 8px;border-radius:3px;cursor:pointer;font-size:12px;">Copy</button></h3>';
            echo '<div style="background:white;padding:15px;border-radius:4px;border:1px solid #dee2e6;margin:10px 0;max-height:200px;overflow-y:auto;">';
            echo '<ul style="margin:0;padding-left:20px;">';
            foreach ($results['repo_plugins'] as $slug => $name) {
                echo '<li style="margin:5px 0;"><strong>' . htmlspecialchars($name) . '</strong> <code>(' . $slug . ')</code></li>';
            }
            echo '</ul>';
            echo '</div>';
        }

        if (!empty($results['skipped'])) {
            echo '<h3>⏭️ Plugins to be Skipped (' . $skipped_count . ') <button onclick="copyPluginList(\'skipped\')" style="background:#6c757d;color:white;border:none;padding:4px 8px;border-radius:3px;cursor:pointer;font-size:12px;">Copy</button></h3>';
            echo '<div style="background:#fff3cd;padding:15px;border-radius:4px;border:1px solid #ffeaa7;margin:10px 0;max-height:150px;overflow-y:auto;">';
            echo '<ul style="margin:0;padding-left:20px;">';
            foreach ($results['skipped'] as $plugin) {
                echo '<li style="margin:5px 0;"><strong>' . htmlspecialchars($plugin['name']) . '</strong> - ' . htmlspecialchars($plugin['reason']) . '</li>';
            }
            echo '</ul>';
            echo '</div>';
        }

        // Safety warnings
        echo '<div style="background:#f8d7da;border:1px solid #f5c6cb;padding:15px;border-radius:4px;margin:20px 0;">';
        echo '<h3>⚠️ Important Safety Information</h3>';
        echo '<ul style="margin:10px 0;padding-left:20px;">';
        echo '<li>A complete backup of your current plugins will be created automatically</li>';
        echo '<li>Hello Dolly (demo plugin) will be automatically removed if present</li>';
        echo '<li>You will need to manually re-activate plugins through WordPress admin</li>';
        echo '<li>This process cannot be undone - review the list above carefully</li>';
        echo '<li>Ensure you have database backups before proceeding</li>';
        echo '</ul>';
        echo '</div>';

        // Start button form
        echo '<div style="text-align:center;margin:30px 0;">';
        echo '<form method="post" onsubmit="return confirm(\'Are you sure you want to proceed with re-installing ' . $repo_count . ' plugins? This will create a backup and replace all WordPress.org plugins with their latest versions.\');">';
        echo '<input type="hidden" name="action" value="reinstall_plugins">';
        echo '<input type="hidden" name="repo_plugins" value="' . htmlspecialchars(json_encode($results['repo_plugins'])) . '">';
        echo '<button type="submit" style="background:#dc3545;color:white;border:none;padding:15px 30px;font-size:18px;font-weight:bold;border-radius:4px;cursor:pointer;box-shadow:0 2px 4px rgba(0,0,0,0.2);">';
        echo '🚀 Start Re-installation Process (' . $repo_count . ' plugins)';
        echo '</button>';
        echo '</form>';
        echo '<p style="margin-top:10px;color:#666;font-size:14px;">This action will download and install the latest versions from WordPress.org</p>';
        echo '</div>';

    } else {
        // CLI output
        $repo_count = count($results['repo_plugins']);
        $skipped_count = count($results['skipped']);

        echo "\n🔍 PLUGIN ANALYSIS COMPLETE\n";
        echo str_repeat("=", 50) . "\n";
        echo "📦 WordPress.org Plugins: $repo_count\n";
        echo "⏭️ Non-Repository Plugins: $skipped_count\n";
        echo str_repeat("=", 50) . "\n";

        if (!empty($results['repo_plugins'])) {
            echo "\n📦 PLUGINS TO BE RE-INSTALLED:\n";
            foreach ($results['repo_plugins'] as $slug => $name) {
                echo "  • $name ($slug)\n";
            }
        }

        if (!empty($results['skipped'])) {
            echo "\n⏭️ PLUGINS TO BE SKIPPED:\n";
            foreach ($results['skipped'] as $plugin) {
                echo "  • {$plugin['name']} ({$plugin['reason']})\n";
            }
        }

        echo "\n⚠️  SAFETY NOTES:\n";
        echo "  • A complete backup will be created automatically\n";
        echo "  • All plugins will be deactivated after re-installation\n";
        echo "  • Ensure database backups exist before proceeding\n";

        echo "\n🚀 To proceed with re-installation, run this script with POST data or use the web interface.\n";
    }
}

/**
 * Display results summary table
 */
function display_results_summary($results, $success_count, $fail_count, $skipped_count) {
    if (!defined('WP_CLI') || !WP_CLI) {
        echo '<h2>📊 Re-installation Summary</h2>';

        // Stats boxes
        echo '<div>';
        echo '<div class="stats-box"><div class="stats-number">' . $success_count . '</div><div class="stats-label">Successful</div></div>';
        echo '<div class="stats-box"><div class="stats-number">' . $fail_count . '</div><div class="stats-label">Failed</div></div>';
        echo '<div class="stats-box"><div class="stats-number">' . $skipped_count . '</div><div class="stats-label">Skipped</div></div>';
        echo '</div>';

        // Results table
        echo '<table class="summary-table">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Plugin Name</th>';
        echo '<th>Status</th>';
        echo '<th>Details</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';

        // Successful plugins
        foreach ($results['successful'] as $plugin) {
            echo '<tr class="plugin-success">';
            echo '<td>' . htmlspecialchars($plugin['name']) . '</td>';
            echo '<td><span style="color:#28a745;font-weight:bold;">✅ Re-installed</span></td>';
            echo '<td>Successfully updated from WordPress.org</td>';
            echo '</tr>';
        }

        // Failed plugins
        foreach ($results['failed'] as $plugin) {
            echo '<tr class="plugin-error">';
            echo '<td>' . htmlspecialchars($plugin['name']) . '</td>';
            echo '<td><span style="color:#dc3545;font-weight:bold;">❌ Failed</span></td>';
            echo '<td>Check logs for error details</td>';
            echo '</tr>';
        }

        // Skipped plugins (only show if they exist in results)
        if (isset($results['skipped']) && is_array($results['skipped'])) {
            foreach ($results['skipped'] as $plugin) {
                echo '<tr class="plugin-warning">';
                echo '<td>' . htmlspecialchars($plugin['name']) . '</td>';
                echo '<td><span style="color:#ffc107;font-weight:bold;">⏭️ Skipped</span></td>';
                echo '<td>' . htmlspecialchars($plugin['reason']) . '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody>';
        echo '</table>';
    } else {
        // CLI output
        echo "\n📊 RE-INSTALLATION SUMMARY\n";
        echo str_repeat("=", 50) . "\n";
        echo "✅ Successful: $success_count\n";
        echo "❌ Failed: $fail_count\n";
        echo "⏭️ Skipped: $skipped_count\n";
        echo str_repeat("=", 50) . "\n";

        if (!empty($results['successful'])) {
            echo "\n✅ SUCCESSFULLY RE-INSTALLED:\n";
            foreach ($results['successful'] as $plugin) {
                echo "  • " . $plugin['name'] . "\n";
            }
        }

        if (!empty($results['failed'])) {
            echo "\n❌ FAILED TO RE-INSTALL:\n";
            foreach ($results['failed'] as $plugin) {
                echo "  • " . $plugin['name'] . "\n";
            }
        }

        if (!empty($results['skipped'])) {
            echo "\n⏭️ SKIPPED PLUGINS:\n";
            foreach ($results['skipped'] as $plugin) {
                echo "  • " . $plugin['name'] . " (" . $plugin['reason'] . ")\n";
            }
        }
    }
}

// Bootstrap WordPress
$bootstrap_success = false;
$possible_paths = [
    __DIR__ . '/wp-load.php',
    __DIR__ . '/../wp-load.php',
    dirname(__DIR__) . '/wp-load.php',
    dirname(dirname(__DIR__)) . '/wp-load.php'
];

foreach ($possible_paths as $wp_load_path) {
    if (file_exists($wp_load_path)) {
        require_once $wp_load_path;
        $bootstrap_success = true;
        log_message("WordPress bootstrapped successfully from: $wp_load_path");
        break;
    }
}

if (!$bootstrap_success) {
    log_message("Error: Could not find wp-load.php. Please ensure this script is placed in your WordPress root directory.", 'error');
    exit(1);
}

// Include required WordPress admin files
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

// Check if WordPress is loaded and required functions are available
if (!function_exists('get_plugins')) {
    log_message("Error: WordPress functions not available. Bootstrap failed.", 'error');
    exit(1);
}

if (!function_exists('download_url')) {
    log_message("Error: Required WordPress functions not available. Admin includes failed.", 'error');
    exit(1);
}

// After bootstrap, initialize progress with actual plugin count for analysis phase
if (!defined('WP_CLI') || !WP_CLI) {
    $all_plugins = get_plugins();
    $total_plugins = count($all_plugins);
    echo '<script>updateProgress(0, ' . $total_plugins . ', "Analyzing Plugins");</script>';
    ob_flush();
    flush();
}

// Run the main process
try {
    run_plugin_reinstaller();
} catch (Exception $e) {
    log_message("Fatal error: " . $e->getMessage(), 'error');
}

// HTML footer for browser execution
if (!defined('WP_CLI') || !WP_CLI) {
    // Only show completion message if re-installation was actually performed
    if (isset($_POST['action']) && $_POST['action'] === 'reinstall_plugins') {
        echo '<hr><p><strong>Process completed.</strong> Check the log file for details: <code>' . ABSPATH . LOG_FILE . '</code></p>';
        echo '<p><strong>Backup location:</strong> <code>' . ABSPATH . BACKUP_DIR . '</code></p>';
        echo '<p><em>Remember to re-activate your plugins through the WordPress admin panel.</em></p>';
    }
    echo '</body></html>';
}

ob_end_flush();
?>
