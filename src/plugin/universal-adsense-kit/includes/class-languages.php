<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Officially AdSense-supported language definitions, UI translations, RTL HTML attributes,
 * and localized offline page content generators.
 */
class UASK_Languages {

    /**
     * Wire frontend language attributes and UI dictionary filters.
     */
    public static function init() {
        add_filter( 'language_attributes', array( __CLASS__, 'filter_language_attributes' ) );
        add_filter( 'uask_translate_ui', array( __CLASS__, 'translate_ui' ), 10, 2 );
    }

    /**
     * Official AdSense-supported languages curated for international multi-site portfolios.
     * Note: Standard Urdu script ('ur') is officially supported; Roman Urdu is NOT supported by AdSense.
     *
     * @return array
     */
    public static function get_supported_languages() {
        return array(
            'en' => array(
                'label'   => 'English',
                'bcp47'   => 'en-US',
                'rtl'     => false,
                'ai_name' => 'English',
            ),
            'es' => array(
                'label'   => 'Spanish (Español)',
                'bcp47'   => 'es',
                'rtl'     => false,
                'ai_name' => 'Spanish',
            ),
            'fr' => array(
                'label'   => 'French (Français)',
                'bcp47'   => 'fr',
                'rtl'     => false,
                'ai_name' => 'French',
            ),
            'it' => array(
                'label'   => 'Italian (Italiano)',
                'bcp47'   => 'it',
                'rtl'     => false,
                'ai_name' => 'Italian',
            ),
            'de' => array(
                'label'   => 'German (Deutsch)',
                'bcp47'   => 'de',
                'rtl'     => false,
                'ai_name' => 'German',
            ),
            'pt' => array(
                'label'   => 'Portuguese (Português)',
                'bcp47'   => 'pt',
                'rtl'     => false,
                'ai_name' => 'Portuguese',
            ),
            'tr' => array(
                'label'   => 'Turkish (Türkçe)',
                'bcp47'   => 'tr',
                'rtl'     => false,
                'ai_name' => 'Turkish',
            ),
            'id' => array(
                'label'   => 'Indonesian (Bahasa Indonesia)',
                'bcp47'   => 'id',
                'rtl'     => false,
                'ai_name' => 'Indonesian',
            ),
            'ar' => array(
                'label'   => 'Arabic (العربية — RTL)',
                'bcp47'   => 'ar',
                'rtl'     => true,
                'ai_name' => 'Arabic (Native Arabic script)',
            ),
            'ur' => array(
                'label'   => 'Urdu (اُردو Native Script — RTL, NOT Roman Urdu)',
                'bcp47'   => 'ur',
                'rtl'     => true,
                'ai_name' => 'Urdu written strictly in native Urdu Nastaliq/Arabic script (NEVER Roman Urdu)',
            ),
        );
    }

    /**
     * Get active site language code.
     *
     * @return string
     */
    public static function current_lang() {
        $lang = sanitize_key( (string) get_option( 'uask_site_language', 'en' ) );
        $all  = self::get_supported_languages();
        return isset( $all[ $lang ] ) ? $lang : 'en';
    }

    /**
     * Ensure <html lang="..." dir="..."> reflects selected site language.
     *
     * @param string $output Existing attributes.
     * @return string
     */
    // UASK_PUBLIC_LOCALE_BEGIN
    public static function public_tag() {
        $code = self::current_lang();
        $wp = str_replace( '_', '-', (string) get_option( 'WPLANG', '' ) );
        if ( preg_match( '/^' . $code . '-([a-z]{2})$/iD', $wp, $m ) ) {
            return $code . '-' . strtoupper( $m[1] );
        }
        return self::get_supported_languages()[ $code ]['bcp47'];
    }

    public static function filter_language_attributes( $output ) {
        $code = (string) get_option( 'uask_site_language', '' );
        $all = self::get_supported_languages();
        if ( is_admin() || ! isset( $all[ $code ] ) ) {
            return $output;
        }
        // Consume entire quoted values so a data-* or title containing lang= stays intact.
        $xml = false;
        $rest = preg_replace_callback( '~(?:^|\s+)([^\s=]+)(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s]+))?~', static function ( $m ) use ( &$xml ) {
            $key = strtolower( $m[1] );
            if ( 'xml:lang' === $key ) { $xml = true; }
            return in_array( $key, array( 'lang', 'xml:lang', 'dir' ), true ) ? '' : $m[0];
        }, $output );
        $tag = esc_attr( self::public_tag() );
        $dir = $all[ $code ]['rtl'] ? 'rtl' : 'ltr';
        return trim( $rest . ' lang="' . $tag . '"' . ( $xml ? ' xml:lang="' . $tag . '"' : '' ) . ' dir="' . $dir . '"' );
    }
    // UASK_PUBLIC_LOCALE_END

    /**
     * Complete UI string translations for Theme + Contact Form + Sitemap.
     *
     * @param string $default English fallback.
     * @param string $key     Dictionary key.
     * @return string
     */
    public static function translate_ui( $default, $key ) {
        $lang = self::current_lang();
        if ( 'en' === $lang ) {
            return $default;
        }
        $dict = self::get_ui_dictionary();
        return $dict[ $lang ][ $key ] ?? $default;
    }

    /**
     * Get translated UI dictionary row for a given language code.
     *
     * @param string $lang Language code.
     * @return array
     */
    public static function get_strings_for( $lang ) {
        $dict = self::get_ui_dictionary();
        return $dict[ $lang ] ?? $dict['en'];
    }

    /**
     * Full UI string dictionary across all 10 supported AdSense languages.
     *
     * @return array
     */
    public static function get_ui_dictionary() {
        static $dict = null;
        if ( null !== $dict ) {
            return $dict;
        }
        $dict = array(
            'en' => array(
                'home'               => 'Home',
                'about'              => 'About',
                'contact'            => 'Contact',
                'menu'               => 'Menu',
                'search'             => 'Search',
                'search_placeholder' => 'Search guides, topics, and articles...',
                'search_guides'      => 'Search Guides',
                'search_results'     => 'Search Results',
                'go'                 => 'Go',
                'latest_articles'    => 'Latest Articles',
                'keep_reading'       => 'Keep Reading',
                'in_this_guide'      => 'In this guide',
                'by'                 => 'By',
                'published'          => 'Published',
                'updated'            => 'Updated',
                'min_read'           => 'min read',
                'prev_article'       => 'Previous Article',
                'next_article'       => 'Next Article',
                'explore_topics'     => 'Explore Topics',
                'recent_articles'    => 'Recent Articles',
                'trust_legal'        => 'Trust & Legal',
                'topics'             => 'Topics',
                'all_articles'       => 'All Articles',
                'rights_reserved'    => 'All rights reserved.',
                'back_to_top'        => 'Back to top',
                'cookie_msg'         => 'We use cookies to improve site performance, analyze traffic, and support essential features.',
                'got_it'             => 'Got it',
                'advertisement'      => 'Advertisement',
                'topic_archive'      => 'Topic Archive',
                'empty_heading'      => 'Fresh articles are being prepared',
                'empty_topic'        => 'No articles published in this topic yet',
                'no_search_results'  => 'No matching articles found',
                'empty_body'         => 'Explore our published guides or return to the homepage.',
                'not_found_title'    => 'Page Not Found',
                'not_found_body'     => 'The page you requested may have moved or been updated.',
                'return_home'        => 'Return to Homepage',
                'cf_name'            => 'Your Name',
                'cf_email'           => 'Email Address',
                'cf_subject'         => 'Subject',
                'cf_message'         => 'Message',
                'cf_send'            => 'Send Message',
                'cf_sent'            => 'Thank you! Your message has been received.',
                'cf_error'           => 'Please complete all required fields with a valid email address.',
                'cf_rate'            => 'Too many submissions detected. Please wait a minute.',
                'sm_pages'           => 'Core Pages',
                'sm_cats'               => 'Topics & Categories',
                'sm_posts'              => 'Recent Articles',
                'footer_note'           => 'Independent informational guides written for clarity and practical usefulness.',
                'editorial_policy'      => 'Editorial Policy',
                'read_editorial_policy' => 'Read Editorial Policy',
                'editorial_standards'   => 'Editorial Standards',
                'how_we_research'       => 'How We Research',
                'sitemap'               => 'Sitemap',
                'skip' => 'Skip to content',
                'dark' => 'Toggle dark reading mode',
                'editor' => 'Managing Editor',
                'team' => 'Editorial Team',
                'contributor' => 'Contributor',
                'author' => 'About the author',
                'portrait' => 'Author portrait',
                'website' => 'Website',
                'related' => 'Related articles',
                'nav' => 'Primary navigation',
                'shortcuts' => 'Site shortcuts',
                'rss' => 'RSS feed',
                'latest' => 'Latest',
                'close' => 'Close menu',
                'share' => 'Share',
                'email' => 'Email',
                'tags' => 'Article tags',
                'post_nav' => 'Post navigation',
                'sidebar' => 'Sidebar',
                'crumb' => 'Breadcrumb',
                'prev' => 'Previous',
                'next' => 'Next',
                'no_posts' => 'Articles will appear here once published.',
                'no_pages' => 'No public pages yet.',
                'browse' => 'Browse topics',
                'guide' => 'Independent guides',
                'niche_education' => 'Education',
                'niche_technology' => 'Technology',
                'niche_health' => 'Health',
                'niche_finance' => 'Finance',
                'niche_business' => 'Business',
                'niche_travel' => 'Travel',
                'niche_lifestyle' => 'Lifestyle',
                'niche_gardening' => 'Gardening',
                'niche_news' => 'News',
                'niche_food' => 'Food',
                'niche_automotive' => 'Automotive',
                'niche_real-estate' => 'Real estate',
                'niche_gaming' => 'Gaming',
                'view_all'              => 'View all',
            ),
            'es' => array(
                'home'               => 'Inicio',
                'about'              => 'Sobre Nosotros',
                'contact'            => 'Contacto',
                'menu'               => 'Menú',
                'search'             => 'Buscar',
                'search_placeholder' => 'Buscar guías, temas y artículos...',
                'search_guides'      => 'Buscar Guías',
                'search_results'     => 'Resultados de Búsqueda',
                'go'                 => 'Ir',
                'latest_articles'    => 'Últimos Artículos',
                'keep_reading'       => 'Seguir Leyendo',
                'in_this_guide'      => 'En esta guía',
                'by'                 => 'Por',
                'published'          => 'Publicado',
                'updated'            => 'Actualizado',
                'min_read'           => 'min de lectura',
                'prev_article'       => 'Artículo Anterior',
                'next_article'       => 'Siguiente Artículo',
                'explore_topics'     => 'Explorar Temas',
                'recent_articles'    => 'Artículos Recientes',
                'trust_legal'        => 'Información Legal',
                'topics'             => 'Categorías',
                'all_articles'       => 'Todos los Artículos',
                'rights_reserved'    => 'Todos los derechos reservados.',
                'back_to_top'        => 'Volver arriba',
                'cookie_msg'         => 'Utilizamos cookies para mejorar el rendimiento del sitio, analizar el tráfico y habilitar funciones esenciales.',
                'got_it'             => 'Entendido',
                'advertisement'      => 'Publicidad',
                'topic_archive'      => 'Archivo de Tema',
                'empty_heading'      => 'Próximamente nuevos artículos',
                'empty_topic'        => 'Aún no hay artículos en esta categoría',
                'no_search_results'  => 'No se encontraron resultados',
                'empty_body'         => 'Explora nuestras guías publicadas o vuelve al inicio.',
                'not_found_title'    => 'Página no encontrada',
                'not_found_body'     => 'La página solicitada puede haberse movido o actualizado.',
                'return_home'        => 'Volver al Inicio',
                'cf_name'            => 'Tu Nombre',
                'cf_email'           => 'Correo Electrónico',
                'cf_subject'         => 'Asunto',
                'cf_message'         => 'Mensaje',
                'cf_send'            => 'Enviar Mensaje',
                'cf_sent'            => '¡Gracias! Tu mensaje ha sido recibido.',
                'cf_error'           => 'Completa todos los campos obligatorios con un correo válido.',
                'cf_rate'            => 'Demasiados envíos seguidos. Espera un minuto.',
                'sm_pages'           => 'Páginas Principales',
                'sm_cats'               => 'Temas y Categorías',
                'sm_posts'              => 'Artículos Recientes',
                'footer_note'           => 'Guías informativas independientes redactadas con claridad y utilidad práctica.',
                'editorial_policy'      => 'Política Editorial',
                'read_editorial_policy' => 'Leer Política Editorial',
                'editorial_standards'   => 'Estándares Editoriales',
                'how_we_research'       => 'Cómo Investigamos',
                'sitemap'               => 'Mapa del Sitio',
                'skip' => 'Ir al contenido',
                'dark' => 'Alternar modo oscuro',
                'editor' => 'Responsable de edición',
                'team' => 'Equipo editorial',
                'contributor' => 'Colaborador',
                'author' => 'Sobre el autor',
                'portrait' => 'Retrato del autor',
                'website' => 'Sitio web',
                'related' => 'Artículos relacionados',
                'nav' => 'Navegación principal',
                'shortcuts' => 'Accesos directos',
                'rss' => 'Canal RSS',
                'latest' => 'Lo último',
                'close' => 'Cerrar menú',
                'share' => 'Compartir',
                'email' => 'Correo electrónico',
                'tags' => 'Etiquetas',
                'post_nav' => 'Navegación entre artículos',
                'sidebar' => 'Barra lateral',
                'crumb' => 'Ruta de navegación',
                'prev' => 'Anterior',
                'next' => 'Siguiente',
                'no_posts' => 'Los artículos aparecerán aquí cuando se publiquen.',
                'no_pages' => 'Aún no hay páginas públicas.',
                'browse' => 'Explorar temas',
                'guide' => 'Guías independientes',
                'niche_education' => 'Educación',
                'niche_technology' => 'Tecnología',
                'niche_health' => 'Salud',
                'niche_finance' => 'Finanzas',
                'niche_business' => 'Negocios',
                'niche_travel' => 'Viajes',
                'niche_lifestyle' => 'Estilo de vida',
                'niche_gardening' => 'Jardinería',
                'niche_news' => 'Noticias',
                'niche_food' => 'Cocina',
                'niche_automotive' => 'Automóviles',
                'niche_real-estate' => 'Bienes raíces',
                'niche_gaming' => 'Videojuegos',
                'view_all'              => 'Ver todo',
            ),
            'fr' => array(
                'home'               => 'Accueil',
                'about'              => 'À propos',
                'contact'            => 'Contact',
                'menu'               => 'Menu',
                'search'             => 'Rechercher',
                'search_placeholder' => 'Rechercher des guides et articles...',
                'search_guides'      => 'Rechercher',
                'search_results'     => 'Résultats de Recherche',
                'go'                 => 'OK',
                'latest_articles'    => 'Derniers Articles',
                'keep_reading'       => 'À lire aussi',
                'in_this_guide'      => 'Dans ce guide',
                'by'                 => 'Par',
                'published'          => 'Publié le',
                'updated'            => 'Mis à jour le',
                'min_read'           => 'min de lecture',
                'prev_article'       => 'Article Précédent',
                'next_article'       => 'Article Suivant',
                'explore_topics'     => 'Thématiques',
                'recent_articles'    => 'Articles Récents',
                'trust_legal'        => 'Mentions & Confiance',
                'topics'             => 'Catégories',
                'all_articles'       => 'Tous les Articles',
                'rights_reserved'    => 'Tous droits réservés.',
                'back_to_top'        => 'Haut de page',
                'cookie_msg'         => 'Nous utilisons des cookies pour améliorer les performances du site, analyser le trafic et assurer les fonctions essentielles.',
                'got_it'             => 'Compris',
                'advertisement'      => 'Publicité',
                'topic_archive'      => 'Archives',
                'empty_heading'      => 'De nouveaux guides sont en préparation',
                'empty_topic'        => 'Aucun article publié dans cette rubrique',
                'no_search_results'  => 'Aucun article correspondant',
                'empty_body'         => 'Consultez nos guides publiés ou revenez à l’accueil.',
                'not_found_title'    => 'Page introuvable',
                'not_found_body'     => 'La page demandée a peut-être été déplacée ou mise à jour.',
                'return_home'        => 'Retour à l’accueil',
                'cf_name'            => 'Votre Nom',
                'cf_email'           => 'Adresse E-mail',
                'cf_subject'         => 'Objet',
                'cf_message'         => 'Message',
                'cf_send'            => 'Envoyer le Message',
                'cf_sent'            => 'Merci ! Votre message a bien été envoyé.',
                'cf_error'           => 'Veuillez remplir tous les champs requis avec un e-mail valide.',
                'cf_rate'            => 'Trop de tentatives. Veuillez patienter une minute.',
                'sm_pages'           => 'Pages Principales',
                'sm_cats'               => 'Catégories',
                'sm_posts'              => 'Articles Récents',
                'footer_note'           => 'Guides pratiques indépendants conçus pour apporter des réponses claires et utiles.',
                'editorial_policy'      => 'Politique Éditoriale',
                'read_editorial_policy' => 'Lire la Politique Éditoriale',
                'editorial_standards'   => 'Normes Éditoriales',
                'how_we_research'       => 'Notre Méthode',
                'sitemap'               => 'Plan du Site',
                'skip' => 'Aller au contenu',
                'dark' => 'Activer ou désactiver le mode sombre',
                'editor' => 'Responsable de la rédaction',
                'team' => 'Équipe éditoriale',
                'contributor' => 'Membre de la rédaction',
                'author' => 'À propos de l’auteur',
                'portrait' => 'Portrait de l’auteur',
                'website' => 'Site web',
                'related' => 'Articles associés',
                'nav' => 'Navigation principale',
                'shortcuts' => 'Raccourcis',
                'rss' => 'Flux RSS',
                'latest' => 'À la une',
                'close' => 'Fermer le menu',
                'share' => 'Partager',
                'email' => 'Courriel',
                'tags' => 'Étiquettes',
                'post_nav' => 'Navigation entre les articles',
                'sidebar' => 'Barre latérale',
                'crumb' => 'Fil d’Ariane',
                'prev' => 'Précédent',
                'next' => 'Suivant',
                'no_posts' => 'Les articles publiés apparaîtront ici.',
                'no_pages' => 'Aucune page publique pour le moment.',
                'browse' => 'Parcourir les thèmes',
                'guide' => 'Guides indépendants',
                'niche_education' => 'Éducation',
                'niche_technology' => 'Technologie',
                'niche_health' => 'Santé',
                'niche_finance' => 'Finances',
                'niche_business' => 'Entreprises',
                'niche_travel' => 'Voyages',
                'niche_lifestyle' => 'Art de vivre',
                'niche_gardening' => 'Jardinage',
                'niche_news' => 'Actualités',
                'niche_food' => 'Cuisine',
                'niche_automotive' => 'Automobile',
                'niche_real-estate' => 'Immobilier',
                'niche_gaming' => 'Jeux vidéo',
                'view_all'              => 'Voir tout',
            ),
            'it' => array(
                'home'               => 'Home',
                'about'              => 'Chi Siamo',
                'contact'            => 'Contatti',
                'menu'               => 'Menu',
                'search'             => 'Cerca',
                'search_placeholder' => 'Cerca guide, argomenti e articoli...',
                'search_guides'      => 'Cerca nel Sito',
                'search_results'     => 'Risultati di Ricerca',
                'go'                 => 'Vai',
                'latest_articles'    => 'Ultimi Articoli',
                'keep_reading'       => 'Continua a Leggere',
                'in_this_guide'      => 'In questa guida',
                'by'                 => 'Di',
                'published'          => 'Pubblicato il',
                'updated'            => 'Aggiornato il',
                'min_read'           => 'min di lettura',
                'prev_article'       => 'Articolo Precedente',
                'next_article'       => 'Articolo Successivo',
                'explore_topics'     => 'Esplora Argomenti',
                'recent_articles'    => 'Articoli Recenti',
                'trust_legal'        => 'Note Legali & Trasparenza',
                'topics'             => 'Categorie',
                'all_articles'       => 'Tutti gli Articoli',
                'rights_reserved'    => 'Tutti i diritti riservati.',
                'back_to_top'        => 'Torna su',
                'cookie_msg'         => 'Utilizziamo i cookie per migliorare le prestazioni del sito, analizzare il traffico e supportare le funzionalità essenziali.',
                'got_it'             => 'Ho capito',
                'advertisement'      => 'Pubblicità',
                'topic_archive'      => 'Archivio Categoria',
                'empty_heading'      => 'Nuovi articoli in preparazione',
                'empty_topic'        => 'Nessun articolo pubblicato in questa categoria',
                'no_search_results'  => 'Nessun risultato trovato',
                'empty_body'         => 'Esplora le nostre guide pubblicate o torna alla pagina iniziale.',
                'not_found_title'    => 'Pagina non trovata',
                'not_found_body'     => 'La pagina richiesta potrebbe essere stata spostata o aggiornata.',
                'return_home'        => 'Torna alla Home',
                'cf_name'            => 'Il tuo Nome',
                'cf_email'           => 'Indirizzo Email',
                'cf_subject'         => 'Oggetto',
                'cf_message'         => 'Messaggio',
                'cf_send'            => 'Invia Messaggio',
                'cf_sent'            => 'Grazie! Il tuo messaggio è stato ricevuto.',
                'cf_error'           => 'Compila tutti i campi obbligatori con un’email valida.',
                'cf_rate'            => 'Troppi invii ravvicinati. Attendi un minuto.',
                'sm_pages'           => 'Pagine Principali',
                'sm_cats'               => 'Argomenti e Categorie',
                'sm_posts'              => 'Articoli Recenti',
                'footer_note'           => 'Guide informative indipendenti scritte con chiarezza per l’uso pratico quotidiano.',
                'editorial_policy'      => 'Linea Editoriale',
                'read_editorial_policy' => 'Leggi la Linea Editoriale',
                'editorial_standards'   => 'Standard Editoriali',
                'how_we_research'       => 'Come Facciamo Ricerca',
                'sitemap'               => 'Mappa del Sito',
                'skip' => 'Vai al contenuto',
                'dark' => 'Attiva o disattiva la modalità scura',
                'editor' => 'Responsabile di redazione',
                'team' => 'Redazione',
                'contributor' => 'Collaboratore',
                'author' => 'Informazioni sull’autore',
                'portrait' => 'Ritratto dell’autore',
                'website' => 'Sito web',
                'related' => 'Articoli correlati',
                'nav' => 'Navigazione principale',
                'shortcuts' => 'Collegamenti rapidi',
                'rss' => 'Feed RSS',
                'latest' => 'Ultime novità',
                'close' => 'Chiudi menu',
                'share' => 'Condividi',
                'email' => 'Email',
                'tags' => 'Tag dell’articolo',
                'post_nav' => 'Navigazione tra gli articoli',
                'sidebar' => 'Barra laterale',
                'crumb' => 'Percorso di navigazione',
                'prev' => 'Precedente',
                'next' => 'Successivo',
                'no_posts' => 'Gli articoli appariranno qui dopo la pubblicazione.',
                'no_pages' => 'Non ci sono ancora pagine pubbliche.',
                'browse' => 'Esplora gli argomenti',
                'guide' => 'Guide indipendenti',
                'niche_education' => 'Istruzione',
                'niche_technology' => 'Tecnologia',
                'niche_health' => 'Salute',
                'niche_finance' => 'Finanza',
                'niche_business' => 'Imprese',
                'niche_travel' => 'Viaggi',
                'niche_lifestyle' => 'Stile di vita',
                'niche_gardening' => 'Giardinaggio',
                'niche_news' => 'Notizie',
                'niche_food' => 'Cucina',
                'niche_automotive' => 'Auto',
                'niche_real-estate' => 'Immobili',
                'niche_gaming' => 'Videogiochi',
                'view_all'              => 'Vedi tutto',
            ),
            'de' => array(
                'home'               => 'Startseite',
                'about'              => 'Über uns',
                'contact'            => 'Kontakt',
                'menu'               => 'Menü',
                'search'             => 'Suche',
                'search_placeholder' => 'Ratgeber und Artikel durchsuchen...',
                'search_guides'      => 'Suche',
                'search_results'     => 'Suchergebnisse',
                'go'                 => 'Los',
                'latest_articles'    => 'Neueste Artikel',
                'keep_reading'       => 'Weiterlesen',
                'in_this_guide'      => 'Inhalt dieses Ratgebers',
                'by'                 => 'Von',
                'published'          => 'Veröffentlicht',
                'updated'            => 'Aktualisiert',
                'min_read'           => 'Min. Lesezeit',
                'prev_article'       => 'Vorheriger Artikel',
                'next_article'       => 'Nächster Artikel',
                'explore_topics'     => 'Themen',
                'recent_articles'    => 'Aktuelle Artikel',
                'trust_legal'        => 'Rechtliches & Transparenz',
                'topics'             => 'Kategorien',
                'all_articles'       => 'Alle Artikel',
                'rights_reserved'    => 'Alle Rechte vorbehalten.',
                'back_to_top'        => 'Nach oben',
                'cookie_msg'         => 'Wir verwenden Cookies, um die Website-Leistung zu verbessern und den Datenverkehr zu analysieren.',
                'got_it'             => 'Verstanden',
                'advertisement'      => 'Anzeige',
                'topic_archive'      => 'Themenarchiv',
                'empty_heading'      => 'Neue Beiträge sind in Vorbereitung',
                'empty_topic'        => 'Noch keine Artikel in dieser Kategorie',
                'no_search_results'  => 'Keine passenden Artikel gefunden',
                'empty_body'         => 'Entdecken Sie unsere veröffentlichten Artikel oder kehren Sie zur Startseite zurück.',
                'not_found_title'    => 'Seite nicht gefunden',
                'not_found_body'     => 'Die angeforderte Seite wurde möglicherweise verschoben oder aktualisiert.',
                'return_home'        => 'Zur Startseite',
                'cf_name'            => 'Ihr Name',
                'cf_email'           => 'E-Mail-Adresse',
                'cf_subject'         => 'Betreff',
                'cf_message'         => 'Nachricht',
                'cf_send'            => 'Nachricht senden',
                'cf_sent'            => 'Vielen Dank! Ihre Nachricht ist eingegangen.',
                'cf_error'           => 'Bitte füllen Sie alle Pflichtfelder mit einer gültigen E-Mail-Adresse aus.',
                'cf_rate'            => 'Zu viele Anfragen. Bitte warten Sie eine Minute.',
                'sm_pages'           => 'Wichtige Seiten',
                'sm_cats'               => 'Themen & Kategorien',
                'sm_posts'              => 'Aktuelle Artikel',
                'footer_note'           => 'Unabhängige Ratgeber mit klaren Anleitungen und praxisnahen Hinweisen.',
                'editorial_policy'      => 'Redaktionsrichtlinien',
                'read_editorial_policy' => 'Redaktionsrichtlinien lesen',
                'editorial_standards'   => 'Redaktionelle Standards',
                'how_we_research'       => 'Wie wir recherchieren',
                'sitemap'               => 'Seitenverzeichnis',
                'skip' => 'Zum Inhalt',
                'dark' => 'Dunkelmodus umschalten',
                'editor' => 'Redaktionsleitung',
                'team' => 'Redaktion',
                'contributor' => 'Redaktionsmitglied',
                'author' => 'Über den Autor',
                'portrait' => 'Autorenporträt',
                'website' => 'Webseite',
                'related' => 'Ähnliche Artikel',
                'nav' => 'Hauptnavigation',
                'shortcuts' => 'Direktlinks',
                'rss' => 'RSS-Feed',
                'latest' => 'Aktuell',
                'close' => 'Menü schließen',
                'share' => 'Teilen',
                'email' => 'E-Mail',
                'tags' => 'Schlagwörter',
                'post_nav' => 'Artikelnavigation',
                'sidebar' => 'Seitenleiste',
                'crumb' => 'Navigationspfad',
                'prev' => 'Zurück',
                'next' => 'Weiter',
                'no_posts' => 'Veröffentlichte Artikel erscheinen hier.',
                'no_pages' => 'Noch keine öffentlichen Seiten.',
                'browse' => 'Themen durchsuchen',
                'guide' => 'Unabhängige Ratgeber',
                'niche_education' => 'Bildung',
                'niche_technology' => 'Technik',
                'niche_health' => 'Gesundheit',
                'niche_finance' => 'Finanzen',
                'niche_business' => 'Unternehmen',
                'niche_travel' => 'Reisen',
                'niche_lifestyle' => 'Alltag',
                'niche_gardening' => 'Gartenbau',
                'niche_news' => 'Nachrichten',
                'niche_food' => 'Kochen',
                'niche_automotive' => 'Autos',
                'niche_real-estate' => 'Immobilien',
                'niche_gaming' => 'Videospiele',
                'view_all'              => 'Alle ansehen',
            ),
            'pt' => array(
                'home'               => 'Início',
                'about'              => 'Sobre Nós',
                'contact'            => 'Contato',
                'menu'               => 'Menu',
                'search'             => 'Buscar',
                'search_placeholder' => 'Pesquisar guias e artigos...',
                'search_guides'      => 'Pesquisar',
                'search_results'     => 'Resultados da Pesquisa',
                'go'                 => 'Ir',
                'latest_articles'    => 'Artigos Recentes',
                'keep_reading'       => 'Continue Lendo',
                'in_this_guide'      => 'Neste guia',
                'by'                 => 'Por',
                'published'          => 'Publicado em',
                'updated'            => 'Atualizado em',
                'min_read'           => 'min de leitura',
                'prev_article'       => 'Artigo Anterior',
                'next_article'       => 'Próximo Artigo',
                'explore_topics'     => 'Explorar Tópicos',
                'recent_articles'    => 'Artigos Recentes',
                'trust_legal'        => 'Legal e Transparência',
                'topics'             => 'Categorias',
                'all_articles'       => 'Todos os Artigos',
                'rights_reserved'    => 'Todos os direitos reservados.',
                'back_to_top'        => 'Voltar ao topo',
                'cookie_msg'         => 'Usamos cookies para melhorar o desempenho do site, analisar o tráfego e suportar recursos essenciais.',
                'got_it'             => 'Entendi',
                'advertisement'      => 'Publicidade',
                'topic_archive'      => 'Arquivo de Tópico',
                'empty_heading'      => 'Novos guias em preparação',
                'empty_topic'        => 'Ainda não há artigos nesta categoria',
                'no_search_results'  => 'Nenhum artigo encontrado',
                'empty_body'         => 'Explore nossos guias publicados ou volte à página inicial.',
                'not_found_title'    => 'Página não encontrada',
                'not_found_body'     => 'A página solicitada pode ter sido movida ou atualizada.',
                'return_home'        => 'Voltar ao Início',
                'cf_name'            => 'Seu Nome',
                'cf_email'           => 'Endereço de E-mail',
                'cf_subject'         => 'Assunto',
                'cf_message'         => 'Mensagem',
                'cf_send'            => 'Enviar Mensagem',
                'cf_sent'            => 'Obrigado! Sua mensagem foi recebida.',
                'cf_error'           => 'Preencha todos os campos obrigatórios com um e-mail válido.',
                'cf_rate'            => 'Muitos envios seguidos. Aguarde um minuto.',
                'sm_pages'           => 'Páginas Principais',
                'sm_cats'               => 'Categorias',
                'sm_posts'              => 'Artigos Recentes',
                'footer_note'           => 'Guias informativos independentes elaborados com clareza e foco prático.',
                'editorial_policy'      => 'Política Editorial',
                'read_editorial_policy' => 'Ler Política Editorial',
                'editorial_standards'   => 'Padrões Editoriais',
                'how_we_research'       => 'Como Pesquisamos',
                'sitemap'               => 'Mapa do Site',
                'skip' => 'Ir para o conteúdo',
                'dark' => 'Alternar modo escuro',
                'editor' => 'Editor responsável',
                'team' => 'Equipe editorial',
                'contributor' => 'Colaborador',
                'author' => 'Sobre o autor',
                'portrait' => 'Retrato do autor',
                'website' => 'Site',
                'related' => 'Artigos relacionados',
                'nav' => 'Navegação principal',
                'shortcuts' => 'Atalhos',
                'rss' => 'Feed RSS',
                'latest' => 'Novidades',
                'close' => 'Fechar menu',
                'share' => 'Compartilhar',
                'email' => 'E-mail',
                'tags' => 'Etiquetas do artigo',
                'post_nav' => 'Navegação entre artigos',
                'sidebar' => 'Barra lateral',
                'crumb' => 'Caminho de navegação',
                'prev' => 'Anterior',
                'next' => 'Próximo',
                'no_posts' => 'Os artigos aparecerão aqui depois de publicados.',
                'no_pages' => 'Ainda não há páginas públicas.',
                'browse' => 'Explorar assuntos',
                'guide' => 'Guias independentes',
                'niche_education' => 'Educação',
                'niche_technology' => 'Tecnologia',
                'niche_health' => 'Saúde',
                'niche_finance' => 'Finanças',
                'niche_business' => 'Negócios',
                'niche_travel' => 'Viagens',
                'niche_lifestyle' => 'Estilo de vida',
                'niche_gardening' => 'Jardinagem',
                'niche_news' => 'Notícias',
                'niche_food' => 'Culinária',
                'niche_automotive' => 'Automóveis',
                'niche_real-estate' => 'Imóveis',
                'niche_gaming' => 'Jogos',
                'view_all'              => 'Ver tudo',
            ),
            'tr' => array(
                'home'               => 'Ana Sayfa',
                'about'              => 'Hakkımızda',
                'contact'            => 'İletişim',
                'menu'               => 'Menü',
                'search'             => 'Ara',
                'search_placeholder' => 'Rehber ve makalelerde ara...',
                'search_guides'      => 'Site İçi Arama',
                'search_results'     => 'Arama Sonuçları',
                'go'                 => 'Ara',
                'latest_articles'    => 'Son Makaleler',
                'keep_reading'       => 'Okumaya Devam Et',
                'in_this_guide'      => 'Bu rehberde',
                'by'                 => 'Yazar:',
                'published'          => 'Yayın:',
                'updated'            => 'Güncelleme:',
                'min_read'           => 'dk okuma',
                'prev_article'       => 'Önceki Makale',
                'next_article'       => 'Sonraki Makale',
                'explore_topics'     => 'Konular',
                'recent_articles'    => 'Son Yazılar',
                'trust_legal'        => 'Kurumsal & Yasal',
                'topics'             => 'Kategoriler',
                'all_articles'       => 'Tüm Makaleler',
                'rights_reserved'    => 'Tüm hakları saklıdır.',
                'back_to_top'        => 'Yukarı çık',
                'cookie_msg'         => 'Site performansını iyileştirmek ve trafiği analiz etmek için çerezler kullanıyoruz.',
                'got_it'             => 'Anladım',
                'advertisement'      => 'Reklam',
                'topic_archive'      => 'Konu Arşivi',
                'empty_heading'      => 'Yeni makaleler hazırlanıyor',
                'empty_topic'        => 'Bu kategoride henüz makale yok',
                'no_search_results'  => 'Eşleşen sonuç bulunamadı',
                'empty_body'         => 'Yayınlanmış rehberlere göz atın veya ana sayfaya dönün.',
                'not_found_title'    => 'Sayfa Bulunamadı',
                'not_found_body'     => 'Aradığınız sayfa taşınmış veya güncellenmiş olabilir.',
                'return_home'        => 'Ana Sayfaya Dön',
                'cf_name'            => 'Adınız',
                'cf_email'           => 'E-posta Adresiniz',
                'cf_subject'         => 'Konu',
                'cf_message'         => 'Mesajınız',
                'cf_send'            => 'Mesaj Gönder',
                'cf_sent'            => 'Teşekkürler! Mesajınız alındı.',
                'cf_error'           => 'Lütfen geçerli bir e-posta ve tüm zorunlu alanları doldurun.',
                'cf_rate'            => 'Çok fazla gönderim. Lütfen bir dakika bekleyin.',
                'sm_pages'           => 'Temel Sayfalar',
                'sm_cats'               => 'Konular ve Kategoriler',
                'sm_posts'              => 'Son Makaleler',
                'footer_note'           => 'Okuyucular için açık, anlaşılır ve pratik bilgiler sunan bağımsız yayın.',
                'editorial_policy'      => 'Yayın Politikası',
                'read_editorial_policy' => 'Yayın Politikasını Oku',
                'editorial_standards'   => 'Yayın İlkeleri',
                'how_we_research'       => 'Nasıl Araştırıyoruz',
                'sitemap'               => 'Site Haritası',
                'skip' => 'İçeriğe geç',
                'dark' => 'Karanlık modu aç veya kapat',
                'editor' => 'Sorumlu editör',
                'team' => 'Yayın ekibi',
                'contributor' => 'Yazar',
                'author' => 'Yazar hakkında',
                'portrait' => 'Yazar fotoğrafı',
                'website' => 'İnternet sitesi',
                'related' => 'İlgili yazılar',
                'nav' => 'Ana menü',
                'shortcuts' => 'Kısayollar',
                'rss' => 'RSS akışı',
                'latest' => 'Son eklenenler',
                'close' => 'Menüyü kapat',
                'share' => 'Paylaş',
                'email' => 'E-posta',
                'tags' => 'Yazı etiketleri',
                'post_nav' => 'Yazılar arasında gezinme',
                'sidebar' => 'Kenar çubuğu',
                'crumb' => 'Gezinti yolu',
                'prev' => 'Önceki',
                'next' => 'Sonraki',
                'no_posts' => 'Yayımlanan yazılar burada görünecek.',
                'no_pages' => 'Henüz herkese açık sayfa yok.',
                'browse' => 'Konulara göz at',
                'guide' => 'Bağımsız rehberler',
                'niche_education' => 'Eğitim',
                'niche_technology' => 'Teknoloji',
                'niche_health' => 'Sağlık',
                'niche_finance' => 'Finans',
                'niche_business' => 'İş dünyası',
                'niche_travel' => 'Seyahat',
                'niche_lifestyle' => 'Yaşam tarzı',
                'niche_gardening' => 'Bahçecilik',
                'niche_news' => 'Haberler',
                'niche_food' => 'Yemek',
                'niche_automotive' => 'Otomotiv',
                'niche_real-estate' => 'Emlak',
                'niche_gaming' => 'Oyun',
                'view_all'              => 'Tümünü gör',
            ),
            'id' => array(
                'home'               => 'Beranda',
                'about'              => 'Tentang Kami',
                'contact'            => 'Kontak',
                'menu'               => 'Menu',
                'search'             => 'Cari',
                'search_placeholder' => 'Cari panduan dan artikel...',
                'search_guides'      => 'Cari Panduan',
                'search_results'     => 'Hasil Pencarian',
                'go'                 => 'Cari',
                'latest_articles'    => 'Artikel Terbaru',
                'keep_reading'       => 'Baca Juga',
                'in_this_guide'      => 'Daftar Isi',
                'by'                 => 'Oleh',
                'published'          => 'Diterbitkan',
                'updated'            => 'Diperbarui',
                'min_read'           => 'menit baca',
                'prev_article'       => 'Artikel Sebelumnya',
                'next_article'       => 'Artikel Berikutnya',
                'explore_topics'     => 'Jelajahi Topik',
                'recent_articles'    => 'Artikel Terbaru',
                'trust_legal'        => 'Halaman Legal & Info',
                'topics'             => 'Kategori',
                'all_articles'       => 'Semua Artikel',
                'rights_reserved'    => 'Hak cipta dilindungi.',
                'back_to_top'        => 'Kembali ke atas',
                'cookie_msg'         => 'Kami menggunakan cookie untuk meningkatkan performa situs, menganalisis trafik, dan mendukung fitur penting.',
                'got_it'             => 'Mengerti',
                'advertisement'      => 'Iklan',
                'topic_archive'      => 'Arsip Topik',
                'empty_heading'      => 'Artikel baru sedang disiapkan',
                'empty_topic'        => 'Belum ada artikel di kategori ini',
                'no_search_results'  => 'Tidak ada hasil yang cocok',
                'empty_body'         => 'Jelajahi panduan yang tersedia atau kembali ke beranda.',
                'not_found_title'    => 'Halaman Tidak Ditemukan',
                'not_found_body'     => 'Halaman yang Anda cari mungkin telah dipindahkan atau diperbarui.',
                'return_home'        => 'Kembali ke Beranda',
                'cf_name'            => 'Nama Anda',
                'cf_email'           => 'Alamat Email',
                'cf_subject'         => 'Subjek',
                'cf_message'         => 'Pesan',
                'cf_send'            => 'Kirim Pesan',
                'cf_sent'            => 'Terima kasih! Pesan Anda telah diterima.',
                'cf_error'           => 'Harap lengkapi semua kolom wajib dengan email yang valid.',
                'cf_rate'            => 'Terlalu banyak pengiriman. Tunggu satu menit.',
                'sm_pages'           => 'Halaman Utama',
                'sm_cats'               => 'Topik & Kategori',
                'sm_posts'              => 'Artikel Terbaru',
                'footer_note'           => 'Panduan informatif independen yang ditulis secara jelas dan praktis.',
                'editorial_policy'      => 'Kebijakan Editorial',
                'read_editorial_policy' => 'Baca Kebijakan Editorial',
                'editorial_standards'   => 'Standar Editorial',
                'how_we_research'       => 'Cara Kami Riset',
                'sitemap'               => 'Peta Situs',
                'skip' => 'Lewati ke konten',
                'dark' => 'Alihkan mode gelap',
                'editor' => 'Redaktur pelaksana',
                'team' => 'Tim redaksi',
                'contributor' => 'Kontributor',
                'author' => 'Tentang penulis',
                'portrait' => 'Foto penulis',
                'website' => 'Situs web',
                'related' => 'Artikel terkait',
                'nav' => 'Navigasi utama',
                'shortcuts' => 'Pintasan',
                'rss' => 'Umpan RSS',
                'latest' => 'Terbaru',
                'close' => 'Tutup menu',
                'share' => 'Bagikan',
                'email' => 'Surel',
                'tags' => 'Tag artikel',
                'post_nav' => 'Navigasi artikel',
                'sidebar' => 'Bilah samping',
                'crumb' => 'Jejak navigasi',
                'prev' => 'Sebelumnya',
                'next' => 'Berikutnya',
                'no_posts' => 'Artikel akan muncul di sini setelah diterbitkan.',
                'no_pages' => 'Belum ada halaman publik.',
                'browse' => 'Jelajahi topik',
                'guide' => 'Panduan independen',
                'niche_education' => 'Pendidikan',
                'niche_technology' => 'Teknologi',
                'niche_health' => 'Kesehatan',
                'niche_finance' => 'Keuangan',
                'niche_business' => 'Bisnis',
                'niche_travel' => 'Perjalanan',
                'niche_lifestyle' => 'Gaya hidup',
                'niche_gardening' => 'Berkebun',
                'niche_news' => 'Berita',
                'niche_food' => 'Kuliner',
                'niche_automotive' => 'Otomotif',
                'niche_real-estate' => 'Properti',
                'niche_gaming' => 'Gim',
                'view_all'              => 'Lihat semua',
            ),
            'ar' => array(
                'home'               => 'الرئيسية',
                'about'              => 'من نحن',
                'contact'            => 'اتصل بنا',
                'menu'               => 'القائمة',
                'search'             => 'بحث',
                'search_placeholder' => 'ابحث في الأدلة والمقالات...',
                'search_guides'      => 'البحث في الموقع',
                'search_results'     => 'نتائج البحث',
                'go'                 => 'بحث',
                'latest_articles'    => 'أحدث المقالات',
                'keep_reading'       => 'اقرأ أيضاً',
                'in_this_guide'      => 'محتويات الدليل',
                'by'                 => 'بقلم',
                'published'          => 'نُشر في',
                'updated'            => 'تحديث',
                'min_read'           => 'دقائق قراءة',
                'prev_article'       => 'المقال السابق',
                'next_article'       => 'المقال التالي',
                'explore_topics'     => 'الأقسام',
                'recent_articles'    => 'مقالات حديثة',
                'trust_legal'        => 'السياسات والثقة',
                'topics'             => 'التصنيفات',
                'all_articles'       => 'جميع المقالات',
                'rights_reserved'    => 'جميع الحقوق محفوظة.',
                'back_to_top'        => 'العودة للأعلى',
                'cookie_msg'         => 'نستخدم ملفات تعريف الارتباط لتحسين أداء الموقع وتحليل الزيارات.',
                'got_it'             => 'حسناً',
                'advertisement'      => 'إعلان',
                'topic_archive'      => 'أرشيف القسم',
                'empty_heading'      => 'يتم إعداد مقالات جديدة حالياً',
                'empty_topic'        => 'لا توجد مقالات منشورة في هذا القسم بعد',
                'no_search_results'  => 'لم يتم العثور على نتائج مطابقة',
                'empty_body'         => 'تصفح المقالات المنشورة أو عد إلى الصفحة الرئيسية.',
                'not_found_title'    => 'الصفحة غير موجودة',
                'not_found_body'     => 'ربما تم نقل الصفحة المطلوبة أو تحديثها.',
                'return_home'        => 'العودة إلى الرئيسية',
                'cf_name'            => 'الاسم',
                'cf_email'           => 'البريد الإلكتروني',
                'cf_subject'         => 'الموضوع',
                'cf_message'         => 'الرسالة',
                'cf_send'            => 'إرسال الرسالة',
                'cf_sent'            => 'شكراً لك! تم استلام رسالتك بنجاح.',
                'cf_error'           => 'يرجى تعبئة جميع الحقول المطلوبة ببريد إلكتروني صحيح.',
                'cf_rate'            => 'تم إرسال عدة رسائل مؤخراً. انتظر دقيقة.',
                'sm_pages'           => 'الصفحات الأساسية',
                'sm_cats'               => 'الأقسام والتصنيفات',
                'sm_posts'              => 'أحدث المقالات',
                'footer_note'           => 'أدلة معرفية مستقلة مكتوبة بوضوح وفائدة عملية للقراء.',
                'editorial_policy'      => 'السياسة التحريرية',
                'read_editorial_policy' => 'اقرأ السياسة التحريرية',
                'editorial_standards'   => 'المعايير التحريرية',
                'how_we_research'       => 'منهجية البحث',
                'sitemap'               => 'خريطة الموقع',
                'skip' => 'انتقل إلى المحتوى',
                'dark' => 'تبديل الوضع الداكن',
                'editor' => 'مدير التحرير',
                'team' => 'فريق التحرير',
                'contributor' => 'مساهم',
                'author' => 'عن الكاتب',
                'portrait' => 'صورة الكاتب',
                'website' => 'الموقع الإلكتروني',
                'related' => 'مقالات ذات صلة',
                'nav' => 'التنقل الرئيسي',
                'shortcuts' => 'اختصارات الموقع',
                'rss' => 'خلاصة RSS',
                'latest' => 'الأحدث',
                'close' => 'إغلاق القائمة',
                'share' => 'مشاركة',
                'email' => 'البريد الإلكتروني',
                'tags' => 'وسوم المقال',
                'post_nav' => 'التنقل بين المقالات',
                'sidebar' => 'الشريط الجانبي',
                'crumb' => 'مسار التنقل',
                'prev' => 'السابق',
                'next' => 'التالي',
                'no_posts' => 'ستظهر المقالات هنا بعد نشرها.',
                'no_pages' => 'لا توجد صفحات عامة بعد.',
                'browse' => 'تصفح المواضيع',
                'guide' => 'أدلة مستقلة',
                'niche_education' => 'التعليم',
                'niche_technology' => 'التكنولوجيا',
                'niche_health' => 'الصحة',
                'niche_finance' => 'المال',
                'niche_business' => 'الأعمال',
                'niche_travel' => 'السفر',
                'niche_lifestyle' => 'نمط الحياة',
                'niche_gardening' => 'البستنة',
                'niche_news' => 'الأخبار',
                'niche_food' => 'الطبخ',
                'niche_automotive' => 'السيارات',
                'niche_real-estate' => 'العقارات',
                'niche_gaming' => 'ألعاب الفيديو',
                'view_all'              => 'عرض الكل',
            ),
            'ur' => array(
                'home'               => 'ہوم',
                'about'              => 'ہمارے بارے میں',
                'contact'            => 'رابطہ کریں',
                'menu'               => 'مینو',
                'search'             => 'تلاش کریں',
                'search_placeholder' => 'مضامین اور رہنما تحریریں تلاش کریں...',
                'search_guides'      => 'تلاش',
                'search_results'     => 'تلاش کے نتائج',
                'go'                 => 'تلاش',
                'latest_articles'    => 'تازہ ترین مضامین',
                'keep_reading'       => 'مزید پڑھیں',
                'in_this_guide'      => 'اس مضمون میں شامل عنوانات',
                'by'                 => 'تحریر:',
                'published'          => 'اشاعت:',
                'updated'            => 'تجدید:',
                'min_read'           => 'منٹ مطالعہ',
                'prev_article'       => 'پچھلا مضمون',
                'next_article'       => 'اگلا مضمون',
                'explore_topics'     => 'موضوعات',
                'recent_articles'    => 'حالیہ مضامین',
                'trust_legal'        => 'اہم صفحات و پالیسیاں',
                'topics'             => 'زمرہ جات',
                'all_articles'       => 'تمام مضامین',
                'rights_reserved'    => 'جملہ حقوق محفوظ ہیں۔',
                'back_to_top'        => 'اوپر جائیں',
                'cookie_msg'         => 'ہم ویب سائٹ کی کارکردگی بہتر بنانے اور ٹریفک کے تجزیے کے لیے کوکیز استعمال کرتے ہیں۔',
                'got_it'             => 'سمجھ گیا',
                'advertisement'      => 'اشتہار',
                'topic_archive'      => 'زمرہ آرکائیو',
                'empty_heading'      => 'نئے مضامین تیار کیے جا رہے ہیں',
                'empty_topic'        => 'اس زمرے میں ابھی کوئی مضمون شائع نہیں ہوا',
                'no_search_results'  => 'کوئی متعلقہ مضمون نہیں ملا',
                'empty_body'         => 'شائع شدہ مضامین دیکھیں یا ہوم پیج پر واپس جائیں۔',
                'not_found_title'    => 'صفحہ دستیاب نہیں',
                'not_found_body'     => 'ممکن ہے یہ صفحہ منتقل یا اپ ڈیٹ کر دیا گیا ہو۔',
                'return_home'        => 'ہوم پیج پر جائیں',
                'cf_name'            => 'آپ کا نام',
                'cf_email'           => 'ای میل ایڈریس',
                'cf_subject'         => 'موضوع',
                'cf_message'         => 'پیغام',
                'cf_send'            => 'پیغام بھیجیں',
                'cf_sent'            => 'شکریہ! آپ کا پیغام موصول ہو گیا ہے۔',
                'cf_error'           => 'براہ کرم تمام ضروری خانے درست ای میل کے ساتھ پُر کریں۔',
                'cf_rate'            => 'زیادہ پیغامات موصول ہوئے ہیں۔ ایک منٹ انتظار کریں۔',
                'sm_pages'           => 'بنیادی صفحات',
                'sm_cats'               => 'موضوعات اور زمرہ جات',
                'sm_posts'              => 'حالیہ مضامین',
                'footer_note'           => 'قارئین کے لیے واضح، سادہ اور عملی رہنمائی پر مبنی آزاد معلوماتی ویب سائٹ۔',
                'editorial_policy'      => 'ادارتی پالیسی',
                'read_editorial_policy' => 'ادارتی پالیسی پڑھیں',
                'editorial_standards'   => 'ادارتی معیار',
                'how_we_research'       => 'ہمارا طریقہ تحقیق',
                'sitemap'               => 'سائٹ میپ',
                'skip' => 'مواد پر جائیں',
                'dark' => 'گہرا رنگ فعال یا غیر فعال کریں',
                'editor' => 'مدیرِ اعلیٰ',
                'team' => 'ادارتی ٹیم',
                'contributor' => 'معاون لکھاری',
                'author' => 'مصنف کا تعارف',
                'portrait' => 'مصنف کی تصویر',
                'website' => 'ویب سائٹ',
                'related' => 'متعلقہ مضامین',
                'nav' => 'مرکزی مینو',
                'shortcuts' => 'فوری روابط',
                'rss' => 'آر ایس ایس فیڈ',
                'latest' => 'تازہ ترین',
                'close' => 'مینو بند کریں',
                'share' => 'شیئر کریں',
                'email' => 'ای میل',
                'tags' => 'مضمون کے ٹیگ',
                'post_nav' => 'مضامین کے درمیان جائیں',
                'sidebar' => 'ضمنی پٹی',
                'crumb' => 'صفحے کا راستہ',
                'prev' => 'پچھلا',
                'next' => 'اگلا',
                'no_posts' => 'مضامین شائع ہونے کے بعد یہاں نظر آئیں گے۔',
                'no_pages' => 'ابھی کوئی عوامی صفحہ نہیں ہے۔',
                'browse' => 'موضوعات دیکھیں',
                'guide' => 'آزاد رہنما مضامین',
                'niche_education' => 'تعلیم',
                'niche_technology' => 'ٹیکنالوجی',
                'niche_health' => 'صحت',
                'niche_finance' => 'مالیات',
                'niche_business' => 'کاروبار',
                'niche_travel' => 'سفر',
                'niche_lifestyle' => 'طرز زندگی',
                'niche_gardening' => 'باغبانی',
                'niche_news' => 'خبریں',
                'niche_food' => 'کھانا پکانا',
                'niche_automotive' => 'گاڑیاں',
                'niche_real-estate' => 'جائیداد',
                'niche_gaming' => 'ویڈیو گیمز',
                'view_all'              => 'سب دیکھیں',
            ),
        );
        return $dict;
    }

    /**
     * Localized standard titles for the 8 core pages (keeping clean ASCII URL slugs).
     *
     * @param string $lang Language code.
     * @return array
     */
    public static function get_page_titles( $lang ) {
        $map = array(
            'en' => array( 'about-us' => 'About Us', 'contact-us' => 'Contact Us', 'editorial-policy' => 'Editorial Policy', 'privacy-policy' => 'Privacy Policy', 'terms-and-conditions' => 'Terms and Conditions', 'cookie-policy' => 'Cookie Policy', 'disclaimer' => 'Disclaimer', 'html-sitemap' => 'Sitemap' ),
            'es' => array( 'about-us' => 'Sobre Nosotros', 'contact-us' => 'Contacto', 'editorial-policy' => 'Política Editorial', 'privacy-policy' => 'Política de Privacidad', 'terms-and-conditions' => 'Términos y Condiciones', 'cookie-policy' => 'Política de Cookies', 'disclaimer' => 'Aviso Legal', 'html-sitemap' => 'Mapa del Sitio' ),
            'fr' => array( 'about-us' => 'À Propos', 'contact-us' => 'Contact', 'editorial-policy' => 'Politique Éditoriale', 'privacy-policy' => 'Politique de Confidentialité', 'terms-and-conditions' => 'Conditions d’Utilisation', 'cookie-policy' => 'Politique de Cookies', 'disclaimer' => 'Avertissement', 'html-sitemap' => 'Plan du Site' ),
            'it' => array( 'about-us' => 'Chi Siamo', 'contact-us' => 'Contatti', 'editorial-policy' => 'Linea Editoriale', 'privacy-policy' => 'Privacy Policy', 'terms-and-conditions' => 'Termini e Condizioni', 'cookie-policy' => 'Cookie Policy', 'disclaimer' => 'Disclaimer e Note Legali', 'html-sitemap' => 'Mappa del Sito' ),
            'de' => array( 'about-us' => 'Über Uns', 'contact-us' => 'Kontakt', 'editorial-policy' => 'Redaktionelle Richtlinien', 'privacy-policy' => 'Datenschutzerklärung', 'terms-and-conditions' => 'Nutzungsbedingungen', 'cookie-policy' => 'Cookie-Richtlinie', 'disclaimer' => 'Haftungsausschluss', 'html-sitemap' => 'Seitenverzeichnis' ),
            'pt' => array( 'about-us' => 'Sobre Nós', 'contact-us' => 'Contato', 'editorial-policy' => 'Política Editorial', 'privacy-policy' => 'Política de Privacidade', 'terms-and-conditions' => 'Termos e Condições', 'cookie-policy' => 'Política de Cookies', 'disclaimer' => 'Aviso Legal', 'html-sitemap' => 'Mapa do Site' ),
            'tr' => array( 'about-us' => 'Hakkımızda', 'contact-us' => 'İletişim', 'editorial-policy' => 'Yayın Politikası', 'privacy-policy' => 'Gizlilik Politikası', 'terms-and-conditions' => 'Kullanım Koşulları', 'cookie-policy' => 'Çerez Politikası', 'disclaimer' => 'Yasal Uyarı', 'html-sitemap' => 'Site Haritası' ),
            'id' => array( 'about-us' => 'Tentang Kami', 'contact-us' => 'Kontak', 'editorial-policy' => 'Kebijakan Editorial', 'privacy-policy' => 'Kebijakan Privasi', 'terms-and-conditions' => 'Syarat & Ketentuan', 'cookie-policy' => 'Kebijakan Cookie', 'disclaimer' => 'Sanggahan (Disclaimer)', 'html-sitemap' => 'Peta Situs' ),
            'ar' => array( 'about-us' => 'من نحن', 'contact-us' => 'اتصل بنا', 'editorial-policy' => 'السياسة التحريرية', 'privacy-policy' => 'سياسة الخصوصية', 'terms-and-conditions' => 'الشروط والأحكام', 'cookie-policy' => 'سياسة ملفات تعريف الارتباط', 'disclaimer' => 'إخلاء المسؤولية', 'html-sitemap' => 'خريطة الموقع' ),
            'ur' => array( 'about-us' => 'ہمارے بارے میں', 'contact-us' => 'رابطہ کریں', 'editorial-policy' => 'ادارتی پالیسی', 'privacy-policy' => 'پرائیویسی پالیسی', 'terms-and-conditions' => 'شرائط و ضوابط', 'cookie-policy' => 'کوکی پالیسی', 'disclaimer' => 'دستبرداری (ڈسکلیمر)', 'html-sitemap' => 'سائٹ میپ' ),
        );
        return $map[ $lang ] ?? $map['en'];
    }

    /**
     * Localized non-English Privacy, Terms, Cookie, Disclaimer, About, Editorial, and Contact
     * fallback pack for clean offline multi-language sites.
     *
     * @param string $lang Language code.
     * @param array  $vars Escaped template variables (site, domain, home, mail, niche, angle, author, role, today, contact_sc, ymyl_note).
     * @return array|null Returns null for 'en' (handled by full English multi-variant blueprint).
     */
    public static function build_localized_offline_pack( $lang, $vars ) {
        if ( 'en' === $lang ) {
            return null;
        }
        $t = self::get_page_titles( $lang );

        $packs = array(
            'es' => array(
                'tagline'   => 'Guías prácticas y claras',
                'author'    => "{$vars['author']} ({$vars['role']}) colabora en {$vars['site']} elaborando guías claras y verificadas.",
                'about'     => "<p>Bienvenido a <strong>{$vars['site']}</strong> (<a href=\"{$vars['home']}\">{$vars['domain']}</a>), una publicación independiente centrada en <strong>{$vars['angle']}</strong>. Nuestro objetivo es ofrecer guías comprensibles, ordenadas y útiles para los lectores.</p><h2>Nuestro Enfoque Editorial</h2><p>Cada artículo se estructura con encabezados claros, pasos prácticos y revisión periódica bajo la supervisión de <strong>{$vars['author']}</strong> ({$vars['role']}).</p><h2>Contacto</h2><p>Para sugerencias o correcciones, escríbenos a <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'editorial' => "<p><strong>Última revisión:</strong> {$vars['today']}</p><p>{$vars['site']} verifica los datos frente a fuentes primarias y actualiza los artículos cuando cambian las condiciones. Reporta cualquier error a <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>. La publicidad no influye en nuestras conclusiones editoriales.</p>",
                'contact'   => "<p>Gracias por visitar <strong>{$vars['site']}</strong>. Para consultas, correcciones o avisos de privacidad, escribe a <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> o utiliza el formulario siguiente.</p>{$vars['contact_sc']}",
                'privacy'   => "<p><strong>Fecha de entrada en vigor:</strong> {$vars['today']}</p><p>Esta Política de Privacidad describe cómo <strong>{$vars['site']}</strong> ({$vars['domain']}) trata los datos cuando navegas por el sitio o envías consultas a <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p><h2>Cookies y Publicidad (Google AdSense y DoubleClick)</h2><p>Cuando se muestren anuncios de Google AdSense, Google, como proveedor externo, utiliza cookies (incluida la cookie DART de DoubleClick) para mostrar y medir anuncios basados en tus visitas anteriores a este y otros sitios web, conforme a tus preferencias de consentimiento. Consulta <a href=\"https://policies.google.com/technologies/ads\" target=\"_blank\" rel=\"noopener noreferrer\">Tecnologías publicitarias de Google</a> y puedes desactivar la publicidad personalizada en <a href=\"https://adssettings.google.com/\" target=\"_blank\" rel=\"noopener noreferrer\">Configuración de anuncios</a>.</p><h2>Tus Derechos</h2><p>Puedes solicitar acceso, rectificación o eliminación de datos de contacto escribiendo a <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'terms'     => "<p><strong>Fecha de vigencia:</strong> {$vars['today']}</p><p>Al utilizar <strong>{$vars['site']}</strong> ({$vars['domain']}), aceptas estos Términos y Condiciones. Todo el contenido tiene carácter exclusivamente informativo y educativo; no sustituye asesoramiento profesional cualificado. Prohibida la reproducción masiva sin permiso. Contacto: <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'cookie'    => "<p><strong>Fecha de vigencia:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> utiliza cookies esenciales, analíticas (cuando estén activas) y cookies publicitarias de terceros (como Google AdSense cuando esté habilitado). Puedes gestionar o borrar cookies desde tu navegador o herramienta de consentimiento.</p>",
                'disclaimer'=> "<p><strong>Fecha de vigencia:</strong> {$vars['today']}</p><p>La información publicada en <strong>{$vars['site']}</strong> tiene fines exclusivamente informativos sobre {$vars['angle']}. Verifica siempre los detalles críticos con fuentes oficiales o especialistas cualificados.</p>",
                'sitemap'   => "<p>Explora las páginas principales, categorías activas y artículos de <strong>{$vars['site']}</strong>.</p>[uask_sitemap]",
            ),
            'fr' => array(
                'tagline'   => 'Guides pratiques et clairs',
                'author'    => "{$vars['author']} ({$vars['role']}) rédige et relit des guides pratiques pour {$vars['site']}.",
                'about'     => "<p>Bienvenue sur <strong>{$vars['site']}</strong> (<a href=\"{$vars['home']}\">{$vars['domain']}</a>), un média indépendant consacré à <strong>{$vars['angle']}</strong>. Nous publions des guides clairs et structurés pour aider nos lecteurs au quotidien.</p><h2>Ligne Éditoriale</h2><p>Sous la direction éditoriale de <strong>{$vars['author']}</strong> ({$vars['role']}), nos articles privilégient l’exactitude et la pédagogie.</p><h2>Contact</h2><p>Pour toute remarque ou correction : <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'editorial' => "<p><strong>Dernière révision :</strong> {$vars['today']}</p><p>{$vars['site']} s’appuie sur des sources officielles et met à jour ses guides dès que nécessaire. Signalez toute erreur à <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'contact'   => "<p>Merci de visiter <strong>{$vars['site']}</strong>. Contactez notre équipe par e-mail à <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> ou via le formulaire ci-dessous.</p>{$vars['contact_sc']}",
                'privacy'   => "<p><strong>Date d’effet :</strong> {$vars['today']}</p><p>Cette Politique de Confidentialité explique comment <strong>{$vars['site']}</strong> ({$vars['domain']}) traite les données personnelles lors de votre navigation ou de vos messages à <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p><h2>Publicité Google AdSense et Cookies (DoubleClick)</h2><p>Si Google AdSense est activé, Google, en tant que fournisseur tiers, utilise des cookies (y compris le cookie DoubleClick DART) pour diffuser et mesurer les annonces selon vos visites et votre consentement. Voir <a href=\"https://policies.google.com/technologies/ads\" target=\"_blank\" rel=\"noopener noreferrer\">Règles Google Ads</a> et vous pouvez vous désinscrire sur <a href=\"https://adssettings.google.com/\" target=\"_blank\" rel=\"noopener noreferrer\">Paramètres des annonces</a>.</p><h2>Vos Droits (RGPD)</h2><p>Pour exercer vos droits d’accès, de rectification ou de suppression, contactez <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'terms'     => "<p><strong>Date d’effet :</strong> {$vars['today']}</p><p>En naviguant sur <strong>{$vars['site']}</strong> ({$vars['domain']}), vous acceptez les présentes conditions. Le contenu est purement informatif et ne remplace pas l’avis d’un professionnel qualifié. Contact : <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'cookie'    => "<p><strong>Date d’effet :</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> utilise des cookies essentiels, de mesure d’audience et publicitaires (le cas échéant) soumis à votre consentement préalable dans l’EEE/Royaume-Uni.</p>",
                'disclaimer'=> "<p><strong>Date d’effet :</strong> {$vars['today']}</p><p>Les contenus de <strong>{$vars['site']}</strong> sont fournis à titre informatif concernant {$vars['angle']}. Vérifiez toujours les informations critiques auprès des organismes officiels ou d’un spécialiste.</p>",
                'sitemap'   => "<p>Parcourez les pages essentielles, catégories et articles récents de <strong>{$vars['site']}</strong>.</p>[uask_sitemap]",
            ),
            'it' => array(
                'tagline'   => 'Guide pratiche e chiare',
                'author'    => "{$vars['author']} ({$vars['role']}) cura e verifica le guide pubblicate su {$vars['site']}.",
                'about'     => "<p>Benvenuto su <strong>{$vars['site']}</strong> (<a href=\"{$vars['home']}\">{$vars['domain']}</a>), una pubblicazione indipendente dedicata a <strong>{$vars['angle']}</strong>. Offriamo guide chiare, aggiornate e facili da consultare.</p><h2>Il Nostro Approccio</h2><p>Sotto la supervisione editoriale di <strong>{$vars['author']}</strong> ({$vars['role']}), organizziamo ogni tema in modo pratico e trasparente.</p><h2>Contatti</h2><p>Per segnalazioni o domande scrivi a <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'editorial' => "<p><strong>Ultimo aggiornamento:</strong> {$vars['today']}</p><p>{$vars['site']} verifica le informazioni su fonti primarie e aggiorna regolarmente i contenuti. Segnala eventuali imprecisioni a <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'contact'   => "<p>Grazie per aver visitato <strong>{$vars['site']}</strong>. Puoi scriverci a <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> oppure compilare il modulo qui sotto.</p>{$vars['contact_sc']}",
                'privacy'   => "<p><strong>Data di entrata in vigore:</strong> {$vars['today']}</p><p>La presente Informativa sulla Privacy descrive come <strong>{$vars['site']}</strong> ({$vars['domain']}) gestisce i dati raccolti durante la navigazione o tramite il modulo di contatto (<a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>).</p><h2>Pubblicità Google AdSense e Cookie (DoubleClick)</h2><p>Laddove Google AdSense sia attivo, Google, quale fornitore terzo, utilizza cookie (incluso il cookie DoubleClick DART) per pubblicare annunci in base alle tue visite precedenti, nel rispetto del consenso espresso. Consulta <a href=\"https://policies.google.com/technologies/ads\" target=\"_blank\" rel=\"noopener noreferrer\">Tecnologie pubblicitarie Google</a> e gestisci la disattivazione su <a href=\"https://adssettings.google.com/\" target=\"_blank\" rel=\"noopener noreferrer\">Impostazioni annunci</a>.</p><h2>Diritti GDPR</h2><p>Puoi richiedere accesso, modifica o cancellazione dei dati contattando <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'terms'     => "<p><strong>Data di efficacia:</strong> {$vars['today']}</p><p>L’uso di <strong>{$vars['site']}</strong> ({$vars['domain']}) implica l’accettazione dei presenti Termini. I contenuti hanno scopo esclusivamente informativo e non sostituiscono consulenze professionali. Contatti: <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'cookie'    => "<p><strong>Data di efficacia:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> utilizza cookie tecnici essenziali e, previo consenso, cookie analitici e pubblicitari per sostenere il sito.</p>",
                'disclaimer'=> "<p><strong>Data di efficacia:</strong> {$vars['today']}</p><p>Le informazioni su <strong>{$vars['site']}</strong> riguardanti {$vars['angle']} hanno finalità esclusivamente informative. Verifica sempre i dati critici presso le fonti ufficiali.</p>",
                'sitemap'   => "<p>Esplora le pagine principali, le categorie attive e gli articoli recenti di <strong>{$vars['site']}</strong>.</p>[uask_sitemap]",
            ),
            'ur' => array(
                'tagline'   => 'واضح اور عملی رہنمائی',
                'author'    => "{$vars['author']} ({$vars['role']}) {$vars['site']} کے لیے تحقیقی اور معلوماتی مضامین تحریر و مرتب کرتے ہیں۔",
                'about'     => "<p><strong>{$vars['site']}</strong> (<a href=\"{$vars['home']}\">{$vars['domain']}</a>) پر خوش آمدید۔ یہ ایک آزاد معلوماتی ویب سائٹ ہے جو خاص طور پر <strong>{$vars['angle']}</strong> کے موضوعات پر واضح، سادہ اور قابلِ اعتماد اردو رہنمائی فراہم کرتی ہے۔</p><h2>ہمارا اداری معیار</h2><p><strong>{$vars['author']}</strong> ({$vars['role']}) کی نگرانی میں ہر مضمون کو مستند حوالوں، آسان عنوانات اور قارئین کی ضروریات کو سامنے رکھ کر تیار کیا جاتا ہے۔</p><h2>رابطہ</h2><p>سوالات یا تصحیح کے لیے ہمیں <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> پر ای میل کریں۔</p>",
                'editorial' => "<p><strong>آخری نظرِ ثانی:</strong> {$vars['today']}</p><p>{$vars['site']} میں شائع ہونے والا تمام مواد مستند ذرائع سے تصدیق کے بعد ترتیب دیا جاتا ہے۔ اگر کسی معلومات میں تبدیلی آئے تو مضمون کو اپ ڈیٹ کیا جاتا ہے۔ کسی غلطی کی نشاندہی کے لیے <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> پر رابطہ کریں۔</p>",
                'contact'   => "<p><strong>{$vars['site']}</strong> پر تشریف لانے کا شکریہ۔ سوالات، تجاویز یا تصحیح کے لیے <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> پر ای میل کریں یا نیچے دیا گیا فارم پُر کریں۔</p>{$vars['contact_sc']}",
                'privacy'   => "<p><strong>تاریخِ نفاذ:</strong> {$vars['today']}</p><p>یہ پرائیویسی پالیسی واضح کرتی ہے کہ <strong>{$vars['site']}</strong> ({$vars['domain']}) صارفین کی معلومات کو کس طرح محفوظ رکھتی اور استعمال کرتی ہے۔</p><h2>کوکیز اور گوگل ایڈسینس (Google AdSense / DoubleClick)</h2><p>گوگل بطور تھرڈ پارٹی وینڈر اس سائٹ پر اشتہارات دکھانے کے لیے کوکیز (بشمول DoubleClick DART کوکی) صارف کی رضامندی کے مطابق استعمال کرتا ہے۔ صارفین <a href=\"https://adssettings.google.com/\" target=\"_blank\" rel=\"noopener noreferrer\">Google Ad Settings</a> کے ذریعے ذاتی نوعیت کے اشتہارات بند (Opt-out) کر سکتے ہیں اور <a href=\"https://policies.google.com/technologies/ads\" target=\"_blank\" rel=\"noopener noreferrer\">Google Advertising Policies</a> پر مزید تفصیل دیکھ سکتے ہیں۔</p><h2>رابطہ و حقوق</h2><p>اپنے ڈیٹا سے متعلق کسی بھی درخواست کے لیے <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> پر رابطہ کریں۔</p>",
                'terms'     => "<p><strong>تاریخِ نفاذ:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> ({$vars['domain']}) استعمال کر کے آپ ان شرائط و ضوابط سے اتفاق کرتے ہیں۔ یہاں موجود تمام مواد صرف عام معلومات کے لیے ہے اور پیشہ ورانہ مشورے کا متبادل نہیں۔ رابطہ: <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>۔</p>",
                'cookie'    => "<p><strong>تاریخِ نفاذ:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> ویب سائٹ کو چلانے، حفاظتی امور اور اشتہاری نظام (جہاں فعال ہو) کے لیے کوکیز استعمال کرتی ہے۔ آپ اپنے براؤزر سے کوکیز کنٹرول کر سکتے ہیں۔</p>",
                'disclaimer'=> "<p><strong>تاریخِ نفاذ:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> پر شائع معلومات صرف تعلیمی و معلوماتی مقصد کے لیے ہیں۔ اہم فیصلوں سے پہلے متعلقہ سرکاری ادارے یا مستند ماہر سے تصدیق ضرور کریں۔</p>",
                'sitemap'   => "<p><strong>{$vars['site']}</strong> کے تمام بنیادی صفحات، فعال زمرہ جات اور حالیہ مضامین یہاں دیکھیں۔</p>[uask_sitemap]",
            ),
            'ar' => array(
                'tagline'   => 'أدلة عملية وواضحة',
                'author'    => "{$vars['author']} ({$vars['role']}) يشرف على إعداد ومراجعة المقالات في {$vars['site']}.",
                'about'     => "<p>مرحباً بكم في <strong>{$vars['site']}</strong> (<a href=\"{$vars['home']}\">{$vars['domain']}</a>)، منصة مستقلة متخصصة في <strong>{$vars['angle']}</strong> لتقديم شروحات واضحة وعملية للقراء.</p><h2>المنهج التحريري</h2><p>تُراجع المقالات بإشراف <strong>{$vars['author']}</strong> ({$vars['role']}) مع الالتزام بالوضوح وتحديث البيانات الدورية. للتواصل: <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'editorial' => "<p><strong>آخر تحديث:</strong> {$vars['today']}</p><p>يلتزم موقع {$vars['site']} بالتحقق من المصادر الرسمية وتصحيح أي معلومات فور تحديثها. للتنبيه حول أي خطأ يرجى مراسلة <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'contact'   => "<p>شكراً لزيارة <strong>{$vars['site']}</strong>. لأي استفسار أو تصحيح يرجى التواصل عبر البريد <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> أو النموذج أدناه.</p>{$vars['contact_sc']}",
                'privacy'   => "<p><strong>تاريخ السريان:</strong> {$vars['today']}</p><p>توضح هذه السياسة كيفية تعامل <strong>{$vars['site']}</strong> ({$vars['domain']}) مع البيانات وملفات تعريف الارتباط. تستخدم Google بصفتها مورداً خارجياً ملفات تعريف الارتباط (بما في ذلك ملف تعريف الارتباط DoubleClick DART) لعرض الإعلانات حسب زياراتك وموافقتك. يمكنك تعطيل الإعلانات المخصصة عبر <a href=\"https://adssettings.google.com/\" target=\"_blank\" rel=\"noopener noreferrer\">إعدادات إعلانات Google</a> ومراجعة <a href=\"https://policies.google.com/technologies/ads\" target=\"_blank\" rel=\"noopener noreferrer\">سياسات إعلانات Google</a>. للتواصل: <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
                'terms'     => "<p><strong>تاريخ السريان:</strong> {$vars['today']}</p><p>باستخدامك موقع <strong>{$vars['site']}</strong> ({$vars['domain']}) فإنك توافق على هذه الشروط. المحتوى مقدم لأغراض معرفية عامة ولا يغني عن الاستشارة المختصة.</p>",
                'cookie'    => "<p><strong>تاريخ السريان:</strong> {$vars['today']}</p><p>يستخدم موقع <strong>{$vars['site']}</strong> ملفات تعريف الارتباط الضرورية والتحليلية والإعلانية وفق إعدادات المتصفح والموافقة.</p>",
                'disclaimer'=> "<p><strong>تاريخ السريان:</strong> {$vars['today']}</p><p>المعلومات المنشورة في <strong>{$vars['site']}</strong> مخصصة للإرشاد العام فقط حول {$vars['angle']}. تحقق دائماً من الجهات الرسمية قبل اتخاذ أي قرار.</p>",
                'sitemap'   => "<p>تصفح الصفحات الأساسية والأقسام وأحدث المقالات على <strong>{$vars['site']}</strong>.</p>[uask_sitemap]",
            ),
        );

        // Clean concise localized templates for de, pt, tr, id using shared clean structure.
        $packs['de'] = array(
            'tagline'   => 'Klare praktische Ratgeber',
            'author'    => "{$vars['author']} ({$vars['role']}) verfasst und prüft praxisnahe Ratgeber für {$vars['site']}.",
            'about'     => "<p>Willkommen bei <strong>{$vars['site']}</strong> (<a href=\"{$vars['home']}\">{$vars['domain']}</a>), einer unabhängigen Publikation rund um <strong>{$vars['angle']}</strong>. Unter der Leitung von <strong>{$vars['author']}</strong> ({$vars['role']}) erstellen wir strukturierte Leitfäden. Kontakt: <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
            'editorial' => "<p><strong>Stand:</strong> {$vars['today']}</p><p>{$vars['site']} prüft Angaben anhand offizieller Quellen und korrigiert Fehler zeitnah über <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
            'contact'   => "<p>Kontaktieren Sie das Team von <strong>{$vars['site']}</strong> per E-Mail an <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> oder über das Formular unten.</p>{$vars['contact_sc']}",
            'privacy'   => "<p><strong>Stand:</strong> {$vars['today']}</p><p>Diese Datenschutzerklärung erläutert die Verarbeitung von Daten auf <strong>{$vars['site']}</strong> ({$vars['domain']}). Als Drittanbieter verwendet Google Cookies (einschließlich des DoubleClick-DART-Cookies), um Anzeigen gemäß Ihrer Einwilligung auszuliefern (<a href=\"https://policies.google.com/technologies/ads\" target=\"_blank\" rel=\"noopener noreferrer\">Google-Werbetechnologien</a>). Personalisierte Werbung können Sie über die <a href=\"https://adssettings.google.com/\" target=\"_blank\" rel=\"noopener noreferrer\">Google-Anzeigeneinstellungen</a> deaktivieren. Anfragen an <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
            'terms'     => "<p><strong>Stand:</strong> {$vars['today']}</p><p>Die Inhalte auf <strong>{$vars['site']}</strong> dienen allgemeinen Informationszwecken und ersetzen keine professionelle Fachberatung.</p>",
            'cookie'    => "<p><strong>Stand:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> nutzt notwendige sowie – vorbehaltlich Ihrer Einwilligung – Analyse- und Werbe-Cookies.</p>",
            'disclaimer'=> "<p><strong>Stand:</strong> {$vars['today']}</p><p>Alle Angaben auf <strong>{$vars['site']}</strong> zu {$vars['angle']} erfolgen ohne Gewähr; prüfen Sie wichtige Entscheidungen anhand offizieller Quellen.</p>",
            'sitemap'   => "<p>Übersicht aller Seiten, Kategorien und Artikel auf <strong>{$vars['site']}</strong>.</p>[uask_sitemap]",
        );
        $packs['pt'] = array(
            'tagline'   => 'Guias práticos e objetivos',
            'author'    => "{$vars['author']} ({$vars['role']}) pesquisa e revisa guias práticos para {$vars['site']}.",
            'about'     => "<p>Bem-vindo ao <strong>{$vars['site']}</strong> (<a href=\"{$vars['home']}\">{$vars['domain']}</a>), uma publicação independente dedicada a <strong>{$vars['angle']}</strong>. Sob revisão de <strong>{$vars['author']}</strong> ({$vars['role']}), publicamos conteúdos objetivos e fáceis de consultar. Contato: <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
            'editorial' => "<p><strong>Atualizado em:</strong> {$vars['today']}</p><p>O {$vars['site']} verifica fontes oficiais e corrige atualizações enviadas para <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
            'contact'   => "<p>Fale com a equipe do <strong>{$vars['site']}</strong> pelo e-mail <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> ou pelo formulário abaixo.</p>{$vars['contact_sc']}",
            'privacy'   => "<p><strong>Vigência:</strong> {$vars['today']}</p><p>Esta Política explica como <strong>{$vars['site']}</strong> ({$vars['domain']}) trata dados de contato e publicidade. O Google, como fornecedor terceirizado, usa cookies (incluindo o cookie DART da DoubleClick) para exibir anúncios com base no seu consentimento (<a href=\"https://policies.google.com/technologies/ads\" target=\"_blank\" rel=\"noopener noreferrer\">Tecnologias do Google</a>). Você pode desativar anúncios personalizados em <a href=\"https://adssettings.google.com/\" target=\"_blank\" rel=\"noopener noreferrer\">Configurações de anúncios</a>. Contato: <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
            'terms'     => "<p><strong>Vigência:</strong> {$vars['today']}</p><p>O conteúdo do <strong>{$vars['site']}</strong> é exclusivamente informativo e não substitui orientação profissional qualificada.</p>",
            'cookie'    => "<p><strong>Vigência:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> usa cookies essenciais, analíticos e publicitários conforme consentimento do visitante.</p>",
            'disclaimer'=> "<p><strong>Vigência:</strong> {$vars['today']}</p><p>As informações em <strong>{$vars['site']}</strong> sobre {$vars['angle']} são educativas; confirme dados críticos em fontes oficiais.</p>",
            'sitemap'   => "<p>Explore páginas, categorias e artigos recentes de <strong>{$vars['site']}</strong>.</p>[uask_sitemap]",
        );
        $packs['tr'] = array(
            'tagline'   => 'Anlaşılır pratik rehberler',
            'author'    => "{$vars['author']} ({$vars['role']}), {$vars['site']} için araştırılmış pratik rehberler hazırlar.",
            'about'     => "<p><strong>{$vars['site']}</strong> (<a href=\"{$vars['home']}\">{$vars['domain']}</a>) sitesine hoş geldiniz. <strong>{$vars['angle']}</strong> odağında okunaklı ve faydalı rehberler yayınlıyoruz. Editör: <strong>{$vars['author']}</strong> ({$vars['role']}). İletişim: <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
            'editorial' => "<p><strong>Son inceleme:</strong> {$vars['today']}</p><p>{$vars['site']} birincil kaynakları doğrular; düzeltmeler için <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> adresine yazabilirsiniz.</p>",
            'contact'   => "<p><strong>{$vars['site']}</strong> ile <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> üzerinden veya aşağıdaki formu kullanarak iletişime geçebilirsiniz.</p>{$vars['contact_sc']}",
            'privacy'   => "<p><strong>Yürürlük:</strong> {$vars['today']}</p><p>Bu Gizlilik Politikası <strong>{$vars['site']}</strong> ({$vars['domain']}) üzerinde toplanan verileri açıklar. Üçüncü taraf satıcı olarak Google, onayınıza bağlı olarak reklam sunmak için DoubleClick DART çerezi dahil çerezler kullanır (<a href=\"https://policies.google.com/technologies/ads\" target=\"_blank\" rel=\"noopener noreferrer\">Google Reklam Teknolojileri</a>). Kişiselleştirilmiş reklamları <a href=\"https://adssettings.google.com/\" target=\"_blank\" rel=\"noopener noreferrer\">Google Reklam Ayarları</a> üzerinden devre dışı bırakabilirsiniz.</p>",
            'terms'     => "<p><strong>Yürürlük:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> içerikleri yalnızca genel bilgilendirme amaçlıdır ve profesyonel danışmanlık yerine geçmez.</p>",
            'cookie'    => "<p><strong>Yürürlük:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> temel işlevler, analiz ve reklamlar için çerez kullanabilir.</p>",
            'disclaimer'=> "<p><strong>Yürürlük:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> üzerindeki {$vars['angle']} içerikleri bilgilendirme amaçlıdır; kritik kararlarda resmi kaynakları doğrulayın.</p>",
            'sitemap'   => "<p><strong>{$vars['site']}</strong> sayfaları, kategorileri ve son makaleleri.</p>[uask_sitemap]",
        );
        $packs['id'] = array(
            'tagline'   => 'Panduan praktis dan jelas',
            'author'    => "{$vars['author']} ({$vars['role']}) menyusun dan meninjau panduan praktis untuk {$vars['site']}.",
            'about'     => "<p>Selamat datang di <strong>{$vars['site']}</strong> (<a href=\"{$vars['home']}\">{$vars['domain']}</a>), situs informasi independen seputar <strong>{$vars['angle']}</strong>. Dikelola oleh <strong>{$vars['author']}</strong> ({$vars['role']}). Hubungi kami di <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
            'editorial' => "<p><strong>Diperbarui:</strong> {$vars['today']}</p><p>{$vars['site']} memverifikasi informasi berdasarkan sumber resmi. Laporkan koreksi ke <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a>.</p>",
            'contact'   => "<p>Terima kasih telah mengunjungi <strong>{$vars['site']}</strong>. Kirim pesan melalui email <a href=\"mailto:{$vars['mail']}\">{$vars['mail']}</a> atau formulir di bawah ini.</p>{$vars['contact_sc']}",
            'privacy'   => "<p><strong>Berlaku:</strong> {$vars['today']}</p><p>Kebijakan Privasi ini menjelaskan pengelolaan data di <strong>{$vars['site']}</strong> ({$vars['domain']}). Google, sebagai vendor pihak ketiga, menggunakan cookie (termasuk cookie DoubleClick DART) untuk menayangkan iklan berdasarkan persetujuan Anda (<a href=\"https://policies.google.com/technologies/ads\" target=\"_blank\" rel=\"noopener noreferrer\">Teknologi Iklan Google</a>). Anda dapat menonaktifkan iklan personalisasi melalui <a href=\"https://adssettings.google.com/\" target=\"_blank\" rel=\"noopener noreferrer\">Setelan Iklan Google</a>.</p>",
            'terms'     => "<p><strong>Berlaku:</strong> {$vars['today']}</p><p>Konten di <strong>{$vars['site']}</strong> bersifat edukatif dan tidak menggantikan saran profesional berlisensi.</p>",
            'cookie'    => "<p><strong>Berlaku:</strong> {$vars['today']}</p><p><strong>{$vars['site']}</strong> menggunakan cookie esensial, analitik, dan periklanan sesuai pengaturan browser Anda.</p>",
            'disclaimer'=> "<p><strong>Berlaku:</strong> {$vars['today']}</p><p>Informasi mengenai {$vars['angle']} di <strong>{$vars['site']}</strong> hanya untuk referensi umum; verifikasi detail penting pada sumber resmi.</p>",
            'sitemap'   => "<p>Jelajahi halaman utama, kategori, dan artikel terbaru di <strong>{$vars['site']}</strong>.</p>[uask_sitemap]",
        );

        $p = $packs[ $lang ] ?? $packs['es'];
        if ( ! empty( $vars['location'] ) ) {
            $e_loc        = esc_html( (string) $vars['location'] );
            $p['about']   .= "<p><strong>Location:</strong> {$e_loc}</p>";
            $p['contact'] = "<p><strong>Location:</strong> {$e_loc}</p>" . $p['contact'];
        }
        if ( ! empty( $vars['affiliate'] ) ) {
            $p['disclaimer'] .= "<p><strong>FTC Affiliate Disclosure:</strong> {$vars['site']} may earn a small commission from clearly labeled referral links (<code>rel=\"sponsored\"</code>) at no extra cost to readers. Advertising and affiliate partners never determine editorial ratings.</p>";
        }
        return array(
            'tagline'      => $p['tagline'],
            'hero_eyebrow' => $vars['niche'],
            'hero_heading' => $vars['site'],
            'hero_subtext' => $p['tagline'],
            'author_bio'   => $p['author'],
            'pages'        => array(
                'about-us'             => array( 'title' => $t['about-us'], 'content' => $p['about'] ),
                'contact-us'           => array( 'title' => $t['contact-us'], 'content' => $p['contact'] ),
                'editorial-policy'     => array( 'title' => $t['editorial-policy'], 'content' => $p['editorial'] ),
                'privacy-policy'       => array( 'title' => $t['privacy-policy'], 'content' => $p['privacy'] ),
                'terms-and-conditions' => array( 'title' => $t['terms-and-conditions'], 'content' => $p['terms'] ),
                'cookie-policy'        => array( 'title' => $t['cookie-policy'], 'content' => $p['cookie'] ),
                'disclaimer'           => array( 'title' => $t['disclaimer'], 'content' => $p['disclaimer'] ),
                'html-sitemap'         => array( 'title' => $t['html-sitemap'], 'content' => $p['sitemap'] ),
            ),
        );
    }

    /**
     * Curated realistic Author / Pen Names per language (including Pakistani names for English/Urdu).
     *
     * @return array
     */
    public static function get_author_name_pools() {
        return array(
            'en' => array( 'Hamza Tariq', 'Ayesha Siddiqui', 'Bilal Ahmed', 'Sana Khalid', 'Usman Farooq', 'Zainab Malik', 'Saad Raza', 'Hira Nadeem', 'Daniel Carter', 'Rachel Brooks' ),
            'es' => array( 'Carlos Mendoza', 'Lucía Fernández', 'Mateo Navarro', 'Sofía Morales', 'Javier Ortega', 'Elena Vargas' ),
            'fr' => array( 'Camille Laurent', 'Lucas Moreau', 'Chloé Bernard', 'Hugo Lefèvre', 'Manon Girard', 'Thomas Mercier' ),
            'it' => array( 'Marco Conti', 'Giulia Rossi', 'Luca Moretti', 'Elena Bianchi', 'Matteo Rinaldi', 'Chiara Esposito' ),
            'de' => array( 'Lukas Weber', 'Hannah Becker', 'Jonas Hoffmann', 'Laura Richter', 'Maximilian Koch', 'Marie Schäfer' ),
            'pt' => array( 'Rafael Almeida', 'Beatriz Costa', 'Tiago Ferreira', 'Mariana Silva', 'Pedro Oliveira', 'Inês Martins' ),
            'tr' => array( 'Emre Kaya', 'Elif Demir', 'Burak Yılmaz', 'Zeynep Aydın', 'Mert Şahin', 'Selin Öztürk' ),
            'id' => array( 'Rizky Pratama', 'Nadia Putri', 'Dimas Wijaya', 'Aulia Rahman', 'Fajar Santoso', 'Siti Lestari' ),
            'ar' => array( 'أحمد المنصور', 'سارة العتيبي', 'خالد الدوسري', 'نورة القحطاني', 'يوسف الشريف', 'مريم الحسن' ),
            'ur' => array( 'حمزہ طارق', 'عائشہ صدیقی', 'بلال احمد', 'ثناء خالد', 'عثمان فاروق', 'زینب ملک' ),
        );
    }

    /**
     * Core localized category sets per language + niche so non-English sites get native categories in Step 4.
     *
     * @return array
     */
    public static function get_localized_categories_map() {
        return array(
            'es' => array(
                'food'       => array( 'Cenas Rápidas', 'Recetas Saludables', 'Repostería y Pan', 'Preparación Semanal', 'Desayunos', 'Cocina Vegetariana', 'Sopas y Guisos', 'Freidora de Aire', 'Especias y Despensa', 'Recetas Económicas', 'Aperitivos', 'Bebidas y Batidos', 'Utensilios de Cocina', 'Técnicas Culinarias' ),
                'technology' => array( 'Guías Prácticas', 'IA y Automatización', 'Software y Apps', 'Ciberseguridad', 'Móviles y Android', 'Portátiles y PC', 'Nube y Hosting', 'Análisis de Productos', 'Herramientas Web', 'Productividad Digital', 'Redes y Wi-Fi', 'Resolución de Errores' ),
                'education'  => array( 'Becas Internacionales', 'Consejos de Estudio', 'Preparación de Exámenes', 'Empleo y Carreras', 'Admisiones', 'Cursos Online', 'Guías Universitarias', 'Prácticas Profesionales', 'Redacción Académica', 'Aprendizaje de Idiomas', 'Currículum y Entrevistas', 'Habilidades Digitales' ),
                'health'     => array( 'Nutrición', 'Fitness y Movilidad', 'Sueño y Descanso', 'Bienestar Mental', 'Vida Saludable', 'Recetas Nutritivas', 'Investigación en Salud', 'Cuidado Preventivo', 'Hidratación y Hábitos', 'Salud Postural', 'Rutinas en Casa', 'Bienestar Diario' ),
                'finance'    => array( 'Presupuesto Mensual', 'Ahorro Inteligente', 'Banca y Tarjetas', 'Crédito y Deudas', 'Inversión Básica', 'Educación Fiscal', 'Jubilación', 'Finanzas Familiares', 'Control de Gastos', 'Fondo de Emergencia', 'Economía Práctica', 'Planificación Financiera' ),
                'business' => array( 'Emprendimiento', 'Planes de negocio', 'Ventas', 'Marketing digital', 'Comercio electrónico', 'Gestión de equipos', 'Contabilidad', 'Atención al cliente', 'Logística', 'Trabajo autónomo' ),
                'travel' => array( 'Destinos', 'Itinerarios', 'Vuelos', 'Alojamiento', 'Viajes en tren', 'Equipaje', 'Visados', 'Viajes en familia', 'Turismo local', 'Presupuesto de viaje' ),
                'lifestyle' => array( 'Organización del hogar', 'Decoración', 'Moda', 'Cuidado personal', 'Aficiones', 'Vida en familia', 'Hábitos diarios', 'Vida sostenible', 'Manualidades', 'Celebraciones' ),
                'gardening' => array( 'Huertos en balcones', 'Cultivo de hortalizas', 'Cuidado de plantas', 'Suelo y compost', 'Plagas y enfermedades', 'Herramientas de jardín', 'Riego', 'Plantas de interior', 'Árboles frutales', 'Flores' ),
                'news' => array( 'Noticias locales', 'Actualidad nacional', 'Internacional', 'Política', 'Economía', 'Ciencia', 'Tecnología', 'Cultura', 'Deportes', 'Verificación de datos' ),
                'automotive' => array( 'Compra de coches', 'Coches usados', 'Mantenimiento', 'Motores', 'Neumáticos', 'Frenos', 'Vehículos eléctricos', 'Consumo de combustible', 'Seguridad vial', 'Accesorios' ),
                'real-estate' => array( 'Compra de vivienda', 'Venta de inmuebles', 'Alquiler', 'Hipotecas', 'Precios de vivienda', 'Barrios', 'Inspección de viviendas', 'Reformas', 'Locales comerciales', 'Gestión inmobiliaria' ),
                'gaming' => array( 'Juegos de PC', 'Consolas', 'Juegos para móviles', 'Reseñas de juegos', 'Guías de misiones', 'Estrategia', 'Multijugador', 'Deportes electrónicos', 'Accesorios para jugar', 'Lanzamientos' ),
                '_default'   => array( 'Guías Prácticas', 'Tutoriales Paso a Paso', 'Comparativas', 'Consejos Útiles', 'Recursos y Listas', 'Preguntas Frecuentes', 'Tendencias', 'Fundamentos' ),
            ),
            'fr' => array(
                'food'       => array( 'Dîners Rapides', 'Cuisine Saine', 'Pâtisserie et Pain', 'Batch Cooking', 'Petits-Déjeuners', 'Cuisine Végétarienne', 'Soupes et Mijotés', 'Air Fryer', 'Épices et Placards', 'Recettes Économiques', 'Entrées et Snacks', 'Boissons Maison', 'Ustensiles et Matériel', 'Techniques de Base' ),
                'technology' => array( 'Guides Pratiques', 'IA et Automatisation', 'Logiciels et Apps', 'Cybersécurité', 'Smartphones', 'PC et Portables', 'Cloud et Hébergement', 'Tests et Avis', 'Outils Développeurs', 'Productivité', 'Réseaux et Wi-Fi', 'Dépannage' ),
                'education'  => array( 'Bourses d’Études', 'Méthodes de Révision', 'Préparation Examens', 'Emploi et Carrière', 'Admissions', 'Cours en Ligne', 'Guides Universitaires', 'Stages', 'Rédaction Académique', 'Langues Étrangères', 'CV et Entretiens', 'Compétences Clés' ),
                'health'     => array( 'Nutrition', 'Sport et Mobilité', 'Sommeil', 'Bien-être Mental', 'Hygiène de Vie', 'Recettes Équilibrées', 'Études Santé', 'Prévention', 'Hydratation', 'Posture au Bureau', 'Exercices Maison', 'Routine Quotidienne' ),
                'finance'    => array( 'Budget Mensuel', 'Épargne', 'Banque et Cartes', 'Crédit et Dettes', 'Bases de l’Investissement', 'Fiscalité', 'Retraite', 'Budget Familial', 'Suivi des Dépenses', 'Épargne de Précaution', 'Éducation Financière', 'Outils Pratiques' ),
                'business' => array( 'Création d’entreprise', 'Plan d’affaires', 'Vente', 'Marketing numérique', 'Commerce en ligne', 'Gestion d’équipe', 'Comptabilité', 'Service client', 'Logistique', 'Travail indépendant' ),
                'travel' => array( 'Destinations', 'Itinéraires', 'Vols', 'Hébergement', 'Voyages en train', 'Bagages', 'Visas', 'Voyages en famille', 'Tourisme local', 'Budget de voyage' ),
                'lifestyle' => array( 'Rangement', 'Décoration', 'Mode', 'Soins personnels', 'Loisirs', 'Vie de famille', 'Routines quotidiennes', 'Mode de vie durable', 'Loisirs créatifs', 'Fêtes' ),
                'gardening' => array( 'Jardinage au balcon', 'Potager', 'Entretien des plantes', 'Sol et compost', 'Ravageurs et maladies', 'Outils de jardin', 'Arrosage', 'Plantes d’intérieur', 'Arbres fruitiers', 'Fleurs' ),
                'news' => array( 'Actualités locales', 'Actualités nationales', 'International', 'Politique', 'Économie', 'Sciences', 'Technologie', 'Culture', 'Sports', 'Vérification des faits' ),
                'automotive' => array( 'Achat automobile', 'Voitures d’occasion', 'Entretien', 'Moteurs', 'Pneus', 'Freinage', 'Véhicules électriques', 'Consommation de carburant', 'Sécurité routière', 'Accessoires' ),
                'real-estate' => array( 'Achat immobilier', 'Vente immobilière', 'Location', 'Crédit immobilier', 'Prix du logement', 'Quartiers', 'Diagnostic immobilier', 'Rénovation', 'Locaux commerciaux', 'Gestion locative' ),
                'gaming' => array( 'Jeux PC', 'Consoles', 'Jeux mobiles', 'Tests de jeux', 'Guides de quêtes', 'Stratégie', 'Jeux multijoueurs', 'Sport électronique', 'Accessoires de jeu', 'Nouveautés' ),
                '_default'   => array( 'Guides Complets', 'Tutoriels', 'Comparatifs', 'Conseils Pratiques', 'Ressources', 'Questions Fréquentes', 'Tendances', 'Fondamentaux' ),
            ),
            'it' => array(
                'food'       => array( 'Cene Veloci', 'Ricette Salutari', 'Dolci e Panificazione', 'Meal Prep', 'Colazioni', 'Cucina Vegetariana', 'Zuppe e Minestre', 'Friggitrice ad Aria', 'Spezie e Dispensa', 'Ricette Economiche', 'Antipasti e Snack', 'Bevande e Frullati', 'Strumenti da Cucina', 'Tecniche di Base' ),
                'technology' => array( 'Guide Pratiche', 'IA e Automazione', 'Software e App', 'Sicurezza Informatica', 'Smartphone', 'PC e Laptop', 'Cloud e Hosting', 'Recensioni', 'Strumenti Utili', 'Produttività', 'Reti e Wi-Fi', 'Risoluzione Problemi' ),
                'education'  => array( 'Borse di Studio', 'Metodo di Studio', 'Preparazione Esami', 'Lavoro e Carriera', 'Ammissioni', 'Corsi Online', 'Guide Universitarie', 'Tirocini', 'Scrittura Accademica', 'Lingue', 'Curriculum e Colloqui', 'Competenze Digitali' ),
                'health' => array( 'Alimentazione', 'Attività fisica', 'Sonno', 'Benessere mentale', 'Prevenzione', 'Salute della pelle', 'Igiene orale', 'Invecchiamento', 'Salute in famiglia', 'Postura' ),
                'finance' => array( 'Bilancio familiare', 'Risparmio', 'Conti bancari', 'Carte e pagamenti', 'Prestiti', 'Investimenti', 'Pensioni', 'Assicurazioni', 'Imposte', 'Fondo di emergenza' ),
                'business' => array( 'Avviare un’impresa', 'Piano aziendale', 'Vendite', 'Marketing digitale', 'Commercio elettronico', 'Gestione del personale', 'Contabilità', 'Servizio clienti', 'Logistica', 'Lavoro autonomo' ),
                'travel' => array( 'Destinazioni', 'Itinerari', 'Voli', 'Alloggi', 'Viaggi in treno', 'Bagagli', 'Visti', 'Viaggi in famiglia', 'Turismo locale', 'Budget di viaggio' ),
                'lifestyle' => array( 'Organizzazione della casa', 'Arredamento', 'Moda', 'Cura personale', 'Tempo libero', 'Vita in famiglia', 'Abitudini quotidiane', 'Vita sostenibile', 'Fai da te', 'Feste' ),
                'gardening' => array( 'Orto sul balcone', 'Coltivazione degli ortaggi', 'Cura delle piante', 'Terreno e compost', 'Parassiti e malattie', 'Attrezzi da giardino', 'Irrigazione', 'Piante da interno', 'Alberi da frutto', 'Fiori' ),
                'news' => array( 'Cronaca locale', 'Notizie nazionali', 'Esteri', 'Politica', 'Economia', 'Scienza', 'Tecnologia', 'Cultura', 'Sport', 'Verifica dei fatti' ),
                'automotive' => array( 'Acquisto auto', 'Auto usate', 'Manutenzione', 'Motori', 'Pneumatici', 'Freni', 'Veicoli elettrici', 'Consumi', 'Sicurezza stradale', 'Accessori' ),
                'real-estate' => array( 'Acquisto casa', 'Vendita immobiliare', 'Affitti', 'Mutui', 'Prezzi delle case', 'Quartieri', 'Verifiche immobiliari', 'Ristrutturazioni', 'Immobili commerciali', 'Gestione immobiliare' ),
                'gaming' => array( 'Giochi per PC', 'Console', 'Giochi per cellulari', 'Recensioni di giochi', 'Guide alle missioni', 'Strategia', 'Multigiocatore', 'Sport elettronici', 'Accessori da gioco', 'Nuove uscite' ),
                '_default'   => array( 'Guide Complete', 'Tutorial Passo-Passo', 'Confronti', 'Consigli Pratici', 'Risorse Utili', 'Domande Frequenti', 'Tendenze', 'Basi e Principi' ),
            ),
            'de' => array(
                'food'       => array( 'Schnelle Küche', 'Gesunde Rezepte', 'Backen & Brot', 'Meal Prep', 'Frühstück', 'Vegetarisch Kochen', 'Suppen & Eintöpfe', 'Heißluftfritteuse', 'Gewürze & Vorrat', 'Günstige Rezepte', 'Snacks', 'Getränke', 'Küchengeräte', 'Kochtechniken' ),
                'education' => array( 'Stipendien', 'Lernmethoden', 'Prüfungsvorbereitung', 'Studienwahl', 'Ausbildung', 'Bewerbungen', 'Fernstudium', 'Sprachen lernen', 'Schulalltag', 'Studienfinanzierung' ),
                'technology' => array( 'Software', 'Künstliche Intelligenz', 'Datenschutz', 'Smartphones', 'Computer und Zubehör', 'Heimnetzwerke', 'Programmierung', 'Cloud-Dienste', 'Fehlerbehebung', 'Smart Home' ),
                'health' => array( 'Ernährung', 'Bewegung', 'Schlaf', 'Psychische Gesundheit', 'Vorsorge', 'Hautpflege', 'Zahngesundheit', 'Gesund älter werden', 'Familiengesundheit', 'Ergonomie' ),
                'finance' => array( 'Haushaltsbudget', 'Sparen', 'Girokonten', 'Karten und Zahlungen', 'Kredite', 'Geldanlage', 'Altersvorsorge', 'Versicherungen', 'Steuern', 'Notgroschen' ),
                'business' => array( 'Gründung', 'Geschäftsplanung', 'Vertrieb', 'Online-Marketing', 'Onlinehandel', 'Personalführung', 'Buchhaltung', 'Kundenservice', 'Logistik', 'Selbstständigkeit' ),
                'travel' => array( 'Reiseziele', 'Reiserouten', 'Flüge', 'Unterkünfte', 'Bahnreisen', 'Gepäck', 'Visa', 'Familienreisen', 'Ausflüge in der Region', 'Reisebudget' ),
                'lifestyle' => array( 'Ordnung im Haushalt', 'Einrichtung', 'Mode', 'Körperpflege', 'Freizeit', 'Familienleben', 'Alltagsroutinen', 'Nachhaltig leben', 'Basteln', 'Feste' ),
                'gardening' => array( 'Balkongarten', 'Gemüseanbau', 'Pflanzenpflege', 'Erde und Kompost', 'Schädlinge und Krankheiten', 'Gartenwerkzeuge', 'Bewässerung', 'Zimmerpflanzen', 'Obstbäume', 'Blumen' ),
                'news' => array( 'Lokales', 'Inland', 'Ausland', 'Politik', 'Wirtschaft', 'Wissenschaft', 'Technik', 'Kultur', 'Sport', 'Faktencheck' ),
                'automotive' => array( 'Autokauf', 'Gebrauchtwagen', 'Wartung', 'Motoren', 'Reifen', 'Bremsen', 'Elektroautos', 'Kraftstoffverbrauch', 'Verkehrssicherheit', 'Zubehör' ),
                'real-estate' => array( 'Hauskauf', 'Immobilienverkauf', 'Mieten', 'Baufinanzierung', 'Immobilienpreise', 'Wohnlagen', 'Hausbesichtigung', 'Sanierung', 'Gewerbeimmobilien', 'Hausverwaltung' ),
                'gaming' => array( 'PC-Spiele', 'Konsolen', 'Handyspiele', 'Spieletests', 'Lösungshilfen', 'Strategiespiele', 'Mehrspielermodus', 'E-Sport', 'Gaming-Zubehör', 'Neuerscheinungen' ),
                '_default'   => array( 'Anleitungen', 'Schritt-für-Schritt', 'Vergleiche', 'Praxistipps', 'Checklisten', 'Häufige Fragen', 'Grundlagen', 'Empfehlungen' ),
            ),
            'pt' => array(
                'food'       => array( 'Jantares Rápidos', 'Receitas Saudáveis', 'Padaria e Bolos', 'Marmitas da Semana', 'Café da Manhã', 'Culinária Vegetariana', 'Sopas e Caldos', 'Air Fryer', 'Temperos e Despensa', 'Receitas Econômicas', 'Petiscos', 'Bebidas Naturais', 'Utensílios', 'Técnicas Culinárias' ),
                'education' => array( 'Bolsas de estudo', 'Técnicas de estudo', 'Preparação para provas', 'Ensino superior', 'Cursos técnicos', 'Carreiras', 'Ensino a distância', 'Idiomas', 'Vida escolar', 'Financiamento estudantil' ),
                'technology' => array( 'Aplicativos', 'Inteligência artificial', 'Privacidade digital', 'Celulares', 'Computadores', 'Redes domésticas', 'Programação', 'Serviços em nuvem', 'Solução de problemas', 'Casa inteligente' ),
                'health' => array( 'Alimentação', 'Atividade física', 'Sono', 'Saúde mental', 'Prevenção', 'Cuidados com a pele', 'Saúde bucal', 'Envelhecimento', 'Saúde da família', 'Postura' ),
                'finance' => array( 'Orçamento familiar', 'Poupança', 'Contas bancárias', 'Cartões e pagamentos', 'Empréstimos', 'Investimentos', 'Aposentadoria', 'Seguros', 'Impostos', 'Reserva de emergência' ),
                'business' => array( 'Empreendedorismo', 'Plano de negócios', 'Vendas', 'Marketing digital', 'Comércio eletrônico', 'Gestão de equipes', 'Contabilidade', 'Atendimento ao cliente', 'Logística', 'Trabalho autônomo' ),
                'travel' => array( 'Destinos', 'Roteiros', 'Voos', 'Hospedagem', 'Viagens de trem', 'Bagagem', 'Vistos', 'Viagens em família', 'Turismo local', 'Orçamento de viagem' ),
                'lifestyle' => array( 'Organização da casa', 'Decoração', 'Moda', 'Cuidados pessoais', 'Lazer', 'Vida em família', 'Hábitos diários', 'Vida sustentável', 'Artesanato', 'Festas' ),
                'gardening' => array( 'Horta na varanda', 'Cultivo de hortaliças', 'Cuidados com plantas', 'Solo e compostagem', 'Pragas e doenças', 'Ferramentas de jardim', 'Irrigação', 'Plantas de interior', 'Árvores frutíferas', 'Flores' ),
                'news' => array( 'Notícias locais', 'Notícias nacionais', 'Mundo', 'Política', 'Economia', 'Ciência', 'Tecnologia', 'Cultura', 'Esportes', 'Checagem de fatos' ),
                'automotive' => array( 'Compra de carros', 'Carros usados', 'Manutenção', 'Motores', 'Pneus', 'Freios', 'Veículos elétricos', 'Consumo de combustível', 'Segurança no trânsito', 'Acessórios' ),
                'real-estate' => array( 'Compra de imóvel', 'Venda de imóveis', 'Aluguel', 'Financiamento imobiliário', 'Preços dos imóveis', 'Bairros', 'Vistoria de imóveis', 'Reformas', 'Imóveis comerciais', 'Gestão imobiliária' ),
                'gaming' => array( 'Jogos para PC', 'Consoles', 'Jogos para celular', 'Análises de jogos', 'Guias de missões', 'Estratégia', 'Jogos multijogador', 'Esportes eletrônicos', 'Acessórios para jogos', 'Lançamentos' ),
                '_default'   => array( 'Guias Completos', 'Tutoriais', 'Comparativos', 'Dicas Práticas', 'Recursos', 'Perguntas Frequentes', 'Tendências', 'Fundamentos' ),
            ),
            'tr' => array(
                'food'       => array( 'Pratik Akşam Yemekleri', 'Sağlıklı Tarifler', 'Hamur İşleri ve Ekmek', 'Haftalık Yemek Planı', 'Kahvaltılıklar', 'Sebze Yemekleri', 'Çorbalar', 'Airfryer Tarifleri', 'Baharatlar ve Kiler', 'Ekonomik Tarifler', 'Atıştırmalıklar', 'İçecekler', 'Mutfak Gereçleri', 'Pişirme Teknikleri' ),
                'education' => array( 'Burslar', 'Ders çalışma yöntemleri', 'Sınava hazırlık', 'Üniversite tercihleri', 'Mesleki eğitim', 'Kariyer planlama', 'Uzaktan eğitim', 'Yabancı dil', 'Okul hayatı', 'Öğrenci bütçesi' ),
                'technology' => array( 'Uygulamalar', 'Yapay zekâ', 'Dijital gizlilik', 'Akıllı telefonlar', 'Bilgisayarlar', 'Ev ağları', 'Programlama', 'Bulut hizmetleri', 'Sorun giderme', 'Akıllı ev' ),
                'health' => array( 'Beslenme', 'Egzersiz', 'Uyku', 'Ruh sağlığı', 'Koruyucu sağlık', 'Cilt bakımı', 'Ağız ve diş sağlığı', 'Sağlıklı yaşlanma', 'Aile sağlığı', 'Duruş ve ergonomi' ),
                'finance' => array( 'Aile bütçesi', 'Tasarruf', 'Banka hesapları', 'Kartlar ve ödemeler', 'Krediler', 'Yatırım', 'Emeklilik', 'Sigorta', 'Vergiler', 'Acil durum fonu' ),
                'business' => array( 'Girişimcilik', 'İş planı', 'Satış', 'Dijital pazarlama', 'E-ticaret', 'Ekip yönetimi', 'Muhasebe', 'Müşteri hizmetleri', 'Lojistik', 'Serbest çalışma' ),
                'travel' => array( 'Gezi rotaları', 'Günlük gezi planları', 'Uçuşlar', 'Konaklama', 'Tren yolculukları', 'Bagaj', 'Vizeler', 'Ailece seyahat', 'Yerel geziler', 'Seyahat bütçesi' ),
                'lifestyle' => array( 'Ev düzeni', 'Dekorasyon', 'Moda', 'Kişisel bakım', 'Hobiler', 'Aile hayatı', 'Günlük alışkanlıklar', 'Sürdürülebilir yaşam', 'El işleri', 'Kutlamalar' ),
                'gardening' => array( 'Balkon bahçeciliği', 'Sebze yetiştirme', 'Bitki bakımı', 'Toprak ve kompost', 'Zararlılar ve hastalıklar', 'Bahçe aletleri', 'Sulama', 'Salon bitkileri', 'Meyve ağaçları', 'Çiçekler' ),
                'news' => array( 'Yerel haberler', 'Ülke gündemi', 'Dünya', 'Siyaset', 'Ekonomi', 'Bilim', 'Teknoloji', 'Kültür', 'Spor', 'Doğrulama' ),
                'automotive' => array( 'Araç alımı', 'İkinci el araçlar', 'Araç bakımı', 'Motorlar', 'Lastikler', 'Frenler', 'Elektrikli araçlar', 'Yakıt tüketimi', 'Trafik güvenliği', 'Aksesuarlar' ),
                'real-estate' => array( 'Ev satın alma', 'Konut satışı', 'Kiralama', 'Konut kredileri', 'Konut fiyatları', 'Semtler', 'Ev incelemesi', 'Tadilat', 'Ticari gayrimenkul', 'Mülk yönetimi' ),
                'gaming' => array( 'Bilgisayar oyunları', 'Konsollar', 'Mobil oyunlar', 'Oyun incelemeleri', 'Görev rehberleri', 'Strateji oyunları', 'Çok oyunculu oyunlar', 'Espor', 'Oyun aksesuarları', 'Yeni çıkan oyunlar' ),
                '_default'   => array( 'Rehberler', 'Adım Adım Anlatım', 'Karşılaştırmalar', 'Pratik İpuçları', 'Kaynaklar', 'Sık Sorulanlar', 'Güncel Konular', 'Temel Bilgiler' ),
            ),
            'id' => array(
                'food'       => array( 'Menu Harian Cepat', 'Resep Sehat', 'Roti & Kue', 'Persiapan Makan', 'Sarapan Praktis', 'Masakan Sayuran', 'Sup & Soto', 'Resep Air Fryer', 'Bumbu & Dapur', 'Resep Hemat', 'Camilan', 'Minuman Segar', 'Peralatan Masak', 'Teknik Memasak' ),
                'education' => array( 'Beasiswa', 'Teknik belajar', 'Persiapan ujian', 'Pilihan kampus', 'Pendidikan vokasi', 'Perencanaan karier', 'Kuliah daring', 'Bahasa asing', 'Kegiatan sekolah', 'Biaya pendidikan' ),
                'technology' => array( 'Aplikasi', 'Kecerdasan buatan', 'Privasi digital', 'Ponsel', 'Komputer', 'Jaringan rumah', 'Pemrograman', 'Komputasi awan', 'Pemecahan masalah', 'Rumah pintar' ),
                'health' => array( 'Gizi', 'Aktivitas fisik', 'Tidur', 'Kesehatan mental', 'Pencegahan penyakit', 'Perawatan kulit', 'Kesehatan gigi', 'Kesehatan lansia', 'Kesehatan keluarga', 'Postur tubuh' ),
                'finance' => array( 'Anggaran keluarga', 'Tabungan', 'Rekening bank', 'Kartu dan pembayaran', 'Pinjaman', 'Investasi', 'Dana pensiun', 'Asuransi', 'Pajak', 'Dana darurat' ),
                'business' => array( 'Merintis usaha', 'Rencana bisnis', 'Penjualan', 'Pemasaran digital', 'Toko daring', 'Manajemen tim', 'Akuntansi', 'Layanan pelanggan', 'Logistik', 'Kerja lepas' ),
                'travel' => array( 'Destinasi', 'Rencana perjalanan', 'Penerbangan', 'Penginapan', 'Perjalanan kereta', 'Bagasi', 'Visa', 'Liburan keluarga', 'Wisata lokal', 'Anggaran perjalanan' ),
                'lifestyle' => array( 'Menata rumah', 'Dekorasi', 'Mode', 'Perawatan diri', 'Hobi', 'Kehidupan keluarga', 'Kebiasaan harian', 'Gaya hidup berkelanjutan', 'Kerajinan tangan', 'Perayaan' ),
                'gardening' => array( 'Kebun balkon', 'Menanam sayuran', 'Perawatan tanaman', 'Tanah dan kompos', 'Hama dan penyakit', 'Alat berkebun', 'Penyiraman', 'Tanaman hias dalam ruangan', 'Pohon buah', 'Bunga' ),
                'news' => array( 'Berita daerah', 'Nasional', 'Internasional', 'Politik', 'Ekonomi', 'Sains', 'Teknologi', 'Budaya', 'Olahraga', 'Cek fakta' ),
                'automotive' => array( 'Membeli mobil', 'Mobil bekas', 'Perawatan kendaraan', 'Mesin', 'Ban', 'Rem', 'Kendaraan listrik', 'Konsumsi bahan bakar', 'Keselamatan berkendara', 'Aksesori' ),
                'real-estate' => array( 'Membeli rumah', 'Menjual properti', 'Sewa rumah', 'Kredit pemilikan rumah', 'Harga rumah', 'Kawasan hunian', 'Inspeksi rumah', 'Renovasi', 'Properti komersial', 'Pengelolaan properti' ),
                'gaming' => array( 'Gim PC', 'Konsol', 'Gim seluler', 'Ulasan gim', 'Panduan misi', 'Gim strategi', 'Gim multipemain', 'Olahraga elektronik', 'Aksesori gim', 'Rilis terbaru' ),
                '_default'   => array( 'Panduan Lengkap', 'Tutorial Praktis', 'Perbandingan', 'Tips & Trik', 'Sumber Daya', 'Tanya Jawab', 'Tren Terbaru', 'Dasar-Dasar' ),
            ),
            'ar' => array(
                'food'       => array( 'وجبات سريعة', 'وصفات صحية', 'المخبوزات والحلويات', 'تجهيز الوجبات', 'فطور الصباح', 'أطباق نباتية', 'الشوربات', 'القلاية الهوائية', 'التوابل والمطبخ', 'وصفات اقتصادية', 'مقبلات خفيفة', 'مشروبات وعصائر', 'أدوات المطبخ', 'أساسيات الطهي' ),
                'education' => array( 'المنح الدراسية', 'أساليب المذاكرة', 'الاستعداد للامتحانات', 'القبول الجامعي', 'التدريب المهني', 'اختيار التخصص', 'التعليم عن بعد', 'تعلم اللغات', 'الحياة المدرسية', 'تكاليف الدراسة' ),
                'technology' => array( 'التطبيقات', 'الذكاء الاصطناعي', 'الخصوصية الرقمية', 'الهواتف الذكية', 'الحواسيب', 'الشبكات المنزلية', 'البرمجة', 'الحوسبة السحابية', 'حل المشكلات التقنية', 'المنزل الذكي' ),
                'health' => array( 'التغذية', 'النشاط البدني', 'النوم', 'الصحة النفسية', 'الوقاية', 'العناية بالبشرة', 'صحة الفم والأسنان', 'صحة كبار السن', 'صحة الأسرة', 'وضعية الجسم' ),
                'finance' => array( 'ميزانية الأسرة', 'الادخار', 'الحسابات المصرفية', 'البطاقات والمدفوعات', 'القروض', 'الاستثمار', 'التقاعد', 'التأمين', 'الضرائب', 'صندوق الطوارئ' ),
                'business' => array( 'تأسيس الشركات', 'خطط العمل', 'المبيعات', 'التسويق الرقمي', 'التجارة الإلكترونية', 'إدارة الفرق', 'المحاسبة', 'خدمة العملاء', 'الخدمات اللوجستية', 'العمل الحر' ),
                'travel' => array( 'وجهات السفر', 'برامج الرحلات', 'الطيران', 'الإقامة', 'السفر بالقطار', 'الأمتعة', 'التأشيرات', 'السفر العائلي', 'السياحة المحلية', 'ميزانية السفر' ),
                'lifestyle' => array( 'تنظيم المنزل', 'الديكور', 'الأزياء', 'العناية الشخصية', 'الهوايات', 'الحياة الأسرية', 'العادات اليومية', 'الحياة المستدامة', 'الأشغال اليدوية', 'المناسبات' ),
                'gardening' => array( 'زراعة الشرفات', 'زراعة الخضروات', 'العناية بالنباتات', 'التربة والسماد', 'الآفات والأمراض', 'أدوات البستنة', 'الري', 'النباتات الداخلية', 'أشجار الفاكهة', 'الزهور' ),
                'news' => array( 'أخبار محلية', 'أخبار وطنية', 'أخبار دولية', 'السياسة', 'الاقتصاد', 'العلوم', 'التكنولوجيا', 'الثقافة', 'الرياضة', 'التحقق من الأخبار' ),
                'automotive' => array( 'شراء السيارات', 'السيارات المستعملة', 'صيانة السيارات', 'المحركات', 'الإطارات', 'المكابح', 'السيارات الكهربائية', 'استهلاك الوقود', 'السلامة المرورية', 'الإكسسوارات' ),
                'real-estate' => array( 'شراء المنازل', 'بيع العقارات', 'الإيجارات', 'التمويل العقاري', 'أسعار المساكن', 'الأحياء السكنية', 'فحص المنازل', 'الترميم', 'العقارات التجارية', 'إدارة الأملاك' ),
                'gaming' => array( 'ألعاب الحاسوب', 'أجهزة الألعاب', 'ألعاب الهاتف', 'مراجعات الألعاب', 'أدلة المهام', 'ألعاب الاستراتيجية', 'الألعاب الجماعية', 'الرياضات الإلكترونية', 'ملحقات الألعاب', 'الإصدارات الجديدة' ),
                '_default'   => array( 'أدلة شاملة', 'شروحات عملية', 'مقارنات', 'نصائح مفيدة', 'موارد وقوائم', 'أسئلة شائعة', 'اتجاهات حديثة', 'أساسيات' ),
            ),
            'ur' => array(
                'food'       => array( 'فوری کھانے', 'صحت بخش تراکیب', 'بیکنگ اور روٹی', 'ہفتہ وار کھانوں کی تیاری', 'ناشتے کی تراکیب', 'سبزیوں کے پکوان', 'سوپ اور یخنی', 'ایئر فرائر پکوان', 'مسالحہ جات اور کچن', 'کم بجٹ کھانے', 'ہلکے پھلکے اسنیکس', 'مشروبات', 'کچن کے برتن اور آلات', 'پکانے کے بنیادی طریقے' ),
                'technology' => array( 'رہنما گائیڈز', 'مصنوعی ذہانت', 'سافٹ ویئر اور ایپس', 'سائبر سیکیورٹی', 'اسمارٹ فونز', 'لیپ ٹاپ اور کمپیوٹر', 'کلاؤڈ اور ہوسٹنگ', 'جائزے اور موازنہ', 'ٹیکنالوجی کی وضاحت', 'پیداواری اوزار', 'انٹرنیٹ اور وائی فائی', 'مسائل کا حل' ),
                'education'  => array( 'اسکالرشپس', 'مطالعہ کے طریقے', 'امتحانات کی تیاری', 'ملازمتیں اور کیریئر', 'داخلہ رہنمائی', 'آن لائن کورسز', 'یونیورسٹی گائیڈز', 'انٹرنشپ', 'تحقیقی تحریر', 'زبانوں کی تعلیم', 'سی وی اور انٹرویو', 'عملی مہارتیں' ),
                'health' => array( 'غذا اور غذائیت', 'جسمانی سرگرمی', 'نیند', 'ذہنی صحت', 'بیماریوں سے بچاؤ', 'جلد کی دیکھ بھال', 'دانتوں کی صحت', 'بزرگوں کی صحت', 'خاندانی صحت', 'بیٹھنے کے درست طریقے' ),
                'finance' => array( 'گھریلو بجٹ', 'بچت', 'بینک اکاؤنٹس', 'کارڈ اور ادائیگیاں', 'قرضے', 'سرمایہ کاری', 'ریٹائرمنٹ', 'بیمہ', 'ٹیکس', 'ہنگامی اخراجات' ),
                'business' => array( 'کاروبار کا آغاز', 'کاروباری منصوبہ بندی', 'فروخت', 'ڈیجیٹل مارکیٹنگ', 'آن لائن تجارت', 'ٹیم کی قیادت', 'حساب کتاب', 'صارفین کی خدمت', 'سامان کی ترسیل', 'فری لانسنگ' ),
                'travel' => array( 'سیاحتی مقامات', 'سفر کی منصوبہ بندی', 'ہوائی سفر', 'رہائش', 'ریل کا سفر', 'سفری سامان', 'ویزے', 'خاندان کے ساتھ سفر', 'مقامی سیاحت', 'سفر کا بجٹ' ),
                'lifestyle' => array( 'گھر کی ترتیب', 'گھر کی سجاوٹ', 'فیشن', 'ذاتی نگہداشت', 'مشاغل', 'خاندانی زندگی', 'روزمرہ کی عادات', 'ماحول دوست زندگی', 'دست کاری', 'تقریبات' ),
                'gardening' => array( 'بالکونی میں باغبانی', 'سبزیوں کی کاشت', 'پودوں کی دیکھ بھال', 'مٹی اور کھاد', 'کیڑے اور بیماریاں', 'باغبانی کے اوزار', 'آب پاشی', 'گھریلو پودے', 'پھل دار درخت', 'پھول' ),
                'news' => array( 'مقامی خبریں', 'ملکی خبریں', 'عالمی خبریں', 'سیاست', 'معیشت', 'سائنس', 'ٹیکنالوجی', 'ثقافت', 'کھیل', 'حقائق کی جانچ' ),
                'automotive' => array( 'گاڑی کی خریداری', 'استعمال شدہ گاڑیاں', 'گاڑی کی دیکھ بھال', 'انجن', 'ٹائر', 'بریک', 'الیکٹرک گاڑیاں', 'ایندھن کی کھپت', 'سڑک پر حفاظت', 'گاڑی کے لوازمات' ),
                'real-estate' => array( 'گھر کی خریداری', 'جائیداد کی فروخت', 'کرایہ داری', 'گھر کے لیے قرض', 'مکانات کی قیمتیں', 'رہائشی علاقے', 'گھر کا معائنہ', 'مرمت اور تزئین', 'تجارتی املاک', 'جائیداد کا انتظام' ),
                'gaming' => array( 'کمپیوٹر گیمز', 'گیمنگ کنسول', 'موبائل گیمز', 'گیمز پر تبصرے', 'مشن مکمل کرنے کے طریقے', 'حکمت عملی کے کھیل', 'ملٹی پلیئر گیمز', 'ای اسپورٹس', 'گیمنگ کے لوازمات', 'نئی گیمز' ),
                '_default'   => array( 'مکمل رہنمائی', 'عملی طریقہ کار', 'موازنہ اور جائزے', 'اہم مشورے', 'چیک لسٹ اور وسائل', 'اکثر پوچھے گئے سوالات', 'بنیادی معلومات', 'جدید رجحانات' ),
            ),
        );
    }

    /** Ordered labels and descriptions shared by preview, offline pages, Writer and Autopilot. */
    public static function category_catalog( $niche, $lang, $topic = '' ) {
        $niches = class_exists( 'UASK_Niche_Blueprints' ) ? UASK_Niche_Blueprints::get_niches() : array();
        if ( empty( $niches ) && class_exists( 'UASK_Site_Profile' ) ) {
            $all_specs = (array) ( UASK_Site_Profile::catalog()['niches'] ?? array() );
            foreach ( $all_specs as $nk => $cfg ) {
                $cat_map = array();
                foreach ( (array) ( $cfg['categories'] ?? array() ) as $cn ) {
                    $cat_map[ $cn ] = self::format_localized_category_desc( 'en', $cn );
                }
                $niches[ $nk ] = array( 'categories' => $cat_map );
            }
        }
        if ( ! isset( $niches[ $niche ], self::get_supported_languages()[ $lang ] ) ) {
            return array();
        }
        $custom = 'custom' === $niche;
        $topic = self::clean_label( $topic );
        if ( $custom && '' === $topic ) { return array(); }
        if ( 'en' === $lang && ! $custom ) { return $niches[ $niche ]['categories']; }
        $names = 'en' === $lang ? array_keys( $niches[ $niche ]['categories'] )
            : ( self::get_localized_categories_map()[ $lang ][ $custom ? '_default' : $niche ] ?? array() );
        $out = array();
        foreach ( $names as $name ) {
            $label = $custom ? $topic . ' — ' . $name : $name;
            $out[ $label ] = self::format_localized_category_desc( $lang, $label );
        }
        return $out;
    }

    public static function clean_label( $label ) {
        if ( ! is_string( $label ) ) { return ''; }
        return trim( preg_replace( '/[\s\p{Z}]+/u', ' ', sanitize_text_field( $label ) ) );
    }

    public static function label_key( $label ) {
        $label = self::clean_label( html_entity_decode( $label, ENT_QUOTES, 'UTF-8' ) );
        if ( class_exists( 'Normalizer' ) ) { $label = Normalizer::normalize( $label ) ?: $label; }
        $label = preg_replace( '/[\x{200b}\x{200e}\x{200f}\x{feff}\x{0640}]/u', '', $label );
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( $label, 'UTF-8' ) : strtolower( $label );
    }

    /**
     * Native-language category description format strings (%s = category title).
     *
     * @return array
     */
    public static function get_category_desc_templates() {
        return array(
            'en' => 'Practical guides, step-by-step explainers, and useful resources on %s.',
            'es' => 'Guías prácticas, tutoriales paso a paso y consejos útiles sobre %s.',
            'fr' => 'Guides pratiques, tutoriels détaillés et conseils utiles sur %s.',
            'it' => 'Guide pratiche, tutorial passo-passo e risorse utili su %s.',
            'de' => 'Praxisnahe Anleitungen, Grundlagen und Tipps rund um %s.',
            'pt' => 'Guias práticos, tutoriais passo a passo e dicas sobre %s.',
            'tr' => '%s hakkında pratik rehberler, adım adım anlatımlar ve yararlı kaynaklar.',
            'id' => 'Panduan praktis, tutorial lengkap, dan tips bermanfaat seputar %s.',
            'ar' => 'أدلة عملية وشروحات مبسطة وموارد مفيدة حول %s.',
            'ur' => '%s سے متعلق عملی رہنمائی، مفید مشورے اور تفصیلی معلومات۔',
        );
    }

    /**
     * Build a clean localized category description for any non-English category label.
     *
     * @param string $lang      Language code.
     * @param string $cat_label Category name.
     * @return string
     */
    public static function format_localized_category_desc( $lang, $cat_label ) {
        $tpls = self::get_category_desc_templates();
        $tpl  = $tpls[ $lang ] ?? $tpls['en'];
        return sprintf( $tpl, trim( (string) $cat_label ) );
    }

    /**
     * Build 1 localized starter showcase article for non-English sites.
     */
    public static function build_localized_showcase_post( $lang, $vars ) {
        $site  = esc_html( $vars['site'] );
        $angle = esc_html( $vars['angle'] );
        $cat   = esc_html( $vars['cat'] );
        $about = esc_url( home_url( '/about-us/' ) );
        $cont  = esc_url( home_url( '/contact-us/' ) );

        $templates = array(
            'es' => array(
                'title' => "[Plantilla Inicial] Guía Completa sobre {$vars['angle']} ({$vars['cat']})",
                'ex'    => "Plantilla de formato inicial con resumen, tabla comparativa, listas, preguntas frecuentes y enlaces internos.",
                'body'  => "<p><em>[Nota del editor: Reemplaza este borrador de ejemplo con tu artículo original antes de publicarlo.]</em></p>"
                    . "<p>Quienes buscan información sobre <strong>{$angle}</strong> necesitan respuestas claras desde el primer párrafo.</p>"
                    . "<blockquote><strong>Resumen Rápido:</strong> Utiliza subtítulos <code>H2/H3/H4</code> claros (sin añadir otro <code>H1</code> ni índice manual, ya que el tema lo crea automáticamente) y enlaza páginas internas de <a href=\"{$about}\">{$site}</a>.</blockquote>"
                    . "<h2>1. Panorama General en {$cat}</h2><p>Explica los conceptos esenciales de manera directa y ordenada.</p>"
                    . "<h3>Requisitos Clave</h3><ul><li><strong>Primer paso:</strong> Verifica siempre las fuentes oficiales.</li><li><strong>Herramientas útiles:</strong> Prepara listas claras para el lector.</li></ul>"
                    . "<h4>Detalle Técnico (H4)</h4><p>Usa encabezados H4 para aclaraciones específicas.</p>"
                    . "<h2>2. Tabla Comparativa</h2><table><thead><tr><th>Nivel</th><th>Ideal Para</th><th>Tiempo</th></tr></thead><tbody><tr><td>Inicial</td><td>Principiantes en {$cat}</td><td>20 min</td></tr><tr><td>Avanzado</td><td>Optimización continua</td><td>Variable</td></tr></tbody></table>"
                    . "<h2>3. Lista Paso a Paso</h2><ol><li>Confirma los requisitos previos.</li><li>Aplica el procedimiento paso a paso.</li><li>Añade enlaces internos relacionados.</li></ol>"
                    . "<h2>4. Preguntas Frecuentes</h2><h3>¿Dónde enviar sugerencias o correcciones?</h3><p>Puedes escribirnos desde la página de <a href=\"{$cont}\">Contacto</a>.</p>",
            ),
            'fr' => array(
                'title' => "[Modèle de Départ] Guide Pratique : {$vars['angle']} ({$vars['cat']})",
                'ex'    => "Brouillon de démonstration avec résumé, tableau comparatif, listes, FAQ et liens internes.",
                'body'  => "<p><em>[Note : Remplacez ce brouillon par votre article original avant publication.]</em></p>"
                    . "<p>Les lecteurs qui recherchent <strong>{$angle}</strong> attendent des réponses claires dès les premières lignes.</p>"
                    . "<blockquote><strong>En bref :</strong> Structurez votre texte avec <code>H2/H3/H4</code> (le sommaire est généré automatiquement par le thème) et ajoutez des liens vers <a href=\"{$about}\">{$site}</a>.</blockquote>"
                    . "<h2>1. L’essentiel sur {$cat}</h2><p>Présentez les bases avec pédagogie.</p>"
                    . "<h3>Points Clés</h3><ul><li>Vérifiez les informations officielles.</li><li>Utilisez des exemples concrets.</li></ul><h4>Précision Utile (H4)</h4><p>Détail complémentaire pour les lecteurs.</p>"
                    . "<h2>2. Tableau Récapitulatif</h2><table><thead><tr><th>Option</th><th>Public</th><th>Durée</th></tr></thead><tbody><tr><td>Débutant</td><td>Découverte de {$cat}</td><td>20 min</td></tr><tr><td>Avancé</td><td>Pratique régulière</td><td>Continu</td></tr></tbody></table>"
                    . "<h2>3. Étapes Clés</h2><ol><li>Préparer les éléments.</li><li>Appliquer la méthode.</li><li>Relier vos articles internes.</li></ol>"
                    . "<h2>4. Questions Fréquentes</h2><h3>Comment contacter la rédaction ?</h3><p>Via notre page <a href=\"{$cont}\">Contact</a>.</p>",
            ),
            'it' => array(
                'title' => "[Bozza Iniziale] Guida Completa su {$vars['angle']} ({$vars['cat']})",
                'ex'    => "Bozza di esempio con riepilogo, tabella comparativa, elenchi, FAQ e link interni.",
                'body'  => "<p><em>[Nota: Sostituisci questa bozza con il tuo articolo originale prima di pubblicare.]</em></p>"
                    . "<p>Chi cerca guide su <strong>{$angle}</strong> desidera indicazioni chiare fin dal primo paragrafo.</p>"
                    . "<blockquote><strong>In sintesi:</strong> Usa titoli <code>H2/H3/H4</code> (l'indice è automatico nel tema) e inserisci link interni verso <a href=\"{$about}\">{$site}</a>.</blockquote>"
                    . "<h2>1. Panoramica su {$cat}</h2><p>Spiega i concetti fondamentali in modo ordinato.</p>"
                    . "<h3>Punti Principali</h3><ul><li>Controlla sempre fonti ufficiali.</li><li>Aggiungi esempi pratici.</li></ul><h4>Dettaglio Tecnico (H4)</h4><p>Approfondimento specifico sotto H3.</p>"
                    . "<h2>2. Tabella di Confronto</h2><table><thead><tr><th>Livello</th><th>Adatto a</th><th>Tempo</th></tr></thead><tbody><tr><td>Base</td><td>Chi inizia in {$cat}</td><td>20 min</td></tr><tr><td>Avanzato</td><td>Ottimizzazione</td><td>Continuo</td></tr></tbody></table>"
                    . "<h2>3. Procedura Passo-Passo</h2><ol><li>Verifica i requisiti.</li><li>Segui i passaggi.</li><li>Collega altri articoli del sito.</li></ol>"
                    . "<h2>4. Domande Frequenti</h2><h3>Come inviare segnalazioni?</h3><p>Dalla nostra pagina <a href=\"{$cont}\">Contatti</a>.</p>",
            ),
            'ur' => array(
                'title' => "[ابتدائی نمونہ] {$vars['angle']} کے لیے مکمل رہنمائی ({$vars['cat']})",
                'ex'    => "خلاصہ، تقابلی جدول، فہرست، سوالات و جوابات اور اندرونی لنکس پر مشتمل نمونہ ڈرافٹ۔",
                'body'  => "<p><em>[نوٹ: شائع کرنے سے پہلے اس نمونہ ڈرافٹ کو اپنے اصل تحقیقی مضمون سے تبدیل کریں۔]</em></p>"
                    . "<p><strong>{$angle}</strong> کے بارے میں پڑھنے والے قارئین کو پہلے ہی پیراگراف میں واضح اور عملی جواب درکار ہوتا ہے۔</p>"
                    . "<blockquote><strong>مختصر خلاصہ:</strong> مضمون میں واضح <code>H2/H3/H4</code> عنوانات استعمال کریں (تھیم خودکار فہرست بنا دے گا) اور <a href=\"{$about}\">{$site}</a> کے متعلقہ صفحات کے اندرونی لنکس شامل کریں۔</blockquote>"
                    . "<h2>1. {$cat} کا بنیادی تعارف</h2><p>موضوع کے اہم نکات کو آسان اور سادہ اردو میں بیان کریں۔</p>"
                    . "<h3>اہم تقاضے</h3><ul><li>مستند ذرائع سے تصدیق کریں۔</li><li>عملی مثالیں شامل کریں۔</li></ul><h4>اضافی تفصیل (H4)</h4><p>ذیلی نکتے کی مختصر وضاحت۔</p>"
                    . "<h2>2. تقابلی جدول</h2><table><thead><tr><th>درجہ</th><th>کس کے لیے موزوں</th><th>وقت</th></tr></thead><tbody><tr><td>بنیادی</td><td>نئے قارئین ({$cat})</td><td>20 منٹ</td></tr><tr><td>ماہر</td><td>مسلسل بہتری</td><td>مسلسل</td></tr></tbody></table>"
                    . "<h2>3. مرحلہ وار طریقہ کار</h2><ol><li>ضروری معلومات جمع کریں۔</li><li>ترتیب وار عمل کریں۔</li><li>دیگر مضامین سے اندرونی لنکس جوڑیں۔</li></ol>"
                    . "<h2>4. اکثر پوچھے گئے سوالات</h2><h3>رابطہ یا تصحیح کیسے بھیجیں؟</h3><p>آپ ہمارے <a href=\"{$cont}\">رابطہ صفحہ</a> کے ذریعے پیغام بھیج سکتے ہیں۔</p>",
            ),
        );

        if ( isset( $templates[ $lang ] ) ) {
            $t = $templates[ $lang ];
            return array(
                'title'   => $t['title'],
                'slug'    => 'starter-guide-template',
                'excerpt' => $t['ex'],
                'content' => $t['body'],
            );
        }

        // Clean localized fallback for de, pt, tr, id, ar sharing clear structured layout.
        return array(
            'title'   => "[Starter] {$vars['angle']} ({$vars['cat']})",
            'slug'    => 'starter-guide-template',
            'excerpt' => "{$vars['angle']} — {$vars['cat']}",
            'content' => "<p><strong>{$angle}</strong> — {$cat}.</p>"
                . "<blockquote><strong>Summary:</strong> Use <code>H2/H3/H4</code> headings and internal links to <a href=\"{$about}\">{$site}</a>.</blockquote>"
                . "<h2>1. Overview ({$cat})</h2><p>Provide direct, well-structured guidance.</p>"
                . "<h3>Key Points</h3><ul><li>Verify official sources.</li><li>Add practical steps.</li></ul><h4>Detail (H4)</h4><p>Supporting note.</p>"
                . "<h2>2. Comparison</h2><table><thead><tr><th>Stage</th><th>Focus</th></tr></thead><tbody><tr><td>Step 1</td><td>Basics</td></tr><tr><td>Step 2</td><td>Practice</td></tr></tbody></table>"
                . "<h2>3. Checklist</h2><ol><li>Review details.</li><li>Link related guides.</li></ol>"
                . "<h2>4. FAQ</h2><h3>Contact</h3><p><a href=\"{$cont}\">{$site}</a></p>",
        );
    }
}
