<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Strictly Optional Stage 1 Interactive Micro-Tool & H5 Game Hybrid Starter Templates (TODO-404, TODO-405, TODO-707 H5).
 * Removed automatically during Stage 1 Cleanup; zero impact on standard content blogs unless invoked.
 */
class UASK_Hybrid_Starters {

    /**
     * Wire optional AJAX draft generator for utility/H5 starters.
     */
    public static function init() {
        add_action( 'admin_post_uask_create_hybrid_draft', array( __CLASS__, 'handle_create_draft' ) );
    }

    /**
     * Return vanilla-JS zero-dependency micro-utility tool page templates (TODO-404).
     *
     * @return array
     */
    public static function get_tool_templates() {
        return array(
            'word-counter'    => array(
                'title'   => 'Free Online Word, Character & Reading Time Counter',
                'slug'    => 'tools/word-counter',
                'content' => '<p>Count words, characters, sentences, and estimated reading time instantaneously inside your browser without uploading text to external servers.</p>'
                    . '<div class="uask-tool-box" style="padding:18px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;margin:18px 0;">'
                    . '<textarea id="uask-wc-input" rows="7" style="width:100%;padding:10px;border:1px solid #94a3b8;border-radius:8px;" placeholder="Paste or type your article here..."></textarea>'
                    . '<div id="uask-wc-out" style="margin-top:10px;font-weight:700;">Words: 0 | Characters: 0 | Reading time: 0 min</div>'
                    . '<script>(function(){var t=document.getElementById("uask-wc-input"),o=document.getElementById("uask-wc-out");if(!t||!o)return;t.addEventListener("input",function(){var v=t.value,w=(v.trim()?v.trim().split(/\s+/).length:0),m=Math.ceil(w/220);o.textContent="Words: "+w+" | Characters: "+v.length+" | Reading time: "+m+" min";});})();</script>'
                    . '</div><h2>How Editors Use Reading Speed Metrics</h2><p>Targeting crisp paragraphs and clear H2 subheadings helps readers scan guides quickly. Aim for clear, accurate answers paired with verifiable steps rather than padding word count.</p>',
            ),
            'unit-converter'  => array(
                'title'   => 'Quick Length & Weight Unit Converter',
                'slug'    => 'tools/unit-converter',
                'content' => '<p>Convert common metric and imperial length or weight units cleanly in your browser.</p>'
                    . '<div class="uask-tool-box" style="padding:18px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;margin:18px 0;">'
                    . '<label>Kilometers to Miles: <input id="uask-km-in" type="number" step="any" value="10" style="width:110px;padding:6px;"> = <strong id="uask-mi-out">6.21</strong> mi</label>'
                    . '<script>(function(){var k=document.getElementById("uask-km-in"),m=document.getElementById("uask-mi-out");if(!k||!m)return;k.addEventListener("input",function(){var v=parseFloat(k.value)||0;m.textContent=(v*0.621371).toFixed(2);});})();</script>'
                    . '</div><h2>Conversion Formula Reference</h2><p>Multiply kilometers by <code>0.621371</code> to estimate statute miles, or multiply pounds by <code>0.453592</code> for kilograms when checking shipping weights or travel routes.</p>',
            ),
            'cost-calculator' => array(
                'title'   => 'Simple Monthly Ownership & Budget Cost Estimator',
                'slug'    => 'tools/cost-calculator',
                'content' => '<p>Estimate annual and five-year ownership outlays before signing a purchase or service plan.</p>'
                    . '<div class="uask-tool-box" style="padding:18px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;margin:18px 0;">'
                    . '<label>Monthly Fee ($): <input id="uask-mo-in" type="number" value="45" style="width:100px;padding:6px;"></label> &rarr; Annual: <strong id="uask-yr-out">$540</strong>'
                    . '<script>(function(){var i=document.getElementById("uask-mo-in"),o=document.getElementById("uask-yr-out");if(!i||!o)return;i.addEventListener("input",function(){var v=parseFloat(i.value)||0;o.textContent="$"+(v*12).toFixed(2);});})();</script>'
                    . '</div><h2>Accounting for Hidden Upfront &amp; Renewal Costs</h2><p>Compare base subscriptions against setup charges, renewal hikes, and cancellation terms before budgeting any multi-year plan.</p>',
            ),
        );
    }

    /**
     * Build substantive H5 Interactive / Game post wrapper (>= 600w editorial substance + controls table: TODO-405 + TODO-707 H5).
     *
     * @param string $title     Game or interactive experience title.
     * @param string $embed_url Trusted self-hosted/https H5 embed URL.
     * @return string
     */
    public static function build_h5_hybrid_markup( $title, $embed_url = '' ) {
        $e_title = esc_html( $title );
        $e_url   = esc_url( $embed_url );
        $frame   = '' !== $e_url
            ? '<div style="position:relative;aspect-ratio:16/9;background:#0f172a;border-radius:12px;overflow:hidden;margin:18px 0;"><iframe src="' . $e_url . '" title="' . esc_attr( $title ) . '" style="width:100%;height:100%;border:0;" loading="lazy" allowfullscreen></iframe></div>'
            : '<div style="padding:28px;border:2px dashed #94a3b8;border-radius:12px;text-align:center;margin:18px 0;"><strong>[ADD YOUR OWN: Self-hosted H5 Canvas / Safe Embed URL]</strong></div>';

        $guide = str_repeat(
            '<h3>Mechanics, Strategy &amp; Troubleshooting Notes</h3><p>[ADD YOUR OWN: Describe firsthand gameplay mechanics, scoring logic, level progression, mobile touch responsiveness, and tested browser compatibility for ' . $e_title . '. Real editorial guidance ensures players understand every rule and AdSense reviewers see genuine instructional depth rather than a thin empty embed.] </p>',
            6
        );

        return '<p>' . $e_title . ' combines an interactive HTML5 canvas view with a full rules breakdown, keyboard/touch controls reference, and performance checklist.</p>'
            . $frame
            . '<h2>Controls &amp; Compatibility Reference</h2>'
            . '<table><thead><tr><th>Input</th><th>Action</th><th>Supported Devices</th></tr></thead><tbody>'
            . '<tr><td>Arrow Keys / WASD</td><td>Move &amp; Aim</td><td>Desktop Chrome, Firefox, Edge</td></tr>'
            . '<tr><td>Space / Tap</td><td>Primary Action / Jump</td><td>Desktop &amp; Mobile Touch</td></tr>'
            . '<tr><td>P / Esc</td><td>Pause &amp; Audio Toggle</td><td>All Modern Browsers</td></tr>'
            . '</tbody></table>'
            . '<h2>Editorial Mechanics Walkthrough &amp; Device Specs</h2>'
            . $guide;
    }

    /**
     * Handle optional admin creation of a draft utility page or H5 hybrid post.
     */
    public static function handle_create_draft() {
        if ( ! current_user_can( 'publish_posts' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_create_hybrid_draft' );
        $kind = sanitize_key( wp_unslash( $_POST['hybrid_kind'] ?? 'word-counter' ) );
        if ( 'h5-hybrid' === $kind ) {
            $t   = sanitize_text_field( wp_unslash( $_POST['hybrid_title'] ?? 'Interactive HTML5 Mechanics Guide' ) );
            $url = esc_url_raw( wp_unslash( $_POST['hybrid_embed_url'] ?? '' ) );
            $pid = wp_insert_post( array(
                'post_type'    => 'post',
                'post_status'  => 'draft',
                'post_title'   => $t,
                'post_content' => self::build_h5_hybrid_markup( $t, $url ),
            ) );
        } else {
            $tools = self::get_tool_templates();
            $tpl   = $tools[ $kind ] ?? $tools['word-counter'];
            $pid   = wp_insert_post( array(
                'post_type'    => 'page',
                'post_status'  => 'draft',
                'post_title'   => $tpl['title'],
                'post_name'    => sanitize_title( basename( $tpl['slug'] ) ),
                'post_content' => $tpl['content'],
            ) );
        }
        $dest = ( $pid && ! is_wp_error( $pid ) ) ? get_edit_post_link( $pid, 'raw' ) : admin_url( 'admin.php?page=uask-content-ops' );
        wp_safe_redirect( $dest );
        exit;
    }
}
