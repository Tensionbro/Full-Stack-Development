<?php
$folder = __DIR__ . '/uploads';
echo "<h2>Upload Folder Diagnostic</h2>";
echo "Project directory: " . __DIR__ . "<br><br>";
echo "Upload folder path: " . $folder . "<br><br>";
echo "Folder exists: ";
var_dump(is_dir($folder));
echo "<br><br>Folder writable: ";
var_dump(is_writable($folder));
echo "<br><br>Attempting to create test file...<br>";
$testFile = $folder . '/test.txt';
$result = @file_put_contents($testFile, 'Upload permission test');
if ($result !== false) {
    echo "<h3 style='color:green'>SUCCESS: PHP can write to the folder.</h3>";
    unlink($testFile);
} else {
    echo "<h3 style='color:red'>FAILED: PHP cannot write to the folder.</h3>";
    echo "Check Windows folder permissions.";
}
?>