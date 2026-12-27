<?php
/**
 * Build script for Universal AdSense Kit v3.2.3.
 * Generates theme screenshot, bundles theme into 1-ZIP plugin, and packages clean UNIX-slash ZIPs.
 */

$root       = __DIR__;
$theme_dir  = $root . '/src/theme/advantage-press';
$plugin_dir = $root . '/src/plugin/universal-adsense-kit';
$dist_dir   = $root . '/dist';

@mkdir( $dist_dir, 0777, true );
@mkdir( $plugin_dir . '/bundled', 0777, true );

/**
 * Render clean 1200x900 editorial preview screenshot.png for WP Themes screen if GD is available.
 */
function generate_theme_screenshot( $target_path ) {
    if ( ! function_exists( 'imagecreatetruecolor' ) ) {
        return false;
    }
    $w   = 1200;
    $h   = 900;
    $im  = imagecreatetruecolor( $w, $h );
    $bg  = imagecolorallocate( $im, 248, 250, 252 );
    $wht = imagecolorallocate( $im, 255, 255, 255 );
    $nv  = imagecolorallocate( $im, 15, 23, 42 );
    $bl  = imagecolorallocate( $im, 29, 78, 216 );
    $sb  = imagecolorallocate( $im, 239, 246, 255 );
    $ln  = imagecolorallocate( $im, 226, 232, 240 );
    $mt  = imagecolorallocate( $im, 100, 116, 139 );

    imagefilledrectangle( $im, 0, 0, $w, $h, $bg );

    // Top bar.
    imagefilledrectangle( $im, 0, 0, $w, 96, $wht );
    imagefilledrectangle( $im, 0, 95, $w, 96, $ln );
    imagefilledrectangle( $im, 72, 26, 116, 70, $bl );
    imagestring( $im, 5, 134, 38, 'AdVantage Press  |  Editorial CWV Theme', $nv );
    imagestring( $im, 4, 830, 40, 'Home   Topics   About   Contact', $mt );

    // Hero block.
    imagefilledrectangle( $im, 72, 132, 1128, 340, $sb );
    imagerectangle( $im, 72, 132, 1128, 340, $ln );
    imagestring( $im, 4, 112, 168, 'CORE WEB VITALS  -  200+ LAYOUTS  -  ADSENSE READY', $bl );
    imagestring( $im, 5, 112, 212, 'Lightweight Publishing Theme for Niche Websites', $nv );
    imagestring( $im, 4, 112, 256, 'Zero jQuery  |  System Fonts  |  Smart Category Navigation  |  Schema & E-E-A-T', $mt );

    // 3 Post cards.
    $cards_x = array( 72, 434, 796 );
    foreach ( $cards_x as $idx => $cx ) {
        imagefilledrectangle( $im, $cx, 380, $cx + 332, 770, $wht );
        imagerectangle( $im, $cx, 380, $cx + 332, 770, $ln );
        imagefilledrectangle( $im, $cx, 380, $cx + 332, 540, ( 1 === $idx ? $nv : $bl ) );
        imagestring( $im, 4, $cx + 22, 566, 'CATEGORY ' . ( $idx + 1 ), $bl );
        imagestring( $im, 5, $cx + 22, 602, 'Clean Editorial Card', $nv );
        imagestring( $im, 3, $cx + 22, 646, 'Reserved thumbnail space', $mt );
        imagestring( $im, 3, $cx + 22, 672, 'and high-contrast readability.', $mt );
    }

    // Footer bar.
    imagefilledrectangle( $im, 0, 816, $w, 900, $nv );
    imagestring( $im, 4, 72, 850, 'Privacy  |  Terms  |  Cookie Policy  |  Disclaimer  |  Editorial Policy  |  Sitemap', $wht );

    imagepng( $im, $target_path );
    imagedestroy( $im );
    return file_exists( $target_path );
}

/**
 * Create a clean ZipArchive with UNIX forward-slash paths.
 */
function build_zip_from_dir( $source_dir, $zip_path, $root_folder_name, $exclude_paths = array() ) {
    $temp = tempnam( dirname( $zip_path ), 'uask-zip-' );
    if ( ! $temp ) {
        throw new RuntimeException( 'Could not stage the archive.' );
    }
    $zip = new ZipArchive();
    if ( true !== $zip->open( $temp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
        fwrite( STDERR, "Failed to open zip: {$zip_path}\n" );
        exit( 1 );
    }

    $source_real = str_replace( '\\', '/', realpath( $source_dir ) );
    $it          = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator( $source_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ( $it as $file ) {
        if ( $file->isLink() ) {
            throw new RuntimeException( 'Build input contains a symbolic link.' );
        }
        $file_real = str_replace( '\\', '/', $file->getRealPath() );
        $rel       = ltrim( substr( $file_real, strlen( $source_real ) ), '/' );
        if ( '' === $rel ) {
            continue;
        }
        $skip = false;
        foreach ( $exclude_paths as $ex ) {
            if ( $rel === $ex || 0 === strpos( $rel, $ex . '/' ) ) {
                $skip = true;
                break;
            }
        }
        if ( $skip ) {
            continue;
        }

        $entry_name = $root_folder_name . '/' . $rel;
        $added = $file->isDir() ? $zip->addEmptyDir( $entry_name ) : $zip->addFile( $file->getRealPath(), $entry_name );
        if ( ! $added ) {
            throw new RuntimeException( 'Could not package ' . $entry_name );
        }
    }

    if ( ! $zip->close() || true !== $zip->open( $temp, ZipArchive::CHECKCONS ) || ! $zip->numFiles || ! $zip->close() || ! rename( $temp, $zip_path ) ) {
        throw new RuntimeException( 'Could not finalize ' . $zip_path );
    }
}

generate_theme_screenshot( $theme_dir . '/screenshot.png' );

// 1. Package bundled Theme ZIP inside plugin directory.
$bundled_theme_zip = $plugin_dir . '/bundled/advantage-press.zip';
build_zip_from_dir( $theme_dir, $bundled_theme_zip, 'advantage-press' );

// 2. Build Single All-in-One Installer Plugin ZIP (contains both plugin & theme).
$primary_zip = $dist_dir . '/universal-adsense-kit-v2.zip';
build_zip_from_dir( $plugin_dir, $primary_zip, 'universal-adsense-kit' );

// 3. Write concise installation guide inside dist/.
$guide = <<<TXT
UNIVERSAL ADSENSE & SITE SETUP KIT (v3.2.3) - SINGLE FULL ZIP
=============================================================

1. Log in to WordPress Admin > Plugins > Add New > Upload Plugin.
2. Upload: dist/universal-adsense-kit-v2.zip and click "Activate Plugin".
3. AdVantage Press Studio opens automatically to install the theme, configure branding, pages, categories, SEO & ads.txt.

TXT;
file_put_contents( $dist_dir . '/INSTALLATION-GUIDE.txt', $guide );

echo "Built:\n";
echo " - {$primary_zip} (" . filesize( $primary_zip ) . " bytes)\n";
