<?php
/*
Plugin Name: Simple Backup (Safe ZIP)
Description: Backup plugins and themes as ZIP and generate download link
Version: 2.0
Author: igetWordPress.com
*/

add_action('admin_menu', function () {
    add_menu_page(
        'Simple Backup',
        'Simple Backup',
        'manage_options',
        'simple-backup',
        'simple_backup_page',
        'dashicons-download'
    );
});

function simple_backup_page() {
    $upload_dir = wp_upload_dir();
    $backup_dir = $upload_dir['basedir'] . '/simple-backups';

    if (!file_exists($backup_dir)) {
        wp_mkdir_p($backup_dir);
    }

    if (isset($_POST['backup_plugins'])) {
        $file = simple_backup_folder(WP_PLUGIN_DIR, $backup_dir, 'plugins');
        echo '<div class="notice notice-success"><p>
            Plugins backup ready: 
            <a href="'.$file.'" target="_blank">Download</a>
        </p></div>';
    }

    if (isset($_POST['backup_themes'])) {
        $file = simple_backup_folder(get_theme_root(), $backup_dir, 'themes');
        echo '<div class="notice notice-success"><p>
            Themes backup ready: 
            <a href="'.$file.'" target="_blank">Download</a>
        </p></div>';
    }
    ?>
    <div class="wrap">
        <h1>Simple Backup</h1>
        <form method="post">
            <p>
                <button name="backup_plugins" class="button button-primary">
                    Backup Plugins
                </button>
                <button name="backup_themes" class="button">
                    Backup Themes
                </button>
            </p>
        </form>
        <p><small>Backup files stored at: <code><?php echo $backup_dir; ?></code></small></p>
    </div>
    <?php
}

function simple_backup_folder($source, $backup_dir, $type) {
    if (!class_exists('ZipArchive')) {
        wp_die('Zip not supported');
    }

    $filename = $type . '-backup-' . date('Y-m-d_H-i-s') . '.zip';
    $filepath = $backup_dir . '/' . $filename;

    $zip = new ZipArchive();
    $zip->open($filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($files as $file) {
        if (!$file->isDir()) {
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($source) + 1);
            $zip->addFile($filePath, $relativePath);
        }
    }

    $zip->close();

    // return public URL
    $upload_dir = wp_upload_dir();
    return $upload_dir['baseurl'] . '/simple-backups/' . $filename;
}