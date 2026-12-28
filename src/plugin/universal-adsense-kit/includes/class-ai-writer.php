<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Generates unique non-article page copy (plus optional starter article)
 * via Groq Free Tier (live /models discovery), Google Gemini, or OpenAI.
 * Uses delimiter-tagged sections instead of strict response_format json_object
 * so long HTML copy never hits Groq json_validate_failed errors.
 */
class UASK_AI_Writer {

    /**
     * Built-in default API keys (intentionally empty for clean distribution; set via API Settings, wp-config constants, or env vars).
     *
     * @return array<string,string>
     */
    public static function default_api_keys() {
        return array(
            'openrouter' => '',
            'groq'       => '',
            'cerebras'   => '',
            'gemini'     => '',
        );
    }

    /**
     * Resolves the API key: arguments first, saved settings, wp-config/env, then built-in defaults.
     *
     * @param string $key Provided key from request.
     * @param string $provider AI provider key.
     * @return string
     */
    public static function resolve_api_key( $key = '', $provider = 'groq' ) {
        $key = trim( (string) $key );
        if ( '' === $key && function_exists( 'get_option' ) ) {
            $saved = get_option( 'uask_api_settings', array() );
            if ( is_array( $saved ) ) {
                $opt_field = $provider . '_key';
                if ( ! empty( $saved[ $opt_field ] ) ) {
                    $key = trim( (string) $saved[ $opt_field ] );
                }
            }
        }
        if ( '' === $key ) {
            if ( 'groq' === $provider && defined( 'UASK_GROQ_API_KEY' ) ) {
                $key = trim( (string) UASK_GROQ_API_KEY );
            } elseif ( 'gemini' === $provider && defined( 'UASK_GEMINI_API_KEY' ) ) {
                $key = trim( (string) UASK_GEMINI_API_KEY );
            } elseif ( 'openrouter' === $provider && defined( 'UASK_OPENROUTER_API_KEY' ) ) {
                $key = trim( (string) UASK_OPENROUTER_API_KEY );
            } elseif ( 'cerebras' === $provider && defined( 'UASK_CEREBRAS_API_KEY' ) ) {
                $key = trim( (string) UASK_CEREBRAS_API_KEY );
            } elseif ( 'openai' === $provider && defined( 'UASK_OPENAI_API_KEY' ) ) {
                $key = trim( (string) UASK_OPENAI_API_KEY );
            }
        }
        if ( '' === $key ) {
            $env_map = array(
                'groq'       => 'UASK_GROQ_API_KEY',
                'gemini'     => 'UASK_GEMINI_API_KEY',
                'openrouter' => 'UASK_OPENROUTER_API_KEY',
                'cerebras'   => 'UASK_CEREBRAS_API_KEY',
                'openai'     => 'UASK_OPENAI_API_KEY',
            );
            if ( isset( $env_map[ $provider ] ) ) {
                $env = getenv( $env_map[ $provider ] );
                if ( $env ) {
                    $key = trim( (string) $env );
                }
            }
        }
        if ( '' === $key ) {
            $builtin = self::default_api_keys();
            if ( isset( $builtin[ $provider ] ) ) {
                $key = $builtin[ $provider ];
            }
        }
        return $key;
    }

    /**
     * Get user's saved default AI provider & optional model from API Settings.
     */
    public static function get_default_provider() {
        $saved = function_exists( 'get_option' ) ? get_option( 'uask_api_settings', array() ) : array();
        return sanitize_key( (string) ( $saved['default_provider'] ?? 'cerebras' ) ) ?: 'cerebras';
    }

    public static function get_default_model() {
        $saved = function_exists( 'get_option' ) ? get_option( 'uask_api_settings', array() ) : array();
        return sanitize_text_field( (string) ( $saved['default_model'] ?? '' ) );
    }

    /**
     * Request unique page copy from selected AI provider.
     *
     * @param array $args Request context + credentials.
     * @return array|WP_Error
     */
    public static function generate_unique_copy( $args ) {
        $provider = sanitize_key( $args['provider'] ?? 'groq' );
        $api_key  = self::resolve_api_key( $args['api_key'] ?? '', $provider );
        $model    = sanitize_text_field( (string) ( $args['model'] ?? '' ) );

        if ( '' === $api_key ) {
            return new WP_Error( 'uask_no_key', sprintf( __( 'Please enter or save your %s API key first under Universal Kit -> AI & Detector APIs (or define it in wp-config.php).', 'universal-adsense-kit' ), strtoupper( $provider ) ) );
        }

        $site      = sanitize_text_field( $args['site_name'] ?? get_bloginfo( 'name' ) );
        $domain    = sanitize_text_field( $args['domain'] ?? wp_parse_url( home_url(), PHP_URL_HOST ) );
        $email     = sanitize_email( $args['email'] ?? get_option( 'admin_email' ) );
        $niche     = sanitize_text_field( $args['niche_label'] ?? '' );
        $sub_angle = sanitize_text_field( $args['sub_angle'] ?? $niche );
        $audience  = sanitize_text_field( $args['audience'] ?? 'everyday readers' );
        $country   = sanitize_text_field( $args['country'] ?? 'global readers' );
        $author    = sanitize_text_field( $args['author_name'] ?? 'Editorial Team' );
        $role      = sanitize_text_field( $args['author_role'] ?? 'Managing Editor' );
        $location  = sanitize_text_field( $args['publisher_location'] ?? '' );
        $founded   = sanitize_text_field( $args['founded_year'] ?? '' );
        $method    = sanitize_text_field( $args['research_method'] ?? '' );
        $chunk     = sanitize_key( $args['chunk'] ?? 'all' );
        $lang_code = sanitize_key( $args['language'] ?? 'en' );
        $langs     = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        $lang_name = $langs[ $lang_code ]['ai_name'] ?? 'English';
        $cats      = array_map( 'sanitize_text_field', (array) ( $args['categories'] ?? array() ) );

        $system = 'You are an experienced human editor writing plain, conversational, grounded copy for an independent niche website. '
            . 'Write like a real person speaking clearly to real readers — avoid stiff corporate buzzwords and AI clichés ("delve", "tapestry", "realm", "seamless", "vibrant", "embark", "ever-evolving", "unlock", "game-changer", "cutting-edge", "testament", "elevate", "unleash", "in today\'s fast-paced world"). '
            . "WRITE STRICTLY IN THIS TARGET LANGUAGE AND SCRIPT: {$lang_name}. "
            . 'STRICT TRUTHFULNESS: Never invent fake PhD/medical review boards, awards, offices, years in business, or false statistics. Use only the supplied Site Facts. '
            . 'Output ONLY the requested [[TAG]]...[[/TAG]] blocks cleanly (no markdown code fences).';

        $cat_list    = implode( ', ', $cats );
        $facts_lines = '';
        if ( '' !== $location ) {
            $facts_lines .= "- Based / Region Focus: {$location}\n";
        }
        if ( '' !== $founded ) {
            $facts_lines .= "- Established / Active Since: {$founded}\n";
        }
        if ( '' !== $method ) {
            $facts_lines .= "- Research / Sourcing Process: {$method}\n";
        }

        $ctx_header = "Site details (written naturally in {$lang_name}):\n"
            . "- Website Name: {$site}\n"
            . "- Domain: {$domain}\n"
            . "- Contact Email: {$email}\n"
            . "- Niche: {$niche}\n"
            . "- Specific Sub-Angle: {$sub_angle}\n"
            . "- Target Readers: {$audience}\n"
            . "- Primary Region / Country: {$country}\n"
            . "- Lead Author / Editor: {$author} ({$role})\n"
            . $facts_lines
            . "- Active Categories: {$cat_list}\n\n";

        if ( 'meta' === $chunk ) {
            $max_tokens  = 420;
            $user_prompt = $ctx_header
                . "Write concise, human-sounding brand copy. Return ONLY these blocks:\n"
                . "[[TAGLINE]]2-5 word crisp tagline under 38 chars, no period[[/TAGLINE]]\n"
                . "[[HERO_EYEBROW]]2-4 word crisp label[[/HERO_EYEBROW]]\n"
                . "[[HERO_HEADING]]Compelling 5-9 word homepage headline[[/HERO_HEADING]]\n"
                . "[[HERO_SUBTEXT]]1-2 plain sentences tailored to {$audience} in {$country}[[/HERO_SUBTEXT]]\n"
                . "[[AUTHOR_BIO]]2 realistic sentences for {$author} ({$role}) focused on {$sub_angle} without fake degrees[[/AUTHOR_BIO]]";
        } elseif ( 'about' === $chunk ) {
            $max_tokens  = 650;
            $user_prompt = $ctx_header
                . "Write a genuine, natural human About Us page (220-290 words) using ONLY <h2>, <p>, <ul><li> tags tailored to {$audience} in {$country}, explaining why {$site} covers {$sub_angle}, how {$author} ({$role}) edits guides, and inviting reader feedback at <a href=\"mailto:{$email}\">{$email}</a>. Return ONLY:\n"
                . "[[ABOUT_HTML]]<h2>...</h2><p>...</p>[[/ABOUT_HTML]]";
        } elseif ( 'editorial' === $chunk ) {
            $max_tokens  = 550;
            $user_prompt = $ctx_header
                . "Write a transparent Editorial & Fact-Checking Policy (170-230 words) using ONLY <h2>, <p>, <ul><li> tags explaining practical sourcing, honest corrections at <a href=\"mailto:{$email}\">{$email}</a>, and editorial independence for {$site}. Return ONLY:\n"
                . "[[EDITORIAL_HTML]]<h2>...</h2><p>...</p>[[/EDITORIAL_HTML]]";
        } elseif ( 'contact_cats' === $chunk ) {
            $max_tokens  = 450;
            $user_prompt = $ctx_header
                . "Write a warm Contact intro and 1 clear sentence per active category. Return ONLY:\n"
                . "[[CONTACT_HTML]]2 concise <p> paragraphs inviting questions and corrections at <a href=\"mailto:{$email}\">{$email}</a>[[/CONTACT_HTML]]\n"
                . "[[CATEGORIES_LIST]]One line per category using EXACT names ({$cat_list}): Category Name | Clear 1-sentence description[[/CATEGORIES_LIST]]";
        } else {
            $max_tokens  = 1800;
            $user_prompt = $ctx_header
                . "Respond strictly using these exact section delimiters:\n"
                . "[[TAGLINE]]Strictly 3 to 5 words short crisp slogan[[/TAGLINE]]\n"
                . "[[HERO_EYEBROW]]2-4 word crisp eyebrow label[[/HERO_EYEBROW]]\n"
                . "[[HERO_HEADING]]Compelling homepage headline (5-10 words)[[/HERO_HEADING]]\n"
                . "[[HERO_SUBTEXT]]1-2 clear sentences explaining what readers learn here[[/HERO_SUBTEXT]]\n"
                . "[[AUTHOR_BIO]]2-3 sentence realistic E-E-A-T bio for {$author} ({$role}) focused on {$sub_angle}[[/AUTHOR_BIO]]\n"
                . "[[ABOUT_HTML]]220-290 word clean HTML using <h2>, <p>, <ul><li> mentioning {$site}, {$sub_angle}, {$audience}, {$author}, and <a href=\"mailto:{$email}\">{$email}</a>[[/ABOUT_HTML]]\n"
                . "[[EDITORIAL_HTML]]170-230 word clean HTML Editorial & Fact-Checking Policy using <h2>, <p>, <ul><li> mentioning {$email}[[/EDITORIAL_HTML]]\n"
                . "[[CONTACT_HTML]]2 concise <p> paragraphs inviting reader questions and corrections at <a href=\"mailto:{$email}\">{$email}</a>[[/CONTACT_HTML]]\n"
                . "[[CATEGORIES_LIST]]One line per category using the EXACT category names ({$cat_list}): Category Name | Clear 1-sentence description[[/CATEGORIES_LIST]]";
        }

        $raw = self::dispatch_with_fallback( $provider, (string) ( $args['api_key'] ?? '' ), $model, $system, $user_prompt, 25, $max_tokens );
        if ( is_wp_error( $raw ) ) {
            return $raw;
        }

        return self::parse_structured_response( $raw, $chunk );
    }

    /**
     * Optional: generate 1 niche + language-matched starter article showcase using Groq/Gemini/OpenAI.
     *
     * @param array $args Request context + credentials.
     * @return array|WP_Error
     */
    public static function generate_starter_article( $args ) {
        $provider = sanitize_key( $args['provider'] ?? 'groq' );
        $api_key  = self::resolve_api_key( $args['api_key'] ?? '', $provider );
        $model    = sanitize_text_field( (string) ( $args['model'] ?? '' ) );
        if ( '' === $api_key ) {
            return new WP_Error( 'uask_no_key', 'No API key' );
        }

        $site      = sanitize_text_field( $args['site_name'] ?? get_bloginfo( 'name' ) );
        $niche     = sanitize_text_field( $args['niche_label'] ?? '' );
        $sub_angle = sanitize_text_field( $args['sub_angle'] ?? $niche );
        $cat       = sanitize_text_field( $args['primary_cat'] ?? $niche );
        $lang_code = sanitize_key( $args['language'] ?? 'en' );
        $langs     = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        $lang_name = $langs[ $lang_code ]['ai_name'] ?? 'English';

        $system = "You are a senior editor writing strictly in {$lang_name}. Never include <h1> tags inside body HTML (use <h2>, <h3>, <h4>). Output ONLY the requested [[TAG]]...[[/TAG]] blocks.";
        $prompt = "Write 1 comprehensive starter guide article in {$lang_name} for {$site} under category '{$cat}' focused on '{$sub_angle}'.\n"
            . "Include: opening direct answer, <blockquote> summary, 3+ <h2> sections with <h3>/<h4> subsections, 1 HTML <table> comparison, <ul> and <ol> lists, and an FAQ section.\n\n"
            . "Respond strictly using:\n"
            . "[[TITLE]]Article Headline Here[[/TITLE]]\n"
            . "[[EXCERPT]]1-2 sentence meta summary[[/EXCERPT]]\n"
            . "[[CONTENT_HTML]]<p>Full formatted HTML article...</p>[[/CONTENT_HTML]]";

        $raw = self::dispatch_with_fallback( $provider, (string) ( $args['api_key'] ?? '' ), $model, $system, $prompt, 25, 2200 );
        if ( is_wp_error( $raw ) ) {
            return $raw;
        }

        $clean  = self::strip_thinking_and_fences( $raw );
        $title  = self::extract_tag( $clean, 'TITLE' );
        $exc    = self::extract_tag( $clean, 'EXCERPT' );
        $body   = self::extract_tag( $clean, 'CONTENT_HTML' );

        if ( '' === $title || '' === $body ) {
            $json = self::decode_json_loose( $clean );
            if ( is_array( $json ) ) {
                $title = (string) ( $json['title'] ?? $title );
                $exc   = (string) ( $json['excerpt'] ?? $exc );
                $body  = (string) ( $json['content'] ?? $body );
            }
        }

        if ( '' === trim( $title ) || '' === trim( $body ) ) {
            return new WP_Error( 'uask_ai_article_parse', 'Could not parse AI starter article output.' );
        }

        return array(
            'title'   => sanitize_text_field( $title ),
            'slug'    => sanitize_title( $title ),
            'excerpt' => sanitize_text_field( $exc ),
            'content' => wp_kses_post( $body ),
        );
    }

    /**
     * Raw text completion backed by the safe deadline-budget dispatcher.
     *
     * @param string $provider    AI provider key ('groq', 'gemini', 'openai').
     * @param string $api_key     API key.
     * @param string $model       Model name.
     * @param string $system      System prompt.
     * @param string $user_prompt User prompt.
     * @param int    $budget_sec  Max seconds before timing out.
     * @param int    $max_tokens  Max output tokens limit.
     * @return string|WP_Error
     */
    public static function chat_raw( $provider, $api_key, $model, $system, $user_prompt, $budget_sec = 25, $max_tokens = 4096 ) {
        return self::dispatch_completion( $provider, $api_key, $model, $system, $user_prompt, $budget_sec, $max_tokens );
    }

    /**
     * Request JSON object from AI provider with markdown and JSON unwrapping.
     *
     * @param string $provider    AI provider key.
     * @param string $api_key     API key.
     * @param string $model       Model name.
     * @param string $system      System prompt.
     * @param string $user_prompt User prompt.
     * @param int    $max_tokens  Max tokens limit.
     * @param int    $budget_sec  Max seconds before timing out.
     * @return array|WP_Error
     */
    public static function chat_json( $provider, $api_key, $model, $system, $user_prompt, $max_tokens = 3000, $budget_sec = 25 ) {
        $raw = self::chat_raw( $provider, $api_key, $model, $system, $user_prompt, $budget_sec, $max_tokens );
        if ( is_wp_error( $raw ) ) {
            return $raw;
        }
        $clean = trim( (string) $raw );
        $clean = preg_replace( '/<think>.*?<\/think>/s', '', $clean );
        $clean = preg_replace( '/^```(?:json)?\s*/i', '', trim( $clean ) );
        $clean = preg_replace( '/\s*```$/', '', $clean );
        $data  = json_decode( $clean, true );
        if ( ! is_array( $data ) ) {
            $start = strpos( $clean, '{' );
            $end   = strrpos( $clean, '}' );
            if ( false !== $start && false !== $end && $end > $start ) {
                $data = json_decode( substr( $clean, $start, $end - $start + 1 ), true );
            }
        }
        if ( ! is_array( $data ) ) {
            return new WP_Error( 'uask_ai_parse', __( 'AI output could not be parsed as JSON.', 'universal-adsense-kit' ) );
        }
        return $data;
    }

    /**
     * Route completion cleanly within a strict wall-clock time budget (default 25s) across Groq, Gemini, and OpenAI.
     */
    private static function dispatch_completion( $provider, $api_key, $model, $system, $prompt, $budget_sec = 25, $max_tokens = 4096 ) {
        $deadline   = microtime( true ) + min( 25, max( 1, (int) $budget_sec ) );
        $max_tokens = max( 64, min( 8192, (int) $max_tokens ) );
        $time_left  = function () use ( $deadline ) {
            return (int) floor( $deadline - microtime( true ) );
        };

        if ( 'gemini' === $provider ) {
            $candidates = '' !== $model
                ? array( $model )
                : array( 'gemini-flash-latest', 'gemini-3.5-flash-lite', 'gemini-2.5-flash', 'gemini-2.5-flash-lite' );

            $last_err = null;
            foreach ( $candidates as $cand ) {
                $rem = $time_left();
                if ( $rem < 4 ) {
                    return new WP_Error( 'uask_ai_budget', __( 'AI time budget reached (25s limit) to prevent host timeout. Please retry or use Offline Blueprint.', 'universal-adsense-kit' ) );
                }
                $res = self::call_gemini( $api_key, $cand, $system, $prompt, min( 18, $rem ), $max_tokens );
                if ( ! is_wp_error( $res ) ) {
                    return $res;
                }
                $last_err = $res;
                if ( '' !== $model || ! self::is_model_unavailable_error( $res->get_error_message() ) ) {
                    break;
                }
            }
            return $last_err ?: new WP_Error( 'uask_gemini_fail', 'Gemini request failed.' );
        }

        if ( 'openai' === $provider ) {
            $chosen = '' !== $model ? $model : 'gpt-4o-mini';
            return self::call_openai_compatible( 'https://api.openai.com/v1/chat/completions', $api_key, $chosen, $system, $prompt, min( 22, max( 4, $time_left() ) ), $max_tokens );
        }

        if ( 'cerebras' === $provider ) {
            // Active Cerebras free models (gpt-oss-120b, qwen-3.8-27b) are reasoning models; provide token headroom.
            $pref_cerebras = array( 'gpt-oss-120b', 'llama-3.3-70b', 'llama3.1-8b', 'qwen-3.8-27b', 'qwen-3-32b' );
            $avail_cer     = self::fetch_accessible_models( 'https://api.cerebras.ai/v1/models', $api_key, min( 5, max( 3, $time_left() ) ), 'uask_cerebras_models_' );
            $cands_cer     = self::build_candidate_models( $model, $pref_cerebras, $avail_cer );
            $last_err      = null;
            foreach ( $cands_cer as $cand ) {
                $rem = $time_left();
                if ( $rem < 4 ) {
                    return new WP_Error( 'uask_ai_budget', __( 'AI time budget reached (25s limit).', 'universal-adsense-kit' ) );
                }
                $is_reason  = (bool) preg_match( '/qwen|gpt-oss|deepseek|nemotron/i', $cand );
                $tok_budget = $is_reason ? min( 3000, max( (int) $max_tokens + 900, 1600 ) ) : $max_tokens;
                $res        = self::call_openai_compatible( 'https://api.cerebras.ai/v1/chat/completions', $api_key, $cand, $system, $prompt, min( 18, $rem ), $tok_budget );
                if ( ! is_wp_error( $res ) ) {
                    return $res;
                }
                $last_err = $res;
                $err_data = $res->get_error_data();
                $status   = is_array( $err_data ) ? (int) ( $err_data['status'] ?? 0 ) : 0;
                if ( 401 === $status || 403 === $status ) {
                    break;
                }
                $retry_next = self::is_model_unavailable_error( $res->get_error_message() )
                    || self::is_model_limit_error( $res->get_error_message(), $status )
                    || 'uask_ai_empty' === $res->get_error_code();
                if ( '' !== $model || ! $retry_next ) {
                    break;
                }
            }
            return $last_err ?: new WP_Error( 'uask_cerebras_fail', 'Cerebras request failed.' );
        }

        if ( 'openrouter' === $provider ) {
            // Start with openrouter/free official router so expired :free slugs never stall requests.
            $candidates = '' !== $model
                ? array( $model )
                : array(
                    'openrouter/free',
                    'meta-llama/llama-3.3-70b-instruct:free',
                    'deepseek/deepseek-chat-v3:free',
                );
            $last_err = null;
            foreach ( $candidates as $cand ) {
                $rem = $time_left();
                if ( $rem < 4 ) {
                    return new WP_Error( 'uask_ai_budget', __( 'AI time budget reached (25s limit).', 'universal-adsense-kit' ) );
                }
                $tok_budget = ( 'openrouter/free' === $cand || preg_match( '/deepseek|nemotron|qwen|thinking/i', $cand ) )
                    ? min( 2800, max( (int) $max_tokens + 700, 1500 ) )
                    : $max_tokens;
                $res = self::call_openai_compatible( 'https://openrouter.ai/api/v1/chat/completions', $api_key, $cand, $system, $prompt, min( 18, $rem ), $tok_budget );
                if ( ! is_wp_error( $res ) ) {
                    return $res;
                }
                $last_err = $res;
                $err_data = $res->get_error_data();
                $status   = is_array( $err_data ) ? (int) ( $err_data['status'] ?? 0 ) : 0;
                if ( 401 === $status || 403 === $status ) {
                    break;
                }
                $retryable_or = in_array( $status, array( 404, 429, 502, 503 ), true )
                    || self::is_model_unavailable_error( $res->get_error_message() )
                    || self::is_model_limit_error( $res->get_error_message(), $status )
                    || 'uask_ai_empty' === $res->get_error_code();
                if ( '' !== $model || ! $retryable_or ) {
                    break;
                }
            }
            return $last_err ?: new WP_Error( 'uask_or_fail', 'OpenRouter request failed.' );
        }

        // Groq: auto-discover accessible chat models (fast Llama & gpt-oss first, tiny-OTPM Qwen models last).
        $preferred = array(
            'llama-3.3-70b-versatile',
            'llama-3.1-8b-instant',
            'openai/gpt-oss-120b',
            'openai/gpt-oss-20b',
            'meta-llama/llama-4-scout-17b-16e-instruct',
            'qwen/qwen3.8-27b',
        );

        $available  = self::fetch_accessible_models( 'https://api.groq.com/openai/v1/models', $api_key, min( 5, max( 3, $time_left() ) ), 'uask_groq_models_' );
        $candidates = self::build_candidate_models( $model, $preferred, $available );

        $candidates = array_slice( array_values( array_unique( $candidates ) ), 0, 4 );
        $last_err   = null;

        foreach ( $candidates as $cand ) {
            $rem = $time_left();
            if ( $rem < 4 ) {
                return new WP_Error( 'uask_ai_budget', __( 'AI time budget reached (25s limit) to prevent host timeout. Please retry or use Offline Blueprint.', 'universal-adsense-kit' ) );
            }
            $is_reason  = (bool) preg_match( '/qwen|gpt-oss/i', $cand );
            $tok_budget = $is_reason ? min( 2400, max( (int) $max_tokens + 700, 1500 ) ) : $max_tokens;
            $res = self::call_openai_compatible( 'https://api.groq.com/openai/v1/chat/completions', $api_key, $cand, $system, $prompt, min( 16, $rem ), $tok_budget );
            if ( ! is_wp_error( $res ) ) {
                return $res;
            }
            $last_err = $res;
            $err_data = $res->get_error_data();
            $status   = is_array( $err_data ) ? (int) ( $err_data['status'] ?? 0 ) : 0;
            if ( 401 === $status || 403 === $status ) {
                // Invalid auth: stop immediately, don't retry other models.
                break;
            }
            $can_try_next = self::is_model_unavailable_error( $res->get_error_message() )
                || self::is_model_limit_error( $res->get_error_message(), $status )
                || 'uask_ai_empty' === $res->get_error_code();
            if ( ! $can_try_next ) {
                break;
            }
            if ( '' !== $model && ! empty( $available ) && count( $candidates ) === 1 ) {
                foreach ( array_slice( $available, 0, 2 ) as $alt ) {
                    $rem2 = $time_left();
                    if ( $rem2 < 4 ) {
                        break;
                    }
                    $retry = self::call_openai_compatible( 'https://api.groq.com/openai/v1/chat/completions', $api_key, $alt, $system, $prompt, min( 14, $rem2 ), $max_tokens );
                    if ( ! is_wp_error( $retry ) ) {
                        return $retry;
                    }
                    $last_err = $retry;
                }
                break;
            }
        }

        if ( $last_err && ! empty( $available ) && self::is_model_unavailable_error( $last_err->get_error_message() ) ) {
            return new WP_Error(
                'uask_groq_models',
                $last_err->get_error_message() . ' | Accessible models on your Groq key: ' . implode( ', ', array_slice( $available, 0, 8 ) )
            );
        }

        return $last_err ?: new WP_Error( 'uask_groq_fail', 'Groq request failed.' );
    }

    /**
     * Quick connection test for any saved/pasted API key from AI & Detector APIs Settings.
     *
     * @return string|WP_Error
     */
    public static function test_provider_key( $provider, $api_key, $model = '' ) {
        $provider = sanitize_key( $provider );
        $api_key  = self::resolve_api_key( $api_key, $provider );
        if ( '' === $api_key ) {
            return new WP_Error( 'uask_no_key', __( 'Enter an API key first.', 'universal-adsense-kit' ) );
        }
        if ( false !== strpos( $api_key, '*' ) ) {
            return new WP_Error( 'uask_masked_key', __( 'API key still contains placeholder "*" characters. Replace "*" with the full key first.', 'universal-adsense-kit' ) );
        }
        return self::dispatch_completion(
            $provider,
            $api_key,
            sanitize_text_field( (string) $model ),
            'Reply in 4 words or fewer.',
            'Say connection verified.',
            16,
            320
        );
    }

    /**
     * Order model candidates cleanly from preferred defaults + live /v1/models discovery.
     */
    private static function build_candidate_models( $model, $preferred, $available ) {
        if ( '' !== $model ) {
            return array( $model );
        }
        $candidates = array();
        if ( ! empty( $available ) ) {
            foreach ( $preferred as $pm ) {
                if ( in_array( $pm, $available, true ) ) {
                    $candidates[] = $pm;
                }
            }
            foreach ( $available as $am ) {
                if ( false === stripos( $am, 'qwen' ) && ! in_array( $am, $candidates, true ) ) {
                    $candidates[] = $am;
                }
            }
            foreach ( $available as $am ) {
                if ( ! in_array( $am, $candidates, true ) ) {
                    $candidates[] = $am;
                }
            }
        }
        return ! empty( $candidates ) ? $candidates : $preferred;
    }

    /**
     * Fetch active chat completion models enabled for a Bearer OpenAI-compatible key (Groq / Cerebras).
     */
    private static function fetch_accessible_models( $models_url, $api_key, $timeout = 5, $transient_prefix = 'uask_models_' ) {
        $cache_key = $transient_prefix . substr( function_exists( 'wp_hash' ) ? wp_hash( $api_key ) : hash( 'sha256', $api_key ), 0, 24 );
        $cached    = get_transient( $cache_key );
        if ( is_array( $cached ) && ! empty( $cached ) ) {
            return $cached;
        }
        $resp = wp_remote_get(
            $models_url,
            array(
                'redirection' => 0,
                'timeout' => max( 3, (int) $timeout ),
                'headers' => array(
                    'Authorization' => 'Bearer ' . $api_key,
                ),
            )
        );
        if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
            return array();
        }
        $body = json_decode( wp_remote_retrieve_body( $resp ), true );
        if ( empty( $body['data'] ) || ! is_array( $body['data'] ) ) {
            return array();
        }
        $models = array();
        foreach ( $body['data'] as $m ) {
            $id = (string) ( $m['id'] ?? '' );
            if ( '' === $id || ( isset( $m['active'] ) && false === $m['active'] ) ) {
                continue;
            }
            if ( preg_match( '/(whisper|guard|tts|playai|orpheus|safeguard|embed)/i', $id ) ) {
                continue;
            }
            $models[] = $id;
        }
        if ( ! empty( $models ) ) {
            set_transient( $cache_key, $models, 10 * MINUTE_IN_SECONDS );
        }
        return $models;
    }

    /**
     * Detect whether an API error indicates missing/deprecated/unpermitted model access.
     *
     * @param string $msg Error message.
     * @return bool
     */
    private static function is_model_unavailable_error( $msg ) {
        return (bool) preg_match( '/does not exist|do not have access|decommissioned|not found|unsupported model|permission denied for model/i', (string) $msg );
    }

    /**
     * Detect per-model OTPM/TPM/size errors so we automatically fall back to a higher-limit model.
     */
    private static function is_model_limit_error( $msg, $status = 0 ) {
        if ( 413 === (int) $status ) {
            return true;
        }
        return (bool) preg_match( '/request too large|output tokens|OTPM|TPM|exceed the enforced limit|context_length_exceeded/i', (string) $msg );
    }

    /**
     * Call Groq or OpenAI chat completions endpoint without strict grammar-mode traps.
     */
    private static function call_openai_compatible( $endpoint, $api_key, $model, $system, $user_prompt, $timeout = 18, $max_tokens = 4096 ) {
        $payload = array(
            'model'       => $model,
            'temperature' => 0.7,
            'max_tokens'  => max( 64, min( 8192, (int) $max_tokens ) ),
            'messages'    => array(
                array( 'role' => 'system', 'content' => $system ),
                array( 'role' => 'user', 'content' => $user_prompt ),
            ),
        );
        // Cap reasoning budget on gpt-oss models so reasoning tokens do not starve article/test content.
        if ( false !== stripos( (string) $model, 'gpt-oss' ) ) {
            $payload['reasoning_effort'] = 'low';
        }

        $headers = array(
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $api_key,
        );
        if ( false !== strpos( $endpoint, 'openrouter.ai' ) ) {
            $headers['HTTP-Referer'] = function_exists( 'home_url' ) ? home_url( '/' ) : 'https://localhost/';
            $headers['X-Title']      = function_exists( 'get_bloginfo' ) ? ( wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) ?: 'Universal AdSense Kit' ) : 'Universal AdSense Kit';
        }

        $resp = wp_remote_post(
            $endpoint,
            array(
                'redirection' => 0,
                'timeout' => max( 4, (int) $timeout ),
                'headers' => $headers,
                'body'    => wp_json_encode( $payload ),
            )
        );

        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $code     = (int) wp_remote_retrieve_response_code( $resp );
        $raw_body = wp_remote_retrieve_body( $resp );
        $body     = json_decode( $raw_body, true );

        if ( $code < 200 || $code >= 300 ) {
            $msg = $body['error']['message'] ?? ( 'API returned HTTP ' . $code );
            return new WP_Error( 'uask_ai_http_err', $msg, array( 'status' => $code ) );
        }

        $reason = $body['choices'][0]['finish_reason'] ?? 'stop';
        if ( ! in_array( $reason, array( 'stop', 'end_turn' ), true ) ) {
            return new WP_Error( 'uask_incomplete', 'AI response was interrupted. Retry this chunk.' );
        }
        $text = $body['choices'][0]['message']['content'] ?? '';
        if ( ! is_string( $text ) || '' === trim( $text ) ) {
            return new WP_Error( 'uask_ai_empty', __( 'AI provider returned an empty response.', 'universal-adsense-kit' ) );
        }

        return $text;
    }

    /**
     * Call Google Gemini REST API cleanly.
     */
    private static function call_gemini( $api_key, $model, $system, $user_prompt, $timeout = 18, $max_tokens = 4096 ) {
        $url  = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            rawurlencode( $model )
        );
        $resp = wp_remote_post(
            $url,
            array(
                'redirection' => 0,
                'timeout' => max( 4, (int) $timeout ),
                'headers' => array(
                    'Content-Type'   => 'application/json',
                    'X-goog-api-key' => $api_key,
                ),
                'body'    => wp_json_encode( array(
                    'systemInstruction' => array(
                        'parts' => array( array( 'text' => $system ) ),
                    ),
                    'contents'          => array(
                        array(
                            'role'  => 'user',
                            'parts' => array( array( 'text' => $user_prompt ) ),
                        ),
                    ),
                    'generationConfig'  => array(
                        'temperature'     => 0.7,
                        'maxOutputTokens' => max( 64, min( 8192, (int) $max_tokens ) ),
                    ),
                ) ),
            )
        );

        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $code = (int) wp_remote_retrieve_response_code( $resp );
        $body = json_decode( wp_remote_retrieve_body( $resp ), true );

        if ( $code < 200 || $code >= 300 ) {
            $msg = $body['error']['message'] ?? ( 'Gemini API returned HTTP ' . $code );
            return new WP_Error( 'uask_gemini_err', $msg, array( 'status' => $code ) );
        }

        if ( 'STOP' !== ( $body['candidates'][0]['finishReason'] ?? 'STOP' ) ) {
            return new WP_Error( 'uask_incomplete', 'Gemini response was interrupted. Retry this chunk.' );
        }
        $text = '';
        foreach ( (array) ( $body['candidates'][0]['content']['parts'] ?? array() ) as $part ) {
            if ( empty( $part['thought'] ) && is_string( $part['text'] ?? null ) ) {
                $text .= $part['text'];
            }
        }
        if ( '' === trim( (string) $text ) ) {
            return new WP_Error( 'uask_gemini_empty', __( 'Gemini returned an empty response.', 'universal-adsense-kit' ) );
        }

        return $text;
    }

    /**
     * Strip <think>...</think> reasoning blocks and outer code fences cleanly.
     */
    private static function strip_thinking_and_fences( $raw ) {
        $clean = trim( (string) $raw );
        $clean = preg_replace( '/<think>.*?<\/think>/is', '', $clean );
        $clean = preg_replace( '/<think>.*$/is', '', (string) $clean );
        $clean = trim( (string) $clean );
        $clean = preg_replace( '/^```(?:html|json|txt)?\s*/i', '', $clean );
        $clean = preg_replace( '/\s*```$/', '', $clean );
        return trim( (string) $clean );
    }

    /**
     * Extract text cleanly between [[TAG]] and [[/TAG]].
     */
    private static function extract_tag( $text, $tag ) {
        if ( preg_match( '/\[\[' . preg_quote( $tag, '/' ) . '\]\](.*?)\[\[\/' . preg_quote( $tag, '/' ) . '\]\]/is', $text, $m ) ) {
            $val = trim( $m[1] );
            $val = preg_replace( '/^```(?:html)?\s*/i', '', $val );
            $val = preg_replace( '/\s*```$/', '', $val );
            return trim( (string) $val );
        }
        return '';
    }

    /**
     * Loose JSON decode fallback if a model returned JSON instead of tags.
     */
    private static function decode_json_loose( $clean ) {
        $data = json_decode( $clean, true );
        if ( is_array( $data ) ) {
            return $data;
        }
        $start = strpos( $clean, '{' );
        $end   = strrpos( $clean, '}' );
        if ( false !== $start && false !== $end && $end > $start ) {
            $data = json_decode( substr( $clean, $start, $end - $start + 1 ), true );
            if ( is_array( $data ) ) {
                return $data;
            }
        }
        return null;
    }

    /**
     * Extract and sanitize structured copy from either [[TAG]] blocks or JSON fallback.
     *
     * @param string $raw Raw model output.
     * @return array|WP_Error
     */
    public static function parse_structured_response( $raw, $chunk = 'all' ) {
        $clean = self::strip_thinking_and_fences( $raw );

        $tagline   = self::extract_tag( $clean, 'TAGLINE' );
        $eyebrow   = self::extract_tag( $clean, 'HERO_EYEBROW' );
        $heading   = self::extract_tag( $clean, 'HERO_HEADING' );
        $subtext   = self::extract_tag( $clean, 'HERO_SUBTEXT' );
        $bio       = self::extract_tag( $clean, 'AUTHOR_BIO' );
        $about     = self::extract_tag( $clean, 'ABOUT_HTML' );
        $editorial = self::extract_tag( $clean, 'EDITORIAL_HTML' );
        $contact   = self::extract_tag( $clean, 'CONTACT_HTML' );
        $cats_blk  = self::extract_tag( $clean, 'CATEGORIES_LIST' );

        $cat_descs = array();
        if ( '' !== $cats_blk ) {
            foreach ( preg_split( '/\r?\n/', $cats_blk ) as $line ) {
                $line = trim( preg_replace( '/^[-*•\d.]+\s*/u', '', trim( $line ) ) );
                if ( '' === $line || false === strpos( $line, '|' ) ) {
                    continue;
                }
                list( $cname, $cdesc ) = array_map( 'trim', explode( '|', $line, 2 ) );
                if ( '' !== $cname && '' !== $cdesc ) {
                    $cat_descs[ sanitize_text_field( $cname ) ] = sanitize_text_field( $cdesc );
                }
            }
        }

        // JSON fallback if tags were missing.
        if ( '' === $about && '' === $heading && '' === $editorial && '' === $contact && empty( $cat_descs ) ) {
            $data = self::decode_json_loose( $clean );
            if ( ! is_array( $data ) ) {
                return new WP_Error( 'uask_ai_parse', __( 'AI response format could not be parsed cleanly. Offline template remains active as fallback.', 'universal-adsense-kit' ) );
            }
            $tagline   = (string) ( $data['tagline'] ?? $tagline );
            $eyebrow   = (string) ( $data['hero_eyebrow'] ?? $eyebrow );
            $heading   = (string) ( $data['hero_heading'] ?? $heading );
            $subtext   = (string) ( $data['hero_subtext'] ?? $subtext );
            $bio       = (string) ( $data['author_bio'] ?? $bio );
            $about     = (string) ( $data['about_html'] ?? $about );
            $editorial = (string) ( $data['editorial_html'] ?? $editorial );
            $contact   = (string) ( $data['contact_intro_html'] ?? $contact );
            if ( ! empty( $data['category_descriptions'] ) && is_array( $data['category_descriptions'] ) ) {
                foreach ( $data['category_descriptions'] as $k => $v ) {
                    $cat_descs[ sanitize_text_field( (string) $k ) ] = sanitize_text_field( (string) $v );
                }
            }
        }

        $has_any = ( '' !== trim( $about ) || '' !== trim( $editorial ) || '' !== trim( $heading ) || '' !== trim( $tagline ) || '' !== trim( $contact ) || ! empty( $cat_descs ) );
        if ( ! $has_any ) {
            return new WP_Error( 'uask_ai_parse', __( 'AI output missed expected sections (' . $chunk . '). Offline blueprint remains active.', 'universal-adsense-kit' ) );
        }

        return array(
            'tagline'               => sanitize_text_field( $tagline ),
            'hero_eyebrow'          => sanitize_text_field( $eyebrow ),
            'hero_heading'          => sanitize_text_field( $heading ),
            'hero_subtext'          => sanitize_text_field( $subtext ),
            'author_bio'            => sanitize_textarea_field( $bio ),
            'about_html'            => wp_kses_post( $about ),
            'editorial_html'        => wp_kses_post( $editorial ),
            'contact_intro_html'    => wp_kses_post( $contact ),
            'category_descriptions' => $cat_descs,
        );
    }

    /** Do not append partial model output or unfinished block markup to an editor draft. */
    private static function checked_html( $html ) {
        $html = trim( wp_kses_post( (string) $html ) );
        if ( '' === $html || preg_match( '~\[\[/?[A-Z_]+\]\]|<[^>]*$~', $html ) ) {
            return new WP_Error( 'uask_incomplete', 'Missing or incomplete HTML. Retry this chunk.' );
        }
        preg_match_all( '~<(/?)(p|h[1-6]|ul|ol|li|table|thead|tbody|tr|td|th|blockquote|figure|div|a|strong|em)\b[^>]*>~i', $html, $tags, PREG_SET_ORDER );
        $stack = array();
        foreach ( $tags as $tag ) {
            $name = strtolower( $tag[2] );
            if ( '' === $tag[1] ) {
                $stack[] = $name;
            } elseif ( array_pop( $stack ) !== $name ) {
                return new WP_Error( 'uask_incomplete', 'Mismatched HTML. Retry this chunk.' );
            }
        }
        return $stack ? new WP_Error( 'uask_incomplete', 'Truncated HTML. Retry this chunk.' ) : $html;
    }

    /**
     * Rewrite an article section chunk into natural, varied-burstiness, genuinely helpful human prose.
     * Supports Google Gemini Free, OpenRouter Free, Cerebras Free, Groq, and OpenAI within <= 900 max_tokens.
     *
     * @param array $args Text chunk, tone, provider, api_key, model, language.
     * @return string|WP_Error
     */
    public static function humanize_chunk( $args ) {
        $provider = sanitize_key( $args['provider'] ?? 'gemini' );
        $api_key  = self::resolve_api_key( $args['api_key'] ?? '', $provider );
        $model    = sanitize_text_field( (string) ( $args['model'] ?? '' ) );
        $text     = trim( (string) ( $args['text'] ?? '' ) );
        $tone     = sanitize_key( $args['tone'] ?? 'conversational' );
        $lang_c   = sanitize_key( $args['language'] ?? 'en' );
        $langs    = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        $lang_nm  = $langs[ $lang_c ]['ai_name'] ?? 'English';

        if ( false !== strpos( $api_key, '*' ) ) {
            return new WP_Error( 'uask_masked_key', __( 'Your API key contains placeholder "*" characters. Open Universal Kit -> AI & Detector APIs and paste the complete key.', 'universal-adsense-kit' ) );
        }
        if ( '' === $text ) {
            return new WP_Error( 'uask_empty_text', __( 'Article chunk cannot be empty.', 'universal-adsense-kit' ) );
        }

        if ( 'hi' === $lang_c ) {
            $lang_nm = 'Hindi';
        }
        $tone_rules = array(
            'formal'         => 'Use precise technical language. Keep specialist terminology intact and avoid conversational contractions.',
            'conversational' => 'Write like a knowledgeable, helpful human blogger talking plainly to a friend. Use natural contractions (don\'t, it\'s, you\'ll) where natural in English.',
            'practical'      => 'Write like a hands-on specialist giving clear, direct, step-by-step advice. Lead with actionable specifics and cut vague throat-clearing.',
            'editorial'      => 'Write like a clean magazine feature editor: calm, lucid, trustworthy, zero fluff, zero hype.',
        );
        $tone_desc = $tone_rules[ $tone ] ?? $tone_rules['conversational'];

        $system = "You are a skilled human editor rewriting stiff or AI-drafted text so it reads genuinely human, helpful, useful, and knowledgeable in {$lang_nm}.\n"
            . "RULES YOU MUST OBEY:\n"
            . "1. {$tone_desc}\n"
            . "2. BURSTINESS & RHYTHM: Deliberately mix short punchy sentences (4-9 words) with medium (12-16 words) and occasional deeper sentences (20-26 words). Never write 3+ consecutive sentences of identical length.\n"
            . "3. BANNED AI PHRASES: NEVER use delve, tapestry, realm, seamless, vibrant, embark, ever-evolving, unlock, unleash, game-changer, cutting-edge, testament, elevate, landscape, paramount, furthermore, moreover, additionally, \"it is important to note\", \"in today's fast-paced\", \"in conclusion\".\n"
            . "4. NO FAKE FACTS & PLACEHOLDER SAFETY: Do NOT invent fake statistics, fake personal stories, or fake credentials. Preserve any existing [VERIFY: ...] or [ADD YOUR OWN: ...] placeholders verbatim.\n"
            . "5. STRUCTURE: Preserve existing HTML tags (<h2>, <h3>, <p>, <ul>, <ol>, <li>, <strong>, <table>) or clean paragraphs cleanly. Never wrap in markdown code fences.\n"
            . "6. Keep every numeric value, currency, percent, date, URL and marker exactly as supplied, including duplicates and order. Output ONLY the rewritten content wrapped in [[HUMANIZED]]...[[/HUMANIZED]].";

        $prompt = "Rewrite the following passage in {$lang_nm} to remove all robotic phrasing, improve sentence rhythm variety, preserve any existing <a> links/HTML and placeholders, and make every paragraph clearer and more helpful for readers:\n\n" . $text;

        $hum_tokens = ( 'groq' === $provider ) ? 1050 : 1400;
        $raw = self::dispatch_with_fallback( $provider, (string) ( $args['api_key'] ?? '' ), $model, $system, $prompt, 25, $hum_tokens );
        if ( is_wp_error( $raw ) ) {
            return $raw;
        }

        $clean = self::strip_thinking_and_fences( $raw );
        $out   = self::extract_tag( $clean, 'HUMANIZED' );
        if ( '' === $out ) {
            $out = $clean;
        }
        $result = self::checked_html( $out );
        return is_wp_error( $result ) ? $result : self::guard_rewrite( $text, $result );
    }

    /** Compare sanitized output with the original, preserving values, polarity, negation, and units. */
    public static function guard_rewrite( $original, $candidate ) {
        $before = self::protected_tokens( $original );
        $after  = self::protected_tokens( $candidate );
        if ( false === $before || false === $after ) {
            return new WP_Error( 'uask_protected_change', 'Original retained. Could not compare protected values safely.' );
        }
        $diff = array();
        foreach ( $before as $kind => $values ) {
            if ( $values === $after[ $kind ] ) {
                continue;
            }
            foreach ( array_unique( array_merge( array_keys( $values ), array_keys( $after[ $kind ] ) ) ) as $n ) {
                if ( ( $values[ $n ] ?? null ) !== ( $after[ $kind ][ $n ] ?? null ) ) {
                    $diff[] = sprintf( '%s #%d: %s → %s', $kind, $n + 1, $values[ $n ] ?? '(missing)', $after[ $kind ][ $n ] ?? '(missing)' );
                    break; // One concrete difference per class keeps the warning readable.
                }
            }
        }
        $sem_before = self::semantic_signals( $original );
        $sem_after  = self::semantic_signals( $candidate );
        foreach ( $sem_before as $label => $count_b ) {
            $count_a = $sem_after[ $label ] ?? 0;
            if ( $count_b !== $count_a ) {
                $diff[] = sprintf( 'Meaning/%s: %d → %d', $label, $count_b, $count_a );
                if ( count( $diff ) >= 5 ) {
                    break;
                }
            }
        }
        return $diff ? new WP_Error( 'uask_protected_change', 'Rewrite blocked. Original retained. First changes (before → after): ' . implode( ' | ', $diff ) ) : $candidate;
    }

    /**
     * Extract directional polarity, negation/exclusion, and measurement-unit counts
     * so rewrites cannot flip meaning while keeping identical numbers.
     *
     * @param string $html HTML or plain text.
     * @return array
     */
    public static function semantic_signals( $html ) {
        $plain = html_entity_decode( wp_strip_all_tags( preg_replace( '~</?(?:p|li|br|div|td|th|h[1-6])\b[^>]*>~i', ' ', (string) $html ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $plain = str_replace( array( 'º', '℃', '℉' ), array( '°', '°C', '°F' ), $plain );
        $rules = array(
            'increase'  => '~(?<!\p{L})(?:increased?|rose|risen|grew|grown|expanded?|raised?|higher|climbed?|more\s+than|at\s+most|maximum|زیادہ|بڑھ|أكثر|ارتفع)(?!\p{L})~iu',
            'decrease'  => '~(?<!\p{L})(?:decreased?|dropped?|fell|fallen|reduced?|lowered?|lower|shrunk|less\s+than|at\s+least|minimum|کم|گھٹ|أقل|انخفض)(?!\p{L})~iu',
            'negation'  => '~(?<!\p{L})(?:not\s+recommended|do\s+not|don\'t|never|avoid|cannot|can\'t|without|نہیں|ممنوع|لا\s+ينصح|تجنب)(?!\p{L})~iu',
            'excluded'  => '~(?<!\p{L})(?:excluded?|excluding|not\s+included|شامل\s+نہیں|غير\s+مشمول)(?!\p{L})~iu',
            'included'  => '~(?<!\p{L})(?:included?|including|شامل\s+ہے|مشمول)(?!\p{L})~iu',
            'temp_c'    => '~\p{Nd}\h*°\h*C(?!\p{L})~iu',
            'temp_f'    => '~\p{Nd}\h*°\h*F(?!\p{L})~iu',
            'power_kw'  => '~\p{Nd}\h*kW(?!\p{L})~iu',
            'power_w'   => '~\p{Nd}\h*W(?!\p{L})~iu',
            'energy_kwh'=> '~\p{Nd}\h*kWh(?!\p{L})~iu',
            'energy_wh' => '~\p{Nd}\h*Wh(?!\p{L})~iu',
            'mass_kg'   => '~\p{Nd}\h*kg(?!\p{L})~iu',
            'mass_lb'   => '~\p{Nd}\h*lbs?(?!\p{L})~iu',
            'dist_km'   => '~\p{Nd}\h*km(?!\p{L})~iu',
            'dist_mi'   => '~\p{Nd}\h*(?:mi|miles?)(?!\p{L})~iu',
            'len_cm'    => '~\p{Nd}\h*cm(?!\p{L})~iu',
            'len_in'    => '~\p{Nd}\h*(?:inches?|in\.(?!\p{L})|(?<![\p{L}\p{N}])in(?=\h*(?:wide|long|tall|deep|thick|high|diameter|[.,;:!?)]|$)))~iu',
            'dur_days'  => '~\p{Nd}\h*days?(?!\p{L})~iu',
            'dur_weeks' => '~\p{Nd}\h*weeks?(?!\p{L})~iu',
            'dur_months'=> '~\p{Nd}\h*months?(?!\p{L})~iu',
            'dur_years' => '~\p{Nd}\h*years?(?!\p{L})~iu',
        );
        $out = array();
        foreach ( $rules as $key => $regex ) {
            $m = array();
            $out[ $key ] = preg_match_all( $regex, $plain, $m ) ? count( $m[0] ) : 0;
        }
        return $out;
    }

    /**
     * Detect potential cross-section numeric contradictions for repeated unit/keyword claims
     * (e.g., "warranty ... 5 years" vs "warranty ... 2 years"). Local advisory check only.
     *
     * @param string $plain Plain article text.
     * @return array
     */
    public static function find_numeric_contradictions( $plain ) {
        $sentences = preg_split( '/(?:[.!?\n]+|۔)+/u', (string) $plain, -1, PREG_SPLIT_NO_EMPTY );
        $buckets   = array();
        $anchors   = array( 'warranty', 'lifespan', 'delivery', 'trial', 'refund', 'battery', 'service', 'interval' );
        foreach ( (array) $sentences as $sent ) {
            $s = trim( (string) $sent );
            if ( strlen( $s ) < 10 ) {
                continue;
            }
            if ( ! preg_match_all( '/\b(\d+(?:\.\d+)?)\s*(years?|months?|weeks?|days?|hours?|mins?|minutes?|kWh|kW|W|kg|lb|%)\b/i', $s, $matches, PREG_SET_ORDER ) ) {
                continue;
            }
            $sl = strtolower( $s );
            foreach ( $anchors as $anc ) {
                if ( false === strpos( $sl, $anc ) ) {
                    continue;
                }
                foreach ( $matches as $m ) {
                    $unit = strtolower( rtrim( $m[2], 's' ) );
                    $val  = $m[1] . ' ' . $unit;
                    $buckets[ $anc . '|' . $unit ][ $val ] = true;
                }
            }
        }
        $warnings = array();
        foreach ( $buckets as $key => $vals ) {
            if ( count( $vals ) > 1 ) {
                list( $anc, $unit ) = explode( '|', $key );
                $warnings[] = sprintf( 'Conflicting %s %s figures: %s', $anc, $unit, implode( ' vs ', array_keys( $vals ) ) );
            }
        }
        return $warnings;
    }

    private static function protected_tokens( $html ) {
        $links = array();
        if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
            $tags = new WP_HTML_Tag_Processor( $html );
            while ( $tags->next_tag( 'A' ) ) {
                $href = $tags->get_attribute( 'href' );
                if ( null !== $href ) {
                    $links[] = (string) $href;
                }
            }
        } else {
            // WordPress 6.0–6.1 and standalone tests. Skip quoted attributes before href.
            $anchor = '~<a\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*?\s+href\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i';
            if ( false === preg_match_all( $anchor, $html, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL ) ) {
                return false;
            }
            foreach ( $matches as $m ) {
                $links[] = html_entity_decode( $m[1] ?? $m[2] ?? $m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            }
        }
        $plain = html_entity_decode( wp_strip_all_tags( preg_replace( '~</?(?:p|li|br|div|td|th|h[1-6])\b[^>]*>~i', ' ', $html ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $tokens = array( 'Link' => $links );
        $months = 'Jan(?:uary)?|Feb(?:ruary)?|Mar(?:ch)?|Apr(?:il)?|May|Jun(?:e)?|Jul(?:y)?|Aug(?:ust)?|Sep(?:t(?:ember)?)?|Oct(?:ober)?|Nov(?:ember)?|Dec(?:ember)?|جنوری|فروری|مارچ|اپریل|مئی|جون|جولائی|اگست|ستمبر|اکتوبر|نومبر|دسمبر|يناير|فبراير|مارس|أبريل|مايو|يونيو|يوليو|أغسطس|سبتمبر|أكتوبر|نوفمبر|ديسمبر';
        $patterns = array(
            'Marker' => '~\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]~iu',
            'URL'    => '~https?://[^\s<>"\']+~iu',
            'Date'   => '~(?<!\p{L})(?:' . $months . ')(?!\p{L})(?:\.?\h+\p{Nd}{1,4}(?:st|nd|rd|th)?(?:,?\h+\p{Nd}{4})?)?|\p{Nd}{1,4}[-./]\p{Nd}{1,2}[-./]\p{Nd}{1,4}~iu',
            'Value'  => '~[+\-−]?(?:(?:\p{Sc}|(?<!\p{L})(?:Rs\.?|PKR|USD|EUR|GBP|INR))\h*)?[+\-−]?(?:[.٫]\p{Nd}+|\p{Nd}+(?:[.,٫٬:]\p{Nd}+)*)(?:\h*(?:[%٪\p{Sc}]|(?:Rs|PKR|USD|EUR|GBP|INR)(?!\p{L})))?~iu',
        );
        foreach ( $patterns as $kind => $pattern ) {
            if ( false === preg_match_all( $pattern, $plain, $matches ) ) {
                return false;
            }
            // A modal verb in ordinary English ("may" or sentence-starting "May") is not a month date.
            $tokens[ $kind ] = 'Date' === $kind
                ? array_values( array_filter( $matches[0], static function ( $tok ) {
                    return 'may' !== strtolower( trim( (string) $tok ) );
                } ) )
                : $matches[0];
        }
        return $tokens;
    }

    /**
     * Dispatch completion cleanly with automatic failover across other saved free keys
     * when auto_fallback is enabled in API Settings (keeps multi-chunk long articles resilient).
     */
    private static function is_non_retryable_error( $err ) {
        if ( ! is_wp_error( $err ) ) {
            return false;
        }
        $edata   = $err->get_error_data();
        $estatus = is_array( $edata ) ? (int) ( $edata['status'] ?? 0 ) : 0;
        return in_array( $estatus, array( 400, 401, 403 ), true ) || 'uask_incomplete' === $err->get_error_code();
    }

    private static function dispatch_with_fallback( $primary_provider, $direct_key, $model, $system, $prompt, $budget_sec = 25, $max_tokens = 900, $shared_deadline = 0.0 ) {
        $primary_key = self::resolve_api_key( $direct_key, $primary_provider );
        if ( false !== strpos( $primary_key, '*' ) ) {
            return new WP_Error( 'uask_masked_key', __( 'Saved API key contains "*" characters. Please complete it in Universal Kit -> AI & Detector APIs.', 'universal-adsense-kit' ) );
        }
        // Single shared wall-clock deadline across primary, fallbacks, model discovery, AND recovery retries.
        $now      = microtime( true );
        $deadline = $shared_deadline > 0.0 ? min( $shared_deadline, $now + min( 25, max( 1, (int) $budget_sec ) ) ) : ( $now + min( 25, max( 1, (int) $budget_sec ) ) );
        if ( (int) floor( $deadline - $now ) < 4 ) {
            return new WP_Error( 'uask_ai_budget', __( 'AI time budget reached (25s shared limit). Please retry this chunk.', 'universal-adsense-kit' ) );
        }
        $last_err = null;
        $saved    = function_exists( 'get_option' ) ? get_option( 'uask_api_settings', array() ) : array();
        $allow_fb = empty( $direct_key ) && ( ! isset( $saved['auto_fallback'] ) || ! empty( $saved['auto_fallback'] ) );
        $has_fb   = false;
        if ( $allow_fb ) {
            foreach ( array( 'cerebras', 'groq', 'openrouter', 'gemini' ) as $cand_fb ) {
                if ( $cand_fb !== $primary_provider ) {
                    $kfb = self::resolve_api_key( '', $cand_fb );
                    if ( '' !== $kfb && false === strpos( $kfb, '*' ) ) { $has_fb = true; break; }
                }
            }
        }
        if ( '' !== $primary_key ) {
            $rem = $has_fb ? max( 4, min( 16, (int) floor( $deadline - microtime( true ) ) ) ) : max( 4, min( 24, (int) floor( $deadline - microtime( true ) ) ) );
            $res = self::dispatch_completion( $primary_provider, $primary_key, $model, $system, $prompt, $rem, $max_tokens );
            if ( ! is_wp_error( $res ) ) {
                return $res;
            }
            $last_err = $res;
            if ( self::is_non_retryable_error( $res ) ) {
                return $res;
            }
        }

        // Fail over only when user did not pass a one-off explicit inline key override and auto_fallback is active.
        if ( $allow_fb && $has_fb ) {
            // Verified free-tier benchmark order: Cerebras (fastest) -> Groq (best full 2,400w/9-FAQ fallback) -> OpenRouter -> Gemini.
            foreach ( array( 'cerebras', 'groq', 'openrouter', 'gemini' ) as $fb_prov ) {
                if ( $fb_prov === $primary_provider ) {
                    continue;
                }
                $rem = (int) floor( $deadline - microtime( true ) );
                if ( $rem < 5 ) {
                    break;
                }
                $fb_key = self::resolve_api_key( '', $fb_prov );
                if ( '' === $fb_key || false !== strpos( $fb_key, '*' ) ) {
                    continue;
                }
                $fb_res = self::dispatch_completion( $fb_prov, $fb_key, '', $system, $prompt, min( 15, $rem ), $max_tokens );
                if ( ! is_wp_error( $fb_res ) ) {
                    return $fb_res;
                }
                $last_err = $fb_res;
                if ( self::is_non_retryable_error( $fb_res ) ) {
                    return $fb_res;
                }
            }
        }

        return $last_err ?: new WP_Error( 'uask_no_key', __( 'No working API key available. Add your free key in Universal Kit -> AI & Detector APIs.', 'universal-adsense-kit' ) );
    }

    /**
     * Parse clean non-empty lines (stripping bullet/number prefixes) from user textarea input.
     *
     * @param string $raw      Raw textarea value.
     * @param int    $min_len  Minimum cleaned length per line.
     * @return array
     */
    public static function parse_clean_lines( $raw, $min_len = 3 ) {
        $lines = preg_split( '/\r?\n+/', str_replace( array( "\r\n", "\r" ), "\n", (string) $raw ) );
        $out   = array();
        foreach ( (array) $lines as $line ) {
            $clean = trim( (string) preg_replace( '/^(?:\d+[.)](?!\d)\s*|[-*•]+\s*)/u', '', trim( (string) $line ) ) );
            if ( strlen( $clean ) >= (int) $min_len ) {
                $out[] = sanitize_text_field( $clean );
            }
        }
        return array_values( array_unique( $out ) );
    }

    /** A useful input floor, never proof that a supplied claim is true. */
    public static function owner_facts( $raw ) {
        $facts = array();
        foreach ( self::parse_clean_lines( $raw ) as $line ) {
            $lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $line, 'UTF-8' ) : strtolower( $line );
            preg_match_all( '/[\p{L}\p{N}][\p{L}\p{M}\p{N}]*/u', $lower, $words );
            $key = implode( ' ', $words[0] );
            if ( count( array_unique( $words[0] ) ) < 3 || preg_match_all( '/[\p{L}\p{N}]/u', $key ) < 10
                || ! preg_match( '/\p{L}[\p{L}\p{M}]+/u', $key )
                || preg_match( '/^(?:abc|def|ghi|test|dummy|lorem|ipsum|placeholder|sample|fact|\d+)(?: (?:abc|def|ghi|test|dummy|lorem|ipsum|placeholder|sample|fact|\d+))*$/u', $key ) ) {
                continue;
            }
            $facts[ $key ] = $line;
        }
        return array_values( $facts );
    }

    /** UTF-8 safe even without mbstring. Prefer a paragraph or word boundary. */
    public static function review_pages( $plain ) {
        $pages = array();
        $offset = 0;
        while ( $offset < strlen( $plain ) ) {
            if ( ! preg_match( '/\G.{1,4800}/us', $plain, $match, 0, $offset ) ) {
                return array();
            }
            $page = $match[0];
            if ( $offset + strlen( $page ) < strlen( $plain ) ) {
                foreach ( array( "\n", ' ' ) as $sep ) {
                    $cut = strrpos( $page, $sep );
                    if ( $cut > strlen( $page ) / 2 ) {
                        $page = substr( $page, 0, $cut + 1 );
                        break;
                    }
                }
            }
            $pages[] = $page;
            $offset += strlen( $page );
        }
        return $pages;
    }
    /**
     * Detect remaining [VERIFY: ...] or [ADD YOUR OWN: ...] editor placeholders.
     *
     * @param string $content Article HTML or plain text.
     * @return array
     */
    public static function find_editor_placeholders( $content ) {
        $text        = html_entity_decode( wp_strip_all_tags( (string) $content ), ENT_QUOTES, 'UTF-8' );
        $verify      = array();
        $add_your    = array();
        if ( preg_match_all( '/\[VERIFY\b[^\]]*\]/i', $text, $m1 ) ) {
            $verify = $m1[0];
        }
        if ( preg_match_all( '/\[ADD YOUR OWN\b[^\]]*\]/i', $text, $m2 ) ) {
            $add_your = $m2[0];
        }
        $all = array_values( array_unique( array_merge( $verify, $add_your ) ) );
        return array(
            'verify_count'       => count( $verify ),
            'add_your_own_count' => count( $add_your ),
            'total'              => count( $verify ) + count( $add_your ),
            'matches'            => array_slice( $all, 0, 20 ),
        );
    }

    /**
     * Default freshness target year for Q0 keyword checks (rolls to next year in Nov/Dec).
     *
     * @return int
     */
    public static function default_target_year() {
        $y = (int) gmdate( 'Y' );
        $m = (int) gmdate( 'n' );
        return $m >= 11 ? ( $y + 1 ) : $y;
    }

    /**
     * Parse up to $max unique secondary / People Also Search For keywords (comma, newline, semicolon, or pipe separated).
     *
     * @param string $raw Raw keyword input.
     * @param int    $max Maximum keywords retained (default 50).
     * @return array<int,string>
     */
    public static function parse_keywords_list( $raw, $max = 50 ) {
        $max   = max( 1, min( 50, (int) $max ) );
        $parts = preg_split( '/[\r\n,;|]+/', (string) $raw );
        $out   = array();
        $seen  = array();
        foreach ( (array) $parts as $p ) {
            $clean = sanitize_text_field( trim( (string) preg_replace( '/\s+/', ' ', (string) $p ) ) );
            if ( '' === $clean || strlen( $clean ) < 2 ) {
                continue;
            }
            $key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $clean, 'UTF-8' ) : strtolower( $clean );
            if ( isset( $seen[ $key ] ) ) {
                continue;
            }
            $seen[ $key ] = true;
            $out[]        = $clean;
            if ( count( $out ) >= $max ) {
                break;
            }
        }
        return $out;
    }

    /**
     * Build an accessible zero-JS Table of Contents (<nav class="uask-toc">) and add unique id="" attributes to <h2>/<h3> tags.
     *
     * @param string $html      Article body HTML.
     * @param string $lang_code Language code for localized TOC heading.
     * @return array{html:string,toc_html:string,count:int}
     */
    public static function build_toc_html( $html, $lang_code = 'en' ) {
        $html = (string) $html;
        if ( '' === trim( $html ) ) {
            return array( 'html' => $html, 'toc_html' => '', 'count' => 0 );
        }
        // Strip any pre-existing auto-generated TOC before rebuilding cleanly.
        $html = (string) preg_replace( '#<nav\b[^>]*class=["\'][^"\']*uask-toc[^"\']*["\'][^>]*>.*?</nav>\s*#is', '', $html );

        $titles = array(
            'en' => 'Table of Contents',
            'ur' => 'مضامین کی فہرست',
            'ar' => 'جدول المحتويات',
            'es' => 'Tabla de contenidos',
            'fr' => 'Table des matières',
            'de' => 'Inhaltsverzeichnis',
            'it' => 'Indice dei contenuti',
            'pt' => 'Índice',
            'tr' => 'İçindekiler',
            'id' => 'Daftar Isi',
        );
        $toc_label = $titles[ sanitize_key( (string) $lang_code ) ] ?? 'Table of Contents';

        $items = array();
        $used  = array();
        $idx   = 0;
        $updated = (string) preg_replace_callback(
            '#<(h[23])(\b[^>]*)>(.*?)</\1>#is',
            static function ( $m ) use ( &$items, &$used, &$idx ) {
                $tag   = strtolower( $m[1] );
                $attrs = $m[2];
                $inner = $m[3];
                $text  = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );
                if ( '' === $text ) {
                    return $m[0];
                }
                ++$idx;
                if ( preg_match( '/\bid=["\']([^"\']+)["\']/i', $attrs, $im ) ) {
                    $id = sanitize_key( $im[1] );
                } else {
                    $base = sanitize_title( $text );
                    if ( '' === $base ) {
                        $base = 'section-' . $idx;
                    }
                    $id = $base;
                    $n  = 2;
                    while ( isset( $used[ $id ] ) ) {
                        $id = $base . '-' . $n;
                        ++$n;
                    }
                    $attrs .= ' id="' . esc_attr( $id ) . '"';
                }
                $used[ $id ] = true;
                $items[]     = array( 'level' => 'h3' === $tag ? 3 : 2, 'id' => $id, 'text' => $text );
                return '<' . $tag . $attrs . '>' . $inner . '</' . $tag . '>';
            },
            $html
        );

        if ( count( $items ) < 2 ) {
            return array( 'html' => $updated, 'toc_html' => '', 'count' => count( $items ) );
        }

        $li_parts = array();
        foreach ( $items as $it ) {
            $cls        = 3 === $it['level'] ? ' class="uask-toc-sub"' : '';
            $li_parts[] = '<li' . $cls . '><a href="#' . esc_attr( $it['id'] ) . '">' . esc_html( $it['text'] ) . '</a></li>';
        }
        $toc_html = '<nav class="uask-toc" aria-label="' . esc_attr( $toc_label ) . '" style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:14px 18px;margin:18px 0;">'
            . '<p class="uask-toc-title" style="margin:0 0 8px;font-weight:700;">' . esc_html( $toc_label ) . '</p>'
            . '<ul style="margin:0;padding-inline-start:20px;line-height:1.65;">' . implode( '', $li_parts ) . '</ul>'
            . '</nav>';

        // Insert TOC immediately before the first <h2> (keeps direct-answer intro paragraphs on top).
        $pos = stripos( $updated, '<h2' );
        if ( false !== $pos ) {
            $final = substr( $updated, 0, $pos ) . $toc_html . "\n\n" . substr( $updated, $pos );
        } else {
            $final = $toc_html . "\n\n" . $updated;
        }
        return array( 'html' => $final, 'toc_html' => $toc_html, 'count' => count( $items ) );
    }

    /**
     * Local deterministic Master-Prompt & Q0 quality checker (zero API cost).
     *
     * @param string $html Draft HTML.
     * @param array  $opts Optional: target_year, title, secondary_keywords, expected_faq_min, expected_faq_max, max_lists.
     * @return array
     */
    public static function check_master_prompt_quality( $html, $opts = array() ) {
        $html        = (string) $html;
        $plain       = trim( html_entity_decode( wp_strip_all_tags( str_replace( array( '</h2>', '</h3>', '</h4>', '</p>', '</li>', '</tr>' ), "\n", $html ) ), ENT_QUOTES, 'UTF-8' ) );
        $title       = (string) ( $opts['title'] ?? '' );
        $sec_kws     = self::parse_keywords_list( (string) ( $opts['secondary_keywords'] ?? '' ), 50 );
        $target_year = (int) ( $opts['target_year'] ?? self::default_target_year() );
        $max_lists   = max( 1, (int) ( $opts['max_lists'] ?? 2 ) );
        $combined    = $title . "\n" . $plain;
        $lower       = function_exists( 'mb_strtolower' ) ? mb_strtolower( $combined, 'UTF-8' ) : strtolower( $combined );

        $words_arr   = '' !== $plain ? preg_split( '/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY ) : array();
        $word_count  = count( $words_arr );
        $h1_count    = (int) preg_match_all( '/<h1\b/i', $html );
        $h2_count    = (int) preg_match_all( '/<h2\b/i', $html );
        $h3_count    = (int) preg_match_all( '/<h3\b/i', $html );
        $table_count = (int) preg_match_all( '/<table\b/i', $html );
        $p_count     = (int) preg_match_all( '/<p\b/i', $html );
        $has_toc     = (bool) preg_match( '/class=["\'][^"\']*uask-toc[^"\']*["\']/i', $html );

        // Count major lists outside TOC nav.
        $no_toc      = (string) preg_replace( '#<nav\b[^>]*class=["\'][^"\']*uask-toc[^"\']*["\'][^>]*>.*?</nav>#is', '', $html );
        $list_count  = (int) preg_match_all( '/<(?:ul|ol)\b/i', $no_toc );

        // Count FAQ items inside the Frequently Asked Questions <h2> block.
        $faq_count = 0;
        if ( preg_match( '/<h2\b[^>]*>[^<]*(?:frequently asked|faq|سوالات|الأسئلة|preguntas frecuentes|questions fréquentes|häufig gestellte)[^<]*<\/h2>(.*?)(?=<h2\b|$)/is', $html, $fm ) ) {
            $faq_count = (int) preg_match_all( '/<h3\b/i', $fm[1] );
        }

        $em_dash_count = (int) preg_match_all( '/\x{2014}/u', $plain );
        $banned_phrases = array(
            'furthermore', 'moreover', "in today's fast-paced world", 'in conclusion',
            'delve', 'tapestry', 'seamless', 'unlock', 'game-changer', 'cutting-edge',
            'it is important to note', 'in the realm of', 'dive deep into',
        );
        $robotic_hits = array();
        foreach ( $banned_phrases as $bp ) {
            if ( false !== strpos( $lower, $bp ) ) {
                $robotic_hits[] = $bp;
            }
        }
        $ai_mentions = array();
        foreach ( array( 'as an ai', 'language model', 'chatgpt', 'openai', 'i am an artificial' ) as $am ) {
            if ( false !== strpos( $lower, $am ) ) {
                $ai_mentions[] = $am;
            }
        }

        $has_year_kw = $target_year >= 2020 && ( false !== strpos( $combined, (string) $target_year ) );
        $matched_kws = 0;
        foreach ( $sec_kws as $kw ) {
            $kl = function_exists( 'mb_strtolower' ) ? mb_strtolower( $kw, 'UTF-8' ) : strtolower( $kw );
            if ( '' !== $kl && false !== strpos( $lower, $kl ) ) {
                ++$matched_kws;
            }
        }

        $warnings = array();
        if ( $h1_count > 0 ) {
            $warnings[] = 'Remove <h1> inside article body (' . $h1_count . ' found).';
        }
        if ( $em_dash_count > 0 ) {
            $warnings[] = 'Remove ' . $em_dash_count . ' em dash(es) (—) per Master Prompt style rule.';
        }
        if ( ! empty( $robotic_hits ) ) {
            $warnings[] = 'Replace robotic phrases: ' . implode( ', ', $robotic_hits ) . '.';
        }
        if ( ! empty( $ai_mentions ) ) {
            $warnings[] = 'Remove AI self-references: ' . implode( ', ', $ai_mentions ) . '.';
        }
        if ( $list_count > $max_lists ) {
            $warnings[] = $list_count . ' list blocks found (recommended max ' . $max_lists . ' major lists unless how-to requires more).';
        }
        if ( $target_year >= 2020 && ! $has_year_kw ) {
            $warnings[] = 'Q0: Target year ' . $target_year . ' keyword not yet included (add only if genuinely relevant to this topic).';
        }

        return array(
            'word_count'     => $word_count,
            'h1_count'       => $h1_count,
            'h2_count'       => $h2_count,
            'h3_count'       => $h3_count,
            'paragraph_count'=> $p_count,
            'table_count'    => $table_count,
            'list_count'     => $list_count,
            'faq_count'      => $faq_count,
            'has_toc'        => $has_toc,
            'em_dash_count'  => $em_dash_count,
            'robotic_hits'   => $robotic_hits,
            'ai_mentions'    => $ai_mentions,
            'target_year'    => $target_year,
            'has_year_kw'    => $has_year_kw,
            'sec_kw_total'   => count( $sec_kws ),
            'sec_kw_matched' => $matched_kws,
            'warnings'       => $warnings,
        );
    }

    /**
     * Generate one human-editor-first article draft chunk (A-E prompts + Universal Master Prompt rules).
     *
     * Supports steps: 'intro_outline', 'section', 'faq_close', 'pre_publish_check'.
     *
     * @param array $args Step + prompt + API parameters.
     * @return array|WP_Error
     */
    public static function write_article_chunk( $args ) {
        $step       = sanitize_key( $args['step'] ?? 'intro_outline' );
        $raw_facts  = sanitize_textarea_field( (string) ( $args['owner_facts'] ?? $args['notes'] ?? '' ) );
        $facts_list = self::owner_facts( $raw_facts );
        if ( count( $facts_list ) < 3 && in_array( $step, array( 'intro_outline', 'section', 'faq_close' ), true ) ) {
            return new WP_Error(
                'uask_need_owner_facts',
                __( 'Minimum 3 distinct Owner Facts required. Use 3 different words and 10 letters or digits per line. Give actual results, measurements or local details.', 'universal-adsense-kit' )
            );
        }

        $real_questions = sanitize_textarea_field( (string) ( $args['real_questions'] ?? '' ) );
        $questions_list = self::parse_clean_lines( $real_questions, 5 );
        $auto_faqs      = ! empty( $args['auto_faqs'] );
        $faq_target     = max( 8, min( 10, absint( $args['faq_count'] ?? 9 ) ) );
        if ( 'faq_close' === $step && empty( $questions_list ) && ! $auto_faqs ) {
            return array(
                'html'    => '',
                'skipped' => true,
                'message' => __( 'No owner-supplied real questions provided — FAQ step skipped cleanly without inventing FAQs.', 'universal-adsense-kit' ),
            );
        }

        $provider = sanitize_key( $args['provider'] ?? self::get_default_provider() );
        $raw_key  = (string) ( $args['api_key'] ?? '' );
        $api_key  = self::resolve_api_key( $raw_key, $provider );
        $model    = sanitize_text_field( (string) ( $args['model'] ?? self::get_default_model() ) );
        if ( false !== strpos( $api_key, '*' ) ) {
            return new WP_Error( 'uask_masked_key', __( 'API key contains placeholder "*" characters. Please save the complete key in Universal Kit -> AI & Detector APIs.', 'universal-adsense-kit' ) );
        }

        $title       = sanitize_text_field( (string) ( $args['title'] ?? '' ) );
        $focus_kw    = sanitize_text_field( (string) ( $args['focus_keyword'] ?? '' ) );
        $sec_kw_list = self::parse_keywords_list( (string) ( $args['secondary_keywords'] ?? '' ), 50 );
        $sec_kws     = implode( ', ', $sec_kw_list );
        $target_year = absint( $args['target_year'] ?? self::default_target_year() );
        if ( $target_year < 2024 || $target_year > 2035 ) {
            $target_year = self::default_target_year();
        }
        $category  = sanitize_text_field( (string) ( $args['category'] ?? '' ) );
        $ext_urls  = sanitize_textarea_field( (string) ( $args['external_links'] ?? '' ) );
        $int_links = is_array( $args['internal_links'] ?? null ) ? $args['internal_links'] : array();
        $site_name = sanitize_text_field( (string) ( $args['site_name'] ?? get_bloginfo( 'name' ) ) );
        $domain    = sanitize_text_field( (string) ( $args['domain'] ?? wp_parse_url( home_url(), PHP_URL_HOST ) ) );
        $niche     = sanitize_text_field( (string) ( $args['niche_label'] ?? '' ) );
        $audience  = sanitize_text_field( (string) ( $args['audience'] ?? 'everyday readers' ) );
        $country   = sanitize_text_field( (string) ( $args['country'] ?? 'global readers' ) );
        $author    = sanitize_text_field( (string) ( $args['author_name'] ?? '' ) );
        $role      = sanitize_text_field( (string) ( $args['author_role'] ?? '' ) );
        $lang_c    = sanitize_key( $args['language'] ?? 'en' );
        $langs     = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        $lang_nm   = $langs[ $lang_c ]['ai_name'] ?? 'English';
        $sec_count = max( 3, min( 8, absint( $args['sections_count'] ?? 5 ) ) );

        $owner_facts_block = ! empty( $facts_list )
            ? '- ' . implode( "\n- ", $facts_list )
            : '(None provided — flag every specific price, number, date, or local rule with [VERIFY: what is needed])';

        $author_ctx = '' !== $author ? " Editor/Byline: {$author}" . ( '' !== $role ? " ({$role})" : '' ) . '.' : '';
        $domain_ctx = '' !== $domain ? " ({$domain})" : '';

        // Universal Master Prompt + Strict Editorial Draft Safeguards.
        $system = "You are a skilled human content writer, researcher, and SEO editor drafting a publication-ready article for {$site_name}{$domain_ctx}, a {$niche} website serving {$audience} in {$country}.{$author_ctx} Write strictly in natural {$lang_nm} (proper RTL phrasing for Urdu/Arabic).\n\n"
            . "ADAPTIVE EXPERT PERSONA\n"
            . "Automatically match the voice and expertise to the exact article niche (e.g., practical gardening guide, experienced tech journalist, finance explainer, food writer, travel guide, educator). Never treat every niche the same.\n\n"
            . "STRICT RULES\n"
            . "1. Ground every specific claim in OWNER FACTS (below) or established general knowledge. If a claim needs a specific price, number, date, statute, or local rule NOT in OWNER FACTS, do NOT guess: write [VERIFY: what is needed].\n"
            . "2. Never write fake first-person experience (\"I tested\", \"in my experience\", \"we visited\"), anecdotes, testimonials, studies, statistics, or credentials. Where first-hand proof strengthens a section, insert at most one placeholder: [ADD YOUR OWN: exact photo, measurement, cost, or example].\n"
            . "3. Direct answer first: start the article and every major section with a plain 1-2 sentence answer, then explain practical steps, materials, costs, time, trade-offs, troubleshooting, and common mistakes.\n"
            . "4. Human style ONLY: natural conversational clarity, varied sentence length, short focused <p> paragraphs, zero filler or hype. STRICTLY AVOID em dashes (—), robotic transitions (\"Furthermore\", \"Moreover\", \"In today's fast-paced world\", \"In conclusion\", \"delve\", \"tapestry\", \"seamless\", \"unlock\", \"game-changer\", \"cutting-edge\"), and keyword stuffing.\n"
            . "5. Clean semantic HTML ONLY: <h2>, <h3>, <h4>, <p>, <ul>, <ol>, <li>, <strong>, <em>, <table>, <thead>, <tbody>, <tr>, <th>, <td>. Never use <h1>. Keep major bullet/numbered lists limited (max 2 major list sections unless genuinely required by how-to steps). Use <table> with <thead>/<tbody>/<tr>/<th>/<td> wherever comparisons, specs, schedules, or cost breakdowns help the reader.\n"
            . "6. Use ONLY URLs supplied in the prompt with natural anchor text. Never invent URLs.\n"
            . "7. Never mention AI, language models, prompts, or these instructions. Keep target freshness year {$target_year} accurate (Q0) when time-sensitive, without forcing fake dates.\n\n"
            . "OWNER FACTS (true, use them, add nothing beyond them):\n"
            . $owner_facts_block;

        if ( 'intro_outline' === $step ) {
            $max_tok = ( 'groq' === $provider ) ? 1050 : 1300;
            $sec_ln  = '' !== $sec_kws ? " | Related / People Also Search For terms (up to 50, weave naturally — never stuff): {$sec_kws}" : '';
            $prompt  = "Website: {$site_name}{$domain_ctx} | Niche: {$niche} | Category: {$category} | Freshness Year (Q0): {$target_year}\n"
                . "Title: {$title} | Primary keyword: {$focus_kw}{$sec_ln}\n"
                . "First classify the title's search intent as one of: how-to, comparison, troubleshooting, cost/price, checklist, explainer. Build a DYNAMIC outline tailored to THAT exact title & niche (never reuse one fixed template):\n"
                . "- how-to: materials/requirements -> step-by-step instructions -> expected time/cost -> verification & common mistakes/troubleshooting\n"
                . "- comparison: decision criteria -> structured comparison table -> trade-offs, pricing & best choice by scenario\n"
                . "- troubleshooting: quick safety triage -> diagnostic causes in order -> verified fixes, alternatives & prevention\n"
                . "- cost/price: realistic ranges & cost drivers -> budget breakdown table -> hidden fees, quote checks & save-vs-spend\n"
                . "- checklist: prep & timing -> prioritized actionable checklist -> limitations & mandatory vs optional\n"
                . "- explainer: core mechanism plainly explained -> worked example or calculation -> misconceptions & practical next decision\n\n"
                . "Return ONLY these tagged blocks:\n"
                . "[[INTENT]]one of: how-to | comparison | troubleshooting | cost/price | checklist | explainer[[/INTENT]]\n"
                . "[[SEO_TITLE]]Clean search title under 60 chars matching primary keyword naturally[[/SEO_TITLE]]\n"
                . "[[EXCERPT]]Meta description strictly 135-155 chars summarizing real reader value[[/EXCERPT]]\n"
                . "[[IMAGE_ALT]]Descriptive 8-14 word Featured Image ALT text matching topic + keyword[[/IMAGE_ALT]]\n"
                . "[[INTRO_HTML]]45-65 word <p> direct answer addressing the reader's problem immediately (include primary keyword naturally), plus one 1-2 sentence <p> clarifying who this guide suits (beginner vs advanced) and what it covers (NO <h1>, NO generic openers, NO em dashes)[[/INTRO_HTML]]\n"
                . "[[OUTLINE]]Exactly {$sec_count} concrete, descriptive <h2> headings tailored to this exact topic & intent, one per line, no <h2> tags[[/OUTLINE]]\n"
                . "[[IMAGE_SLOTS]]3-5 lines formatted as: after section N | what photo/screenshot/chart | alt text[[/IMAGE_SLOTS]]\n"
                . "[[NEEDS_FROM_EDITOR]]Bullet list of exact first-hand photos, prices, dates, local rules, or test results the human editor must fill in before publishing[[/NEEDS_FROM_EDITOR]]";

            $shared_dl = microtime( true ) + 25;
            $raw = self::dispatch_with_fallback( $provider, $raw_key, $model, $system, $prompt, 25, $max_tok, $shared_dl );
            if ( is_wp_error( $raw ) ) {
                return $raw;
            }
            $clean = self::strip_thinking_and_fences( $raw );
            $intro = self::checked_html( self::extract_tag( $clean, 'INTRO_HTML' ) );
            if ( is_wp_error( $intro ) && 'uask_incomplete' === $intro->get_error_code() && (int) floor( $shared_dl - microtime( true ) ) >= 4 ) {
                // One bounded retry strictly within the shared 25s deadline (never retries 429/401).
                $raw2 = self::dispatch_with_fallback( $provider, $raw_key, $model, $system, $prompt, 25, $max_tok, $shared_dl );
                if ( ! is_wp_error( $raw2 ) ) {
                    $clean = self::strip_thinking_and_fences( $raw2 );
                    $intro = self::checked_html( self::extract_tag( $clean, 'INTRO_HTML' ) );
                }
            }
            $allowed_int = array( 'how-to', 'comparison', 'troubleshooting', 'cost/price', 'checklist', 'explainer' );
            $raw_intent  = strtolower( trim( self::extract_tag( $clean, 'INTENT' ) ) );
            $intent      = 'explainer';
            foreach ( $allowed_int as $cand ) {
                if ( false !== strpos( $raw_intent, $cand ) ) {
                    $intent = $cand;
                    break;
                }
            }
            $seo_title = self::extract_tag( $clean, 'SEO_TITLE' );
            $excerpt   = self::extract_tag( $clean, 'EXCERPT' ) ?: self::extract_tag( $clean, 'META_DESCRIPTION' );
            $img_alt   = self::extract_tag( $clean, 'IMAGE_ALT' );
            if ( is_wp_error( $intro ) ) {
                return $intro;
            }
            if ( '' === $excerpt && '' !== $intro ) {
                $excerpt = wp_trim_words( wp_strip_all_tags( $intro ), 22, '...' );
            }
            $titles    = self::parse_clean_lines( self::extract_tag( $clean, 'OUTLINE' ), 4 );
            if ( empty( $titles ) ) {
                return new WP_Error( 'uask_outline', 'Incomplete outline. Retry the introduction.' );
            }
            $image_slots = self::parse_clean_lines( self::extract_tag( $clean, 'IMAGE_SLOTS' ), 6 );
            $needs_raw   = self::extract_tag( $clean, 'NEEDS_FROM_EDITOR' );
            $needs_lines = self::parse_clean_lines( $needs_raw, 4 );

            return array(
                'intent'            => $intent,
                'seo_title'         => sanitize_text_field( $seo_title ),
                'excerpt'           => sanitize_text_field( $excerpt ),
                'image_alt'         => sanitize_text_field( $img_alt ),
                'html'              => preg_replace( '#</?h1[^>]*>#i', '', wp_kses_post( $intro ) ),
                'sections'          => array_slice( $titles, 0, $sec_count ),
                'image_slots'       => array_slice( $image_slots, 0, 5 ),
                'needs_from_editor' => ! empty( $needs_lines ) ? implode( "\n", $needs_lines ) : sanitize_textarea_field( $needs_raw ),
            );
        }

        if ( 'section' === $step ) {
            $sec_title = sanitize_text_field( (string) ( $args['section_title'] ?? 'Practical Walkthrough' ) );
            $sec_idx   = max( 1, absint( $args['section_index'] ?? 1 ) );
            $intent    = sanitize_text_field( (string) ( $args['intent'] ?? 'explainer' ) );

            $raw_outline = $args['outline'] ?? array();
            if ( is_array( $raw_outline ) ) {
                $outline_lines = array();
                foreach ( $raw_outline as $oi => $ot ) {
                    $outline_lines[] = ( $oi + 1 ) . '. ' . sanitize_text_field( (string) $ot );
                }
                $outline_text = implode( "\n", $outline_lines );
            } else {
                $outline_text = sanitize_textarea_field( (string) $raw_outline );
            }

            $raw_prev = $args['previous_summaries'] ?? array();
            if ( is_array( $raw_prev ) ) {
                $prev_clean = array();
                foreach ( $raw_prev as $ps ) {
                    $t = sanitize_text_field( (string) $ps );
                    if ( '' !== $t ) {
                        $prev_clean[] = '- ' . $t;
                    }
                }
                $prev_text = ! empty( $prev_clean ) ? implode( "\n", $prev_clean ) : '(This is the first body section after the intro)';
            } else {
                $prev_text = '' !== trim( (string) $raw_prev ) ? sanitize_textarea_field( (string) $raw_prev ) : '(This is the first body section after the intro)';
            }

            // Up to 8 internal link candidates supplied so model chooses 0-2 truly relevant ones (or 0).
            $int_block = '';
            if ( ! empty( $int_links ) ) {
                $pool      = array_slice( $int_links, 0, 8 );
                $int_lines = array();
                foreach ( $pool as $il ) {
                    if ( ! empty( $il['url'] ) && ! empty( $il['title'] ) ) {
                        $int_lines[] = '  * ' . sanitize_text_field( $il['title'] ) . ' => ' . esc_url_raw( $il['url'] );
                    }
                }
                if ( ! empty( $int_lines ) ) {
                    $int_block = "\n- Internal Links available (choose 0-2 that genuinely fit this section with natural anchor text; 0 is completely fine if none fit):\n" . implode( "\n", $int_lines );
                }
            }

            $ext_block = '';
            if ( '' !== trim( $ext_urls ) ) {
                $ext_block = "\n- Owner-supplied External Sources (use ONLY if directly relevant using <a href=\"URL\" target=\"_blank\" rel=\"noopener noreferrer\">source name</a>; never invent URLs):\n" . $ext_urls;
            }

            // Rotate a focused subset of the 50 secondary keywords per section to avoid stuffing.
            $kw_slice_note = '';
            if ( ! empty( $sec_kw_list ) ) {
                $per_sec  = max( 3, (int) ceil( count( $sec_kw_list ) / $sec_count ) );
                $offset   = ( ( $sec_idx - 1 ) * $per_sec ) % count( $sec_kw_list );
                $subset   = array_slice( $sec_kw_list, $offset, $per_sec );
                if ( ! empty( $subset ) ) {
                    $kw_slice_note = "\n- Secondary / PASF terms to weave naturally IF they fit this section (never stuff): " . implode( ', ', $subset );
                }
            }

            $max_tok = ( 'groq' === $provider ) ? 960 : 1150;
            $prompt  = "Website: {$site_name}{$domain_ctx} | Niche: {$niche} | Category: {$category} | Intent: {$intent} | Primary keyword: {$focus_kw} | Freshness Year (Q0): {$target_year}\n"
                . "Article Title: {$title}\n"
                . "Full Outline:\n{$outline_text}\n\n"
                . "Already Covered in Earlier Sections (DO NOT repeat these points):\n{$prev_text}\n\n"
                . "Now write ONLY section #{$sec_idx}: <h2>{$sec_title}</h2> (300-420 words so the complete guide lands cleanly in 1,600-2,200+ words).\n"
                . "- Start immediately with <h2>{$sec_title}</h2> followed by a direct 1-2 sentence answer <p>, then practical, concrete guidance (materials/requirements, exact steps, expected time/cost, trade-offs, limitations, common mistakes, troubleshooting, or worked calculation/example where helpful).\n"
                . "- Use short readable <p> paragraphs. Keep bullet/numbered lists limited (prefer paragraphs + <h3> sub-blocks; use a <ul>/<ol> only when genuinely listing steps or items). Use a semantic <table><thead><tbody><tr><th><td> when comparing options, specs, schedules, or costs.\n"
                . "- Insert at most ONE [ADD YOUR OWN: ...] placeholder where first-hand photo/price/result helps, and [VERIFY: ...] for unknown prices/dates/local rules.\n"
                . "- ZERO em dashes (—), ZERO robotic transitions (Furthermore, Moreover, In today's fast-paced world, delve, seamless, unlock, game-changer).{$kw_slice_note}{$int_block}{$ext_block}\n\n"
                . "Return ONLY:\n"
                . "[[SECTION_HTML]]<h2>{$sec_title}</h2>...[[/SECTION_HTML]]\n"
                . "[[SECTION_SUMMARY]]One factual line (max 25 words) summarizing this section's main takeaway so later sections do not repeat it.[[/SECTION_SUMMARY]]";

            $shared_dl = microtime( true ) + 25;
            $raw = self::dispatch_with_fallback( $provider, $raw_key, $model, $system, $prompt, 25, $max_tok, $shared_dl );
            if ( is_wp_error( $raw ) ) {
                return $raw;
            }
            $clean = self::strip_thinking_and_fences( $raw );
            $html  = self::extract_tag( $clean, 'SECTION_HTML' );
            if ( '' === $html ) {
                $html = trim( (string) preg_replace( '/\[\[SECTION_SUMMARY\]\].*?\[\[\/SECTION_SUMMARY\]\]/is', '', $clean ) );
            }
            $clean_html = self::checked_html( preg_replace( '#</?h1[^>]*>#i', '', $html ) );
            if ( is_wp_error( $clean_html ) && 'uask_incomplete' === $clean_html->get_error_code() && (int) floor( $shared_dl - microtime( true ) ) >= 4 ) {
                $raw2 = self::dispatch_with_fallback( $provider, $raw_key, $model, $system, $prompt, 25, $max_tok, $shared_dl );
                if ( ! is_wp_error( $raw2 ) ) {
                    $clean = self::strip_thinking_and_fences( $raw2 );
                    $html  = self::extract_tag( $clean, 'SECTION_HTML' );
                    if ( '' === $html ) {
                        $html = trim( (string) preg_replace( '/\[\[SECTION_SUMMARY\]\].*?\[\[\/SECTION_SUMMARY\]\]/is', '', $clean ) );
                    }
                    $clean_html = self::checked_html( preg_replace( '#</?h1[^>]*>#i', '', $html ) );
                }
            }
            if ( is_wp_error( $clean_html ) ) {
                return $clean_html;
            }
            $summary    = sanitize_text_field( self::extract_tag( $clean, 'SECTION_SUMMARY' ) );
            if ( '' === $summary ) {
                $plain_sec = trim( (string) wp_strip_all_tags( preg_replace( '/<h2\b[^>]*>.*?<\/h2>/is', '', $clean_html, 1 ) ) );
                $summary   = $sec_title . ': ' . wp_trim_words( $plain_sec, 18, '...' );
            }
            return array(
                'html'    => $clean_html,
                'summary' => $summary,
            );
        }

        if ( 'faq_close' === $step ) {
            $q_lines = array();
            foreach ( $questions_list as $qi => $qv ) {
                $q_lines[] = ( $qi + 1 ) . '. ' . $qv;
            }
            if ( $auto_faqs ) {
                $extra_needed = max( 0, $faq_target - count( $questions_list ) );
                $sec_note     = '' !== $sec_kws ? " | Related terms/PASF: {$sec_kws}" : '';
                $q_instr      = ! empty( $q_lines )
                    ? "Answer ALL owner-supplied real reader questions below FIRST, then add {$extra_needed} additional non-repetitive, genuinely useful FAQs based on real search intent for this exact topic so there are strictly {$faq_target} FAQs total (between 8 and 10).\nOwner Questions:\n" . implode( "\n", $q_lines ) . "\n"
                    : "Generate strictly {$faq_target} distinct, genuinely helpful FAQs (between 8 and 10) based on real reader concerns, search intent, troubleshooting, cost, time, and edge cases NOT already repeated verbatim from the outline.{$sec_note}\n";
                $conclusion_instr = "After the FAQs, add ONE concise <h2>Next Steps</h2> (or localized equivalent) with a single 45-65 word <p> giving a practical immediate next step (no fluff, no \"In conclusion\").";
                $max_tok          = ( 'groq' === $provider ) ? 1500 : 1900;
            } else {
                $q_instr          = "Answer ONLY the owner-supplied real questions listed below (do NOT add extra questions, and do NOT write a conclusion or \"Final Takeaway\" section).\nOwner Questions:\n" . implode( "\n", $q_lines ) . "\n";
                $conclusion_instr = '';
                $max_tok          = ( 'groq' === $provider ) ? 780 : 880;
            }

            $prompt = "Website: {$site_name}{$domain_ctx} | Niche: {$niche} | Article Title: {$title} | Primary keyword: {$focus_kw} | Freshness Year (Q0): {$target_year}\n"
                . "Write <h2>Frequently Asked Questions</h2>.\n"
                . $q_instr
                . "Format each question strictly as:\n"
                . "<h3>Exact Question?</h3>\n"
                . "<p>Direct 35-55 word plain answer opening cleanly with the core fact (write [VERIFY: what is needed] for any unknown price, date, number, or local rule; NEVER invent statistics, testimonials, or em dashes).</p>\n"
                . ( '' !== $conclusion_instr ? "\n{$conclusion_instr}\n" : '' )
                . "\nReturn ONLY:\n[[FAQ_HTML]]<h2>Frequently Asked Questions</h2>...[[/FAQ_HTML]]";

            $shared_dl = microtime( true ) + 25;
            $raw = self::dispatch_with_fallback( $provider, $raw_key, $model, $system, $prompt, 25, $max_tok, $shared_dl );
            if ( is_wp_error( $raw ) ) {
                return $raw;
            }
            $clean = self::strip_thinking_and_fences( $raw );
            $html  = self::extract_tag( $clean, 'FAQ_HTML' );
            if ( '' === $html ) {
                $html = $clean;
            }
            $html = self::checked_html( $html );
            if ( is_wp_error( $html ) && 'uask_incomplete' === $html->get_error_code() && (int) floor( $shared_dl - microtime( true ) ) >= 4 ) {
                $raw2 = self::dispatch_with_fallback( $provider, $raw_key, $model, $system, $prompt, 25, $max_tok, $shared_dl );
                if ( ! is_wp_error( $raw2 ) ) {
                    $clean = self::strip_thinking_and_fences( $raw2 );
                    $html2 = self::extract_tag( $clean, 'FAQ_HTML' );
                    $html  = self::checked_html( '' !== $html2 ? $html2 : $clean );
                }
            }
            if ( is_wp_error( $html ) ) {
                return $html;
            }
            return array(
                'html'    => preg_replace( '#</?h1[^>]*>#i', '', wp_kses_post( $html ) ),
                'skipped' => false,
            );
        }

        // 'pre_publish_check' (Prompt E) — factual + repetition + fluff + Master Prompt quality checklist.
        $draft = (string) ( $args['draft'] ?? '' );
        if ( '' === trim( wp_strip_all_tags( $draft ) ) ) {
            return new WP_Error( 'uask_empty_draft', __( 'Generate or paste draft HTML before running Pre-Publish Check.', 'universal-adsense-kit' ) );
        }
        $ph         = self::find_editor_placeholders( $draft );
        $mp_quality = self::check_master_prompt_quality( $draft, array(
            'title'              => $title,
            'secondary_keywords' => $sec_kws,
            'target_year'        => $target_year,
        ) );
        $draft_text = html_entity_decode(
            wp_strip_all_tags( str_replace( array( '</h2>', '</h3>', '</p>', '</li>', '</tr>' ), "\n", $draft ) ),
            ENT_QUOTES,
            'UTF-8'
        );
        $pages = self::review_pages( trim( $draft_text ) );
        $page  = (int) ( $args['review_page'] ?? 1 );
        $total = count( $pages );
        if ( ! isset( $pages[ $page - 1 ] ) || strlen( $owner_facts_block ) > 12000 ) {
            return new WP_Error( 'uask_review_input', 'Review incomplete. Check page number, UTF-8 draft and Owner Facts (12 KB maximum for review).' );
        }
        // Exactly one bounded provider request group per AJAX page. The browser drives continuation.
        $draft_text = $pages[ $page - 1 ];
        $local = self::find_editor_placeholders( $draft_text );

        $chk_sys = "You are a strict editorial fact-checker reviewing an article DRAFT for {$site_name} ({$niche}, language: {$lang_nm}). "
            . "Compare DRAFT strictly against OWNER FACTS. Never rewrite paragraphs — output ONLY the requested structured checklist.";
        $max_tok = ( 'groq' === $provider ) ? 800 : 1000;
        $prompt  = "OWNER FACTS (ground truth):\n{$owner_facts_block}\n\n"
            . "Inspect the DRAFT below and return CHECKLIST ONLY inside [[CHECK_REPORT]]...[[/CHECK_REPORT]]:\n"
            . "1. Review part {$page}/{$total}. Check {$local['verify_count']} [VERIFY] and {$local['add_your_own_count']} [ADD YOUR OWN] markers in this part.\n"
            . "2. Unbacked Specific Claims: list every price, number, percentage, date, study, quote, law, or local claim NOT backed by OWNER FACTS and NOT already marked [VERIFY: ...]. Write 'None found' if clean.\n"
            . "3. Repeated Points Across Sections: list any point repeated between sections. Write 'None found' if clean.\n"
            . "4. Vague Filler Sentences or Robotic Tone: quote any generic sentence or em dash / robotic phrase so editor can cut or rewrite. Write 'None found' if clean.\n\n"
            . "DRAFT:\n{$draft_text}\n\n"
            . "Return ONLY:\n[[CHECK_REPORT]]...[[/CHECK_REPORT]]";

        $raw = self::dispatch_with_fallback( $provider, $raw_key, $model, $chk_sys, $prompt, 25, $max_tok );
        if ( is_wp_error( $raw ) ) {
            return new WP_Error( 'uask_review_failed', "Incomplete review. Part {$page}/{$total} failed. " . $raw->get_error_message() );
        }
        $clean  = self::strip_thinking_and_fences( $raw );
        $report = self::extract_tag( $clean, 'CHECK_REPORT' );
        $report = sanitize_textarea_field( $report );
        if ( '' === $report ) {
            return new WP_Error( 'uask_review_failed', "Incomplete review. Part {$page}/{$total} returned no complete CHECK_REPORT." );
        }

        $full_plain = html_entity_decode(
            wp_strip_all_tags( str_replace( array( '</h2>', '</h3>', '</p>', '</li>', '</tr>' ), "\n", $draft ) ),
            ENT_QUOTES,
            'UTF-8'
        );
        $local_contradictions = self::find_numeric_contradictions( $full_plain );
        $rev_hash             = substr( hash( 'sha256', $draft ), 0, 16 );
        $final_report         = "Part {$page}/{$total} (rev:{$rev_hash})\n" . $report;
        if ( ! empty( $mp_quality['warnings'] ) && 1 === $page ) {
            $final_report .= "\nLocal Master-Prompt & Q0 Checks:\n- " . implode( "\n- ", $mp_quality['warnings'] );
        }
        if ( ! empty( $local_contradictions ) ) {
            $final_report .= "\nLocal Contradiction Check:\n- " . implode( "\n- ", $local_contradictions );
        }

        return array(
            'review_page'          => $page,
            'review_total'         => $total,
            'next_page'            => $page < $total ? $page + 1 : null,
            'revision_hash'        => $rev_hash,
            'local_contradictions' => $local_contradictions,
            'master_quality'       => $mp_quality,
            'report'               => $final_report,
            'verify_count'         => $ph['verify_count'],
            'add_your_own_count'   => $ph['add_your_own_count'],
            'placeholder_count'    => $ph['total'],
            'placeholders'         => $ph['matches'],
        );
    }
}
