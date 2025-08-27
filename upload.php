<?php
header('Content-Type: application/json');

if (!isset($_FILES['file'])) {
    echo json_encode(['error' => 'No file uploaded.']);
    exit;
}

$file = $_FILES['file'];
$targetDir = __DIR__ . "/uploads/";
$extractDir = __DIR__ . "/extracted/";
$destinationBase = "C:\\Users\\ASUS\\Documents\\JuanetteCataleneLictaoa\\Work\\DICT_R1-ORD\\";

// Ensure directories exist
if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
if (!is_dir($extractDir)) mkdir($extractDir, 0777, true);
if (!is_dir($destinationBase)) mkdir($destinationBase, 0777, true);

$targetFile = $targetDir . basename($file['name']);

// Check extension
if (pathinfo($targetFile, PATHINFO_EXTENSION) !== 'zip') {
    echo json_encode(['error' => 'Only ZIP files are allowed.']);
    exit;
}

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
    echo json_encode(['error' => 'Failed to upload file.']);
    exit;
}

// Extract ZIP
$zip = new ZipArchive;
if ($zip->open($targetFile) === TRUE) {
    $zip->extractTo($extractDir);
    $zip->close();

    // Get list of extracted files
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($extractDir));
    $files = [];
    foreach ($rii as $f) {
        if (!$f->isDir()) {
            $files[] = str_replace($extractDir, '', $f->getPathname());
        }
    }

    echo json_encode(['files' => $files]);
} else {
    echo json_encode(['error' => 'Failed to extract ZIP file.']);
}

// Copy files to target folders
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($extractDir));
$copiedFiles = [];

foreach ($rii as $file) {
    if ($file->isDir()) continue;

    $relativePath = str_replace($extractDir, '', $file->getPathname());
    $parts = explode(DIRECTORY_SEPARATOR, $relativePath);

    if (count($parts) < 2) continue;

    $dateFolder = $parts[4]; // e.g., "December 03, 2024"
    $ordFolder = $parts[5];  // e.g., "[RO1-ORD-FS-2024-12-037]"
    $fileName = $parts[6] ?? basename($file->getPathname());

    // Log the values for debugging
    error_log("DATE_FOLDER: $dateFolder | ORD_FOLDER: $ordFolder | FILE_NAME: $fileName");

    $dateObj = DateTime::createFromFormat('F d, Y', $dateFolder);
    if (!$dateObj) continue;

    $year = $dateObj->format('Y');
    $month = $dateObj->format('F');

    $destPath = $destinationBase . $year . DIRECTORY_SEPARATOR . $month . DIRECTORY_SEPARATOR . $ordFolder;

    if (!is_dir($destPath)) {
        mkdir($destPath, 0777, true);
    }

    copy($file->getPathname(), $destPath . DIRECTORY_SEPARATOR . $fileName);
    $copiedFiles[] = $destPath . DIRECTORY_SEPARATOR . $fileName;
}