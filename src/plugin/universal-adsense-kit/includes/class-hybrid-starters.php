<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Strictly Optional Stage 1 Interactive Micro-Tool & H5 Game Hybrid Starter Templates.
 * Phase 10 (v3.1.0): Adds units, worked examples, input bounds, aria-live accessibility,
 * duplicate-slug protection, and post-cleanup self-contained HTML/JS execution.
 * Removed automatically during Stage 1 Cleanup; already-published drafts survive cleanly.
 */
class UASK_Hybrid_Starters {

    /**
     * Wire optional admin draft generator for utility/H5 starters.
     */
    public static function init() {
        add_action( 'admin_post_uask_create_hybrid_draft', array( __CLASS__, 'handle_create_draft' ) );
    }

    /**
     * Return zero-dependency accessible micro-utility tool page templates.
     * Every tool includes explicit units, worked example, bounds validation, and keyboard/ARIA support.
     *
     * @return array
     */
    public static function get_tool_templates() {
        return array(
            'word-counter' => array(
                'title'   => 'Free Online Word, Character & Reading Time Counter',
                'slug'    => 'tools/word-counter',
                'content' => '<p>Count words, characters, sentences, and estimated reading time directly inside your browser without uploading text to external servers.</p>'
                    . '<div class="uask-tool-box" style="padding:18px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;margin:18px 0;">'
                    . '<label for="uask-wc-input" style="display:block;font-weight:600;margin-bottom:6px;">Paste or type text (local only, never uploaded)</label>'
                    . '<textarea id="uask-wc-input" rows="7" style="width:100%;padding:10px;border:1px solid #94a3b8;border-radius:8px;" placeholder="Paste or type your article here..."></textarea>'
                    . '<div id="uask-wc-out" role="status" aria-live="polite" style="margin-top:10px;font-weight:700;">Words: 0 | Characters: 0 | Reading time: 0 min</div>'
                    . '<script>(function(){var t=document.getElementById("uask-wc-input"),o=document.getElementById("uask-wc-out");if(!t||!o)return;t.addEventListener("input",function(){var v=t.value,w=(v.trim()?v.trim().split(/\s+/).length:0),m=Math.ceil(w/220);o.textContent="Words: "+w+" | Characters: "+v.length+" | Reading time: "+m+" min";});})();</script>'
                    . '</div><h2>Worked Example &amp; Limits</h2><p><strong>Example:</strong> A 1,400-word practical guide estimates about <code>7 min</code> reading time at 220 words per minute. Actual speed varies by technical complexity and script.</p>',
            ),
            'unit-converter' => array(
                'title'   => 'Quick Length & Weight Unit Converter',
                'slug'    => 'tools/unit-converter',
                'content' => '<p>Convert common metric and imperial length or weight units cleanly in your browser.</p>'
                    . '<div class="uask-tool-box" style="padding:18px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;margin:18px 0;">'
                    . '<label for="uask-km-in">Kilometers (0–100,000 km): <input id="uask-km-in" type="number" min="0" max="100000" step="any" value="10" style="width:120px;padding:6px;"></label> &rarr; <strong id="uask-mi-out" role="status" aria-live="polite">6.21 mi</strong>'
                    . '<script>(function(){var k=document.getElementById("uask-km-in"),m=document.getElementById("uask-mi-out");if(!k||!m)return;k.addEventListener("input",function(){var v=parseFloat(k.value);if(isNaN(v)||v<0||v>100000){m.textContent="Enter 0–100,000 km";return;}m.textContent=(v*0.621371).toFixed(2)+" mi";});})();</script>'
                    . '</div><h2>Worked Example &amp; Formula Reference</h2><p><strong>Example:</strong> <code>10 km × 0.621371 = 6.21 mi</code>. Values outside 0–100,000 km display an inline range prompt instead of silent coercion.</p>',
            ),
            'cost-calculator' => array(
                'title'   => 'Simple Monthly Ownership & Budget Cost Estimator',
                'slug'    => 'tools/cost-calculator',
                'content' => '<p>Estimate annual and five-year recurring outlays before committing to a purchase or service plan.</p>'
                    . '<div class="uask-tool-box" style="padding:18px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;margin:18px 0;">'
                    . '<label for="uask-mo-in">Monthly Fee (0–1,000,000): <input id="uask-mo-in" type="number" min="0" max="1000000" step="any" value="45" style="width:120px;padding:6px;"></label> &rarr; <strong id="uask-yr-out" role="status" aria-live="polite">Annual: 540.00 | 5-Yr: 2,700.00</strong>'
                    . '<script>(function(){var i=document.getElementById("uask-mo-in"),o=document.getElementById("uask-yr-out");if(!i||!o)return;i.addEventListener("input",function(){var v=parseFloat(i.value);if(isNaN(v)||v<0||v>1000000){o.textContent="Enter a valid non-negative fee";return;}o.textContent="Annual: "+(v*12).toFixed(2)+" | 5-Yr: "+(v*60).toFixed(2);});})();</script>'
                    . '</div><h2>Worked Example &amp; Limits</h2><p><strong>Example:</strong> A recurring fee of <code>45/mo</code> equals <code>540.00/yr</code> and <code>2,700.00</code> over 5 years before taxes, setup fees, or renewal hikes.</p>',
            ),
            'garden-soil-calculator' => array(
                'title'   => 'Raised Garden Bed Soil Volume Calculator (Litres)',
                'slug'    => 'tools/garden-soil-calculator',
                'content' => '<p>Estimate the exact soil volume in litres needed for a rectangular raised garden bed using inner dimensions in meters.</p>'
                    . '<div class="uask-tool-box" style="padding:18px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;margin:18px 0;">'
                    . '<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">'
                    . '<label for="uask-gb-l">Length (m): <input id="uask-gb-l" type="number" min="0.1" max="50" step="0.05" value="1.2" style="width:90px;padding:6px;"></label>'
                    . '<label for="uask-gb-w">Width (m): <input id="uask-gb-w" type="number" min="0.1" max="50" step="0.05" value="0.5" style="width:90px;padding:6px;"></label>'
                    . '<label for="uask-gb-d">Depth (m): <input id="uask-gb-d" type="number" min="0.05" max="3" step="0.05" value="0.3" style="width:90px;padding:6px;"></label>'
                    . '</div>'
                    . '<div id="uask-gb-out" role="status" aria-live="polite" style="margin-top:10px;font-weight:700;">Required volume: 180 litres</div>'
                    . '<script>(function(){var l=document.getElementById("uask-gb-l"),w=document.getElementById("uask-gb-w"),d=document.getElementById("uask-gb-d"),o=document.getElementById("uask-gb-out");if(!l||!w||!d||!o)return;function c(){var lv=parseFloat(l.value),wv=parseFloat(w.value),dv=parseFloat(d.value);if(isNaN(lv)||isNaN(wv)||isNaN(dv)||lv<=0||wv<=0||dv<=0||lv>50||wv>50||dv>3){o.textContent="Enter valid inner dimensions (L/W 0.1–50 m, D 0.05–3 m).";return;}o.textContent="Required volume: "+(Math.round(lv*wv*dv*100000)/100)+" litres";}l.addEventListener("input",c);w.addEventListener("input",c);d.addEventListener("input",c);})();</script>'
                    . '</div><h2>Worked Example &amp; Settling Limit</h2><p><strong>Example:</strong> A bed measuring <code>1.2 m × 0.5 m × 0.3 m</code> holds <code>180 litres</code> (<code>0.18 m³</code>). Loose compost settles after watering — recheck your bag labels before ordering.</p>',
            ),
            'electricity-cost-calculator' => array(
                'title'   => 'Appliance Electricity Usage & Monthly Cost Estimator',
                'slug'    => 'tools/electricity-cost-calculator',
                'content' => '<p>Calculate daily and 30-day energy consumption (kWh) and estimated running cost from measured wattage, hours per day, and your local tariff.</p>'
                    . '<div class="uask-tool-box" style="padding:18px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;margin:18px 0;">'
                    . '<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">'
                    . '<label for="uask-el-w">Power (W): <input id="uask-el-w" type="number" min="1" max="50000" step="1" value="620" style="width:95px;padding:6px;"></label>'
                    . '<label for="uask-el-h">Hours/day: <input id="uask-el-h" type="number" min="0" max="24" step="0.5" value="8" style="width:85px;padding:6px;"></label>'
                    . '<label for="uask-el-r">Rate per kWh: <input id="uask-el-r" type="number" min="0" max="500" step="0.01" value="0.20" style="width:85px;padding:6px;"></label>'
                    . '</div>'
                    . '<div id="uask-el-out" role="status" aria-live="polite" style="margin-top:10px;font-weight:700;">Daily: 4.96 kWh (0.99) | 30-Day: 148.80 kWh (29.76)</div>'
                    . '<script>(function(){var w=document.getElementById("uask-el-w"),h=document.getElementById("uask-el-h"),r=document.getElementById("uask-el-r"),o=document.getElementById("uask-el-out");if(!w||!h||!r||!o)return;function c(){var wv=parseFloat(w.value),hv=parseFloat(h.value),rv=parseFloat(r.value);if(isNaN(wv)||isNaN(hv)||isNaN(rv)||wv<1||wv>50000||hv<0||hv>24||rv<0||rv>500){o.textContent="Enter valid wattage (1–50000 W), hours (0–24), and non-negative rate.";return;}var dk=(wv/1000)*hv;o.textContent="Daily: "+dk.toFixed(2)+" kWh ("+(dk*rv).toFixed(2)+") | 30-Day: "+(dk*30).toFixed(2)+" kWh ("+(dk*30*rv).toFixed(2)+")";}w.addEventListener("input",c);h.addEventListener("input",c);r.addEventListener("input",c);})();</script>'
                    . '</div><h2>Worked Example &amp; Accuracy Note</h2><p><strong>Example:</strong> A <code>620 W</code> steady load running <code>8 hrs/day</code> uses <code>4.96 kWh/day</code> (<code>148.80 kWh</code> per 30 days). Use actual meter readings because inverter appliances cycle down after startup.</p>',
            ),
        );
    }

    /**
     * Build substantive H5 Interactive / Game post wrapper (>= 600w editorial substance + controls table).
     *
     * @param string $title     Game or interactive experience title.
     * @param string $embed_url Trusted self-hosted/https H5 embed URL.
     * @return string
     */
    public static function build_h5_hybrid_markup( $title, $embed_url = '' ) {
        $e_title = esc_html( $title );
        $e_url   = esc_url( $embed_url, array( 'https' ) );
        $frame   = '' !== $e_url
            ? '<div style="position:relative;aspect-ratio:16/9;background:#0f172a;border-radius:12px;overflow:hidden;margin:18px 0;"><iframe src="' . $e_url . '" title="' . esc_attr( $title ) . '" sandbox="allow-scripts allow-same-origin" style="width:100%;height:100%;border:0;" loading="lazy" allowfullscreen></iframe></div>'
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
     * Handle optional admin creation of a draft utility page or H5 hybrid post (never auto-publishes).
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
            if ( ! current_user_can( 'publish_pages' ) ) {
                wp_die( 'Unauthorized' );
            }
            $tools    = self::get_tool_templates();
            $tpl      = $tools[ $kind ] ?? $tools['word-counter'];
            $slug     = sanitize_title( basename( $tpl['slug'] ) );
            $existing = get_page_by_path( $slug, OBJECT, 'page' );
            if ( $existing ) {
                $pid = (int) $existing->ID;
            } else {
                $pid = wp_insert_post( array(
                    'post_type'    => 'page',
                    'post_status'  => 'draft',
                    'post_title'   => $tpl['title'],
                    'post_name'    => $slug,
                    'post_content' => $tpl['content'],
                ) );
            }
        }
        $edit_url = ( $pid && ! is_wp_error( $pid ) ) ? get_edit_post_link( $pid, 'raw' ) : '';
        $dest     = $edit_url ? $edit_url : admin_url( 'admin.php?page=uask-content-ops' );
        wp_safe_redirect( $dest );
        exit;
    }
}
