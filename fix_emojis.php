<?php
/**
 * fix_emojis.php
 * 
 * The HTML files contain double-encoded UTF-8: a 4-byte emoji was stored as
 * raw bytes, then those bytes were misread as Latin-1 (Windows-1252) and
 * re-saved as UTF-8. This script reverses that by:
 *   1. Reading the file as UTF-8 (what it currently is)
 *   2. Encoding that string back to Latin-1 (reversing the bad re-encode)
 *   3. Decoding the result as UTF-8 (recovering the original)
 *
 * Run once: http://localhost/dormitory-management-system/fix_emojis.php
 * Delete this file after running.
 */

$base = __DIR__;
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base));
$fixedFiles = [];

foreach ($iterator as $file) {
    if ($file->getExtension() !== 'html') continue;
    $path = $file->getRealPath();

    $original = file_get_contents($path);

    // Step 1: Convert the current UTF-8 string back to raw bytes (Latin-1)
    // This reverses the mis-encoding
    $asLatin1 = mb_convert_encoding($original, 'ISO-8859-1', 'UTF-8');

    // Step 2: Treat those raw bytes as the original UTF-8
    $recovered = mb_convert_encoding($asLatin1, 'UTF-8', 'UTF-8');

    // Only update if the result is valid UTF-8 and different from original
    if ($recovered !== $original && mb_check_encoding($recovered, 'UTF-8')) {
        file_put_contents($path, $recovered);
        $fixedFiles[] = str_replace($base . DIRECTORY_SEPARATOR, '', $path);
    }
}

echo "<h3>Emoji Fix Results</h3>";
if (empty($fixedFiles)) {
    echo "<p>No files needed fixing — either already clean or could not be safely fixed.</p>";
} else {
    echo "<p>Fixed " . count($fixedFiles) . " file(s):</p><ul>";
    foreach ($fixedFiles as $f) echo "<li>" . htmlspecialchars($f) . "</li>";
    echo "</ul>";
}
echo "<p><strong>Done.</strong> <a href='html/student/student_dashboard.html'>Test student dashboard</a> | <a href='html/admin/admin_dashboard.html'>Test admin dashboard</a></p>";
echo "<p style='color:red'>Delete this file (fix_emojis.php) after verifying the fix.</p>";
