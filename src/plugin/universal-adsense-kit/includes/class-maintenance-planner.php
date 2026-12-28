<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Phase 10 (v3.1.0): Read-only ongoing editorial maintenance scanner & per-operator review calendar.
 * Detects stale content, orphan posts, topic overlap, repeated featured images, wrong-brand/placeholder
 * copy, and aging year claims. NEVER auto-edits or auto-deletes live content.
 *
 * Stage 2 isolated (zero MU runtime footprint).
 */
class UASK_Maintenance_Planner {

    /**
     * Analyze published posts in pure read-only mode.
     *
     * @param array $posts List of associative rows: id, title, url, content, modified_ts, thumb_id.
     * @param array $opts  Keys: site_domain, stale_days (default 180), current_year.
     * @return array
     */
    public static function analyze_inventory( $posts, $opts = array() ) {
        $stale_days   = max( 30, (int) ( $opts['stale_days'] ?? 180 ) );
        $now_ts       = (int) ( $opts['now_ts'] ?? time() );
        $current_year = (int) ( $opts['current_year'] ?? gmdate( 'Y', $now_ts ) );
        $site_domain  = strtolower( trim( (string) ( $opts['site_domain'] ?? '' ) ) );
        if ( '' !== $site_domain && 0 === strpos( $site_domain, 'www.' ) ) {
            $site_domain = substr( $site_domain, 4 );
        }

        $items          = array_values( array_filter( (array) $posts, 'is_array' ) );
        $incoming       = array();
        $thumb_usage    = array();
        $title_tokens   = array();
        $stale          = array();
        $placeholders   = array();
        $wrong_brand    = array();
        $aging_years    = array();
        $stop           = array( 'the', 'and', 'for', 'with', 'how', 'what', 'why', 'when', 'where', 'best', 'guide', 'your', 'from', 'that', 'this', 'into' );

        foreach ( $items as $p ) {
            $id = (int) ( $p['id'] ?? 0 );
            if ( $id > 0 ) {
                $incoming[ $id ] = 0;
            }
        }

        // First pass: collect outgoing internal links, thumbnail counts, stale/copy/year flags.
        foreach ( $items as $p ) {
            $id      = (int) ( $p['id'] ?? 0 );
            $title   = (string) ( $p['title'] ?? '' );
            $content = (string) ( $p['content'] ?? '' );
            $mod_ts  = (int) ( $p['modified_ts'] ?? $now_ts );
            $thumb   = (int) ( $p['thumb_id'] ?? 0 );

            if ( $mod_ts > 0 && ( $now_ts - $mod_ts ) > $stale_days * 86400 ) {
                $stale[] = array( 'id' => $id, 'title' => $title, 'age_days' => (int) floor( ( $now_ts - $mod_ts ) / 86400 ) );
            }
            if ( $thumb > 0 ) {
                $thumb_usage[ $thumb ][] = $id;
            }
            $has_ph = (bool) preg_match( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]|lorem ipsum/i', $content );
            if ( $has_ph ) {
                $placeholders[] = array( 'id' => $id, 'title' => $title );
            }
            if ( '' !== $site_domain && preg_match_all( '~https?://(?:www\.)?([a-z0-9.-]+\.(?:[a-z]{2,}|xn--[a-z0-9-]+))~i', $content, $lm ) ) {
                foreach ( $lm[1] as $host ) {
                    $h = strtolower( $host );
                    if ( $h !== $site_domain && in_array( $h, array( 'example.com', 'example.org', 'example.net', 'yoursite.com', 'yourdomain.com' ), true ) ) {
                        $wrong_brand[] = array( 'id' => $id, 'title' => $title, 'host' => $h );
                        break;
                    }
                }
            }
            if ( preg_match_all( '/\b(20[12]\d)\b/', $title . ' ' . strip_tags( $content ), $ym ) ) {
                $old_yr = null;
                foreach ( $ym[1] as $yr ) {
                    if ( (int) $yr <= ( $current_year - 3 ) ) {
                        $old_yr = (int) $yr;
                        break;
                    }
                }
                if ( null !== $old_yr ) {
                    $aging_years[] = array( 'id' => $id, 'title' => $title, 'year' => $old_yr );
                }
            }

            // Exact internal link URL matching (avoids /guide/ matching /guide-2/).
            $hrefs = array();
            if ( preg_match_all( '~<a\b[^>]*\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $content, $hm, PREG_SET_ORDER ) ) {
                foreach ( $hm as $hmatch ) {
                    $raw_href = rtrim( strtok( (string) ( $hmatch[1] ?? $hmatch[2] ?? '' ), '#?' ), '/' );
                    if ( '' !== $raw_href ) {
                        $hrefs[ $raw_href ] = true;
                    }
                }
            }
            foreach ( $items as $target ) {
                $tid  = (int) ( $target['id'] ?? 0 );
                $turl = rtrim( strtok( (string) ( $target['url'] ?? '' ), '#?' ), '/' );
                if ( $tid > 0 && $tid !== $id && '' !== $turl && isset( $hrefs[ $turl ] ) ) {
                    $incoming[ $tid ] = ( $incoming[ $tid ] ?? 0 ) + 1;
                }
            }

            $title_low = function_exists( 'mb_strtolower' ) ? mb_strtolower( $title, 'UTF-8' ) : strtolower( $title );
            preg_match_all( '/[\p{L}\p{N}]{3,}/u', $title_low, $tm );
            $title_tokens[ $id ] = array_values( array_diff( array_unique( $tm[0] ?? array() ), $stop ) );
        }

        $orphans = array();
        foreach ( $items as $p ) {
            $id = (int) ( $p['id'] ?? 0 );
            if ( $id > 0 && 0 === ( $incoming[ $id ] ?? 0 ) ) {
                $orphans[] = array( 'id' => $id, 'title' => (string) ( $p['title'] ?? '' ) );
            }
        }

        $repeated_thumbs = array();
        foreach ( $thumb_usage as $tid => $pids ) {
            if ( count( $pids ) > 1 ) {
                $repeated_thumbs[] = array( 'thumb_id' => $tid, 'post_ids' => $pids, 'count' => count( $pids ) );
            }
        }

        // Pairwise title overlap (Jaccard >= 0.6)
        $overlaps = array();
        $ids      = array_keys( $title_tokens );
        $n        = count( $ids );
        for ( $i = 0; $i < $n; $i++ ) {
            for ( $j = $i + 1; $j < $n; $j++ ) {
                $a = $title_tokens[ $ids[ $i ] ];
                $b = $title_tokens[ $ids[ $j ] ];
                if ( empty( $a ) || empty( $b ) ) {
                    continue;
                }
                $inter = count( array_intersect( $a, $b ) );
                $union = count( array_unique( array_merge( $a, $b ) ) );
                $sim   = $union > 0 ? ( $inter / $union ) : 0;
                if ( $sim >= 0.6 ) {
                    $overlaps[] = array( 'post_a' => $ids[ $i ], 'post_b' => $ids[ $j ], 'similarity' => round( $sim, 2 ) );
                }
            }
        }

        return array(
            'scanned'         => count( $items ),
            'stale'           => $stale,
            'orphans'         => $orphans,
            'overlaps'        => $overlaps,
            'repeated_thumbs' => $repeated_thumbs,
            'placeholders'    => $placeholders,
            'wrong_brand'     => $wrong_brand,
            'aging_years'     => $aging_years,
        );
    }

    /**
     * Build a prioritized read-only maintenance calendar for a single site operator.
     *
     * @param array  $report        Output from analyze_inventory().
     * @param string $operator_name Optional operator label.
     * @return array
     */
    public static function build_operator_calendar( $report, $operator_name = 'Assigned Editor' ) {
        $tasks = array();
        if ( ! empty( $report['placeholders'] ) || ! empty( $report['wrong_brand'] ) ) {
            $tasks[] = array(
                'priority' => 'P1-now',
                'cadence'  => 'Immediate',
                'task'     => 'Remove leftover placeholders, example.com links, or wrong-brand references',
                'count'    => count( $report['placeholders'] ) + count( $report['wrong_brand'] ),
            );
        }
        if ( ! empty( $report['overlaps'] ) ) {
            $tasks[] = array(
                'priority' => 'P2-weekly',
                'cadence'  => 'Weekly',
                'task'     => 'Review overlapping article titles for intent cannibalization or consolidation',
                'count'    => count( $report['overlaps'] ),
            );
        }
        if ( ! empty( $report['orphans'] ) ) {
            $tasks[] = array(
                'priority' => 'P2-weekly',
                'cadence'  => 'Weekly',
                'task'     => 'Add contextual internal links from related guides to orphan articles',
                'count'    => count( $report['orphans'] ),
            );
        }
        if ( ! empty( $report['stale'] ) || ! empty( $report['aging_years'] ) ) {
            $tasks[] = array(
                'priority' => 'P3-monthly',
                'cadence'  => 'Monthly',
                'task'     => 'Re-verify aging year claims, prices, and guides untouched for 180+ days',
                'count'    => count( $report['stale'] ) + count( $report['aging_years'] ),
            );
        }
        if ( ! empty( $report['repeated_thumbs'] ) ) {
            $tasks[] = array(
                'priority' => 'P4-quarterly',
                'cadence'  => 'Quarterly',
                'task'     => 'Replace repeated stock featured images with original or unique visuals',
                'count'    => count( $report['repeated_thumbs'] ),
            );
        }
        return array(
            'operator' => sanitize_text_field( (string) $operator_name ),
            'tasks'    => $tasks,
        );
    }

    /**
     * Convenience wrapper scanning up to 200 published posts in current WordPress DB (read-only).
     *
     * @param array $opts Optional settings.
     * @return array
     */
    public static function scan_current_site( $opts = array() ) {
        $q = get_posts( array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'orderby'        => 'modified',
            'order'          => 'ASC',
        ) );
        $rows = array();
        foreach ( $q as $p ) {
            $mg = (string) $p->post_modified_gmt;
            $mt = ( '' !== $mg && '0000-00-00 00:00:00' !== $mg ) ? (int) strtotime( $mg . ' UTC' ) : 0;
            $rows[] = array(
                'id'          => (int) $p->ID,
                'title'       => (string) $p->post_title,
                'url'         => (string) get_permalink( $p->ID ),
                'content'     => (string) $p->post_content,
                'modified_ts' => $mt,
                'thumb_id'    => (int) get_post_thumbnail_id( $p->ID ),
            );
        }
        $opts['site_domain'] = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        $rep = self::analyze_inventory( $rows, $opts );
        $rep['truncated'] = count( $q ) >= 200;
        return $rep;
    }
}
