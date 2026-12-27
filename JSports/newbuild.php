<?php

echo "Starting build...\n";

$projectRoot = __DIR__;

$staging = 'd:/dev/jsports/build/staging';
$dist    = 'd:/dev/jsports/build/dist';

$sourceXml = $projectRoot . '/jsports.xml';
$updateXml = $projectRoot . '/updates/com_jsports.xml';
$stagedXml = $staging . '/jsports.xml';

$repoUrl = 'https://github.com/cs1559/JSports';

// Folders that are never shipped (relative to the project root)
$exclude = ['admin/cron'];

function fail(string $message): void
{
    fwrite(STDERR, "BUILD FAILED: {$message}\n");
    exit(1);
}

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    
    foreach (scandir($dir) as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        
        if (is_dir($path)) {
            rrmdir($path);
        } else {
            unlink($path);
        }
    }
    
    rmdir($dir);
}

function copyDir(string $src, string $dst): void
{
    if (!is_dir($src)) {
        fail("Folder not found: {$src}");
    }
    
    if (!is_dir($dst)) {
        mkdir($dst, 0777, true);
    }
    
    foreach (scandir($src) as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        
        $srcFile = $src . DIRECTORY_SEPARATOR . $file;
        $dstFile = $dst . DIRECTORY_SEPARATOR . $file;
        
        if (is_dir($srcFile)) {
            copyDir($srcFile, $dstFile);
        } elseif (!copy($srcFile, $dstFile)) {
            fail("Could not copy {$srcFile}");
        }
    }
}

function copyRequiredFile(string $src, string $dst): void
{
    if (!is_file($src) || !copy($src, $dst)) {
        fail("Could not copy {$src}");
    }
}

echo "Cleaning build folders...\n";
rrmdir($staging);
rrmdir($dist);

mkdir($staging, 0777, true);
mkdir($dist, 0777, true);

// Update the SOURCE manifest's creationDate first, so git stays in sync.
echo "Updating source manifest creationDate...\n";

$xml = simplexml_load_file($sourceXml);

if (!$xml) {
    fail("Could not load {$sourceXml}");
}

$xml->creationDate = date('Y-m-d H:i:s');
$version = trim((string) $xml->version);

$xml->asXML($sourceXml);

echo "Updated creationDate to {$xml->creationDate}\n";

// Point the update server file at this version, so it always matches jsports.xml.
$zipName = 'com_jsports-' . $version . '.zip';

$updates = simplexml_load_file($updateXml);

if (!$updates) {
    fail("Could not load {$updateXml}");
}

$updates->update->version = $version;
$updates->update->infourl = $repoUrl . '/releases/tag/v' . $version;
$updates->update->infourl['title'] = 'JSports ' . $version;
$updates->update->downloads->downloadurl = $repoUrl . '/releases/download/v' . $version . '/' . $zipName;
$updates->asXML($updateXml);

echo "Update server file set to {$version}\n";

echo "Copying files...\n";

// Root files (staged copy now inherits the updated creationDate automatically)
copyRequiredFile($sourceXml, $stagedXml);
copyRequiredFile($projectRoot . '/script.php', $staging . '/script.php');
copyRequiredFile($projectRoot . '/README.md', $staging . '/README.md');
copyRequiredFile($projectRoot . '/LICENSE.txt', $staging . '/LICENSE.txt');

// Component folders
copyDir($projectRoot . '/admin', $staging . '/admin');
copyDir($projectRoot . '/site', $staging . '/site');
copyDir($projectRoot . '/media', $staging . '/media');

foreach ($exclude as $folder) {
    rrmdir($staging . '/' . $folder);
}

$zipFile = $dist . '/' . $zipName;

echo "Creating zip: {$zipFile}\n";

$zip = new ZipArchive();
$result = $zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

if ($result !== true) {
    fail("Could not create {$zipFile}");
}

$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($staging, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::LEAVES_ONLY
    );

$stagingRealPath = realpath($staging);

foreach ($files as $file) {
    if ($file->isDir()) {
        continue;
    }
    
    $filePath = $file->getRealPath();
    
    $relativePath = substr($filePath, strlen($stagingRealPath) + 1);
    
    // Critical for Joomla/Linux server installs
    $relativePath = str_replace('\\', '/', $relativePath);
    
    $zip->addFile($filePath, $relativePath);
}

if (!$zip->close()) {
    fail("Could not write {$zipFile}");
}

echo "Build complete: {$zipFile}\n";
echo "\nTo release: attach {$zipName} to a GitHub release tagged v{$version}.\n";
