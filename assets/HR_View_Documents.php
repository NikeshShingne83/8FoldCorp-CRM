<?php
/**
 * HR_View_Documents.php
 * Backend - Handles file serving, listing, and security
 */

// 1. CORS & Headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

// 2. Database (Connection setup)
$servername = "localhost";
$username = "foldcorp_CRM";
$password = "8foldcorp@2025";
$dbname = "foldcorp_8Fold_Corp_CRM";

// Suppress connection errors
$conn = @mysqli_connect($servername, $username, $password, $dbname);

// 3. Configuration
$base_path = __DIR__ . "/Employee Documents/";

if (!is_dir($base_path)) {
    if (!mkdir($base_path, 0755, true)) {
        error_log("Failed to create directory: " . $base_path);
    }
}

/**
 * SECURITY: Resolve Path Securely
 */
function getSecurePath($base, $input_path) {
    $input_path = urldecode($input_path);
    $target_path = realpath($base . $input_path);
    $real_base = realpath($base);

    if ($target_path && strpos($target_path, $real_base) === 0 && is_file($target_path)) {
        return $target_path;
    }
    return false;
}

$action = $_GET['action'] ?? '';

// --- ACTION: GET FOLDERS ---
if ($action == 'get_folders') {
    $folders = [];
    
    if (is_dir($base_path) && $handle = opendir($base_path)) {
        while (false !== ($entry = readdir($handle))) {
            $folder_full_path = $base_path . $entry;
            
            if ($entry != "." && $entry != ".." && is_dir($folder_full_path)) {
                $files = [];
                $folder_last_mod = 0;
                
                if ($f_handle = opendir($folder_full_path)) {
                    while (false !== ($file = readdir($f_handle))) {
                        $file_full_path = $folder_full_path . '/' . $file;
                        
                        if ($file != "." && $file != ".." && is_file($file_full_path)) {
                            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                            $is_image = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            $is_pdf = ($ext === 'pdf');
                            
                            $files[] = [
                                'name' => $file,
                                'path' => $entry . '/' . $file, 
                                'is_image' => $is_image,
                                'is_pdf' => $is_pdf,
                                'size' => filesize($file_full_path)
                            ];
                            
                            $folder_last_mod = max($folder_last_mod, filemtime($file_full_path));
                        }
                    }
                    closedir($f_handle);
                }
                
                if (!empty($files)) {
                    $parts = explode('_', $entry, 3);
                    $folders[] = [
                        'id' => $parts[1] ?? '',
                        'name' => $parts[0] ?? $entry,
                        'folder_name' => $entry,
                        'docs' => $files,
                        'file_count' => count($files),
                        'last_updated_ts' => $folder_last_mod,
                        'last_updated' => date('M j, Y H:i', $folder_last_mod)
                    ];
                }
            }
        }
        closedir($handle);
    }
    
    usort($folders, function($a, $b) {
        return $b['last_updated_ts'] <=> $a['last_updated_ts'];
    });
    
    header('Content-Type: application/json');
    echo json_encode($folders);
    exit;
}

// --- ACTION: SERVE IMAGE ---
if ($action == 'serve_file') {
    $path = $_GET['path'] ?? '';
    $full_path = getSecurePath($base_path, $path);
    
    if ($full_path) {
        $ext = strtolower(pathinfo($full_path, PATHINFO_EXTENSION));
        $mime_types = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'
        ];
        
        if (isset($mime_types[$ext])) {
            header('Content-Type: ' . $mime_types[$ext]);
            header('Content-Length: ' . filesize($full_path));
            readfile($full_path);
            exit;
        }
    }
    http_response_code(404);
    exit;
}

// --- ACTION: VIEW PDF ---
if ($action == 'view_pdf') {
    $path = $_GET['path'] ?? '';
    $full_path = getSecurePath($base_path, $path);
    
    if ($full_path && strtolower(pathinfo($full_path, PATHINFO_EXTENSION)) === 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($full_path) . '"');
        header('Content-Length: ' . filesize($full_path));
        readfile($full_path);
        exit;
    }
    http_response_code(404);
    exit;
}

// --- ACTION: DOWNLOAD ---
if ($action == 'download') {
    $path = $_GET['path'] ?? '';
    $full_path = getSecurePath($base_path, $path);
    
    if ($full_path) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($full_path) . '"');
        header('Content-Length: ' . filesize($full_path));
        readfile($full_path);
        exit;
    }
    http_response_code(404);
    exit;
}

// --- ACTION: DELETE ---
if ($action == 'delete') {
    $path = $_GET['path'] ?? '';
    $full_path = getSecurePath($base_path, $path);
    
    if ($full_path) {
        if (unlink($full_path)) {
            header('Location: HR_View_Documents.html?msg=deleted');
            exit;
        }
    }
    http_response_code(500);
    exit;
}

http_response_code(404);
?>