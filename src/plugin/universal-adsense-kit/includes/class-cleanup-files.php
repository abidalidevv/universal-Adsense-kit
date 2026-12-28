<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Staging and compensation confined to the package manifest. No recursive plugin deletion. */
final class UASK_Cleanup_Files {
    const RUNTIME = 'uask-runtime.php';

    public static function root() {
        return untrailingslashit( wp_normalize_path( UASK_PATH ) );
    }

    public static function mu_path() {
        return untrailingslashit( wp_normalize_path( WPMU_PLUGIN_DIR ) ) . '/' . self::RUNTIME;
    }

    public static function staging( $job ) {
        if ( ! preg_match( '/^[a-f0-9]{32}$/D', $job['id'] ) ) {
            throw new RuntimeException( 'Invalid recovery ID.' );
        }
        return 'stage3' === $job['stage']
            ? dirname( self::root() ) . '/.uask-removed-' . $job['id']
            : self::root() . '/.uask-pending';
    }

    /** A retained copy is below the MU directory, so WordPress will not autoload it. */
    public static function previous_path( $job ) {
        self::staging( $job );
        return dirname( self::mu_path() ) . '/uask-recovery-' . $job['id'] . '/uask-runtime.php';
    }

    private static function real( $path ) {
        clearstatcache( true, $path );
        if ( is_link( $path ) || ! file_exists( $path ) ) {
            return false;
        }
        $rp = realpath( $path );
        if ( false === $rp ) {
            return false;
        }
        $dp = realpath( dirname( $path ) );
        if ( false === $dp ) {
            return false;
        }
        $norm_rp = wp_normalize_path( $rp );
        $expect  = wp_normalize_path( $dp ) . '/' . basename( $path );
        return ( '\\' === DIRECTORY_SEPARATOR ) ? ( 0 === strcasecmp( $norm_rp, $expect ) ) : ( $norm_rp === $expect );
    }

    private static function plain_dir( $dir ) {
        if ( ! self::real( $dir ) || ! is_dir( $dir ) || ! is_writable( $dir ) ) {
            throw new RuntimeException( 'A cleanup directory is linked, missing or not writable. Check ' . basename( $dir ) . '.' );
        }
    }

    private static function folder( $dir ) {
        if ( is_link( $dir ) || ( ! is_dir( $dir ) && ! @mkdir( $dir, 0755 ) ) ) {
            throw new RuntimeException( 'Cannot create a private staging directory.' );
        }
        self::plain_dir( $dir );
    }

    public static function manifest( $stage ) {
        $list = UASK_Cleanup::stage1_paths();
        if ( 'stage1' !== $stage ) {
            $list = array_merge( $list, UASK_Cleanup::stage2_paths() );
        }
        if ( 'stage3' === $stage ) {
            $list = array_merge( $list, array(
                'universal-adsense-kit.php',
                'includes/class-adsense-seo.php', 'includes/class-languages.php',
                'includes/class-indexing.php', 'includes/class-contact-form.php',
                'includes/class-cleanup.php', 'includes/class-cleanup-review.php',
                'includes/class-cleanup-files.php', 'includes',
            ) );
        }
        return $list;
    }

    /** Preflight the whole set before moving even the first file. */
    public static function plan( $job ) {
        $root = self::root();
        $dest = self::staging( $job );
        self::plain_dir( $root );
        if ( dirname( $root ) !== wp_normalize_path( realpath( WP_PLUGIN_DIR ) ) ||
            basename( UASK_FILE ) !== 'universal-adsense-kit.php' || ! self::real( wp_normalize_path( UASK_FILE ) ) ||
            file_exists( $dest ) || is_link( $dest ) ) {
            throw new RuntimeException( 'Unexpected plugin path or unfinished staging directory. Check recovery before continuing.' );
        }
        $list = self::manifest( $job['stage'] );
        $dirs = array();
        $files = array();
        foreach ( $list as $rel ) {
            $path = $root . '/' . $rel;
            if ( is_link( $path ) || is_link( dirname( $path ) ) ) {
                throw new RuntimeException( 'Refusing a linked path at ' . $rel );
            }
            if ( ! file_exists( $path ) ) {
                continue;
            }
            if ( ! self::real( $path ) ) {
                throw new RuntimeException( 'Path outside this plugin at ' . $rel );
            }
            if ( in_array( $rel, array( 'assets', 'bundled', 'includes' ), true ) ) {
                self::plain_dir( $path );
                $dirs[] = $rel;
            } else {
                self::plain_dir( dirname( $path ) );
                if ( ! is_file( $path ) || ! is_readable( $path ) || ! is_writable( $path ) ) {
                    throw new RuntimeException( 'Check file ownership and access for ' . $rel );
                }
                $files[ $rel ] = hash_file( 'sha256', $path );
                if ( ! $files[ $rel ] ) {
                    throw new RuntimeException( 'Cannot fingerprint ' . $rel );
                }
            }
        }
        $inspect = $dirs;
        if ( 'stage3' === $job['stage'] ) {
            self::plain_dir( dirname( $root ) );
            $inspect[] = '';
        }
        foreach ( $inspect as $rel ) {
            $children = @scandir( $root . '/' . $rel );
            if ( ! is_array( $children ) ) {
                throw new RuntimeException( 'Cannot inspect ' . $rel );
            }
            foreach ( array_diff( $children, array( '.', '..' ) ) as $entry ) {
                if ( ! in_array( ltrim( $rel . '/' . $entry, '/' ), $list, true ) ) {
                    throw new RuntimeException( 'Unlisted file in ' . ( $rel ?: 'the plugin folder' ) . '. Review it before cleanup.' );
                }
            }
        }
        return array( 'files' => $files, 'dirs' => $dirs );
    }

    private static function check_file( $file, $hash ) {
        if ( ! self::real( $file ) || ! is_file( $file ) || ! $hash || hash_file( 'sha256', $file ) !== $hash ) {
            throw new RuntimeException( 'File missing, linked or changed during cleanup. Check ' . basename( $file ) . '.' );
        }
    }

    private static function check_plan( $job ) {
        if ( ! in_array( $job['stage'], array( 'stage1', 'stage2', 'stage3' ), true ) ||
            array_diff( array_merge( array_keys( $job['files'] ), $job['dirs'] ), self::manifest( $job['stage'] ) ) ) {
            throw new RuntimeException( 'Invalid cleanup plan. Restore from the verified backup.' );
        }
    }

    /** Move first. Source hashes in the durable plan make interrupted moves reversible. */
    public static function stage( $job ) {
        self::check_plan( $job );
        $root = self::root();
        $dest = self::staging( $job );
        if ( self::plan( $job ) !== array( 'files' => $job['files'], 'dirs' => $job['dirs'] ) ) {
            throw new RuntimeException( 'The package changed. Review it again.' );
        }
        if ( 'stage3' === $job['stage'] ) {
            if ( ! @rename( $root, $dest ) ) {
                throw new RuntimeException( 'Could not move the inactive plugin folder.' );
            }
            return;
        }
        self::folder( $dest );
        foreach ( $job['files'] as $rel => $hash ) {
            $src = $root . '/' . $rel;
            $out = $dest . '/' . $rel;
            self::folder( dirname( $out ) );
            self::check_file( $src, $hash );
            if ( file_exists( $out ) || is_link( $out ) || ! @rename( $src, $out ) ) {
                throw new RuntimeException( 'Staging failed at ' . $rel );
            }
            self::check_file( $out, $hash );
        }
        foreach ( $job['dirs'] as $rel ) {
            self::plain_dir( $root . '/' . $rel );
            if ( ! @rmdir( $root . '/' . $rel ) ) {
                throw new RuntimeException( 'Cannot remove nonempty or locked directory ' . $rel );
            }
        }
    }

    public static function rollback( $job ) {
        self::check_plan( $job );
        $root = self::root();
        $dest = self::staging( $job );
        if ( 'stage3' === $job['stage'] ) {
            if ( file_exists( $dest ) ) {
                self::plain_dir( $dest );
                if ( file_exists( $root ) || is_link( $root ) || ! @rename( $dest, $root ) ) {
                    throw new RuntimeException( 'Restore the previous plugin directory manually.' );
                }
            }
            self::plain_dir( $root );
            return;
        }
        foreach ( $job['dirs'] as $rel ) {
            self::folder( $root . '/' . $rel );
        }
        foreach ( $job['files'] as $rel => $hash ) {
            $src = $dest . '/' . $rel;
            $out = $root . '/' . $rel;
            if ( file_exists( $src ) || is_link( $src ) ) {
                self::check_file( $src, $hash );
                self::plain_dir( dirname( $out ) );
                if ( file_exists( $out ) || is_link( $out ) || ! @rename( $src, $out ) ) {
                    throw new RuntimeException( 'Concurrent file or failed restore at ' . $rel . '. Original copy retained.' );
                }
            }
            self::check_file( $out, $hash );
        }
        self::empty_folders( $dest );
    }

    private static function empty_folders( $dest ) {
        foreach ( array( '/assets', '/bundled', '/includes', '' ) as $suffix ) {
            $dir = $dest . $suffix;
            if ( is_link( $dir ) || ( file_exists( $dir ) && ( ! self::real( $dir ) || ! @rmdir( $dir ) ) ) ) {
                throw new RuntimeException( 'Staging folder still contains files. Inspect ' . basename( $dir ) . '.' );
            }
        }
    }

    /** Irreversible only after commit. A retry ignores completed removals, never changed files. */
    public static function finish( $job ) {
        self::check_plan( $job );
        $dest = self::staging( $job );
        foreach ( $job['files'] as $rel => $hash ) {
            $file = $dest . '/' . $rel;
            if ( file_exists( $file ) || is_link( $file ) ) {
                self::check_file( $file, $hash );
                if ( ! @unlink( $file ) ) {
                    throw new RuntimeException( 'Could not clear staged file ' . $rel . '. Repair permissions and retry.' );
                }
            }
        }
        self::empty_folders( $dest );
        foreach ( self::manifest( $job['stage'] ) as $rel ) {
            clearstatcache( true, UASK_PATH . $rel );
            if ( file_exists( UASK_PATH . $rel ) || is_link( UASK_PATH . $rel ) ) {
                throw new RuntimeException( 'Cleanup incomplete. Unexpected path ' . $rel );
            }
        }
        if ( 'stage3' === $job['stage'] && file_exists( self::root() ) ) {
            throw new RuntimeException( 'Original plugin directory still exists.' );
        }
    }

    /** Validate existing ownership by digest, never by a name substring alone. */
    public static function mu_plan( $code ) {
        $file = self::mu_path();
        $dir  = dirname( $file );
        self::folder( $dir );
        $space = function_exists( 'disk_free_space' ) ? @disk_free_space( $dir ) : false;
        if ( false !== $space && $space < 3 * strlen( $code ) + 65536 ) {
            throw new RuntimeException( 'Insufficient staging space for the MU runtime and recovery copy.' );
        }
        $hash = hash( 'sha256', $code );
        $old  = '';
        if ( is_link( $file ) ) {
            throw new RuntimeException( 'Linked MU file. Stage 3 stopped.' );
        }
        if ( file_exists( $file ) ) {
            $old = self::real( $file ) && is_file( $file ) ? hash_file( 'sha256', $file ) : false;
            $known = get_option( 'uask_owned_mu_hash', '' );
            if ( ! $old || ! in_array( $old, array( $hash, $known, '5ec6c1d4c139914e353c23ece9bd7f8b017ecf8aad9313c935ce01ae8bfe6257', 'f2454481af1c77556f098da104f987c1a95a189755d6d497ad78216550a2a760', '60b758efcc46165b5d6efa3b7f8f1956cedd50c57dc5986115e8998aab268857', '3433f43b377f7938482c9a4b28cf3510c18a825dafe4c36b9963e11c077a322d', '958351123d91411cb01a2591d3bad574ec787c7610bf709e92e55f89365a555d', '1cee7343bd08e180a384d09ef34973dd82c2471d849cd07176831fd9622737d9', 'a4fd7951f2a5cb4ab18f23eaf6b20aaccf6496171ca24109b8a79d83699c6f15', '4be65ced1035506892444f66d5b775e95f837c6dc8fb6be8c0686ac2f9d45fa8', '19d5664728329b87ccde59b6cb10fd8ccb4685900fa07147ed15d4fa054081bf', 'ee50c72b8521809c4c318dcbc0b51303be910efa003d65db460bab49dbfbd263', 'b68baf0ba71aa11e30b3684a5f49453157c959b07110c32b65b8e3abb976b41a', '350a7d6f8c5bd0b8a6314feb92958554026f506f421b8dd666b73519e50a51ec', '1bafbd21ad441aaccfe8c0ee025c9611600cce51cfef136a65529f52853ea53a', '0483a1274bd66e9b55a959170d1dcb4eb117c28d787ec521989f92867c8a2d54', '2f4b277088662c9f1ccbd9d431749fec9750a21b1c9b44376c62eae0ac2ae328', 'e49c973a8a6537b3dc0362feae29d80036a6ddf949fa165dade713afcba73d94', 'fddb62a5d45440246617edf7a25c34bc874464d707401f0b24c180132edd2174', '0c370977920d5ddf574928d20fbacde5ffa7d485a4d66330de94101d1d6d1c7e', '86f33b2801686565634c0bb4a1fa99f72aa446cf936b01d6f96ae9ce58eb27b8', '427bf39957f42c558a184f39fe9eb2575310fa6cbb295573de3014f2f66f6099' ), true )
                || false === strpos( (string) @file_get_contents( $file, false, null, 0, 512 ), 'Plugin Name: AdVantage Press Lean Runtime (MU)' ) ) {
                throw new RuntimeException( 'Unknown or edited uask-runtime.php. Back it up and resolve ownership manually.' );
            }
        }
        return array( 'previous' => $old, 'target' => $hash );
    }

    /** Exclusive same-directory writes. Never truncate the active runtime. */
    private static function write( $file, $code, $expected ) {
        $dir = dirname( $file );
        self::plain_dir( $dir );
        $tmp = $dir . '/.uask-' . bin2hex( random_bytes( 12 ) ) . '.tmp';
        $h = @fopen( $tmp, 'xb' );
        if ( false === $h ) {
            throw new RuntimeException( 'Cannot open a temporary MU file.' );
        }
        try {
            $written = @fwrite( $h, $code );
            fclose( $h );
            if ( strlen( $code ) !== $written || @file_get_contents( $tmp ) !== $code || ! @chmod( $tmp, 0644 ) ) {
                throw new RuntimeException( 'MU staging failed byte or permission checks.' );
            }
            if ( $expected ) {
                self::check_file( $file, $expected );
            } elseif ( file_exists( $file ) || is_link( $file ) ) {
                throw new RuntimeException( 'Unexpected MU file appeared. Stopping.' );
            }
            if ( ! @rename( $tmp, $file ) ) {
                throw new RuntimeException( 'Atomic MU replacement failed.' );
            }
            if ( function_exists( 'opcache_invalidate' ) ) {
                @opcache_invalidate( $file, true );
            }
            self::check_file( $file, hash( 'sha256', $code ) );
        } finally {
            if ( file_exists( $tmp ) ) {
                @unlink( $tmp );
            }
        }
    }

    public static function install_mu( $job, $code ) {
        $mu = $job['mu'];
        if ( self::mu_plan( $code ) !== $mu ) {
            throw new RuntimeException( 'Runtime changed during preparation.' );
        }
        if ( $mu['previous'] === $mu['target'] ) {
            return;
        }
        if ( $mu['previous'] ) {
            $backup = self::previous_path( $job );
            self::folder( dirname( $backup ) );
            $old = @file_get_contents( self::mu_path() );
            if ( false === $old || hash( 'sha256', $old ) !== $mu['previous'] ) {
                throw new RuntimeException( 'Could not read the previous runtime.' );
            }
            self::write( $backup, $old, '' );
        }
        self::write( self::mu_path(), $code, $mu['previous'] );
    }

    public static function restore_mu( $job ) {
        $mu = $job['mu'];
        $file = self::mu_path();
        if ( ! $mu['previous'] && ! file_exists( $file ) && ! is_link( $file ) ) {
            return;
        }
        if ( $mu['previous'] && self::real( $file ) && hash_file( 'sha256', $file ) === $mu['previous'] ) {
            return;
        }
        self::check_file( $file, $mu['target'] );
        if ( $mu['previous'] ) {
            $backup = self::previous_path( $job );
            self::check_file( $backup, $mu['previous'] );
            $code = @file_get_contents( $backup );
            if ( false === $code || $mu['previous'] !== hash( 'sha256', $code ) ) {
                throw new RuntimeException( 'Previous runtime backup is incomplete.' );
            }
            self::write( $file, $code, $mu['target'] );
        } elseif ( ! @unlink( $file ) ) {
            throw new RuntimeException( 'Could not remove the new MU runtime.' );
        }
    }
}

