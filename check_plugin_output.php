<?php
// Шлях до папки плагіна
$plugin_path = __DIR__; // або вкажи конкретно, наприклад '/var/www/html/wp-content/plugins/b-contact-form'

// Рекурсивно отримаємо всі PHP файли
$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($plugin_path)
);

foreach ($files as $file) {
    if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
        $path = $file->getRealPath();
        $content = file_get_contents($path);

        // 1. Перевірка на BOM
        if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
            echo "[BOM] $path\n";
        }

        // 2. Пробіли перед <?php
        if (preg_match('/^\s+<\?php/', $content)) {
            echo "[SPACES_BEFORE_PHP] $path\n";
        }

        // 3. Пробіли після закриваючого ? > 
        if (preg_match('/\?>\s+$/', $content)) {
            echo "[SPACES_AFTER_PHP] $path\n";
        }
    }
}