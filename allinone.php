<?php
// site_ops.php - All-in-One Site Operations Utility
// WARNING: This script allows powerful file system operations. Remove after use.

session_start();

$message = '';
$messageType = ''; // 'success', 'error'

function setMessage($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['messageType'] = $type;
}

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $messageType = $_SESSION['messageType'];
    unset($_SESSION['message']);
    unset($_SESSION['messageType']);
}

$currentDir = getcwd();
if (isset($_GET['dir']) && is_dir($_GET['dir'])) {
    $currentDir = realpath($_GET['dir']);
}

// --- Logic ---

// 1. Zip Logic
if (isset($_POST['action']) && $_POST['action'] === 'zip') {
    $sourcePath = $_POST['source_path'] ?? '';
    $zipName = $_POST['zip_name'] ?? 'archive.zip';
    
    if (empty($sourcePath)) {
        setMessage("Please select a file or folder to zip.", 'error');
    } else {
        $sourcePath = realpath($sourcePath);
        if ($sourcePath && file_exists($sourcePath)) {
            $zip = new ZipArchive();
            $zipFile = $currentDir . '/' . $zipName;
            
            if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
                if (is_dir($sourcePath)) {
                    $files = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($sourcePath),
                        RecursiveIteratorIterator::LEAVES_ONLY
                    );
                    
                    foreach ($files as $name => $file) {
                        if (!$file->isDir()) {
                            $filePath = $file->getRealPath();
                            $relativePath = substr($filePath, strlen($sourcePath) + 1);
                            $zip->addFile($filePath, $relativePath);
                        }
                    }
                } else {
                    $zip->addFile($sourcePath, basename($sourcePath));
                }
                $zip->close();
                setMessage("Zip created successfully: $zipName");
            } else {
                setMessage("Failed to create zip file.", 'error');
            }
        } else {
            setMessage("Invalid source path.", 'error');
        }
    }
    header("Location: ?dir=" . urlencode($currentDir));
    exit;
}

// 2. Unzip Logic
if (isset($_POST['action']) && $_POST['action'] === 'unzip') {
    $zipFile = $_FILES['zip_file']['tmp_name'] ?? '';
    $targetDir = $_POST['target_dir'] ?? $currentDir;
    
    // Handle local file selection if uploaded file is empty but a local path is provided
    if (empty($zipFile) && !empty($_POST['local_zip_path'])) {
        $zipFile = $_POST['local_zip_path'];
    }

    if (empty($zipFile)) {
        setMessage("Please upload or select a zip file.", 'error');
    } else {
        $zip = new ZipArchive;
        if ($zip->open($zipFile) === TRUE) {
            $zip->extractTo($targetDir);
            $zip->close();
            setMessage("Unzipped successfully to " . basename($targetDir));
        } else {
            setMessage("Failed to open zip file.", 'error');
        }
    }
    header("Location: ?dir=" . urlencode($currentDir));
    exit;
}

// 3. Symlink Logic
if (isset($_POST['action']) && $_POST['action'] === 'symlink') {
    $target = $_POST['target'] ?? '';
    $linkName = $_POST['link'] ?? '';
    $linkDir = $_POST['link_dir'] ?? $currentDir;
    
    if (empty($target) || empty($linkName)) {
        setMessage("Target and Link Name are required.", 'error');
    } else {
        // Resolve target if it's relative to current dir
        if (!file_exists($target)) {
             $target = $currentDir . '/' . $target;
        }

        // Ensure link dir exists
        if (!is_dir($linkDir)) {
             setMessage("Destination directory does not exist.", 'error');
        } else {
            $linkPath = rtrim($linkDir, '/') . '/' . $linkName;
            
            if (file_exists($linkPath)) {
                setMessage("Link already exists at destination.", 'error');
            } else {
                if (symlink($target, $linkPath)) {
                    setMessage("Symlink created: $linkPath -> $target");
                } else {
                    setMessage("Failed to create symlink.", 'error');
                }
            }
        }
    }
    header("Location: ?dir=" . urlencode($currentDir));
    exit;
}

// 4. Download Logic
if (isset($_GET['download'])) {
    $file = $_GET['download'];
    if (file_exists($file)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($file).'"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
}

// --- Helper Functions ---
function formatSize($bytes) {
    if ($bytes >= 1073741824) $bytes = number_format($bytes / 1073741824, 2) . ' GB';
    elseif ($bytes >= 1048576) $bytes = number_format($bytes / 1048576, 2) . ' MB';
    elseif ($bytes >= 1024) $bytes = number_format($bytes / 1024, 2) . ' KB';
    elseif ($bytes > 1) $bytes = $bytes . ' bytes';
    elseif ($bytes == 1) $bytes = $bytes . ' byte';
    else $bytes = '0 bytes';
    return $bytes;
}

$items = scandir($currentDir);
$dirs = [];
$files = [];
foreach ($items as $item) {
    if ($item == '.' || $item == '..') continue;
    $path = $currentDir . '/' . $item;
    if (is_dir($path)) {
        $dirs[] = $item;
    } else {
        $files[] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Ops Utility</title>
    <style>
        :root {
            --bg-color: #0f172a;
            --card-bg: #1e293b;
            --text-color: #e2e8f0;
            --accent-color: #38bdf8;
            --accent-hover: #0ea5e9;
            --border-color: #334155;
            --success-color: #22c55e;
            --error-color: #ef4444;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
            margin: 0;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }
        h1 { margin: 0; font-weight: 300; letter-spacing: 1px; }
        .warning {
            background: rgba(239, 68, 68, 0.1);
            color: var(--error-color);
            padding: 10px 15px;
            border-radius: 6px;
            font-size: 0.9em;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .message.success { background: rgba(34, 197, 94, 0.1); color: var(--success-color); border: 1px solid rgba(34, 197, 94, 0.2); }
        .message.error { background: rgba(239, 68, 68, 0.1); color: var(--error-color); border: 1px solid rgba(239, 68, 68, 0.2); }
        
        /* Tabs */
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; }
        .tab-btn {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            color: var(--text-color);
            padding: 10px 20px;
            cursor: pointer;
            border-radius: 6px;
            transition: all 0.2s;
        }
        .tab-btn.active {
            background: var(--accent-color);
            color: #000;
            border-color: var(--accent-color);
            font-weight: bold;
        }
        .tab-content { display: none; background: var(--card-bg); padding: 25px; border-radius: 12px; border: 1px solid var(--border-color); }
        .tab-content.active { display: block; animation: fadeIn 0.3s ease; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

        /* Forms */
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 500; color: #94a3b8; }
        input[type="text"], input[type="file"], select {
            width: 100%;
            padding: 12px;
            background: var(--bg-color);
            border: 1px solid var(--border-color);
            color: var(--text-color);
            border-radius: 6px;
            box-sizing: border-box;
        }
        input:focus { outline: none; border-color: var(--accent-color); }
        button.action-btn {
            background: var(--accent-color);
            color: #000;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
        }
        button.action-btn:hover { background: var(--accent-hover); }

        /* File Browser */
        .file-browser {
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border-color);
            overflow: hidden;
            margin-top: 30px;
        }
        .fb-header {
            padding: 15px 20px;
            background: rgba(0,0,0,0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
        }
        .breadcrumbs { font-family: monospace; color: var(--accent-color); }
        .breadcrumbs a { color: var(--accent-color); text-decoration: none; }
        .breadcrumbs a:hover { text-decoration: underline; }
        
        .file-list { list-style: none; padding: 0; margin: 0; }
        .file-item {
            display: flex;
            align-items: center;
            padding: 10px 20px;
            border-bottom: 1px solid var(--border-color);
            transition: background 0.1s;
        }
        .file-item:last-child { border-bottom: none; }
        .file-item:hover { background: rgba(255,255,255,0.03); }
        .file-icon { margin-right: 15px; width: 20px; text-align: center; }
        .file-name { flex-grow: 1; }
        .file-name a { color: var(--text-color); text-decoration: none; }
        .file-name a:hover { color: var(--accent-color); }
        .file-meta { color: #64748b; font-size: 0.9em; margin-left: 20px; min-width: 100px; text-align: right; }
        .file-actions { margin-left: 20px; }
        .btn-mini {
            padding: 4px 8px;
            font-size: 0.8em;
            background: var(--border-color);
            color: var(--text-color);
            border-radius: 4px;
            text-decoration: none;
            margin-left: 5px;
            cursor: pointer;
            border: none;
        }
        .btn-mini:hover { background: var(--accent-color); color: #000; }
        
        .select-checkbox { margin-right: 15px; }
    </style>
    <script>
        function openTab(tabName) {
            const contents = document.querySelectorAll('.tab-content');
            const btns = document.querySelectorAll('.tab-btn');
            
            contents.forEach(c => c.classList.remove('active'));
            btns.forEach(b => b.classList.remove('active'));
            
            document.getElementById(tabName).classList.add('active');
            document.querySelector(`button[onclick="openTab('${tabName}')"]`).classList.add('active');
        }

        function setSource(path, type) {
            // Pre-fill forms based on selection
            document.getElementById('zip_source').value = path;
            document.getElementById('symlink_target').value = path;
            
            if(type === 'zip') {
                document.getElementById('unzip_source').value = path;
                openTab('unzip');
            } else {
                // If currently on Unzip tab (which expects a zip), switch to Zip
                // Otherwise (Zip or Symlink), stay on the current tab
                if (document.getElementById('unzip').classList.contains('active')) {
                    openTab('zip');
                }
            }
        }
    </script>
</head>
<body>

<div class="container">
    <header>
        <div>
            <h1>Site Ops Utility</h1>
            <div style="font-size: 0.9em; color: #64748b;">All-in-one Zip, Unzip, and Symlink tool</div>
        </div>
        <div class="warning">
            ⚠️ Security Warning: Delete this file after use!
        </div>
    </header>

    <?php if ($message): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="tabs">
        <button class="tab-btn active" onclick="openTab('zip')">Zip</button>
        <button class="tab-btn" onclick="openTab('unzip')">Unzip</button>
        <button class="tab-btn" onclick="openTab('symlink')">Symlink</button>
    </div>

    <!-- ZIP TAB -->
    <div id="zip" class="tab-content active">
        <h2>Create Archive</h2>
        <form method="post">
            <input type="hidden" name="action" value="zip">
            <div class="form-group">
                <label>Source Path (File or Directory)</label>
                <input type="text" name="source_path" id="zip_source" placeholder="/path/to/source" required value="<?php echo htmlspecialchars($currentDir); ?>">
                <small style="color: #64748b;">Select from file list below to auto-fill</small>
            </div>
            <div class="form-group">
                <label>Output Filename</label>
                <input type="text" name="zip_name" value="archive.zip" placeholder="archive.zip">
            </div>
            <button type="submit" class="action-btn">Create Zip</button>
        </form>
    </div>

    <!-- UNZIP TAB -->
    <div id="unzip" class="tab-content">
        <h2>Extract Archive</h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="unzip">
            <div class="form-group">
                <label>Upload Zip File</label>
                <input type="file" name="zip_file" accept=".zip">
            </div>
            <div class="form-group">
                <label>OR Select Local Zip Path</label>
                <input type="text" name="local_zip_path" id="unzip_source" placeholder="/path/to/archive.zip">
            </div>
            <div class="form-group">
                <label>Destination Directory</label>
                <input type="text" name="target_dir" value="<?php echo htmlspecialchars($currentDir); ?>">
            </div>
            <button type="submit" class="action-btn">Extract Here</button>
        </form>
    </div>

    <!-- SYMLINK TAB -->
    <div id="symlink" class="tab-content">
        <h2>Create Symlink</h2>
        <form method="post">
            <input type="hidden" name="action" value="symlink">
            <div class="form-group">
                <label>Target (The existing file/folder)</label>
                <input type="text" name="target" id="symlink_target" placeholder="/path/to/original">
            </div>
            <div class="form-group">
                <label>Destination Directory (Where to create the link)</label>
                <input type="text" name="link_dir" value="<?php echo htmlspecialchars($currentDir); ?>">
            </div>
            <div class="form-group">
                <label>Link Name (The new shortcut name)</label>
                <input type="text" name="link" placeholder="shortcut_name">
            </div>
            <button type="submit" class="action-btn">Create Symlink</button>
        </form>
    </div>

    <!-- FILE BROWSER -->
    <div class="file-browser">
        <div class="fb-header">
            <div class="breadcrumbs">
                Current: 
                <?php
                $parts = explode('/', $currentDir);
                $path = '';
                foreach ($parts as $i => $part) {
                    if ($part === '') {
                        if ($i === 0) echo '<a href="?dir=/">/</a>';
                        continue;
                    }
                    $path .= '/' . $part;
                    echo ' <a href="?dir=' . urlencode($path) . '">' . htmlspecialchars($part) . '</a> /';
                }
                ?>
            </div>
        </div>
        <ul class="file-list">
            <?php
            // Parent Directory
            $parent = dirname($currentDir);
            if ($parent !== $currentDir) {
                echo '<li class="file-item">
                    <span class="file-icon">📁</span>
                    <span class="file-name"><a href="?dir=' . urlencode($parent) . '">..</a></span>
                </li>';
            }

            // Directories
            foreach ($dirs as $dir) {
                $fullPath = $currentDir . '/' . $dir;
                echo '<li class="file-item">
                    <span class="file-icon">📁</span>
                    <span class="file-name"><a href="?dir=' . urlencode($fullPath) . '">' . htmlspecialchars($dir) . '</a></span>
                    <div class="file-actions">
                        <button class="btn-mini" onclick="setSource(\'' . addslashes($fullPath) . '\', \'dir\')">Select</button>
                    </div>
                </li>';
            }

            // Files
            foreach ($files as $file) {
                $fullPath = $currentDir . '/' . $file;
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $icon = '📄';
                if ($ext === 'zip') $icon = '📦';
                
                $actions = '<button class="btn-mini" onclick="setSource(\'' . addslashes($fullPath) . '\', \'' . ($ext === 'zip' ? 'zip' : 'file') . '\')">Select</button>';
                if ($ext === 'zip') {
                    $actions .= '<a href="?download=' . urlencode($fullPath) . '" class="btn-mini">Download</a>';
                }

                echo '<li class="file-item">
                    <span class="file-icon">' . $icon . '</span>
                    <span class="file-name">' . htmlspecialchars($file) . '</span>
                    <span class="file-meta">' . formatSize(filesize($fullPath)) . '</span>
                    <div class="file-actions">
                        ' . $actions . '
                    </div>
                </li>';
            }
            ?>
        </ul>
    </div>
</div>

</body>
</html>
