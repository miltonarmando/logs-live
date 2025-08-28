<?php
require_once 'config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'files':
        getFiles();
        break;
    case 'logs':
        getLogs();
        break;
    case 'stats':
        getStats();
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Invalid action']);
}

function getFiles() {
    $files = [];
    $filePath = LOG_DIRECTORY . '/' . LOG_FILE;
    
    if (file_exists($filePath)) {
        $stats = stat($filePath);
        
        $files[] = [
            'name' => LOG_FILE,
            'path' => $filePath,
            'size' => $stats['size'],
            'modified' => $stats['mtime'],
            'isActive' => true
        ];
    }
    
    echo json_encode([
        'success' => true,
        'files' => $files,
        'count' => count($files)
    ]);
}

function getLogs() {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $filename = $_GET['filename'] ?? '';
    $search = $_GET['search'] ?? '';
    $since = $_GET['since'] ?? '';
    
    $offset = ($page - 1) * $limit;
    $entries = [];
    
    if ($filename) {
        $filePath = LOG_DIRECTORY . '/' . basename($filename);
        if (file_exists($filePath)) {
            $handle = fopen($filePath, "r");
            if ($handle) {
                $lineCount = 0;
                while (($line = fgets($handle)) !== false) {
                    if ($search && !stripos($line, $search)) {
                        continue;
                    }
                    
                    if ($since) {
                        // Add timestamp filtering if your logs have timestamps
                    }
                    
                    if ($lineCount >= $offset) {
                        $entries[] = [
                            'id' => uniqid(),
                            'timestamp' => date('Y-m-d H:i:s'),
                            'filename' => $filename,
                            'content' => trim($line),
                            'size' => strlen($line)
                        ];
                        
                        if (count($entries) >= $limit) {
                            break;
                        }
                    }
                    $lineCount++;
                }
                fclose($handle);
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'data' => $entries,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $lineCount ?? 0,
            'pages' => ceil(($lineCount ?? 0) / $limit)
        ]
    ]);
}

function getStats() {
    $stats = [
        'totalFiles' => 0,
        'totalEntries' => 0,
        'fileStats' => []
    ];
    
    $pattern = LOG_DIRECTORY . '/*.log';
    foreach (glob($pattern) as $filePath) {
        $filename = basename($filePath);
        $fileStats = stat($filePath);
        $lineCount = 0;
        
        $handle = fopen($filePath, "r");
        if ($handle) {
            while (!feof($handle)) {
                fgets($handle);
                $lineCount++;
            }
            fclose($handle);
        }
        
        $stats['fileStats'][$filename] = [
            'entries' => $lineCount,
            'size' => $fileStats['size'],
            'lastModified' => $fileStats['mtime']
        ];
        
        $stats['totalFiles']++;
        $stats['totalEntries'] += $lineCount;
    }
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
}
