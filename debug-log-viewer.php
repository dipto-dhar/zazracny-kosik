<?php
/**
 * Debug Log Viewer for Zazracny Kosik
 * Access: /wp-content/plugins/zazracny-kosik/debug-log-viewer.php?key=SECRET
 */

// Security check
$allowed_key = 'zazracny-kosik-debug-2024';
$provided_key = isset($_GET['key']) ? $_GET['key'] : '';

if ($provided_key !== $allowed_key) {
    die('Unauthorized access');
}

$log_file = dirname(__FILE__) . '/../../zazracny-kosik-debug.log';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Zazracny Kosik - Debug Log Viewer</title>
    <style>
        body {
            font-family: monospace;
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: #4ec9b0;
        }
        .log-content {
            background: #252526;
            padding: 15px;
            border-radius: 5px;
            max-height: 600px;
            overflow-y: auto;
            border: 1px solid #3e3e42;
            white-space: pre-wrap;
            word-wrap: break-word;
            line-height: 1.4;
        }
        .controls {
            margin-bottom: 20px;
        }
        button {
            background: #0e639c;
            color: #fff;
            border: none;
            padding: 10px 15px;
            border-radius: 3px;
            cursor: pointer;
            margin-right: 10px;
            font-size: 14px;
        }
        button:hover {
            background: #1177bb;
        }
        .info {
            background: #3c3c1d;
            color: #dcdcaa;
            padding: 10px;
            border-radius: 3px;
            margin-bottom: 15px;
            border-left: 4px solid #dcdcaa;
        }
        .error {
            color: #f48771;
        }
        .success {
            color: #6a9955;
        }
        .timestamp {
            color: #858585;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Zazracny Kosik Debug Log Viewer</h1>
        
        <div class="info">
            <strong>Log File:</strong> <?php echo $log_file; ?><br>
            <strong>Exists:</strong> <?php echo file_exists($log_file) ? '✓ Yes' : '✗ No'; ?><br>
            <strong>Size:</strong> <?php echo file_exists($log_file) ? round(filesize($log_file) / 1024, 2) . ' KB' : 'N/A'; ?>
        </div>

        <div class="controls">
            <button onclick="location.reload()">🔄 Refresh</button>
            <button onclick="clearLog()">🗑️ Clear Log</button>
            <button onclick="downloadLog()">⬇️ Download</button>
        </div>

        <div class="log-content" id="logContent">
<?php
if (file_exists($log_file)) {
    $content = file_get_contents($log_file);
    
    // Highlight errors and sections
    $content = preg_replace(
        [
            '/\[ERROR.*?\]/i',
            '/\[EXCEPTION.*?\]/i',
            '/===.*?===/i',
            '/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]/'
        ],
        [
            '<span class="error">$0</span>',
            '<span class="error">$0</span>',
            '<span class="success">$0</span>',
            '<span class="timestamp">$0</span>'
        ],
        htmlspecialchars($content)
    );
    
    echo $content ?: 'Log file is empty';
} else {
    echo 'Log file not found. Errors will be written here once checkout is attempted.';
}
?>
        </div>
    </div>

    <script>
        function clearLog() {
            if (confirm('Are you sure you want to clear the log?')) {
                fetch('<?php echo $_SERVER['PHP_SELF']; ?>?action=clear&key=<?php echo urlencode($allowed_key); ?>')
                    .then(() => location.reload());
            }
        }

        function downloadLog() {
            const content = document.getElementById('logContent').innerText;
            const element = document.createElement('a');
            element.setAttribute('href', 'data:text/plain;charset=utf-8,' + encodeURIComponent(content));
            element.setAttribute('download', 'zazracny-kosik-debug.log');
            element.style.display = 'none';
            document.body.appendChild(element);
            element.click();
            document.body.removeChild(element);
        }

        // Auto-refresh every 3 seconds
        setInterval(() => location.reload(), 3000);
    </script>
</body>
</html>

<?php
if (isset($_GET['action']) && $_GET['action'] === 'clear') {
    if (file_exists($log_file)) {
        unlink($log_file);
    }
}
?>
