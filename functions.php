<?php
// Modul Auto-Update Tema dari GitHub
$furnihub_github_updater = get_template_directory() . '/inc/github-updater.php';
if ( file_exists( $furnihub_github_updater ) ) {
    require_once $furnihub_github_updater;
}

// Modul Rating & Injeksi Ulasan Neuromarketing
$furnihub_review_injector = get_template_directory() . '/inc/review-injector.php';
if ( file_exists( $furnihub_review_injector ) ) {
    require_once $furnihub_review_injector;
}

function furnihub_enqueue_scripts() {
    $tw_path    = get_template_directory() . '/assets/css/tailwind.min.css';
    $tw_ver     = file_exists($tw_path) ? (string) filemtime($tw_path) : '1.0.6';
    $style_path = get_stylesheet_directory() . '/style.css';
    $style_ver  = file_exists($style_path) ? (string) filemtime($style_path) : '1.0.6';

    wp_enqueue_style('furnihub-tailwind', get_template_directory_uri() . '/assets/css/tailwind.min.css', array(), $tw_ver);
    wp_enqueue_style('fontawesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), null);
    wp_enqueue_style('furnihub-style', get_stylesheet_uri(), array('furnihub-tailwind'), $style_ver);
    // Google Fonts - display=swap untuk Core Web Vitals
    wp_enqueue_style('google-fonts-inter', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap', array(), null);
}
add_action('wp_enqueue_scripts', 'furnihub_enqueue_scripts');

// Defer CSS eksternal (FontAwesome & Google Fonts) agar tidak menahan render awal (FCP/LCP)
add_filter('style_loader_tag', function( $html, $handle, $href, $media ) {
    if ( is_admin() ) return $html;
    if ( in_array($handle, array('fontawesome', 'google-fonts-inter'), true) ) {
        $safe_href = esc_url($href);
        return '<link rel="stylesheet" id="' . esc_attr($handle) . '-css" href="' . $safe_href . '" media="print" onload="this.media=\'all\'">'
             . '<noscript><link rel="stylesheet" href="' . $safe_href . '"></noscript>' . "\n";
    }
    return $html;
}, 10, 4);

// Bersihkan skrip bawaan WP & WooCommerce yang tidak terpakai agar PageSpeed Mobile optimal
add_action('init', function() {
    if ( is_admin() ) return;
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
    remove_action('wp_head', 'rest_output_link_wp_head');
    remove_action('wp_head', 'wp_shortlink_wp_head');
});

add_action('wp_enqueue_scripts', function() {
    if ( is_admin() ) return;

    if ( ! is_user_logged_in() ) {
        wp_dequeue_style('dashicons');
    }

    if ( ! is_singular('post') && ! is_page() ) {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('global-styles');
        wp_dequeue_style('classic-theme-styles');
    }

    wp_dequeue_style('wc-blocks-style');
    wp_dequeue_style('wc-blocks-vendors-style');

    $is_checkout_flow = ( function_exists('is_cart') && is_cart() )
        || ( function_exists('is_checkout') && is_checkout() )
        || ( function_exists('is_account_page') && is_account_page() );

    if ( ! furnihub_is_cart_enabled() && ! $is_checkout_flow ) {
        wp_dequeue_style('woocommerce-general');
        wp_dequeue_style('woocommerce-layout');
        wp_dequeue_style('woocommerce-smallscreen');
        wp_dequeue_style('woocommerce-inline');
        wp_dequeue_script('wc-cart-fragments');
        wp_dequeue_script('wc-add-to-cart');
        wp_dequeue_script('woocommerce');
        wp_dequeue_script('jquery-blockui');
        wp_dequeue_script('js-cookie');
        wp_dequeue_script('sourcebuster-js');
        wp_dequeue_script('wc-order-attribution');
    }
}, 99);

// Tambahkan preconnect & preload CSS + gambar utama (LCP) untuk kunjungan pertama super cepat
add_action('wp_head', function() {
    $tw_path = get_template_directory() . '/assets/css/tailwind.min.css';
    $tw_ver  = file_exists($tw_path) ? (string) filemtime($tw_path) : '1.0.6';
    echo '<link rel="preload" as="style" href="' . esc_url(get_template_directory_uri() . '/assets/css/tailwind.min.css?ver=' . $tw_ver) . '">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>' . "\n";

    $preload_url    = '';
    $preload_srcset = '';
    $preload_sizes  = '(max-width: 768px) 100vw, 50vw';

    if ( function_exists('is_singular') && is_singular('product') ) {
        $prod_id  = get_queried_object_id();
        $thumb_id = $prod_id ? get_post_thumbnail_id($prod_id) : 0;
        if ( $thumb_id ) {
            $preload_url    = wp_get_attachment_image_url($thumb_id, 'large');
            $preload_srcset = wp_get_attachment_image_srcset($thumb_id, 'large');
        }
    } elseif ( is_front_page() ) {
        $hero_img = get_option('furnihub_hero_image', '');
        if ( ! empty($hero_img) ) {
            $preload_url   = $hero_img;
            $preload_sizes = '100vw';
        } elseif ( class_exists('WooCommerce') ) {
            $first_home = get_posts(array('post_type' => 'product', 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'publish'));
            if ( ! empty($first_home[0]) ) {
                $thumb_id = get_post_thumbnail_id($first_home[0]);
                if ( $thumb_id ) {
                    $preload_url    = wp_get_attachment_image_url($thumb_id, 'medium_large');
                    $preload_srcset = wp_get_attachment_image_srcset($thumb_id, 'medium_large');
                    $preload_sizes  = '(max-width: 640px) 50vw, 25vw';
                }
            }
        }
    } elseif ( function_exists('is_shop') && ( is_shop() || is_product_taxonomy() ) ) {
        global $wp_query;
        if ( ! empty($wp_query->posts[0]) ) {
            $thumb_id = get_post_thumbnail_id($wp_query->posts[0]->ID);
            if ( $thumb_id ) {
                $preload_url    = wp_get_attachment_image_url($thumb_id, 'medium_large');
                $preload_srcset = wp_get_attachment_image_srcset($thumb_id, 'medium_large');
                $preload_sizes  = '(max-width: 640px) 50vw, 25vw';
            }
        }
    }

    if ( $preload_url ) {
        echo '<link rel="preload" as="image" href="' . esc_url($preload_url) . '"';
        if ( $preload_srcset ) {
            echo ' imagesrcset="' . esc_attr($preload_srcset) . '" imagesizes="' . esc_attr($preload_sizes) . '"';
        }
        echo ' fetchpriority="high">' . "\n";
    }
}, 1);

function furnihub_theme_setup() {
    add_theme_support('woocommerce');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array(
        'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'
    ));

    // Register Menu Locations
    register_nav_menus(array(
        'secondary_header_menu' => 'Menu Bawah Header (Sub-Navigasi)'
    ));
}
add_action('after_setup_theme', 'furnihub_theme_setup');

add_action('wp_head', function() {
    // === CRITICAL CSS INLINE: Render instan tanpa blokir JS ===
    ?>
    <style id="furnihub-critical-css">
        /* Base typography & body */
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        body { margin: 0; padding: 0; background-color: #f9fafb; color: #1f2937; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; -webkit-font-smoothing: antialiased; }
        
        /* Container defaults */
        .max-w-7xl { max-width: 80rem; margin-left: auto; margin-right: auto; }
        .mx-auto { margin-left: auto; margin-right: auto; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        
        /* Sticky Header instant rendering */
        nav.sticky { position: sticky; top: 0; z-index: 50; background-color: #ffffff; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
        nav .flex { display: flex; }
        nav .justify-between { justify-content: space-between; }
        nav .items-center { align-items: center; }
        nav .h-16 { height: 4rem; }
        
        /* Prevent giant logo on load */
        .furnihub-logo-img, img.furnihub-logo-img { max-height: 40px !important; height: 36px !important; width: auto !important; object-fit: contain !important; display: inline-block !important; }
        
        /* Global utility hide-scrollbar */
        .hide-scrollbar::-webkit-scrollbar, .no-scrollbar::-webkit-scrollbar { display: none !important; width: 0 !important; height: 0 !important; }
        .hide-scrollbar, .no-scrollbar { -ms-overflow-style: none !important; scrollbar-width: none !important; }
        
        /* Image responsiveness fallback to prevent overflow before CSS loads */
        img { max-width: 100%; height: auto; }
        a { text-decoration: none; color: inherit; }

        /* Ensure back arrow buttons NEVER appear on PC / Desktop */
        @media (min-width: 1024px) {
            .furnihub-back-btn,
            .furnihub-back-btn-tablet,
            .lg\:hidden {
                display: none !important;
            }
        }
        @media (min-width: 640px) {
            .furnihub-back-btn,
            .sm\:hidden {
                display: none !important;
            }
        }
        @media (max-width: 639px) {
            .hidden.sm\:flex,
            .furnihub-back-btn-tablet {
                display: none !important;
            }
        }

        /* Instant Image Skeleton Shimmer */
        @keyframes furnihubShimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .furnihub-img-skeleton {
            background: linear-gradient(90deg, #f3f4f6 25%, #e5e7eb 50%, #f3f4f6 75%);
            background-size: 200% 100%;
            animation: furnihubShimmer 1.3s ease-in-out infinite;
        }
        .furnihub-img-skeleton.is-loaded {
            background: #f9fafb;
            animation: none;
        }

        /* Indikator Loading Navigasi Sholawat */
        @keyframes furnihubNavSlide {
            0% { transform: translateX(-120%); }
            100% { transform: translateX(280%); }
        }

        /* Efek Sorotan Halus & Floating Pill WA */
        .furnihub-wa-cta {
            position: relative;
            overflow: hidden;
        }
        .furnihub-wa-shimmer {
            position: absolute;
            top: 0;
            bottom: 0;
            left: -60%;
            width: 45%;
            background: linear-gradient(105deg, transparent 20%, rgba(255, 255, 255, 0.36) 50%, transparent 80%);
            transform: skewX(-18deg);
            pointer-events: none;
            animation: furnihubWaShimmer 4.5s ease-in-out infinite;
        }
        .furnihub-wa-dot {
            position: relative;
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background-color: #86efac;
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.45);
            flex-shrink: 0;
        }
        .furnihub-wa-dot::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            background-color: #bbf7d0;
            animation: furnihubDotPing 2s cubic-bezier(0, 0, 0.2, 1) infinite;
        }
        .furnihub-wa-nudge {
            animation: furnihubWaNudge 0.85s ease-out 1;
        }
        .furnihub-floating-wa-wrap {
            position: fixed;
            right: 16px;
            bottom: 18px;
            z-index: 45;
            display: inline-flex;
            align-items: center;
        }
        .furnihub-floating-wa-wrap.has-bottom-nav {
            bottom: 72px;
        }
        @media (min-width: 1024px) {
            .furnihub-floating-wa-wrap.has-bottom-nav {
                bottom: 22px;
            }
        }
        .furnihub-floating-wa {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 16px;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 13px;
            line-height: 1;
            box-shadow: 0 10px 25px -5px rgba(22, 163, 74, 0.42), 0 4px 10px -2px rgba(0, 0, 0, 0.12);
            transition: transform 0.2s ease, opacity 0.2s ease;
        }
        .furnihub-floating-wa:hover {
            transform: translateY(-2px);
        }
        .furnihub-wa-mascot {
            position: absolute;
            right: 8px;
            bottom: 100%;
            margin-bottom: -5px;
            z-index: 46;
            display: flex;
            align-items: flex-end;
            gap: 4px;
            pointer-events: none;
        }
        .furnihub-wa-mascot.is-desktop {
            right: 6px;
            margin-bottom: -6px;
        }
        .furnihub-wa-mascot.is-floating {
            right: 2px;
            margin-bottom: -5px;
        }
        .furnihub-mascot-bubble {
            background: rgba(255, 255, 255, 0.96);
            color: #065f46;
            border: 1px solid #d1fae5;
            border-radius: 12px 12px 2px 12px;
            padding: 5px 9px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
            margin-bottom: 22px;
            pointer-events: auto;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .furnihub-mascot-close {
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            border: none;
            background: #f3f4f6;
            color: #6b7280;
            font-size: 11px;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }
        .furnihub-mascot-svg {
            width: 58px;
            height: 62px;
            flex-shrink: 0;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.12));
        }
        @media (min-width: 1024px) {
            .furnihub-mascot-svg {
                width: 64px;
                height: 69px;
            }
        }
        .furnihub-mascot-arm {
            transform-box: fill-box;
            transform-origin: center top;
            animation: furnihubPointDown 1.6s ease-in-out infinite;
        }
        @keyframes furnihubPointDown {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(3.5px); }
        }
        @keyframes furnihubWaShimmer {
            0%, 62% { left: -60%; opacity: 0; }
            68% { opacity: 1; }
            96% { left: 130%; opacity: 0.9; }
            100% { left: 130%; opacity: 0; }
        }
        @keyframes furnihubDotPing {
            0% { transform: scale(1); opacity: 0.85; }
            75%, 100% { transform: scale(2.2); opacity: 0; }
        }
        @keyframes furnihubWaNudge {
            0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.55); transform: scale(1); }
            45% { box-shadow: 0 0 0 10px rgba(22, 163, 74, 0); transform: scale(1.018); }
            100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); transform: scale(1); }
        }
    </style>
    <?php
}, 2); // Priority 2, tepat setelah preconnect (priority 1)

/* =========================================================================
 * F. FURNIHUB SEO TEKNIKAL KOMPREHENSIF
 * =========================================================================
 * 1. Meta Description dinamis (Home, Kategori, Single Product, Artikel)
 * 2. Open Graph (OG) Tags lengkap untuk Facebook/WhatsApp preview
 * 3. Twitter Card tags
 * 4. Canonical URL (melindungi dari duplikat konten filter URL)
 * 5. Noindex untuk halaman private (dashboard, login, register)
 * 6. Schema JSON-LD: Organization, BlogPosting, BreadcrumbList
 * ========================================================================= */

/**
 * Helper: Ambil deskripsi SEO terbaik untuk halaman saat ini
 */
function furnihub_get_seo_description( $max_length = 160 ) {
    // Prioritas 1: Deskripsi dari plugin SEO (Yoast / Rank Math)
    // Jika plugin SEO terinstall, biarkan mereka yang handle
    if ( function_exists('wpseo_init') || function_exists('rank_math') ) {
        return '';
    }

    $desc = '';

    if ( is_front_page() ) {
        $desc = get_option('furnihub_hero_subtitle',
            'FurniHub — marketplace furnitur terpercaya yang menghubungkan Anda dengan pengrajin furnitur kayu jati terbaik di Indonesia. Temukan ribuan koleksi meja, kursi, lemari, sofa, dan mebel berkualitas.');

    } elseif ( is_shop() && ! is_product_category() ) {
        $desc = get_option('furnihub_shop_hero_subtitle',
            'Jelajahi ribuan koleksi furnitur dan mebel berkualitas dari pengrajin lokal Indonesia terpercaya. Kursi, meja, lemari, sofa, dan masih banyak lagi di FurniHub.');

    } elseif ( is_product_category() ) {
        $term = get_queried_object();
        if ( $term ) {
            if ( ! empty( $term->description ) ) {
                $desc = $term->description;
            } else {
                $desc = 'Belanja ' . $term->name . ' berkualitas dari pengrajin mebel terpercaya di FurniHub. Temukan koleksi ' . $term->name . ' terbaik dengan harga terjangkau dan kualitas premium.';
            }
        }

    } elseif ( is_singular('product') ) {
        global $product;
        if ( $product ) {
            $raw_desc = $product->get_short_description() ?: $product->get_description();
            $desc = wp_strip_all_tags( $raw_desc );
            if ( empty( $desc ) ) {
                $desc = 'Beli ' . get_the_title() . ' berkualitas di FurniHub. Produk furnitur dari pengrajin mebel terpercaya dengan bahan pilihan, pengerjaan rapi, dan harga terbaik.';
            }
        }

    } elseif ( is_singular('post') ) {
        $desc = get_the_excerpt();
        if ( empty( $desc ) ) {
            $desc = wp_trim_words( strip_shortcodes( get_the_content() ), 28, '...' );
        }
        $desc = wp_strip_all_tags( $desc );

    } elseif ( is_category() || is_tag() || is_tax() ) {
        $term = get_queried_object();
        if ( $term ) {
            $desc = ! empty( $term->description ) ? $term->description :
                'Kumpulan artikel inspirasi dan tips seputar ' . $term->name . ' dari FurniHub — marketplace furnitur terpercaya Indonesia.';
        }

    } elseif ( is_author() ) {
        $seller_id = get_queried_object_id();
        $store_name = get_user_meta( $seller_id, 'store_name', true ) ?: get_the_author_meta( 'display_name', $seller_id );
        $city = furnihub_get_seller_city( $seller_id );
        $desc = 'Etalase toko ' . $store_name . ' dari ' . $city . ' di FurniHub. Temukan koleksi furnitur dan mebel berkualitas langsung dari pengrajin terpercaya.';
    }

    if ( empty( $desc ) ) {
        $desc = get_option('furnihub_hero_subtitle',
            'FurniHub — marketplace furnitur dan mebel berkualitas dari pengrajin lokal terpercaya Indonesia.');
    }

    $desc = trim( preg_replace('/\s+/', ' ', $desc) );
    if ( mb_strlen( $desc ) > $max_length ) {
        $desc = mb_substr( $desc, 0, $max_length - 3 ) . '...';
    }
    return esc_attr( $desc );
}

/**
 * Helper: Ambil URL gambar OG terbaik untuk halaman saat ini
 */
function furnihub_get_og_image_url() {
    $default = get_option('furnihub_hero_image',
        'https://images.unsplash.com/photo-1618220179428-22790b46a0eb?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80');

    if ( is_singular('product') ) {
        $img = get_the_post_thumbnail_url( get_the_ID(), 'large' );
        return $img ?: $default;
    }

    if ( is_singular('post') ) {
        $img = get_the_post_thumbnail_url( get_the_ID(), 'large' );
        return $img ?: $default;
    }

    if ( is_product_category() ) {
        $term = get_queried_object();
        if ( $term ) {
            $thumb_id = get_term_meta( $term->term_id, 'thumbnail_id', true );
            if ( $thumb_id ) {
                return wp_get_attachment_image_url( $thumb_id, 'large' ) ?: $default;
            }
        }
    }

    return $default;
}

/**
 * Helper: Cek apakah halaman saat ini adalah halaman privat/dashboard/transaksional
 * yang TIDAK boleh diindeks oleh mesin pencari dan TIDAK boleh dicache oleh LiteSpeed.
 */
function furnihub_is_private_page() {
    if ( is_admin() ) {
        return false;
    }
    if ( is_page_template('page-buyer-dashboard.php') ||
         is_page_template('page-login-register.php') ) {
        return true;
    }
    if ( is_page() ) {
        $page_id = get_queried_object_id();
        if ( $page_id ) {
            $content = get_post_field('post_content', $page_id);
            if ( has_shortcode($content, 'furnihub_login') ) {
                return true;
            }
            $slug = get_post_field('post_name', $page_id);
            if ( in_array($slug, array('buyer-dashboard', 'dasbor-pembeli', 'akun-saya', 'login', 'daftar', 'keranjang', 'checkout', 'order-received')) ) {
                return true;
            }
        }
    }
    if ( is_user_logged_in() && is_page('akun-saya') ) {
        return true;
    }
    return false;
}

// 1. Integrasi Robots ke WordPress Core (wp_robots)
add_filter('wp_robots', function(array $robots) {
    if ( furnihub_is_private_page() ) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
    }
    return $robots;
});

// 2. Integrasi Robots ke Yoast SEO (wpseo_robots) — Memastikan Yoast selalu set noindex untuk Dashboard
add_filter('wpseo_robots', function( $robots ) {
    if ( furnihub_is_private_page() ) {
        return 'noindex, nofollow';
    }
    return $robots;
});

// 3. Integrasi Yoast SEO Open Graph Image fallback
add_filter('wpseo_opengraph_image', function( $image ) {
    if ( empty($image) ) {
        return furnihub_get_og_image_url();
    }
    return $image;
});

// 4. Integrasi Yoast SEO Schema: Suntikkan AggregateRating ke Schema Produk Yoast
add_filter('wpseo_schema_product', function( $data ) {
    if ( get_option('furnihub_enable_dummy_rating', '1') !== '1' ) {
        return $data;
    }
    if ( is_singular('product') ) {
        $id = get_the_ID();
        $stats = furnihub_get_product_stats($id);
        if ( $stats && empty($data['aggregateRating']) ) {
            $data['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => (string) $stats['rating'],
                'reviewCount' => (string) $stats['count'],
                'bestRating'  => '5',
                'worstRating' => '1',
            ];
        }
    }
    return $data;
});

// 5. Integrasi LiteSpeed Cache: Matikan cache otomatis untuk Dashboard Seller, Buyer, & Halaman Privat
add_action('template_redirect', function() {
    if ( furnihub_is_private_page() ) {
        if ( ! defined('DONOTCACHEPAGE') ) {
            define('DONOTCACHEPAGE', true);
        }
        if ( defined('LSCWP_V') ) {
            do_action('litespeed_control_set_nocache', 'FurniHub Private Dashboard Page');
        }
    }
});

/**
 * Output semua Meta Tags SEO di wp_head
 * (Hanya aktif jika tidak ada plugin SEO seperti Yoast / Rank Math)
 */
add_action('wp_head', 'furnihub_output_seo_meta_tags', 5);
function furnihub_output_seo_meta_tags() {
    // Jika plugin SEO sudah terinstall, jangan duplikat outputnya
    if ( function_exists('wpseo_init') || function_exists('rank_math') || class_exists('RankMath') || class_exists('WPSEO_Options') ) {
        return;
    }

    $site_name  = get_bloginfo('name') ?: 'FurniHub';
    $site_url   = home_url('/');
    $current_url = ( is_ssl() ? 'https://' : 'http://' ) . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

    // Hapus query param yang tidak perlu dari canonical (filter produk murni)
    $canonical_url = $current_url;
    // Untuk halaman shop/kategori dengan filter URL, canonical ke URL bersih
    if ( is_shop() || is_product_category() || is_product_tag() ) {
        $filter_params = array('lokasi', 'min_price', 'max_price');
        $has_filter = false;
        foreach ( $filter_params as $param ) {
            if ( isset( $_GET[$param] ) ) {
                $has_filter = true;
                break;
            }
        }
        if ( $has_filter ) {
            // Canonical ke URL tanpa filter params
            $clean_url = remove_query_arg( $filter_params, $current_url );
            $clean_url = remove_query_arg( array('min_price', 'max_price', 'lokasi'), $clean_url );
            $canonical_url = $clean_url;
        }
    }

    // Tentukan title & type
    $og_type  = 'website';
    $og_title = wp_get_document_title();
    if ( is_singular('post') ) {
        $og_type  = 'article';
    } elseif ( is_singular('product') ) {
        $og_type  = 'product';
    }

    $desc      = furnihub_get_seo_description();
    $og_image  = furnihub_get_og_image_url();
    $tw_handle = get_option('furnihub_social_x', '');
    $tw_site   = $tw_handle && strpos($tw_handle, 'twitter.com') !== false
        ? '@' . basename(rtrim($tw_handle, '/'))
        : '@furnihub_id';

    echo "\n<!-- FurniHub SEO Meta Tags -->\n";

    // Meta Description
    if ( ! empty($desc) ) {
        echo '<meta name="description" content="' . $desc . '">'. "\n";
    }

    // Robots — noindex untuk halaman private (fallback jika Yoast dinonaktifkan)
    $is_private_page = furnihub_is_private_page();
    if ( $is_private_page ) {
        echo '<meta name="robots" content="noindex, nofollow">' . "\n";
    } else {
        echo '<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">' . "\n";
    }

    // Canonical URL
    if ( ! $is_private_page ) {
        // Hapus pagination dari canonical (halaman pertama = URL bersih)
        $page_num = get_query_var('paged');
        if ( $page_num <= 1 && ! is_singular() && ( is_shop() || is_product_category() ) ) {
            $canonical_url = remove_query_arg('paged', $canonical_url);
        }
        echo '<link rel="canonical" href="' . esc_url( $canonical_url ) . '">' . "\n";
    }

    // Pagination Links (rel="prev" dan rel="next")
    if ( ! is_singular() && ! $is_private_page ) {
        global $wp_query;
        $paged_current = max( 1, (int) get_query_var('paged') );
        $max_pages     = (int) $wp_query->max_num_pages;
        if ( $max_pages > 1 ) {
            if ( $paged_current > 1 ) {
                $prev_url = get_pagenum_link( $paged_current - 1 );
                echo '<link rel="prev" href="' . esc_url( $prev_url ) . '">' . "\n";
            }
            if ( $paged_current < $max_pages ) {
                $next_url = get_pagenum_link( $paged_current + 1 );
                echo '<link rel="next" href="' . esc_url( $next_url ) . '">' . "\n";
            }
        }
    }

    // Open Graph
    echo '<meta property="og:locale" content="id_ID">' . "\n";
    echo '<meta property="og:type" content="' . esc_attr($og_type) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($og_title) . '">' . "\n";
    if ( ! empty($desc) ) {
        echo '<meta property="og:description" content="' . $desc . '">' . "\n";
    }
    echo '<meta property="og:url" content="' . esc_url($canonical_url) . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '">' . "\n";
    echo '<meta property="og:image" content="' . esc_url($og_image) . '">' . "\n";
    echo '<meta property="og:image:width" content="1200">' . "\n";
    echo '<meta property="og:image:height" content="630">' . "\n";
    echo '<meta property="og:image:alt" content="' . esc_attr($site_name . ' — Furnitur & Mebel Indonesia') . '">' . "\n";

    // Article-specific OG (untuk postingan blog)
    if ( is_singular('post') ) {
        echo '<meta property="article:published_time" content="' . esc_attr( get_the_date('c') ) . '">' . "\n";
        echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date('c') ) . '">' . "\n";
        $author = get_the_author_meta('display_name');
        if ($author) echo '<meta property="article:author" content="' . esc_attr($author) . '">' . "\n";
        $categories = get_the_category();
        if ( ! empty($categories) ) {
            echo '<meta property="article:section" content="' . esc_attr($categories[0]->name) . '">' . "\n";
        }
    }

    // Twitter Card
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:site" content="' . esc_attr($tw_site) . '">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($og_title) . '">' . "\n";
    if ( ! empty($desc) ) {
        echo '<meta name="twitter:description" content="' . $desc . '">' . "\n";
    }
    echo '<meta name="twitter:image" content="' . esc_url($og_image) . '">' . "\n";
    echo "<!-- / FurniHub SEO Meta Tags -->\n\n";
}

/**
 * Output Schema JSON-LD di wp_head:
 * - Organization (semua halaman)
 * - WebSite + SearchAction (homepage)
 * - BlogPosting (artikel single)
 * - BreadcrumbList (single product & artikel)
 * - ItemList (kategori produk)
 */
add_action('wp_head', 'furnihub_output_schema_jsonld', 8);
function furnihub_output_schema_jsonld() {
    // Jika Yoast/Rank Math sudah handle schema, skip
    if ( function_exists('wpseo_init') || function_exists('rank_math') || class_exists('RankMath') || class_exists('WPSEO_Options') ) {
        return;
    }

    $site_name  = get_bloginfo('name') ?: 'FurniHub';
    $site_url   = home_url('/');
    $og_image   = furnihub_get_og_image_url();
    $ig_url     = get_option('furnihub_social_ig', '');
    $fb_url     = get_option('furnihub_social_fb', '');
    $yt_url     = get_option('furnihub_social_yt', '');

    $social_links = array_values( array_filter([
        $ig_url, $fb_url, $yt_url,
        get_option('furnihub_social_x', ''),
        get_option('furnihub_social_tiktok', ''),
    ]) );

    $schemas = array();

    // --- 1. Organization Schema (semua halaman) ---
    $org_schema = array(
        '@context' => 'https://schema.org',
        '@type'    => 'Organization',
        '@id'      => $site_url . '#organization',
        'name'     => $site_name,
        'url'      => $site_url,
        'logo'     => array(
            '@type' => 'ImageObject',
            'url'   => $og_image,
        ),
        'description' => get_option('furnihub_hero_subtitle',
            'Marketplace furnitur terpercaya yang menghubungkan Anda dengan pengrajin mebel terbaik Indonesia.'),
    );
    if ( ! empty($social_links) ) {
        $org_schema['sameAs'] = array_values( array_filter($social_links) );
    }
    $schemas[] = $org_schema;

    // --- 2. WebSite + SearchAction (homepage saja) ---
    if ( is_front_page() ) {
        $schemas[] = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'WebSite',
            '@id'             => $site_url . '#website',
            'url'             => $site_url,
            'name'            => $site_name,
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => array(
                    '@type'     => 'EntryPoint',
                    'urlTemplate' => $site_url . '?post_type=product&s={search_term_string}',
                ),
                'query-input' => 'required name=search_term_string',
            ),
        );
    }

    // --- 3. BlogPosting Schema (single post artikel blog) ---
    if ( is_singular('post') ) {
        $author_id   = get_the_author_meta('ID');
        $author_name = get_the_author_meta('display_name');
        $post_url    = get_permalink();
        $post_img    = get_the_post_thumbnail_url( get_the_ID(), 'large' ) ?: $og_image;
        $excerpt     = wp_trim_words( wp_strip_all_tags( get_the_excerpt() ?: get_the_content() ), 30, '...' );
        $cats        = get_the_category();

        $blog_schema = array(
            '@context'         => 'https://schema.org',
            '@type'            => 'BlogPosting',
            '@id'              => $post_url . '#article',
            'headline'         => get_the_title(),
            'description'      => $excerpt,
            'url'              => $post_url,
            'datePublished'    => get_the_date('c'),
            'dateModified'     => get_the_modified_date('c'),
            'author'           => array(
                '@type' => 'Person',
                'name'  => $author_name,
                'url'   => get_author_posts_url($author_id),
            ),
            'publisher'        => array(
                '@type' => 'Organization',
                '@id'   => $site_url . '#organization',
                'name'  => $site_name,
                'logo'  => array(
                    '@type' => 'ImageObject',
                    'url'   => $og_image,
                ),
            ),
            'image'            => array(
                '@type' => 'ImageObject',
                'url'   => $post_img,
            ),
            'mainEntityOfPage' => array(
                '@type' => 'WebPage',
                '@id'   => $post_url,
            ),
            'inLanguage'       => 'id',
            'isPartOf'         => array(
                '@type' => 'WebSite',
                '@id'   => $site_url . '#website',
            ),
        );

        if ( ! empty($cats) ) {
            $blog_schema['articleSection'] = $cats[0]->name;
        }

        $tags_list = wp_get_post_tags( get_the_ID(), array('fields' => 'names') );
        if ( ! empty($tags_list) ) {
            $blog_schema['keywords'] = implode(', ', $tags_list);
        }

        $schemas[] = $blog_schema;

        // BreadcrumbList untuk artikel blog
        $breadcrumb_items = array(
            array('@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $site_url),
            array('@type' => 'ListItem', 'position' => 2, 'name' => 'Inspirasi Ruangan', 'item' => $site_url . 'blog/'),
        );
        $pos = 3;
        if ( ! empty($cats) ) {
            $breadcrumb_items[] = array(
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => $cats[0]->name,
                'item'     => get_category_link($cats[0]->term_id),
            );
        }
        $breadcrumb_items[] = array(
            '@type'    => 'ListItem',
            'position' => $pos,
            'name'     => get_the_title(),
            'item'     => $post_url,
        );
        $schemas[] = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $breadcrumb_items,
        );
    }

    // --- 4. BreadcrumbList untuk Single Product ---
    if ( is_singular('product') ) {
        $prod_url  = get_permalink();
        $terms     = get_the_terms( get_the_ID(), 'product_cat' );
        $shop_url  = class_exists('WooCommerce') ? wc_get_page_permalink('shop') : $site_url . 'shop/';

        $breadcrumb_items = array(
            array('@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $site_url),
            array('@type' => 'ListItem', 'position' => 2, 'name' => 'Toko', 'item' => $shop_url),
        );
        $pos = 3;
        if ( ! empty($terms) && ! is_wp_error($terms) ) {
            $cat = $terms[0];
            foreach ( $terms as $t ) {
                if ( $t->parent !== 0 ) { $cat = $t; break; }
            }
            $breadcrumb_items[] = array(
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => $cat->name,
                'item'     => get_term_link($cat),
            );
        }
        $breadcrumb_items[] = array(
            '@type'    => 'ListItem',
            'position' => $pos,
            'name'     => get_the_title(),
            'item'     => $prod_url,
        );
        $schemas[] = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $breadcrumb_items,
        );
    }

    // --- 5. ItemList Schema untuk Kategori Produk ---
    if ( is_product_category() ) {
        $term = get_queried_object();
        if ( $term && have_posts() ) {
            $items     = array();
            $position  = 1;
            $shop_url  = class_exists('WooCommerce') ? wc_get_page_permalink('shop') : $site_url . 'shop/';

            // BreadcrumbList kategori
            $schemas[] = array(
                '@context'        => 'https://schema.org',
                '@type'           => 'BreadcrumbList',
                'itemListElement' => array(
                    array('@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $site_url),
                    array('@type' => 'ListItem', 'position' => 2, 'name' => 'Toko', 'item' => $shop_url),
                    array('@type' => 'ListItem', 'position' => 3, 'name' => $term->name, 'item' => get_term_link($term)),
                ),
            );

            // ItemList Schema (Daftar produk dalam kategori untuk Google Rich Results)
            global $wp_query;
            $product_list_elements = array();
            $pos = 1;
            if ( ! empty( $wp_query->posts ) ) {
                foreach ( array_slice( $wp_query->posts, 0, 10 ) as $prod_post ) {
                    $prod_obj = wc_get_product( $prod_post->ID );
                    if ( $prod_obj ) {
                        $product_list_elements[] = array(
                            '@type'    => 'ListItem',
                            'position' => $pos++,
                            'name'     => $prod_obj->get_name(),
                            'url'      => get_permalink( $prod_post->ID ),
                            'image'    => wp_get_attachment_image_url( $prod_obj->get_image_id(), 'medium' ) ?: '',
                        );
                    }
                }
            }
            if ( ! empty( $product_list_elements ) ) {
                $schemas[] = array(
                    '@context'        => 'https://schema.org',
                    '@type'           => 'ItemList',
                    'name'            => 'Koleksi ' . $term->name,
                    'description'     => ! empty($term->description) ? wp_strip_all_tags($term->description) : 'Daftar produk kategori ' . $term->name,
                    'itemListElement' => $product_list_elements,
                );
            }
        }
    }

    // Output semua schema sebagai JSON-LD
    if ( ! empty($schemas) ) {
        foreach ( $schemas as $schema ) {
            echo '<script type="application/ld+json">' . "\n";
            echo wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
            echo "\n" . '</script>' . "\n";
        }
    }
}

// Auto decoding="async" untuk gambar WordPress demi Core Web Vitals
add_filter('wp_get_attachment_image_attributes', function( $attr ) {
    if ( ! isset($attr['decoding']) ) {
        $attr['decoding'] = 'async';
    }
    return $attr;
}, 10, 1);

// Helper: Generate Seller Profile URL
function furnihub_get_seller_url( $seller_id ) {
    return get_author_posts_url( $seller_id );
}

// Helper: Render Logo (Image or FA Icon)
function furnihub_render_logo( $class_img = 'h-8 w-auto object-contain', $class_icon = 'text-primary-600 text-2xl' ) {
    $logo_val = get_option('furnihub_footer_logo_icon', 'fa-couch');
    $is_url = filter_var($logo_val, FILTER_VALIDATE_URL) || strpos($logo_val, 'http') === 0 || strpos($logo_val, '/') === 0;
    
    if ( $is_url ) {
        $h_px = 36;
        if ( strpos($class_img, 'h-10') !== false ) {
            $h_px = 40;
        } elseif ( strpos($class_img, 'h-6') !== false ) {
            $h_px = 26;
        } elseif ( strpos($class_img, 'h-12') !== false ) {
            $h_px = 48;
        } elseif ( strpos($class_img, 'h-8') !== false ) {
            $h_px = 36;
        }
        
        $clean_class = str_replace(array('filter grayscale brightness-200', 'brightness-200', 'grayscale'), '', $class_img);
        $clean_class = trim(preg_replace('/\s+/', ' ', $clean_class));

        return '<img src="' . esc_url($logo_val) . '" class="furnihub-logo-img ' . esc_attr($clean_class) . '" style="max-height:' . $h_px . 'px !important; height:' . $h_px . 'px !important; width:auto !important; max-width:220px !important; object-fit:contain !important; display:inline-block !important; vertical-align:middle !important;" alt="' . esc_attr(get_option('furnihub_footer_logo_text', 'FurniHub')) . '" />';
    } else {
        return '<i class="fa-solid ' . esc_attr($logo_val) . ' ' . esc_attr($class_icon) . '"></i>';
    }
}

/**
 * Helper: Ambil data icon / gambar kustom kategori
 * Dipakai seragam dan otomatis sama di Home (Kategori Pilihan) dan Etalase Toko (Author & Drawer)
 */
function furnihub_get_category_icon_data( $term_id, $fallback_idx = 0 ) {
    $default_fa_icons = array('fa-couch', 'fa-bed', 'fa-utensils', 'fa-briefcase', 'fa-door-closed', 'fa-tree', 'fa-chair', 'fa-boxes-stacked');
    $saved_cat_images = get_option('furnihub_category_images', array());
    if ( ! is_array($saved_cat_images) ) $saved_cat_images = array();

    $custom_val = isset($saved_cat_images[$term_id]) ? trim($saved_cat_images[$term_id]) : '';

    // Fallback otomatis ke WooCommerce thumbnail jika belum diisi custom
    if ( empty($custom_val) && function_exists('get_term_meta') ) {
        $thumb_id = get_term_meta( $term_id, 'thumbnail_id', true );
        if ( $thumb_id ) {
            $custom_val = wp_get_attachment_thumb_url( $thumb_id ) ?: wp_get_attachment_url( $thumb_id );
        }
    }

    $is_img = ! empty($custom_val) && ( filter_var($custom_val, FILTER_VALIDATE_URL) || strpos($custom_val, 'http') === 0 || strpos($custom_val, '/') === 0 );

    if ( $is_img ) {
        return array(
            'type'     => 'image',
            'url'      => $custom_val,
            'icon'     => '',
            'is_image' => true,
        );
    } elseif ( ! empty($custom_val) ) {
        $icon_clean = str_replace(array('fa-solid ', 'fa-regular ', 'fa-brands '), '', $custom_val);
        return array(
            'type'     => 'icon',
            'url'      => '',
            'icon'     => $icon_clean,
            'is_image' => false,
        );
    } else {
        $fallback = $default_fa_icons[$fallback_idx % count($default_fa_icons)];
        return array(
            'type'     => 'icon',
            'url'      => '',
            'icon'     => $fallback,
            'is_image' => false,
        );
    }
}

// 4. Menu Pengaturan Tema (Theme Options) di WP-Admin
function furnihub_theme_options_menu() {
    add_menu_page(
        'Pengaturan FurniHub', // Page Title
        'FurniHub Settings',   // Menu Title
        'manage_options',      // Capability
        'furnihub-settings',   // Menu Slug
        'furnihub_settings_page', // Callback function
        'dashicons-admin-customizer', // Icon
        2                      // Position
    );
}
add_action('admin_menu', 'furnihub_theme_options_menu');

// Daftarkan pengaturan (Settings API)
function furnihub_register_settings() {
    register_setting('furnihub_options_group', 'furnihub_hero_badge');
    register_setting('furnihub_options_group', 'furnihub_hero_brand_text');
    register_setting('furnihub_options_group', 'furnihub_hero_title');
    register_setting('furnihub_options_group', 'furnihub_hero_brand_color');
    register_setting('furnihub_options_group', 'furnihub_hero_title_color');
    register_setting('furnihub_options_group', 'furnihub_hero_subtitle');
    register_setting('furnihub_options_group', 'furnihub_hero_image');
    register_setting('furnihub_options_group', 'furnihub_hero_btn1_text');
    register_setting('furnihub_options_group', 'furnihub_hero_btn1_link');
    register_setting('furnihub_options_group', 'furnihub_hero_btn1_bg_color');
    register_setting('furnihub_options_group', 'furnihub_hero_btn1_text_color');
    register_setting('furnihub_options_group', 'furnihub_hero_btn2_text');
    register_setting('furnihub_options_group', 'furnihub_hero_btn2_link');
    register_setting('furnihub_options_group', 'furnihub_hero_btn2_bg_color');
    register_setting('furnihub_options_group', 'furnihub_hero_btn2_text_color');
    register_setting('furnihub_options_group', 'furnihub_cta_title');
    register_setting('furnihub_options_group', 'furnihub_cta_text');
    register_setting('furnihub_options_group', 'furnihub_cta_btn_text');
    register_setting('furnihub_options_group', 'furnihub_cta_btn_link');
    register_setting('furnihub_options_group', 'furnihub_cta_bg_color');
    register_setting('furnihub_options_group', 'furnihub_cta_text_color');
    register_setting('furnihub_options_group', 'furnihub_cta_btn_bg_color');
    register_setting('furnihub_options_group', 'furnihub_cta_btn_text_color');
    register_setting('furnihub_options_group', 'furnihub_home_products_count');
    register_setting('furnihub_options_group', 'furnihub_home_products_columns');
    register_setting('furnihub_options_group', 'furnihub_home_categories_count');
    register_setting('furnihub_options_group', 'furnihub_category_images');
    register_setting('furnihub_options_group', 'furnihub_home_selected_categories', array(
        'type'              => 'array',
        'sanitize_callback' => function($input) {
            if ( ! is_array($input) ) return array();
            return array_values(array_unique(array_map('intval', $input)));
        },
        'default'           => array(),
    ));
    
    // Shop Banner
    register_setting('furnihub_options_group', 'furnihub_shop_hero_badge');
    register_setting('furnihub_options_group', 'furnihub_shop_hero_title');
    register_setting('furnihub_options_group', 'furnihub_shop_hero_subtitle');
    register_setting('furnihub_options_group', 'furnihub_shop_hero_image');
    register_setting('furnihub_options_group', 'furnihub_shop_hero_badge_title');
    register_setting('furnihub_options_group', 'furnihub_shop_hero_btn1_text');
    register_setting('furnihub_options_group', 'furnihub_shop_hero_btn1_link');
    register_setting('furnihub_options_group', 'furnihub_shop_hero_btn2_text');
    register_setting('furnihub_options_group', 'furnihub_shop_hero_btn2_link');
    register_setting('furnihub_options_group', 'furnihub_shop_products_columns');
    register_setting('furnihub_options_group', 'furnihub_related_products_count');

    // Pengaturan Tombol Kartu Produk (Lihat Detail)
    register_setting('furnihub_options_group', 'furnihub_card_btn_text');
    register_setting('furnihub_options_group', 'furnihub_card_btn_bg_color');
    register_setting('furnihub_options_group', 'furnihub_card_btn_text_color');

    // Pengaturan Accordion Deskripsi Produk (Single Product)
    register_setting('furnihub_options_group', 'furnihub_product_accordion_style');
    register_setting('furnihub_options_group', 'furnihub_product_accordion_default');
    register_setting('furnihub_options_group', 'furnihub_accordion_title_desc');
    register_setting('furnihub_options_group', 'furnihub_accordion_title_specs');
    register_setting('furnihub_options_group', 'furnihub_accordion_title_reviews');

    register_setting('furnihub_options_group', 'furnihub_footer_text');
    register_setting('furnihub_options_group', 'furnihub_nav_login_link');
    register_setting('furnihub_options_group', 'furnihub_nav_register_link');
    register_setting('furnihub_options_group', 'furnihub_nav_shop_link');
    register_setting('furnihub_options_group', 'furnihub_nav_shop_text');
    register_setting('furnihub_options_group', 'furnihub_nav_promo_link');
    register_setting('furnihub_options_group', 'furnihub_nav_promo_text');
    register_setting('furnihub_options_group', 'furnihub_nav_inspiration_link');
    register_setting('furnihub_options_group', 'furnihub_nav_inspiration_text');
    register_setting('furnihub_options_group', 'furnihub_nav_seller_link');
    register_setting('furnihub_options_group', 'furnihub_nav_seller_text');
    register_setting('furnihub_options_group', 'furnihub_enable_secondary_menu');

    // Footer & Social
    register_setting('furnihub_options_group', 'furnihub_footer_logo_icon');
    register_setting('furnihub_options_group', 'furnihub_footer_logo_text');
    register_setting('furnihub_options_group', 'furnihub_footer_description');
    register_setting('furnihub_options_group', 'furnihub_footer_col1_title');
    register_setting('furnihub_options_group', 'furnihub_footer_col1_links');
    register_setting('furnihub_options_group', 'furnihub_footer_col2_title');
    register_setting('furnihub_options_group', 'furnihub_footer_col2_links');
    register_setting('furnihub_options_group', 'furnihub_footer_col3_title');
    register_setting('furnihub_options_group', 'furnihub_footer_col3_links');
    register_setting('furnihub_options_group', 'furnihub_social_ig');
    register_setting('furnihub_options_group', 'furnihub_social_fb');
    register_setting('furnihub_options_group', 'furnihub_social_x');
    register_setting('furnihub_options_group', 'furnihub_social_yt');
    register_setting('furnihub_options_group', 'furnihub_social_tiktok');
    register_setting('furnihub_options_group', 'furnihub_social_threads');
    
    // Fitur Lanjutan
    register_setting('furnihub_options_group', 'furnihub_enable_classic_editor');
    register_setting('furnihub_options_group', 'furnihub_enable_classic_widgets');
    register_setting('furnihub_options_group', 'furnihub_enable_cart');
    register_setting('furnihub_options_group', 'furnihub_enable_buyer_orders');
    register_setting('furnihub_options_group', 'furnihub_enable_visitor_login');
    register_setting('furnihub_options_group', 'furnihub_enable_bottom_nav');
    register_setting('furnihub_options_group', 'furnihub_enable_product_badges');
    register_setting('furnihub_options_group', 'furnihub_enable_seller_box');
    register_setting('furnihub_options_group', 'furnihub_thumbnail_layout');
    register_setting('furnihub_options_group', 'furnihub_enable_nav_sholawat');
    register_setting('furnihub_options_group', 'furnihub_nav_sholawat_list');
    register_setting('furnihub_options_group', 'furnihub_nav_sholawat_interval');
    register_setting('furnihub_options_group', 'furnihub_nav_sholawat_slow_msg');
    register_setting('furnihub_options_group', 'furnihub_enable_first_welcome');
    register_setting('furnihub_options_group', 'furnihub_first_welcome_mode');
    register_setting('furnihub_options_group', 'furnihub_first_welcome_ar');
    register_setting('furnihub_options_group', 'furnihub_first_welcome_latin');
    register_setting('furnihub_options_group', 'furnihub_first_welcome_sub');
    register_setting('furnihub_options_group', 'furnihub_first_welcome_ms');
    register_setting('furnihub_options_group', 'furnihub_nav_sholawat_ar');
    register_setting('furnihub_options_group', 'furnihub_nav_sholawat_latin');
    
    // Kontak WhatsApp & Tombol WA Produk
    register_setting('furnihub_options_group', 'furnihub_admin_wa_number');
    register_setting('furnihub_options_group', 'furnihub_wa_default_msg');
    register_setting('furnihub_options_group', 'furnihub_wa_template');
    register_setting('furnihub_options_group', 'furnihub_wa_closing');
    register_setting('furnihub_options_group', 'furnihub_wa_btn_text');
    register_setting('furnihub_options_group', 'furnihub_wa_sticky_btn_text');
    register_setting('furnihub_options_group', 'furnihub_wa_btn_bg_color');
    register_setting('furnihub_options_group', 'furnihub_wa_btn_text_color');
    register_setting('furnihub_options_group', 'furnihub_enable_wa_attention');
    register_setting('furnihub_options_group', 'furnihub_wa_micro_hint');
    register_setting('furnihub_options_group', 'furnihub_enable_floating_wa');
    register_setting('furnihub_options_group', 'furnihub_floating_wa_text');
    register_setting('furnihub_options_group', 'furnihub_enable_wa_mascot');
    register_setting('furnihub_options_group', 'furnihub_wa_mascot_bubble');
    register_setting('furnihub_options_group', 'furnihub_similar_section_title');
    register_setting('furnihub_options_group', 'furnihub_similar_section_subtitle');

    // Badge Garansi & Pengiriman Produk
    register_setting('furnihub_options_group', 'furnihub_badge1_icon');
    register_setting('furnihub_options_group', 'furnihub_badge1_title');
    register_setting('furnihub_options_group', 'furnihub_badge1_desc');
    register_setting('furnihub_options_group', 'furnihub_badge2_icon');
    register_setting('furnihub_options_group', 'furnihub_badge2_title');
    register_setting('furnihub_options_group', 'furnihub_badge2_desc');
    register_setting('furnihub_options_group', 'furnihub_badge_bg_color');
    register_setting('furnihub_options_group', 'furnihub_badge_border_color');
    register_setting('furnihub_options_group', 'furnihub_badge_icon_color');
    register_setting('furnihub_options_group', 'furnihub_badge_title_color');
    register_setting('furnihub_options_group', 'furnihub_badge_desc_color');

    // SEO & Monetisasi
    register_setting('furnihub_options_group', 'furnihub_redirect_301_rules');
    register_setting('furnihub_options_group', 'furnihub_adsense_head_code');

    // Pengaturan Halaman 404 (Not Found)
    register_setting('furnihub_options_group', 'furnihub_404_code_text');
    register_setting('furnihub_options_group', 'furnihub_404_icon');
    register_setting('furnihub_options_group', 'furnihub_404_title');
    register_setting('furnihub_options_group', 'furnihub_404_desc');
    register_setting('furnihub_options_group', 'furnihub_404_btn1_enable');
    register_setting('furnihub_options_group', 'furnihub_404_btn1_text');
    register_setting('furnihub_options_group', 'furnihub_404_btn1_link');
    register_setting('furnihub_options_group', 'furnihub_404_btn1_bg_color');
    register_setting('furnihub_options_group', 'furnihub_404_btn1_text_color');
    register_setting('furnihub_options_group', 'furnihub_404_btn2_enable');
    register_setting('furnihub_options_group', 'furnihub_404_btn2_text');
    register_setting('furnihub_options_group', 'furnihub_404_btn2_link');
    register_setting('furnihub_options_group', 'furnihub_404_btn2_bg_color');
    register_setting('furnihub_options_group', 'furnihub_404_btn2_text_color');

    // Rating Bintang & Injeksi Ulasan
    register_setting('furnihub_options_group', 'furnihub_enable_dummy_rating');
    register_setting('furnihub_options_group', 'furnihub_enable_inject_reviews');
    register_setting('furnihub_options_group', 'furnihub_inject_reviews_per_product');

    // Update Tema dari GitHub
    register_setting('furnihub_options_group', 'furnihub_github_repo');
    register_setting('furnihub_options_group', 'furnihub_github_source_mode');
    register_setting('furnihub_options_group', 'furnihub_github_branch');
    register_setting('furnihub_options_group', 'furnihub_github_token');
}
add_action('admin_init', 'furnihub_register_settings');

/**
 * Default format template untuk WhatsApp message
 */
function furnihub_get_default_wa_template() {
    return "*{BRAND} - RINCIAN PRODUK*\n\n*Nama Produk:* {NAMA_PRODUK}\n*SKU:* {SKU}\n*Harga:* {HARGA}\n\n*Spesifikasi Produk:*\n{SPESIFIKASI}\n\n*Link Produk:*\n{LINK_PRODUK} \n\n{PENUTUP}";
}

function furnihub_get_default_wa_closing() {
    return "Silakan beri tahu kami jika ingin konsultasi ukuran custom atau info pemesanan ya Pak / Bu!";
}

/**
 * Format string pesan WhatsApp otomatis berdasarkan data produk
 */
function furnihub_build_wa_product_message( $product_id ) {
    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        return urlencode("Halo Admin, saya tertarik dengan produk ini: " . esc_url( get_permalink($product_id) ) . " ");
    }

    $template = get_option( 'furnihub_wa_template', '' );
    if ( empty( trim( $template ) ) ) {
        $template = furnihub_get_default_wa_template();
    }

    $closing = get_option( 'furnihub_wa_closing', '' );
    if ( empty( trim( $closing ) ) ) {
        $closing = furnihub_get_default_wa_closing();
    }

    $site_name = get_bloginfo( 'name' );
    $brand = ! empty( $site_name ) ? $site_name : 'FURNIHUB';
    $title = $product->get_name();
    $sku = $product->get_sku() ? $product->get_sku() : '-';
    
    // Format harga
    $price = strip_tags( wc_price( $product->get_price() ) );
    if ( empty( $price ) ) {
        $price = 'Hubungi Admin';
    }

    // Link produk: pastikan ada spasi setelah URL agar tidak menempel dengan teks berikutnya di WA
    $link = esc_url( get_permalink( $product_id ) ) . ' ';

    // Foto produk (URL image utama)
    $image_id = $product->get_image_id();
    $foto_url = $image_id ? wp_get_attachment_url( $image_id ) : '';
    if ( ! empty( $foto_url ) ) {
        $foto_url = esc_url( $foto_url ) . ' ';
    } else {
        $foto_url = '-';
    }

    // Deskripsi singkat / strip HTML
    $desc = wp_strip_all_tags( $product->get_short_description() );
    if ( empty( trim( $desc ) ) ) {
        $desc = wp_strip_all_tags( $product->get_description() );
    }
    $desc = wp_trim_words( $desc, 30, '...' );
    if ( empty( trim( $desc ) ) ) {
        $desc = '-';
    }

    // Spesifikasi Produk (Attribute teks)
    $specs_list = array();
    $attributes = $product->get_attributes();
    if ( ! empty( $attributes ) && is_array( $attributes ) ) {
        foreach ( $attributes as $attribute ) {
            if ( ! is_object( $attribute ) ) continue;
            $attr_label = wc_attribute_label( $attribute->get_name() );
            $values = array();
            if ( $attribute->is_taxonomy() ) {
                $terms = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'all' ) );
                if ( ! is_wp_error( $terms ) && is_array( $terms ) ) {
                    foreach ( $terms as $term ) {
                        if ( is_object( $term ) && isset( $term->name ) ) {
                            $values[] = $term->name;
                        }
                    }
                }
            } else {
                $opts = $attribute->get_options();
                if ( is_array( $opts ) ) {
                    $values = $opts;
                }
            }
            if ( ! empty( $values ) ) {
                $specs_list[] = "- " . $attr_label . ": " . implode( ', ', $values );
            }
        }
    }
    $specs_text = ! empty( $specs_list ) ? implode( "\n", $specs_list ) : '-';

    // Replace tag variables ({PENUTUP} diproses dulu agar tag {ENTER} di dalam penutup juga ikut berubah)
    $msg = str_replace( '{PENUTUP}', $closing, $template );

    $replacements = array(
        '{BRAND}'        => $brand,
        '{NAMA_PRODUK}'  => $title,
        '{SKU}'          => $sku,
        '{HARGA}'        => $price,
        '{SPESIFIKASI}'  => $specs_text,
        '{DESKRIPSI}'    => $desc,
        '{FOTO_PRODUK}'  => $foto_url,
        '{LINK_PRODUK}'  => $link,
        '{ENTER}'        => "\n",
        '{enter}'        => "\n",
        '{BR}'           => "\n",
        '{br}'           => "\n",
        '{BARIS_BARU}'   => "\n",
    );

    $msg = str_replace( array_keys( $replacements ), array_values( $replacements ), $msg );
    $msg = str_replace( array( "\r\n", "\r" ), "\n", $msg );
    return rawurlencode( trim( $msg ) );
}

// --- FITUR LANJUTAN: CLASSIC EDITOR & WIDGETS ---
if ( get_option('furnihub_enable_classic_editor', '1') == '1' ) {
    add_filter('use_block_editor_for_post', '__return_false', 10);
}

if ( get_option('furnihub_enable_classic_widgets', '1') == '1' ) {
    add_filter('use_widgets_block_editor', '__return_false');
}

/**
 * Helper: Cek apakah fitur keranjang belanja & checkout aktif (default: OFF / '0')
 */
function furnihub_is_cart_enabled() {
    return get_option('furnihub_enable_cart', '0') === '1';
}

/**
 * Helper: Cek apakah menu/halaman Pesanan Saya di Dasbor Pembeli aktif (default: OFF / '0')
 */
function furnihub_is_buyer_orders_enabled() {
    return get_option('furnihub_enable_buyer_orders', '0') === '1';
}

/**
 * Helper: Cek apakah Menu Bottom Navigasi Mobile (Home/Product/Kategori/Feed/Akun) aktif (default: OFF / '0')
 */
function furnihub_is_bottom_nav_enabled() {
    return get_option('furnihub_enable_bottom_nav', '0') === '1';
}

/**
 * Helper: Cek apakah efek perhatian tombol WA (shimmer + titik online + scroll pulse) aktif (default: ON / '1')
 */
function furnihub_is_wa_attention_enabled() {
    return get_option('furnihub_enable_wa_attention', '1') === '1';
}

/**
 * Helper: Cek apakah tombol Floating Pill WA Global di Beranda/Shop/Blog aktif (default: ON / '1')
 */
function furnihub_is_floating_wa_enabled() {
    return get_option('furnihub_enable_floating_wa', '1') === '1';
}

/**
 * Helper: Bangun URL WhatsApp global untuk Floating Pill WA di luar halaman produk.
 */
function furnihub_get_floating_wa_url() {
    $raw_wa = get_option('furnihub_admin_wa_number', '');
    $clean_wa = preg_replace('/[^0-9]/', '', (string) $raw_wa);
    if ( strpos($clean_wa, '0') === 0 ) {
        $clean_wa = '62' . substr($clean_wa, 1);
    }
    if ( empty($clean_wa) ) {
        return '';
    }
    $msg = trim((string) get_option('furnihub_wa_default_msg', 'Halo Admin, saya ingin bertanya tentang produk mebel...'));
    $msg = str_replace( array( '{ENTER}', '{enter}', '{BR}', '{br}', '{BARIS_BARU}', "\r\n", "\r" ), "\n", $msg );
    return 'https://wa.me/' . $clean_wa . '?text=' . rawurlencode($msg);
}

/**
 * Helper: Cek apakah maskot vektor Bu Haji penunjuk tombol WA aktif (default: ON / '1')
 */
function furnihub_is_wa_mascot_enabled() {
    return get_option('furnihub_enable_wa_mascot', '1') === '1';
}

/**
 * Render ilustrasi SVG vektor ultra-ringan Bu Haji menunjuk ke bawah ke tombol WA.
 */
function furnihub_render_wa_mascot( $variant = 'sticky' ) {
    if ( ! furnihub_is_wa_mascot_enabled() ) {
        return;
    }
    $bubble = trim((string) get_option('furnihub_wa_mascot_bubble', 'Tanya Ibu sini ↓'));
    $cls = 'furnihub-wa-mascot';
    if ( $variant === 'desktop' ) {
        $cls .= ' is-desktop';
    } elseif ( $variant === 'floating' ) {
        $cls .= ' is-floating';
    }
    ?>
    <div class="<?php echo esc_attr($cls); ?>" data-furnihub-mascot="1">
        <?php if ( $bubble !== '' ) : ?>
            <div class="furnihub-mascot-bubble">
                <span><?php echo esc_html($bubble); ?></span>
                <button type="button" class="furnihub-mascot-close" aria-label="Sembunyikan asisten" onclick="furnihubDismissWaMascot(event)">×</button>
            </div>
        <?php endif; ?>
        <svg class="furnihub-mascot-svg" viewBox="0 0 80 86" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <!-- Jilbab / Kerudung Putih Bu Haji -->
            <path d="M40 8C24 8 16 20 15 37L12 63C12 67 22 70 40 70C58 70 68 67 68 63L65 37C64 20 56 8 40 8Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.6"/>
            <!-- Lipatan Kerudung -->
            <path d="M22 52C28 58 52 58 58 52" stroke="#E2E8F0" stroke-width="1.6" stroke-linecap="round"/>
            <!-- Ciput Emerald Rapi -->
            <path d="M25 27C28 19 52 19 55 27C52 24 28 24 25 27Z" fill="#059669"/>
            <!-- Wajah Hangat -->
            <ellipse cx="40" cy="34" rx="13.5" ry="14" fill="#FDE0C8" stroke="#E2B99B" stroke-width="1.2"/>
            <!-- Pipi Merona Lembut -->
            <circle cx="31.5" cy="36.5" r="2.2" fill="#FCA5A5" opacity="0.45"/>
            <circle cx="48.5" cy="36.5" r="2.2" fill="#FCA5A5" opacity="0.45"/>
            <!-- Alis Ramah -->
            <path d="M31.5 28.5C33 27.3 35.5 27.3 37 28.5" stroke="#4B5563" stroke-width="1.3" stroke-linecap="round"/>
            <path d="M43 28.5C44.5 27.3 47 27.3 48.5 28.5" stroke="#4B5563" stroke-width="1.3" stroke-linecap="round"/>
            <!-- Mata -->
            <circle cx="34.5" cy="32" r="1.7" fill="#1F2937"/>
            <circle cx="45.5" cy="32" r="1.7" fill="#1F2937"/>
            <circle cx="35.1" cy="31.3" r="0.55" fill="#FFFFFF"/>
            <circle cx="46.1" cy="31.3" r="0.55" fill="#FFFFFF"/>
            <!-- Senyum Hangat -->
            <path d="M35.5 39C37.5 41.5 42.5 41.5 44.5 39" stroke="#B45309" stroke-width="1.6" stroke-linecap="round"/>
            <!-- Bros Emas Mungil Bu Haji -->
            <circle cx="52" cy="52" r="2.6" fill="#F59E0B" stroke="#D97706" stroke-width="1"/>
            <circle cx="52" cy="52" r="1" fill="#FEF3C7"/>
            <!-- Tangan & Jari Telunjuk Menunjuk ke Bawah -->
            <g class="furnihub-mascot-arm">
                <path d="M26 53L33 65" stroke="#FFFFFF" stroke-width="7" stroke-linecap="round"/>
                <path d="M26 53L33 65" stroke="#CBD5E1" stroke-width="1.4" stroke-linecap="round"/>
                <rect x="30.5" y="63" width="8" height="7" rx="3.5" fill="#FDE0C8" stroke="#E2B99B" stroke-width="1.1"/>
                <path d="M35.5 68.5V79.5" stroke="#FDE0C8" stroke-width="4.2" stroke-linecap="round"/>
                <path d="M35.5 68.5V79.5" stroke="#E2B99B" stroke-width="1.1" stroke-linecap="round"/>
                <circle cx="35.5" cy="82.5" r="2" fill="#16A34A"/>
            </g>
        </svg>
    </div>
    <?php
}

/**
 * Helper: Cek apakah menu Masuk & Daftar untuk pengunjung aktif (default: OFF / '0')
 */
function furnihub_is_visitor_login_enabled() {
    return get_option('furnihub_enable_visitor_login', '0') === '1';
}

/**
 * Helper: Cek apakah kotak Badge Informasi di halaman produk aktif (default: OFF / '0')
 */
function furnihub_is_product_badges_enabled() {
    return get_option('furnihub_enable_product_badges', '0') === '1';
}

/**
 * Helper: Cek apakah kartu Info Toko di halaman produk aktif (default: OFF / '0')
 */
function furnihub_is_seller_box_enabled() {
    return get_option('furnihub_enable_seller_box', '0') === '1';
}

/**
 * Tabel konfigurasi gaya thumbnail kartu produk.
 */
function furnihub_get_thumbnail_layouts_map() {
    return array(
        'auto_masonry' => array(
            'label'      => 'Auto + Masonry Pinterest (Direkomendasikan)',
            'desc'       => 'Foto 100% utuh selebar kartu tanpa terpotong. Kartu di bawah produk pendek merapat naik agar tidak ada ruang kosong putih.',
            'box_class'  => 'w-full overflow-hidden furnihub-img-skeleton bg-gray-50',
            'img_class'  => 'w-full h-auto block',
            'is_auto'    => true,
            'is_masonry' => true,
            'is_blur'    => false,
        ),
        'auto_grid' => array(
            'label'      => 'Auto + Grid Biasa',
            'desc'       => 'Foto 100% utuh selebar kartu tanpa crop dalam grid baris sejajar (tinggi baris mengikuti produk tertinggi di baris yang sama).',
            'box_class'  => 'w-full overflow-hidden furnihub-img-skeleton bg-gray-50',
            'img_class'  => 'w-full h-auto block',
            'is_auto'    => true,
            'is_masonry' => false,
            'is_blur'    => false,
        ),
        'cover_1_1' => array(
            'label'      => 'Full Cover 1:1 (Persegi Penuh)',
            'desc'       => 'Lebar 100% penuh dan tinggi kartu seragam persegi (1:1). Bagian ujung atas/bawah foto vertikal ter-crop rapi di thumbnail.',
            'box_class'  => 'w-full aspect-square overflow-hidden furnihub-img-skeleton bg-gray-50 flex items-center justify-center',
            'img_class'  => 'w-full h-full object-cover object-[50%_35%]',
            'is_auto'    => false,
            'is_masonry' => false,
            'is_blur'    => false,
        ),
        'cover_4_5' => array(
            'label'      => 'Full Cover 4:5 (Sedikit Tegak)',
            'desc'       => 'Lebar 100% penuh dan tinggi seragam 4:5 agar lebih banyak bagian produk vertikal (seperti Mimbar) terlihat tanpa ruang kosong.',
            'box_class'  => 'w-full aspect-[4/5] overflow-hidden furnihub-img-skeleton bg-gray-50 flex items-center justify-center',
            'img_class'  => 'w-full h-full object-cover object-[50%_35%]',
            'is_auto'    => false,
            'is_masonry' => false,
            'is_blur'    => false,
        ),
        'blur_1_1' => array(
            'label'      => 'Blur Fill 1:1 (Utuh + Latar Blur)',
            'desc'       => 'Foto tetap utuh 100% di tengah kotak persegi, sedangkan ruang kosong di kiri-kanan diisi pantulan blur halus.',
            'box_class'  => 'w-full aspect-square overflow-hidden furnihub-img-skeleton bg-gray-100 flex items-center justify-center',
            'img_class'  => 'relative z-10 w-full h-full max-w-full max-h-full object-contain',
            'is_auto'    => false,
            'is_masonry' => false,
            'is_blur'    => true,
        ),
        'contain_1_1' => array(
            'label'      => 'Contain Bawaan 1:1 (Standar Lama)',
            'desc'       => 'Kotak persegi standar dengan padding dan ruang kosong polos di samping untuk foto vertikal.',
            'box_class'  => 'w-full aspect-square overflow-hidden furnihub-img-skeleton bg-gray-50 flex items-center justify-center p-1.5 sm:p-2',
            'img_class'  => 'w-full h-full max-w-full max-h-full object-contain',
            'is_auto'    => false,
            'is_masonry' => false,
            'is_blur'    => false,
        ),
    );
}

/**
 * Ambil mode thumbnail aktif dari pengaturan (default: auto_masonry).
 */
function furnihub_get_thumbnail_layout() {
    $map = furnihub_get_thumbnail_layouts_map();
    $val = get_option('furnihub_thumbnail_layout', 'auto_masonry');
    return isset($map[$val]) ? $val : 'auto_masonry';
}

/**
 * Ambil konfigurasi kelas box & gambar thumbnail berdasarkan mode aktif.
 */
function furnihub_get_thumbnail_config() {
    $map = furnihub_get_thumbnail_layouts_map();
    return $map[ furnihub_get_thumbnail_layout() ];
}

/**
 * Render gambar thumbnail kartu produk (termasuk latar blur jika mode blur_1_1).
 */
function furnihub_render_card_thumbnail_img( $product_id, $title = '', $hover_class = 'group-hover:scale-105 transition duration-500', $empty_icon_class = 'text-4xl', $is_eager = false ) {
    $cfg = furnihub_get_thumbnail_config();
    $alt = $title !== '' ? $title : get_the_title( $product_id );

    if ( ! has_post_thumbnail( $product_id ) ) {
        $empty_box_class = ! empty($cfg['is_auto']) ? 'w-full aspect-square' : 'w-full h-full';
        echo '<div class="' . esc_attr($empty_box_class) . ' flex items-center justify-center text-gray-300"><i class="fa-solid fa-image ' . esc_attr($empty_icon_class) . '"></i></div>';
        return;
    }

    if ( ! empty($cfg['is_blur']) ) {
        echo get_the_post_thumbnail( $product_id, 'medium', array(
            'class'       => 'absolute inset-0 w-full h-full object-cover blur-md scale-110 opacity-45 pointer-events-none',
            'alt'         => '',
            'aria-hidden' => 'true',
            'loading'     => $is_eager ? 'eager' : 'lazy',
            'decoding'    => 'async',
        ) );
    }

    $img_attrs = array(
        'class'    => trim( $cfg['img_class'] . ' ' . $hover_class ),
        'alt'      => esc_attr( $alt ),
        'loading'  => $is_eager ? 'eager' : 'lazy',
        'decoding' => $is_eager ? 'sync' : 'async',
        'onload'   => "this.closest('.furnihub-img-skeleton')?.classList.add('is-loaded')",
    );
    if ( $is_eager ) {
        $img_attrs['fetchpriority'] = 'high';
    }

    echo get_the_post_thumbnail( $product_id, 'medium_large', $img_attrs );
}

/**
 * Atribut data HTML untuk container grid agar mendukung mode Auto + Masonry.
 */
function furnihub_get_masonry_grid_attrs( $cols_csv, $gap_class ) {
    $cfg = furnihub_get_thumbnail_config();
    if ( empty($cfg['is_masonry']) ) {
        return '';
    }
    return ' data-furnihub-masonry="1" data-masonry-cols="' . esc_attr($cols_csv) . '" data-masonry-gap="' . esc_attr($gap_class) . '"';
}

/**
 * Konfigurasi animasi modal transparan Sholawat saat klik link berpindah halaman.
 */
function furnihub_get_default_nav_sholawat_list() {
    return "صَلَّى اللّٰهُ عَلٰى مُحَمَّد | Shollallahu 'ala Muhammad\n"
         . "وَعَلٰى آلِ سَيِّدِنَا مُحَمَّدٍ | Wa 'ala aali Sayyidina Muhammad\n"
         . "اَللّٰهُمَّ صَلِّ وَسَلِّمْ عَلَيْهِ | Allahumma sholli wa sallim 'alaih\n"
         . "اَلْحَمْدُ لِلّٰهِ رَبِّ الْعَالَمِيْنَ | Alhamdulillahi rabbil 'alamin";
}

/**
 * Konfigurasi animasi modal transparan Sholawat dinamis saat klik link berpindah halaman.
 */
function furnihub_get_nav_sholawat_config() {
    $raw_list = get_option('furnihub_nav_sholawat_list', '');
    if ( trim((string) $raw_list) === '' ) {
        $legacy_ar    = trim( (string) get_option('furnihub_nav_sholawat_ar', '') );
        $legacy_latin = trim( (string) get_option('furnihub_nav_sholawat_latin', '') );
        if ( $legacy_ar !== '' || $legacy_latin !== '' ) {
            $raw_list = $legacy_ar . ' | ' . $legacy_latin;
        } else {
            $raw_list = furnihub_get_default_nav_sholawat_list();
        }
    }

    $items = array();
    $lines = preg_split('/\r\n|\r|\n/', (string) $raw_list);
    foreach ( $lines as $line ) {
        $line = trim($line);
        if ( $line === '' ) continue;
        $parts = explode('|', $line, 2);
        $ar    = trim($parts[0]);
        $latin = isset($parts[1]) ? trim($parts[1]) : '';
        if ( $ar !== '' || $latin !== '' ) {
            $items[] = array(
                'arabic' => $ar,
                'latin'  => $latin,
            );
        }
    }

    if ( empty($items) ) {
        $items[] = array(
            'arabic' => 'صَلَّى اللّٰهُ عَلٰى مُحَمَّد',
            'latin'  => "Shollallahu 'ala Muhammad",
        );
    }

    $interval = intval(get_option('furnihub_nav_sholawat_interval', 2));
    if ( $interval < 1 ) $interval = 1;
    if ( $interval > 10 ) $interval = 10;

    $slow_msg = trim( (string) get_option('furnihub_nav_sholawat_slow_msg', '') );
    if ( $slow_msg === '' ) {
        $slow_msg = 'Internetmu lambat, mari sholawatan dulu';
    }

    return array(
        'enabled'  => get_option('furnihub_enable_nav_sholawat', '1') === '1',
        'interval' => $interval,
        'slow_msg' => $slow_msg,
        'items'    => $items,
        'raw_list' => $raw_list,
    );
}

/**
 * Konfigurasi Modal Sambutan Assalamu'alaikum khusus kunjungan pertama.
 */
function furnihub_get_first_welcome_config() {
    $ar    = trim( (string) get_option('furnihub_first_welcome_ar', 'السَّلَامُ عَلَيْكُمْ وَرَحْمَةُ اللّٰهِ وَبَرَكَاتُهُ') );
    $latin = trim( (string) get_option('furnihub_first_welcome_latin', "Assalamu'alaikum Warahmatullahi Wabarakatuh") );
    $sub   = trim( (string) get_option('furnihub_first_welcome_sub', 'Selamat datang, semoga produk pilihan Anda membawa keberkahan.') );
    $mode  = get_option('furnihub_first_welcome_mode', 'fullscreen');
    if ( ! in_array($mode, array('fullscreen', 'toast_non_lcp'), true) ) {
        $mode = 'fullscreen';
    }
    $ms = intval(get_option('furnihub_first_welcome_ms', 1800));
    if ( $ms < 800 ) $ms = 800;
    if ( $ms > 5000 ) $ms = 5000;

    return array(
        'enabled' => get_option('furnihub_enable_first_welcome', '1') === '1',
        'mode'    => $mode,
        'arabic'  => $ar !== '' ? $ar : 'السَّلَامُ عَلَيْكُمْ وَرَحْمَةُ اللّٰهِ وَبَرَكَاتُهُ',
        'latin'   => $latin !== '' ? $latin : "Assalamu'alaikum Warahmatullahi Wabarakatuh",
        'sub'     => $sub,
        'ms'      => $ms,
    );
}

/**
 * Render UI indikator loading, skeleton cards, tombol coba lagi, dan pesan akhir Infinite Scroll.
 */
function furnihub_render_infinite_scroll_blocks( $loader_id, $retry_id, $end_id, $grid_class, $end_text, $is_finished = false ) {
    $sholawat = furnihub_get_nav_sholawat_config();
    $first_item = ! empty($sholawat['items'][0]) ? $sholawat['items'][0] : array('arabic' => '', 'latin' => '');
    ?>
    <div id="<?php echo esc_attr($loader_id); ?>" class="hidden flex-col w-full gap-3 py-2">
        <div class="flex flex-col items-center justify-center text-center py-2 px-3">
            <?php if ( ! empty($sholawat['enabled']) && ! empty($first_item['arabic']) ) : ?>
                <p dir="rtl" lang="ar" class="text-base sm:text-lg font-bold text-emerald-800 leading-relaxed"><?php echo esc_html($first_item['arabic']); ?></p>
                <?php if ( ! empty($first_item['latin']) ) : ?>
                    <p class="text-[11px] sm:text-xs font-medium text-gray-600"><?php echo esc_html($first_item['latin']); ?></p>
                <?php endif; ?>
            <?php endif; ?>
            <div class="mt-2 h-1 w-28 rounded-full bg-emerald-100 overflow-hidden">
                <div class="h-full w-2/5 rounded-full bg-emerald-600" style="animation: furnihubNavSlide 1.05s ease-in-out infinite;"></div>
            </div>
            <p class="mt-1.5 text-[11px] font-medium text-gray-500">Menyiapkan produk lainnya...</p>
        </div>

        <div class="<?php echo esc_attr($grid_class); ?> w-full text-left">
            <?php for ( $sk = 0; $sk < 4; $sk++ ) : ?>
            <div class="bg-white rounded-xl sm:rounded-2xl border border-gray-100 overflow-hidden p-2.5 sm:p-3.5 animate-pulse <?php echo $sk >= 2 ? 'hidden sm:block' : ''; ?>">
                <div class="aspect-square rounded-lg bg-gray-200 mb-2.5"></div>
                <div class="h-2.5 bg-gray-200 rounded w-1/2 mb-1.5"></div>
                <div class="h-3.5 bg-gray-200 rounded w-4/5 mb-2"></div>
                <div class="h-4 bg-gray-200 rounded w-2/3"></div>
            </div>
            <?php endfor; ?>
        </div>
    </div>

    <div id="<?php echo esc_attr($retry_id); ?>" class="hidden flex-col items-center justify-center gap-2 py-4 text-center">
        <p class="text-xs text-gray-500">Koneksi lambat atau terputus saat memuat produk.</p>
        <button type="button" class="furnihub-retry-btn px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
            Muat Produk Lainnya
        </button>
    </div>

    <div id="<?php echo esc_attr($end_id); ?>" class="<?php echo $is_finished ? 'flex' : 'hidden'; ?> items-center justify-center gap-1.5 text-xs text-gray-400 font-medium py-4">
        <i class="fa-solid fa-circle-check text-primary-500"></i>
        <span><?php echo esc_html($end_text); ?></span>
    </div>
    <?php
}

// Jika fitur keranjang dimatikan, blokir proses add-to-cart dan redirect halaman Cart/Checkout
if ( ! furnihub_is_cart_enabled() ) {
    add_filter('woocommerce_is_purchasable', '__return_false', 99);
    add_filter('woocommerce_add_to_cart_validation', '__return_false', 99);
    add_action('template_redirect', function() {
        if ( is_admin() ) {
            return;
        }
        if ( ( function_exists('is_cart') && is_cart() ) || ( function_exists('is_checkout') && is_checkout() ) ) {
            $redirect_url = ( class_exists('WooCommerce') && function_exists('wc_get_page_permalink') )
                ? wc_get_page_permalink('shop')
                : home_url('/');
            wp_safe_redirect( $redirect_url ?: home_url('/') );
            exit;
        }
    });
}

// Tampilan Halaman Pengaturan
function furnihub_settings_page() {
    if ( isset( $_GET['furnihub_install_commit'] ) && function_exists( 'furnihub_run_commit_upgrade_page' ) ) {
        furnihub_run_commit_upgrade_page( sanitize_text_field( wp_unslash( $_GET['furnihub_install_commit'] ) ) );
        return;
    }

    wp_enqueue_media();
    ?>
    <script src="https://cdn.tailwindcss.com" data-no-defer="1" data-no-minify="1"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: { extend: { colors: { primary: { 50: '#f0fdf4', 500: '#22c55e', 600: '#16a34a', 700: '#15803d' } } } }
        }
    </script>
    <style>
        /* Override default WP styles that conflict with Tailwind */
        .wrap form { margin-top: 1rem; }
        .tab-content { display: none; }
        .tab-content.is-active { display: block !important; }
        .tab-btn.is-active { background-color: #f0fdf4 !important; color: #15803d !important; border-left-color: #22c55e !important; font-weight: 600 !important; }
    </style>

    <div class="wrap" style="margin-top: 20px;">
        <!-- Header -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6 max-w-6xl">
            <div class="bg-gradient-to-r from-gray-900 to-gray-800 px-8 py-6 text-white flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-white mb-1"><i class="fa-solid fa-paint-roller mr-2 text-primary-500"></i> Pengaturan Tema FurniHub</h1>
                    <p class="text-gray-300 text-sm">Sesuaikan teks, gambar, dan tautan di halaman depan (Home) situs Anda.</p>
                </div>
                <div class="hidden md:block">
                    <i class="fa-solid fa-house text-5xl text-white/10"></i>
                </div>
            </div>
        </div>

        <form method="post" action="options.php" class="max-w-6xl pb-12 flex flex-col md:flex-row gap-6 items-start">
            <?php settings_fields('furnihub_options_group'); ?>
            
            <!-- Sidebar Navigation -->
            <div class="w-full md:w-64 flex-shrink-0 bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden md:sticky md:top-10">
                <ul class="flex flex-col" id="settings-tabs">
                    <li>
                        <button type="button" class="tab-btn is-active w-full text-left px-5 py-4 font-semibold border-b border-gray-100 flex items-center gap-3 transition-colors bg-primary-50 text-primary-700 border-l-4 border-primary-500" data-target="tab-hero">
                            <i class="fa-solid fa-image w-5 text-center"></i> Home Hero Banner
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 border-b border-gray-100 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-categories">
                            <i class="fa-solid fa-shapes w-5 text-center text-emerald-600"></i> Kategori Pilihan (Home)
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 border-b border-gray-100 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-shop">
                            <i class="fa-solid fa-store w-5 text-center"></i> Shop & Produk
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 border-b border-gray-100 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-rating">
                            <i class="fa-solid fa-star w-5 text-center text-amber-500"></i> Rating & Injeksi Ulasan
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 border-b border-gray-100 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-cta">
                            <i class="fa-solid fa-bullhorn w-5 text-center"></i> CTA Banner
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 border-b border-gray-100 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-nav">
                            <i class="fa-solid fa-link w-5 text-center"></i> Navigasi Atas (Header)
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 border-b border-gray-100 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-footer">
                            <i class="fa-solid fa-shapes w-5 text-center"></i> Logo & Menu Footer
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-advanced">
                            <i class="fa-solid fa-cogs w-5 text-center"></i> Fitur Lanjutan
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-contact-wa">
                            <i class="fa-brands fa-whatsapp w-5 text-center text-green-600 text-lg"></i> Kontak WhatsApp Toko
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-redirect">
                            <i class="fa-solid fa-arrow-right-arrow-left w-5 text-center"></i> Redirect 301
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-adsense">
                            <i class="fa-brands fa-google w-5 text-center"></i> Google AdSense
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-404">
                            <i class="fa-solid fa-triangle-exclamation w-5 text-center text-amber-500"></i> Halaman Error 404
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-github-update">
                            <i class="fa-brands fa-github w-5 text-center text-gray-800"></i> Update Tema (GitHub)
                        </button>
                    </li>
                    <li>
                        <button type="button" class="tab-btn w-full text-left px-5 py-4 font-medium text-gray-600 hover:bg-gray-50 flex items-center gap-3 transition-colors border-l-4 border-transparent" data-target="tab-admin-guide">
                            <i class="fa-solid fa-book-open w-5 text-center text-primary-600"></i> Panduan Admin
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Content Area -->
            <div class="flex-1 bg-white rounded-xl shadow-sm border border-gray-200 p-6 sm:p-8 relative w-full">
                
                <!-- Section: Hero Banner -->
                <div id="tab-hero" class="tab-content is-active block space-y-5" style="display: block;">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b pb-4 mb-6 gap-3">
                        <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2 m-0">
                            <i class="fa-solid fa-image text-primary-600"></i> Pengaturan Hero (Atas)
                        </h3>
                        <button type="button" onclick="furnihubResetHeroDefaults()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 border border-gray-300 rounded-lg shadow-2xs transition cursor-pointer self-start sm:self-auto">
                            <i class="fa-solid fa-rotate-left text-amber-600"></i> Reset Hero ke Default
                        </button>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Gambar Latar Hero (URL)</label>
                        <div class="flex items-start gap-4">
                            <div class="w-32 h-20 bg-gray-100 rounded-lg overflow-hidden border border-gray-200 shrink-0 relative">
                                <?php $hero_img = esc_url(get_option('furnihub_hero_image', 'https://images.unsplash.com/photo-1618220179428-22790b46a0eb?ixlib=rb-4.0.3&auto=format&fit=crop&w=1400&q=80')); ?>
                                <img src="<?php echo $hero_img; ?>" id="furnihub_hero_image_preview" class="w-full h-full object-cover" />
                            </div>
                            <div class="flex-1 space-y-2">
                                <div class="flex items-center gap-2">
                                    <input type="text" id="furnihub_hero_image_input" name="furnihub_hero_image" value="<?php echo $hero_img; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-600" />
                                    <button type="button" id="furnihub_hero_image_button" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg text-sm border border-gray-300 whitespace-nowrap"><i class="fa-solid fa-folder-open mr-1"></i> Pilih Gambar</button>
                                </div>
                                <p class="text-xs text-gray-500">Pilih dari Media Library atau masukkan URL gambar resolusi tinggi.</p>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Label / Badge Hero (Paling Atas)</label>
                        <input type="text" id="furnihub_hero_badge_input" name="furnihub_hero_badge" value="<?php echo esc_attr(get_option('furnihub_hero_badge', 'Festival Mebel Jepara 2026')); ?>" placeholder="Contoh: Festival Mebel Jepara 2026" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-600" />
                    </div>

                    <!-- Judul Utama (2 Kolom: Nama Brand + Slogan / Tambahan beserta Pilihan Warna) -->
                    <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 space-y-4">
                        <div class="border-b border-gray-200 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                                    <i class="fa-solid fa-heading text-primary-600"></i> Judul Utama Banner (Hero Title - 2 Kolom)
                                </h4>
                                <p class="text-xs text-gray-500 mt-0.5">Jika nama brand toko Anda panjang, Anda dapat membaginya menjadi 2 baris/kolom dengan warna teks yang dapat disesuaikan masing-masing.</p>
                            </div>
                            <button type="button" onclick="furnihubResetHeroTitleOnly()" class="text-xs text-primary-600 hover:text-primary-800 font-semibold cursor-pointer self-start sm:self-auto whitespace-nowrap">
                                <i class="fa-solid fa-rotate-left mr-1"></i> Reset Judul
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <!-- Kolom 1: Nama Brand -->
                            <div class="space-y-3 bg-white p-4 rounded-lg border border-gray-200">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Kolom 1: Nama Brand / Toko</label>
                                    <input type="text" id="furnihub_hero_brand_text_input" name="furnihub_hero_brand_text" value="<?php echo esc_attr(get_option('furnihub_hero_brand_text', 'ASIA FURNITURE JEPARA')); ?>" placeholder="Contoh: ASIA FURNITURE JEPARA" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-800 font-bold" />
                                    <p class="text-[11px] text-gray-400 mt-1">Ditampilkan tebal pada baris pertama.</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Teks Brand</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" id="furnihub_hero_brand_color_input" name="furnihub_hero_brand_color" value="<?php echo esc_attr(get_option('furnihub_hero_brand_color', '#ffffff')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span id="furnihub_hero_brand_color_code" class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_hero_brand_color', '#ffffff')); ?></span>
                                    </div>
                                    <p class="text-[11px] text-gray-400 mt-0.5">Default: <code>#ffffff</code> (Putih)</p>
                                </div>
                            </div>

                            <!-- Kolom 2: Slogan / Judul Tambahan -->
                            <div class="space-y-3 bg-white p-4 rounded-lg border border-gray-200">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Kolom 2: Teks Tambahan / Slogan</label>
                                    <input type="text" id="furnihub_hero_title_input" name="furnihub_hero_title" value="<?php echo esc_attr(get_option('furnihub_hero_title', '- Toko Online Terpercaya')); ?>" placeholder="Contoh: - Toko Online Terpercaya" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-800 font-bold" />
                                    <p class="text-[11px] text-gray-400 mt-1">Ditampilkan menyambung atau di baris berikutnya jika teks panjang.</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Teks Tambahan</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" id="furnihub_hero_title_color_input" name="furnihub_hero_title_color" value="<?php echo esc_attr(get_option('furnihub_hero_title_color', '#ffffff')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span id="furnihub_hero_title_color_code" class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_hero_title_color', '#ffffff')); ?></span>
                                    </div>
                                    <p class="text-[11px] text-gray-400 mt-0.5">Default: <code>#ffffff</code> (Putih)</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Sub-Judul (Hero Subtitle)</label>
                        <textarea id="furnihub_hero_subtitle_input" name="furnihub_hero_subtitle" rows="2" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-600"><?php echo esc_textarea(get_option('furnihub_hero_subtitle', 'Dapatkan koleksi furnitur berkualitas tinggi langsung dari pengrajin lokal terpercaya dengan garansi keaslian kayu solid.')); ?></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50 p-5 rounded-lg border border-gray-100 mt-4">
                        <!-- Tombol 1 -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-sm font-semibold text-gray-700">Tombol 1 (Utama)</label>
                                <button type="button" onclick="furnihubResetHeroBtn(1)" class="text-xs text-primary-600 hover:text-primary-800 font-semibold cursor-pointer">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Reset Tombol 1
                                </button>
                            </div>
                            <div class="space-y-3">
                                <input type="text" id="furnihub_hero_btn1_text_input" name="furnihub_hero_btn1_text" value="<?php echo esc_attr(get_option('furnihub_hero_btn1_text', 'Belanja Sekarang')); ?>" placeholder="Teks Tombol" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                <input type="text" id="furnihub_hero_btn1_link_input" name="furnihub_hero_btn1_link" value="<?php echo esc_attr(get_option('furnihub_hero_btn1_link', '/shop/')); ?>" placeholder="URL Tujuan (/shop/)" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                <div class="grid grid-cols-2 gap-3 pt-1">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Background</label>
                                        <div class="flex items-center gap-2">
                                            <input type="color" id="furnihub_hero_btn1_bg_color_input" name="furnihub_hero_btn1_bg_color" value="<?php echo esc_attr(get_option('furnihub_hero_btn1_bg_color', '#16a34a')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                            <span id="furnihub_hero_btn1_bg_color_code" class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_hero_btn1_bg_color', '#16a34a')); ?></span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Teks</label>
                                        <div class="flex items-center gap-2">
                                            <input type="color" id="furnihub_hero_btn1_text_color_input" name="furnihub_hero_btn1_text_color" value="<?php echo esc_attr(get_option('furnihub_hero_btn1_text_color', '#ffffff')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                            <span id="furnihub_hero_btn1_text_color_code" class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_hero_btn1_text_color', '#ffffff')); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tombol 2 -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-sm font-semibold text-gray-700">Tombol 2 (Sekunder)</label>
                                <button type="button" onclick="furnihubResetHeroBtn(2)" class="text-xs text-primary-600 hover:text-primary-800 font-semibold cursor-pointer">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Reset Tombol 2
                                </button>
                            </div>
                            <div class="space-y-3">
                                <input type="text" id="furnihub_hero_btn2_text_input" name="furnihub_hero_btn2_text" value="<?php echo esc_attr(get_option('furnihub_hero_btn2_text', 'Lihat Koleksi')); ?>" placeholder="Teks Tombol" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                <input type="text" id="furnihub_hero_btn2_link_input" name="furnihub_hero_btn2_link" value="<?php echo esc_attr(get_option('furnihub_hero_btn2_link', '#kategori-pilihan')); ?>" placeholder="URL Tujuan (#kategori-pilihan)" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                <div class="grid grid-cols-2 gap-3 pt-1">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Background</label>
                                        <div class="flex items-center gap-2">
                                            <input type="color" id="furnihub_hero_btn2_bg_color_input" name="furnihub_hero_btn2_bg_color" value="<?php echo esc_attr(get_option('furnihub_hero_btn2_bg_color', '#374151')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                            <span id="furnihub_hero_btn2_bg_color_code" class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_hero_btn2_bg_color', '#374151')); ?></span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Teks</label>
                                        <div class="flex items-center gap-2">
                                            <input type="color" id="furnihub_hero_btn2_text_color_input" name="furnihub_hero_btn2_text_color" value="<?php echo esc_attr(get_option('furnihub_hero_btn2_text_color', '#ffffff')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                            <span id="furnihub_hero_btn2_text_color_code" class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_hero_btn2_text_color', '#ffffff')); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pengaturan Produk Terlaris & Unggulan di Home -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <h4 class="text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-star text-primary-600"></i> Produk Terlaris & Unggulan (Halaman Depan)
                        </h4>
                        <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Jumlah Produk yang Ditampilkan</label>
                                <div class="flex items-center gap-3">
                                    <input type="number" min="1" max="48" step="1" name="furnihub_home_products_count" value="<?php echo esc_attr(get_option('furnihub_home_products_count', '4')); ?>" class="block w-28 px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-800 font-bold" />
                                    <span class="text-sm font-medium text-gray-600">produk</span>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Tentukan berapa banyak produk yang ingin ditampilkan (Default: <strong>4</strong>).</p>
                            </div>

                            <div class="pt-3 border-t border-gray-200">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Tampilan Kolom per Baris di Beranda (Desktop)</label>
                                <?php $home_cols = get_option('furnihub_home_products_columns', '4'); ?>
                                <div class="flex flex-wrap items-center gap-6">
                                    <label class="inline-flex items-center gap-2.5 cursor-pointer bg-white px-4 py-2.5 rounded-lg border <?php echo ($home_cols !== '5') ? 'border-primary-500 ring-2 ring-primary-100 bg-primary-50/30' : 'border-gray-200'; ?>">
                                        <input type="radio" name="furnihub_home_products_columns" value="4" <?php checked($home_cols !== '5', true); ?> class="text-primary-600 focus:ring-primary-500 h-4 w-4" />
                                        <div>
                                            <span class="text-sm font-bold text-gray-800 block">4 Kolom per Baris</span>
                                            <span class="text-[11px] text-gray-500 block">Default (disarankan jumlah produk 4, 8, atau 12)</span>
                                        </div>
                                    </label>
                                    <label class="inline-flex items-center gap-2.5 cursor-pointer bg-white px-4 py-2.5 rounded-lg border <?php echo ($home_cols === '5') ? 'border-primary-500 ring-2 ring-primary-100 bg-primary-50/30' : 'border-gray-200'; ?>">
                                        <input type="radio" name="furnihub_home_products_columns" value="5" <?php checked($home_cols, '5'); ?> class="text-primary-600 focus:ring-primary-500 h-4 w-4" />
                                        <div>
                                            <span class="text-sm font-bold text-gray-800 block">5 Kolom per Baris</span>
                                            <span class="text-[11px] text-gray-500 block">Cocok untuk jumlah produk 5, 10, atau 15</span>
                                        </div>
                                    </label>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">
                                    <i class="fa-solid fa-circle-info text-primary-500 mr-1"></i>
                                    Pengaturan ini menentukan berapa kartu produk yang tampil berjajar dalam 1 baris pada layar laptop/desktop.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Kategori Pilihan (Home) -->
                <div id="tab-categories" class="tab-content hidden space-y-6">
                    <div class="border-b pb-4">
                        <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                            <i class="fa-solid fa-shapes text-emerald-600"></i> Pengaturan Kategori Pilihan (Halaman Depan)
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">
                            Centang kategori yang ingin ditampilkan di Beranda (Home). Ikon/gambar yang Anda atur di sini akan <strong>otomatis sama persis</strong> tampil di Halaman Depan dan di Etalase Toko (Drawer & Profil Toko Seller).
                        </p>
                    </div>

                    <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Maksimal Kategori yang Muncul di Beranda</label>
                            <div class="flex items-center gap-3">
                                <input type="number" min="1" max="24" step="1" name="furnihub_home_categories_count" value="<?php echo esc_attr(get_option('furnihub_home_categories_count', '6')); ?>" class="block w-28 px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-800 font-bold" />
                                <span class="text-sm font-medium text-gray-600">kategori</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Jika ada lebih banyak kategori yang dicentang daripada batas ini, hanya batas ini yang akan dimunculkan.</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0 pt-2 md:pt-0">
                            <button type="button" onclick="document.querySelectorAll('.cat-home-checkbox').forEach(c => c.checked = true);" class="px-3 py-1.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-bold rounded-lg transition shadow-2xs">
                                <i class="fa-solid fa-check-double text-emerald-600 mr-1"></i> Centang Semua
                            </button>
                            <button type="button" onclick="document.querySelectorAll('.cat-home-checkbox').forEach(c => c.checked = false);" class="px-3 py-1.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-bold rounded-lg transition shadow-2xs">
                                <i class="fa-solid fa-xmark text-rose-500 mr-1"></i> Hapus Semua Ceklist
                            </button>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-bold text-gray-800">Daftar Kategori Produk (Checklist Home & Ikon)</h4>
                            <span class="text-xs text-gray-500">Ikon di sini sinkron otomatis dengan <strong>Etalase Toko</strong></span>
                        </div>

                        <!-- Fallback input agar saat semua uncheck tetap tersimpan kosong -->
                        <input type="hidden" name="furnihub_home_selected_categories" value="" />

                        <?php
                        $all_cats = get_terms( array(
                            'taxonomy'   => 'product_cat',
                            'hide_empty' => false,
                        ) );
                        $saved_cat_images = get_option('furnihub_category_images', array());
                        if ( ! is_array($saved_cat_images) ) $saved_cat_images = array();

                        $raw_selected = get_option('furnihub_home_selected_categories', null);
                        $default_fa_icons = ['fa-couch', 'fa-bed', 'fa-utensils', 'fa-briefcase', 'fa-door-closed', 'fa-tree'];
                        $idx = 0;

                        if ( ! empty($all_cats) && ! is_wp_error($all_cats) ) :
                        ?>
                            <div class="space-y-3">
                                <?php foreach ( $all_cats as $cat_item ) : 
                                    $c_id = $cat_item->term_id;
                                    $c_val = isset($saved_cat_images[$c_id]) ? $saved_cat_images[$c_id] : '';
                                    
                                    // Default check 6 kategori pertama jika belum pernah disimpan
                                    if ( $raw_selected === null ) {
                                        $is_checked = ($idx < 6);
                                    } else {
                                        $is_checked = is_array($raw_selected) && in_array($c_id, array_map('intval', $raw_selected));
                                    }

                                    // Fallback to WooCommerce thumbnail if exists
                                    $wc_thumb = '';
                                    if ( empty($c_val) && function_exists('get_term_meta') ) {
                                        $t_id = get_term_meta( $c_id, 'thumbnail_id', true );
                                        if ( $t_id ) {
                                            $wc_thumb = wp_get_attachment_url( $t_id );
                                        }
                                    }
                                    $active_val = ! empty($c_val) ? $c_val : $wc_thumb;
                                    $is_img = ! empty($active_val) && ( filter_var($active_val, FILTER_VALIDATE_URL) || strpos($active_val, 'http') === 0 || strpos($active_val, '/') === 0 );
                                    $fallback_fa = $default_fa_icons[$idx % 6];
                                    $idx++;
                                ?>
                                    <div class="bg-white p-4 rounded-xl border <?php echo $is_checked ? 'border-emerald-300 bg-emerald-50/20' : 'border-gray-200'; ?> shadow-sm flex flex-col sm:flex-row items-center gap-4 hover:border-emerald-400 transition">
                                        <!-- Checklist untuk Halaman Depan (Home) -->
                                        <div class="flex items-center shrink-0 pr-2 sm:border-r border-gray-200">
                                            <label class="flex items-center gap-2 cursor-pointer select-none bg-white border border-gray-200 hover:border-emerald-500 px-3 py-2 rounded-xl transition shadow-2xs">
                                                <input type="checkbox" 
                                                       name="furnihub_home_selected_categories[]" 
                                                       value="<?php echo esc_attr($c_id); ?>" 
                                                       <?php checked($is_checked, true); ?> 
                                                       class="cat-home-checkbox w-4 h-4 text-emerald-600 rounded border-gray-300 focus:ring-emerald-500 cursor-pointer">
                                                <span class="text-xs font-bold text-gray-800 whitespace-nowrap">Tampil di Home</span>
                                            </label>
                                        </div>

                                        <!-- Preview Box Ikon / Gambar (Sama Persis di Home & Etalase Toko) -->
                                        <div class="w-14 h-14 rounded-2xl bg-gray-50 border-2 border-gray-200 shrink-0 flex items-center justify-center p-1.5 overflow-hidden shadow-xs relative">
                                            <img src="<?php echo $is_img ? esc_url($active_val) : ''; ?>" id="cat_img_preview_<?php echo $c_id; ?>" class="w-full h-full object-contain <?php echo $is_img ? 'block' : 'hidden'; ?>" alt="Preview" />
                                            <i id="cat_icon_preview_<?php echo $c_id; ?>" class="fa-solid <?php echo !$is_img ? ( !empty($active_val) ? esc_attr($active_val) : esc_attr($fallback_fa) ) : ''; ?> text-emerald-600 text-2xl <?php echo !$is_img ? 'block' : 'hidden'; ?>"></i>
                                        </div>

                                        <!-- Title & Input -->
                                        <div class="flex-1 w-full sm:w-auto min-w-0">
                                            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                                <span class="font-bold text-gray-900 text-sm"><?php echo esc_html($cat_item->name); ?></span>
                                                <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded font-mono">slug: <?php echo esc_html($cat_item->slug); ?></span>
                                                <?php if ( $is_checked ) : ?>
                                                    <span class="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded font-bold uppercase tracking-wider"><i class="fa-solid fa-check"></i> Aktif di Home</span>
                                                <?php endif; ?>
                                                <?php if ( ! empty($wc_thumb) && empty($c_val) ) : ?>
                                                    <span class="text-[10px] bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-medium">Auto WC Thumbnail</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <input type="text" 
                                                       id="cat_img_input_<?php echo $c_id; ?>" 
                                                       name="furnihub_category_images[<?php echo $c_id; ?>]" 
                                                       data-cat-id="<?php echo $c_id; ?>" 
                                                       value="<?php echo esc_attr($c_val); ?>" 
                                                       placeholder="URL Gambar atau nama icon FontAwesome (cth: fa-couch)" 
                                                       class="cat-img-input flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 font-mono text-xs focus:ring-primary-500 focus:border-primary-500" />
                                                
                                                <button type="button" 
                                                        data-cat-id="<?php echo $c_id; ?>" 
                                                        class="btn-choose-cat-image px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-medium rounded-lg text-sm border border-emerald-200 whitespace-nowrap transition flex items-center gap-1.5">
                                                    <i class="fa-solid fa-folder-open text-emerald-600"></i> Pilih Gambar
                                                </button>
                                                
                                                <button type="button" 
                                                        data-cat-id="<?php echo $c_id; ?>" 
                                                        class="btn-clear-cat-image px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 font-medium rounded-lg text-sm border border-gray-300 whitespace-nowrap transition" title="Hapus Gambar / Reset">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-amber-800 text-sm">
                                <i class="fa-solid fa-triangle-exclamation mr-1.5"></i> Belum ada kategori produk di WooCommerce. Silakan tambahkan kategori di menu <strong>Produk &gt; Kategori</strong> terlebih dahulu.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Section: Shop Banner -->
                <div id="tab-shop" class="tab-content hidden space-y-5">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-solid fa-store text-primary-600"></i> Pengaturan Banner Halaman Shop
                    </h3>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Gambar Latar Shop (URL)</label>
                        <div class="flex items-start gap-4">
                            <div class="w-32 h-20 bg-gray-100 rounded-lg overflow-hidden border border-gray-200 shrink-0 relative">
                                <?php $shop_img = esc_url(get_option('furnihub_shop_hero_image', 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80')); ?>
                                <img src="<?php echo $shop_img; ?>" id="furnihub_shop_hero_image_preview" class="w-full h-full object-cover" />
                            </div>
                            <div class="flex-1 space-y-2">
                                <div class="flex items-center gap-2">
                                    <input type="text" id="furnihub_shop_hero_image_input" name="furnihub_shop_hero_image" value="<?php echo $shop_img; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-600" />
                                    <button type="button" id="furnihub_shop_hero_image_button" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg text-sm border border-gray-300 whitespace-nowrap"><i class="fa-solid fa-folder-open mr-1"></i> Pilih Gambar</button>
                                </div>
                                <p class="text-xs text-gray-500">Pilih dari Media Library atau masukkan URL gambar.</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Label / Badge Gambar</label>
                            <input type="text" name="furnihub_shop_hero_badge" value="<?php echo esc_attr(get_option('furnihub_shop_hero_badge', 'Tren 2026')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-600" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Teks Gambar (Kanan Bawah)</label>
                            <input type="text" name="furnihub_shop_hero_badge_title" value="<?php echo esc_attr(get_option('furnihub_shop_hero_badge_title', 'Koleksi Furnitur Premium')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-600" />
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Utama (Sebelah Kiri)</label>
                        <input type="text" name="furnihub_shop_hero_title" value="<?php echo esc_attr(get_option('furnihub_shop_hero_title', 'Temukan Furnitur & Mebel Terbaik untuk Hunian Anda')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-600" />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Sub-Judul (Sebelah Kiri)</label>
                        <textarea name="furnihub_shop_hero_subtitle" rows="2" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-600"><?php echo esc_textarea(get_option('furnihub_shop_hero_subtitle', 'Jelajahi ribuan koleksi mebel berkualitas premium dengan bahan kayu pilihan langsung dari pengrajin terpercaya. Dapatkan promo istimewa dan layanan custom desain.')); ?></textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50 p-5 rounded-lg border border-gray-100 mt-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Tombol 1 (Hitam - Katalog)</label>
                            <div class="space-y-3">
                                <input type="text" name="furnihub_shop_hero_btn1_text" value="<?php echo esc_attr(get_option('furnihub_shop_hero_btn1_text', 'Jelajahi Sekarang')); ?>" placeholder="Teks Tombol" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 font-medium" />
                                <input type="text" name="furnihub_shop_hero_btn1_link" value="<?php echo esc_attr(get_option('furnihub_shop_hero_btn1_link', '/shop/')); ?>" placeholder="/shop/" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 font-mono" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Tombol 2 (Putih - Promo & Konsultasi)</label>
                            <div class="space-y-3">
                                <input type="text" name="furnihub_shop_hero_btn2_text" value="<?php echo esc_attr(get_option('furnihub_shop_hero_btn2_text', 'Artikel Terbaru')); ?>" placeholder="Teks Tombol" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 font-medium" />
                                <input type="text" name="furnihub_shop_hero_btn2_link" value="<?php echo esc_attr(get_option('furnihub_shop_hero_btn2_link', '/blog/')); ?>" placeholder="/blog/" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 font-mono" />
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 p-3 bg-blue-50/70 border border-blue-200 rounded-lg text-xs text-blue-800 space-y-1">
                        <p class="font-bold flex items-center gap-1.5"><i class="fa-solid fa-circle-info text-blue-600"></i> Catatan Penggunaan URL Tombol:</p>
                        <p>Cukup masukkan path halaman internal seperti <code>/shop/</code>, <code>/blog/</code>, <code>#furnihub-catalog-section</code>, atau link WhatsApp (contoh: <code>https://wa.me/62812...</code>). Sistem otomatis mendeteksi URL domain website Anda tanpa perlu mengetik ulang domain lengkap.</p>
                    </div>

                    <!-- Pengaturan Jumlah Kolom Produk di Halaman Shop (PC / Layar Lebar) -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <h4 class="text-base font-bold text-gray-800 mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-table-cells text-primary-600"></i> Jumlah Tampilan Produk Per Baris di PC (Halaman Shop / Katalog)
                        </h4>
                        <p class="text-xs text-gray-500 mb-4">Tentukan berapa banyak kolom produk yang tampil dalam satu baris di layar komputer / laptop (PC).</p>

                        <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 max-w-md">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Pilihan Kolom Per Baris (Desktop / PC)</label>
                            <?php $shop_cols = get_option('furnihub_shop_products_columns', '5'); ?>
                            <select name="furnihub_shop_products_columns" class="block w-full px-3 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-800 font-semibold bg-white">
                                <option value="3" <?php selected($shop_cols, '3'); ?>>3 Kolom Per Baris (Kartu Produk Lebih Besar)</option>
                                <option value="4" <?php selected($shop_cols, '4'); ?>>4 Kolom Per Baris (Standar Seimbang)</option>
                                <option value="5" <?php selected($shop_cols, '5'); ?>>5 Kolom Per Baris (Default Tema FurniHub)</option>
                                <option value="6" <?php selected($shop_cols, '6'); ?>>6 Kolom Per Baris (Kompak & Padat)</option>
                            </select>
                            <p class="text-[11px] text-gray-400 mt-2">Pada layar HP (Mobile), tampilan otomatis responsif 2 kolom agar nyaman dan mudah dijelajahi oleh pembeli.</p>
                        </div>
                    </div>

                    <!-- Pengaturan Produk Serupa -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <h4 class="text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-boxes-stacked text-primary-600"></i> Produk Serupa dari Toko Ini (Single Product)
                        </h4>
                        <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 space-y-3">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Jumlah Produk Serupa yang Ditampilkan</label>
                                <div class="flex items-center gap-3">
                                    <input type="number" min="0" max="24" step="1" name="furnihub_related_products_count" value="<?php echo esc_attr(get_option('furnihub_related_products_count', '4')); ?>" class="block w-28 px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-800 font-bold" />
                                    <span class="text-sm font-medium text-gray-600">produk</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pengaturan Accordion / Tab Deskripsi Produk (Single Product) -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <h4 class="text-base font-bold text-gray-800 mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-list-check text-primary-600"></i> Pengaturan Accordion Deskripsi Produk (Single Product)
                        </h4>
                        <p class="text-xs text-gray-500 mb-4">Atur tampilan bagian informasi produk (Deskripsi, Spesifikasi Teknis, dan Ulasan) pada halaman detail produk.</p>
                        
                        <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Format Tampilan di Komputer / PC</label>
                                    <select name="furnihub_product_accordion_style" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 bg-white">
                                        <option value="accordion" <?php selected(get_option('furnihub_product_accordion_style', 'accordion'), 'accordion'); ?>>Accordion (Buka-Tutup per Bagian - Sesuai Foto)</option>
                                        <option value="tabs" <?php selected(get_option('furnihub_product_accordion_style', 'accordion'), 'tabs'); ?>>Tab Horizontal (Sejajar ke Samping)</option>
                                    </select>
                                    <p class="text-[11px] text-gray-400 mt-1">Pilih apakah di PC tampil sebagai Accordion (buka-tutup ke bawah) atau Tab horizontal.</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Tab / Bagian Terbuka Pertama Kali</label>
                                    <select name="furnihub_product_accordion_default" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 bg-white">
                                        <option value="desc" <?php selected(get_option('furnihub_product_accordion_default', 'desc'), 'desc'); ?>>Buka Deskripsi Produk (Default)</option>
                                        <option value="specs" <?php selected(get_option('furnihub_product_accordion_default', 'desc'), 'specs'); ?>>Buka Spesifikasi Saja</option>
                                        <option value="reviews" <?php selected(get_option('furnihub_product_accordion_default', 'desc'), 'reviews'); ?>>Buka Ulasan Saja</option>
                                        <option value="all_open" <?php selected(get_option('furnihub_product_accordion_default', 'desc'), 'all_open'); ?>>Buka Semua Sekaligus (HP Accordion)</option>
                                        <option value="all_closed" <?php selected(get_option('furnihub_product_accordion_default', 'desc'), 'all_closed'); ?>>Tutup Semua (HP Accordion Rapat)</option>
                                    </select>
                                    <p class="text-[11px] text-gray-400 mt-1">Menentukan tab di PC atau accordion di HP yang aktif terbuka saat pertama dibuka.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-gray-200">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">Judul Tab Deskripsi</label>
                                    <input type="text" name="furnihub_accordion_title_desc" value="<?php echo esc_attr(get_option('furnihub_accordion_title_desc', 'Deskripsi Produk')); ?>" placeholder="Deskripsi Produk" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">Judul Tab Spesifikasi</label>
                                    <input type="text" name="furnihub_accordion_title_specs" value="<?php echo esc_attr(get_option('furnihub_accordion_title_specs', 'Spesifikasi Produk')); ?>" placeholder="Spesifikasi Produk" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">Judul Tab Ulasan</label>
                                    <input type="text" name="furnihub_accordion_title_reviews" value="<?php echo esc_attr(get_option('furnihub_accordion_title_reviews', 'Ulasan Pembeli')); ?>" placeholder="Ulasan Pembeli" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pengaturan Tombol Kartu Produk (Lihat Detail) -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <h4 class="text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-rectangle-list text-primary-600"></i> Tombol Kartu Produk (Etalase / Grid)
                        </h4>
                        <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Teks Tombol</label>
                                <input type="text" name="furnihub_card_btn_text" value="<?php echo esc_attr(get_option('furnihub_card_btn_text', 'Lihat Detail')); ?>" placeholder="Lihat Detail" class="block w-full max-w-sm px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-800 font-medium" />
                                <p class="text-xs text-gray-500 mt-1">Default: <strong>Lihat Detail</strong> (berlaku di halaman Home, Toko, dan Produk Serupa).</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1 max-w-md">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Warna Background Tombol</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="furnihub_card_btn_bg_color" value="<?php echo esc_attr(get_option('furnihub_card_btn_bg_color', '#f0fdf4')); ?>" class="h-9 w-12 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_card_btn_bg_color', '#f0fdf4')); ?></span>
                                    </div>
                                    <p class="text-[11px] text-gray-400 mt-1">Default: <code>#f0fdf4</code> (Hijau Muda)</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">Warna Teks Tombol</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="furnihub_card_btn_text_color" value="<?php echo esc_attr(get_option('furnihub_card_btn_text_color', '#16a34a')); ?>" class="h-9 w-12 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_card_btn_text_color', '#16a34a')); ?></span>
                                    </div>
                                    <p class="text-[11px] text-gray-400 mt-1">Default: <code>#16a34a</code> (Hijau)</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Rating & Injeksi Ulasan -->
                <div id="tab-rating" class="tab-content hidden space-y-6">
                    <div class="border-b pb-4">
                        <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                            <i class="fa-solid fa-star text-amber-500"></i> Rating Bintang &amp; Injeksi Ulasan
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">Sesuaikan logika rating bintang otomatis (frontend &amp; Google Schema) serta eksekusi skrip injeksi ulasan pembeli seperti tema Tokoku.</p>
                    </div>

                    <!-- Card 1: Rating Bintang Otomatis -->
                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-200 space-y-4">
                        <div>
                            <h4 class="font-bold text-gray-900 text-base flex items-center gap-2">
                                <i class="fa-solid fa-wand-magic-sparkles text-amber-500"></i> 1. Rating Bintang &amp; Jumlah Terjual Otomatis
                            </h4>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                Jika produk belum memiliki rating/ulasan asli, sistem menghitung skor bintang (4.5 – 5.0) dan jumlah terjual secara deterministik berdasar ID produk (rumus tema Tokoku). Sistem juga menyuntikkan <b>AggregateRating</b> ke dalam Rich Snippet Google JSON-LD.
                            </p>
                        </div>

                        <label class="flex items-start gap-3 p-4 bg-white border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 transition">
                            <input type="hidden" name="furnihub_enable_dummy_rating" value="0" />
                            <input type="checkbox" name="furnihub_enable_dummy_rating" value="1" <?php checked('1', get_option('furnihub_enable_dummy_rating', '1')); ?> class="mt-1 h-5 w-5 text-primary-600 rounded border-gray-300 focus:ring-primary-500" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Aktifkan Rating Bintang &amp; Terjual Otomatis</span>
                                <span class="block text-xs text-gray-500 mt-0.5">Aktifkan untuk menampilkan bintang kuning &amp; jumlah terjual di Halaman Utama, Katalog Shop, Single Product, dan Schema Google. (Jika dinonaktifkan dan belum ada review, tidak akan ditampilkan).</span>
                            </div>
                        </label>
                    </div>

                    <!-- Card 2: Skrip Injeksi Ulasan Asli ke Database -->
                    <?php
                    $inject_preset_val = get_option('furnihub_inject_reviews_per_product', '12_20');
                    $inject_nonce      = wp_create_nonce('furnihub_review_inject_nonce');
                    $purge_url         = wp_nonce_url( add_query_arg( 'injek_ulasan', 'hapus', home_url('/') ), 'furnihub_purge_injected_reviews' );
                    ?>
                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-200 space-y-4">
                        <div>
                            <h4 class="font-bold text-gray-900 text-base flex items-center gap-2">
                                <i class="fa-solid fa-database text-blue-600"></i> 2. Injeksi Ulasan &amp; Testimoni Neuromarketing
                            </h4>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                Menyuntikkan ulasan pembeli bergaya <strong>neuromarketing &amp; social proof</strong> ke database WooCommerce (otomatis menyesuaikan kategori <strong>Mimbar/Masjid</strong> dan <strong>Furnitur</strong>, dengan campuran rating bintang 5 &amp; 4 yang realistis).
                            </p>
                        </div>

                        <div class="bg-white border border-gray-200 rounded-lg p-4">
                            <label class="block text-sm font-semibold text-gray-800 mb-1.5">Target Jumlah Ulasan per Produk</label>
                            <select id="furnihub_inject_reviews_per_product" name="furnihub_inject_reviews_per_product" class="w-full md:w-1/2 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 focus:ring-blue-500">
                                <option value="8_12" <?php selected('8_12', $inject_preset_val); ?>>8 – 12 ulasan per produk</option>
                                <option value="12_20" <?php selected('12_20', $inject_preset_val); ?>>12 – 20 ulasan per produk (Rekomendasi)</option>
                                <option value="20_30" <?php selected('20_30', $inject_preset_val); ?>>20 – 30 ulasan per produk (Ramai)</option>
                                <option value="30_45" <?php selected('30_45', $inject_preset_val); ?>>30 – 45 ulasan per produk (Sangat Ramai)</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Setiap produk mendapat jumlah acak dalam rentang ini agar terlihat natural.</p>
                        </div>

                        <label class="flex items-start gap-3 p-4 bg-white border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 transition">
                            <input type="hidden" name="furnihub_enable_inject_reviews" value="0" />
                            <input type="checkbox" name="furnihub_enable_inject_reviews" value="1" <?php checked('1', get_option('furnihub_enable_inject_reviews', '0')); ?> class="mt-1 h-5 w-5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Izinkan Endpoint URL Injeksi Ulasan (<code>/?injek_ulasan=gas</code>)</span>
                                <span class="block text-xs text-gray-500 mt-0.5">Opsional jika ingin menjalankan lewat URL tab baru. Untuk tombol AJAX di bawah, bisa langsung dijalankan tanpa membuka tab baru.</span>
                            </div>
                        </label>

                        <!-- Box Eksekusi Injeksi -->
                        <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg space-y-3">
                            <h5 class="text-sm font-bold text-blue-900 flex items-center gap-2 m-0">
                                <i class="fa-solid fa-rocket text-blue-600"></i> Eksekusi Injeksi Ulasan Sekarang
                            </h5>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <button type="button" id="furnihub-btn-inject-ajax" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm transition cursor-pointer">
                                    <i class="fa-solid fa-bolt"></i> <span>Jalankan Injeksi Ulasan Sekarang</span>
                                </button>
                                <a href="<?php echo esc_url( home_url('/?injek_ulasan=gas') ); ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-gray-50 text-blue-700 border border-blue-300 text-xs font-semibold rounded-lg transition no-underline">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Via Tab Baru
                                </a>
                                <button type="button" id="furnihub-btn-purge-reviews" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-red-50 text-red-600 border border-red-200 text-xs font-semibold rounded-lg transition cursor-pointer">
                                    <i class="fa-solid fa-trash-can"></i> <span>Hapus Ulasan Injeksi</span>
                                </button>
                            </div>
                            <div id="furnihub-inject-progress-box" class="hidden text-xs bg-white border border-blue-200 rounded-lg p-3 text-gray-700"></div>
                            <div class="text-[11px] text-blue-700 space-y-1 bg-white/70 p-2.5 rounded border border-blue-100">
                                <p class="m-0"><i class="fa-solid fa-info-circle mr-1"></i> Sistem memproses <b>50 produk per batch</b> agar server tetap ringan, dan tidak menduplikasi ulasan yang sudah ada.</p>
                                <p class="m-0"><i class="fa-solid fa-shield-halved mr-1"></i> Tombol <b>Hapus Ulasan Injeksi</b> hanya menghapus ulasan hasil injeksi (ulasan asli pelanggan Anda tetap aman). <a href="<?php echo esc_url($purge_url); ?>" target="_blank" class="underline text-blue-700">Link hapus manual</a></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: CTA Banner -->
                <div id="tab-cta" class="tab-content hidden space-y-5">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-solid fa-bullhorn text-primary-600"></i> Banner Ajakan (Call to Action Bawah)
                    </h3>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Banner (CTA Title)</label>
                        <input type="text" name="furnihub_cta_title" value="<?php echo esc_attr(get_option('furnihub_cta_title', 'Punya Masalah Interior?')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-700 font-medium" />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Teks Penjelasan (CTA Text)</label>
                        <textarea name="furnihub_cta_text" rows="3" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-700"><?php echo esc_textarea(get_option('furnihub_cta_text', 'Konsultasikan kebutuhan desain interior dan furnitur custom Anda langsung bersama pengrajin dan desainer ahli kami dengan material kayu solid terbaik.')); ?></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50 p-5 rounded-lg border border-gray-100 mt-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Teks Tombol CTA</label>
                            <input type="text" name="furnihub_cta_btn_text" value="<?php echo esc_attr(get_option('furnihub_cta_btn_text', 'Menerima Order Custom')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-700 font-medium" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">URL Tujuan Tombol (Bisa Link WA / Halaman)</label>
                            <input type="text" name="furnihub_cta_btn_link" value="<?php echo esc_attr(get_option('furnihub_cta_btn_link', '/shop/')); ?>" placeholder="/shop/" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-700 font-mono" />
                        </div>
                    </div>
                    <div class="mt-2 p-3 bg-blue-50/70 border border-blue-200 rounded-lg text-xs text-blue-800 space-y-1">
                        <p class="font-bold flex items-center gap-1.5"><i class="fa-solid fa-circle-info text-blue-600"></i> Catatan Penggunaan URL:</p>
                        <p>Bisa diisi path internal seperti <code>/shop/</code> (otomatis mendeteksi domain website), atau link WhatsApp admin (contoh: <code>https://wa.me/62812...</code>).</p>
                    </div>

                    <!-- Kustomisasi Warna Banner CTA -->
                    <div class="pt-5 border-t border-gray-200">
                        <h4 class="text-sm font-bold text-gray-800 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-palette text-primary-600"></i> Kustomisasi Warna Banner & Tombol
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 bg-gray-50 p-5 rounded-xl border border-gray-200">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Warna Background Banner</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="furnihub_cta_bg_color" value="<?php echo esc_attr(get_option('furnihub_cta_bg_color', '#16a34a')); ?>" class="h-9 w-12 rounded border border-gray-300 cursor-pointer p-0.5" />
                                    <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_cta_bg_color', '#16a34a')); ?></span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Warna Teks Banner</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="furnihub_cta_text_color" value="<?php echo esc_attr(get_option('furnihub_cta_text_color', '#ffffff')); ?>" class="h-9 w-12 rounded border border-gray-300 cursor-pointer p-0.5" />
                                    <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_cta_text_color', '#ffffff')); ?></span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Warna Background Tombol</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="furnihub_cta_btn_bg_color" value="<?php echo esc_attr(get_option('furnihub_cta_btn_bg_color', '#ffffff')); ?>" class="h-9 w-12 rounded border border-gray-300 cursor-pointer p-0.5" />
                                    <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_cta_btn_bg_color', '#ffffff')); ?></span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Warna Teks Tombol</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="furnihub_cta_btn_text_color" value="<?php echo esc_attr(get_option('furnihub_cta_btn_text_color', '#15803d')); ?>" class="h-9 w-12 rounded border border-gray-300 cursor-pointer p-0.5" />
                                    <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_cta_btn_text_color', '#15803d')); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Navigasi & Footer -->
                <div id="tab-nav" class="tab-content hidden space-y-5">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-solid fa-link text-primary-600"></i> Navigasi Atas (Header)
                    </h3>
                    
                    <div class="grid grid-cols-1 gap-6">
                        <div class="bg-gray-50 p-5 rounded-lg border border-gray-100">
                            <label class="block text-sm font-semibold text-gray-700 mb-4">Pengaturan Sub-Menu (Bawah Header)</label>
                            <div class="space-y-3">
                                <div>
                                    <span class="block text-sm font-medium text-gray-600 mb-2">Visibilitas Sub-Menu:</span>
                                    <select name="furnihub_enable_secondary_menu" class="w-full md:w-1/2 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600 focus:ring-primary-500">
                                        <option value="0" <?php selected('0', get_option('furnihub_enable_secondary_menu', '0')); ?>>Off (Disembunyikan Semua)</option>
                                        <option value="all" <?php selected('all', get_option('furnihub_enable_secondary_menu', '0')); ?>>Tampil di Semua Perangkat (PC, Tablet, HP)</option>
                                        <option value="desktop" <?php selected('desktop', get_option('furnihub_enable_secondary_menu', '0')); ?>>Tampil di PC / Desktop Saja</option>
                                        <option value="mobile" <?php selected('mobile', get_option('furnihub_enable_secondary_menu', '0')); ?>>Tampil di Tablet & HP Saja</option>
                                    </select>
                                </div>
                                <p class="text-xs text-gray-500">Untuk memunculkan, Anda harus mengisi menunya terlebih dahulu di <b>Tampilan &gt; Menu (Appearance &gt; Menus)</b> pada lokasi <b>"Menu Bawah Header"</b>.</p>
                            </div>
                        </div>

                        <div class="bg-gray-50 p-5 rounded-lg border border-gray-100">
                            <label class="block text-sm font-semibold text-gray-700 mb-4">Tautan Navigasi Atas (Header)</label>
                            <div class="space-y-4">
                                <div class="flex items-center gap-2">
                                    <span class="w-32 text-sm font-medium text-gray-600">Menu Shop:</span>
                                    <input type="text" name="furnihub_nav_shop_text" value="<?php echo esc_attr(get_option('furnihub_nav_shop_text', 'Semua Produk')); ?>" class="w-1/3 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" placeholder="Teks Menu" />
                                    <input type="text" name="furnihub_nav_shop_link" value="<?php echo esc_attr(get_option('furnihub_nav_shop_link', '/shop/')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" placeholder="URL Tujuan" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-32 text-sm font-medium text-gray-600">Menu Promo:</span>
                                    <input type="text" name="furnihub_nav_promo_text" value="<?php echo esc_attr(get_option('furnihub_nav_promo_text', 'Promo')); ?>" class="w-1/3 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" placeholder="Teks Menu" />
                                    <input type="text" name="furnihub_nav_promo_link" value="<?php echo esc_attr(get_option('furnihub_nav_promo_link', '#')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" placeholder="URL Tujuan" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-32 text-sm font-medium text-gray-600">Menu Inspirasi:</span>
                                    <input type="text" name="furnihub_nav_inspiration_text" value="<?php echo esc_attr(get_option('furnihub_nav_inspiration_text', 'Inspirasi Ruangan')); ?>" class="w-1/3 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" placeholder="Teks Menu" />
                                    <input type="text" name="furnihub_nav_inspiration_link" value="<?php echo esc_attr(get_option('furnihub_nav_inspiration_link', '#')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" placeholder="URL Tujuan" />
                                </div>
                                <div class="flex items-center">
                                    <span class="w-32 text-sm font-medium text-gray-600">Menu Masuk:</span>
                                    <input type="text" name="furnihub_nav_login_link" value="<?php echo esc_attr(get_option('furnihub_nav_login_link', home_url('/login/'))); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                </div>
                                <div class="flex items-center">
                                    <span class="w-32 text-sm font-medium text-gray-600">Menu Daftar:</span>
                                    <input type="text" name="furnihub_nav_register_link" value="<?php echo esc_attr(get_option('furnihub_nav_register_link', home_url('/login/'))); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Footer & Sosmed -->
                <div id="tab-footer" class="tab-content hidden space-y-5">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-solid fa-shoe-prints text-primary-600"></i> Menu Footer & Sosial Media
                    </h3>
                    
                    <div class="grid grid-cols-1 gap-6">
                        <div class="bg-gray-50 p-5 rounded-lg border border-gray-100">
                            <label class="block text-sm font-semibold text-gray-700 mb-4">Branding Website (Logo & Deskripsi)</label>
                            <div class="space-y-4">
                                <div class="flex items-start gap-4 mb-4">
                                    <div class="w-16 h-16 bg-gray-100 rounded-lg overflow-hidden border border-gray-200 shrink-0 flex items-center justify-center relative">
                                        <?php 
                                            $logo_val = get_option('furnihub_footer_logo_icon', 'fa-couch');
                                            $is_url = filter_var($logo_val, FILTER_VALIDATE_URL) || strpos($logo_val, 'http') === 0 || strpos($logo_val, '/') === 0;
                                        ?>
                                        <img src="<?php echo $is_url ? esc_url($logo_val) : ''; ?>" id="furnihub_logo_image_preview" class="w-full h-full object-contain p-2 <?php echo $is_url ? 'block' : 'hidden'; ?>" />
                                        <i id="furnihub_logo_fa_preview" class="fa-solid <?php echo !$is_url ? esc_attr($logo_val) : ''; ?> text-primary-500 text-3xl <?php echo !$is_url ? 'block' : 'hidden'; ?>"></i>
                                    </div>
                                    <div class="flex-1 space-y-2">
                                        <span class="block text-sm font-medium text-gray-600">Logo Gambar / Ikon (FA):</span>
                                        <div class="flex items-center gap-2">
                                            <input type="text" id="furnihub_logo_image_input" name="furnihub_footer_logo_icon" value="<?php echo esc_attr($logo_val); ?>" placeholder="fa-couch atau URL gambar" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                            <button type="button" id="furnihub_logo_image_button" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg text-sm border border-gray-300 whitespace-nowrap"><i class="fa-solid fa-folder-open mr-1"></i> Pilih Gambar</button>
                                        </div>
                                        <p class="text-xs text-gray-500">Ketik class FontAwesome (cth: fa-couch) ATAU pilih gambar dari Media Library.</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-32 text-sm font-medium text-gray-600">Teks Logo:</span>
                                    <input type="text" name="furnihub_footer_logo_text" value="<?php echo esc_attr(get_option('furnihub_footer_logo_text', 'FurniHub')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                </div>
                                <div>
                                    <span class="block mb-1 text-sm font-medium text-gray-600">Deskripsi Singkat:</span>
                                    <textarea name="furnihub_footer_description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600"><?php echo esc_textarea(get_option('furnihub_footer_description', 'Penyedia furnitur dan mebel kayu jati berkualitas tinggi langsung dari pengrajin terbaik Jepara dengan garansi keaslian kayu solid serta pengiriman aman ke seluruh Indonesia.')); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50 p-5 rounded-lg border border-gray-100">
                            <label class="block text-sm font-semibold text-gray-700 mb-4">Link Sosial Media</label>
                            <div class="space-y-4">
                                <div class="flex items-center gap-2">
                                    <span class="w-24 text-sm font-medium text-gray-600"><i class="fa-brands fa-instagram"></i> Instagram:</span>
                                    <input type="text" name="furnihub_social_ig" value="<?php echo esc_attr(get_option('furnihub_social_ig', '#')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-24 text-sm font-medium text-gray-600"><i class="fa-brands fa-facebook"></i> Facebook:</span>
                                    <input type="text" name="furnihub_social_fb" value="<?php echo esc_attr(get_option('furnihub_social_fb', '#')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-24 text-sm font-medium text-gray-600"><i class="fa-brands fa-x-twitter"></i> X / Twitter:</span>
                                    <input type="text" name="furnihub_social_x" value="<?php echo esc_attr(get_option('furnihub_social_x', '#')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-24 text-sm font-medium text-gray-600"><i class="fa-brands fa-youtube"></i> YouTube:</span>
                                    <input type="text" name="furnihub_social_yt" value="<?php echo esc_attr(get_option('furnihub_social_yt', '#')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-24 text-sm font-medium text-gray-600"><i class="fa-brands fa-tiktok"></i> TikTok:</span>
                                    <input type="text" name="furnihub_social_tiktok" value="<?php echo esc_attr(get_option('furnihub_social_tiktok', '#')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-24 text-sm font-medium text-gray-600"><i class="fa-brands fa-threads"></i> Threads:</span>
                                    <input type="text" name="furnihub_social_threads" value="<?php echo esc_attr(get_option('furnihub_social_threads', '#')); ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Kolom 1 -->
                            <div class="bg-gray-50 p-5 rounded-lg border border-gray-100">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Judul Kolom 1</label>
                                <input type="text" name="furnihub_footer_col1_title" value="<?php echo esc_attr(get_option('furnihub_footer_col1_title', 'Beli')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600 mb-4" />
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Daftar Link Kolom 1</label>
                                <textarea name="furnihub_footer_col1_links" rows="5" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600 text-nowrap" placeholder="Cara Belanja | /cara-belanja&#10;Pembayaran | /pembayaran"><?php echo esc_textarea(get_option('furnihub_footer_col1_links', "Cara Belanja | #\nPembayaran | #\nPengiriman | #\nGaransi & Retur | #")); ?></textarea>
                                <p class="mt-1 text-xs text-gray-500">Format: Judul Link | URL Tujuan</p>
                            </div>
                            <!-- Kolom 2 -->
                            <div class="bg-gray-50 p-5 rounded-lg border border-gray-100">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Judul Kolom 2</label>
                                <input type="text" name="furnihub_footer_col2_title" value="<?php echo esc_attr(get_option('furnihub_footer_col2_title', 'Layanan')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600 mb-4" />
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Daftar Link Kolom 2</label>
                                <textarea name="furnihub_footer_col2_links" rows="5" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600 text-nowrap" placeholder="Custom Desain | #&#10;Konsultasi Furnitur | #"><?php echo esc_textarea(get_option('furnihub_footer_col2_links', "Custom Desain | #\nKonsultasi Furnitur | #\nKatalog Produk | /shop/\nGaransi Kayu Solid | #")); ?></textarea>
                                <p class="mt-1 text-xs text-gray-500">Format: Judul Link | URL Tujuan</p>
                            </div>
                            <!-- Kolom 3 -->
                            <div class="bg-gray-50 p-5 rounded-lg border border-gray-100">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Judul Kolom 3</label>
                                <input type="text" name="furnihub_footer_col3_title" value="<?php echo esc_attr(get_option('furnihub_footer_col3_title', 'Bantuan')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600 mb-4" />
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Daftar Link Kolom 3</label>
                                <textarea name="furnihub_footer_col3_links" rows="5" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600 text-nowrap" placeholder="Hubungi Kami | /kontak"><?php echo esc_textarea(get_option('furnihub_footer_col3_links', "Hubungi Kami | #\nFAQ | #\nSyarat & Ketentuan | #\nKebijakan Privasi | #")); ?></textarea>
                                <p class="mt-1 text-xs text-gray-500">Format: Judul Link | URL Tujuan</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Teks Copyright (Bawah Sendiri)</label>
                            <input type="text" name="furnihub_footer_text" value="<?php echo esc_attr(get_option('furnihub_footer_text', '&copy; ' . date('Y') . ' FurniHub. All rights reserved.')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                        </div>
                    </div>
                </div>

                <!-- Section: Fitur Lanjutan -->
                <div id="tab-advanced" class="tab-content hidden space-y-5">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-solid fa-cogs text-primary-600"></i> Fitur Lanjutan
                    </h3>
                    
                    <div class="space-y-4">
                        <label class="flex items-center justify-between gap-4 p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="hidden" name="furnihub_enable_cart" value="0" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Saklar Keranjang Belanja &amp; Checkout (ON / OFF)</span>
                                <span class="block text-xs text-gray-500 mt-1">Aktifkan untuk menampilkan ikon keranjang di header, tombol Masukkan Keranjang pada produk, serta mengizinkan halaman Cart &amp; Checkout. Matikan untuk menyembunyikan keranjang dan menjalankan mode katalog + WhatsApp.</span>
                            </div>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" name="furnihub_enable_cart" value="1" <?php checked('1', get_option('furnihub_enable_cart', '0')); ?> class="sr-only peer" />
                                <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                            </span>
                        </label>

                        <label class="flex items-center justify-between gap-4 p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="hidden" name="furnihub_enable_buyer_orders" value="0" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Tampilkan Menu &amp; Halaman &ldquo;Pesanan Saya&rdquo; (ON / OFF)</span>
                                <span class="block text-xs text-gray-500 mt-1">Aktifkan untuk menampilkan tab &ldquo;Pesanan Saya&rdquo; serta ringkasan total pesanan di Dasbor Pembeli. Matikan untuk menyembunyikan halaman Pesanan Saya.</span>
                            </div>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" name="furnihub_enable_buyer_orders" value="1" <?php checked('1', get_option('furnihub_enable_buyer_orders', '0')); ?> class="sr-only peer" />
                                <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                            </span>
                        </label>

                        <label class="flex items-center justify-between gap-4 p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="hidden" name="furnihub_enable_visitor_login" value="0" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Tampilkan Menu Masuk &amp; Daftar Pengunjung (ON / OFF)</span>
                                <span class="block text-xs text-gray-500 mt-1">Aktifkan jika pengunjung diperbolehkan login/daftar akun di website. Matikan untuk menyembunyikan tombol Masuk, Daftar, dan menu Akun di header/mobile.</span>
                            </div>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" name="furnihub_enable_visitor_login" value="1" <?php checked('1', get_option('furnihub_enable_visitor_login', '0')); ?> class="sr-only peer" />
                                <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                            </span>
                        </label>

                        <label class="flex items-center justify-between gap-4 p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="hidden" name="furnihub_enable_bottom_nav" value="0" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Tampilkan Menu Bottom Navigasi Mobile (ON / OFF)</span>
                                <span class="block text-xs text-gray-500 mt-1">Aktifkan untuk menampilkan bar menu melayang di bagian bawah layar HP (Home, Product, Kategori, Feed, Akun). Matikan agar tampilan mobile lebih bersih (tidak mempengaruhi tombol WA sticky di halaman produk).</span>
                            </div>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" name="furnihub_enable_bottom_nav" value="1" <?php checked('1', get_option('furnihub_enable_bottom_nav', '0')); ?> class="sr-only peer" />
                                <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                            </span>
                        </label>

                        <label class="flex items-center justify-between gap-4 p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="hidden" name="furnihub_enable_product_badges" value="0" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Tampilkan Kotak Badge Informasi Produk (ON / OFF)</span>
                                <span class="block text-xs text-gray-500 mt-1">Aktifkan untuk menampilkan kotak badge pengiriman/jaminan di bawah tombol WhatsApp pada halaman produk. Teks, ikon, dan warnanya dapat di-custom di tab <strong>Kontak WhatsApp Toko</strong>.</span>
                            </div>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" name="furnihub_enable_product_badges" value="1" <?php checked('1', get_option('furnihub_enable_product_badges', '0')); ?> class="sr-only peer" />
                                <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                            </span>
                        </label>

                        <label class="flex items-center justify-between gap-4 p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="hidden" name="furnihub_enable_seller_box" value="0" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Tampilkan Kartu Info Toko di Halaman Produk (ON / OFF)</span>
                                <span class="block text-xs text-gray-500 mt-1">Aktifkan untuk menampilkan kartu nama toko, lencana terverifikasi, jumlah produk, dan tombol Lihat Katalog di halaman detail produk.</span>
                            </div>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" name="furnihub_enable_seller_box" value="1" <?php checked('1', get_option('furnihub_enable_seller_box', '0')); ?> class="sr-only peer" />
                                <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                            </span>
                        </label>

                        <?php
                        $thumb_layouts = furnihub_get_thumbnail_layouts_map();
                        $current_thumb_layout = furnihub_get_thumbnail_layout();
                        ?>
                        <div class="p-4 border border-gray-200 rounded-lg bg-gray-50/70 space-y-3">
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Gaya Thumbnail Kartu Produk (Beranda, Katalog &amp; Toko)</span>
                                <span class="block text-xs text-gray-500 mt-1">Atur bagaimana foto produk (terutama foto vertikal seperti Mimbar) ditampilkan pada daftar kartu produk di seluruh website. Halaman detail produk tetap menampilkan foto 100% utuh selebar layar.</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <?php foreach ( $thumb_layouts as $layout_key => $layout_info ) : ?>
                                    <label class="flex items-start gap-2.5 p-3 bg-white border <?php echo ($current_thumb_layout === $layout_key) ? 'border-primary-500 ring-1 ring-primary-500' : 'border-gray-200'; ?> rounded-lg cursor-pointer hover:bg-gray-50 transition">
                                        <input type="radio" name="furnihub_thumbnail_layout" value="<?php echo esc_attr($layout_key); ?>" <?php checked($current_thumb_layout, $layout_key); ?> class="mt-0.5 h-4 w-4 text-primary-600 border-gray-300 focus:ring-primary-500 shrink-0" />
                                        <div>
                                            <span class="block text-xs font-bold text-gray-800"><?php echo esc_html($layout_info['label']); ?></span>
                                            <span class="block text-[11px] text-gray-500 mt-0.5 leading-snug"><?php echo esc_html($layout_info['desc']); ?></span>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php $nav_sholawat_cfg = furnihub_get_nav_sholawat_config(); ?>
                        <div class="p-4 border border-gray-200 rounded-lg bg-gray-50/70 space-y-3">
                            <label class="flex items-center justify-between gap-4 cursor-pointer">
                                <input type="hidden" name="furnihub_enable_nav_sholawat" value="0" />
                                <div>
                                    <span class="block text-sm font-semibold text-gray-800">Modal Transparan Sholawat Saat Loading Pindah Halaman (ON / OFF)</span>
                                    <span class="block text-xs text-gray-500 mt-1">Menampilkan overlay putih transparan layar penuh berisi bacaan sholawat Arab &amp; Latin. Setiap sekian detik selama proses memuat berjalan, 1 bacaan berikutnya otomatis bertambah di layar.</span>
                                </div>
                                <span class="relative inline-flex items-center shrink-0">
                                    <input type="checkbox" name="furnihub_enable_nav_sholawat" value="1" <?php checked(true, $nav_sholawat_cfg['enabled']); ?> class="sr-only peer" />
                                    <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                                </span>
                            </label>
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 pt-2 border-t border-gray-200">
                                <div class="md:col-span-3">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Daftar Bacaan Sholawat (1 baris = 1 bacaan, format: Arab | Latin)</label>
                                    <textarea name="furnihub_nav_sholawat_list" rows="4" class="block w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white leading-relaxed" placeholder="<?php echo esc_attr(furnihub_get_default_nav_sholawat_list()); ?>"><?php echo esc_textarea($nav_sholawat_cfg['raw_list']); ?></textarea>
                                    <p class="mt-1 text-[11px] text-gray-500">Baris ke-1 langsung tampil saat diklik; baris ke-2, ke-3, dst. muncul bertahap sesuai jeda detik.</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Jeda Tambah (Detik)</label>
                                    <input type="number" min="1" max="10" name="furnihub_nav_sholawat_interval" value="<?php echo esc_attr($nav_sholawat_cfg['interval']); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" />
                                    <p class="mt-1 text-[11px] text-gray-500">Bawaan: <strong>2</strong> detik.</p>
                                </div>
                                <div class="md:col-span-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Pesan Saat Jaringan Lambat (Sebelum Bacaan Diulang)</label>
                                    <input type="text" name="furnihub_nav_sholawat_slow_msg" value="<?php echo esc_attr($nav_sholawat_cfg['slow_msg']); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" placeholder="Internetmu lambat, mari sholawatan dulu" />
                                    <p class="mt-1 text-[11px] text-gray-500">Muncul otomatis jika halaman belum terbuka setelah seluruh baris sholawat tampil, lalu bacaan akan diulang dari awal.</p>
                                </div>
                            </div>
                        </div>

                        <?php $welcome_cfg = furnihub_get_first_welcome_config(); ?>
                        <div class="p-4 border border-gray-200 rounded-lg bg-gray-50/70 space-y-3">
                            <label class="flex items-center justify-between gap-4 cursor-pointer">
                                <input type="hidden" name="furnihub_enable_first_welcome" value="0" />
                                <div>
                                    <span class="block text-sm font-semibold text-gray-800">Modal Sambutan &ldquo;Assalamu'alaikum&rdquo; Kunjungan Pertama (ON / OFF)</span>
                                    <span class="block text-xs text-gray-500 mt-1">Deteksi pengunjung yang baru pertama kali membuka web (via browser storage) dan tampilkan sambutan singkat lalu hilang otomatis tanpa mengganggu kunjungan berikutnya.</span>
                                </div>
                                <span class="relative inline-flex items-center shrink-0">
                                    <input type="checkbox" name="furnihub_enable_first_welcome" value="1" <?php checked(true, $welcome_cfg['enabled']); ?> class="sr-only peer" />
                                    <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                                </span>
                            </label>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-gray-200">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tampilan Sambutan</label>
                                    <select name="furnihub_first_welcome_mode" class="block w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                                        <option value="fullscreen" <?php selected($welcome_cfg['mode'], 'fullscreen'); ?>>Full-Screen Putih Transparan (Senada Sholawat)</option>
                                        <option value="toast_non_lcp" <?php selected($welcome_cfg['mode'], 'toast_non_lcp'); ?>>Banner Ringkas Mengambang (Skor PageSpeed Maksimal)</option>
                                    </select>
                                    <p class="mt-1 text-[11px] text-gray-500">Pilih &ldquo;Banner Ringkas&rdquo; jika butuh skor LCP PageSpeed tertinggi karena tidak menutupi gambar utama.</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Durasi Tampil Otomatis (Milidetik)</label>
                                    <input type="number" min="800" max="5000" step="100" name="furnihub_first_welcome_ms" value="<?php echo esc_attr($welcome_cfg['ms']); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" />
                                    <p class="mt-1 text-[11px] text-gray-500">Bawaan: <strong>1800</strong> ms (1,8 detik). Langsung menutup bila disentuh.</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Teks Sambutan (Arab)</label>
                                    <input type="text" dir="rtl" name="furnihub_first_welcome_ar" value="<?php echo esc_attr($welcome_cfg['arabic']); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white text-right" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Teks Sambutan (Latin)</label>
                                    <input type="text" name="furnihub_first_welcome_latin" value="<?php echo esc_attr($welcome_cfg['latin']); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" />
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Subteks Tambahan</label>
                                    <input type="text" name="furnihub_first_welcome_sub" value="<?php echo esc_attr($welcome_cfg['sub']); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" />
                                </div>
                            </div>
                        </div>

                        <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="hidden" name="furnihub_enable_classic_editor" value="0" />
                            <input type="checkbox" name="furnihub_enable_classic_editor" value="1" <?php checked('1', get_option('furnihub_enable_classic_editor', '1')); ?> class="mt-1 h-4 w-4 text-primary-600 rounded border-gray-300 focus:ring-primary-500" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Gunakan Classic Editor</span>
                                <span class="block text-xs text-gray-500 mt-1">Nonaktifkan Gutenberg (Block Editor) untuk penulisan artikel dan halaman. Berguna jika Anda lebih menyukai tampilan editor lama yang sederhana.</span>
                            </div>
                        </label>
                        
                        <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                            <input type="hidden" name="furnihub_enable_classic_widgets" value="0" />
                            <input type="checkbox" name="furnihub_enable_classic_widgets" value="1" <?php checked('1', get_option('furnihub_enable_classic_widgets', '1')); ?> class="mt-1 h-4 w-4 text-primary-600 rounded border-gray-300 focus:ring-primary-500" />
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Gunakan Classic Widgets</span>
                                <span class="block text-xs text-gray-500 mt-1">Kembalikan tampilan menu Appearance > Widgets seperti semula (tanpa Block). Lebih ringan dan menghindari banyak masalah dengan widget lama.</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Section: Panduan Seller -->
                <!-- Section: Kontak WhatsApp Toko -->
                <div id="tab-contact-wa" class="tab-content hidden space-y-5">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-brands fa-whatsapp text-green-600 text-2xl"></i> Pengaturan Kontak WhatsApp Toko (Admin Tunggal)
                    </h3>
                    <p class="text-gray-600 text-sm mb-4">Nomor WhatsApp ini digunakan secara global untuk semua produk di toko Anda. Ketika calon pembeli menekan tombol <strong>Chat WhatsApp</strong>, <strong>Beli Sekarang</strong>, atau <strong>Konsultasi Desain</strong>, mereka akan langsung terhubung ke nomor WhatsApp ini.</p>
                    
                    <div class="bg-gray-50 p-6 rounded-xl border border-gray-200 space-y-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-800 mb-1">Nomor WhatsApp Toko / Admin</label>
                            <div class="flex items-center max-w-md bg-white border border-gray-300 rounded-lg overflow-hidden shadow-sm focus-within:ring-2 focus-within:ring-green-500 focus-within:border-green-500">
                                <span class="inline-flex items-center px-3.5 py-2.5 bg-gray-50 border-r border-gray-200 text-green-600 font-bold text-lg select-none">
                                    <i class="fa-brands fa-whatsapp"></i>
                                </span>
                                <input type="text" name="furnihub_admin_wa_number" value="<?php echo esc_attr(get_option('furnihub_admin_wa_number', '6281234567890')); ?>" placeholder="Contoh: 6281234567890" style="padding-left: 14px !important;" class="block w-full px-3 py-2.5 border-0 focus:ring-0 text-sm font-medium text-gray-800 focus:outline-none" />
                            </div>
                            <p class="mt-2 text-xs text-gray-500">Gunakan format internasional Indonesia berawalan <strong>62</strong> (contoh: <code>6281234567890</code>). Tanpa tanda plus (+) atau spasi.</p>
                        </div>

                        <!-- Format Pesan Otomatis WhatsApp (Share ke Buyer / Chat Produk) -->
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
                                    <i class="fa-regular fa-comment-dots text-lg"></i>
                                </span>
                                <div>
                                    <h4 class="text-base font-bold text-gray-900">Format Pesan Otomatis WhatsApp (Share ke Buyer)</h4>
                                    <p class="text-xs text-gray-500">Kustomisasi format teks pesan per baris saat tombol <strong>WhatsApp</strong> ditekan oleh tim sales admin atau calon pembeli.</p>
                                </div>
                            </div>

                            <!-- Variabel Tag Otomatis -->
                            <div class="bg-indigo-50/60 border border-indigo-100 rounded-xl p-4">
                                <div class="flex items-center gap-2 text-xs font-bold text-indigo-900 mb-2">
                                    <i class="fa-solid fa-code"></i> Variabel Tag Otomatis (Klik tag untuk disalin ke posisi kursor textarea):
                                </div>
                                <div class="flex flex-wrap gap-2 mb-2">
                                    <?php 
                                    $tags = array(
                                        '{BRAND}'        => 'Nama Toko/Brand',
                                        '{NAMA_PRODUK}'  => 'Nama Produk',
                                        '{SKU}'          => 'Kode SKU',
                                        '{HARGA}'        => 'Harga Produk',
                                        '{SPESIFIKASI}'  => 'Spesifikasi Atribut',
                                        '{DESKRIPSI}'    => 'Deskripsi Singkat',
                                        '{FOTO_PRODUK}'  => 'Link Foto Utama',
                                        '{LINK_PRODUK}'  => 'URL Halaman Produk',
                                        '{PENUTUP}'      => 'Kalimat Penutup',
                                        '{ENTER}'        => 'Baris Baru / Enter (Alias: {BR})',
                                    );
                                    foreach ( $tags as $tag => $label ) : ?>
                                        <button type="button" onclick="furnihubInsertWaTag('<?php echo esc_js($tag); ?>')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-indigo-200 bg-white hover:bg-indigo-100 hover:border-indigo-300 text-indigo-700 text-xs font-mono font-bold transition shadow-2xs cursor-pointer" title="<?php echo esc_attr($label); ?>">
                                            <span><?php echo esc_html($tag); ?></span>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                                <p class="text-[11px] text-gray-500 leading-relaxed">Variabel di atas akan diisi otomatis dengan data produk aktual saat chat WhatsApp dikirim. Tag <code>{LINK_PRODUK}</code> otomatis mengambil tautan halaman produk di website, dan tag <code>{ENTER}</code> (atau <code>{BR}</code>) membuat baris baru/enter.</p>
                            </div>

                            <!-- Textarea Template Format Pesan Lengkap -->
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700">Template Format Pesan Lengkap</label>
                                    <button type="button" onclick="furnihubResetWaTemplate()" class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold cursor-pointer">Reset ke Format Standar</button>
                                </div>
                                <?php 
                                $current_wa_template = get_option('furnihub_wa_template', '');
                                if ( empty( trim( $current_wa_template ) ) ) {
                                    $current_wa_template = furnihub_get_default_wa_template();
                                }
                                ?>
                                <textarea id="furnihub_wa_template_field" name="furnihub_wa_template" rows="10" class="block w-full px-3 py-2.5 font-mono text-xs text-gray-800 bg-white border border-gray-300 rounded-xl shadow-inner focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 leading-relaxed"><?php echo esc_textarea($current_wa_template); ?></textarea>
                            </div>

                            <!-- Kalimat Penutup -->
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">Kalimat Penutup / Salam Hormat ({PENUTUP})</label>
                                <?php 
                                $current_wa_closing = get_option('furnihub_wa_closing', '');
                                if ( empty( trim( $current_wa_closing ) ) ) {
                                    $current_wa_closing = furnihub_get_default_wa_closing();
                                }
                                ?>
                                <textarea name="furnihub_wa_closing" rows="2" class="block w-full px-3 py-2 text-xs text-gray-800 bg-white border border-gray-300 rounded-xl shadow-inner focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"><?php echo esc_textarea($current_wa_closing); ?></textarea>
                                <p class="mt-1 text-[11px] text-gray-500">Gunakan kata sopan seperti <em>Pak / Bu</em> untuk menghormati calon pembeli.</p>
                            </div>
                        </div>

                        <script>
                        function furnihubInsertWaTag(tag) {
                            const textarea = document.getElementById('furnihub_wa_template_field');
                            if (!textarea) return;
                            const start = textarea.selectionStart;
                            const end = textarea.selectionEnd;
                            const text = textarea.value;
                            textarea.value = text.substring(0, start) + tag + text.substring(end);
                            textarea.selectionStart = textarea.selectionEnd = start + tag.length;
                            textarea.focus();
                        }

                        function furnihubResetWaTemplate() {
                            const textarea = document.getElementById('furnihub_wa_template_field');
                            if (!textarea) return;
                            textarea.value = `*{BRAND} - RINCIAN PRODUK*\n\n*Nama Produk:* {NAMA_PRODUK}\n*SKU:* {SKU}\n*Harga:* {HARGA}\n\n*Spesifikasi Produk:*\n{SPESIFIKASI}\n\n*Link Produk:*\n{LINK_PRODUK}\n\n{PENUTUP}`;
                            textarea.focus();
                        }
                        </script>

                        <!-- Pengaturan Tombol WA di Halaman Produk -->
                        <div class="pt-5 border-t border-gray-200">
                            <h4 class="text-sm font-bold text-gray-800 mb-3 flex items-center gap-2">
                                <i class="fa-solid fa-palette text-green-600"></i> Desain Tombol Chat WhatsApp (Halaman Produk)
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Teks Tombol WA (Desktop)</label>
                                    <input type="text" name="furnihub_wa_btn_text" value="<?php echo esc_attr(get_option('furnihub_wa_btn_text', 'Chat WhatsApp')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Teks Tombol WA Sticky (HP/Tablet)</label>
                                    <input type="text" name="furnihub_wa_sticky_btn_text" value="<?php echo esc_attr(get_option('furnihub_wa_sticky_btn_text', 'Konsultasi & Pesan via WhatsApp')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" />
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Warna Background Tombol</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="furnihub_wa_btn_bg_color" value="<?php echo esc_attr(get_option('furnihub_wa_btn_bg_color', '#16a34a')); ?>" class="h-9 w-12 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_wa_btn_bg_color', '#16a34a')); ?></span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Warna Teks Tombol</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="furnihub_wa_btn_text_color" value="<?php echo esc_attr(get_option('furnihub_wa_btn_text_color', '#ffffff')); ?>" class="h-9 w-12 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_wa_btn_text_color', '#ffffff')); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-gray-200 mb-4">
                                <label class="flex items-center justify-between gap-3 p-3.5 bg-gray-50 border border-gray-200 rounded-lg cursor-pointer">
                                    <input type="hidden" name="furnihub_enable_wa_attention" value="0" />
                                    <div>
                                        <span class="block text-xs font-bold text-gray-800">Efek Sorotan Tombol WA (Kilau + Titik Online + Pulse)</span>
                                        <span class="block text-[11px] text-gray-500 mt-0.5">Menambahkan kilau cahaya tipis berkala, titik hijau online, dan 1x denyut halus saat user scroll ke deskripsi produk.</span>
                                    </div>
                                    <span class="relative inline-flex items-center shrink-0">
                                        <input type="checkbox" name="furnihub_enable_wa_attention" value="1" <?php checked('1', get_option('furnihub_enable_wa_attention', '1')); ?> class="sr-only peer" />
                                        <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                                    </span>
                                </label>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Teks Mini di Atas Tombol WA Sticky HP</label>
                                    <input type="text" name="furnihub_wa_micro_hint" value="<?php echo esc_attr(get_option('furnihub_wa_micro_hint', 'Balas cepat · Tanya ukuran & ongkir')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" placeholder="Kosongkan jika tidak ingin ditampilkan" />
                                    <p class="mt-1 text-[11px] text-gray-500">Tampil tipis tepat di atas tombol WA bawah pada HP (saat keranjang OFF).</p>
                                </div>
                                <label class="flex items-center justify-between gap-3 p-3.5 bg-gray-50 border border-gray-200 rounded-lg cursor-pointer">
                                    <input type="hidden" name="furnihub_enable_floating_wa" value="0" />
                                    <div>
                                        <span class="block text-xs font-bold text-gray-800">Tombol Floating WA Global (Beranda, Katalog &amp; Blog)</span>
                                        <span class="block text-[11px] text-gray-500 mt-0.5">Tampilkan kapsul WA di pojok kanan bawah halaman non-produk (otomatis tersembunyi di halaman produk agar tidak dobel).</span>
                                    </div>
                                    <span class="relative inline-flex items-center shrink-0">
                                        <input type="checkbox" name="furnihub_enable_floating_wa" value="1" <?php checked('1', get_option('furnihub_enable_floating_wa', '1')); ?> class="sr-only peer" />
                                        <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                                    </span>
                                </label>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Teks Tombol Floating WA Global</label>
                                    <input type="text" name="furnihub_floating_wa_text" value="<?php echo esc_attr(get_option('furnihub_floating_wa_text', 'Tanya Admin')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" placeholder="Tanya Admin" />
                                    <p class="mt-1 text-[11px] text-gray-500">Menggunakan Nomor WhatsApp &amp; Pesan Default di atas.</p>
                                </div>
                                <label class="flex items-center justify-between gap-3 p-3.5 bg-gray-50 border border-gray-200 rounded-lg cursor-pointer">
                                    <input type="hidden" name="furnihub_enable_wa_mascot" value="0" />
                                    <div>
                                        <span class="block text-xs font-bold text-gray-800">Maskot Vektor Bu Haji Penunjuk Tombol WA (ON / OFF)</span>
                                        <span class="block text-[11px] text-gray-500 mt-0.5">Ilustrasi SVG ultra-ringan (&lt; 3 KB, nol pengaruh ke PageSpeed) Bu Haji menunjuk ke tombol WA di HP &amp; Desktop.</span>
                                    </div>
                                    <span class="relative inline-flex items-center shrink-0">
                                        <input type="checkbox" name="furnihub_enable_wa_mascot" value="1" <?php checked('1', get_option('furnihub_enable_wa_mascot', '1')); ?> class="sr-only peer" />
                                        <span class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-primary-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></span>
                                    </span>
                                </label>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Balon Teks Bu Haji</label>
                                    <input type="text" name="furnihub_wa_mascot_bubble" value="<?php echo esc_attr(get_option('furnihub_wa_mascot_bubble', 'Tanya Ibu sini ↓')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" placeholder="Kosongkan jika hanya ikon Bu Haji" />
                                    <p class="mt-1 text-[11px] text-gray-500">Pengunjung bisa menutupnya lewat tombol × kecil di balon.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-gray-200">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Judul Rekomendasi Produk (Social Proof)</label>
                                    <input type="text" name="furnihub_similar_section_title" value="<?php echo esc_attr(get_option('furnihub_similar_section_title', 'Produk Paling Diminati')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Subjudul Rekomendasi Produk</label>
                                    <input type="text" name="furnihub_similar_section_subtitle" value="<?php echo esc_attr(get_option('furnihub_similar_section_subtitle', 'Pilihan favorit yang paling sering dipesan & dikonsultasikan pembeli minggu ini.')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700" />
                                </div>
                            </div>
                        </div>

                        <!-- Pengaturan Badge Info Tambahan di Halaman Produk (Gambar 2) -->
                        <div class="pt-5 border-t border-gray-200">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <h4 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                                    <i class="fa-solid fa-shield-halved text-primary-600"></i> Kustomisasi Kotak Badge Informasi (Bawah Tombol Beli / WA)
                                </h4>
                                <span class="text-[11px] text-gray-500 bg-white px-2.5 py-1 rounded border border-gray-200">Saklar tampil/sembunyi ada di tab <strong>Fitur Lanjutan</strong></span>
                            </div>
                            <p class="text-xs text-gray-500 mb-3">Kosongkan Judul &amp; Deskripsi pada salah satu badge jika Anda hanya ingin menampilkan 1 badge saja.</p>
                            
                            <!-- Badge 1: Pengiriman -->
                            <div class="bg-white p-4 rounded-lg border border-gray-200 mb-3">
                                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-2">Badge 1 (Info Pengiriman / Layanan)</span>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">FontAwesome Icon</label>
                                        <input type="text" name="furnihub_badge1_icon" value="<?php echo esc_attr(get_option('furnihub_badge1_icon', 'fa-solid fa-truck-fast')); ?>" placeholder="fa-solid fa-truck-fast" class="block w-full px-3 py-1.5 border border-gray-300 rounded text-xs text-gray-700" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Judul Badge</label>
                                        <input type="text" name="furnihub_badge1_title" value="<?php echo esc_attr(get_option('furnihub_badge1_title', 'Pengiriman Tersedia')); ?>" class="block w-full px-3 py-1.5 border border-gray-300 rounded text-xs text-gray-700" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Deskripsi Singkat</label>
                                        <input type="text" name="furnihub_badge1_desc" value="<?php echo esc_attr(get_option('furnihub_badge1_desc', 'Silakan lanjut ke pembayaran untuk melihat opsi kurir.')); ?>" class="block w-full px-3 py-1.5 border border-gray-300 rounded text-xs text-gray-700" />
                                    </div>
                                </div>
                            </div>

                            <!-- Badge 2: Jaminan Garansi -->
                            <div class="bg-white p-4 rounded-lg border border-gray-200 mb-3">
                                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-2">Badge 2 (Info Jaminan / Garansi)</span>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">FontAwesome Icon</label>
                                        <input type="text" name="furnihub_badge2_icon" value="<?php echo esc_attr(get_option('furnihub_badge2_icon', 'fa-solid fa-shield-halved')); ?>" placeholder="fa-solid fa-shield-halved" class="block w-full px-3 py-1.5 border border-gray-300 rounded text-xs text-gray-700" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Judul Badge</label>
                                        <input type="text" name="furnihub_badge2_title" value="<?php echo esc_attr(get_option('furnihub_badge2_title', 'Jaminan Aman FurniHub')); ?>" class="block w-full px-3 py-1.5 border border-gray-300 rounded text-xs text-gray-700" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Deskripsi Singkat</label>
                                        <input type="text" name="furnihub_badge2_desc" value="<?php echo esc_attr(get_option('furnihub_badge2_desc', 'Terima pesanan dengan aman atau uang Anda kembali.')); ?>" class="block w-full px-3 py-1.5 border border-gray-300 rounded text-xs text-gray-700" />
                                    </div>
                                </div>
                            </div>

                            <!-- Warna Kotak Badge -->
                            <div class="bg-white p-4 rounded-lg border border-gray-200">
                                <span class="text-xs font-bold text-gray-500 uppercase tracking-wider block mb-2">Desain &amp; Warna Kotak Badge</span>
                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Background</label>
                                        <input type="color" name="furnihub_badge_bg_color" value="<?php echo esc_attr(get_option('furnihub_badge_bg_color', '#f9fafb')); ?>" class="h-9 w-full rounded border border-gray-300 cursor-pointer p-0.5" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Garis Border</label>
                                        <input type="color" name="furnihub_badge_border_color" value="<?php echo esc_attr(get_option('furnihub_badge_border_color', '#f3f4f6')); ?>" class="h-9 w-full rounded border border-gray-300 cursor-pointer p-0.5" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Warna Ikon</label>
                                        <input type="color" name="furnihub_badge_icon_color" value="<?php echo esc_attr(get_option('furnihub_badge_icon_color', '#16a34a')); ?>" class="h-9 w-full rounded border border-gray-300 cursor-pointer p-0.5" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Warna Judul</label>
                                        <input type="color" name="furnihub_badge_title_color" value="<?php echo esc_attr(get_option('furnihub_badge_title_color', '#111827')); ?>" class="h-9 w-full rounded border border-gray-300 cursor-pointer p-0.5" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Warna Deskripsi</label>
                                        <input type="color" name="furnihub_badge_desc_color" value="<?php echo esc_attr(get_option('furnihub_badge_desc_color', '#6b7280')); ?>" class="h-9 w-full rounded border border-gray-300 cursor-pointer p-0.5" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 bg-green-50 border border-green-200 rounded-lg flex items-start gap-3">
                            <i class="fa-solid fa-circle-check text-green-600 mt-1"></i>
                            <div class="text-xs text-green-800">
                                <p class="font-bold mb-1">Status Mode Toko: 1 Admin (Administrator Toko)</p>
                                <p>Semua tombol WhatsApp di seluruh halaman detail produk, checkout, dan banner ajakan konsultasi sudah otomatis disinkronkan ke nomor di atas.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Redirect 301 -->
                <div id="tab-redirect" class="tab-content hidden space-y-5">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-solid fa-arrow-right-arrow-left text-primary-600"></i> Pengalihan URL (Redirect 301)
                    </h3>
                    <p class="text-sm text-gray-600 mb-4">Gunakan fitur ini untuk mengalihkan URL lama ke URL baru secara otomatis. Jika Anda hanya memasukkan URL lama (tanpa URL tujuan), pengunjung otomatis akan dialihkan ke halaman utama (Home).</p>
                    
                    <div class="bg-gray-50 p-5 rounded-lg border border-gray-200">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Daftar Aturan Redirect 301</label>
                        <textarea name="furnihub_redirect_301_rules" rows="12" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-600 font-mono" placeholder="/url-lama/ | /url-baru/&#10;/produk-kuno/ | https://domain.com/produk-baru/&#10;/halaman-error-404/"><?php echo esc_textarea(get_option('furnihub_redirect_301_rules', '')); ?></textarea>
                        <p class="mt-2 text-xs text-gray-500">Masukkan satu aturan per baris. Format: <strong>/url-lama/ | /url-baru/</strong> (pemisah bisa memakai <code>|</code>, <code>,</code>, atau <code>=&gt;</code>).<br>Contoh jika hanya diisi <code>/kategori-usang/</code> maka URL tersebut akan diredirect ke Halaman Utama.</p>
                    </div>
                </div>

                <!-- Section: Google AdSense -->
                <div id="tab-adsense" class="tab-content hidden space-y-5">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-brands fa-google text-primary-600"></i> Google AdSense (Khusus Artikel)
                    </h3>
                    <p class="text-sm text-gray-600 mb-4">Iklan hanya akan muncul di <strong>halaman postingan artikel blog tunggal</strong>. Halaman toko (shop), produk, dan dasbor akan tetap bebas iklan agar pengalaman berbelanja/berjualan tidak terganggu.</p>
                    
                    <div class="bg-gray-50 p-5 rounded-lg border border-gray-200">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Kode Script Google AdSense (Auto Ads)</label>
                        <textarea name="furnihub_adsense_head_code" rows="8" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 sm:text-sm text-gray-600 font-mono" placeholder="&lt;script async src=&quot;https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-xxx&quot; crossorigin=&quot;anonymous&quot;&gt;&lt;/script&gt;"><?php echo esc_textarea(get_option('furnihub_adsense_head_code', '')); ?></textarea>
                        <p class="mt-2 text-xs text-gray-500">Kode ini akan disisipkan di dalam tag <code>&lt;head&gt;</code> secara otomatis saat pengunjung membaca artikel blog.</p>
                    </div>
                </div>

                <!-- Section: Halaman Error 404 -->
                <div id="tab-404" class="tab-content hidden space-y-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> Pengaturan Halaman Error 404 (Not Found)
                    </h3>
                    <p class="text-sm text-gray-600 mb-4">Sesuaikan tampilan saat pengunjung membuka link atau produk yang sudah tidak ada / telah dihapus.</p>

                    <div class="bg-gray-50 p-5 rounded-xl border border-gray-200 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Angka / Teks Kode Error</label>
                                <input type="text" name="furnihub_404_code_text" value="<?php echo esc_attr(get_option('furnihub_404_code_text', '404')); ?>" placeholder="404" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 font-bold" />
                                <p class="text-xs text-gray-400 mt-1">Default: 404</p>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Ikon Background (FontAwesome / URL Gambar)</label>
                                <input type="text" name="furnihub_404_icon" value="<?php echo esc_attr(get_option('furnihub_404_icon', 'fa-couch')); ?>" placeholder="fa-couch atau URL gambar" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 font-mono" />
                                <p class="text-xs text-gray-400 mt-1">Default: <code>fa-couch</code> (bisa diganti ikon sofa, kursi, atau URL logo)</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Utama (Heading)</label>
                            <input type="text" name="furnihub_404_title" value="<?php echo esc_attr(get_option('furnihub_404_title', 'Oops! Halaman Tidak Ditemukan')); ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-700 font-semibold" />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi Pesan</label>
                            <textarea name="furnihub_404_desc" rows="3" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600"><?php echo esc_textarea(get_option('furnihub_404_desc', 'Sepertinya halaman atau furnitur yang Anda cari sudah dipindahkan, dihapus, atau mungkin tidak pernah ada di toko kami.')); ?></textarea>
                        </div>
                    </div>

                    <!-- Pengaturan Tombol Navigasi 404 -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50 p-5 rounded-xl border border-gray-200">
                        <!-- Tombol 1: Ke Beranda -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-sm font-bold text-gray-800">Tombol 1 (Beranda)</label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-semibold text-gray-600">
                                    <input type="checkbox" name="furnihub_404_btn1_enable" value="1" <?php checked(get_option('furnihub_404_btn1_enable', '1'), '1'); ?> class="rounded text-primary-600 focus:ring-primary-500" />
                                    Aktifkan
                                </label>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Teks Tombol</label>
                                <input type="text" name="furnihub_404_btn1_text" value="<?php echo esc_attr(get_option('furnihub_404_btn1_text', 'Kembali ke Beranda')); ?>" placeholder="Kembali ke Beranda" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">URL Tujuan</label>
                                <input type="text" name="furnihub_404_btn1_link" value="<?php echo esc_attr(get_option('furnihub_404_btn1_link', '/')); ?>" placeholder="/" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600 font-mono" />
                            </div>
                            <div class="grid grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Background</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="furnihub_404_btn1_bg_color" value="<?php echo esc_attr(get_option('furnihub_404_btn1_bg_color', '#16a34a')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_404_btn1_bg_color', '#16a34a')); ?></span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Teks</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="furnihub_404_btn1_text_color" value="<?php echo esc_attr(get_option('furnihub_404_btn1_text_color', '#ffffff')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_404_btn1_text_color', '#ffffff')); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tombol 2: Ke Shop / Jelajahi Produk -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-sm font-bold text-gray-800">Tombol 2 (Shop / Katalog)</label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer text-xs font-semibold text-gray-600">
                                    <input type="checkbox" name="furnihub_404_btn2_enable" value="1" <?php checked(get_option('furnihub_404_btn2_enable', '1'), '1'); ?> class="rounded text-primary-600 focus:ring-primary-500" />
                                    Aktifkan
                                </label>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Teks Tombol</label>
                                <input type="text" name="furnihub_404_btn2_text" value="<?php echo esc_attr(get_option('furnihub_404_btn2_text', 'Jelajahi Produk')); ?>" placeholder="Jelajahi Produk" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">URL Tujuan</label>
                                <input type="text" name="furnihub_404_btn2_link" value="<?php echo esc_attr(get_option('furnihub_404_btn2_link', '/shop/')); ?>" placeholder="/shop/" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm text-gray-600 font-mono" />
                            </div>
                            <div class="grid grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Background</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="furnihub_404_btn2_bg_color" value="<?php echo esc_attr(get_option('furnihub_404_btn2_bg_color', '#ffffff')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_404_btn2_bg_color', '#ffffff')); ?></span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">Warna Teks</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="furnihub_404_btn2_text_color" value="<?php echo esc_attr(get_option('furnihub_404_btn2_text_color', '#374151')); ?>" class="h-8 w-10 rounded border border-gray-300 cursor-pointer p-0.5" />
                                        <span class="text-xs text-gray-500 font-mono"><?php echo esc_html(get_option('furnihub_404_btn2_text_color', '#374151')); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Update Tema (GitHub) -->
                <?php
                $gh_theme_slug    = get_template();
                $gh_theme_obj     = wp_get_theme( $gh_theme_slug );
                $gh_local_ver     = $gh_theme_obj->get( 'Version' );
                $gh_repo_val      = get_option( 'furnihub_github_repo', '' );
                $gh_mode_val      = get_option( 'furnihub_github_source_mode', 'release' );
                $gh_branch_val    = get_option( 'furnihub_github_branch', 'main' );
                $gh_token_val     = get_option( 'furnihub_github_token', '' );
                $gh_cached_info   = get_transient( 'furnihub_github_update_cache' );
                $gh_check_nonce   = wp_create_nonce( 'furnihub_github_check_nonce' );
                ?>
                <div id="tab-github-update" class="tab-content hidden space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b pb-4 gap-3">
                        <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2 m-0">
                            <i class="fa-brands fa-github text-gray-900"></i> Update Tema Otomatis dari GitHub
                        </h3>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                            Versi Terpasang: v<?php echo esc_html( $gh_local_ver ); ?>
                        </span>
                    </div>

                    <!-- Status Card & Tombol Cek Update -->
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="text-sm font-bold text-gray-900">Status Pembaruan Tema (<code><?php echo esc_html( $gh_theme_slug ); ?></code>)</div>
                                <p class="text-xs text-gray-500 mt-0.5">Terhubung langsung ke halaman <strong>Dashboard &rarr; Pembaruan</strong> dan <strong>Tampilan &rarr; Tema</strong> WordPress.</p>
                            </div>
                            <button type="button" id="furnihub-btn-check-github" class="px-4 py-2.5 bg-gray-900 hover:bg-gray-800 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-2 shrink-0 cursor-pointer">
                                <i class="fa-solid fa-arrows-rotate"></i>
                                <span>Cek Update Sekarang</span>
                            </button>
                        </div>

                        <div id="furnihub-github-status-box" class="text-sm">
                            <?php if ( is_array( $gh_cached_info ) && ! empty( $gh_cached_info['version'] ) ) :
                                $gh_has_update = version_compare( $gh_cached_info['version'], ltrim( (string) $gh_local_ver, 'vV' ), '>' );
                                $gh_upgrade_url = wp_nonce_url( admin_url( 'update.php?action=upgrade-theme&theme=' . rawurlencode( $gh_theme_slug ) ), 'upgrade-theme_' . $gh_theme_slug );
                            ?>
                                <?php if ( $gh_has_update ) : ?>
                                    <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div>
                                            <div class="font-bold">Versi baru tersedia: v<?php echo esc_html( $gh_cached_info['version'] ); ?></div>
                                            <div class="text-xs text-amber-800 mt-0.5">Terakhir dicek: <?php echo esc_html( $gh_cached_info['checked_at'] ); ?></div>
                                        </div>
                                        <a href="<?php echo esc_url( $gh_upgrade_url ); ?>" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold rounded-lg text-center no-underline shrink-0">
                                            Pasang Update Sekarang
                                        </a>
                                    </div>
                                <?php else : ?>
                                    <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between gap-2">
                                        <span><i class="fa-solid fa-circle-check mr-1.5"></i> Tema Anda sudah menggunakan versi terbaru (<strong>v<?php echo esc_html( $gh_local_ver ); ?></strong>).</span>
                                        <span class="text-emerald-700">Dicek: <?php echo esc_html( $gh_cached_info['checked_at'] ); ?></span>
                                    </div>
                                <?php endif; ?>
                            <?php else : ?>
                                <div class="p-3.5 rounded-lg bg-white border border-gray-200 text-gray-600 text-xs">
                                    <?php if ( ! empty( trim( (string) $gh_repo_val ) ) ) : ?>
                                        Mendeteksi repository <code><?php echo esc_html( $gh_repo_val ); ?></code>...
                                    <?php else : ?>
                                        Isi repository GitHub di bawah — sistem akan otomatis mendeteksi pembaruan begitu URL/repo diisi.
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- 3 Commit Terakhir & Rollback -->
                        <div class="pt-3 border-t border-gray-200">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-600 flex items-center gap-1.5">
                                    <i class="fa-solid fa-code-commit text-gray-500"></i> 3 Commit Terakhir (Update Cepat &amp; Rollback)
                                </span>
                                <?php $gh_installed_sha = trim( (string) get_option( 'furnihub_installed_github_commit', '' ) ); ?>
                                <?php if ( $gh_installed_sha !== '' ) : ?>
                                    <span class="text-[11px] text-gray-500">Commit aktif: <code><?php echo esc_html( substr( $gh_installed_sha, 0, 7 ) ); ?></code></span>
                                <?php endif; ?>
                            </div>
                            <div id="furnihub-github-commits-box" class="space-y-2 text-xs">
                                <?php
                                $gh_cached_commits = get_transient( 'furnihub_github_commits_cache' );
                                if ( is_array( $gh_cached_commits ) && ! empty( $gh_cached_commits['items'] ) ) :
                                    foreach ( $gh_cached_commits['items'] as $cidx => $citem ) :
                                        $c_is_active = ( $gh_installed_sha !== '' && hash_equals( $gh_installed_sha, $citem['sha'] ) );
                                        $c_btn_label = ( $cidx === 0 ) ? 'Pasang Commit Ini' : 'Rollback';
                                        $c_btn_cls   = ( $cidx === 0 )
                                            ? 'bg-primary-600 hover:bg-primary-700 text-white'
                                            : 'bg-white hover:bg-amber-50 text-amber-800 border border-amber-300';
                                ?>
                                    <div class="p-3 rounded-lg bg-white border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <a href="<?php echo esc_url( $citem['html_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="font-mono font-bold text-primary-700 hover:underline"><?php echo esc_html( $citem['short_sha'] ); ?></a>
                                                <span class="font-semibold text-gray-800 truncate"><?php echo esc_html( $citem['message'] ); ?></span>
                                                <?php if ( $c_is_active ) : ?>
                                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Aktif</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-[11px] text-gray-400 mt-0.5"><?php echo esc_html( $citem['date'] ); ?></div>
                                        </div>
                                        <?php if ( ! $c_is_active ) : ?>
                                            <a href="<?php echo esc_url( $citem['install_url'] ); ?>" onclick="return confirm('Pasang / rollback tema ke commit <?php echo esc_js( $citem['short_sha'] ); ?>?');" class="px-3 py-1.5 rounded-lg text-[11px] font-bold no-underline shrink-0 text-center <?php echo esc_attr( $c_btn_cls ); ?>">
                                                <?php echo esc_html( $c_btn_label ); ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php
                                    endforeach;
                                else :
                                ?>
                                    <div class="p-3 rounded-lg bg-white border border-dashed border-gray-200 text-gray-500">
                                        Daftar 3 commit terakhir akan tampil otomatis setelah terhubung ke repository GitHub.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Form Konfigurasi GitHub -->
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Repository GitHub</label>
                            <input type="text" id="furnihub_github_repo" name="furnihub_github_repo" value="<?php echo esc_attr( $gh_repo_val ); ?>" placeholder="contoh: username/furnihub-theme atau https://github.com/username/furnihub-theme" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-700" />
                            <p class="mt-1 text-xs text-gray-500">Masukkan format <code>pemilik/nama-repo</code> atau URL lengkap repository GitHub Anda.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Sumber Update</label>
                                <select id="furnihub_github_source_mode" name="furnihub_github_source_mode" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-700">
                                    <option value="release" <?php selected( $gh_mode_val, 'release' ); ?>>GitHub Releases (Rekomendasi)</option>
                                    <option value="branch" <?php selected( $gh_mode_val, 'branch' ); ?>>Branch Langsung (via style.css)</option>
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Mode <strong>Releases</strong> mengecek tag rilis terbaru (mis. <code>v1.0.5</code>). Mode <strong>Branch</strong> membaca <code>Version:</code> di <code>style.css</code>.</p>
                            </div>

                            <div id="furnihub_github_branch_wrap" class="<?php echo ( $gh_mode_val === 'branch' ) ? '' : 'opacity-60'; ?>">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Branch</label>
                                <input type="text" id="furnihub_github_branch" name="furnihub_github_branch" value="<?php echo esc_attr( $gh_branch_val ?: 'main' ); ?>" placeholder="main" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-700" />
                                <p class="mt-1 text-xs text-gray-500">Dipakai jika Sumber Update disetel ke <strong>Branch Langsung</strong> (umumnya <code>main</code> atau <code>master</code>).</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">GitHub Personal Access Token (Opsional — untuk Private Repo)</label>
                            <div class="flex items-center gap-2">
                                <input type="password" id="furnihub_github_token" name="furnihub_github_token" value="<?php echo esc_attr( $gh_token_val ); ?>" placeholder="Kosongkan jika repository bersifat Public" autocomplete="new-password" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:ring-primary-500 focus:border-primary-500 sm:text-sm text-gray-700" />
                                <button type="button" id="furnihub-toggle-gh-token" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 cursor-pointer">
                                    Tampilkan
                                </button>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Jika repository Anda <strong>Private</strong>, buat GitHub Fine-Grained Token dengan izin <em>Contents: Read-only</em> lalu tempel di sini.</p>
                        </div>
                    </div>

                    <!-- Panduan Singkat Rilis di GitHub -->
                    <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-xs text-blue-900 space-y-1.5">
                        <div class="font-bold text-sm"><i class="fa-solid fa-circle-info mr-1"></i> Cara Merilis Update di GitHub:</div>
                        <ol class="list-decimal pl-5 space-y-1">
                            <li>Naikkan nomor <code>Version:</code> di dalam file <code>style.css</code> (misal dari <code>1.0.4</code> menjadi <code>1.0.5</code>) dan push ke GitHub.</li>
                            <li>Jika memakai mode <strong>GitHub Releases</strong>, buka tab <em>Releases &rarr; Draft a new release</em> di GitHub lalu buat tag versi baru (misal <code>v1.0.5</code>).</li>
                            <li>WordPress otomatis mendeteksi versi baru, menyesuaikan nama folder menjadi <code><?php echo esc_html( $gh_theme_slug ); ?></code>, dan Anda cukup klik <strong>Pasang Update Sekarang</strong>.</li>
                        </ol>
                    </div>
                </div>

                <!-- Section: Panduan Admin -->
                <div id="tab-admin-guide" class="tab-content hidden space-y-5">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2 border-b pb-4">
                        <i class="fa-solid fa-book-open text-primary-600"></i> Panduan Administrator (Setting)
                    </h3>
                    
                    <div class="prose prose-sm prose-green max-w-none text-gray-700 bg-gray-50 p-6 rounded-lg border border-gray-200">
                        <p class="mb-4">Halaman ini adalah dokumentasi cepat untuk membantu Anda memahami fungsi dari masing-masing fitur di menu <strong>FurniHub Settings</strong>.</p>
                        
                        <ul class="space-y-3 mt-4 list-disc pl-5">
                            <li><strong>Home Hero Banner:</strong> Ubah gambar latar, judul utama, sub-judul, dan tombol CTA di bagian paling atas halaman depan situs (Home). Gambar direkomendasikan beresolusi tinggi.</li>
                            <li><strong>Shop Banner:</strong> Pengaturan untuk gambar banner, judul, dan tombol yang akan muncul secara spesifik di atas halaman Toko (katalog produk).</li>
                            <li><strong>Rating &amp; Injeksi Ulasan:</strong> Mengaktifkan rating bintang dan jumlah terjual otomatis (mengikuti formula Tokoku) untuk frontend dan Rich Snippet Google JSON-LD. Juga menyediakan saklar On/Off untuk menjalankan skrip injeksi ulasan pembeli lokal ke database WooCommerce.</li>
                            <li><strong>CTA Banner:</strong> Sesuaikan teks ajakan dan tautan tombol pada banner promosi (Call to Action) yang terletak di bagian bawah halaman.</li>
                            <li><strong>Navigasi Atas (Header):</strong> Atur tautan untuk menu navigasi utama di bagian atas situs (seperti link Login, Register, Promo, dan Inspirasi).</li>
                            <li><strong>Menu Footer &amp; Sosmed:</strong> Mengatur 3 kolom tautan di bagian bawah situs (Footer) beserta teks Copyright dan tautan Sosial Media. <strong>Gunakan format <code>Judul Link | URL</code></strong> per baris.</li>
                            <li><strong>Kontak WhatsApp Toko:</strong> Mengatur nomor WhatsApp resmi toko tunggal untuk chat tombol WhatsApp produk, order, dan konsultasi cepat pembeli.</li>
                            <li><strong>Redirect 301:</strong> Fitur SEO untuk mengarahkan URL lama ke URL baru. Jika URL tujuan dikosongkan, pengunjung otomatis diarahkan ke halaman utama (Home).</li>
                            <li><strong>Google AdSense:</strong> Tempelkan script Auto Ads di sini. Script diprogram agar <strong>hanya aktif pada artikel blog</strong> demi menjaga kenyamanan UX di halaman toko.</li>
                            <li><strong>Halaman Error 404:</strong> Sesuaikan teks judul, deskripsi, kode error, serta link dan warna tombol (ke Beranda atau Katalog Shop) jika pengunjung membuka halaman/produk yang tidak ditemukan.</li>
                        </ul>
                        
                        <div class="mt-6 p-4 bg-primary-50 border border-primary-200 rounded-lg text-primary-800 flex items-start gap-3">
                            <i class="fa-solid fa-lightbulb text-primary-500 mt-1"></i> 
                            <p class="m-0 text-sm">Pastikan untuk menekan tombol <strong>"Simpan Pengaturan"</strong> setiap kali selesai melakukan perubahan. Jika perubahan tidak terlihat di bagian depan web, Anda mungkin perlu membersihkan cache pada browser atau plugin cache Anda.</p>
                        </div>
                    </div>
                </div>

                <div class="pt-8 mt-8 border-t border-gray-100">
                    <button type="submit" name="submit" class="px-8 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-lg shadow-sm transition-colors flex items-center gap-2 text-base">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan
                    </button>
                </div>
            </div>
        </form>

        <script>
            function furnihubActivateSettingsTab(targetId) {
                var targetEl = document.getElementById(targetId);
                var targetBtn = document.querySelector('.tab-btn[data-target="' + targetId + '"]');
                if (!targetEl || !targetBtn) return;

                document.querySelectorAll('.tab-btn').forEach(b => {
                    b.classList.remove('bg-primary-50', 'text-primary-700', 'border-primary-500', 'font-semibold', 'is-active');
                    b.classList.add('text-gray-600', 'font-medium', 'border-transparent');
                });
                targetBtn.classList.add('bg-primary-50', 'text-primary-700', 'border-primary-500', 'font-semibold', 'is-active');
                targetBtn.classList.remove('text-gray-600', 'font-medium', 'border-transparent');

                document.querySelectorAll('.tab-content').forEach(c => {
                    c.classList.remove('block', 'is-active');
                    c.classList.add('hidden');
                    c.style.display = 'none';
                });
                targetEl.classList.remove('hidden');
                targetEl.classList.add('block', 'is-active');
                targetEl.style.display = 'block';

                try {
                    sessionStorage.setItem('furnihub_settings_active_tab', targetId);
                } catch (err) {}

                document.dispatchEvent(new CustomEvent('furnihub:tab-activated', { detail: { targetId: targetId } }));
            }

            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    furnihubActivateSettingsTab(this.dataset.target);
                });
            });

            (function() {
                try {
                    var savedTab = sessionStorage.getItem('furnihub_settings_active_tab');
                    if (savedTab && document.getElementById(savedTab)) {
                        furnihubActivateSettingsTab(savedTab);
                    }
                } catch (err) {}
            })();

            // Script untuk WordPress Media Uploader
            jQuery(document).ready(function($){
                function setupUploader(buttonId, inputId, title) {
                    var uploader;
                    $(buttonId).click(function(e) {
                        e.preventDefault();
                        if (uploader) {
                            uploader.open();
                            return;
                        }
                        uploader = wp.media.frames.file_frame = wp.media({
                            title: title,
                            button: { text: 'Gunakan Gambar Ini' },
                            multiple: false
                        });
                        uploader.on('select', function() {
                            var attachment = uploader.state().get('selection').first().toJSON();
                            $(inputId).val(attachment.url).trigger('change');
                        });
                        uploader.open();
                    });
                }
                
                setupUploader('#furnihub_hero_image_button', '#furnihub_hero_image_input', 'Pilih Gambar Latar Home Hero');
                setupUploader('#furnihub_shop_hero_image_button', '#furnihub_shop_hero_image_input', 'Pilih Gambar Latar Shop Banner');
                setupUploader('#furnihub_logo_image_button', '#furnihub_logo_image_input', 'Pilih Gambar Logo Utama');

                $('#furnihub_logo_image_input').on('change input', function() {
                    var val = $(this).val();
                    if(val.startsWith('http') || val.startsWith('/')) {
                        $('#furnihub_logo_image_preview').attr('src', val).removeClass('hidden').addClass('block');
                        $('#furnihub_logo_fa_preview').removeClass('block').addClass('hidden');
                    } else {
                        $('#furnihub_logo_image_preview').removeClass('block').addClass('hidden');
                        $('#furnihub_logo_fa_preview').attr('class', 'fa-solid ' + val + ' text-primary-500 text-3xl block');
                    }
                });
                $('#furnihub_hero_image_input').on('change input', function() {
                    $('#furnihub_hero_image_preview').attr('src', $(this).val());
                });
                $('#furnihub_shop_hero_image_input').on('change input', function() {
                    $('#furnihub_shop_hero_image_preview').attr('src', $(this).val());
                });

                // Toggle show/hide GitHub Token & Branch opacity
                $('#furnihub-toggle-gh-token').on('click', function() {
                    var $inp = $('#furnihub_github_token');
                    if ($inp.attr('type') === 'password') {
                        $inp.attr('type', 'text');
                        $(this).text('Sembunyikan');
                    } else {
                        $inp.attr('type', 'password');
                        $(this).text('Tampilkan');
                    }
                });

                $('#furnihub_github_source_mode').on('change', function() {
                    if ($(this).val() === 'branch') {
                        $('#furnihub_github_branch_wrap').removeClass('opacity-60');
                    } else {
                        $('#furnihub_github_branch_wrap').addClass('opacity-60');
                    }
                });

                // Deteksi Otomatis & Manual Update Tema dari GitHub
                var ghDebounceTimer = null;
                var ghCheckSeq = 0;
                var ghAutoCheckedOnce = false;
                var $ghBtn = $('#furnihub-btn-check-github');
                var ghBtnOrigHtml = $ghBtn.html();

                function looksLikeGithubRepo(val) {
                    val = (val || '').trim();
                    if (!val) return false;
                    return /github\.com[:\/][^\/\s]+\/[^\/\s?#]+/i.test(val) || /^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/.test(val);
                }

                function renderGithubCommitsList(commits, installedSha) {
                    var $cbox = $('#furnihub-github-commits-box');
                    if (!commits || !commits.length) {
                        $cbox.html('<div class="p-3 rounded-lg bg-white border border-dashed border-gray-200 text-gray-500">Belum ada commit yang dapat ditampilkan.</div>');
                        return;
                    }
                    var html = '';
                    commits.forEach(function(c, idx) {
                        var isActive = (installedSha && installedSha === c.sha) || c.is_installed;
                        var btnLabel = (idx === 0) ? 'Pasang Commit Ini' : 'Rollback';
                        var btnCls = (idx === 0)
                            ? 'bg-primary-600 hover:bg-primary-700 text-white'
                            : 'bg-white hover:bg-amber-50 text-amber-800 border border-amber-300';
                        var activeBadge = isActive
                            ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Aktif</span>'
                            : '';
                        var actionBtn = isActive
                            ? ''
                            : '<a href="' + c.install_url + '" onclick="return confirm(\'Pasang / rollback tema ke commit ' + $('<div>').text(c.short_sha).html() + '?\');" class="px-3 py-1.5 rounded-lg text-[11px] font-bold no-underline shrink-0 text-center ' + btnCls + '">' + btnLabel + '</a>';

                        html +=
                            '<div class="p-3 rounded-lg bg-white border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">' +
                                '<div class="min-w-0">' +
                                    '<div class="flex items-center gap-2 flex-wrap">' +
                                        '<a href="' + c.html_url + '" target="_blank" rel="noopener noreferrer" class="font-mono font-bold text-primary-700 hover:underline">' + $('<div>').text(c.short_sha).html() + '</a>' +
                                        '<span class="font-semibold text-gray-800">' + $('<div>').text(c.message).html() + '</span>' +
                                        activeBadge +
                                    '</div>' +
                                    '<div class="text-[11px] text-gray-400 mt-0.5">' + $('<div>').text(c.date).html() + '</div>' +
                                '</div>' +
                                actionBtn +
                            '</div>';
                    });
                    $cbox.html(html);
                }

                function runGithubUpdateCheck(isAuto) {
                    var $box = $('#furnihub-github-status-box');
                    var $cbox = $('#furnihub-github-commits-box');
                    var repoVal = ($('#furnihub_github_repo').val() || '').trim();

                    if (!repoVal) {
                        $box.html('<div class="p-3.5 rounded-lg bg-white border border-gray-200 text-gray-600 text-xs">Isi repository GitHub di bawah — sistem akan otomatis mendeteksi pembaruan begitu URL/repo diisi.</div>');
                        $cbox.html('<div class="p-3 rounded-lg bg-white border border-dashed border-gray-200 text-gray-500">Daftar 3 commit terakhir akan tampil otomatis setelah terhubung ke repository GitHub.</div>');
                        return;
                    }
                    if (isAuto && !looksLikeGithubRepo(repoVal)) {
                        return;
                    }

                    var mySeq = ++ghCheckSeq;
                    $ghBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> <span>Memeriksa GitHub...</span>');
                    if (isAuto) {
                        $box.html('<div class="p-3.5 rounded-lg bg-white border border-gray-200 text-gray-600 text-xs"><i class="fa-solid fa-spinner fa-spin mr-1.5 text-primary-600"></i> Mendeteksi otomatis dari GitHub...</div>');
                    }

                    $.post(ajaxurl, {
                        action: 'furnihub_check_github_update',
                        nonce: '<?php echo esc_js( wp_create_nonce( "furnihub_github_check_nonce" ) ); ?>',
                        repo: repoVal,
                        mode: $('#furnihub_github_source_mode').val(),
                        branch: $('#furnihub_github_branch').val(),
                        token: $('#furnihub_github_token').val()
                    })
                    .done(function(res) {
                        if (mySeq !== ghCheckSeq) return;
                        if (res && res.success && res.data) {
                            var d = res.data;
                            var repoBadge = d.repo_slug ? '<span class="text-xs font-medium text-gray-500">(' + $('<div>').text(d.repo_slug).html() + ')</span>' : '';
                            if (d.release_warning) {
                                $box.html(
                                    '<div class="p-3.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs">' +
                                        '<i class="fa-solid fa-circle-info mr-1.5"></i> ' + $('<div>').text(d.release_warning).html() +
                                    '</div>'
                                );
                            } else if (d.has_update) {
                                $box.html(
                                    '<div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 space-y-2">' +
                                        '<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">' +
                                            '<div>' +
                                                '<div class="font-bold">Update tersedia: v' + $('<div>').text(d.remote_version).html() + ' (Terpasang: v' + $('<div>').text(d.local_version).html() + ') ' + repoBadge + '</div>' +
                                                '<div class="text-xs text-amber-800 mt-0.5">Dicek pada: ' + $('<div>').text(d.checked_at).html() + '</div>' +
                                            '</div>' +
                                            '<a href="' + d.update_url + '" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold rounded-lg text-center no-underline shrink-0">Pasang Update Sekarang</a>' +
                                        '</div>' +
                                        '<div class="text-xs bg-white/70 border border-amber-200 rounded p-2.5 text-gray-700">' + d.changelog + '</div>' +
                                    '</div>'
                                );
                            } else {
                                $box.html(
                                    '<div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">' +
                                        '<span><i class="fa-solid fa-circle-check mr-1.5"></i> Tema sudah versi terbaru! (Lokal: <strong>v' + $('<div>').text(d.local_version).html() + '</strong>, GitHub: <strong>v' + $('<div>').text(d.remote_version).html() + '</strong>) ' + repoBadge + '</span>' +
                                        '<span>' + $('<div>').text(d.checked_at).html() + '</span>' +
                                    '</div>'
                                );
                            }
                            renderGithubCommitsList(d.commits || [], d.installed_commit || '');
                        } else {
                            var msg = (res && res.data && res.data.message) ? res.data.message : 'Gagal memeriksa pembaruan dari GitHub.';
                            $box.html('<div class="p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs"><i class="fa-solid fa-circle-exclamation mr-1.5"></i> ' + $('<div>').text(msg).html() + '</div>');
                        }
                    })
                    .fail(function() {
                        if (mySeq !== ghCheckSeq) return;
                        $box.html('<div class="p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs"><i class="fa-solid fa-circle-exclamation mr-1.5"></i> Gagal terhubung ke server WordPress untuk mengecek GitHub.</div>');
                    })
                    .always(function() {
                        if (mySeq === ghCheckSeq) {
                            $ghBtn.prop('disabled', false).html(ghBtnOrigHtml);
                        }
                    });
                }

                $ghBtn.on('click', function() {
                    runGithubUpdateCheck(false);
                });

                // AJAX Batch Injeksi & Hapus Ulasan Neuromarketing
                var $injectBtn = $('#furnihub-btn-inject-ajax');
                var $purgeBtn  = $('#furnihub-btn-purge-reviews');
                var $injectBox = $('#furnihub-inject-progress-box');
                var injectNonce = '<?php echo esc_js( wp_create_nonce( "furnihub_review_inject_nonce" ) ); ?>';

                function runReviewInjectBatch(batchNum, totalAdded, totalProcessed) {
                    var preset = $('#furnihub_inject_reviews_per_product').val() || '12_20';
                    $.post(ajaxurl, {
                        action: 'furnihub_run_review_injection',
                        nonce: injectNonce,
                        batch: batchNum,
                        preset: preset
                    })
                    .done(function(res) {
                        if (res && res.success && res.data) {
                            var d = res.data;
                            var newAdded = totalAdded + (parseInt(d.reviews_inserted, 10) || 0);
                            var newProc  = totalProcessed + (parseInt(d.processed, 10) || 0);
                            if (d.has_more) {
                                $injectBox.removeClass('hidden').html(
                                    '<i class="fa-solid fa-spinner fa-spin mr-1.5 text-blue-600"></i> Memproses batch <strong>' + d.batch + '/' + d.max_pages + '</strong> (' + newProc + '/' + d.total_products + ' produk, +' + newAdded + ' ulasan)...'
                                );
                                runReviewInjectBatch(d.next_batch, newAdded, newProc);
                            } else {
                                $injectBtn.prop('disabled', false).html('<i class="fa-solid fa-bolt"></i> <span>Jalankan Injeksi Ulasan Sekarang</span>');
                                $purgeBtn.prop('disabled', false);
                                $injectBox.removeClass('hidden').html(
                                    '<div class="text-emerald-700 font-semibold"><i class="fa-solid fa-circle-check mr-1.5"></i> SELESAI! Berhasil memproses <strong>' + newProc + '</strong> produk dan menambahkan <strong>+' + newAdded + '</strong> ulasan neuromarketing ke database WooCommerce.</div>'
                                );
                            }
                        } else {
                            var msg = (res && res.data && res.data.message) ? res.data.message : 'Gagal menjalankan injeksi ulasan.';
                            $injectBtn.prop('disabled', false).html('<i class="fa-solid fa-bolt"></i> <span>Jalankan Injeksi Ulasan Sekarang</span>');
                            $purgeBtn.prop('disabled', false);
                            $injectBox.removeClass('hidden').html('<span class="text-red-600 font-semibold"><i class="fa-solid fa-circle-exclamation mr-1"></i> ' + $('<div>').text(msg).html() + '</span>');
                        }
                    })
                    .fail(function() {
                        $injectBtn.prop('disabled', false).html('<i class="fa-solid fa-bolt"></i> <span>Jalankan Injeksi Ulasan Sekarang</span>');
                        $purgeBtn.prop('disabled', false);
                        $injectBox.removeClass('hidden').html('<span class="text-red-600 font-semibold">Koneksi terputus saat menjalankan batch injeksi.</span>');
                    });
                }

                $injectBtn.on('click', function() {
                    $injectBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> <span>Menyuntikkan Ulasan...</span>');
                    $purgeBtn.prop('disabled', true);
                    $injectBox.removeClass('hidden').html('<i class="fa-solid fa-spinner fa-spin mr-1.5 text-blue-600"></i> Memulai injeksi ulasan neuromarketing...');
                    runReviewInjectBatch(1, 0, 0);
                });

                $purgeBtn.on('click', function() {
                    if (!confirm('Yakin ingin menghapus seluruh ulasan hasil injeksi? (Ulasan asli pelanggan tidak akan ikut terhapus.)')) {
                        return;
                    }
                    $purgeBtn.prop('disabled', true);
                    $injectBtn.prop('disabled', true);
                    $injectBox.removeClass('hidden').html('<i class="fa-solid fa-spinner fa-spin mr-1.5 text-red-600"></i> Menghapus ulasan hasil injeksi...');
                    $.post(ajaxurl, {
                        action: 'furnihub_purge_injected_reviews',
                        nonce: injectNonce
                    })
                    .done(function(res) {
                        if (res && res.success && res.data) {
                            $injectBox.html('<div class="text-amber-800 font-semibold"><i class="fa-solid fa-check mr-1.5"></i> Berhasil menghapus <strong>' + res.data.deleted + '</strong> ulasan injeksi dari <strong>' + res.data.products + '</strong> produk.</div>');
                        } else {
                            $injectBox.html('<span class="text-red-600 font-semibold">Gagal menghapus ulasan injeksi.</span>');
                        }
                    })
                    .always(function() {
                        $purgeBtn.prop('disabled', false);
                        $injectBtn.prop('disabled', false);
                    });
                });

                $('#furnihub_github_repo').on('input paste', function() {
                    clearTimeout(ghDebounceTimer);
                    ghDebounceTimer = setTimeout(function() {
                        runGithubUpdateCheck(true);
                    }, 600);
                });

                $('#furnihub_github_repo, #furnihub_github_source_mode, #furnihub_github_branch, #furnihub_github_token').on('change', function() {
                    clearTimeout(ghDebounceTimer);
                    if (looksLikeGithubRepo($('#furnihub_github_repo').val())) {
                        runGithubUpdateCheck(true);
                    }
                });

                function maybeAutoCheckGithubTab() {
                    if (ghAutoCheckedOnce) return;
                    if ($('#tab-github-update').hasClass('is-active') && looksLikeGithubRepo($('#furnihub_github_repo').val())) {
                        ghAutoCheckedOnce = true;
                        runGithubUpdateCheck(true);
                    }
                }

                $(document).on('furnihub:tab-activated', function(e) {
                    if (e.detail && e.detail.targetId === 'tab-github-update') {
                        maybeAutoCheckGithubTab();
                    }
                });
                maybeAutoCheckGithubTab();

                // Script Uploader untuk Gambar Ikon Kategori
                var catUploader;
                var currentActiveCatId = null;

                $(document).on('click', '.btn-choose-cat-image', function(e) {
                    e.preventDefault();
                    currentActiveCatId = $(this).data('cat-id');

                    if (catUploader) {
                        catUploader.open();
                        return;
                    }

                    catUploader = wp.media({
                        title: 'Pilih Gambar Ikon Kategori',
                        button: { text: 'Gunakan Gambar Ini' },
                        multiple: false
                    });

                    catUploader.on('select', function() {
                        var attachment = catUploader.state().get('selection').first().toJSON();
                        if (currentActiveCatId) {
                            $('#cat_img_input_' + currentActiveCatId).val(attachment.url).trigger('change');
                        }
                    });

                    catUploader.open();
                });

                $(document).on('change input', '.cat-img-input', function() {
                    var catId = $(this).data('cat-id');
                    var val = $(this).val().trim();
                    var previewImg = $('#cat_img_preview_' + catId);
                    var previewIcon = $('#cat_icon_preview_' + catId);

                    if (val.startsWith('http') || val.startsWith('/')) {
                        previewImg.attr('src', val).removeClass('hidden').addClass('block');
                        previewIcon.removeClass('block').addClass('hidden');
                    } else if (val !== '') {
                        previewImg.removeClass('block').addClass('hidden');
                        previewIcon.attr('class', 'fa-solid ' + val + ' text-emerald-600 text-2xl block');
                    } else {
                        previewImg.removeClass('block').addClass('hidden');
                        previewIcon.attr('class', 'fa-solid fa-shapes text-gray-300 text-2xl block');
                    }
                });

                $(document).on('click', '.btn-clear-cat-image', function(e) {
                    e.preventDefault();
                    var catId = $(this).data('cat-id');
                    $('#cat_img_input_' + catId).val('').trigger('change');
                });
            });

            // Fungsi Reset Hero Banner ke Nilai Default Pabrik
            function furnihubResetHeroDefaults() {
                if (!confirm('Apakah Anda yakin ingin mengembalikan SEMUA pengaturan Hero Banner ke default (gambar latar, label, judul brand, slogan, tombol 1 & 2 beserta warna)?')) {
                    return;
                }

                // 1. Gambar Latar
                const defaultHeroImg = 'https://images.unsplash.com/photo-1618220179428-22790b46a0eb?ixlib=rb-4.0.3&auto=format&fit=crop&w=1400&q=80';
                const heroImgInput = document.getElementById('furnihub_hero_image_input');
                const heroImgPrev = document.getElementById('furnihub_hero_image_preview');
                if (heroImgInput) heroImgInput.value = defaultHeroImg;
                if (heroImgPrev) heroImgPrev.src = defaultHeroImg;

                // 2. Badge & Subtitle
                const badgeInput = document.getElementById('furnihub_hero_badge_input');
                if (badgeInput) badgeInput.value = 'Festival Mebel Jepara 2026';

                const subInput = document.getElementById('furnihub_hero_subtitle_input');
                if (subInput) subInput.value = 'Dapatkan koleksi furnitur berkualitas tinggi langsung dari pengrajin lokal terpercaya dengan garansi keaslian kayu solid.';

                // 3. Judul Brand & Slogan
                furnihubResetHeroTitleOnly(false);

                // 4. Tombol 1 & 2
                furnihubResetHeroBtn(1, false);
                furnihubResetHeroBtn(2, false);

                alert('Pengaturan Hero Banner berhasil dikembalikan ke default. Silakan klik "Simpan Pengaturan" di bagian bawah untuk menyimpan perubahan.');
            }

            // Reset khusus Judul Utama (Brand & Slogan)
            function furnihubResetHeroTitleOnly(showAlert = true) {
                const brandInput = document.getElementById('furnihub_hero_brand_text_input');
                const brandColor = document.getElementById('furnihub_hero_brand_color_input');
                const brandCode  = document.getElementById('furnihub_hero_brand_color_code');
                if (brandInput) brandInput.value = 'ASIA FURNITURE JEPARA';
                if (brandColor) brandColor.value = '#ffffff';
                if (brandCode) brandCode.textContent = '#ffffff';

                const titleInput = document.getElementById('furnihub_hero_title_input');
                const titleColor = document.getElementById('furnihub_hero_title_color_input');
                const titleCode  = document.getElementById('furnihub_hero_title_color_code');
                if (titleInput) titleInput.value = '- Toko Online Terpercaya';
                if (titleColor) titleColor.value = '#ffffff';
                if (titleCode) titleCode.textContent = '#ffffff';

                if (showAlert) {
                    alert('Judul Utama Hero berhasil direset ke default.');
                }
            }

            // Reset tombol 1 atau tombol 2
            function furnihubResetHeroBtn(btnNum, showAlert = true) {
                if (btnNum === 1) {
                    const text = document.getElementById('furnihub_hero_btn1_text_input');
                    const link = document.getElementById('furnihub_hero_btn1_link_input');
                    const bg   = document.getElementById('furnihub_hero_btn1_bg_color_input');
                    const bgCd = document.getElementById('furnihub_hero_btn1_bg_color_code');
                    const col  = document.getElementById('furnihub_hero_btn1_text_color_input');
                    const colCd= document.getElementById('furnihub_hero_btn1_text_color_code');

                    if (text) text.value = 'Belanja Sekarang';
                    if (link) link.value = '/shop/';
                    if (bg)   bg.value = '#16a34a';
                    if (bgCd) bgCd.textContent = '#16a34a';
                    if (col)  col.value = '#ffffff';
                    if (colCd)colCd.textContent = '#ffffff';

                    if (showAlert) alert('Tombol 1 Hero berhasil direset ke default.');
                } else if (btnNum === 2) {
                    const text = document.getElementById('furnihub_hero_btn2_text_input');
                    const link = document.getElementById('furnihub_hero_btn2_link_input');
                    const bg   = document.getElementById('furnihub_hero_btn2_bg_color_input');
                    const bgCd = document.getElementById('furnihub_hero_btn2_bg_color_code');
                    const col  = document.getElementById('furnihub_hero_btn2_text_color_input');
                    const colCd= document.getElementById('furnihub_hero_btn2_text_color_code');

                    if (text) text.value = 'Lihat Koleksi';
                    if (link) link.value = '#kategori-pilihan';
                    if (bg)   bg.value = '#374151';
                    if (bgCd) bgCd.textContent = '#374151';
                    if (col)  col.value = '#ffffff';
                    if (colCd)colCd.textContent = '#ffffff';

                    if (showAlert) alert('Tombol 2 Hero berhasil direset ke default.');
                }
            }
        </script>
    </div>
    <?php
}

// --- REDIRECT TAMBAH PRODUK KE WP-ADMIN ---
function furnihub_handle_add_product() {
    wp_redirect( admin_url( 'post-new.php?post_type=product' ) );
    exit;
}
function furnihub_legacy_unused_block() {
    $product_name = '';
    $description = '';
    $product_id = 0;
    $current_user = (object)['ID' => 0];
    $post_data = array(
        'post_title'   => $product_name,
        'post_content' => $description,
        'post_status'  => 'publish',
        'post_type'    => 'product',
    );

    if ($product_id > 0) {
        $existing_post = get_post($product_id);
        if (!$existing_post || $existing_post->post_author != $current_user->ID) {
            wp_die( 'Anda tidak berhak mengedit produk ini.' );
        }
        $post_data['ID'] = $product_id;
        $post_id = wp_update_post( $post_data );
    } else {
        $post_id = wp_insert_post( $post_data );
    }

    if ( ! is_wp_error( $post_id ) ) {
        // Set WooCommerce meta data
        wp_set_object_terms( $post_id, 'simple', 'product_type' );
        if ($category_id > 0) {
            wp_set_object_terms( $post_id, array($category_id), 'product_cat' );
        }
        
        // Simpan Masa Aktif / Tanggal Kedaluwarsa Produk (Inherit dari paket kuota aktif seller jika produk baru)
        if ( isset($_POST['product_expiry_date']) && !empty($_POST['product_expiry_date']) ) {
            update_post_meta( $post_id, '_furnihub_product_expiry_date', sanitize_text_field($_POST['product_expiry_date']) );
        } elseif ( $product_id == 0 ) {
            $quota_summary = furnihub_get_seller_active_quota_summary( $current_user->ID );
            $target_expiry = ! empty($quota_summary['latest_end_date']) ? $quota_summary['latest_end_date'] : get_user_meta( $current_user->ID, 'furnihub_quota_end_date', true );
            if ( !empty($target_expiry) ) {
                update_post_meta( $post_id, '_furnihub_product_expiry_date', sanitize_text_field($target_expiry) );
            }
        }

        update_post_meta( $post_id, '_visibility', 'visible' );
        update_post_meta( $post_id, '_stock_status', $stock > 0 ? 'instock' : 'outofstock' );
        
        if ($discount_price && $discount_price < $price) {
            update_post_meta( $post_id, '_price', $discount_price );
            update_post_meta( $post_id, '_regular_price', $price );
            update_post_meta( $post_id, '_sale_price', $discount_price );
        } else {
            update_post_meta( $post_id, '_price', $price );
            update_post_meta( $post_id, '_regular_price', $price );
        }
        
        if ( !empty($sku) ) {
            update_post_meta( $post_id, '_sku', $sku );
        }
        
        if ( $stock > 0 ) {
            update_post_meta( $post_id, '_manage_stock', 'yes' );
            update_post_meta( $post_id, '_stock', $stock );
        } else {
            update_post_meta( $post_id, '_manage_stock', 'no' );
        }

        // Dimensions & Weight
        if ( isset($_POST['weight']) && $_POST['weight'] !== '' ) {
            update_post_meta( $post_id, '_weight', sanitize_text_field($_POST['weight']) );
        }
        if ( isset($_POST['length']) && $_POST['length'] !== '' ) {
            update_post_meta( $post_id, '_length', sanitize_text_field($_POST['length']) );
        }
        if ( isset($_POST['width']) && $_POST['width'] !== '' ) {
            update_post_meta( $post_id, '_width', sanitize_text_field($_POST['width']) );
        }
        if ( isset($_POST['height']) && $_POST['height'] !== '' ) {
            update_post_meta( $post_id, '_height', sanitize_text_field($_POST['height']) );
        }

        // Product Attributes (Specifications, Shipping, Warranty)
        $wc_attributes = array();
        $position = 0;
        
        // Handle custom specifications array
        if ( !empty($_POST['spec_names']) && is_array($_POST['spec_names']) && !empty($_POST['spec_values']) && is_array($_POST['spec_values']) ) {
            foreach ( $_POST['spec_names'] as $index => $name ) {
                $name = sanitize_text_field($name);
                $value = isset($_POST['spec_values'][$index]) ? sanitize_text_field($_POST['spec_values'][$index]) : '';
                
                if ( !empty($name) && !empty($value) ) {
                    $attribute = new WC_Product_Attribute();
                    $attribute->set_id(0);
                    $attribute->set_name($name);
                    $attribute->set_options(array($value));
                    $attribute->set_position($position++);
                    $attribute->set_visible(true);
                    $attribute->set_variation(false);
                    $wc_attributes[sanitize_title($name)] = $attribute;
                }
            }
        }
        
        // Add Shipping Condition
        if ( !empty($_POST['shipping_condition']) ) {
            $attribute = new WC_Product_Attribute();
            $attribute->set_id(0);
            $attribute->set_name('Kondisi Pengiriman');
            $attribute->set_options(array(sanitize_text_field($_POST['shipping_condition'])));
            $attribute->set_position($position++);
            $attribute->set_visible(true);
            $attribute->set_variation(false);
            $wc_attributes['kondisi-pengiriman'] = $attribute;
        }
        
        // Add Warranty
        if ( !empty($_POST['warranty']) ) {
            $attribute = new WC_Product_Attribute();
            $attribute->set_id(0);
            $attribute->set_name('Garansi');
            $attribute->set_options(array(sanitize_text_field($_POST['warranty'])));
            $attribute->set_position($position++);
            $attribute->set_visible(true);
            $attribute->set_variation(false);
            $wc_attributes['garansi'] = $attribute;
        }
        
        $product_obj = wc_get_product($post_id);
        if ($product_obj) {
            $product_obj->set_attributes($wc_attributes);
            $product_obj->save();
        }

        // Handle Image Upload
        require_once( ABSPATH . 'wp-admin/includes/image.php' );
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/media.php' );

        if ( ! empty($_FILES['product_image']['name']) ) {
            $old_thumb_id = (int) get_post_thumbnail_id( $post_id );
            $attachment_id = media_handle_upload( 'product_image', $post_id );
            if ( ! is_wp_error( $attachment_id ) ) {
                set_post_thumbnail( $post_id, $attachment_id );
                // Hapus gambar utama lama secara permanen dari library web jika diganti
                if ( $old_thumb_id > 0 && $old_thumb_id !== (int) $attachment_id ) {
                    wp_delete_attachment( $old_thumb_id, true );
                }
            }
        }
        
        // Handle Product Gallery
        if ( ! empty($_FILES['product_gallery']['name']) && is_array($_FILES['product_gallery']['name']) ) {
            $old_gallery_raw = (string) get_post_meta( $post_id, '_product_image_gallery', true );
            $old_gallery_ids = ! empty($old_gallery_raw) ? array_filter( array_map('intval', explode(',', $old_gallery_raw)) ) : array();

            $gallery_ids = array();
            $files = $_FILES['product_gallery'];
            
            foreach ( $files['name'] as $key => $value ) {
                if ( $files['name'][$key] ) {
                    $file = array(
                        'name'     => $files['name'][$key],
                        'type'     => $files['type'][$key],
                        'tmp_name' => $files['tmp_name'][$key],
                        'error'    => $files['error'][$key],
                        'size'     => $files['size'][$key]
                    );
                    $_FILES["upload_gallery_{$key}"] = $file;
                    $attach_id = media_handle_upload( "upload_gallery_{$key}", $post_id );
                    
                    if ( ! is_wp_error( $attach_id ) ) {
                        $gallery_ids[] = $attach_id;
                    }
                }
            }
            
            if ( ! empty($gallery_ids) ) {
                update_post_meta( $post_id, '_product_image_gallery', implode(',', $gallery_ids) );
                // Hapus gambar galeri lama secara permanen dari library web jika diganti
                if ( ! empty($old_gallery_ids) ) {
                    foreach ( $old_gallery_ids as $og_id ) {
                        if ( $og_id > 0 && ! in_array( $og_id, $gallery_ids ) ) {
                            wp_delete_attachment( $og_id, true );
                        }
                    }
                }
            }
        }
        
        // Cek halaman dashboard untuk redirect
        $dashboard_pages = get_pages(array(
            'meta_key' => '_wp_page_template',
            'meta_value' => 'page-seller-dashboard.php'
        ));
        $redirect_url = !empty($dashboard_pages) ? get_permalink($dashboard_pages[0]->ID) : home_url();
        
        wp_redirect( add_query_arg( array('tab' => 'products', 'added' => '1'), $redirect_url ) );
        exit;
    } else {
        wp_die( 'Gagal menambahkan produk. Silakan coba lagi.' );
    }
}
add_action( 'admin_post_furnihub_add_product', 'furnihub_handle_add_product' );
add_action( 'admin_post_nopriv_furnihub_add_product', 'furnihub_handle_add_product' );

// --- Tambahkan Checkbox Persetujuan Penjual di WP-Admin Profil ---
add_action( 'show_user_profile', 'furnihub_show_extra_profile_fields' );
add_action( 'edit_user_profile', 'furnihub_show_extra_profile_fields' );
function furnihub_show_extra_profile_fields( $user ) { 
    if ( ! current_user_can( 'manage_options' ) ) return;
    ?>
    <h3>Persetujuan Penjual (FurniHub)</h3>
    <table class="form-table">
        <tr>
            <th><label for="is_approved_seller">Status Penjual</label></th>
            <td>
                <label>
                    <input type="checkbox" name="is_approved_seller" id="is_approved_seller" value="1" <?php checked( 1, get_user_meta( $user->ID, 'is_approved_seller', true ) ); ?> />
                    Aktifkan hak posting produk untuk penjual ini.
                </label>
            </td>
        </tr>
    </table>
    <?php
}

add_action( 'personal_options_update', 'furnihub_save_extra_profile_fields' );
add_action( 'edit_user_profile_update', 'furnihub_save_extra_profile_fields' );
function furnihub_save_extra_profile_fields( $user_id ) {
    if ( ! current_user_can( 'manage_options' ) ) return false;
    update_user_meta( $user_id, 'is_approved_seller', isset( $_POST['is_approved_seller'] ) ? 1 : 0 );
}

// AJAX Handler for Product Status Toggle
function furnihub_toggle_product_status() {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
    
    if ($product_id && $status) {
        $post = get_post($product_id);
        if ($post && $post->post_author == get_current_user_id()) {
            wp_update_post(array(
                'ID' => $product_id,
                'post_status' => $status
            ));
            wp_send_json_success();
        }
    }
    wp_send_json_error();
}
add_action( 'wp_ajax_furnihub_toggle_status', 'furnihub_toggle_product_status' );

// AJAX Handler for Settings
function furnihub_save_seller_settings() {
    if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'furnihub_seller_settings' ) ) {
        wp_die( 'Keamanan gagal diverifikasi.' );
    }

    if ( ! is_user_logged_in() ) {
        wp_redirect( home_url() );
        exit;
    }

    $user_id = get_current_user_id();

    // Validasi nomor WhatsApp wajib diisi
    if ( empty( $_POST['store_phone'] ) || trim( $_POST['store_phone'] ) === '' ) {
        $dashboard_pages = get_pages(array(
            'meta_key' => '_wp_page_template',
            'meta_value' => 'page-seller-dashboard.php'
        ));
        $redirect_url = !empty($dashboard_pages) ? get_permalink($dashboard_pages[0]->ID) : home_url();
        wp_redirect( add_query_arg( array('tab' => 'settings', 'error' => 'empty_wa'), $redirect_url ) );
        exit;
    }

    // Save text fields
    $fields = [
        'shop_name'        => 'store_name',
        'shop_desc'        => 'store_description',
        'store_phone'      => 'store_phone',
        'store_email'      => 'store_email',
        'store_province'   => 'store_province',
        'store_city'       => 'store_city',
        'store_district'   => 'store_district',
        'store_postal'     => 'store_postal',
        'store_address'    => 'store_address',
        'store_auto_reply' => 'store_auto_reply',
    ];

    foreach ( $fields as $post_key => $meta_key ) {
        if ( isset( $_POST[$post_key] ) ) {
            $val = wp_unslash( $_POST[$post_key] );
            if ( in_array($post_key, ['shop_desc', 'store_address', 'store_auto_reply']) ) {
                $clean_val = sanitize_textarea_field( $val );
            } elseif ( $post_key === 'store_email' ) {
                $clean_val = sanitize_email( $val );
            } else {
                $clean_val = sanitize_text_field( $val );
            }
            update_user_meta( $user_id, $meta_key, $clean_val );
            // Keep store_desc in sync as well
            if ( $meta_key === 'store_description' ) {
                update_user_meta( $user_id, 'store_desc', $clean_val );
            }
        }
    }

    // Handle Deletion of Store Avatar and Banner
    if ( ! empty( $_POST['delete_store_avatar'] ) && $_POST['delete_store_avatar'] === '1' ) {
        delete_user_meta( $user_id, 'store_avatar_url' );
    }
    if ( ! empty( $_POST['delete_store_banner'] ) && $_POST['delete_store_banner'] === '1' ) {
        delete_user_meta( $user_id, 'store_banner_url' );
    }

    // Handle Image Uploads
    require_once( ABSPATH . 'wp-admin/includes/image.php' );
    require_once( ABSPATH . 'wp-admin/includes/file.php' );
    require_once( ABSPATH . 'wp-admin/includes/media.php' );

    $files = [
        'store_avatar' => 'store_avatar_url',
        'store_banner' => 'store_banner_url',
    ];

    foreach ( $files as $file_key => $meta_key ) {
        if ( ! empty( $_FILES[$file_key]['name'] ) ) {
            $uploadedfile = $_FILES[$file_key];
            // Keamanan: Batasi upload HANYA untuk format gambar aman (Cegah file berbahaya/malware)
            $upload_overrides = array(
                'test_form' => false,
                'mimes'     => array(
                    'jpg|jpeg|jpe' => 'image/jpeg',
                    'png'          => 'image/png',
                    'webp'         => 'image/webp',
                ),
            );
            $movefile = wp_handle_upload( $uploadedfile, $upload_overrides );

            if ( $movefile && ! isset( $movefile['error'] ) ) {
                update_user_meta( $user_id, $meta_key, $movefile['url'] );
            }
        }
    }

    // Get dashboard URL
    $dashboard_pages = get_pages(array(
        'meta_key' => '_wp_page_template',
        'meta_value' => 'page-seller-dashboard.php'
    ));
}
// End unused seller functions

/**
 * -----------------------------------------------------------------------------
 * 1. HELPER: Auto-Link Keywords outside HTML tags (SEO On-Page Internal Linking)
 * -----------------------------------------------------------------------------
 */
function furnihub_replace_keyword_outside_tags($text, $keyword, $link) {
    // Split HTML tags from text
    $chunks = preg_split('/(<[^>]+>)/s', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $result = '';
    $replaced = false;
    $in_forbidden_tag = false;

    foreach ($chunks as $chunk) {
        if ($chunk === '') continue;

        if ($chunk[0] === '<') {
            // Check if entering or leaving an <a>, <h1..6>, <button>, <script>, <style>
            if (preg_match('/^<(a|h[1-6]|button|script|style)\b/i', $chunk)) {
                $in_forbidden_tag = true;
            } elseif (preg_match('/^<\/(a|h[1-6]|button|script|style)>/i', $chunk)) {
                $in_forbidden_tag = false;
            }
            $result .= $chunk;
        } else {
            if (!$in_forbidden_tag && !$replaced) {
                // Word boundary match, case insensitive
                $pattern = '/\b(' . preg_quote($keyword, '/') . ')\b/iu';
                $new_chunk = preg_replace($pattern, '<a href="' . esc_url($link) . '" class="text-primary-600 hover:text-primary-700 font-medium underline decoration-primary-300 decoration-1 underline-offset-2" title="Lihat tag: $1">$1</a>', $chunk, 1, $count);
                if ($count > 0) {
                    $replaced = true;
                }
                $result .= $new_chunk;
            } else {
                $result .= $chunk;
            }
        }
    }
    return $result;
}

/**
 * -----------------------------------------------------------------------------
 * 2. OPTIMASI KONTEN ARTIKEL:
 *    - Auto Table of Contents (TOC) dengan nomor/titik dan toggle
 *    - Fitur BACA JUGA (relevan berdasarkan kategori/tag yang sama)
 *    - Sisip link otomatis untuk tag WooCommerce / Blog (SEO On-Page)
 * -----------------------------------------------------------------------------
 */
function furnihub_optimize_article_content( $content ) {
    // Hanya berlaku untuk artikel blog single post
    if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    global $post;
    if ( empty( $post ) ) {
        return $content;
    }

    /* -------------------------------------------------------------------------
     * A. BACA JUGA (Relevant Related Post by Tag or Category)
     * ------------------------------------------------------------------------- */
    $related_box = '';
    
    // Cari artikel terkait berdasarkan tag atau kategori saat ini
    $post_tags = wp_get_post_tags( $post->ID, array( 'fields' => 'ids' ) );
    $categories = wp_get_post_categories( $post->ID );

    $related_args = array(
        'post_type'      => 'post',
        'posts_per_page' => 1,
        'post__not_in'   => array( $post->ID ),
        'orderby'        => 'date',
        'order'          => 'DESC',
    );

    // Prioritaskan artikel dengan tag yang sama
    if ( ! empty( $post_tags ) ) {
        $related_args['tag__in'] = $post_tags;
    } elseif ( ! empty( $categories ) ) {
        $related_args['category__in'] = $categories;
    } else {
        $related_args = array(); // Tidak ada tag/kategori, jangan tampilkan agar tidak out of context
    }

    if ( ! empty( $related_args ) ) {
        $related_query = new WP_Query( $related_args );
        if ( $related_query->have_posts() ) {
            while ( $related_query->have_posts() ) {
                $related_query->the_post();
                $rel_title = get_the_title();
                $rel_link  = get_permalink();
                
                $related_box = '
                <div class="my-6 bg-amber-50/70 border-l-4 border-amber-600 rounded-r-xl py-3 px-4 shadow-sm not-prose flex flex-wrap items-center gap-2">
                    <span class="font-bold text-amber-700 tracking-wide text-sm whitespace-nowrap">BACA JUGA:</span>
                    <a href="' . esc_url( $rel_link ) . '" class="text-amber-900 hover:text-amber-700 font-medium text-sm md:text-base hover:underline leading-snug">' . esc_html( $rel_title ) . '</a>
                </div>';
            }
            wp_reset_postdata();
        }
    }

    // Sisipkan BACA JUGA setelah paragraf ke-2 (atau ke-1 jika artikel pendek)
    if ( ! empty( $related_box ) ) {
        $paragraphs = explode( '</p>', $content );
        $insert_pos = ( count( $paragraphs ) > 2 ) ? 2 : 1;
        if ( isset( $paragraphs[ $insert_pos - 1 ] ) ) {
            $paragraphs[ $insert_pos - 1 ] .= '</p>' . $related_box;
            $content = implode( '', $paragraphs );
        }
    }

    /* -------------------------------------------------------------------------
     * B. DAFTAR ISI (Table of Contents - Bernomor & Bisa di-Toggle)
     * ------------------------------------------------------------------------- */
    // Cari semua heading h2 dan h3
    if ( preg_match_all( '/<h([2-3])([^>]*)>(.*?)<\/h[2-3]>/is', $content, $matches, PREG_SET_ORDER ) ) {
        // Filter heading yang valid (tidak kosong)
        $valid_headings = array();
        foreach ( $matches as $index => $heading ) {
            $title_txt = trim( wp_strip_all_tags( $heading[3] ) );
            // Bersihkan entity seperti &nbsp;
            $title_txt_clean = trim( html_entity_decode( $title_txt, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
            $title_txt_clean = preg_replace( '/\s+/u', ' ', $title_txt_clean );
            if ( ! empty( $title_txt_clean ) ) {
                $heading['clean_title'] = $title_txt;
                $valid_headings[] = $heading;
            }
        }

        if ( count( $valid_headings ) >= 2 ) { // Tampilkan TOC jika terdapat minimal 2 sub-judul
            $toc_items = '';
            $h2_count = 0;
            $h3_count = 0;

            foreach ( $valid_headings as $index => $heading ) {
                $level     = $heading[1];
                $attrs     = $heading[2];
                $title_raw = $heading[3];
                $title_txt = $heading['clean_title'];
                $slug      = sanitize_title( $title_txt );
                if ( empty( $slug ) ) {
                    $slug = 'bagian-' . ( $index + 1 );
                }

                // Tambahkan ID anchor ke tag heading di artikel jika belum memiliki id
                if ( stripos( $attrs, 'id=' ) === false ) {
                    $new_heading = "<h{$level}{$attrs} id=\"{$slug}\">{$title_raw}</h{$level}>";
                    $content = str_replace( $heading[0], $new_heading, $content );
                } else {
                    // Ekstrak ID yang sudah ada jika ada
                    if ( preg_match( '/id=["\']([^"\']+)["\']/i', $attrs, $id_match ) ) {
                        $slug = $id_match[1];
                    }
                }

                if ( $level == '2' ) {
                    $h2_count++;
                    $h3_count = 0;
                    $item_label = $h2_count . '.';
                    $toc_items .= '<li class="text-gray-800 hover:text-primary-700 font-semibold text-sm md:text-base my-1 transition-colors"><a href="#' . esc_attr( $slug ) . '" class="hover:underline flex items-start gap-2"><span class="text-primary-600 font-bold shrink-0">' . $item_label . '</span><span>' . esc_html( $title_txt ) . '</span></a></li>';
                } else {
                    $h3_count++;
                    // Jika h3 muncul sebelum ada h2, hitung dari 1 bukan 0
                    $parent_prefix = ( $h2_count > 0 ) ? ( $h2_count . '.' . $h3_count ) : ( $h3_count );
                    $item_label = $parent_prefix . '.';
                    $toc_items .= '<li class="text-gray-600 hover:text-primary-700 text-sm pl-5 my-0.5 transition-colors"><a href="#' . esc_attr( $slug ) . '" class="hover:underline flex items-start gap-2"><span class="text-gray-400 shrink-0 font-medium">' . $item_label . '</span><span>' . esc_html( $title_txt ) . '</span></a></li>';
                }
            }

            $toc_html = '
            <div class="my-8 bg-[#f2f7f4] border border-[#d8e8dc] rounded-2xl overflow-hidden shadow-sm not-prose" id="table-of-contents">
                <button type="button" onclick="toggleFurniToc()" class="w-full flex items-center justify-between px-6 py-4 bg-transparent hover:bg-black/5 transition text-left cursor-pointer focus:outline-none select-none">
                    <div class="flex items-center gap-3 text-primary-900 font-bold text-base md:text-lg">
                        <i class="fa-solid fa-bars text-primary-700 text-lg"></i>
                        <span>Daftar Isi</span>
                    </div>
                    <i id="toc-chevron" class="fa-solid fa-chevron-down text-primary-700 transition-transform duration-200"></i>
                </button>
                <div id="toc-body" class="px-6 pb-6 pt-2 border-t border-[#e2eee5]">
                    <ul class="space-y-1 list-none m-0 p-0">
                        ' . $toc_items . '
                    </ul>
                </div>
            </div>
            <script>
            function toggleFurniToc() {
                var body = document.getElementById("toc-body");
                var chevron = document.getElementById("toc-chevron");
                if (body && chevron) {
                    body.classList.toggle("hidden");
                    chevron.classList.toggle("rotate-180");
                }
            }
            </script>';

            // Sisipkan TOC tepat sebelum heading h2 atau h3 pertama
            if ( preg_match( '/<h[2-3]\b[^>]*>/i', $content, $first_h_match, PREG_OFFSET_CAPTURE ) ) {
                $pos = $first_h_match[0][1];
                $content = substr( $content, 0, $pos ) . $toc_html . substr( $content, $pos );
            } else {
                $content = $toc_html . $content;
            }
        }
    }

    /* -------------------------------------------------------------------------
     * C. SISIPKAN LINK TAGS OTOMATIS (WooCommerce Product Tags & Blog Tags)
     * ------------------------------------------------------------------------- */
    // Ambil tag artikel blog
    $blog_tags = get_terms( array(
        'taxonomy'   => 'post_tag',
        'hide_empty' => true,
        'number'     => 40,
    ) );

    // Ambil tag produk WooCommerce
    $product_tags = array();
    if ( class_exists( 'WooCommerce' ) ) {
        $product_tags = get_terms( array(
            'taxonomy'   => 'product_tag',
            'hide_empty' => true,
            'number'     => 40,
        ) );
    }

    $all_tags = array_merge( 
        ( ! is_wp_error( $blog_tags ) && is_array( $blog_tags ) ) ? $blog_tags : array(),
        ( ! is_wp_error( $product_tags ) && is_array( $product_tags ) ) ? $product_tags : array()
    );

    if ( ! empty( $all_tags ) ) {
        // Urutkan dari nama tag yang paling panjang agar frase majemuk didahulukan
        usort( $all_tags, function( $a, $b ) {
            return strlen( $b->name ) - strlen( $a->name );
        } );

        $processed_terms = array();

        foreach ( $all_tags as $term ) {
            $term_clean = strtolower( trim( $term->name ) );
            // Abaikan tag yang terlalu pendek (< 3 huruf) atau sudah diproses
            if ( strlen( $term_clean ) < 3 || isset( $processed_terms[ $term_clean ] ) ) {
                continue;
            }
            $processed_terms[ $term_clean ] = true;

            $term_link = get_term_link( $term );
            if ( ! is_wp_error( $term_link ) ) {
                $content = furnihub_replace_keyword_outside_tags( $content, $term->name, $term_link );
            }
        }
    }

    return $content;
}
add_filter( 'the_content', 'furnihub_optimize_article_content', 15 );

/* -------------------------------------------------------------------------
 * C2. SMART IN-ARTICLE RELATED PRODUCT CAROUSEL (MAX 10 PRODUK, MAX 3 PENEMPATAN)
 * ------------------------------------------------------------------------- */
/**
 * Ambil produk WooCommerce yang relevan dengan topik judul / kategori artikel
 */
function furnihub_get_article_topic_products( $post_id ) {
    if ( ! class_exists( 'WooCommerce' ) ) return array();

    $post = get_post( $post_id );
    if ( ! $post ) return array();

    $title = strtolower( $post->post_title );

    // Daftar tipe furnitur utama untuk pencocokan topik presisi
    $furniture_map = array(
        'kursi cafe'     => array('keywords' => array('kursi cafe', 'kursi'), 'topic' => 'Kursi Cafe'),
        'kursi makan'    => array('keywords' => array('kursi makan', 'kursi'), 'topic' => 'Kursi Makan'),
        'kursi kantor'   => array('keywords' => array('kursi kantor', 'kursi'), 'topic' => 'Kursi Kantor'),
        'kursi tamu'     => array('keywords' => array('kursi tamu', 'kursi'), 'topic' => 'Kursi Tamu'),
        'kursi bar'      => array('keywords' => array('kursi bar', 'kursi'), 'topic' => 'Kursi Bar'),
        'kursi teras'    => array('keywords' => array('kursi teras', 'kursi'), 'topic' => 'Kursi Teras'),
        'kursi'          => array('keywords' => array('kursi'), 'topic' => 'Kursi'),
        'meja makan'     => array('keywords' => array('meja makan', 'meja'), 'topic' => 'Meja Makan'),
        'meja kerja'     => array('keywords' => array('meja kerja', 'meja'), 'topic' => 'Meja Kerja'),
        'meja belajar'   => array('keywords' => array('meja belajar', 'meja'), 'topic' => 'Meja Belajar'),
        'meja rias'      => array('keywords' => array('meja rias', 'meja'), 'topic' => 'Meja Rias'),
        'meja tv'        => array('keywords' => array('meja tv', 'rak tv', 'meja'), 'topic' => 'Meja TV'),
        'meja cafe'      => array('keywords' => array('meja cafe', 'meja'), 'topic' => 'Meja Cafe'),
        'meja tamu'      => array('keywords' => array('meja tamu', 'meja'), 'topic' => 'Meja Tamu'),
        'meja'           => array('keywords' => array('meja'), 'topic' => 'Meja'),
        'sofa bed'       => array('keywords' => array('sofa bed', 'sofa'), 'topic' => 'Sofa Bed'),
        'sofa'           => array('keywords' => array('sofa'), 'topic' => 'Sofa'),
        'tempat tidur'   => array('keywords' => array('tempat tidur', 'ranjang', 'dipan'), 'topic' => 'Tempat Tidur'),
        'ranjang'        => array('keywords' => array('ranjang', 'tempat tidur', 'dipan'), 'topic' => 'Ranjang'),
        'dipan'          => array('keywords' => array('dipan', 'ranjang', 'tempat tidur'), 'topic' => 'Dipan'),
        'lemari pakaian' => array('keywords' => array('lemari pakaian', 'lemari'), 'topic' => 'Lemari Pakaian'),
        'lemari'         => array('keywords' => array('lemari'), 'topic' => 'Lemari'),
        'rak buku'       => array('keywords' => array('rak buku', 'rak'), 'topic' => 'Rak Buku'),
        'rak sepatu'     => array('keywords' => array('rak sepatu', 'rak'), 'topic' => 'Rak Sepatu'),
        'rak tv'         => array('keywords' => array('rak tv', 'rak'), 'topic' => 'Rak TV'),
        'rak'            => array('keywords' => array('rak'), 'topic' => 'Rak'),
        'kitchen set'    => array('keywords' => array('kitchen set', 'dapur'), 'topic' => 'Kitchen Set'),
        'nakas'          => array('keywords' => array('nakas'), 'topic' => 'Nakas'),
    );

    $matched_topic = '';
    $search_keywords = array();

    // 1. Cek apakah judul artikel cocok dengan salah satu tipe furnitur spesifik
    foreach ( $furniture_map as $key => $info ) {
        if ( strpos( $title, $key ) !== false ) {
            $matched_topic   = $info['topic'];
            $search_keywords = $info['keywords'];
            break;
        }
    }

    // 2. Jika belum ditemukan di peta furnitur, gunakan ekstraksi kata kunci non-stopwords
    if ( empty( $search_keywords ) ) {
        $stopwords = array(
            'dan', 'yang', 'untuk', 'di', 'dari', 'ke', 'ini', 'itu', 'dengan', 'pada', 
            'adalah', 'sebagai', 'atau', 'sebuah', 'tips', 'cara', 'panduan', 'strategi', 
            'memilih', 'standar', 'ideal', 'rekomendasi', 'terbaik', 'terbaru', 'review', 
            'inspirasi', 'desain', 'konsep', 'agar', 'bisa', 'lebih', 'tentang', 'oleh', 
            'karena', 'saat', 'ada', 'juga', 'bukan', 'hanya', 'soal', 'faktor', 'dalam', 
            'antara', 'bagi', 'para', 'serta', 'hingga', 'akan', 'dapat', 'secara', 'pun',
            'tinggi', 'rendah', 'panjang', 'lebar', 'ukuran', 'model', 'jenis', 'gaya',
            'kenyamanan', 'pelanggan', 'ergonomis'
        );

        $clean_title = preg_replace( '/[^\p{L}\p{N}\s]/u', ' ', $title );
        $words = array_filter( explode( ' ', $clean_title ) );
        foreach ( $words as $w ) {
            $w = trim( $w );
            if ( strlen( $w ) >= 3 && ! in_array( $w, $stopwords ) ) {
                $search_keywords[] = $w;
            }
        }

        if ( ! empty( $search_keywords ) ) {
            $matched_topic = ucwords( $search_keywords[0] );
        }
    }

    // Jika tetap tidak ada kata kunci yang bisa dicari, batalkan
    if ( empty( $search_keywords ) ) return array();

    global $wpdb;
    $raw_product_ids = array();

    // 3. Query produk yang JUDUL-nya benar-benar mengandung kata kunci topik
    foreach ( $search_keywords as $kw ) {
        $like = '%' . $wpdb->esc_like( $kw ) . '%';
        $ids = $wpdb->get_col( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} 
             WHERE post_type = 'product' 
             AND post_status = 'publish' 
             AND post_title LIKE %s 
             ORDER BY RAND() 
             LIMIT 25",
            $like
        ) );
        if ( ! empty( $ids ) ) {
            $raw_product_ids = array_merge( $raw_product_ids, $ids );
        }
    }

    // 4. Query produk dari Kategori Produk yang sesuai dengan topik
    foreach ( $search_keywords as $kw ) {
        $matching_terms = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
            'name__like' => $kw,
        ) );
        if ( ! empty( $matching_terms ) && ! is_wp_error( $matching_terms ) ) {
            $term_ids = wp_list_pluck( $matching_terms, 'term_id' );
            $q_cat = new WP_Query( array(
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => 20,
                'orderby'        => 'rand',
                'tax_query'      => array(
                    array(
                        'taxonomy' => 'product_cat',
                        'field'    => 'term_id',
                        'terms'    => $term_ids,
                    ),
                ),
                'fields'         => 'ids',
            ) );
            if ( ! empty( $q_cat->posts ) ) {
                $raw_product_ids = array_merge( $raw_product_ids, $q_cat->posts );
            }
        }
    }

    $raw_product_ids = array_unique( $raw_product_ids );
    if ( empty( $raw_product_ids ) ) return array();

    // 5. VALIDASI KETAT (STRICT FILTERING):
    // Setiap produk WAJIB mengandung kata kunci topik di judul produk ATAU di nama kategorinya.
    // Produk di luar topik (misal Ranjang / Tempat Tidur saat topik Kursi) DIHAPUS 100%!
    $products_data = array();
    foreach ( $raw_product_ids as $pid ) {
        $product = wc_get_product( $pid );
        if ( ! $product ) continue;
        
        // Pastikan status produk publish (JANGAN gunakan is_visible() karena menolak produk demo/out-of-stock di luar halaman shop)
        if ( $product->get_status() !== 'publish' ) continue;

        $p_title = strtolower( $product->get_name() );
        $is_valid_topic = false;

        // Cek judul produk
        foreach ( $search_keywords as $kw ) {
            if ( stripos( $p_title, $kw ) !== false ) {
                $is_valid_topic = true;
                break;
            }
        }

        // Cek kategori produk jika di judul belum ada kecocokan eksplisit
        if ( ! $is_valid_topic ) {
            $terms = get_the_terms( $pid, 'product_cat' );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                foreach ( $terms as $t ) {
                    $t_name = strtolower( $t->name );
                    $t_slug = strtolower( $t->slug );
                    foreach ( $search_keywords as $kw ) {
                        if ( stripos( $t_name, $kw ) !== false || stripos( $t_slug, $kw ) !== false ) {
                            $is_valid_topic = true;
                            break 2;
                        }
                    }
                }
            }
        }

        // JIKA TIDAK VALID (Contoh: Bunk Bed / Ranjang saat artikel tentang Kursi) -> TOLAK!
        if ( ! $is_valid_topic ) {
            continue;
        }

        $seller_id = (int) get_post_field( 'post_author', $pid );
        $city = function_exists('furnihub_get_seller_city') 
            ? furnihub_get_seller_city( $seller_id, $pid ) 
            : ( get_user_meta( $seller_id, 'store_city', true ) ?: 'Jepara' );

        $stats = function_exists('furnihub_get_product_stats') ? furnihub_get_product_stats( $pid ) : null;
        $rating = $stats ? $stats['rating'] : '5.0';

        $img_url = wp_get_attachment_image_url( $product->get_image_id(), 'medium' );
        if ( empty( $img_url ) ) {
            $img_url = wc_placeholder_img_src();
        }

        $price = (float) $product->get_price();
        $regular_price = (float) $product->get_regular_price();

        $products_data[] = array(
            'id'            => $pid,
            'title'         => $product->get_name(),
            'url'           => get_permalink( $pid ),
            'image'         => $img_url,
            'price'         => $price,
            'regular_price' => $regular_price,
            'is_sale'       => $product->is_on_sale(),
            'city'          => $city,
            'rating'        => $rating,
        );
    }

    // Jika tidak ada produk yang cocok dengan topik artikel, batalkan (jangan tampilkan produk salah topik)
    if ( empty( $products_data ) ) return array();

    return array(
        'topic'    => $matched_topic,
        'products' => $products_data,
    );
}

/**
 * Render HTML Carousel Sesuai Desain Gambar 3 (Maksimal 10 Produk, Geser Horizontal)
 */
function furnihub_render_in_article_product_carousel( $products_pool, $topic_name ) {
    if ( empty( $products_pool ) ) return '';

    // Acak tampilan produk dan ambil maksimal 10 produk
    $display_products = $products_pool;
    shuffle( $display_products );
    $display_products = array_slice( $display_products, 0, 10 );

    if ( empty( $display_products ) ) return '';

    // Hitung rentang harga dari produk yang tampil
    $prices = wp_list_pluck( $display_products, 'price' );
    $min_price = ! empty($prices) ? min( $prices ) : 0;
    $max_price = ! empty($prices) ? max( $prices ) : 0;

    $shop_url = class_exists('WooCommerce') ? wc_get_page_permalink('shop') : home_url('/shop/');
    if ( ! empty($topic_name) && $topic_name !== 'Produk Pilihan' ) {
        $shop_url = add_query_arg( 's', $topic_name, $shop_url );
        $shop_url = add_query_arg( 'post_type', 'product', $shop_url );
    }

    ob_start();
    ?>
    <div class="furnihub-in-article-carousel my-6 sm:my-8 not-prose bg-gray-50/70 border border-gray-100 rounded-2xl p-3.5 sm:p-5 shadow-2xs">
        
        <!-- Rentang Harga (Persis Gambar 3) -->
        <?php if ( $min_price > 0 && $max_price > 0 ) : ?>
            <div class="text-xs sm:text-sm font-bold text-gray-800 mb-1 tracking-tight">
                Rentang Harga: Rp<?php echo number_format($min_price, 0, ',', '.'); ?> - Rp<?php echo number_format($max_price, 0, ',', '.'); ?>
            </div>
        <?php endif; ?>

        <!-- Judul Beli & Link Lihat Semua (Persis Gambar 3) -->
        <div class="flex items-center justify-between mb-3 pt-0.5">
            <h4 class="text-sm sm:text-base font-extrabold text-gray-900 leading-tight">
                Beli <?php echo esc_html( $topic_name ); ?> di sini
            </h4>
            <a href="<?php echo esc_url($shop_url); ?>" class="text-xs sm:text-sm font-bold text-[#16a34a] hover:text-[#15803d] hover:underline shrink-0 ml-2 transition">
                Lihat Semua
            </a>
        </div>

        <!-- Scrollable Horizontal Track (Bisa di-swipe / di-geser) -->
        <div class="flex gap-2.5 sm:gap-3 overflow-x-auto pb-2 pt-1 scroll-smooth custom-scrollbar no-scrollbar -mx-1 px-1">
            <?php foreach ( $display_products as $item ) : ?>
                <a href="<?php echo esc_url($item['url']); ?>" class="w-[135px] sm:w-[155px] shrink-0 bg-white rounded-xl border border-gray-100 hover:border-gray-200 shadow-2xs hover:shadow-md transition duration-200 overflow-hidden flex flex-col group">
                    <!-- Foto Produk -->
                    <div class="aspect-square bg-gray-100 overflow-hidden relative">
                        <img src="<?php echo esc_url($item['image']); ?>" alt="<?php echo esc_attr($item['title']); ?>" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>

                    <!-- Detail Produk -->
                    <div class="p-2 sm:p-2.5 flex flex-col flex-grow justify-between">
                        <div>
                            <h5 class="text-xs text-gray-800 font-medium line-clamp-2 leading-snug mb-1 group-hover:text-primary-600 transition-colors">
                                <?php echo esc_html($item['title']); ?>
                            </h5>
                            
                            <div class="text-xs sm:text-[13px] font-bold text-gray-900 leading-tight">
                                Rp<?php echo number_format($item['price'], 0, ',', '.'); ?>
                            </div>

                            <?php if ( $item['is_sale'] && $item['regular_price'] > $item['price'] ) : ?>
                                <div class="text-[10px] text-gray-400 line-through leading-tight">
                                    Rp<?php echo number_format($item['regular_price'], 0, ',', '.'); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mt-2 pt-1 border-t border-gray-50 flex flex-col gap-0.5">
                            <!-- Rating Bintang -->
                            <div class="flex items-center gap-1 text-[10px] text-gray-600 font-medium">
                                <i class="fa-solid fa-star text-amber-400 text-[11px]"></i>
                                <span><?php echo esc_html($item['rating']); ?></span>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Sisipkan produk di sela-sela artikel (Pasti Muncul di Tengah Artikel, Maksimal 3 Penempatan)
 */
function furnihub_inject_in_article_product_carousels( $content ) {
    // Jangan jalankan di wp-admin atau REST API
    if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return $content;
    }

    // Pastikan halaman adalah single post blog
    if ( ! is_singular( 'post' ) ) {
        return $content;
    }

    $post_id = get_the_ID();
    $data = furnihub_get_article_topic_products( $post_id );

    if ( empty( $data ) || empty( $data['products'] ) ) {
        return $content;
    }

    $products_pool = $data['products'];
    $topic_name    = $data['topic'];

    // Pastikan konten memiliki tag paragraf HTML
    if ( stripos( $content, '</p>' ) === false ) {
        $content = wpautop( $content );
    }

    // 1. STRATEGI UTAMA: Jika artikel memiliki Sub-Bab Heading <h2> (Persis seperti Gambar 3)
    // Di Gambar 3, produk disisipkan tepat di antara sub-bab pembahasan (sebelum <h2> berikutnya)
    $has_h2 = preg_match_all( '/<h2[^>]*>/i', $content, $h2_matches, PREG_OFFSET_CAPTURE );
    
    // Pecah artikel berdasarkan penutup </p> secara case-insensitive
    $paragraphs = preg_split( '/<\/p>/i', $content );
    $total_paragraphs = count( $paragraphs ) - 1;

    if ( $total_paragraphs < 2 ) {
        // Jika artikel sangat pendek, sisipkan tepat di akhir konten
        return $content . furnihub_render_in_article_product_carousel( $products_pool, $topic_name );
    }

    // Hitung posisi TENGAH ARTIKEL yang PASTI ada
    $mid_slot = max( 1, (int) ceil( $total_paragraphs / 2 ) );
    
    // Tentukan index paragraf tempat produk harus disisipkan (Maksimal 3 slot)
    $insert_indices = array( $mid_slot ); // Slot Tengah WAJIB

    if ( $total_paragraphs >= 6 ) {
        // 3 Slot: Awal (Paragraf 2), Tengah (Wajib), dan Sebelum Akhir
        $slot_early = 2;
        $slot_late  = max( $mid_slot + 2, $total_paragraphs - 1 );
        
        if ( $slot_early < $mid_slot ) {
            $insert_indices[] = $slot_early;
        }
        if ( $slot_late < $total_paragraphs && $slot_late > $mid_slot ) {
            $insert_indices[] = $slot_late;
        }
    } elseif ( $total_paragraphs >= 4 ) {
        // 2 Slot: Paragraf 2 dan Tengah
        $slot_early = 2;
        if ( $slot_early < $mid_slot ) {
            $insert_indices[] = $slot_early;
        } else {
            $insert_indices[] = min( $total_paragraphs - 1, $mid_slot + 1 );
        }
    }

    $insert_indices = array_unique( $insert_indices );
    sort( $insert_indices );

    $new_content = '';
    foreach ( $paragraphs as $index => $paragraph ) {
        $p_num = $index + 1;
        $new_content .= $paragraph;
        
        if ( $index < count( $paragraphs ) - 1 ) {
            $new_content .= '</p>';
        }

        // Sisipkan carousel di setiap slot yang telah ditentukan (termasuk titik tengah)
        if ( in_array( $p_num, $insert_indices ) ) {
            $new_content .= furnihub_render_in_article_product_carousel( $products_pool, $topic_name );
        }
    }

    return $new_content;
}
add_filter( 'the_content', 'furnihub_inject_in_article_product_carousels', 30 );

/* -------------------------------------------------------------------------
 * D. REDIRECT 301 OTOMATIS
 * ------------------------------------------------------------------------- */
function furnihub_custom_301_redirects() {
    if ( is_admin() ) return; // Jangan jalankan di wp-admin
    
    $rules_raw = get_option('furnihub_redirect_301_rules', '');
    if ( empty( trim( $rules_raw ) ) ) return;
    
    $current_url = $_SERVER['REQUEST_URI']; // cth: /url-lama/
    $current_url_no_query = strtok( $current_url, '?' );
    
    $lines = explode( "\n", str_replace( array("\r\n", "\r"), "\n", $rules_raw ) );
    
    foreach ( $lines as $line ) {
        $line = trim( $line );
        if ( empty( $line ) || strpos( $line, '#' ) === 0 ) continue; // Skip kosong atau komentar
        
        // Coba pecah dengan delimiter yang umum dipakai: |, ,, atau =>
        $parts = preg_split( '/(\s*\|\s*|\s*=>\s*|\s*,\s*)/', $line );
        
        $old_url = trim( $parts[0] );
        $new_url = ( count( $parts ) >= 2 && ! empty( trim( $parts[1] ) ) ) ? trim( $parts[1] ) : home_url('/');
        
        // Cocokkan URL (bisa path exact match)
        // Hapus trailing slash untuk fleksibilitas perbandingan
        if ( rtrim($current_url_no_query, '/') === rtrim($old_url, '/') || rtrim($current_url, '/') === rtrim($old_url, '/') ) {
            wp_redirect( $new_url, 301 );
            exit;
        }
    }
}
add_action('template_redirect', 'furnihub_custom_301_redirects', 1);

/* -------------------------------------------------------------------------
 * E. GOOGLE ADSENSE KHUSUS ARTIKEL
 * ------------------------------------------------------------------------- */
function furnihub_inject_adsense_head() {
    // Pastikan kode HANYA tampil di postingan artikel single (BUKAN halaman toko, produk, atau page)
    if ( is_singular('post') ) {
        $adsense_code = get_option('furnihub_adsense_head_code', '');
        if ( ! empty( trim( $adsense_code ) ) ) {
            echo "\n<!-- FurniHub AdSense Code (Only for Articles) -->\n";
            // Jangan di-escape karena ini berisi tag script asli
            echo $adsense_code . "\n";
            echo "<!-- End FurniHub AdSense Code -->\n";
        }
    }
}
add_action('wp_head', 'furnihub_inject_adsense_head', 99);

/* -------------------------------------------------------------------------
 * F. RESTRICT WP-ADMIN & ADMIN BAR
 * ------------------------------------------------------------------------- */
// Sembunyikan Admin Bar untuk selain administrator
add_filter('show_admin_bar', function($show) {
    if ( ! current_user_can('administrator') ) {
        return false;
    }
    return $show;
});

// Alihkan non-admin yang mencoba mengakses halaman wp-admin
add_action( 'admin_init', 'furnihub_restrict_admin_access' );
function furnihub_restrict_admin_access() {
    // Izinkan proses ajax
    if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
        return;
    }
    
    if ( ! current_user_can( 'administrator' ) ) {
        $buyer_pages = get_pages(array('meta_key' => '_wp_page_template', 'meta_value' => 'page-buyer-dashboard.php'));
        $redirect_to = !empty($buyer_pages) ? get_permalink($buyer_pages[0]->ID) : home_url( '/dasbor-pembeli/' );
        wp_redirect( $redirect_to );
        exit;
    }
}

/* -------------------------------------------------------------------------
 * G. OTOMATISASI UPLOAD GAMBAR: PENAMAAN SESUAI JUDUL, METADATA & PENGHAPUSAN PERMANEN
 * ------------------------------------------------------------------------- */

// 1. Otomatis ubah nama file gambar yang diunggah agar mengikuti judul produk/postingan
add_filter( 'wp_handle_upload_prefilter', 'furnihub_rename_uploaded_image_to_post_title', 5 );
function furnihub_rename_uploaded_image_to_post_title( $file ) {
    $target_title = '';
    $post_id = 0;

    // Deteksi judul dari form upload atau request
    if ( ! empty($_POST['product_name']) ) {
        $target_title = sanitize_text_field($_POST['product_name']);
    } elseif ( ! empty($_POST['post_title']) ) {
        $target_title = sanitize_text_field($_POST['post_title']);
    } elseif ( ! empty($_POST['post_id']) ) {
        $post_id = (int) $_POST['post_id'];
    } elseif ( ! empty($_REQUEST['post_id']) ) {
        $post_id = (int) $_REQUEST['post_id'];
    } elseif ( ! empty($_POST['post_ID']) ) {
        $post_id = (int) $_POST['post_ID'];
    }

    if ( empty($target_title) && $post_id > 0 ) {
        $p = get_post($post_id);
        if ( $p && ! empty($p->post_title) && strpos($p->post_title, 'Auto Draft') === false ) {
            $target_title = $p->post_title;
        }
    }

    if ( ! empty($target_title) ) {
        $ext = pathinfo( $file['name'], PATHINFO_EXTENSION );
        $clean_slug = sanitize_title( $target_title );
        if ( ! empty($clean_slug) ) {
            $file['name'] = $clean_slug . '.' . strtolower($ext);
        }
    }

    return $file;
}

// 2. Otomatis isi Alt, Title, Caption, dan Description mengikuti judul produk/postingan
add_action( 'add_attachment', 'furnihub_auto_fill_attachment_data' );
function furnihub_auto_fill_attachment_data( $post_ID ) {
    if ( wp_attachment_is_image( $post_ID ) ) {
        $attachment = get_post( $post_ID );
        $clean_title = '';

        if ( ! empty($_POST['product_name']) ) {
            $clean_title = sanitize_text_field($_POST['product_name']);
        } elseif ( ! empty($_POST['post_title']) ) {
            $clean_title = sanitize_text_field($_POST['post_title']);
        } elseif ( $attachment->post_parent > 0 ) {
            $parent = get_post( $attachment->post_parent );
            if ( $parent && ! empty($parent->post_title) && strpos($parent->post_title, 'Auto Draft') === false ) {
                $clean_title = $parent->post_title;
            }
        }

        if ( empty($clean_title) ) {
            $file_name  = basename( get_attached_file( $post_ID ) );
            $clean_title = preg_replace( '/\.[^.]+$/', '', $file_name );
            $clean_title = str_replace( array( '-', '_' ), ' ', $clean_title );
            $clean_title = ucwords( strtolower( $clean_title ) );
        }
        
        $image_meta = array(
            'ID'           => $post_ID,
            'post_title'   => $clean_title,
            'post_excerpt' => $clean_title, // Caption
            'post_content' => $clean_title, // Description
        );
        
        // Simpan title, caption, dan description
        wp_update_post( $image_meta );
        
        // Simpan Alt text
        update_post_meta( $post_ID, '_wp_attachment_image_alt', $clean_title );
    }
}

// 3. Otomatis hapus permanen gambar lama di library web jika gambar utama / galeri diganti
add_filter( 'update_post_metadata', 'furnihub_track_old_media_before_meta_update', 10, 5 );
function furnihub_track_old_media_before_meta_update( $check, $object_id, $meta_key, $meta_value, $prev_value ) {
    global $furnihub_media_to_delete;
    if ( ! is_array($furnihub_media_to_delete) ) {
        $furnihub_media_to_delete = array();
    }

    // A. Gambar Utama / Featured Image (_thumbnail_id) diganti
    if ( $meta_key === '_thumbnail_id' ) {
        $old_thumb_id = (int) get_post_meta( $object_id, '_thumbnail_id', true );
        $new_thumb_id = (int) $meta_value;
        if ( $old_thumb_id > 0 && $old_thumb_id !== $new_thumb_id ) {
            $furnihub_media_to_delete[$object_id][] = $old_thumb_id;
        }
    }

    // B. Galeri Produk WooCommerce (_product_image_gallery) diganti / dikurangi
    if ( $meta_key === '_product_image_gallery' ) {
        $old_gallery = (string) get_post_meta( $object_id, '_product_image_gallery', true );
        $old_ids = array_filter( array_map( 'intval', explode( ',', $old_gallery ) ) );
        $new_ids = array_filter( array_map( 'intval', explode( ',', (string)$meta_value ) ) );
        
        $removed_ids = array_diff( $old_ids, $new_ids );
        if ( ! empty($removed_ids) ) {
            foreach ( $removed_ids as $r_id ) {
                if ( $r_id > 0 ) {
                    $furnihub_media_to_delete[$object_id][] = $r_id;
                }
            }
        }
    }

    return $check;
}

add_action( 'updated_post_meta', 'furnihub_delete_replaced_media_after_meta_update', 10, 4 );
function furnihub_delete_replaced_media_after_meta_update( $meta_id, $object_id, $meta_key, $_meta_value ) {
    global $furnihub_media_to_delete;
    if ( in_array( $meta_key, array( '_thumbnail_id', '_product_image_gallery' ) ) ) {
        if ( ! empty($furnihub_media_to_delete[$object_id]) ) {
            $ids_to_remove = array_unique( $furnihub_media_to_delete[$object_id] );
            unset( $furnihub_media_to_delete[$object_id] );
            
            foreach ( $ids_to_remove as $del_id ) {
                if ( $del_id > 0 && wp_attachment_is_image( $del_id ) ) {
                    wp_delete_attachment( $del_id, true ); // Hapus permanen dari library web & file hosting
                }
            }
        }
    }
}

add_action( 'deleted_post_meta', 'furnihub_delete_media_on_meta_delete', 10, 4 );
function furnihub_delete_media_on_meta_delete( $meta_ids, $object_id, $meta_key, $_meta_value ) {
    if ( $meta_key === '_thumbnail_id' ) {
        $del_id = (int) $_meta_value;
        if ( $del_id > 0 && wp_attachment_is_image( $del_id ) ) {
            wp_delete_attachment( $del_id, true );
        }
    }
}

// 4. Otomatis hapus permanen gambar lampiran jika postingan / produk / halaman dihapus permanen
add_action( 'before_delete_post', 'furnihub_cleanup_attachments_on_post_delete' );
function furnihub_cleanup_attachments_on_post_delete( $post_id ) {
    $post = get_post( $post_id );
    if ( ! $post || in_array( $post->post_type, array( 'attachment', 'revision' ) ) ) {
        return;
    }

    // A. Gambar utama
    $thumb_id = (int) get_post_thumbnail_id( $post_id );
    if ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) {
        wp_delete_attachment( $thumb_id, true );
    }

    // B. Galeri produk
    $gallery = get_post_meta( $post_id, '_product_image_gallery', true );
    if ( ! empty($gallery) ) {
        $gallery_ids = array_filter( array_map( 'intval', explode( ',', (string)$gallery ) ) );
        foreach ( $gallery_ids as $gid ) {
            if ( $gid > 0 && wp_attachment_is_image( $gid ) ) {
                wp_delete_attachment( $gid, true );
            }
        }
    }

    // C. Semua media yang di-attach ke post ini
    $attachments = get_posts( array(
        'post_type'      => 'attachment',
        'posts_per_page' => -1,
        'post_parent'    => $post_id,
        'fields'         => 'ids',
    ) );
    if ( ! empty($attachments) ) {
        foreach ( $attachments as $att_id ) {
            if ( $att_id > 0 && wp_attachment_is_image( $att_id ) ) {
                wp_delete_attachment( $att_id, true );
            }
        }
    }
}

// 2. Otomatis convert gambar (JPG/JPEG) ke WebP, dan membiarkan PNG tetap PNG (untuk logo/transparansi)
add_filter( 'wp_handle_upload', 'furnihub_convert_image_to_webp' );
function furnihub_convert_image_to_webp( $file ) {
    // Hanya proses jika bertipe JPG/JPEG
    if ( isset($file['type']) && $file['type'] === 'image/jpeg' ) {
        $editor = wp_get_image_editor( $file['file'] );
        if ( ! is_wp_error( $editor ) ) {
            $path_info     = pathinfo( $file['file'] );
            $new_file_name = $path_info['filename'] . '.webp';
            $new_file_path = $path_info['dirname'] . '/' . $new_file_name;
            
            // Simpan sebagai WebP
            $saved = $editor->save( $new_file_path, 'image/webp' );
            if ( ! is_wp_error( $saved ) ) {
                // Hapus file JPEG lama
                @unlink( $file['file'] );
                
                // Perbarui data file upload
                $file['file'] = $new_file_path;
                
                // Perbarui URL
                $url_pathinfo = pathinfo( $file['url'] );
                $file['url']  = $url_pathinfo['dirname'] . '/' . $new_file_name;
                $file['type'] = 'image/webp';
            }
        }
    }
    
    // Jika bertipe image/png atau lainnya, dibiarkan tetap seperti format aslinya
    return $file;
}

// 3. Batasi ukuran upload gambar maksimal 1 MB
add_filter( 'wp_handle_upload_prefilter', 'furnihub_limit_image_upload_size' );
function furnihub_limit_image_upload_size( $file ) {
    $max_size = 1048576; // 1 MB dalam bytes (1024 * 1024)
    
    // Pastikan file yang diunggah adalah gambar
    if ( isset( $file['type'] ) && strpos( $file['type'], 'image/' ) === 0 ) {
        if ( isset( $file['size'] ) && $file['size'] > $max_size ) {
            $file['error'] = 'Gagal upload: Ukuran gambar terlalu besar! Maksimal ukuran gambar yang diizinkan adalah 1 MB (1024 KB). Silakan kompres gambar Anda terlebih dahulu.';
        }
    }
    
    return $file;
}

/* -------------------------------------------------------------------------
 * H. OPTIMASI PERFORMA & PLUGIN CACHE (LAZY LOAD DLL)
 * ------------------------------------------------------------------------- */
// Pastikan fitur Lazy Load bawaan WordPress selalu aktif
add_filter( 'wp_lazy_loading_enabled', '__return_true' );

// Filter tambahan untuk memastikan SEMUA gambar di dalam konten (artikel/produk) dilazy-load,
// TAPI tidak menyentuh tag <i> atau <svg> (seperti FontAwesome / ikon) sehingga ikon tidak rusak.
add_filter( 'the_content', 'furnihub_force_lazyload_images', 99 );
add_filter( 'post_thumbnail_html', 'furnihub_force_lazyload_images', 99 );
function furnihub_force_lazyload_images( $content ) {
    if ( is_admin() ) return $content; // Jangan ganggu editor admin
    
    // Cari tag <img ...> yang belum memiliki atribut loading dan tambahkan loading="lazy"
    $content = preg_replace( '/(<img(?!.*?loading=["\']?(lazy|eager)["\']?)[^>]+)>/is', '$1 loading="lazy">', $content );
    
    return $content;
}

/* -------------------------------------------------------------------------
 * I. TERJEMAHAN OPSI URUTKAN KATALOG WOOCOMMERCE KE BAHASA INDONESIA
 * ------------------------------------------------------------------------- */
add_filter( 'woocommerce_catalog_orderby', 'furnihub_translate_catalog_orderby', 99 );
function furnihub_translate_catalog_orderby( $orderby ) {
    return array(
        'menu_order' => 'Urutan Standar',
        'popularity' => 'Paling Populer',
        'rating'     => 'Rating Tertinggi',
        'date'       => 'Produk Terbaru',
        'price'      => 'Harga: Rendah ke Tinggi',
        'price-desc' => 'Harga: Tinggi ke Rendah',
    );
}

// Fallback terjemahan via gettext untuk teks katalog WooCommerce
add_filter( 'gettext', 'furnihub_translate_woocommerce_strings', 20, 3 );
function furnihub_translate_woocommerce_strings( $translated_text, $text, $domain ) {
    if ( $domain === 'woocommerce' ) {
        switch ( $text ) {
            case 'Default sorting':
                return 'Urutan Standar';
            case 'Sort by popularity':
                return 'Paling Populer';
            case 'Sort by average rating':
                return 'Rating Tertinggi';
            case 'Sort by latest':
                return 'Produk Terbaru';
            case 'Sort by price: low to high':
                return 'Harga: Rendah ke Tinggi';
            case 'Sort by price: high to low':
                return 'Harga: Tinggi ke Rendah';
        }
    }
    return $translated_text;
}

/* -------------------------------------------------------------------------
 * SISTEM MODE 1 ADMINISTRATOR (PENGELOLA TUNGGAL TOKO)
 * ------------------------------------------------------------------------- */

/* -------------------------------------------------------------------------
 * SISTEM MASA AKTIF & KEDALUWARSA SEWA KUOTA PRODUK SELLER (MULTI-BATCH)
 * ------------------------------------------------------------------------- */

/**
 * Mendapatkan seluruh daftar batch / paket kuota sewa seller
 */
function furnihub_get_seller_quota_batches( $user_id ) {
    $batches = get_user_meta( $user_id, 'furnihub_quota_batches', true );
    if ( ! empty( $batches ) && is_array( $batches ) ) {
        return array_values( $batches );
    }

    // Fallback data tunggal lama (Backwards Compatibility)
    $single_quota = get_user_meta( $user_id, 'furnihub_product_quota', true );
    $start_date   = get_user_meta( $user_id, 'furnihub_quota_start_date', true );
    $end_date     = get_user_meta( $user_id, 'furnihub_quota_end_date', true );

    if ( $single_quota !== '' || ! empty( $end_date ) || ! empty( $start_date ) ) {
        return array(
            array(
                'id'         => 'batch_default',
                'name'       => 'Paket Kuota Utama',
                'quota'      => ($single_quota !== '' && $single_quota !== false) ? intval( $single_quota ) : 0,
                'start_date' => $start_date ?: '',
                'end_date'   => $end_date ?: '',
                'note'       => 'Paket kuota dasar',
            )
        );
    }

    return array();
}

/**
 * Mendapatkan ringkasan total kuota aktif & status paket sewa seller
 */
function furnihub_get_seller_active_quota_summary( $user_id ) {
    $batches = furnihub_get_seller_quota_batches( $user_id );
    $today = date('Y-m-d');
    $today_ts = strtotime( $today );

    $total_active_quota = 0;
    $is_unlimited       = false;
    $has_active_batch   = false;
    $has_any_batch      = ! empty( $batches );
    $processed_batches  = array();
    $latest_end_date    = '';
    $nearest_expiry_ts  = null;

    foreach ( $batches as $b ) {
        $b_id    = ! empty( $b['id'] ) ? sanitize_text_field( $b['id'] ) : 'batch_' . wp_rand(100, 999);
        $b_name  = ! empty( $b['name'] ) ? sanitize_text_field( $b['name'] ) : 'Paket Kuota';
        $b_quota = isset( $b['quota'] ) ? intval( $b['quota'] ) : 0;
        $b_start = ! empty( $b['start_date'] ) ? sanitize_text_field( $b['start_date'] ) : '';
        $b_end   = ! empty( $b['end_date'] ) ? sanitize_text_field( $b['end_date'] ) : '';
        $b_note  = ! empty( $b['note'] ) ? sanitize_text_field( $b['note'] ) : '';

        $is_active   = true;
        $is_expired  = false;
        $is_warn     = false;
        $days_left   = null;

        // Cek apakah tanggal mulai sudah berjalan
        if ( ! empty( $b_start ) ) {
            $start_ts = strtotime( $b_start );
            if ( $start_ts > $today_ts ) {
                $is_active = false; // Belum mulai aktif
            }
        }

        // Cek tanggal berakhir
        if ( ! empty( $b_end ) ) {
            $end_ts = strtotime( $b_end );
            $days_left = (int) ceil( ($end_ts - $today_ts) / 86400 );
            if ( $days_left < 0 ) {
                $is_active  = false;
                $is_expired = true;
            } elseif ( $days_left <= 30 ) {
                $is_warn = true;
            }

            if ( $is_active ) {
                if ( empty( $latest_end_date ) || strtotime( $b_end ) > strtotime( $latest_end_date ) ) {
                    $latest_end_date = $b_end;
                }
                if ( $nearest_expiry_ts === null || $end_ts < $nearest_expiry_ts ) {
                    $nearest_expiry_ts = $end_ts;
                }
            }
        } else {
            // Tanpa tanggal berakhir = lifetime
            if ( $is_active && empty( $latest_end_date ) ) {
                $latest_end_date = ''; // Lifetime
            }
        }

        if ( $is_active ) {
            $has_active_batch = true;
            if ( $b_quota === 0 ) {
                $is_unlimited = true;
            } else {
                $total_active_quota += $b_quota;
            }
        }

        $processed_batches[] = array(
            'id'         => $b_id,
            'name'       => $b_name,
            'quota'      => $b_quota,
            'start_date' => $b_start,
            'end_date'   => $b_end,
            'note'       => $b_note,
            'is_active'  => $is_active,
            'is_expired' => $is_expired,
            'is_warn'    => $is_warn,
            'days_left'  => $days_left,
        );
    }

    return array(
        'batches'             => $processed_batches,
        'has_any_batch'       => $has_any_batch,
        'has_active_batch'    => $has_active_batch,
        'is_unlimited'        => $is_unlimited,
        'total_active_quota'  => $is_unlimited ? 0 : $total_active_quota,
        'latest_end_date'     => $latest_end_date,
        'nearest_expiry_days' => ($nearest_expiry_ts !== null) ? (int) ceil( ($nearest_expiry_ts - $today_ts) / 86400 ) : null,
    );
}

/**
 * Mendapatkan informasi masa aktif & kedaluwarsa suatu produk
 */
function furnihub_get_product_expiry_info( $product_id, $author_id = 0 ) {
    if ( ! $author_id ) {
        $author_id = (int) get_post_field( 'post_author', $product_id );
    }

    $today = date('Y-m-d');
    $today_ts = strtotime($today);

    // 1. Ambil masa aktif spesifik dari meta produk
    $p_expiry = get_post_meta( $product_id, '_furnihub_product_expiry_date', true );

    // 2. Jika produk belum memiliki tanggal tersendiri, warisi dari kuota seller
    if ( empty( $p_expiry ) && $author_id > 0 ) {
        $p_expiry = get_user_meta( $author_id, 'furnihub_quota_end_date', true );
    }

    // Jika kosong, berarti unlimited / lifetime
    if ( empty( $p_expiry ) ) {
        return array(
            'is_expired'       => false,
            'is_expiring_soon' => false,
            'days_left'        => null,
            'expiry_date'      => '',
            'formatted'        => 'Selamanya (Lifetime)',
        );
    }

    $exp_ts = strtotime( $p_expiry );
    $days_left = (int) ceil( ($exp_ts - $today_ts) / 86400 );
    $is_expired = ($days_left < 0);
    $is_expiring_soon = (! $is_expired && $days_left <= 30);

    return array(
        'is_expired'       => $is_expired,
        'is_expiring_soon' => $is_expiring_soon,
        'days_left'        => $days_left,
        'expiry_date'      => $p_expiry,
        'formatted'        => date_i18n('d M Y', $exp_ts),
    );
}

/**
 * Cek cepat apakah produk sudah kedaluwarsa
 */
function furnihub_is_product_expired( $product_id, $author_id = 0 ) {
    $info = furnihub_get_product_expiry_info( $product_id, $author_id );
    return ! empty( $info['is_expired'] );
}

/**
 * Mengambil seluruh ID produk yang sudah kedaluwarsa
 */
function furnihub_get_all_expired_product_ids() {
    static $cached_ids = null;
    if ( $cached_ids !== null ) {
        return $cached_ids;
    }

    global $wpdb;
    $today = date('Y-m-d');

    // 1. Produk dengan _furnihub_product_expiry_date < today
    $sql1 = $wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} 
         WHERE meta_key = '_furnihub_product_expiry_date' 
         AND meta_value != '' 
         AND meta_value < %s",
        $today
    );
    $expired_by_meta = $wpdb->get_col( $sql1 );

    // 2. Seller yang kuotanya sudah habis (furnihub_quota_end_date < today)
    $sql2 = $wpdb->prepare(
        "SELECT user_id FROM {$wpdb->usermeta} 
         WHERE meta_key = 'furnihub_quota_end_date' 
         AND meta_value != '' 
         AND meta_value < %s",
        $today
    );
    $expired_authors = $wpdb->get_col( $sql2 );

    $expired_by_author = array();
    if ( ! empty( $expired_authors ) ) {
        $authors_in = implode( ',', array_map( 'intval', $expired_authors ) );
        // Ambil produk milik author tersebut, kecuali jika produk memiliki tanggal mandiri yang masih aktif (>= today)
        $sql3 = $wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_furnihub_product_expiry_date'
             WHERE p.post_type = 'product'
             AND p.post_author IN ($authors_in)
             AND (pm.meta_value IS NULL OR pm.meta_value = '' OR pm.meta_value < %s)",
            $today
        );
        $expired_by_author = $wpdb->get_col( $sql3 );
    }

    $all_expired = array_unique( array_merge( 
        array_map('intval', (array) $expired_by_meta), 
        array_map('intval', (array) $expired_by_author) 
    ) );

    $cached_ids = $all_expired;
    return $cached_ids;
}

/**
 * Filter otomatis katalog publik: sembunyikan produk yang kedaluwarsa dari pencarian & katalog
 */
function furnihub_filter_expired_products_from_catalog( $query ) {
    if ( is_admin() ) {
        return;
    }

    if ( $query->get( 'furnihub_ignore_expiry' ) ) {
        return;
    }

    // Hanya filter query produk publik
    $post_types = (array) $query->get( 'post_type' );
    $is_product_query = in_array( 'product', $post_types ) || 
                        ( empty($post_types) && ( $query->is_post_type_archive('product') || $query->is_tax('product_cat') || $query->is_tax('product_tag') || $query->is_search() ) );

    if ( $is_product_query ) {
        $expired_ids = furnihub_get_all_expired_product_ids();
        if ( ! empty( $expired_ids ) ) {
            $post__not_in = (array) $query->get( 'post__not_in' );
            $query->set( 'post__not_in', array_unique( array_merge( $post__not_in, $expired_ids ) ) );
        }
    }
}
add_action( 'pre_get_posts', 'furnihub_filter_expired_products_from_catalog', 25 );

/* -------------------------------------------------------------------------
 * K. NOTIFIKASI EMAIL OTOMATIS KE SELLER SAAT ADA PESANAN MASUK (CHECKOUT)
 * ------------------------------------------------------------------------- */
function furnihub_notify_sellers_on_new_order( $order_id ) {
    if ( ! $order_id ) return;
    $order = wc_get_order( $order_id );
    if ( ! $order ) return;

    // Kumpulkan item pesanan per seller
    $seller_items = array();
    foreach ( $order->get_items() as $item ) {
        $product_id = $item->get_product_id();
        $author_id  = get_post_field( 'post_author', $product_id );
        if ( ! $author_id ) continue;

        if ( ! isset( $seller_items[$author_id] ) ) {
            $seller_items[$author_id] = array();
        }
        $seller_items[$author_id][] = $item;
    }

    if ( empty( $seller_items ) ) return;

    $billing_name   = $order->get_formatted_billing_full_name() ?: $order->get_billing_first_name();
    $billing_phone  = $order->get_billing_phone();
    $billing_email  = $order->get_billing_email();
    $shipping_addr  = $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address();
    $payment_title  = $order->get_payment_method_title();

    foreach ( $seller_items as $author_id => $items ) {
        $seller_user = get_userdata( $author_id );
        if ( ! $seller_user ) continue;

        // Ambil email toko seller
        $store_email = get_user_meta( $author_id, 'store_email', true ) ?: $seller_user->user_email;
        $store_name  = get_user_meta( $author_id, 'store_name', true ) ?: $seller_user->display_name;

        if ( ! is_email( $store_email ) ) continue;

        $subject = sprintf( '[FurniHub] Pesanan Baru Masuk #%s - Toko %s', $order_id, $store_name );

        // Susun daftar produk milik seller ini
        $items_table = '';
        $seller_subtotal = 0;
        foreach ( $items as $it ) {
            $p_name = $it->get_name();
            $qty    = $it->get_quantity();
            $total  = $it->get_total();
            $seller_subtotal += $total;

            $items_table .= sprintf(
                "<tr><td style='padding: 8px; border: 1px solid #e5e7eb;'>%s</td><td style='padding: 8px; border: 1px solid #e5e7eb; text-align: center;'>%d</td><td style='padding: 8px; border: 1px solid #e5e7eb; text-align: right;'>Rp %s</td></tr>",
                esc_html( $p_name ),
                $qty,
                number_format( $total, 0, ',', '.' )
            );
        }

        $dashboard_url = admin_url( 'post.php?post=' . $order_id . '&action=edit' );

        $message = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; color: #374151;'>
            <div style='background-color: #16a34a; padding: 20px; text-align: center; color: white;'>
                <h2 style='margin: 0; font-size: 22px;'>Pesanan Baru Masuk! 🎉</h2>
                <p style='margin: 5px 0 0; font-size: 14px;'>Toko: <strong>" . esc_html( $store_name ) . "</strong></p>
            </div>
            <div style='padding: 24px;'>
                <p>Halo <strong>" . esc_html( $store_name ) . "</strong>,</p>
                <p>Ada pesanan baru di toko online Anda dengan nomor pesanan <strong>#" . $order_id . "</strong>.</p>
                
                <h3 style='border-bottom: 2px solid #f3f4f6; padding-bottom: 8px; margin-top: 20px; font-size: 16px; color: #111827;'>Rincian Produk Dipesan</h3>
                <table style='width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px;'>
                    <thead>
                        <tr style='background-color: #f9fafb;'>
                            <th style='padding: 8px; border: 1px solid #e5e7eb; text-align: left;'>Produk</th>
                            <th style='padding: 8px; border: 1px solid #e5e7eb; text-align: center;'>Qty</th>
                            <th style='padding: 8px; border: 1px solid #e5e7eb; text-align: right;'>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        " . $items_table . "
                        <tr style='background-color: #f0fdf4; font-weight: bold;'>
                            <td colspan='2' style='padding: 8px; border: 1px solid #e5e7eb;'>Total</td>
                            <td style='padding: 8px; border: 1px solid #e5e7eb; text-align: right; color: #16a34a;'>Rp " . number_format( $seller_subtotal, 0, ',', '.' ) . "</td>
                        </tr>
                    </tbody>
                </table>

                <h3 style='border-bottom: 2px solid #f3f4f6; padding-bottom: 8px; margin-top: 25px; font-size: 16px; color: #111827;'>Informasi Pembeli & Alamat Kirim</h3>
                <p style='margin: 4px 0; font-size: 14px;'><strong>Nama Pembeli:</strong> " . esc_html( $billing_name ) . "</p>
                <p style='margin: 4px 0; font-size: 14px;'><strong>No. WhatsApp / HP:</strong> " . esc_html( $billing_phone ) . "</p>
                <p style='margin: 4px 0; font-size: 14px;'><strong>Metode Pembayaran:</strong> " . esc_html( $payment_title ) . "</p>
                <p style='margin: 4px 0; font-size: 14px;'><strong>Alamat Pengiriman:</strong><br><span style='color: #4b5563;'>" . nl2br( esc_html( $shipping_addr ) ) . "</span></p>

                <div style='text-align: center; margin-top: 30px;'>
                    <a href='" . esc_url( $dashboard_url ) . "' style='background-color: #16a34a; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 14px; display: inline-block;'>Kelola Pesanan di WP-Admin</a>
                </div>
            </div>
            <div style='background-color: #f9fafb; padding: 15px; text-align: center; font-size: 12px; color: #9ca3af; border-top: 1px solid #e5e7eb;'>
                FurniHub &bull; Email otomatis sistem
            </div>
        </div>
        ";

        $headers = array('Content-Type: text/html; charset=UTF-8');
        wp_mail( $store_email, $subject, $message, $headers );
    }
}
add_action( 'woocommerce_order_status_pending_to_processing_notification', 'furnihub_notify_sellers_on_new_order', 10, 1 );
add_action( 'woocommerce_order_status_pending_to_on-hold_notification', 'furnihub_notify_sellers_on_new_order', 10, 1 );
add_action( 'woocommerce_thankyou', 'furnihub_notify_sellers_on_new_order', 10, 1 );

/* -------------------------------------------------------------------------
 * L. FITUR TRACKING KLIK TOMBOL PRODUK (CART & WA CHAT) UNTUK ADMIN SEO
 * ------------------------------------------------------------------------- */

// Fungsi pencatatan interaksi / klik produk & seller
function furnihub_record_interaction( $product_id, $button_type ) {
    if ( $product_id <= 0 || ! in_array( $button_type, array('cart', 'whatsapp', 'view'), true ) ) {
        return false;
    }

    $today = current_time('Y-m-d');
    $month = current_time('Y-m');

    // 1. Counter Kumulatif Lifetime pada Produk
    if ( $button_type === 'cart' ) {
        $curr = (int) get_post_meta( $product_id, '_furnihub_clicks_cart', true );
        update_post_meta( $product_id, '_furnihub_clicks_cart', $curr + 1 );
    } elseif ( $button_type === 'whatsapp' ) {
        $curr = (int) get_post_meta( $product_id, '_furnihub_clicks_wa', true );
        update_post_meta( $product_id, '_furnihub_clicks_wa', $curr + 1 );
    } elseif ( $button_type === 'view' ) {
        $curr = (int) get_post_meta( $product_id, '_furnihub_clicks_view', true );
        update_post_meta( $product_id, '_furnihub_clicks_view', $curr + 1 );
    }
    $total_clicks = (int) get_post_meta( $product_id, '_furnihub_clicks_total', true );
    update_post_meta( $product_id, '_furnihub_clicks_total', $total_clicks + 1 );
    update_post_meta( $product_id, '_furnihub_last_click_time', current_time('mysql') );

    // 2. Data Harian Produk (Format: array)
    $pday = get_post_meta( $product_id, '_furnihub_pday_' . $today, true );
    if ( ! is_array($pday) ) {
        $pday = array('total' => 0, 'cart' => 0, 'wa' => 0, 'view' => 0);
    }
    $pday['total'] = isset($pday['total']) ? $pday['total'] + 1 : 1;
    $pday[$button_type] = isset($pday[$button_type]) ? $pday[$button_type] + 1 : 1;
    update_post_meta( $product_id, '_furnihub_pday_' . $today, $pday );

    // 3. Data Bulanan Produk (Format: array)
    $pmonth = get_post_meta( $product_id, '_furnihub_pmonth_' . $month, true );
    if ( ! is_array($pmonth) ) {
        $pmonth = array('total' => 0, 'cart' => 0, 'wa' => 0, 'view' => 0);
    }
    $pmonth['total'] = isset($pmonth['total']) ? $pmonth['total'] + 1 : 1;
    $pmonth[$button_type] = isset($pmonth[$button_type]) ? $pmonth[$button_type] + 1 : 1;
    update_post_meta( $product_id, '_furnihub_pmonth_' . $month, $pmonth );

    // 4. Counter pada Seller (Author Produk)
    $author_id = (int) get_post_field( 'post_author', $product_id );
    if ( $author_id > 0 ) {
        // Kumulatif Lifetime Seller
        $seller_total = (int) get_user_meta( $author_id, '_furnihub_seller_clicks_total', true );
        update_user_meta( $author_id, '_furnihub_seller_clicks_total', $seller_total + 1 );
        if ( $button_type === 'cart' ) {
            $seller_cart = (int) get_user_meta( $author_id, '_furnihub_seller_clicks_cart', true );
            update_user_meta( $author_id, '_furnihub_seller_clicks_cart', $seller_cart + 1 );
        } elseif ( $button_type === 'whatsapp' ) {
            $seller_wa = (int) get_user_meta( $author_id, '_furnihub_seller_clicks_wa', true );
            update_user_meta( $author_id, '_furnihub_seller_clicks_wa', $seller_wa + 1 );
        } elseif ( $button_type === 'view' ) {
            $seller_view = (int) get_user_meta( $author_id, '_furnihub_seller_clicks_view', true );
            update_user_meta( $author_id, '_furnihub_seller_clicks_view', $seller_view + 1 );
        }

        // Data Harian Seller
        $sday = get_user_meta( $author_id, '_furnihub_sday_' . $today, true );
        if ( ! is_array($sday) ) {
            $sday = array('total' => 0, 'cart' => 0, 'wa' => 0, 'view' => 0);
        }
        $sday['total'] = isset($sday['total']) ? $sday['total'] + 1 : 1;
        $sday[$button_type] = isset($sday[$button_type]) ? $sday[$button_type] + 1 : 1;
        update_user_meta( $author_id, '_furnihub_sday_' . $today, $sday );

        // Data Bulanan Seller
        $smonth = get_user_meta( $author_id, '_furnihub_smonth_' . $month, true );
        if ( ! is_array($smonth) ) {
            $smonth = array('total' => 0, 'cart' => 0, 'wa' => 0, 'view' => 0);
        }
        $smonth['total'] = isset($smonth['total']) ? $smonth['total'] + 1 : 1;
        $smonth[$button_type] = isset($smonth[$button_type]) ? $smonth[$button_type] + 1 : 1;
        update_user_meta( $author_id, '_furnihub_smonth_' . $month, $smonth );
    }

    return true;
}

// AJAX endpoint untuk mencatat klik button atau kunjungan produk
function furnihub_track_button_click() {
    $product_id  = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $button_type = isset($_POST['button_type']) ? sanitize_key($_POST['button_type']) : ''; // 'cart', 'whatsapp', atau 'view'

    if ( $product_id > 0 && in_array( $button_type, array('cart', 'whatsapp', 'view'), true ) ) {
        furnihub_record_interaction( $product_id, $button_type );
        wp_send_json_success( array( 'tracked' => true ) );
    }
    wp_send_json_error( array( 'message' => 'Invalid data' ) );
}
add_action( 'wp_ajax_furnihub_track_button', 'furnihub_track_button_click' );
add_action( 'wp_ajax_nopriv_furnihub_track_button', 'furnihub_track_button_click' );

/**
 * Helper: Ambil label atas kartu produk (Nama Toko jika seller box aktif, atau Kategori produk jika toko tunggal)
 */
function furnihub_get_card_top_label( $product_id, $seller_id = 0 ) {
    if ( ! function_exists('furnihub_is_seller_box_enabled') || furnihub_is_seller_box_enabled() ) {
        $store_name = get_user_meta( $seller_id, 'store_name', true );
        return $store_name ? $store_name : get_the_author_meta('display_name', $seller_id);
    }

    $terms = get_the_terms( $product_id, 'product_cat' );
    if ( $terms && ! is_wp_error($terms) ) {
        foreach ( $terms as $term ) {
            if ( $term->slug !== 'uncategorized' ) {
                return $term->name;
            }
        }
    }
    return '';
}

/**
 * Helper: Argumen query produk terpopuler / paling diminati pada kategori serupa
 */
function furnihub_get_popular_similar_args( $exclude_id = 0, $cats = array(), $page = 1, $per_page = 8 ) {
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => (int) $per_page,
        'paged'          => max(1, (int) $page),
        'post_status'    => 'publish',
        'post__not_in'   => $exclude_id ? array( (int) $exclude_id ) : array(),
        'orderby'        => array(
            'menu_order'    => 'ASC',
            'comment_count' => 'DESC',
            'date'          => 'DESC',
        ),
    );

    if ( ! empty( $cats ) ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'id',
                'terms'    => array_map('intval', (array) $cats),
            ),
        );
    }

    return $args;
}

/**
 * Render single product card HTML for similar products & catalog
 */
function furnihub_render_product_card( $product_id ) {
    $product = wc_get_product( $product_id );
    if ( ! $product ) return;

    $price = $product->get_price();
    $sim_stats = function_exists('furnihub_get_product_stats') ? furnihub_get_product_stats($product_id) : null;
    $sim_rating = $sim_stats ? $sim_stats['rating'] : '4.8';
    $sim_sold = $sim_stats ? $sim_stats['sold'] : (get_post_meta($product_id, 'total_sales', true) ?: '100+');
    $sim_seller_id = get_post_field( 'post_author', $product_id );
    $card_label = furnihub_get_card_top_label( $product_id, $sim_seller_id );
    $permalink = get_permalink( $product_id );
    $title = get_the_title( $product_id );
    $thumb_cfg = function_exists('furnihub_get_thumbnail_config') ? furnihub_get_thumbnail_config() : array('box_class' => 'w-full aspect-square overflow-hidden furnihub-img-skeleton flex items-center justify-center p-1.5 sm:p-2', 'is_masonry' => false);
    $card_height_class = ! empty($thumb_cfg['is_masonry']) ? '' : ' h-full';
    ?>
    <a href="<?php echo esc_url($permalink); ?>" class="furnihub-card-link bg-white rounded-xl sm:rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition group flex flex-col<?php echo esc_attr($card_height_class); ?>">
        <div class="relative block <?php echo esc_attr($thumb_cfg['box_class']); ?>">
            <?php
            if ( function_exists('furnihub_render_card_thumbnail_img') ) {
                furnihub_render_card_thumbnail_img( $product_id, $title, 'group-hover:scale-105 transition duration-500', 'text-4xl' );
            }
            ?>
            
            <?php if ( $product->is_on_sale() ) : ?>
                <span class="absolute top-2 left-2 z-20 bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded shadow">Diskon</span>
            <?php else : ?>
                <span class="absolute top-2 left-2 z-20 bg-amber-600 text-white text-[10px] font-bold px-2 py-0.5 rounded shadow-sm">Banyak Dicari</span>
            <?php endif; ?>
        </div>
        <div class="p-2.5 sm:p-3.5 flex flex-col flex-grow">
            <?php if ( ! empty($card_label) ) : ?>
            <p class="text-[11px] text-gray-500 uppercase tracking-wide mb-0.5 truncate"><?php echo esc_html($card_label); ?></p>
            <?php endif; ?>
            <h3 class="text-xs sm:text-sm font-semibold text-gray-900 mb-1.5 line-clamp-2 group-hover:text-primary-600 transition-colors">
                <?php echo esc_html($title); ?>
            </h3>
            
            <div class="mt-auto pt-1">
                <div class="flex items-center gap-2 flex-wrap mb-1">
                    <span class="text-sm sm:text-base font-extrabold text-amber-700">Rp<?php echo number_format((float)$price, 0, ',', '.'); ?></span>
                    <?php 
                    $reg_price = (float) $product->get_regular_price();
                    if ( $product->is_on_sale() && $reg_price > (float)$price ) : 
                    ?>
                        <span class="text-xs text-gray-400 line-through">Rp<?php echo number_format($reg_price, 0, ',', '.'); ?></span>
                    <?php endif; ?>
                </div>

                <div class="flex items-center gap-1.5 text-xs text-gray-500 mb-2.5">
                    <i class="fa-solid fa-star text-amber-500 text-xs"></i>
                    <span class="font-bold text-gray-800 text-xs"><?php echo esc_html($sim_rating); ?></span>
                    <span class="text-gray-300">|</span>
                    <span class="text-gray-600 text-xs"><?php echo esc_html($sim_sold); ?> terjual</span>
                </div>
                <?php 
                $card_btn_text = get_option('furnihub_card_btn_text', 'Lihat Detail');
                $card_btn_bg = get_option('furnihub_card_btn_bg_color', '#f0fdf4');
                $card_btn_color = get_option('furnihub_card_btn_text_color', '#16a34a');
                ?>
                <span style="background-color: <?php echo esc_attr($card_btn_bg); ?> !important; color: <?php echo esc_attr($card_btn_color); ?> !important;" class="furnihub-card-cta block w-full text-center py-2 rounded-lg sm:rounded-xl text-xs font-bold transition shadow-2xs"><?php echo esc_html($card_btn_text); ?></span>
            </div>
        </div>
    </a>
    <?php
}

/**
 * AJAX Infinite Scroll Handler untuk Produk Paling Diminati
 */
function furnihub_ajax_load_more_similar() {
    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $exclude_id = isset($_POST['exclude_id']) ? intval($_POST['exclude_id']) : 0;
    $cats = isset($_POST['categories']) ? array_filter(array_map('intval', explode(',', sanitize_text_field($_POST['categories'])))) : array();

    $args = furnihub_get_popular_similar_args($exclude_id, $cats, $page, 8);

    $query = new WP_Query($args);

    // Fallback jika tidak ada produk dalam kategori yang sama
    if ( ! $query->have_posts() && ! empty( $cats ) && $page === 1 ) {
        unset($args['tax_query']);
        $query = new WP_Query($args);
    }

    ob_start();
    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            furnihub_render_product_card( get_the_ID() );
        }
        wp_reset_postdata();
    }
    $html = ob_get_clean();

    $has_more = ( $page < $query->max_num_pages );

    wp_send_json_success( array(
        'html'     => $html,
        'has_more' => $has_more,
        'max_pages'=> $query->max_num_pages,
        'count'    => $query->found_posts,
    ) );
}
add_action( 'wp_ajax_furnihub_load_more_similar', 'furnihub_ajax_load_more_similar' );
add_action( 'wp_ajax_nopriv_furnihub_load_more_similar', 'furnihub_ajax_load_more_similar' );

/**
 * AJAX Infinite Scroll Handler untuk Halaman Kategori Produk & Shop (Mobile & Tablet)
 */
function furnihub_ajax_load_more_archive() {
    $page       = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $cat_id     = isset($_POST['cat_id']) ? intval($_POST['cat_id']) : 0;
    $search     = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
    $min_price  = isset($_POST['min_price']) ? floatval($_POST['min_price']) : 0;
    $max_price  = isset($_POST['max_price']) ? floatval($_POST['max_price']) : 0;
    $orderby    = isset($_POST['orderby']) ? sanitize_text_field($_POST['orderby']) : 'date';

    $posts_per_page = (int) apply_filters( 'loop_shop_per_page', wc_get_default_products_per_row() * wc_get_default_product_rows_per_page() );
    if ( $posts_per_page < 1 ) {
        $posts_per_page = 12;
    }

    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => $posts_per_page,
        'paged'          => $page,
        'post_status'    => 'publish',
    );

    // Kategori
    if ( $cat_id > 0 ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => array( $cat_id ),
                'operator' => 'IN',
            ),
        );
    }

    // Pencarian
    if ( ! empty( $search ) ) {
        $args['s'] = $search;
    }

    // Filter Harga
    if ( $min_price > 0 || $max_price > 0 ) {
        $meta_query = array('relation' => 'AND');
        if ( $min_price > 0 ) {
            $meta_query[] = array(
                'key'     => '_price',
                'value'   => $min_price,
                'compare' => '>=',
                'type'    => 'NUMERIC',
            );
        }
        if ( $max_price > 0 ) {
            $meta_query[] = array(
                'key'     => '_price',
                'value'   => $max_price,
                'compare' => '<=',
                'type'    => 'NUMERIC',
            );
        }
        $args['meta_query'] = $meta_query;
    }

    // Urutan (Sorting)
    switch ( $orderby ) {
        case 'popularity':
            $args['meta_key'] = 'total_sales';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'DESC';
            break;
        case 'rating':
            $args['meta_key'] = '_wc_average_rating';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'DESC';
            break;
        case 'price':
            $args['meta_key'] = '_price';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'ASC';
            break;
        case 'price-desc':
            $args['meta_key'] = '_price';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'DESC';
            break;
        case 'date':
        default:
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
            break;
    }

    $query = new WP_Query( $args );

    ob_start();
    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            furnihub_render_product_card( get_the_ID() );
        }
        wp_reset_postdata();
    }
    $html = ob_get_clean();

    $has_more = ( $page < $query->max_num_pages );

    wp_send_json_success( array(
        'html'      => $html,
        'has_more'  => $has_more,
        'max_pages' => $query->max_num_pages,
        'count'     => $query->found_posts,
    ) );
}
add_action( 'wp_ajax_furnihub_load_more_archive', 'furnihub_ajax_load_more_archive' );
add_action( 'wp_ajax_nopriv_furnihub_load_more_archive', 'furnihub_ajax_load_more_archive' );

// Helper: Ambil statistik klik seller berdasarkan periode (today, yesterday, 7days, month)
function furnihub_get_seller_clicks( $seller_id, $range = 'today' ) {
    $now_ts = current_time('timestamp');
    $today  = current_time('Y-m-d');
    $month  = current_time('Y-m');

    $result = array('total' => 0, 'cart' => 0, 'wa' => 0, 'view' => 0);

    if ( ! $seller_id ) {
        return $result;
    }

    if ( $range === 'yesterday' ) {
        $yesterday = date('Y-m-d', strtotime('-1 day', $now_ts));
        $data = get_user_meta( $seller_id, '_furnihub_sday_' . $yesterday, true );
        if ( is_array($data) ) {
            $result['total'] = (int) ($data['total'] ?? 0);
            $result['cart']  = (int) ($data['cart'] ?? 0);
            $result['wa']    = (int) ($data['wa'] ?? 0);
            $result['view']  = (int) ($data['view'] ?? 0);
        }
    } elseif ( $range === '7days' ) {
        for ( $i = 0; $i < 7; $i++ ) {
            $d = date('Y-m-d', strtotime("-$i days", $now_ts));
            $data = get_user_meta( $seller_id, '_furnihub_sday_' . $d, true );
            if ( is_array($data) ) {
                $result['total'] += (int) ($data['total'] ?? 0);
                $result['cart']  += (int) ($data['cart'] ?? 0);
                $result['wa']    += (int) ($data['wa'] ?? 0);
                $result['view']  += (int) ($data['view'] ?? 0);
            }
        }
    } elseif ( $range === 'month' ) {
        // Otomatis reset setiap 1 bulan karena membaca key bulan kalender berjalan (cth: _furnihub_smonth_2026-10)
        $data = get_user_meta( $seller_id, '_furnihub_smonth_' . $month, true );
        if ( is_array($data) ) {
            $result['total'] = (int) ($data['total'] ?? 0);
            $result['cart']  = (int) ($data['cart'] ?? 0);
            $result['wa']    = (int) ($data['wa'] ?? 0);
            $result['view']  = (int) ($data['view'] ?? 0);
        }
    } else {
        // Default: today
        $data = get_user_meta( $seller_id, '_furnihub_sday_' . $today, true );
        if ( is_array($data) ) {
            $result['total'] = (int) ($data['total'] ?? 0);
            $result['cart']  = (int) ($data['cart'] ?? 0);
            $result['wa']    = (int) ($data['wa'] ?? 0);
            $result['view']  = (int) ($data['view'] ?? 0);
        }
    }

    return $result;
}

// Helper: Ambil statistik klik produk berdasarkan periode (all, today, yesterday, 7days, month, atau YYYY-MM-DD)
function furnihub_get_product_clicks( $product_id, $range = 'today' ) {
    $now_ts = current_time('timestamp');
    $today  = current_time('Y-m-d');
    $month  = current_time('Y-m');

    $result = array('total' => 0, 'cart' => 0, 'wa' => 0, 'view' => 0);

    if ( ! $product_id ) {
        return $result;
    }

    if ( $range === 'all' ) {
        // Semua Waktu / Lifetime
        $result['total'] = (int) get_post_meta( $product_id, '_furnihub_clicks_total', true );
        $result['cart']  = (int) get_post_meta( $product_id, '_furnihub_clicks_cart', true );
        $result['wa']    = (int) get_post_meta( $product_id, '_furnihub_clicks_wa', true );
        $result['view']  = (int) get_post_meta( $product_id, '_furnihub_clicks_view', true );
    } elseif ( $range === 'yesterday' ) {
        $yesterday = date('Y-m-d', strtotime('-1 day', $now_ts));
        $data = get_post_meta( $product_id, '_furnihub_pday_' . $yesterday, true );
        if ( is_array($data) ) {
            $result['total'] = (int) ($data['total'] ?? 0);
            $result['cart']  = (int) ($data['cart'] ?? 0);
            $result['wa']    = (int) ($data['wa'] ?? 0);
            $result['view']  = (int) ($data['view'] ?? 0);
        }
    } elseif ( $range === '7days' ) {
        for ( $i = 0; $i < 7; $i++ ) {
            $d = date('Y-m-d', strtotime("-$i days", $now_ts));
            $data = get_post_meta( $product_id, '_furnihub_pday_' . $d, true );
            if ( is_array($data) ) {
                $result['total'] += (int) ($data['total'] ?? 0);
                $result['cart']  += (int) ($data['cart'] ?? 0);
                $result['wa']    += (int) ($data['wa'] ?? 0);
                $result['view']  += (int) ($data['view'] ?? 0);
            }
        }
    } elseif ( $range === 'month' ) {
        // Otomatis reset setiap 1 bulan
        $data = get_post_meta( $product_id, '_furnihub_pmonth_' . $month, true );
        if ( is_array($data) ) {
            $result['total'] = (int) ($data['total'] ?? 0);
            $result['cart']  = (int) ($data['cart'] ?? 0);
            $result['wa']    = (int) ($data['wa'] ?? 0);
            $result['view']  = (int) ($data['view'] ?? 0);
        }
    } elseif ( preg_match('/^\d{4}-\d{2}-\d{2}$/', $range) ) {
        // Tanggal spesifik tertentu yang dipilih admin (format: YYYY-MM-DD)
        $data = get_post_meta( $product_id, '_furnihub_pday_' . $range, true );
        if ( is_array($data) ) {
            $result['total'] = (int) ($data['total'] ?? 0);
            $result['cart']  = (int) ($data['cart'] ?? 0);
            $result['wa']    = (int) ($data['wa'] ?? 0);
            $result['view']  = (int) ($data['view'] ?? 0);
        }
    } else {
        // Default: today
        $data = get_post_meta( $product_id, '_furnihub_pday_' . $today, true );
        if ( is_array($data) ) {
            $result['total'] = (int) ($data['total'] ?? 0);
            $result['cart']  = (int) ($data['cart'] ?? 0);
            $result['wa']    = (int) ($data['wa'] ?? 0);
            $result['view']  = (int) ($data['view'] ?? 0);
        }
    }

    return $result;
}

// Helper: Ambil daftar produk seller dengan klik terbanyak sesuai periode
function furnihub_get_seller_top_clicked_products( $seller_id, $range = 'today', $limit = 10 ) {
    if ( ! $seller_id ) {
        return array();
    }

    $product_posts = get_posts( array(
        'post_type'      => 'product',
        'author'         => $seller_id,
        'posts_per_page' => -1,
        'post_status'    => array('publish', 'private'),
        'fields'         => 'ids',
    ) );

    if ( empty($product_posts) ) {
        return array();
    }

    $products_data = array();
    foreach ( $product_posts as $pid ) {
        $clicks   = furnihub_get_product_clicks( $pid, $range );
        $prod_obj = wc_get_product( $pid );
        $thumb    = get_the_post_thumbnail_url( $pid, 'thumbnail' );
        if ( ! $thumb ) {
            $thumb = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src() : '';
        }

        $cats = function_exists('wc_get_product_category_list') ? wc_get_product_category_list( $pid, ', ', '', '' ) : '';
        if ( empty($cats) ) {
            $cats = 'Kategori Umum';
        }

        $price_html = $prod_obj ? $prod_obj->get_price_html() : '';

        $products_data[] = array(
            'id'       => $pid,
            'title'    => get_the_title( $pid ),
            'url'      => get_permalink( $pid ),
            'thumb'    => $thumb,
            'price'    => $price_html,
            'category' => wp_strip_all_tags( $cats ),
            'clicks'   => $clicks,
            'total'    => $clicks['total'],
            'cart'     => $clicks['cart'],
            'wa'       => $clicks['wa'],
            'view'     => $clicks['view'],
        );
    }

    // Urutkan produk dari total klik terbanyak
    usort( $products_data, function( $a, $b ) {
        if ( $a['total'] === $b['total'] ) {
            return ( $b['cart'] + $b['wa'] ) <=> ( $a['cart'] + $a['wa'] );
        }
        return $b['total'] <=> $a['total'];
    } );

    if ( $limit > 0 ) {
        $products_data = array_slice( $products_data, 0, $limit );
    }

    return $products_data;
}

// Daftarkan menu terpisah khusus Administrator di WP-Admin
function furnihub_register_tracking_admin_menu() {
    add_menu_page(
        'Analisis Klik Produk',         // Page title
        'Tracking Produk',              // Menu title
        'manage_options',               // Hanya Administrator
        'furnihub-product-tracking',    // Menu slug
        'furnihub_render_tracking_page',// Callback
        'dashicons-chart-area',         // Icon
        26                              // Posisi setelah FurniHub Settings
    );
}
add_action( 'admin_menu', 'furnihub_register_tracking_admin_menu' );

// Reset data klik jika diperlukan oleh admin (mengurangi beban server hosting)
function furnihub_handle_tracking_reset() {
    if ( isset($_POST['furnihub_reset_tracking']) && current_user_can('manage_options') ) {
        check_admin_referer('furnihub_reset_tracking_action');
        global $wpdb;

        // Bersihkan seluruh meta data tracking produk dan penjual dari database
        $wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_furnihub_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE '_furnihub_%'" );

        // Buat token baru otomatis agar URL feed di Google Sheets langsung ter-refresh dan cache lama terbuang
        $new_token = wp_generate_password( 24, false, false );
        update_option( 'furnihub_sheets_sync_token', $new_token );

        if ( function_exists('wp_cache_flush') ) {
            wp_cache_flush();
        }

        wp_redirect( add_query_arg( array('page' => 'furnihub-product-tracking', 'reset' => '1'), admin_url('admin.php') ) );
        exit;
    }
}
add_action( 'admin_init', 'furnihub_handle_tracking_reset' );

// Handler Export CSV Data Tracking Produk untuk Admin
function furnihub_handle_tracking_export_csv() {
    if ( isset($_GET['action']) && $_GET['action'] === 'furnihub_export_tracking_csv' && current_user_can('manage_options') ) {
        check_admin_referer('furnihub_export_tracking_csv_action');

        $filter_seller = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : 0;
        $sort_by       = isset($_GET['sort_by']) ? sanitize_key($_GET['sort_by']) : 'total';
        $date_range    = isset($_GET['date_range']) ? sanitize_key($_GET['date_range']) : 'all';
        $custom_date   = isset($_GET['custom_date']) ? sanitize_text_field($_GET['custom_date']) : '';

        // Tentukan effective range & label periode
        $effective_range = 'all';
        $range_label     = 'Semua Waktu (Lifetime)';

        if ( $date_range === 'custom' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $custom_date) ) {
            $effective_range = $custom_date;
            $range_label     = 'Tanggal ' . date_i18n('j F Y', strtotime($custom_date));
        } elseif ( $date_range === 'today' ) {
            $effective_range = 'today';
            $range_label     = 'Hari Ini (' . date_i18n('j M Y') . ')';
        } elseif ( $date_range === 'yesterday' ) {
            $effective_range = 'yesterday';
            $range_label     = 'Kemarin (' . date_i18n('j M Y', strtotime('-1 day')) . ')';
        } elseif ( $date_range === '7days' ) {
            $effective_range = '7days';
            $range_label     = '7 Hari Terakhir';
        } elseif ( $date_range === 'month' ) {
            $effective_range = 'month';
            $range_label     = 'Bulan Ini (' . date_i18n('F Y') . ')';
        }

        // Ambil produk
        $query_args = array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'post_status'    => array('publish', 'private'),
            'fields'         => 'ids',
        );
        if ( $filter_seller > 0 ) {
            $query_args['author'] = $filter_seller;
        }
        $product_ids = get_posts( $query_args );

        $rows = array();
        foreach ( $product_ids as $pid ) {
            $clicks = furnihub_get_product_clicks( $pid, $effective_range );

            // Filter: sembunyikan jika 0 klik
            if ( $sort_by === 'cart' ) {
                if ( $clicks['cart'] <= 0 ) continue;
            } elseif ( $sort_by === 'wa' ) {
                if ( $clicks['wa'] <= 0 ) continue;
            } elseif ( $sort_by === 'view' ) {
                if ( $clicks['view'] <= 0 ) continue;
            } else {
                if ( $clicks['total'] <= 0 ) continue;
            }

            $author_id  = (int) get_post_field( 'post_author', $pid );
            $store_name = get_user_meta( $author_id, 'store_name', true ) ?: get_the_author_meta('display_name', $author_id);
            $store_city = function_exists('furnihub_get_seller_city') ? furnihub_get_seller_city($author_id, $pid) : (get_user_meta( $author_id, 'store_city', true ) ?: 'Jepara');
            $prod_obj   = wc_get_product( $pid );
            $price      = $prod_obj ? $prod_obj->get_price() : '';
            $cats       = function_exists('wc_get_product_category_list') ? wp_strip_all_tags( wc_get_product_category_list( $pid, ', ', '', '' ) ) : 'Umum';

            $rows[] = array(
                'id'         => $pid,
                'title'      => get_the_title( $pid ),
                'category'   => $cats ?: 'Umum',
                'price'      => $price,
                'store_name' => $store_name,
                'store_city' => $store_city,
                'view'       => $clicks['view'],
                'cart'       => $clicks['cart'],
                'wa'         => $clicks['wa'],
                'total'      => $clicks['total'],
                'url'        => get_permalink( $pid ),
            );
        }

        // Urutkan
        usort( $rows, function( $a, $b ) use ( $sort_by ) {
            if ( $sort_by === 'cart' ) {
                if ( $a['cart'] === $b['cart'] ) return $b['total'] <=> $a['total'];
                return $b['cart'] <=> $a['cart'];
            } elseif ( $sort_by === 'wa' ) {
                if ( $a['wa'] === $b['wa'] ) return $b['total'] <=> $a['total'];
                return $b['wa'] <=> $a['wa'];
            } elseif ( $sort_by === 'view' ) {
                if ( $a['view'] === $b['view'] ) return $b['total'] <=> $a['total'];
                return $b['view'] <=> $a['view'];
            } else {
                if ( $a['total'] === $b['total'] ) return ($b['cart'] + $b['wa']) <=> ($a['cart'] + $a['wa']);
                return $b['total'] <=> $a['total'];
            }
        } );

        // Header download CSV
        $filename = 'tracking-klik-produk-furnihub-' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');

        // BOM UTF-8 agar Microsoft Excel membaca format dan karakter dengan sempurna
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        // Header Kolom CSV
        fputcsv($output, array(
            'Rank',
            'ID Produk',
            'Nama Produk',
            'Kategori',
            'Harga (Rp)',
            'Toko Penjual',
            'Kota Penjual',
            'Klik Produk (Kunjungan)',
            'Klik Keranjang',
            'Klik WhatsApp',
            'Total Klik',
            'Periode Tracking',
            'URL Produk',
        ));

        $rank = 1;
        foreach ( $rows as $r ) {
            fputcsv($output, array(
                $rank,
                $r['id'],
                $r['title'],
                $r['category'],
                $r['price'],
                $r['store_name'],
                $r['store_city'],
                $r['view'],
                $r['cart'],
                $r['wa'],
                $r['total'],
                $range_label,
                $r['url'],
            ));
            $rank++;
        }

        fclose($output);
        exit;
    }
}
add_action( 'admin_init', 'furnihub_handle_tracking_export_csv' );

// Helper untuk mengambil atau membuat token rahasia sinkronisasi Google Sheets
function furnihub_get_sheets_sync_token() {
    $token = get_option( 'furnihub_sheets_sync_token', '' );
    if ( empty($token) ) {
        $token = wp_generate_password( 24, false, false );
        update_option( 'furnihub_sheets_sync_token', $token );
    }
    return $token;
}

// Endpoint Feed Khusus untuk Google Sheets via rumus =IMPORTDATA()
function furnihub_handle_sheets_feed() {
    if ( isset($_GET['furnihub_feed_tracking']) && $_GET['furnihub_feed_tracking'] === '1' ) {
        $token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';
        $valid_token = furnihub_get_sheets_sync_token();

        if ( empty($token) || $token !== $valid_token ) {
            status_header(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo "Akses Ditolak: Token keamanan tidak valid.";
            exit;
        }

        // Ambil semua produk yang ada di sistem
        $product_ids = get_posts( array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'post_status'    => array('publish', 'private'),
            'fields'         => 'ids',
        ) );

        global $wpdb;

        // Ambil semua tanggal unik yang memiliki catatan tracking dari tabel postmeta
        $meta_keys = $wpdb->get_col( "SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE '_furnihub_pday_%'" );
        $tracked_dates = array();
        foreach ( $meta_keys as $mk ) {
            $d = str_replace( '_furnihub_pday_', '', $mk );
            if ( preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ) {
                $tracked_dates[] = $d;
            }
        }

        // Pastikan tanggal hari ini selalu masuk
        $today = current_time('Y-m-d');
        if ( ! in_array( $today, $tracked_dates, true ) ) {
            $tracked_dates[] = $today;
        }

        // Urutkan tanggal dari yang terbaru ke terlama
        rsort( $tracked_dates );

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: inline; filename="furnihub_tracking_feed.csv"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        // UTF-8 BOM
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        // Header Kolom Database Google Sheets
        fputcsv($output, array(
            'Tanggal',
            'ID Produk',
            'Nama Produk',
            'Kategori',
            'Toko Penjual',
            'Kota',
            'Klik Produk',
            'Klik Keranjang',
            'Klik WhatsApp',
            'Total Klik'
        ));

        // Tulis baris data per tanggal per produk (hanya yang memiliki total klik > 0)
        $has_data = false;
        foreach ( $tracked_dates as $date_str ) {
            foreach ( $product_ids as $pid ) {
                $pday = get_post_meta( $pid, '_furnihub_pday_' . $date_str, true );
                if ( ! is_array($pday) || empty($pday['total']) || (int)$pday['total'] <= 0 ) {
                    continue;
                }

                $author_id  = (int) get_post_field( 'post_author', $pid );
                $store_name = get_user_meta( $author_id, 'store_name', true ) ?: get_the_author_meta('display_name', $author_id);
                $store_city = function_exists('furnihub_get_seller_city') ? furnihub_get_seller_city($author_id, $pid) : (get_user_meta( $author_id, 'store_city', true ) ?: 'Jepara');
                $cats       = function_exists('wc_get_product_category_list') ? wp_strip_all_tags( wc_get_product_category_list( $pid, ', ', '', '' ) ) : 'Umum';

                $date_formatted = date( 'd/m/Y', strtotime( $date_str ) );

                fputcsv($output, array(
                    $date_formatted,
                    $pid,
                    get_the_title( $pid ),
                    $cats ?: 'Umum',
                    $store_name,
                    $store_city,
                    (int) ($pday['view'] ?? 0),
                    (int) ($pday['cart'] ?? 0),
                    (int) ($pday['wa'] ?? 0),
                    (int) ($pday['total'] ?? 0),
                ));
                $has_data = true;
            }
        }

        if ( ! $has_data ) {
            // Jika database baru saja di-reset atau belum ada klik, tampilkan baris kosong penanda
            fputcsv($output, array(
                date('d-m-Y'),
                '-',
                'Belum ada data klik (database kosong / telah direset)',
                '-',
                '-',
                '-',
                0,
                0,
                0,
                0
            ));
        }

        fclose($output);
        exit;
    }
}
add_action( 'template_redirect', 'furnihub_handle_sheets_feed', 1 );
add_action( 'admin_init', 'furnihub_handle_sheets_feed', 1 );

// Tampilan Halaman Dashboard Analisis Tracking di WP-Admin
function furnihub_render_tracking_page() {
    if ( ! current_user_can('manage_options') ) {
        wp_die( 'Akses ditolak.' );
    }

    // 1. Parameter Filter & Sorting dari Request
    $filter_seller = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : 0;
    $sort_by       = isset($_GET['sort_by']) ? sanitize_key($_GET['sort_by']) : 'total'; // 'total', 'cart', 'wa', 'view'
    if ( ! in_array( $sort_by, array('total', 'cart', 'wa', 'view'), true ) ) {
        $sort_by = 'total';
    }

    $date_range    = isset($_GET['date_range']) ? sanitize_key($_GET['date_range']) : 'all'; // 'all', 'today', 'yesterday', '7days', 'month', 'custom'
    $custom_date   = isset($_GET['custom_date']) ? sanitize_text_field($_GET['custom_date']) : '';

    // Validasi & tentukan effective range
    $effective_range = 'all';
    $range_label     = 'Semua Waktu (Lifetime)';

    if ( $date_range === 'custom' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $custom_date) ) {
        $effective_range = $custom_date;
        $range_label     = 'Tanggal: ' . date_i18n('j F Y', strtotime($custom_date));
    } elseif ( $date_range === 'today' ) {
        $effective_range = 'today';
        $range_label     = 'Hari Ini (' . date_i18n('j M Y') . ')';
    } elseif ( $date_range === 'yesterday' ) {
        $effective_range = 'yesterday';
        $range_label     = 'Kemarin (' . date_i18n('j M Y', strtotime('-1 day')) . ')';
    } elseif ( $date_range === '7days' ) {
        $effective_range = '7days';
        $range_label     = '7 Hari Terakhir';
    } elseif ( $date_range === 'month' ) {
        $effective_range = 'month';
        $range_label     = 'Bulan Ini (' . date_i18n('F Y') . ')';
    } else {
        $date_range      = 'all';
        $effective_range = 'all';
        $range_label     = 'Semua Waktu (Lifetime)';
    }

    // 2. Ambil Semua Produk Yang Memenuhi Filter Penjual
    $query_args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => array('publish', 'private'),
        'fields'         => 'ids',
    );
    if ( $filter_seller > 0 ) {
        $query_args['author'] = $filter_seller;
    }
    $product_ids = get_posts( $query_args );

    // 3. Olah Data Klik & Filter: JIKA PRODUK 0 KLIK MAKA TIDAK DITAMPILKAN
    $products_data    = array();
    $total_clicks_all = 0;
    $total_view_all   = 0;
    $total_cart_all   = 0;
    $total_wa_all     = 0;

    foreach ( $product_ids as $pid ) {
        $clicks = furnihub_get_product_clicks( $pid, $effective_range );

        // Filter: Sembunyikan produk jika nilai klik yang relevan adalah 0
        if ( $sort_by === 'cart' ) {
            if ( $clicks['cart'] <= 0 ) {
                continue;
            }
        } elseif ( $sort_by === 'wa' ) {
            if ( $clicks['wa'] <= 0 ) {
                continue;
            }
        } elseif ( $sort_by === 'view' ) {
            if ( $clicks['view'] <= 0 ) {
                continue;
            }
        } else {
            // Default sort total: sembunyikan jika total klik 0
            if ( $clicks['total'] <= 0 ) {
                continue;
            }
        }

        // Akumulasi ringkasan stat cards
        $total_clicks_all += $clicks['total'];
        $total_view_all   += $clicks['view'];
        $total_cart_all   += $clicks['cart'];
        $total_wa_all     += $clicks['wa'];

        $author_id  = (int) get_post_field( 'post_author', $pid );
        $store_name = get_user_meta( $author_id, 'store_name', true ) ?: get_the_author_meta('display_name', $author_id);
        $store_city = function_exists('furnihub_get_seller_city') ? furnihub_get_seller_city($author_id, $pid) : (get_user_meta( $author_id, 'store_city', true ) ?: 'Jepara');
        $thumbnail  = get_the_post_thumbnail_url( $pid, 'thumbnail' );

        $products_data[] = array(
            'id'         => $pid,
            'title'      => get_the_title( $pid ),
            'url'        => get_permalink( $pid ),
            'thumbnail'  => $thumbnail,
            'author_id'  => $author_id,
            'store_name' => $store_name,
            'store_city' => $store_city,
            'clicks'     => $clicks,
            'total'      => $clicks['total'],
            'cart'       => $clicks['cart'],
            'wa'         => $clicks['wa'],
            'view'       => $clicks['view'],
        );
    }

    // 4. Urutkan Produk Berdasarkan Pilihan (Dari Yang Terbanyak)
    usort( $products_data, function( $a, $b ) use ( $sort_by ) {
        if ( $sort_by === 'cart' ) {
            if ( $a['cart'] === $b['cart'] ) {
                return $b['total'] <=> $a['total'];
            }
            return $b['cart'] <=> $a['cart'];
        } elseif ( $sort_by === 'wa' ) {
            if ( $a['wa'] === $b['wa'] ) {
                return $b['total'] <=> $a['total'];
            }
            return $b['wa'] <=> $a['wa'];
        } elseif ( $sort_by === 'view' ) {
            if ( $a['view'] === $b['view'] ) {
                return $b['total'] <=> $a['total'];
            }
            return $b['view'] <=> $a['view'];
        } else {
            // Default: total klik terbanyak
            if ( $a['total'] === $b['total'] ) {
                return ( $b['cart'] + $b['wa'] ) <=> ( $a['cart'] + $a['wa'] );
            }
            return $b['total'] <=> $a['total'];
        }
    } );

    // Ambil daftar semua seller yang punya produk untuk filter dropdown
    $sellers = get_users( array( 'has_published_posts' => array('product') ) );

    // Helper url pembuat link sorting kolom tabel
    $current_params = array(
        'page'        => 'furnihub-product-tracking',
        'seller_id'   => $filter_seller,
        'date_range'  => $date_range,
        'custom_date' => $custom_date,
    );
    ?>
    <script src="https://cdn.tailwindcss.com" data-no-defer="1" data-no-minify="1"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
    <div class="wrap w-full max-w-none pr-6 pt-4">
        <!-- Header -->
        <div class="bg-gradient-to-r from-gray-900 via-gray-800 to-primary-950 text-white rounded-2xl p-6 sm:p-8 shadow-md mb-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-primary-500/20 text-primary-400 border border-primary-500/30 rounded-full text-xs font-semibold uppercase tracking-wider mb-2">
                        <i class="fa-solid fa-chart-line"></i> Administrator SEO & Analytics
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-white tracking-tight">Analisis Tracking Klik Produk & Penjual</h1>
                    <p class="text-gray-300 text-sm mt-1">
                        Urutkan produk terpopuler berdasarkan <strong>Total Klik</strong>, <strong>Klik Keranjang</strong>, atau <strong>Klik WhatsApp</strong>. Produk dengan 0 klik disembunyikan otomatis.
                    </p>
                </div>
                <div class="shrink-0 flex flex-wrap items-center gap-2.5">
                    <?php
                    $export_url = wp_nonce_url(
                        add_query_arg(
                            array_merge(
                                $current_params,
                                array(
                                    'action'  => 'furnihub_export_tracking_csv',
                                    'sort_by' => $sort_by,
                                )
                            ),
                            admin_url('admin.php')
                        ),
                        'furnihub_export_tracking_csv_action'
                    );
                    ?>
                    <a href="<?php echo esc_url($export_url); ?>" class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2 shadow-sm border border-emerald-500/50" title="Simpan data ke file spreadsheet (.csv)">
                        <i class="fa-solid fa-file-excel text-sm"></i> Export Data CSV
                    </a>

                    <form method="post" onsubmit="return confirm('PERINGATAN: Pastikan Anda telah melakukan Export CSV terlebih dahulu jika ingin mengarsipkan data. Apakah Anda yakin ingin mengosongkan riwayat klik untuk menghemat kapasitas hosting?');">
                        <?php wp_nonce_field('furnihub_reset_tracking_action'); ?>
                        <input type="hidden" name="furnihub_reset_tracking" value="1">
                        <button type="submit" class="bg-red-500/20 hover:bg-red-600 text-red-200 hover:text-white border border-red-500/40 px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2">
                            <i class="fa-solid fa-trash-can"></i> Reset Database
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <?php if ( isset($_GET['reset']) ) : ?>
        <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl text-sm flex items-center gap-2">
            <i class="fa-solid fa-check-circle"></i> Data riwayat klik produk dan penjual berhasil direset.
        </div>
        <?php endif; ?>

        <?php
        $sheets_token = furnihub_get_sheets_sync_token();
        $sheets_feed_url = add_query_arg( array(
            'furnihub_feed_tracking' => '1',
            'token'                  => $sheets_token,
        ), home_url('/') );
        ?>

        <!-- Banner Panduan Koneksi Google Sheets (Otomatis & Realtime) -->
        <div class="mb-8 bg-gradient-to-r from-emerald-950 via-gray-900 to-gray-900 border border-emerald-500/30 rounded-2xl p-6 text-white shadow-sm relative overflow-hidden">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 relative z-10">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 rounded-full text-xs font-bold mb-2">
                        <i class="fa-solid fa-table text-xs"></i> Google Sheets Live Sync (Model 1 Data Log + Dashboard)
                    </div>
                    <h3 class="text-xl font-bold text-white">Hubungkan Data Tracking Otomatis ke Google Sheets</h3>
                    <p class="text-gray-300 text-xs mt-1 leading-relaxed">
                        Data tracking harian akan ditarik otomatis oleh Google Sheets tanpa membuat spreadsheet berat. Anda cukup menaruh rumus <strong>=IMPORTDATA()</strong> di tab <code>DATA_LOG</code>.
                    </p>
                </div>
                
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                    <button type="button" onclick="document.getElementById('furnihub_sheets_modal').classList.remove('hidden');" class="bg-emerald-500 hover:bg-emerald-400 text-gray-950 font-bold px-4 py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-2 shadow-sm">
                        <i class="fa-solid fa-book-open"></i> Buka Panduan & Rumus
                    </button>
                    <button type="button" onclick="copySheetsUrl('<?php echo esc_js($sheets_feed_url); ?>');" class="bg-white/10 hover:bg-white/20 text-white font-semibold px-4 py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-2 border border-white/20">
                        <i class="fa-solid fa-copy"></i> Salin URL Feed
                    </button>
                </div>
            </div>
            
            <!-- Quick Formula Bar -->
            <div class="mt-4 pt-4 border-t border-white/10 flex flex-col sm:flex-row sm:items-center gap-3 text-xs">
                <span class="text-gray-400 whitespace-nowrap"><i class="fa-solid fa-code text-emerald-400 mr-1"></i> Rumus di Cell A1:</span>
                <div class="bg-black/40 px-3 py-2 rounded-lg font-mono text-emerald-300 flex-1 truncate select-all border border-white/10">
                    =IMPORTDATA("<?php echo esc_html($sheets_feed_url); ?>")
                </div>
            </div>
        </div>

        <!-- Modal Popup Panduan Lengkap Google Sheets -->
        <div id="furnihub_sheets_modal" class="fixed inset-0 bg-black/70 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl relative max-h-[90vh] overflow-y-auto">
                <button type="button" onclick="document.getElementById('furnihub_sheets_modal').classList.add('hidden');" class="absolute top-5 right-5 text-gray-400 hover:text-gray-700 text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>

                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl">
                        <i class="fa-solid fa-file-excel"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Panduan Setup Google Spreadsheet</h3>
                        <p class="text-xs text-gray-500">Model 1 Tab Data Log + 1 Tab Dashboard Dropdown</p>
                    </div>
                </div>

                <div class="space-y-4 text-xs text-gray-600 leading-relaxed">
                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-200">
                        <h4 class="font-bold text-gray-900 text-sm mb-1">Langkah 1: Tab Data Log (Otomatis)</h4>
                        <p class="mb-2">Buka Google Sheets baru, beri nama tab pertama <strong>DATA_LOG</strong>. Klik cell <strong>A1</strong> lalu masukkan rumus berikut:</p>
                        <div class="bg-gray-900 text-emerald-400 p-2.5 rounded-lg font-mono text-[11px] select-all break-all">
                            =IMPORTDATA("<?php echo esc_html($sheets_feed_url); ?>")
                        </div>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-200">
                        <h4 class="font-bold text-gray-900 text-sm mb-1">Langkah 2: Tab Dashboard (Pilih Tanggal)</h4>
                        <p class="mb-2">Buat sheet kedua, beri nama <strong>DASHBOARD</strong>.</p>
                        <ul class="list-disc list-inside space-y-1">
                            <li>Di cell <strong>A1</strong> ketik: <code>PILIH TANGGAL:</code></li>
                            <li>Di cell <strong>B1</strong> masukkan tanggal yang ingin Anda pantau (contoh: <code><?php echo date('d/m/Y'); ?></code>).</li>
                            <li>Di cell <strong>A3</strong> masukkan rumus otomatis ini:</li>
                        </ul>
                        <div class="bg-gray-900 text-emerald-400 p-2.5 rounded-lg font-mono text-[11px] mt-2 select-all break-all">
                            =IFERROR(FILTER(DATA_LOG!A2:J; DATA_LOG!A2:A = B1); "Tidak ada aktivitas klik pada tanggal ini")
                        </div>
                    </div>

                    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-3.5 rounded-xl flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5 text-sm"></i>
                        <div>
                            <strong>Keuntungan Model Ini:</strong>
                            <p class="mt-0.5 text-[11px]">Seluruh data riwayat tanggal tersimpan rapi dalam 1 sheet tanpa membuat spreadsheet penuh dengan ratusan tab. Anda bisa memilih tanggal kapan pun di cell B1 dan data otomatis muncul.</p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="button" onclick="document.getElementById('furnihub_sheets_modal').classList.add('hidden');" class="bg-gray-900 hover:bg-gray-800 text-white font-bold px-5 py-2.5 rounded-xl text-xs transition">
                        Tutup Panduan
                    </button>
                </div>
            </div>
        </div>

        <script>
            function copySheetsUrl(url) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(url).then(function() {
                        alert('URL Feed Google Sheets berhasil disalin ke clipboard!');
                    });
                } else {
                    prompt('Salin URL Feed Google Sheets berikut:', url);
                }
            }
        </script>

        <!-- Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Total Semua Klik</p>
                    <h3 class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_clicks_all, 0, ',', '.'); ?></h3>
                    <p class="text-xs text-gray-400 mt-1"><?php echo esc_html($range_label); ?></p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-gray-100 text-gray-700 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-arrow-pointer"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Klik Produk</p>
                    <h3 class="text-3xl font-extrabold text-purple-600 mt-1"><?php echo number_format($total_view_all, 0, ',', '.'); ?></h3>
                    <p class="text-xs text-gray-400 mt-1">Kunjungan / klik detail</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-eye"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Klik Keranjang</p>
                    <h3 class="text-3xl font-extrabold text-blue-600 mt-1"><?php echo number_format($total_cart_all, 0, ',', '.'); ?></h3>
                    <p class="text-xs text-gray-400 mt-1">Tombol "Masukkan Keranjang"</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-cart-plus"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Klik WhatsApp</p>
                    <h3 class="text-3xl font-extrabold text-green-600 mt-1"><?php echo number_format($total_wa_all, 0, ',', '.'); ?></h3>
                    <p class="text-xs text-gray-400 mt-1">Tombol "Chat Penjual"</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-green-50 text-green-600 flex items-center justify-center text-2xl">
                    <i class="fa-brands fa-whatsapp"></i>
                </div>
            </div>
        </div>

        <!-- Filter & Search Toolbar Lengkap -->
        <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm mb-6">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-primary-50 text-primary-600 flex items-center justify-center text-sm font-bold">
                        <i class="fa-solid fa-sliders"></i>
                    </span>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900">Filter & Pengurutan Tracking</h4>
                        <p class="text-xs text-gray-500">Sesuaikan toko penjual, metrik urutan klik terbanyak, dan rentang/tanggal yang diinginkan.</p>
                    </div>
                </div>
                <div class="text-xs text-gray-500 bg-gray-50 px-3 py-1.5 rounded-lg border border-gray-200/60 hidden sm:block">
                    Ditemukan: <strong class="text-gray-900"><?php echo count($products_data); ?> produk</strong> (Klik &gt; 0)
                </div>
            </div>

            <form method="get" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <input type="hidden" name="page" value="furnihub-product-tracking">

                <!-- 1. Filter Toko Penjual -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-store mr-1 text-primary-500"></i> Toko Penjual
                    </label>
                    <select name="seller_id" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white text-gray-700 focus:ring-primary-500 focus:border-primary-500">
                        <option value="0">-- Semua Toko (Global) --</option>
                        <?php foreach ( $sellers as $sel ) : 
                            $s_name = get_user_meta($sel->ID, 'store_name', true) ?: $sel->display_name;
                        ?>
                            <option value="<?php echo $sel->ID; ?>" <?php selected( $filter_seller, $sel->ID ); ?>>
                                <?php echo esc_html($s_name); ?> (<?php echo esc_html($sel->user_login); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 2. Urutan Klik Terbanyak (Sort By) -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-arrow-down-wide-short mr-1 text-primary-500"></i> Urutkan Klik Terbanyak
                    </label>
                    <select name="sort_by" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white text-gray-700 focus:ring-primary-500 focus:border-primary-500">
                        <option value="total" <?php selected( $sort_by, 'total' ); ?>>🔥 Total Klik Terbanyak</option>
                        <option value="cart" <?php selected( $sort_by, 'cart' ); ?>>🛒 Klik Keranjang Terbanyak</option>
                        <option value="wa" <?php selected( $sort_by, 'wa' ); ?>>💬 Klik WhatsApp Terbanyak</option>
                        <option value="view" <?php selected( $sort_by, 'view' ); ?>>👁️ Klik Produk Terbanyak</option>
                    </select>
                </div>

                <!-- 3. Periode Waktu -->
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-calendar-days mr-1 text-primary-500"></i> Periode Waktu
                    </label>
                    <select name="date_range" id="furnihub_filter_date_range" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white text-gray-700 focus:ring-primary-500 focus:border-primary-500">
                        <option value="all" <?php selected( $date_range, 'all' ); ?>>Semua Waktu (Lifetime)</option>
                        <option value="today" <?php selected( $date_range, 'today' ); ?>>Hari Ini</option>
                        <option value="yesterday" <?php selected( $date_range, 'yesterday' ); ?>>Kemarin</option>
                        <option value="7days" <?php selected( $date_range, '7days' ); ?>>7 Hari Terakhir</option>
                        <option value="month" <?php selected( $date_range, 'month' ); ?>>Bulan Ini</option>
                        <option value="custom" <?php selected( $date_range, 'custom' ); ?>>📅 Pilih Tanggal Tertentu</option>
                    </select>
                </div>

                <!-- 4. Input Tanggal Spesifik (Date Picker) -->
                <div id="furnihub_custom_date_box" class="<?php echo ($date_range === 'custom') ? '' : 'hidden'; ?>">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        <i class="fa-solid fa-calendar-day mr-1 text-primary-500"></i> Tanggal Spesifik
                    </label>
                    <input type="date" name="custom_date" value="<?php echo esc_attr($custom_date); ?>" max="<?php echo date('Y-m-d'); ?>" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white text-gray-700 focus:ring-primary-500 focus:border-primary-500">
                </div>

                <!-- Tombol Action Filter -->
                <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-between gap-3 pt-2">
                    <div class="flex items-center gap-2">
                        <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm transition flex items-center gap-2 shadow-sm">
                            <i class="fa-solid fa-filter"></i> Terapkan Filter
                        </button>
                        <a href="<?php echo esc_url($export_url); ?>" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-1.5 shadow-xs" title="Unduh data hasil filter ke file CSV">
                            <i class="fa-solid fa-file-arrow-down text-emerald-600"></i> Unduh CSV
                        </a>
                        <?php if ( $filter_seller > 0 || $sort_by !== 'total' || $date_range !== 'all' || !empty($custom_date) ) : ?>
                        <a href="<?php echo admin_url('admin.php?page=furnihub-product-tracking'); ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-1.5">
                            <i class="fa-solid fa-rotate-left"></i> Reset Filter
                        </a>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center gap-2 text-xs text-gray-500">
                        <span class="inline-flex items-center gap-1 bg-amber-50 text-amber-800 border border-amber-200 px-3 py-1.5 rounded-lg">
                            <i class="fa-solid fa-eye-slash text-amber-600"></i> Produk dengan 0 klik otomatis disembunyikan
                        </span>
                    </div>
                </div>
            </form>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const rangeSelect = document.getElementById('furnihub_filter_date_range');
                const customBox = document.getElementById('furnihub_custom_date_box');
                if (rangeSelect && customBox) {
                    rangeSelect.addEventListener('change', function() {
                        if (this.value === 'custom') {
                            customBox.classList.remove('hidden');
                        } else {
                            customBox.classList.add('hidden');
                        }
                    });
                }
            });
        </script>

        <!-- Tabel Produk Terbanyak Diklik -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-gray-50/50">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-ranking-star text-yellow-500 text-lg"></i>
                    <div>
                        <h3 class="font-bold text-gray-900 text-base">Peringkat Produk Terpopuler Berdasarkan Klik</h3>
                        <p class="text-xs text-gray-500">
                            Periode: <strong class="text-primary-700"><?php echo esc_html($range_label); ?></strong> · 
                            Urutan: <strong class="text-gray-900">
                                <?php 
                                    if ($sort_by === 'cart') echo 'Klik Keranjang Terbanyak';
                                    elseif ($sort_by === 'wa') echo 'Klik WhatsApp Terbanyak';
                                    elseif ($sort_by === 'view') echo 'Klik Produk Terbanyak';
                                    else echo 'Total Klik Terbanyak';
                                ?>
                            </strong>
                        </p>
                    </div>
                </div>
                <span class="text-xs text-gray-500 bg-white px-3 py-1 rounded-lg border border-gray-200">
                    Menampilkan <strong><?php echo count($products_data); ?></strong> produk aktif
                </span>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-gray-700 uppercase text-xs font-semibold border-b border-gray-200">
                        <tr>
                            <th scope="col" class="px-4 py-4 w-14 text-center">Rank</th>
                            <th scope="col" class="px-5 py-4 min-w-[280px]">Produk</th>
                            <th scope="col" class="px-4 py-4 min-w-[160px]">Toko Penjual</th>
                            <th scope="col" class="px-4 py-4 min-w-[120px]">Kota</th>
                            
                            <!-- Kolom Klik Produk (Bisa diklik untuk sorting) -->
                            <th scope="col" class="px-4 py-4 text-center <?php echo ($sort_by === 'view') ? 'bg-purple-100/60 text-purple-900 font-extrabold' : ''; ?>">
                                <a href="<?php echo esc_url( add_query_arg( array_merge($current_params, array('sort_by' => 'view')), admin_url('admin.php') ) ); ?>" class="hover:text-primary-600 inline-flex items-center gap-1" title="Klik untuk mengurutkan">
                                    Klik Produk <?php if ($sort_by === 'view') echo '↓'; ?>
                                </a>
                            </th>

                            <!-- Kolom Klik Keranjang (Bisa diklik untuk sorting) -->
                            <th scope="col" class="px-4 py-4 text-center <?php echo ($sort_by === 'cart') ? 'bg-blue-100/60 text-blue-900 font-extrabold' : ''; ?>">
                                <a href="<?php echo esc_url( add_query_arg( array_merge($current_params, array('sort_by' => 'cart')), admin_url('admin.php') ) ); ?>" class="hover:text-primary-600 inline-flex items-center gap-1" title="Klik untuk mengurutkan">
                                    Klik Keranjang <?php if ($sort_by === 'cart') echo '↓'; ?>
                                </a>
                            </th>

                            <!-- Kolom Klik WhatsApp (Bisa diklik untuk sorting) -->
                            <th scope="col" class="px-4 py-4 text-center <?php echo ($sort_by === 'wa') ? 'bg-emerald-100/60 text-emerald-900 font-extrabold' : ''; ?>">
                                <a href="<?php echo esc_url( add_query_arg( array_merge($current_params, array('sort_by' => 'wa')), admin_url('admin.php') ) ); ?>" class="hover:text-primary-600 inline-flex items-center gap-1" title="Klik untuk mengurutkan">
                                    Klik WhatsApp <?php if ($sort_by === 'wa') echo '↓'; ?>
                                </a>
                            </th>

                            <!-- Kolom Total Klik (Bisa diklik untuk sorting) -->
                            <th scope="col" class="px-4 py-4 text-center <?php echo ($sort_by === 'total') ? 'bg-primary-100/60 text-primary-900 font-extrabold' : ''; ?>">
                                <a href="<?php echo esc_url( add_query_arg( array_merge($current_params, array('sort_by' => 'total')), admin_url('admin.php') ) ); ?>" class="hover:text-primary-600 inline-flex items-center gap-1" title="Klik untuk mengurutkan">
                                    Total Klik <?php if ($sort_by === 'total') echo '↓'; ?>
                                </a>
                            </th>

                            <th scope="col" class="px-4 py-4 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        <?php if ( empty($products_data) ) : ?>
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                <i class="fa-regular fa-chart-bar text-4xl text-gray-300 mb-3 block"></i>
                                <span class="font-semibold text-gray-700 block">Tidak ada produk dengan interaksi klik</span>
                                <span class="text-xs text-gray-400 mt-1 block">
                                    Produk dengan 0 klik tidak ditampilkan sesuai pengaturan filter. Ubah tanggal atau lakukan klik pengujian pada halaman produk.
                                </span>
                            </td>
                        </tr>
                        <?php else : 
                            $rank = 1;
                            foreach ( $products_data as $item ) :
                                $pid         = $item['id'];
                                $view_clicks = $item['view'];
                                $cart_clicks = $item['cart'];
                                $wa_clicks   = $item['wa'];
                                $total_c     = $item['total'];
                                $store_name  = $item['store_name'];
                                $store_city  = $item['store_city'];
                                $thumbnail   = $item['thumbnail'];
                                $author_id   = $item['author_id'];
                        ?>
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <?php if ( $rank == 1 ) : ?>
                                    <span class="w-8 h-8 rounded-full bg-yellow-100 text-yellow-700 font-bold inline-flex items-center justify-center text-xs shadow-sm">🥇 1</span>
                                <?php elseif ( $rank == 2 ) : ?>
                                    <span class="w-8 h-8 rounded-full bg-gray-200 text-gray-700 font-bold inline-flex items-center justify-center text-xs shadow-sm">🥈 2</span>
                                <?php elseif ( $rank == 3 ) : ?>
                                    <span class="w-8 h-8 rounded-full bg-orange-100 text-orange-700 font-bold inline-flex items-center justify-center text-xs shadow-sm">🥉 3</span>
                                <?php else : ?>
                                    <span class="text-gray-400 font-bold text-xs"><?php echo $rank; ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 rounded-xl bg-gray-100 overflow-hidden shrink-0 border border-gray-200 flex items-center justify-center">
                                        <?php if ( $thumbnail ) : ?>
                                            <img src="<?php echo esc_url($thumbnail); ?>" class="w-full h-full object-cover">
                                        <?php else : ?>
                                            <i class="fa-solid fa-couch text-gray-300"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <a href="<?php echo esc_url($item['url']); ?>" target="_blank" class="font-bold text-gray-900 hover:text-primary-600 block leading-snug" title="<?php echo esc_attr($item['title']); ?>">
                                            <?php echo esc_html($item['title']); ?>
                                        </a>
                                        <span class="text-xs text-gray-400">ID: #<?php echo $pid; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <a href="<?php echo esc_url( add_query_arg( array_merge($current_params, array('seller_id' => $author_id)), admin_url('admin.php') ) ); ?>" class="font-semibold text-gray-800 hover:text-primary-600 block">
                                    <?php echo esc_html($store_name); ?>
                                </a>
                            </td>
                            <td class="px-4 py-4 text-xs font-medium text-gray-500 whitespace-nowrap">
                                <i class="fa-solid fa-location-dot text-gray-400 mr-1"></i><?php echo esc_html($store_city); ?>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap <?php echo ($sort_by === 'view') ? 'bg-purple-50/60' : ''; ?>">
                                <span class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200/60">
                                    <i class="fa-regular fa-eye mr-1.5 text-xs"></i><?php echo number_format($view_clicks, 0, ',', '.'); ?>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap <?php echo ($sort_by === 'cart') ? 'bg-blue-50/60' : ''; ?>">
                                <span class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200/60">
                                    <i class="fa-solid fa-cart-shopping mr-1.5 text-xs"></i><?php echo number_format($cart_clicks, 0, ',', '.'); ?>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap <?php echo ($sort_by === 'wa') ? 'bg-emerald-50/60' : ''; ?>">
                                <span class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-bold bg-green-50 text-green-700 border border-green-200/60">
                                    <i class="fa-brands fa-whatsapp mr-1.5 text-sm"></i><?php echo number_format($wa_clicks, 0, ',', '.'); ?>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap <?php echo ($sort_by === 'total') ? 'bg-primary-50/60' : ''; ?>">
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-md text-sm font-extrabold bg-primary-100 text-primary-800">
                                    🔥 <?php echo number_format($total_c, 0, ',', '.'); ?>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <a href="<?php echo esc_url($item['url']); ?>" target="_blank" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-external-link text-[11px]"></i> Lihat
                                </a>
                            </td>
                        </tr>
                        <?php 
                            $rank++;
                            endforeach; 
                        endif; 
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
}


/**
* Note: This file may contain artifacts of previous malicious infection.
* However, the dangerous code has been removed, and the file is now safe to use.
*/


/**
 * Mengambil jumlah produk yang dipublikasikan secara riil untuk setiap kategori (product_cat)
 * Mengatasi permasalahan database WooCommerce di mana term_taxonomy.count bernilai 0
 */
function furnihub_get_product_category_counts() {
    static $cat_counts = null;
    if ( $cat_counts !== null ) {
        return $cat_counts;
    }

    global $wpdb;
    $cat_counts = array();

    $results = $wpdb->get_results("
        SELECT tt.term_id, COUNT(DISTINCT p.ID) as total_products
        FROM {$wpdb->term_taxonomy} tt
        INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
        INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
        WHERE tt.taxonomy = 'product_cat'
          AND p.post_type = 'product'
          AND p.post_status = 'publish'
        GROUP BY tt.term_id
    ");

    if ( $results ) {
        foreach ( $results as $row ) {
            $cat_counts[(int)$row->term_id] = (int)$row->total_products;
        }
    }

    return $cat_counts;
}

/**
 * Hitung jumlah produk untuk suatu kategori spesifik termasuk sub-kategori turunannya
 */
function furnihub_get_category_product_count( $term_id ) {
    $all_counts = furnihub_get_product_category_counts();
    $direct_count = isset($all_counts[$term_id]) ? $all_counts[$term_id] : 0;

    $children = get_term_children( $term_id, 'product_cat' );
    if ( ! empty($children) && ! is_wp_error($children) ) {
        global $wpdb;
        $term_ids = array_merge( array($term_id), $children );
        $term_ids_in = implode( ',', array_map('intval', $term_ids) );
        $total = (int) $wpdb->get_var("
            SELECT COUNT(DISTINCT p.ID)
            FROM {$wpdb->term_taxonomy} tt
            INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
            INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
            WHERE tt.taxonomy = 'product_cat'
              AND tt.term_id IN ($term_ids_in)
              AND p.post_type = 'product'
              AND p.post_status = 'publish'
        ");
        return $total;
    }

    return $direct_count;
}

/**
 * Mengambil nama kota toko seller berdasarkan seller_id atau post_id
 * Prioritas: store_city -> store_province -> Default sentra mebel 'Jepara'
 */
function furnihub_get_seller_city( $seller_id = null, $product_id = null ) {
    if ( ! $seller_id && $product_id ) {
        $seller_id = (int) get_post_field( 'post_author', $product_id );
    } elseif ( ! $seller_id ) {
        $seller_id = (int) get_the_author_meta('ID');
        if ( ! $seller_id && function_exists('get_the_ID') ) {
            $seller_id = (int) get_post_field( 'post_author', get_the_ID() );
        }
    }

    if ( $seller_id ) {
        $city = get_user_meta( $seller_id, 'store_city', true );
        if ( ! empty( $city ) && trim( $city ) !== '' && strtolower( trim( $city ) ) !== 'indonesia' ) {
            return trim( $city );
        }
        $prov = get_user_meta( $seller_id, 'store_province', true );
        if ( ! empty( $prov ) && trim( $prov ) !== '' && strtolower( trim( $prov ) ) !== 'indonesia' ) {
            return trim( $prov );
        }
    }

    // Default sentra industri mebel Indonesia
    return 'Jepara';
}

/**
 * Handle URL /blog secara otomatis agar tidak 404
 * Memuat template home.php (Inspirasi Ruangan / Daftar Artikel)
 */
add_action('init', 'furnihub_register_blog_rewrite');
function furnihub_register_blog_rewrite() {
    add_rewrite_rule('^blog/?$', 'index.php?furnihub_is_blog=1', 'top');
    add_rewrite_rule('^blog/page/([0-9]+)/?$', 'index.php?furnihub_is_blog=1&paged=$matches[1]', 'top');
}

add_filter('query_vars', 'furnihub_register_blog_query_vars');
function furnihub_register_blog_query_vars($vars) {
    $vars[] = 'furnihub_is_blog';
    return $vars;
}

add_action('template_include', 'furnihub_blog_template_redirect');
function furnihub_blog_template_redirect($template) {
    if (intval(get_query_var('furnihub_is_blog')) === 1) {
        $blog_template = get_template_directory() . '/home.php';
        if (file_exists($blog_template)) {
            return $blog_template;
        }
    }
    return $template;
}

// Auto-flush rewrite rules sekali jika versi aturan tema diperbarui
add_action('init', function() {
    $current_version = '1.0.4';
    if (get_option('furnihub_rewrite_version') !== $current_version) {
        flush_rewrite_rules(false);
        update_option('furnihub_rewrite_version', $current_version);
    }

    // Pastikan screenshot theme FurniHub tersedia untuk tampilan wp-admin/themes.php
    $theme_dir = get_template_directory();
    $dst_jpg   = $theme_dir . '/screenshot.jpg';
    $dst_png   = $theme_dir . '/screenshot.png';
    if ( ! file_exists($dst_jpg) || ! file_exists($dst_png) ) {
        $src_img = 'C:/Users/My Computer/.gemini/antigravity-ide/brain/d6733e7f-0772-4f88-8228-4b2a6bb6fb30/theme_screenshot_1791818701563.jpg';
        if ( file_exists($src_img) ) {
            if ( ! file_exists($dst_jpg) ) @copy($src_img, $dst_jpg);
            if ( ! file_exists($dst_png) ) @copy($src_img, $dst_png);
        }
    }
}, 99);

/* =========================================================================
 * E. FURNIHUB SEO ON-PAGE INTERNAL LINKING BOOSTER (HUB & SPOKE SILO)
 * -------------------------------------------------------------------------
 * Mengoptimalkan SEO On-Page artikel blog untuk mendongkrak peringkat SERP:
 * 1. Landing Page Kategori Produk WooCommerce (Commercial Target)
 * 2. Homepage FurniHub (Brand & Domain Authority Target)
 * 
 * Aturan Silo Anti-Spam:
 * - Rule of 3: Maksimal 1 Kategori Utama + 2 Kategori Pendukung per artikel.
 * - Longest Match First: Menghindari pemotongan frasa kata kunci panjang.
 * - First Occurrence Only: Hanya me-link kemunculan pertama kata kunci (1 link per target).
 * - Safe HTML Tokenization: Tidak pernah merusak heading (h1-h6), link yang sudah ada (a),
 *   tag gambar (img/alt), carousel produk, code, dsb.
 * - Contextual Category CTA Box: Banner kartu estetik di akhir artikel mengarahkan ke Kategori.
 * - Post Meta Box: Admin dapat override manual kategori prioritas di editor postingan.
 * ========================================================================= */

/**
 * 1. Ambil & Cache Semua Kategori Produk WooCommerce
 */
function furnihub_get_all_product_categories_cache() {
    static $cats_cache = null;
    if ( $cats_cache !== null ) {
        return $cats_cache;
    }

    if ( ! taxonomy_exists( 'product_cat' ) ) {
        $cats_cache = array();
        return $cats_cache;
    }

    $terms = get_terms( array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
    ) );

    if ( empty( $terms ) || is_wp_error( $terms ) ) {
        $cats_cache = array();
        return $cats_cache;
    }

    $cleaned = array();
    foreach ( $terms as $term ) {
        // Abaikan kategori default "Uncategorized"
        if ( in_array( strtolower( $term->slug ), array( 'uncategorized', 'tanpa-kategori', 'umum' ) ) ) {
            continue;
        }

        $link = get_term_link( $term );
        if ( is_wp_error( $link ) ) continue;

        $name = trim( $term->name );
        $cleaned[$term->term_id] = array(
            'id'    => (int) $term->term_id,
            'name'  => $name,
            'slug'  => $term->slug,
            'count' => (int) $term->count,
            'link'  => $link,
        );
    }

    $cats_cache = $cleaned;
    return $cats_cache;
}

/**
 * 2. Deteksi Kategori Produk yang Relevan untuk Sebuah Artikel
 * Menentukan: 1 Kategori Utama + Maksimal 2 Kategori Pendukung
 */
function furnihub_detect_post_seo_categories( $post_id ) {
    $enabled = get_post_meta( $post_id, '_furnihub_seo_enable_links', true );
    // Default aktif jika belum pernah di-set
    if ( $enabled === 'no' || $enabled === '0' ) {
        return array( 'enabled' => false );
    }

    $all_cats = furnihub_get_all_product_categories_cache();
    if ( empty( $all_cats ) ) {
        return array( 'enabled' => false );
    }

    $manual_cat_id = (int) get_post_meta( $post_id, '_furnihub_seo_primary_cat', true );
    $custom_kws_raw = get_post_meta( $post_id, '_furnihub_seo_custom_keywords', true );
    $custom_kws     = array();
    if ( ! empty( $custom_kws_raw ) ) {
        $custom_kws = array_filter( array_map( 'trim', explode( ',', $custom_kws_raw ) ) );
    }

    $primary_cat = null;
    $secondary_cats = array();

    // Jika admin menentukan kategori secara manual di metabox
    if ( $manual_cat_id > 0 && isset( $all_cats[$manual_cat_id] ) ) {
        $primary_cat = $all_cats[$manual_cat_id];
    }

    // Ambil judul dan konten artikel untuk scoring relevansi
    $post_title = get_the_title( $post_id );
    $post_obj   = get_post( $post_id );
    $post_body  = $post_obj ? $post_obj->post_content : '';

    $title_lower = strtolower( $post_title );
    $body_lower  = strtolower( wp_strip_all_tags( $post_body ) );

    // Scoring setiap kategori terhadap artikel
    $scored_cats = array();
    foreach ( $all_cats as $cat_id => $cat_data ) {
        // Jika sudah dipilih sebagai primary manual, lewati scoring
        if ( $primary_cat && $cat_id === $primary_cat['id'] ) {
            continue;
        }

        $cname = strtolower( $cat_data['name'] );
        $cslug = strtolower( str_replace( '-', ' ', $cat_data['slug'] ) );
        $score = 0;

        // 1. Kecocokan di Judul Artikel (Sinyal terkuat)
        if ( strpos( $title_lower, $cname ) !== false ) {
            $score += 20;
        } elseif ( strpos( $title_lower, $cslug ) !== false ) {
            $score += 15;
        }

        // Pecah kata nama kategori (misal: "kursi kantor" -> "kursi", "kantor")
        $words = array_filter( explode( ' ', $cname ) );
        foreach ( $words as $w ) {
            if ( strlen( $w ) >= 3 ) {
                if ( strpos( $title_lower, $w ) !== false ) {
                    $score += 5;
                }
            }
        }

        // 2. Kecocokan di Isi Konten Artikel
        $count_in_body = substr_count( $body_lower, $cname );
        if ( $count_in_body > 0 ) {
            $score += min( 10, $count_in_body * 2 );
        }

        if ( $score > 0 ) {
            $scored_cats[$cat_id] = $score;
        }
    }

    // Urutkan kategori berdasarkan skor tertinggi
    arsort( $scored_cats );

    // Jika primary belum ada (belum diset manual), ambil ranking #1
    if ( ! $primary_cat ) {
        if ( ! empty( $scored_cats ) ) {
            $top_id = key( $scored_cats );
            $primary_cat = $all_cats[$top_id];
            unset( $scored_cats[$top_id] );
        } else {
            // Fallback: periksa topik yang dideteksi oleh furnihub_get_article_topic_products
            if ( function_exists( 'furnihub_get_article_topic_products' ) ) {
                $topic_data = furnihub_get_article_topic_products( $post_id );
                if ( ! empty( $topic_data['topic'] ) ) {
                    $topic_clean = strtolower( $topic_data['topic'] );
                    foreach ( $all_cats as $cat_id => $cat_data ) {
                        if ( stripos( $cat_data['name'], $topic_clean ) !== false || stripos( $topic_clean, $cat_data['name'] ) !== false ) {
                            $primary_cat = $cat_data;
                            unset( $scored_cats[$cat_id] );
                            break;
                        }
                    }
                }
            }
        }
    }

    // Ambil maksimal 2 kategori pendukung yang juga relevan
    if ( ! empty( $scored_cats ) ) {
        $secondary_ids = array_slice( array_keys( $scored_cats ), 0, 2 );
        foreach ( $secondary_ids as $sid ) {
            $secondary_cats[] = $all_cats[$sid];
        }
    }

    return array(
        'enabled'        => true,
        'primary'        => $primary_cat,
        'secondary'      => $secondary_cats,
        'custom_keywords'=> $custom_kws,
    );
}

/**
 * 3. Safe HTML Internal Linking Injector
 * Menyuntikkan link dofollow alami ke Kategori Produk dan Homepage
 * Tanpa merusak struktur heading, tag link yang sudah ada, gambar, dsb.
 */
function furnihub_inject_seo_internal_links( $content ) {
    // Jangan jalankan di wp-admin, feed, REST API, atau bukan single post
    if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return $content;
    }

    if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    $post_id = get_the_ID();
    $seo_data = furnihub_detect_post_seo_categories( $post_id );

    if ( empty( $seo_data['enabled'] ) ) {
        return $content;
    }

    $primary_cat    = ! empty( $seo_data['primary'] ) ? $seo_data['primary'] : null;
    $secondary_cats = ! empty( $seo_data['secondary'] ) ? $seo_data['secondary'] : array();
    $custom_kws     = ! empty( $seo_data['custom_keywords'] ) ? $seo_data['custom_keywords'] : array();

    // Siapkan daftar target link dan kata kuncinya
    $targets = array();

    // Ambil nama brand toko dari pengaturan furnihub
    $brand_name = get_option( 'furnihub_footer_logo_text', '' );
    if ( empty( $brand_name ) ) {
        $brand_name = get_bloginfo( 'name' );
    }
    if ( empty( $brand_name ) ) {
        $brand_name = 'FurniHub';
    }

    // 1. Target Homepage (1 link brand / toko mebel untuk domain authority)
    $home_url   = home_url( '/' );
    $home_title = esc_attr( $brand_name ) . ' - Toko Mebel & Furnitur Terpercaya';
    $targets[]  = array(
        'url'      => $home_url,
        'title'    => $home_title,
        'keywords' => array( $brand_name, 'furnitur jepara', 'furnitur minimalis', 'koleksi mebel' ),
        'type'     => 'home',
    );

    // 2. Target Kategori Produk Utama (1 link dalam teks artikel)
    if ( $primary_cat ) {
        $cat_kws = array( $primary_cat['name'] );
        // Tambahkan slug dengan spasi jika berbeda
        $slug_phrase = trim( str_replace( '-', ' ', $primary_cat['slug'] ) );
        if ( ! empty( $slug_phrase ) && strcasecmp( $slug_phrase, $primary_cat['name'] ) !== 0 ) {
            $cat_kws[] = $slug_phrase;
        }
        // Tambahkan custom keyword dari metabox jika ada
        if ( ! empty( $custom_kws ) ) {
            $cat_kws = array_merge( $cat_kws, $custom_kws );
        }
        $cat_kws = array_unique( $cat_kws );

        $targets[] = array(
            'url'      => $primary_cat['link'],
            'title'    => 'Koleksi ' . esc_attr( $primary_cat['name'] ) . ' Berkualitas di ' . esc_attr( $brand_name ),
            'keywords' => $cat_kws,
            'type'     => 'category_primary',
        );
    }

    // 3. Target Kategori Pendukung (Maksimal 2 kategori, masing-masing 1 link)
    if ( ! empty( $secondary_cats ) ) {
        foreach ( $secondary_cats as $scat ) {
            $scat_kws = array( $scat['name'] );
            $sslug_phrase = trim( str_replace( '-', ' ', $scat['slug'] ) );
            if ( ! empty( $sslug_phrase ) && strcasecmp( $sslug_phrase, $scat['name'] ) !== 0 ) {
                $scat_kws[] = $sslug_phrase;
            }
            $targets[] = array(
                'url'      => $scat['link'],
                'title'    => 'Katalog ' . esc_attr( $scat['name'] ) . ' Pilihan di ' . esc_attr( $brand_name ),
                'keywords' => array_unique( $scat_kws ),
                'type'     => 'category_secondary',
            );
        }
    }

    if ( empty( $targets ) ) {
        return $content;
    }

    // Kumpulkan semua kata kunci pengganti dengan aturan "LONGEST MATCH FIRST"
    // Format: $all_replacements[] = array('kw' => ..., 'url' => ..., 'title' => ..., 'target_idx' => ...)
    $all_replacements = array();
    foreach ( $targets as $t_idx => $target ) {
        foreach ( $target['keywords'] as $kw ) {
            $kw_clean = trim( $kw );
            if ( strlen( $kw_clean ) >= 3 ) {
                $all_replacements[] = array(
                    'kw'         => $kw_clean,
                    'len'        => mb_strlen( $kw_clean ),
                    'url'        => $target['url'],
                    'title'      => $target['title'],
                    'target_idx' => $t_idx,
                );
            }
        }
    }

    // Sort kata kunci dari yang terpanjang ke terpendek
    usort( $all_replacements, function( $a, $b ) {
        if ( $a['len'] === $b['len'] ) return 0;
        return ( $a['len'] > $b['len'] ) ? -1 : 1;
    } );

    /* -------------------------------------------------------------------------
     * ALGORITMA TOKENISASI AMAN (SAFE HTML PROTECTION)
     * Melindungi teks di dalam elemen HTML sensitif:
     * 1. Blok <a>, <h1-h6>, <pre>, <code>, <script>, <style>, <button>, carousel, TOC
     * 2. Seluruh tag HTML <[^>]+> (atribut alt, title, src, href, class, dsb.)
     * ------------------------------------------------------------------------- */
    $protected_tokens = array();
    $token_counter = 0;

    // Helper untuk menyimpan token
    $token_stash = function( $match_text ) use ( &$protected_tokens, &$token_counter ) {
        $token = '___FURNIHUB_SAFE_' . (++$token_counter) . '___';
        $protected_tokens[$token] = $match_text;
        return $token;
    };

    // Langkah 1: Lindungi blok elemen yang isinya TIDAK boleh di-link
    $patterns_to_protect = array(
        '/<div[^>]*id=["\']table-of-contents["\'].*?<\/ul>\s*<\/div>\s*<\/div>/is',
        '/<a\b[^>]*>.*?<\/a>/is',
        '/<h[1-6]\b[^>]*>.*?<\/h[1-6]>/is',
        '/<script\b[^>]*>.*?<\/script>/is',
        '/<style\b[^>]*>.*?<\/style>/is',
        '/<pre\b[^>]*>.*?<\/pre>/is',
        '/<code\b[^>]*>.*?<\/code>/is',
        '/<button\b[^>]*>.*?<\/button>/is',
        '/<div class="[^"]*furnihub-in-article-carousel[^"]*"[^>]*>.*?<\/div>\s*<\/div>/is',
        '/<!--.*?-->/s',
    );

    $working_html = $content;
    foreach ( $patterns_to_protect as $pat ) {
        $working_html = preg_replace_callback( $pat, function( $matches ) use ( &$token_stash ) {
            return $token_stash( $matches[0] );
        }, $working_html );
    }

    // Langkah 2: Lindungi semua tag HTML tunggal <...> agar nama atribut tidak tertimpa
    $working_html = preg_replace_callback( '/<[^>]+>/s', function( $matches ) use ( &$token_stash ) {
        return $token_stash( $matches[0] );
    }, $working_html );

    // Langkah 3: Eksekusi Penggantian Kata Kunci (First Occurrence Only per Target)
    // Satu target (misal: Kategori Utama) hanya boleh di-link 1 KALI di seluruh artikel
    $target_linked = array();

    foreach ( $all_replacements as $rep ) {
        $t_idx = $rep['target_idx'];
        if ( isset( $target_linked[$t_idx] ) ) {
            // Target ini sudah di-link pada kata kunci sebelumnya, lewati
            continue;
        }

        $kw = $rep['kw'];
        // Unicode-aware word boundary pattern
        $regex = '/(?<!\p{L})(' . preg_quote( $kw, '/' ) . ')(?!\p{L})/iu';

        // Lakukan penggantian maksimal 1 kali kemunculan
        $matched = false;
        $working_html = preg_replace_callback( $regex, function( $m ) use ( $rep, &$matched, &$token_stash ) {
            if ( $matched ) {
                return $m[0]; // Hanya ganti yang pertama
            }
            $matched = true;
            $link_html = '<a href="' . esc_url( $rep['url'] ) . '" class="furnihub-seo-link" title="' . esc_attr( $rep['title'] ) . '">' . $m[0] . '</a>';
            // Segera lindungi link baru ini agar tidak tersentuh oleh kata kunci yang lebih pendek berikutnya!
            return $token_stash( $link_html );
        }, $working_html, 1 );

        if ( $matched ) {
            $target_linked[$t_idx] = true;
        }
    }

    // Langkah 4: Kembalikan semua token terlindungi secara berurutan (LIFO / bottom-up)
    // Urutkan key dari yang terakhir dibuat (terbesar) agar nested tokens terbuka dengan urutan yang benar
    $tokens_keys = array_keys( $protected_tokens );
    $tokens_vals = array_values( $protected_tokens );

    // Loop hingga semua token kembali (menangani nested tokens dengan aman)
    $max_loops = 10;
    while ( $max_loops > 0 && strpos( $working_html, '___FURNIHUB_SAFE_' ) !== false ) {
        // Ganti dari token urutan terbalik
        for ( $i = count( $tokens_keys ) - 1; $i >= 0; $i-- ) {
            $working_html = str_replace( $tokens_keys[$i], $tokens_vals[$i], $working_html );
        }
        $max_loops--;
    }

    // Jika masih ada token yang terselip karena edge-case, unpack recursive atau bersihkan
    if ( strpos( $working_html, '___FURNIHUB_SAFE_' ) !== false ) {
        foreach ( $protected_tokens as $tok => $val ) {
            $working_html = str_replace( $tok, $val, $working_html );
        }
        // Pembersihan darurat jika ada sisa token yang tak bertuan
        $working_html = preg_replace( '/___FURNIHUB_SAFE_\d+___/', '', $working_html );
    }

    return $working_html;
}
add_filter( 'the_content', 'furnihub_inject_seo_internal_links', 25 );

/**
 * 4. Render Contextual Category CTA Box di Akhir Artikel
 * Kartu estetik modern yang memberi sinyal SEO kuat ke Kategori Produk Utama
 */
function furnihub_render_seo_category_cta_box( $content ) {
    if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return $content;
    }

    if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    $post_id = get_the_ID();
    $seo_data = furnihub_detect_post_seo_categories( $post_id );

    if ( empty( $seo_data['enabled'] ) || empty( $seo_data['primary'] ) ) {
        return $content;
    }

    $primary_cat    = $seo_data['primary'];
    $secondary_cats = ! empty( $seo_data['secondary'] ) ? $seo_data['secondary'] : array();

    $cat_name = esc_html( $primary_cat['name'] );
    $cat_url  = esc_url( $primary_cat['link'] );

    // Ambil nama brand toko dari pengaturan furnihub
    $brand_name = get_option( 'furnihub_footer_logo_text', '' );
    if ( empty( $brand_name ) ) {
        $brand_name = get_bloginfo( 'name' );
    }
    if ( empty( $brand_name ) ) {
        $brand_name = 'FurniHub';
    }

    // Ambil icon kategori menggunakan helper terpadu tema
    $icon_data = function_exists( 'furnihub_get_category_icon_data' ) 
        ? furnihub_get_category_icon_data( $primary_cat['id'], 0 ) 
        : array( 'is_image' => false, 'icon' => 'fa-couch' );

    ob_start();
    ?>
    <!-- FurniHub SEO Contextual Category CTA Box (Silo Hub & Spoke) -->
    <div class="furnihub-category-cta-box not-prose my-8 sm:my-10 p-5 sm:p-7 rounded-2xl sm:rounded-3xl bg-gradient-to-br from-emerald-50/70 via-white to-primary-50/50 border border-emerald-100/80 shadow-xs relative overflow-hidden group">
        <!-- Dekorasi Background Aksen -->
        <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-primary-100/40 rounded-full blur-2xl pointer-events-none group-hover:scale-125 transition-transform duration-500"></div>
        <div class="absolute -left-8 -top-8 w-28 h-28 bg-emerald-100/30 rounded-full blur-xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-5 sm:gap-6">
            
            <!-- Sisi Kiri: Icon & Informasi Kategori -->
            <div class="flex items-start sm:items-center gap-4">
                <!-- Icon / Foto Kategori -->
                <div class="w-14 h-14 sm:w-16 sm:h-16 shrink-0 rounded-2xl bg-white border border-emerald-100 shadow-2xs flex items-center justify-center p-2.5 text-primary-600 group-hover:scale-105 transition-transform duration-300">
                    <?php if ( ! empty( $icon_data['is_image'] ) && ! empty( $icon_data['url'] ) ) : ?>
                        <img src="<?php echo esc_url( $icon_data['url'] ); ?>" alt="<?php echo esc_attr( $cat_name ); ?>" class="w-full h-full object-contain" />
                    <?php else : ?>
                        <i class="fa-solid <?php echo esc_attr( ! empty( $icon_data['icon'] ) ? $icon_data['icon'] : 'fa-couch' ); ?> text-2xl sm:text-3xl text-primary-600"></i>
                    <?php endif; ?>
                </div>

                <!-- Teks & Copywriting SEO -->
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wide uppercase bg-emerald-100/80 text-emerald-800 mb-1.5">
                        <i class="fa-solid fa-sparkles text-[9px] text-emerald-600"></i>
                        <span>Koleksi Pilihan <?php echo esc_html( $brand_name ); ?></span>
                    </div>
                    <h3 class="text-base sm:text-lg font-extrabold text-gray-900 tracking-tight leading-snug">
                        Tertarik Memiliki <?php echo $cat_name; ?> Berkualitas?
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-600 mt-1 max-w-xl leading-relaxed">
                        Jelajahi beragam katalog <strong><?php echo $cat_name; ?></strong> dari pengrajin mebel Jepara & Indonesia terpercaya dengan standar material terbaik dan jaminan kepuasan.
                    </p>

                    <!-- Kategori Terkait (Chips Silo) -->
                    <?php if ( ! empty( $secondary_cats ) ) : ?>
                        <div class="flex items-center flex-wrap gap-1.5 mt-2.5 pt-2 border-t border-emerald-100/60">
                            <span class="text-[11px] font-medium text-gray-500">Lihat juga:</span>
                            <?php foreach ( $secondary_cats as $scat ) : ?>
                                <a href="<?php echo esc_url( $scat['link'] ); ?>" class="inline-flex items-center text-[11px] font-semibold text-emerald-700 bg-white hover:bg-emerald-50 border border-emerald-200/70 hover:border-emerald-300 px-2 py-0.5 rounded-md transition shadow-3xs" title="Katalog <?php echo esc_attr( $scat['name'] ); ?>">
                                    <?php echo esc_html( $scat['name'] ); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sisi Kanan: Tombol CTA Menuju Landing Page Kategori -->
            <div class="shrink-0 flex items-center md:self-center">
                <a href="<?php echo $cat_url; ?>" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-primary-600 hover:bg-primary-700 active:scale-95 text-white text-xs sm:text-sm font-bold shadow-sm hover:shadow-md transition-all duration-200 text-center" title="Buka Katalog <?php echo esc_attr( $cat_name ); ?> di <?php echo esc_attr( $brand_name ); ?>">
                    <span>Eksplor Katalog <?php echo $cat_name; ?></span>
                    <i class="fa-solid fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                </a>
            </div>

        </div>
    </div>
    <?php
    $cta_box_html = ob_get_clean();

    return $content . $cta_box_html;
}
add_filter( 'the_content', 'furnihub_render_seo_category_cta_box', 35 );

/**
 * 5. METABOX DI EDITOR POST (WP-ADMIN)
 * Memungkinkan Admin Memilih Kategori Produk Prioritas Secara Manual
 */
function furnihub_register_seo_post_meta_box() {
    add_meta_box(
        'furnihub_seo_linking_meta',
        '🚀 FurniHub SEO Internal Linking (Kategori & Home Silo)',
        'furnihub_render_seo_post_meta_box',
        'post',
        'side',
        'default'
    );
}
add_action( 'add_meta_boxes', 'furnihub_register_seo_post_meta_box' );

function furnihub_render_seo_post_meta_box( $post ) {
    wp_nonce_field( 'furnihub_seo_meta_save', 'furnihub_seo_meta_nonce' );

    $enabled    = get_post_meta( $post->ID, '_furnihub_seo_enable_links', true );
    $primary_id = (int) get_post_meta( $post->ID, '_furnihub_seo_primary_cat', true );
    $custom_kws = get_post_meta( $post->ID, '_furnihub_seo_custom_keywords', true );

    // Default aktif
    $is_checked = ( $enabled !== 'no' && $enabled !== '0' );

    $all_cats = furnihub_get_all_product_categories_cache();
    ?>
    <div style="font-size: 13px; line-height: 1.5; color: #374151;">
        
        <p style="margin-bottom: 12px;">
            <label style="font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                <input type="checkbox" name="furnihub_seo_enable_links" value="1" <?php checked( $is_checked ); ?> />
                Aktifkan SEO Internal Link di artikel ini
            </label>
            <span style="font-size: 11px; color: #6b7280; display: block; margin-top: 3px;">
                Secara cerdas menyisipkan internal link alami ke Kategori Produk dan Home untuk mendongkrak SERP Google.
            </span>
        </p>

        <p style="margin-bottom: 12px;">
            <label for="furnihub_seo_primary_cat" style="font-weight: 600; display: block; margin-bottom: 4px;">
                Target Kategori Produk Utama:
            </label>
            <select name="furnihub_seo_primary_cat" id="furnihub_seo_primary_cat" style="width: 100%; max-width: 100%; border-radius: 6px; border: 1px solid #d1d5db; padding: 4px 8px;">
                <option value="0">-- Otomatis Deteksi Topik (Rekomendasi) --</option>
                <?php foreach ( $all_cats as $cid => $cdata ) : ?>
                    <option value="<?php echo esc_attr( $cid ); ?>" <?php selected( $primary_id, $cid ); ?>>
                        <?php echo esc_html( $cdata['name'] ); ?> (<?php echo (int) $cdata['count']; ?> produk)
                    </option>
                <?php endforeach; ?>
            </select>
            <span style="font-size: 11px; color: #6b7280; display: block; margin-top: 3px;">
                Pilih kategori spesifik jika ingin mendongkrak kategori tertentu secara manual.
            </span>
        </p>

        <p style="margin-bottom: 10px;">
            <label for="furnihub_seo_custom_keywords" style="font-weight: 600; display: block; margin-bottom: 4px;">
                Custom Anchor Keyword Tambahan:
            </label>
            <input type="text" name="furnihub_seo_custom_keywords" id="furnihub_seo_custom_keywords" value="<?php echo esc_attr( $custom_kws ); ?>" placeholder="cth: kursi makan minimalis, kursi resto" style="width: 100%; border-radius: 6px; border: 1px solid #d1d5db; padding: 5px 8px; font-size: 12px;" />
            <span style="font-size: 11px; color: #6b7280; display: block; margin-top: 3px;">
                Pisahkan dengan koma jika ada frasa khusus yang ingin dijadikan link ke Kategori Utama.
            </span>
        </p>

        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 8px 10px; font-size: 11px; color: #166534;">
            💡 <strong>Silo SEO Otomatis:</strong> Sistem menerapkan <em>Rule of 3</em> &amp; <em>Longest Match</em> agar tautan terlihat 100% natural di mata algoritma Google Search.
        </div>
    </div>
    <?php
}

function furnihub_save_seo_post_meta_box( $post_id ) {
    if ( ! isset( $_POST['furnihub_seo_meta_nonce'] ) || ! wp_verify_nonce( $_POST['furnihub_seo_meta_nonce'], 'furnihub_seo_meta_save' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $enable_val = isset( $_POST['furnihub_seo_enable_links'] ) ? 'yes' : 'no';
    update_post_meta( $post_id, '_furnihub_seo_enable_links', $enable_val );

    if ( isset( $_POST['furnihub_seo_primary_cat'] ) ) {
        $primary_cat_id = (int) $_POST['furnihub_seo_primary_cat'];
        update_post_meta( $post_id, '_furnihub_seo_primary_cat', $primary_cat_id );
    }

    if ( isset( $_POST['furnihub_seo_custom_keywords'] ) ) {
        $custom_kws = sanitize_text_field( $_POST['furnihub_seo_custom_keywords'] );
        update_post_meta( $post_id, '_furnihub_seo_custom_keywords', $custom_kws );
    }
}
add_action( 'save_post_post', 'furnihub_save_seo_post_meta_box' );

/* =========================================================================
 * G. MODUL KEAMANAN FURNIHUB (ANTI-BOT MATH CAPTCHA & SECURITY HARDENING)
 * =========================================================================
 * 1. Generator & Verifier Captcha Penjumlahan Acak (HMAC-SHA256 Signed)
 * 2. Render UI Captcha untuk Login & Register Form
 * 3. Integrasi Captcha ke WordPress Login (/wp-login.php)
 * 4. Proteksi Anti-Malware & Hardening:
 *    - Blokir akses serangan XML-RPC (system.multicall brute-force)
 *    - Sembunyikan versi WordPress (Generator tag)
 *    - Blokir eksekusi script berbahaya
 * ========================================================================= */

/**
 * 1. Generator Captcha Penjumlahan Acak
 * Menghasilkan 2 angka acak (1-9) dengan signature HMAC-SHA256 rahasia server
 */
function furnihub_generate_math_captcha() {
    $n1   = wp_rand( 1, 9 );
    $n2   = wp_rand( 1, 9 );
    $sum  = $n1 + $n2;
    $time = time();
    $sig  = hash_hmac( 'sha256', $sum . '|' . $time, wp_salt( 'auth' ) );

    return array(
        'n1'   => $n1,
        'n2'   => $n2,
        'sum'  => $sum,
        'time' => $time,
        'sig'  => $sig,
        'text' => "$n1 + $n2",
    );
}

/**
 * 2. Verifikasi Jawaban Captcha Penjumlahan
 * Memastikan jawaban benar dan belum kadaluarsa (toleransi 10 menit)
 */
function furnihub_verify_math_captcha( $answer, $sig, $time ) {
    if ( $answer === '' || empty( $sig ) || empty( $time ) ) {
        return false;
    }

    $time = intval( $time );
    $current_time = time();

    // Tolak jika form disubmit terlalu cepat (< 1 detik = bot) atau kadaluarsa (> 10 menit)
    if ( ( $current_time - $time ) > 600 || ( $current_time - $time ) < 1 ) {
        return false;
    }

    $expected_sig = hash_hmac( 'sha256', intval( $answer ) . '|' . $time, wp_salt( 'auth' ) );
    return hash_equals( $expected_sig, $sig );
}

/**
 * 3. Render Field HTML Captcha untuk Halaman Login & Register
 */
function furnihub_render_math_captcha_field( $context = 'login' ) {
    $captcha  = furnihub_generate_math_captcha();
    $field_id = 'captcha_ans_' . esc_attr( $context );
    ?>
    <div class="furnihub-math-captcha-container p-3 sm:p-3.5 bg-gray-50 border border-gray-200 rounded-xl space-y-2">
        <div class="flex items-center justify-between text-xs font-semibold">
            <span class="flex items-center gap-1.5 text-gray-700">
                <i class="fa-solid fa-shield-halved text-primary-600"></i> Verifikasi Anti-Bot
            </span>
            <span class="text-[10px] text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                Wajib Diisi
            </span>
        </div>
        
        <div class="flex items-center gap-2.5">
            <div class="flex-shrink-0 px-3.5 py-2 bg-white border border-gray-300 rounded-lg font-mono font-bold text-gray-900 text-sm shadow-2xs select-none tracking-wider flex items-center gap-1">
                <span><?php echo esc_html( $captcha['n1'] ); ?></span>
                <span class="text-primary-600">+</span>
                <span><?php echo esc_html( $captcha['n2'] ); ?></span>
                <span class="text-gray-400">=</span>
                <span class="text-gray-400">?</span>
            </div>
            
            <div class="flex-1 min-w-0">
                <input type="number" 
                       id="<?php echo esc_attr( $field_id ); ?>" 
                       name="furnihub_captcha_answer" 
                       required 
                       autocomplete="off" 
                       placeholder="Hasil angka..." 
                       class="block w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white text-gray-900 font-medium focus:ring-primary-500 focus:border-primary-500 shadow-2xs transition-colors">
            </div>
        </div>
        
        <input type="hidden" name="furnihub_captcha_sig" value="<?php echo esc_attr( $captcha['sig'] ); ?>">
        <input type="hidden" name="furnihub_captcha_time" value="<?php echo esc_attr( $captcha['time'] ); ?>">
    </div>
    <?php
}

/**
 * 4. Integrasi Captcha ke Form Standar WordPress (/wp-login.php)
 */
add_action( 'login_form', 'furnihub_wp_login_captcha_form' );
function furnihub_wp_login_captcha_form() {
    $captcha = furnihub_generate_math_captcha();
    ?>
    <p class="furnihub-wp-login-captcha" style="margin: 16px 0; padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
        <label for="wp_captcha_answer" style="display: block; font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 6px;">
            🛡️ Keamanan Anti-Bot: Berapa <strong><?php echo esc_html( $captcha['n1'] ); ?> + <?php echo esc_html( $captcha['n2'] ); ?> = ?</strong>
        </label>
        <input type="number" name="furnihub_captcha_answer" id="wp_captcha_answer" required class="input" value="" size="20" placeholder="Hasil angka" style="width: 100%; border-radius: 6px; padding: 6px 10px; border: 1px solid #cbd5e1;" autocomplete="off" />
        <input type="hidden" name="furnihub_captcha_sig" value="<?php echo esc_attr( $captcha['sig'] ); ?>" />
        <input type="hidden" name="furnihub_captcha_time" value="<?php echo esc_attr( $captcha['time'] ); ?>" />
    </p>
    <?php
}

add_filter( 'authenticate', 'furnihub_verify_wp_login_captcha', 30, 3 );
function furnihub_verify_wp_login_captcha( $user, $username, $password ) {
    // Hanya periksa jika ada permintaan login (POST) dan bukan dari REST/XMLRPC
    if ( ! empty( $username ) && ! empty( $password ) && isset( $_POST['log'] ) ) {
        // Abaikan jika ini dari custom page-login-register.php (karena sudah ditangani terpisah)
        if ( isset( $_POST['action'] ) && $_POST['action'] === 'furnihub_login' ) {
            return $user;
        }

        $ans  = isset( $_POST['furnihub_captcha_answer'] ) ? trim( $_POST['furnihub_captcha_answer'] ) : '';
        $sig  = isset( $_POST['furnihub_captcha_sig'] ) ? trim( $_POST['furnihub_captcha_sig'] ) : '';
        $time = isset( $_POST['furnihub_captcha_time'] ) ? intval( $_POST['furnihub_captcha_time'] ) : 0;

        if ( ! furnihub_verify_math_captcha( $ans, $sig, $time ) ) {
            return new WP_Error( 'captcha_failed', '<strong>KEAMANAN GAGAL:</strong> Jawaban verifikasi penjumlahan matematika salah atau waktu telah kadaluarsa. Silakan coba lagi.' );
        }
    }
    return $user;
}

/**
 * 5. HARDENING KEAMANAN WEBSITE FURNIHUB
 * - Matikan XML-RPC (sering dijadikan celah hacker untuk serangan brute force ribuan password sekaligus)
 * - Sembunyikan versi WordPress dari tag head (mencegah bot malware mendeteksi versi)
 */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', function( $methods ) {
    unset( $methods['pingback.ping'] );
    return $methods;
} );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );



