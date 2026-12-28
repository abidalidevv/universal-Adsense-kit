<?php
/** On-demand editorial review. No article mutation, remote fetches or model calls. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class UASK_Contribution {
    const VERSION = '240.1';
    const META = '_uask_contribution';
    const STATE = '_uask_contribution_state';
    const WEIGHTS = array( 'originality' => 25, 'facts' => 20, 'usefulness' => 20, 'intent' => 15, 'clarity' => 10, 'transparency' => 5, 'links' => 5 );
    const TYPES = array( 'auto', 'explainer', 'guide', 'recipe', 'troubleshooting', 'travel', 'gardening', 'comparison', 'review', 'news', 'calculator' );
    const INTENTS = array( 'auto', 'learn', 'do', 'decide', 'calculate', 'follow news' );
    const MODES = array( 'standard', 'research', 'firsthand', 'commercial' );

    /** Question IDs follow discussion section 08. Each question uses positive pass semantics. */
    public static function bank() {
        return array(
            1 => array( 'problem', 'Does the article solve one distinct reader problem?', 'Name the problem and the reader\'s desired outcome.' ),
            2 => array( 'promise', 'Does the body deliver what the headline promises?', 'Match the title to the result and check the conclusion.' ),
            3 => array( 'opening', 'Does the opening give a useful answer quickly?', 'Move the answer or decision rule above the background.' ),
            4 => array( 'reader', 'Is the intended reader or situation clear?', 'Specify who can use the advice and when.' ),
            5 => array( 'levels', 'Are beginner and advanced needs distinguished where necessary?', 'Separate prerequisites from advanced options.' ),
            6 => array( 'opening', 'Can the reader reach the answer without a generic introduction?', 'Remove opening phrases that add no context.' ),
            7 => array( 'next', 'Is the likely follow-up question answered?', 'Add a relevant next question and answer.' ),
            8 => array( 'decision', 'Can the reader make a practical decision?', 'Explain which option fits which constraints.' ),
            9 => array( 'example', 'Is there an original worked example?', 'Walk through an actual case using concrete inputs.' ),
            10 => array( 'calculation', 'Can the author\'s calculation or analysis be reproduced?', 'Show inputs, formula, assumptions and intermediate values.' ),
            11 => array( 'comparison', 'Are alternatives compared under equivalent conditions?', 'List comparable criteria and the same baseline.' ),
            12 => array( 'tested', 'Is a claimed test supported by a method and actual results?', 'Give the setup, method and observed result or remove the claim.' ),
            13 => array( 'screen', 'Does a relevant screenshot show the right view and version?', 'Check the screen, version, permissions and any redactions.' ),
            14 => array( 'measure', 'Can the measurement, sample and unit be verified?', 'State the unit, sample and how measurements were taken.' ),
            15 => array( 'insight', 'What observation or interpretation does the author contribute?', 'Explain one insight beyond a summary of the sources.' ),
            16 => array( 'table', 'Does the table make a decision easier?', 'Label its columns and remove redundant rows.' ),
            17 => array( 'checklist', 'Can the reader verify their work using the checklist?', 'Turn each item into an observable check.' ),
            18 => array( 'resource', 'Does the tool, chart, template or download help and work?', 'Try a normal input and a boundary case or open the resource.' ),
            19 => array( 'insight', 'Does the article add a demonstrable use case or insight?', 'Show a concrete result the reader could reproduce.' ),
            20 => array( 'original', 'Does this go beyond rephrasing an existing post or source?', 'Compare matching passages and explain the original contribution.' ),
            21 => array( 'claims', 'Do important facts have supporting evidence?', 'Place a traceable reference beside each consequential claim.' ),
            22 => array( 'number', 'Are numbers, totals and calculations correct?', 'Recalculate from the original values including rounding.' ),
            23 => array( 'price', 'Are currency, region and price assumptions clear?', 'Specify the market, currency, taxes and date.' ),
            24 => array( 'dated', 'Are dates, deadlines and time-sensitive claims current?', 'Check deadlines and replace outdated dates only after verification.' ),
            25 => array( 'units', 'Are units and conversions consistent?', 'Check both sides of each conversion and distinguish mass from volume.' ),
            26 => array( 'primary', 'Are necessary primary or official references present?', 'Link the primary publication, specification or official source.' ),
            27 => array( 'source', 'Does the cited source support this exact claim?', 'Compare the sentence with the cited passage.' ),
            28 => array( 'currency', 'Is the source current and applicable to the version and jurisdiction?', 'Verify the source date, version, audience and jurisdiction.' ),
            29 => array( 'study', 'Are statistics, quotations and study references traceable?', 'Identify the original study or quotation and check its context.' ),
            30 => array( 'firsthand', 'Is any firsthand experience or visit represented truthfully?', 'Separate personal observations from research and verify provenance.' ),
            31 => array( 'steps', 'Can the reader complete the task using these steps?', 'Put actionable steps in order and check for omissions.' ),
            32 => array( 'requires', 'Are necessary materials, prerequisites or requirements listed?', 'State what the reader needs before starting.' ),
            33 => array( 'price', 'Are cost estimates supported by evidence and assumptions?', 'Break down variable costs and link the price basis.' ),
            34 => array( 'duration', 'Are timing and likely variations explained?', 'Give a realistic time range and explain what changes it.' ),
            35 => array( 'pitfall', 'Are common mistakes and their remedies covered?', 'Name a likely mistake and its correction.' ),
            36 => array( 'trouble', 'Can a reader troubleshoot likely failures?', 'Connect each symptom to a diagnostic step.' ),
            37 => array( 'alternatives', 'Are realistic alternatives and trade-offs explained?', 'Include a reasonable alternative and when to prefer it.' ),
            38 => array( 'limits', 'Are limitations and inappropriate uses explained?', 'Describe where the approach stops working.' ),
            39 => array( 'fallback', 'Is there a safe next step when results differ?', 'Explain when to stop, revert or seek help.' ),
            40 => array( 'verify', 'Can the reader tell whether the result is correct?', 'Provide an observable success criterion.' ),
            41 => array( 'repeat', 'Are substantial paragraphs free of exact repetition?', 'Combine repeated paragraphs and keep the strongest example.' ),
            42 => array( 'heading', 'Do headings describe their sections accurately?', 'Check each heading against the answer that follows.' ),
            43 => array( 'generic', 'Is the writing free of recognized filler phrases?', 'Replace generic claims with specific information.' ),
            44 => array( 'padding', 'Is each section necessary to the answer?', 'Cut padding added solely to meet a word count.' ),
            45 => array( 'voice', 'Is the voice consistent with the brand and audience?', 'Read the introduction and ending together for consistency.' ),
            46 => array( 'language', 'Are terms, grammar and language appropriate?', 'Check terminology and wording with a fluent editor.' ),
            47 => array( 'rtl', 'Are mixed scripts, numbers and links readable in RTL?', 'Preview on a phone and isolate URLs or code where necessary.' ),
            48 => array( 'region', 'Do examples fit the target market and language?', 'Verify local units, seasons and examples.' ),
            49 => array( 'separate', 'Are facts, estimates, opinions and sponsorship clearly distinguished?', 'Label estimates, paid coverage and opinion explicitly.' ),
            50 => array( 'ending', 'Does the ending offer a useful decision or next step?', 'End with the action or verification the reader needs.' ),
            51 => array( 'overlap', 'Does this serve a distinct intent from existing posts?', 'Compare similar posts and decide whether to update or link.' ),
            52 => array( 'internal', 'Are internal links relevant with working destinations and useful anchors?', 'Open internal destinations and review any failed DeepScan checks.' ),
            53 => array( 'external', 'Do external references point to the intended sources?', 'Open each citation and verify the publisher and destination.' ),
            54 => array( 'taxonomy', 'Do categories and tags describe the subject?', 'Review the selected category and any tags. Tags are optional.' ),
            55 => array( 'image', 'Are included images relevant and useful?', 'Explain the purpose of each image and review accessibility text.' ),
            56 => array( 'provenance', 'Are illustrative images distinguished from original evidence?', 'Check the source and label illustrative images honestly.' ),
            57 => array( 'commercial', 'Is the basis of the recommendation and comparison method clear?', 'Explain selection criteria, evidence and relevant trade-offs.' ),
            58 => array( 'disclosure', 'Is the commercial relationship visibly disclosed?', 'Place a clear relationship disclosure beside relevant recommendations.' ),
            59 => array( 'author', 'Are authors, reviewers and their experience accurately represented?', 'Check the byline, roles and qualifications against actual contributors.' ),
            60 => array( 'purpose', 'Does this fit the site\'s purpose and help its audience?', 'Explain the connection to the site\'s core subject and readers.' ),
        );
    }

    private static function group( $i ) {
        if ( in_array( $i, array( 30, 49, 56, 57, 58, 59 ), true ) ) { return 'transparency'; }
        if ( 51 === $i || 60 === $i ) { return 'originality'; }
        if ( $i <= 8 ) { return 'intent'; }
        if ( $i <= 20 ) { return 'originality'; }
        if ( $i <= 30 ) { return 'facts'; }
        if ( $i <= 40 ) { return 'usefulness'; }
        return $i <= 50 ? 'clarity' : 'links';
    }

    public static function grade( $rows, $markers = 0 ) {
        $counts = array_fill_keys( array( 'pass', 'improve', 'pending', 'na' ), 0 );
        $groups = array();
        $critical = $markers > 0;
        $fact_pending = 0;
        foreach ( $rows as $r ) {
            $status = $r['status'];
            ++$counts[ $status ];
            if ( 'na' === $status ) { continue; }
            $group = $r['group'];
            if ( ! isset( $groups[ $group ] ) ) { $groups[ $group ] = array( 'total' => 0, 'pass' => 0 ); }
            ++$groups[ $group ]['total'];
            if ( 'pass' === $status ) { ++$groups[ $group ]['pass']; }
            if ( 'facts' === $group && 'pass' !== $status ) { ++$fact_pending; }
            if ( 'improve' === $status && ( 'facts' === $group || in_array( $r['id'], array( 'Q12', 'Q30', 'Q57', 'Q58' ), true ) ) ) {
                $critical = true;
            }
        }
        $sum = $weight = 0;
        foreach ( $groups as $key => $g ) {
            $weight += self::WEIGHTS[ $key ];
            $sum += self::WEIGHTS[ $key ] * $g['pass'] / $g['total'];
        }
        // This is the confirmed share of applicable criteria. Pending earns no credit.
        $score = $weight ? round( 100 * $sum / $weight, 1 ) : null;
        $state = $critical || $counts['improve'] ? 'weak' : ( ! $weight || $counts['pending'] ? 'unknown' : 'reviewed' );
        $decision = $critical ? 'Hold for factual review' : ( 'weak' === $state ? 'Improvements needed' : ( 'unknown' === $state ? 'Needs review' : 'Reviewed' ) );
        return compact( 'counts', 'groups', 'critical', 'score', 'state', 'decision', 'fact_pending' );
    }

    public static function plain( $html ) {
        return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( '>', '> ', $html ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
    }

    private static function excerpt( $text ) {
        return preg_match( '/^.{0,230}/us', $text, $m ) ? $m[0] : '';
    }

    public static function paragraphs( $html ) {
        $parts = preg_split( '~</(?:p|li|div|h[1-6]|blockquote)>|\R{2,}~i', $html );
        $hashes = array();
        $repeat = '';
        foreach ( $parts as $part ) {
            $text = self::plain( $part );
            if ( ! preg_match( '/.{65}/u', $text ) ) { continue; }
            $hash = hash( 'sha256', $text );
            if ( isset( $hashes[ $hash ] ) ) { $repeat = self::excerpt( $text ); }
            $hashes[ $hash ] = self::excerpt( $text );
        }
        return array( $hashes, $repeat );
    }

    /** Bounded comparisons against public articles. No private draft text or body cache. */
    private static function related( $post, $paras ) {
        global $wpdb;
        $after = $checked = 0;
        $found = array();
        $start = microtime( true );
        $complete = false;
        $title = self::plain( $post->post_title );
        $terms = static function ( $text ) {
            return array_unique( preg_split( '/[^\p{L}\p{M}\p{N}]+/u', strtolower( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
        };
        $words = $terms( $title );
        while ( $checked < 1000 && microtime( true ) - $start < 2.5 ) {
            $batch = $wpdb->get_results( $wpdb->prepare(
                "SELECT ID, post_title, LEFT(post_content, 65000) AS body, CHAR_LENGTH(post_content) AS size
                 FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish' AND post_password=''
                 AND ID<>%d AND ID>%d ORDER BY ID ASC LIMIT 20", $post->ID, $after
            ) );
            if ( ! is_array( $batch ) || $wpdb->last_error ) { break; }
            foreach ( $batch as $p ) {
                ++$checked;
                $after = (int) $p->ID;
                if ( $p->size > 65000 ) { $clipped = true; }
                list( $other ) = self::paragraphs( $p->body );
                $shared = array_intersect_key( $paras, $other );
                $tokens = $terms( $p->post_title );
                $common = count( array_intersect( $words, $tokens ) );
                if ( $shared || ( $words && $common >= 0.7 * max( count( $tokens ), count( $words ) ) ) ) {
                    $found[] = array( 'id' => $after, 'title' => self::excerpt( $p->post_title ), 'matches' => count( $shared ),
                        'example' => $shared ? reset( $shared ) : '' );
                }
            }
            if ( count( $batch ) < 20 ) { $complete = empty( $clipped ); break; }
        }
        usort( $found, static function ( $a, $b ) { return $b['matches'] <=> $a['matches'] ?: $a['id'] <=> $b['id']; } );
        return array( 'checked' => $checked, 'complete' => $complete, 'items' => array_slice( $found, 0, 5 ) );
    }

    /** Link evidence is local. Never open a URL from an article on the server. */
    private static function links( $html, $id ) {
        $out = array( 'internal' => 0, 'external' => 0, 'bad' => array() );
        $scan = class_exists( 'UASK_Audit_Evidence' ) ? UASK_Audit_Evidence::current() : array();
        $failed = array();
        foreach ( $scan['results'] ?? array() as $r ) {
            if ( in_array( $r['kind'], array( 'page', 'link' ), true ) && $r['code'] >= 400 ) {
                $failed[ UASK_Audit_Probes::key( $r['url'] ) ] = (int) $r['code'];
            }
        }
        preg_match_all( '~<a\b[^>]*?\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $html, $all, PREG_SET_ORDER );
        foreach ( $all as $a ) {
            $raw = trim( html_entity_decode( $a[1] ?: ( ( $a[2] ?? '' ) ?: ( $a[3] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
            if ( preg_match( '~^(?:mailto:|tel:|#.+)~i', $raw ) ) { continue; }
            $url = UASK_Audit_Probes::absolute( $raw, get_permalink( $id ) ?: home_url( '/' ) );
            $host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
            $kind = ! $host || $host === UASK_Audit_Probes::host() ? 'internal' : 'external';
            ++$out[ $kind ];
            if ( ! $host || preg_match( '~^https?://(?:/|$)|[\x00-\x20]~i', $raw ) ) {
                $out['bad'][ $kind ] = 'Empty or malformed link. Review the anchor.';
            } elseif ( 'internal' === $kind ) {
                $code = $failed[ UASK_Audit_Probes::key( $url ) ] ?? 0;
                if ( $code ) { $out['bad'][ $kind ] = 'DeepScan HTTP ' . $code . ' · ' . self::excerpt( (string) wp_parse_url( $url, PHP_URL_PATH ) ); }
            }
        }
        return $out;
    }

    /** Flag only explicit numerical equivalences in a short allowlist. */
    public static function unit_issue( $text ) {
        $units = array( 'kg' => array( 'mass', 1000 ), 'g' => array( 'mass', 1 ), 'mg' => array( 'mass', .001 ),
            'l' => array( 'volume', 1000 ), 'ml' => array( 'volume', 1 ), 'km' => array( 'length', 1000 ),
            'm' => array( 'length', 1 ), 'cm' => array( 'length', .01 ), 'mm' => array( 'length', .001 ) );
        preg_match_all( '~(?<![\d.,])(\d+(?:\.\d+)?)\s*(kg|mg|g|ml|l|km|cm|mm|m)\s*=\s*(\d+(?:\.\d+)?)\s*(kg|mg|g|ml|l|km|cm|mm|m)\b~i', $text, $matches, PREG_SET_ORDER );
        foreach ( $matches as $m ) {
            $a = $units[ strtolower( $m[2] ) ]; $b = $units[ strtolower( $m[4] ) ];
            if ( $a[0] !== $b[0] || abs( $a[1] * $m[1] - $b[1] * $m[3] ) > 0.000001 ) { return self::excerpt( $m[0] ); }
        }
        return '';
    }


    public static function options() {
        return array( 'type' => self::TYPES, 'intent' => self::INTENTS, 'mode' => self::MODES );
    }

    /** Hints are deliberately editable. Never assume a site category proves a personal experience. */
    public static function evaluate( $x ) {
        $html = $x['html'];
        $body = self::plain( $html );
        $text = $x['title'] . '. ' . $body;
        $profile = $x['profile'];
        $type = $profile['type'];
        $match = static function ( $pattern ) use ( $text ) {
            return preg_match( '~' . $pattern . '~iu', $text, $m ) ? $m[0] : '';
        };
        if ( 'auto' === $type ) {
            $type = 'explainer';
            foreach ( array(
                'calculator' => 'calculator|کیلکولیٹر|حاسبة|कैलकुलेटर|calculadora',
                'recipe' => 'recipe|ingredients|اجزاء|ترکیب|وصفة|مكونات|सामग्री|receta|recette',
                'troubleshooting' => 'troubleshoot|error \d+|how to fix|خرابی|إصلاح|समस्या',
                'comparison' => 'compare|comparison|\bvs\b|موازنہ|مقارنة|तुलना',
                'review' => '\breview\b|جائزہ|مراجعة|समीक्षा',
                'travel' => 'itinerary|trip guide|travel|سفر|رحلة|यात्रा|viaje',
                'gardening' => 'garden|seedling|planting|باغبانی|زراعة|बागवानी',
                'news' => '\bnews\b|announced|خبر|أخبار|समाचार',
                'guide' => 'how to|step.by.step|طریقہ|كيفية|कैसे'
            ) as $key => $rx ) {
                if ( preg_match( '~' . $rx . '~iu', $x['title'] . ' ' . self::excerpt( $body ) . ' ' . $profile['sub'] . ' ' . $profile['niche'] ) ) {
                    $type = $key;
                    break;
                }
            }
        }
        $intent = $profile['intent'];
        $task = in_array( $type, array( 'recipe', 'guide', 'gardening', 'travel', 'troubleshooting' ), true );
        $compare = in_array( $type, array( 'comparison', 'review' ), true );
        $calc = 'calculator' === $type;
        if ( 'auto' === $intent ) {
            $intent = $calc ? 'calculate' : ( $compare ? 'decide' : ( $task ? 'do' : ( 'news' === $type ? 'follow news' : 'learn' ) ) );
        }
        $task = $task || 'do' === $intent;
        $calc = $calc || 'calculate' === $intent;
        $news = 'news' === $type || 'follow news' === $intent;
        $decision = $compare || 'decide' === $intent;
        $mode = $profile['mode'];
        $research = 'research' === $mode || preg_match( '~medical|health|finance|legal|science|صحت|طب|قانون~iu', $profile['niche'] );
        $test = $match( '\b(?:we|i|our team)\s+(?:have )?(?:personally )?tested\b|hands.on test|ہم نے.{0,40}آزم|اختبرنا|हमने.{0,40}परीक्षण|probamos|nous avons testé' );
        $visit = $match( '\b(?:i|we) (?:visited|tried|used|grew|cooked)\b|میں نے|قمنا بزيارة|मैंने' );
        $paid = $match( 'affiliate|sponsored|paid (?:review|recommendation|partnership)|earn a commission|کمیشن|عمولة|برعاية|कमीशन|patrocinado' );
        $commercial = 'commercial' === $mode || $paid || preg_match( '~\brel=["\'][^"\']*sponsored~i', $html );
        $price = $match( '(?:[$€£₹]|(?:Rs\.?|USD|GBP|EUR|PKR)\s*)\s*\p{N}|\p{N}\s*(?:[$€£₹]|USD|GBP|EUR|PKR|روپے|ريال|रुपये)' );
        $unit = $match( '\p{N}\s*(?:kg|mg|ml|g|l|km|m|cm|mm|ft|lb|°[CF]|litres?|کلو|كجم|किलो)\b' );
        $study = $match( '\p{N}\s*[%٪]|according to|study found|survey|تحقیق|دراسة|अध्ययन' );
        $dated = $match( '\b(?:19|20)\d\d\b|deadline|latest|current(?:ly)?|تاریخ|تازہ|حاليا|वर्तमान' );
        $image = $x['thumb'] || preg_match( '~<(?:img|picture)\b~i', $html );
        $links = $x['links'];
        $source = $links['external'] || $study || $match( 'source|reference|citation|حوالہ|المصدر|स्रोत' );
        $practical = $task || $decision || $calc;
        // Unconditional questions default to applicable. Optional evidence is never a quota.
        $when = array(
            'levels' => $match( 'beginner|advanced|مبتدئ|ابتدائی' ), 'decision' => $practical,
            'example' => $calc || $task || $research, 'calculation' => $calc || $match( 'formula|calculation|حساب|गणना|[0-9]\s*=' ),
            'comparison' => $compare, 'tested' => $test, 'screen' => 'troubleshooting' === $type && $image || $match( 'screenshot|اسکرین شاٹ|لقطة شاشة' ),
            'measure' => $unit || $test || $calc, 'table' => preg_match( '~<table\b~i', $html ),
            'checklist' => $match( 'checklist|چیک لسٹ|قائمة التحقق' ), 'resource' => $calc || $match( 'download|template|chart|ڈاؤن لوڈ|تنزيل' ),
            'number' => $calc || $match( '\p{N}' ), 'price' => $price, 'dated' => $dated || $news || $price,
            'units' => $unit || $calc, 'primary' => $research || $news || $study || $price, 'source' => $source,
            'currency' => $source && ( $news || $dated || $price || $research || 'troubleshooting' === $type ),
            'study' => $study || strpos( $html, '<blockquote' ) !== false, 'firsthand' => $test || $visit || 'firsthand' === $mode,
            'steps' => $task, 'requires' => $task || $calc, 'duration' => in_array( $type, array( 'recipe', 'travel', 'gardening' ), true ) || $match( '\p{N}\s*(?:minutes|hours|days|منٹ|دقائق)' ),
            'pitfall' => $task || $calc, 'trouble' => $task && 'travel' !== $type, 'alternatives' => $decision || 'recipe' === $type,
            'fallback' => $task || $calc, 'verify' => $task || $calc, 'heading' => preg_match( '~<h[2-6]\b~i', $html ),
            'rtl' => preg_match( '~^(ur|ar|fa|he|ps)(?:[-_]|$)~i', $profile['language'] ) || $match( '[\p{Arabic}\p{Hebrew}]' ),
            'region' => $price || $research || in_array( $type, array( 'gardening', 'travel' ), true ),
            'internal' => $links['internal'], 'external' => $links['external'], 'image' => $image, 'provenance' => $image,
            'commercial' => $commercial || $compare, 'disclosure' => $commercial,
        );
        $hits = array_filter( array( 'tested' => $test, 'firsthand' => $visit ?: $test, 'price' => $price, 'dated' => $dated,
            'units' => $unit, 'study' => $study, 'commercial' => $paid, 'disclosure' => $paid, 'measure' => $unit, 'number' => $match( '\p{N}+' ) ) );
        $flags = $links['bad'];
        if ( ! $body && ! $calc ) { $flags['problem'] = 'No article text detected. Verify any dynamic content manually.'; }
        if ( ! trim( $x['title'] ) ) { $flags['promise'] = 'Add a clear headline.'; }
        $flags['repeat'] = $x['repeat'];
        $flags['generic'] = $match( '\b(?:delve into|in today.s fast.paced digital world|unlock the power of|seamless experience)\b' );
        $flags['units'] = self::unit_issue( $body );
        if ( $flags['units'] ) { $when['units'] = true; }
        if ( $x['markers'] ) { $flags['claims'] = $x['markers'] . ' unresolved editorial marker(s) in title, excerpt or body'; }
        if ( $test && ( ! $match( 'method|procedure|conditions|protocol|setup|طریقہ|منهج|विधि|método' ) || ! $match( 'results?|outcome|نتائج|نتیجہ|परिणाम|resultado' ) ) ) {
            $flags['tested'] = 'Test claim detected. Check the method and results.';
        }
        if ( $commercial && ! $match( 'criteria|method|because|compared|basis|معیار|موازنہ|معايير|मानदंड|criterios' ) ) {
            $flags['commercial'] = 'Commercial signal without a clear recommendation basis.';
        }
        if ( $commercial && ! $match( 'disclos|we earn|i earn|we may receive|sponsored by|انکشاف|إفصاح|प्रकटीकरण' ) ) {
            $flags['disclosure'] = 'Check that the reader sees a clear disclosure.';
        }
        if ( $study && ! $links['external'] && ! $match( 'doi:|source:|حوالہ|المصدر|स्रोत' ) ) { $flags['study'] = 'Check the origin of the figure or quotation.'; }
        if ( $when['currency'] && preg_match_all( '~\b(?:19|20)\d\d\b~', $text, $years ) && max( $years[0] ) < $x['year'] - 2
            && ( $news || $price || $match( 'latest|current|today|تازہ|حاليا|वर्तमान' ) ) ) {
            $flags['currency'] = 'Newest year found is ' . max( $years[0] ) . '. Check if a newer source is needed.';
        }
        $similar = $x['related']['items'][0] ?? null;
        if ( ! empty( $similar['matches'] ) ) {
            $flags['overlap'] = 'Shared wording with post #' . $similar['id'] . '. Check attribution and distinct intent.';
            $hits['overlap'] = $similar['example'];
        }
        $tips = array( 'recipe' => 'Check portions, ingredients, timing and substitutions.',
            'gardening' => 'Specify climate, variety, spacing and growing conditions.',
            'travel' => 'Verify location, season, fares and local limits.',
            'troubleshooting' => 'Record version, symptom, backup and rollback steps.',
            'calculator' => 'Try one worked input and boundary cases with units.',
            'comparison' => 'Match prices, dates and test conditions across options.',
            'news' => 'Confirm dates, primary sources and remaining uncertainty.' );
        $rows = array();
        foreach ( self::bank() as $i => list( $scope, $question, $action ) ) {
            $id = sprintf( 'Q%02d', $i );
            $group = self::group( $i );
            $flag = $flags[ $scope ] ?? '';
            $applicable = ! array_key_exists( $scope, $when ) || (bool) $when[ $scope ];
            $reason = $applicable ? 'Confirm with the editor.' : 'No relevant ' . $scope . ' signal for this profile. Reopen if needed.';
            $status = $applicable ? 'pending' : 'na';
            $confidence = 'human review';
            if ( $flag ) {
                $status = 'improve';
                $reason = $flag;
                $confidence = 'review signal';
            } elseif ( $body && in_array( $scope, array( 'repeat', 'generic' ), true ) ) {
                $status = 'pass';
                $reason = 'No match in this local pattern check.';
                $confidence = 'pattern only';
            }
            $source = $hits[ $scope ] ?? '';
            if ( $source && preg_match( '~[^.!?۔！？]{0,95}' . preg_quote( $source, '~' ) . '[^.!?۔！？]{0,95}~u', $text, $m ) ) { $source = $m[0]; }
            if ( 'repeat' === $scope || 'generic' === $scope ) { $source = $flag; }
            if ( 'units' === $scope && $flag ) { $source = $flag; }
            if ( 'opening' === $scope ) { $source = self::excerpt( $body ); }
            if ( 'promise' === $scope ) { $source = $x['title']; }
            if ( 38 === $i && isset( $tips[ $type ] ) ) { $action .= ' ' . $tips[ $type ]; }
            $source = self::excerpt( $source );
            $rows[ $id ] = compact( 'id', 'scope', 'group', 'question', 'action', 'status', 'confidence', 'reason', 'source' );
        }
        return compact( 'type', 'intent', 'rows' );
    }
    public static function init() {
        add_action( 'wp_ajax_uask_contribution', array( __CLASS__, 'ajax' ) );
        add_action( 'admin_post_uask_contribution_export', array( __CLASS__, 'download' ) );
        add_action( 'wp_after_insert_post', array( __CLASS__, 'invalidate' ) );
        foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
            add_action( $hook, array( __CLASS__, 'meta_changed' ), 10, 3 );
        }
        add_action( 'set_object_terms', array( __CLASS__, 'invalidate' ) );
        add_filter( 'post_row_actions', array( __CLASS__, 'actions' ), 10, 2 );
        add_filter( 'manage_post_posts_columns', static function ( $cols ) {
            $cols['uask_contribution'] = 'Contribution';
            return $cols;
        } );
        add_action( 'manage_post_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
        add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ) );
        add_action( 'pre_get_posts', array( __CLASS__, 'filter_query' ) );
    }

    private static function defaults( $id ) {
        $site = class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::get( true ) : (array) get_option( 'uask_site_profile', array() );
        $cats = get_the_category( $id );
        return array(
            'niche' => ( $site['custom_niche'] ?? '' ) ?: ( $site['niche_label'] ?? $site['niche'] ?? '' ),
            'sub' => ( $site['sub_angle'] ?? '' ) ?: ( $cats[0]->name ?? '' ),
            'language' => UASK_Languages::current_lang(), 'type' => 'auto', 'intent' => 'auto', 'mode' => 'standard',
        );
    }

    private static function digest( $value ) {
        return hash( 'sha256', wp_json_encode( $value ) );
    }

    public static function revision( $p ) {
        $terms = array();
        foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
            $list = get_the_terms( $p, $taxonomy );
            if ( is_array( $list ) ) {
                foreach ( $list as $term ) { $terms[ $taxonomy . $term->term_id ] = $term->name; }
            }
        }
        if ( is_array( $terms ) ) { ksort( $terms ); }
        $fp = class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::evidence_fingerprint() : '';
        return self::digest( array( self::VERSION, $p->ID, $p->post_title, $p->post_content, $p->post_excerpt,
            $p->post_author, $p->post_name, get_post_thumbnail_id( $p ), get_post_meta( $p->ID, '_uask_meta_desc', true ),
            $terms, self::defaults( $p->ID ), $fp ) );
    }

    public static function meta_changed( $mid, $id, $key ) {
        if ( in_array( $key, array( '_thumbnail_id', '_uask_meta_desc' ), true ) ) { self::invalidate( $id ); }
    }

    public static function invalidate( $id ) {
        $old = get_post_meta( $id, self::META, true );
        if ( ! $old || 'stale' === get_post_meta( $id, self::STATE, true ) ) { return; }
        $p = get_post( $id );
        if ( $p && 'post' === $p->post_type && self::revision( $p ) !== ( $old['revision'] ?? '' ) ) {
            update_post_meta( $id, self::STATE, 'stale' );
        }
    }

    private static function field( $value, $max ) {
        if ( ! is_string( $value ) || ! preg_match( '/^.{0,' . $max . '}$/usD', $value ) ) {
            wp_send_json_error( 'Invalid text length. Check profile fields and notes.', 400 );
        }
        return trim( sanitize_textarea_field( $value ) );
    }

    private static function token( $revision, $old ) {
        return self::digest( array( $revision, $old ) );
    }

    /** Recompute findings on the server. Never trust a browser grade, reviewer, or post body for persistence. */
    public static function ajax() {
        if ( ! is_string( $_POST['payload'] ?? '' ) || ! is_scalar( $_POST['post_id'] ?? 0 ) ) { wp_send_json_error( 'Invalid request.', 400 ); }
        $id = absint( $_POST['post_id'] ?? 0 );
        $post = $id ? get_post( $id ) : null;
        if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! $post || 'post' !== $post->post_type ||
            'trash' === $post->post_status || ! current_user_can( 'edit_post', $id ) || ! check_ajax_referer( 'uask_contribution_' . $id, 'nonce', false ) ) {
            wp_send_json_error( 'Permission denied or session expired. Reload the editor.', 403 );
        }
        $data = json_decode( wp_unslash( (string) ( $_POST['payload'] ?? '' ) ), true, 8 );
        $op = $data['op'] ?? '';
        if ( ! in_array( $op, array( 'preview', 'check', 'save' ), true ) || ! class_exists( 'UASK_Audit_Probes' ) ) {
            wp_send_json_error( 'Invalid request or checker unavailable.', 400 );
        }
        $preview = 'preview' === $op;
        if ( ! $preview && 'auto-draft' === $post->post_status ) { wp_send_json_error( 'Save this draft first or use Preview.', 409 ); }
        if ( ! $preview && class_exists( 'UASK_Cleanup' ) ) { UASK_Cleanup::lock_review(); }
        if ( ! is_file( __FILE__ ) ) { wp_send_json_error( 'Checker removed during cleanup.', 409 ); }
        $old = get_post_meta( $id, self::META, true );
        $revision = self::revision( $post );
        $token = self::token( $revision, $old );
        if ( ! $preview && $token !== ( $data['token'] ?? '' ) ) {
            wp_send_json_error( 'The saved post or review changed. Reload before checking again.', 409 );
        }
        $profile = self::defaults( $id );
        $options = self::options();
        foreach ( $profile as $key => $default ) {
            $val = self::field( $data['profile'][ $key ] ?? $old['profile'][ $key ] ?? '', 120 );
            if ( '' !== $val && ( ! isset( $options[ $key ] ) || in_array( $val, $options[ $key ], true ) ) ) {
                $profile[ $key ] = $val;
            }
        }
        $p = clone $post;
        if ( $preview ) {
            foreach ( array( 'post_content', 'post_title', 'post_excerpt' ) as $key ) {
                $val = $data[ $key ] ?? null;
                if ( ! is_string( $val ) ) { wp_send_json_error( 'Editor content unavailable.', 400 ); }
                $p->$key = $val;
            }
            $revision = self::revision( $p );
        }
        $html = $p->post_content;
        if ( strlen( $html ) > 1500000 ) { wp_send_json_error( 'This post exceeds the 1.5 MB local review limit. Review manually.', 413 ); }
        $title = $p->post_title;
        $thumb = get_post_thumbnail_id( $id );
        $markers = class_exists( 'UASK_Post_Quality_Metabox' ) ? UASK_Post_Quality_Metabox::count_placeholders( $title . "\n" . $html . "\n" . $p->post_excerpt ) : 0;
        list( $paras, $repeat ) = self::paragraphs( $html );
        $related = self::related( $p, $paras );
        $links = self::links( $html, $id );
        $year = (int) gmdate( 'Y' );
        $result = self::evaluate( compact( 'title', 'html', 'thumb', 'markers', 'repeat', 'related', 'links', 'profile', 'year' ) );
        $missing = array();
        if ( ! trim( $title ) ) { $missing[] = 'Title'; }
        if ( ! self::plain( $html ) ) { $missing[] = 'Body'; }
        if ( ! trim( $p->post_excerpt ) && ! trim( get_post_meta( $id, '_uask_meta_desc', true ) ) ) { $missing[] = 'Excerpt or SEO description'; }
        $evidence = self::digest( array( $revision, $profile, $result, $links, $related['items'], $related['complete'] ) );
        $same = $evidence === ( $old['evidence'] ?? '' );
        $reviews = $same ? $old['reviews'] : array();
        if ( 'save' === $op ) {
            if ( ! $same ) { wp_send_json_error( 'Evidence or profile changed. Run Check Now again before reviewing.', 409 ); }
            if ( ! is_array( $data['changes'] ?? null ) ) { wp_send_json_error( 'Invalid review.', 400 ); }
            foreach ( $data['changes'] as $qid => $item ) {
                $status = $item['status'] ?? '';
                $note = self::field( $item['note'] ?? '', 400 );
                if ( ! isset( $result['rows'][ $qid ] ) || ! in_array( $status, array( '', 'pass', 'improve', 'pending', 'na' ), true ) ) {
                    wp_send_json_error( 'Invalid review decision.', 400 );
                }
                if ( $status && ! preg_match( '/[\p{L}\p{N}]/u', $note ) ) { wp_send_json_error( $qid . ' needs a reason.', 400 ); }
                if ( $markers && 'Q21' === $qid && $status && 'improve' !== $status ) { wp_send_json_error( 'Resolve the editorial markers first.', 400 ); }
                if ( ! $status && ! $note ) { unset( $reviews[ $qid ] ); continue; }
                $reviews[ $qid ] = array( 'status' => $status, 'note' => $note, 'reviewer' => get_current_user_id(), 'time' => gmdate( 'c' ) );
            }
        }
        $statuses = array();
        foreach ( $result['rows'] as $qid => &$row ) {
            $row['automatic'] = $row['status'];
            $row['review'] = $reviews[ $qid ] ?? null;
            $row['status'] = ( $row['review']['status'] ?? '' ) ?: $row['status'];
            $statuses[ $qid ] = $row['status'];
        }
        unset( $row );
        $grade = self::grade( $result['rows'], $markers );
        $time = gmdate( 'c' );
        $reset = ! $same && ! empty( $old['reviews'] );
        if ( ! $preview ) {
            clean_post_cache( $id );
            $fresh = get_post( $id );
            if ( ! $fresh || 'trash' === $fresh->post_status || ! current_user_can( 'edit_post', $id ) ||
                self::token( self::revision( $fresh ), get_post_meta( $id, self::META, true ) ) !== $token ) {
                wp_send_json_error( 'Concurrent change. Reload before continuing.', 409 );
            }
            $record = compact( 'revision', 'profile', 'evidence', 'reviews', 'statuses', 'grade', 'time', 'markers', 'missing' );
            $record['rules'] = self::VERSION;
            $record['checked_by'] = get_current_user_id();
            update_post_meta( $id, self::META, wp_slash( $record ) );
            if ( $record !== get_post_meta( $id, self::META, true ) ) { wp_send_json_error( 'Could not save the review.', 500 ); }
            update_post_meta( $id, self::STATE, $grade['state'] );
            if ( $grade['state'] !== get_post_meta( $id, self::STATE, true ) ) { wp_send_json_error( 'Review saved but list status failed. Reload and retry.', 500 ); }
            update_option( 'uask_audit_revision', function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : uniqid( 'uask_', true ), false );
            $token = self::token( $revision, $record );
        }
        wp_send_json_success( $result + compact( 'grade', 'profile', 'revision', 'time', 'markers', 'related', 'links', 'missing', 'preview', 'token', 'reset' ) );
    }

    private static function attrs( $p ) {
        $id = $p->ID;
        $old = get_post_meta( $id, self::META, true );
        return ' data-post="' . (int) $id . '" data-nonce="' . esc_attr( wp_create_nonce( 'uask_contribution_' . $id ) ) .
            '" data-token="' . esc_attr( self::token( self::revision( $p ), $old ) ) . '"';
    }

    public static function render( $p ) {
        if ( ! current_user_can( 'edit_post', $p->ID ) ) { return; }
        $old = get_post_meta( $p->ID, self::META, true );
        $profile = $old['profile'] ?? self::defaults( $p->ID );
        $labels = array( 'niche' => 'Niche', 'sub' => 'Sub-niche', 'language' => 'Language code', 'type' => 'Article type', 'intent' => 'Reader intent', 'mode' => 'Review mode' );
        echo '<div class="uask-occ"' . self::attrs( $p ) . '><p>Local editorial review · No AI requests or automatic article edits. Check Now reads the saved post. Preview uses the editor text with saved media and categories.</p>';
        echo '<div class="uask-occ-grid">';
        foreach ( $labels as $key => $label ) {
            echo '<label>' . esc_html( $label );
            if ( isset( self::options()[ $key ] ) ) {
                echo '<select data-profile="' . esc_attr( $key ) . '">';
                foreach ( self::options()[ $key ] as $value ) {
                    echo '<option ' . selected( $profile[ $key ], $value, false ) . '>' . esc_html( $value ) . '</option>';
                }
                echo '</select>';
            } else {
                echo '<input maxlength="120" data-profile="' . esc_attr( $key ) . '" value="' . esc_attr( $profile[ $key ] ) . '">';
            }
            echo '</label>';
        }
        echo '</div><button type="button" class="button button-primary" data-op="check">Check Now</button> <button type="button" class="button" data-op="preview">Preview editor text</button> ';
        echo '<button type="button" class="button" data-op="save" hidden>Save review</button><p class="uask-occ-msg" role="status">';
        self::column( 'uask_contribution', $p->ID );
        echo '</p><div class="uask-occ-result"></div></div>';
    }

    public static function actions( $actions, $post ) {
        if ( 'post' === $post->post_type && 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
            $actions['uask_occ'] = '<button type="button" class="button-link uask-occ-row"' . self::attrs( $post ) . '>Check Now</button>';
        }
        return $actions;
    }

    public static function column( $key, $id ) {
        if ( 'uask_contribution' !== $key || ! current_user_can( 'edit_post', $id ) ) { return; }
        $old = get_post_meta( $id, self::META, true );
        $state = get_post_meta( $id, self::STATE, true );
        $post_obj = get_post( $id );
        if ( ! $post_obj ) {
            echo esc_html( 'Missing post' );
            return;
        }
        $score_txt = isset( $old['grade']['score'] ) && null !== $old['grade']['score'] ? $old['grade']['score'] . '% confirmed' : 'Needs review';
        $text = ! $old ? 'Not checked' : ( 'stale' === $state || self::VERSION !== ( $old['rules'] ?? '' ) || self::revision( $post_obj ) !== ( $old['revision'] ?? '' ) ? 'Stale · recheck' :
            ( $old['grade']['decision'] ?? 'Review' ) . ' · ' . $score_txt . ' · ' . ( $old['time'] ?? '' ) );
        echo '<span class="uask-occ-status" role="status">' . esc_html( $text ) . '</span>';
    }

    const FILTERS = array( 'weak' => 'Needs improvements', 'unknown' => 'Pending or unchecked', 'stale' => 'Stale', 'reviewed' => 'Reviewed' );
    public static function filters( $type ) {
        if ( 'post' !== $type ) { return; }
        echo '<select name="uask_review" aria-label="Contribution"><option value="">All contributions</option>';
        foreach ( self::FILTERS as $key => $label ) {
            echo '<option value="' . esc_attr( $key ) . '" ' . selected( is_string( $_GET['uask_review'] ?? null ) ? $_GET['uask_review'] : '', $key, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select>';
    }

    public static function filter_query( $query ) {
        if ( ! is_admin() || ! $query->is_main_query() || 'edit.php' !== ( $GLOBALS['pagenow'] ?? '' ) || ! in_array( $query->get( 'post_type' ), array( '', 'post' ), true ) ) { return; }
        $filter = $_GET['uask_review'] ?? '';
        if ( ! is_string( $filter ) || ! isset( self::FILTERS[ $filter ] ) ) { return; }
        $part = array( 'key' => self::STATE, 'value' => $filter );
        if ( 'unknown' === $filter ) { $part = array( 'relation' => 'OR', $part, array( 'key' => self::STATE, 'compare' => 'NOT EXISTS' ) ); }
        $query->set( 'meta_query', array_filter( array( 'relation' => 'AND', $query->get( 'meta_query' ), $part ) ) );
    }

    public static function shortcuts( $links = true ) {
        echo '<p>Private contribution reviews are removed at Stage 2 or direct Stage 3. Export first. ';
        if ( $links ) {
            foreach ( self::FILTERS as $key => $label ) {
                echo '<a class="button" href="' . esc_url( admin_url( 'edit.php?uask_review=' . $key ) ) . '">' . esc_html( $label ) . '</a> ';
            }
        }
        if ( current_user_can( 'manage_options' ) ) {
            echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=uask_contribution_export' ), 'uask_contribution_export' ) ) . '">Export private reviews</a>';
        }
        echo '</p>';
    }

    public static function download() {
        global $wpdb;
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Access denied.' ); }
        check_admin_referer( 'uask_contribution_export' );
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="private-contributions.json"' );
        $after = 0;
        echo '{"reviews":[';
        $sep = '';
        do {
            $batch = $wpdb->get_results( $wpdb->prepare(
                "SELECT meta_id,post_id,meta_value FROM {$wpdb->postmeta} WHERE meta_key=%s AND meta_id>%d ORDER BY meta_id LIMIT 50", self::META, $after
            ) );
            if ( $wpdb->last_error ) { echo '],"complete":false}'; exit; }
            foreach ( $batch as $entry ) {
                $after = (int) $entry->meta_id;
                $id = (int) $entry->post_id;
                if ( 'post' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
                    echo $sep . wp_json_encode( array( 'id' => $id, 'state' => get_post_meta( $id, self::STATE, true ), 'review' => maybe_unserialize( $entry->meta_value ) ) );
                    $sep = ',';
                }
            }
        } while ( count( $batch ) === 50 );
        echo '],"complete":true}';
        exit;
    }
}
