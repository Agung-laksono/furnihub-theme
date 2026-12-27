<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class("text-gray-800 antialiased"); ?>>

    <?php
    $is_single_prod = is_singular('product');
    $is_product_search = is_search() && ( in_array('product', (array) get_query_var('post_type'), true) || ( isset($_GET['post_type']) && $_GET['post_type'] === 'product' ) );
    $is_catalog_view = ! $is_single_prod && class_exists('WooCommerce') && ( is_shop() || is_product_category() || is_product_tag() || $is_product_search );
    ?>
    <!-- Navigation Bar -->
    <nav class="bg-white shadow-sm sticky top-0 z-50<?php echo $is_catalog_view ? ' is-slim-mobile' : ''; ?>">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div id="main-navbar-row" class="flex justify-between items-center h-14 sm:h-16<?php echo $is_catalog_view ? ' is-slim-mobile' : ''; ?>">
                <!-- Logo & Left Nav -->
                <div class="flex items-center min-w-0 flex-1 sm:flex-initial mr-1.5 sm:mr-0">
                    <?php 
                    $product_cat_back_url = '';
                    if ( $is_single_prod ) {
                        global $post;
                        $prod_id = $post ? $post->ID : get_the_ID();
                        $terms = get_the_terms( $prod_id, 'product_cat' );
                        if ( $terms && ! is_wp_error( $terms ) ) {
                            $chosen_term = $terms[0];
                            foreach ( $terms as $t ) {
                                if ( $t->slug !== 'uncategorized' ) {
                                    $chosen_term = $t;
                                    break;
                                }
                            }
                            $product_cat_back_url = get_term_link( $chosen_term );
                        }
                        if ( empty($product_cat_back_url) || is_wp_error($product_cat_back_url) ) {
                            $product_cat_back_url = class_exists('WooCommerce') ? wc_get_page_permalink('shop') : home_url('/shop/');
                        }
                    }
                    $header_logo_text = get_option('furnihub_footer_logo_text', 'FurniHub');
                    ?>

                    <?php if ( $is_single_prod && ! empty($product_cat_back_url) ) : ?>
                        <!-- Di Single Product Mobile (HP): Panah kembali + Judul Barang (bukan h1) -->
                        <div class="flex sm:hidden items-center gap-1 min-w-0 flex-1">
                            <a href="<?php echo esc_url($product_cat_back_url); ?>" class="furnihub-back-btn flex items-center justify-center w-11 h-11 -ml-2 text-gray-800 hover:text-gray-950 transition active:scale-95 shrink-0" aria-label="Kembali ke Kategori">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                </svg>
                            </a>
                            <span class="font-bold text-sm text-gray-900 truncate leading-tight" title="<?php echo esc_attr( get_the_title($prod_id) ); ?>">
                                <?php echo esc_html( get_the_title($prod_id) ); ?>
                            </span>
                        </div>
                        
                        <!-- Di Tablet & PC: Tampilkan Logo Web, dengan tombol panah HANYA di Tablet (< 1024px) -->
                        <div class="hidden sm:flex items-center gap-3 min-w-0">
                            <a href="<?php echo esc_url($product_cat_back_url); ?>" class="furnihub-back-btn-tablet flex lg:hidden items-center justify-center w-9 h-9 rounded-full hover:bg-gray-100 text-gray-700 hover:text-gray-900 transition shrink-0" title="Kembali ke Kategori">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                </svg>
                            </a>
                            <a href="<?php echo home_url(); ?>" class="flex-shrink flex items-center gap-2 h-16 min-w-0">
                                <div class="shrink-0 flex items-center">
                                    <?php echo furnihub_render_logo('h-8 w-auto object-contain', 'text-primary-600 text-2xl'); ?>
                                </div>
                                <?php 
                                $header_logo_text = get_option('furnihub_footer_logo_text', 'FurniHub');
                                if ( ! empty(trim($header_logo_text)) ) : ?>
                                    <span class="font-bold text-base sm:text-lg lg:text-xl tracking-tight truncate leading-tight"><?php echo esc_html($header_logo_text); ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                    <?php elseif ( $is_catalog_view ) : ?>
                        <!-- Tokopedia-Style Slim Mobile Catalog Header: Compact Logo + Inline Search Input -->
                        <div class="flex items-center gap-2 min-w-0 flex-1 sm:flex-initial">
                            <a href="<?php echo home_url(); ?>" class="shrink-0 flex items-center gap-2 h-11 sm:h-16 min-w-0" aria-label="<?php echo esc_attr($header_logo_text); ?>">
                                <div class="shrink-0 flex items-center">
                                    <?php echo furnihub_render_logo('h-8 w-auto object-contain', 'text-primary-600 text-xl sm:text-2xl'); ?>
                                </div>
                                <?php if ( ! empty(trim($header_logo_text)) ) : ?>
                                    <span class="hidden sm:inline font-bold text-sm sm:text-base md:text-lg lg:text-xl tracking-tight truncate leading-tight"><?php echo esc_html($header_logo_text); ?></span>
                                <?php endif; ?>
                            </a>
                            <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="sm:hidden flex-1 min-w-0">
                                <input type="hidden" name="post_type" value="product" />
                                <div class="relative flex items-center">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                                    </div>
                                    <input type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" class="furnihub-tokopedia-search-input" placeholder="Cari furnitur...">
                                    <?php if ( ! empty(get_search_query()) ) : ?>
                                        <a href="<?php echo esc_url( remove_query_arg( array('s', 'post_type') ) ); ?>" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600" aria-label="Hapus pencarian">
                                            <i class="fa-solid fa-circle-xmark text-xs"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    <?php else : ?>
                        <!-- Normal Logo -->
                        <a href="<?php echo home_url(); ?>" class="flex-1 sm:flex-initial flex items-center gap-2 h-16 min-w-0">
                            <div class="shrink-0 flex items-center">
                                <?php echo furnihub_render_logo('h-8 w-auto object-contain', 'text-primary-600 text-2xl'); ?>
                            </div>
                            <?php if ( ! empty(trim($header_logo_text)) ) : ?>
                                <span class="font-bold text-sm sm:text-base md:text-lg lg:text-xl tracking-tight truncate leading-tight"><?php echo esc_html($header_logo_text); ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                    <div class="hidden md:ml-8 lg:ml-10 md:flex md:space-x-6 lg:space-x-8 shrink-0">
                        <?php
                        $is_shop = class_exists('WooCommerce') && (is_shop() || is_product_category() || is_product_tag() || is_product());
                        $shop_class = $is_shop ? 'border-primary-500 text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700';
                        $shop_default_link = class_exists('WooCommerce') ? wc_get_page_permalink('shop') : '/shop/';
                        ?>
                        <a href="<?php echo esc_url(get_option('furnihub_nav_shop_link', $shop_default_link)); ?>" class="<?php echo $shop_class; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium whitespace-nowrap"><?php echo esc_html(get_option('furnihub_nav_shop_text', 'Semua Produk')); ?></a>
                        <a href="<?php echo esc_url(get_option('furnihub_nav_promo_link', '#')); ?>" class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium whitespace-nowrap"><?php echo esc_html(get_option('furnihub_nav_promo_text', 'Promo')); ?></a>
                        <a href="<?php echo esc_url(get_option('furnihub_nav_inspiration_link', '#')); ?>" class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium whitespace-nowrap"><?php echo esc_html(get_option('furnihub_nav_inspiration_text', 'Inspirasi Ruangan')); ?></a>
                    </div>
                </div>
                
                <!-- Search & Right Nav -->
                <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                    <div class="hidden sm:block relative w-48 md:w-64">
                        <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fa-solid fa-search text-gray-400"></i>
                            </div>
                            <input type="hidden" name="post_type" value="product" />
                            <input type="text" name="s" class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-full leading-5 bg-gray-50 placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-primary-500 focus:border-primary-500 sm:text-sm" placeholder="Cari furnitur..." value="<?php echo get_search_query(); ?>">
                        </form>
                    </div>
                    
                    <?php if ( ! function_exists('furnihub_is_cart_enabled') || furnihub_is_cart_enabled() ) :
                    $cart_url = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
                    $cart_count = (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
                    ?>
                    <a href="<?php echo esc_url($cart_url); ?>" class="text-gray-500 hover:text-primary-600 p-2 relative inline-flex items-center shrink-0" title="Keranjang Belanja">
                        <i class="fa-solid fa-cart-shopping text-xl"></i>
                        <span class="absolute top-0 right-0 inline-flex items-center justify-center px-1.5 py-0.5 text-xs font-bold leading-none text-white transform translate-x-1/4 -translate-y-1/4 bg-red-600 rounded-full <?php echo $cart_count > 0 ? '' : 'hidden'; ?>"><?php echo esc_html($cart_count); ?></span>
                    </a>
                    <?php endif; ?>
                    
                    <?php
                    $visitor_login_enabled = ! function_exists('furnihub_is_visitor_login_enabled') || furnihub_is_visitor_login_enabled();
                    $show_auth_nav = $visitor_login_enabled || ( is_user_logged_in() && current_user_can('administrator') );
                    $profile_url = '';
                    if ( is_user_logged_in() ) {
                        if ( current_user_can('administrator') ) {
                            $profile_url = admin_url();
                        } else {
                            $buyer_pages = get_pages(array('meta_key' => '_wp_page_template', 'meta_value' => 'page-buyer-dashboard.php'));
                            $profile_url = !empty($buyer_pages) ? get_permalink($buyer_pages[0]->ID) : home_url('/akun-saya/');
                        }
                    }
                    ?>
                    <?php if ( $show_auth_nav ) : ?>
                    <div class="hidden sm:flex items-center gap-2 border-l pl-4 ml-2">
                        <?php if ( is_user_logged_in() ) : ?>
                            <a href="<?php echo wp_logout_url(home_url()); ?>" class="text-gray-500 hover:text-gray-700 text-sm font-medium">Keluar</a>
                            <a href="<?php echo esc_url($profile_url); ?>" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-full text-sm font-medium transition-colors"><?php echo current_user_can('administrator') ? 'Kelola Toko' : 'Profil'; ?></a>
                        <?php else: ?>
                            <a href="<?php echo esc_url(get_option('furnihub_nav_login_link', home_url('/login/'))); ?>" class="text-gray-500 hover:text-gray-700 text-sm font-medium">Masuk</a>
                            <a href="<?php echo esc_url(get_option('furnihub_nav_register_link', home_url('/login/'))); ?>" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-full text-sm font-medium transition-colors">Daftar</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Mobile Action Buttons (Search Toggle on non-catalog + Hamburger) -->
                    <div class="flex items-center gap-0.5 sm:hidden shrink-0">
                        <?php if ( ! $is_catalog_view ) : ?>
                        <button type="button" id="mobile-search-toggle" class="inline-flex items-center justify-center w-10 h-10 rounded-lg text-gray-600 hover:text-primary-600 hover:bg-gray-100 focus:outline-none transition" aria-expanded="false" aria-label="Cari Produk">
                            <i class="fa-solid fa-magnifying-glass text-lg"></i>
                        </button>
                        <?php endif; ?>
                        <button type="button" id="mobile-menu-toggle" class="inline-flex items-center justify-center w-10 h-10 -mr-1.5 rounded-lg text-gray-700 hover:text-gray-900 hover:bg-gray-100 focus:outline-none transition" aria-expanded="false" aria-label="Buka menu utama">
                            <span class="sr-only">Buka menu utama</span>
                            <i class="fa-solid fa-bars text-xl"></i>
                        </button>
                    </div>
                </div>
            </div>
        <!-- Mobile Tokopedia-Style Inline Search Overlay (Replaces header row when active) -->
        <div id="mobile-search-overlay" class="sm:hidden hidden h-14 items-center gap-2">
            <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="flex-1 flex items-center min-w-0">
                <div class="relative flex-1 min-w-0">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-gray-400 text-sm"></i>
                    </div>
                    <input type="hidden" name="post_type" value="product" />
                    <input id="mobile-search-input" type="search" name="s" class="block w-full h-10 pl-9 pr-3 border border-gray-200 rounded-xl text-sm bg-gray-50 focus:bg-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent" placeholder="Cari furnitur..." value="<?php echo get_search_query(); ?>">
                </div>
            </form>
            <button type="button" id="mobile-search-close" class="inline-flex items-center justify-center w-10 h-10 -mr-1.5 rounded-xl text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus:outline-none transition shrink-0" aria-label="Tutup pencarian">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        </div>

        <!-- Secondary Menu (WP Menus) -->
        <?php 
        $sec_menu_opt = get_option('furnihub_enable_secondary_menu', '0');
        // Handle migrasi setting lama ('1' berarti all)
        if ($sec_menu_opt === '1') $sec_menu_opt = 'all';

        if ( $sec_menu_opt !== '0' ) : 
            $sec_display_class = 'block';
            if ( $sec_menu_opt === 'desktop' ) {
                $sec_display_class = 'hidden md:block';
            } elseif ( $sec_menu_opt === 'mobile' ) {
                $sec_display_class = 'block md:hidden';
            }
        ?>
        <div class="bg-gray-50 border-t border-gray-200 relative z-40 <?php echo esc_attr($sec_display_class); ?>">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="overflow-x-auto md:overflow-visible hide-scrollbar py-0.5">
                    <?php
                    if ( has_nav_menu('secondary_header_menu') ) {
                        wp_nav_menu( array(
                            'theme_location' => 'secondary_header_menu',
                            'container'      => false,
                            'menu_class'     => 'flex items-center flex-nowrap md:flex-wrap gap-x-5 lg:gap-x-7 gap-y-1.5 py-1 min-h-[44px] text-sm font-medium text-gray-600',
                            'menu_id'        => 'furnihub-secondary-menu',
                            'fallback_cb'    => false,
                            'depth'          => 3,
                        ) );
                    } else {
                        // Fallback to first available menu or page menu if not assigned
                        wp_nav_menu( array(
                            'container'      => false,
                            'menu_class'     => 'flex items-center flex-nowrap md:flex-wrap gap-x-5 lg:gap-x-7 gap-y-1.5 min-h-[44px] text-sm font-medium text-gray-600',
                            'menu_id'        => 'furnihub-secondary-menu',
                            'fallback_cb'    => 'wp_page_menu',
                            'depth'          => 3,
                        ) );
                    }
                    ?>
                </div>
            </div>
            <style>
                #furnihub-secondary-menu {
                    margin: 0;
                    padding: 0;
                    list-style: none;
                    display: flex;
                    flex-wrap: nowrap;
                    width: 100%;
                }
                @media (min-width: 768px) {
                    #furnihub-secondary-menu {
                        flex-wrap: wrap;
                        max-width: 100%;
                    }
                }
                #furnihub-secondary-menu > li {
                    position: relative;
                    display: inline-flex;
                    align-items: center;
                }
                #furnihub-secondary-menu > li > a {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.35rem;
                    padding: 0.55rem 0.2rem;
                    color: #4b5563;
                    white-space: nowrap;
                    font-weight: 500;
                    transition: color 0.15s ease-in-out;
                }
                #furnihub-secondary-menu > li > a:hover {
                    color: #16a34a;
                }
                #furnihub-secondary-menu > li.current-menu-item > a,
                #furnihub-secondary-menu > li.current_page_item > a {
                    color: #16a34a;
                    font-weight: 600;
                    border-bottom: 2px solid #16a34a;
                }
                /* Sub-menu Icon Indicator */
                #furnihub-secondary-menu li.menu-item-has-children > a::after,
                #furnihub-secondary-menu li.page_item_has_children > a::after {
                    content: "\f078";
                    font-family: "Font Awesome 6 Free";
                    font-weight: 900;
                    font-size: 0.625rem;
                    opacity: 0.6;
                    margin-left: 0.25rem;
                    transition: transform 0.2s ease, opacity 0.2s;
                }
                #furnihub-secondary-menu li.menu-item-has-children:hover > a::after,
                #furnihub-secondary-menu li.menu-item-has-children.active > a::after,
                #furnihub-secondary-menu li.page_item_has_children:hover > a::after {
                    transform: rotate(180deg);
                    opacity: 1;
                    color: #16a34a;
                }
                /* Sub-menu dropdown panel */
                #furnihub-secondary-menu .sub-menu,
                #furnihub-secondary-menu .children {
                    display: none;
                    position: absolute;
                    top: 100%;
                    left: 0;
                    min-width: 13rem;
                    background-color: #ffffff;
                    border: 1px solid #e5e7eb;
                    border-radius: 0.75rem;
                    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
                    padding: 0.5rem 0;
                    z-index: 100;
                    list-style: none;
                    margin: 0;
                }
                @media (min-width: 768px) {
                    #furnihub-secondary-menu > li:nth-last-child(-n+3) > .sub-menu,
                    #furnihub-secondary-menu > li:nth-last-child(-n+3) > .children {
                        left: auto;
                        right: 0;
                    }
                }
                /* Bridge pseudo-element to prevent dropdown from disappearing on mouse travel */
                #furnihub-secondary-menu li.menu-item-has-children::before {
                    content: "";
                    position: absolute;
                    top: 100%;
                    left: 0;
                    width: 100%;
                    height: 8px;
                    display: none;
                }
                #furnihub-secondary-menu li.menu-item-has-children:hover::before {
                    display: block;
                }
                #furnihub-secondary-menu li.menu-item-has-children:hover > .sub-menu,
                #furnihub-secondary-menu li.menu-item-has-children.active > .sub-menu,
                #furnihub-secondary-menu li.page_item_has_children:hover > .children,
                #furnihub-secondary-menu li.page_item_has_children.active > .children {
                    display: block;
                    animation: fadeInSubMenu 0.15s ease-out forwards;
                }
                @keyframes fadeInSubMenu {
                    from { opacity: 0; transform: translateY(4px); }
                    to { opacity: 1; transform: translateY(0); }
                }
                #furnihub-secondary-menu .sub-menu li,
                #furnihub-secondary-menu .children li {
                    display: block;
                    width: 100%;
                    position: relative;
                }
                #furnihub-secondary-menu .sub-menu li a,
                #furnihub-secondary-menu .children li a {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    padding: 0.5rem 1rem;
                    font-size: 0.875rem;
                    color: #4b5563;
                    font-weight: 400;
                    white-space: nowrap;
                    text-decoration: none;
                    transition: all 0.15s ease;
                    border-bottom: none !important;
                }
                #furnihub-secondary-menu .sub-menu li a:hover,
                #furnihub-secondary-menu .children li a:hover {
                    background-color: #f0fdf4;
                    color: #16a34a;
                    font-weight: 500;
                    padding-left: 1.15rem;
                }
                /* Level 3 submenu (nested flyout) */
                #furnihub-secondary-menu .sub-menu .sub-menu,
                #furnihub-secondary-menu .children .children {
                    top: 0;
                    left: 100%;
                    margin-top: -0.5rem;
                    margin-left: 0.25rem;
                }
                #furnihub-secondary-menu .sub-menu li.menu-item-has-children > a::after {
                    content: "\f054";
                    font-size: 0.55rem;
                }
                #furnihub-secondary-menu .sub-menu li.menu-item-has-children:hover > a::after {
                    transform: none;
                }
                /* Fallback wrapper */
                .menu ul { display: flex; gap: 1.5rem; list-style: none; padding: 0; margin: 0; }
            </style>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var menuItems = document.querySelectorAll('#furnihub-secondary-menu li.menu-item-has-children, #furnihub-secondary-menu li.page_item_has_children');
                menuItems.forEach(function(item) {
                    var link = item.querySelector(':scope > a');
                    if (link) {
                        link.addEventListener('click', function(e) {
                            if (window.innerWidth < 768) {
                                var isExpanded = item.classList.contains('active');
                                menuItems.forEach(function(other) { other.classList.remove('active'); });
                                if (!isExpanded) {
                                    e.preventDefault();
                                    item.classList.add('active');
                                }
                            }
                        });
                    }
                });
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('#furnihub-secondary-menu')) {
                        menuItems.forEach(function(item) { item.classList.remove('active'); });
                    }
                });
            });
            </script>
        </div>
        <?php endif; ?>
    </nav>

    <!-- Tokopedia-Style Full-Height Mobile Menu Drawer (Non-Dropdown) -->
    <?php
    $drawer_site_title = ! empty(trim((string) $header_logo_text)) ? trim((string) $header_logo_text) : get_bloginfo('name');
    ?>
    <div id="mobile-menu" class="sm:hidden hidden furnihub-mobile-drawer" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr($drawer_site_title); ?>">
        <div id="mobile-menu-backdrop" class="furnihub-mobile-drawer-backdrop"></div>
        <div class="furnihub-mobile-drawer-panel">
            <!-- Drawer Header -->
            <div class="px-4 h-14 border-b border-gray-100 flex items-center justify-between shrink-0 bg-white">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="flex items-center gap-2.5 min-w-0">
                    <div class="shrink-0 flex items-center">
                        <?php echo furnihub_render_logo('h-7 w-auto object-contain', 'text-primary-600 text-xl'); ?>
                    </div>
                    <span class="font-bold text-base text-gray-900 truncate tracking-tight"><?php echo esc_html($drawer_site_title); ?></span>
                </a>
                <button type="button" id="mobile-menu-close" class="inline-flex items-center justify-center w-9 h-9 rounded-full text-gray-500 hover:text-gray-900 hover:bg-gray-100 focus:outline-none transition" aria-label="Tutup Menu">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Drawer Scrollable Content -->
            <div class="flex-1 overflow-y-auto px-4 py-4 space-y-5">
                <?php if ( $show_auth_nav ) : ?>
                <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-100">
                    <?php if ( is_user_logged_in() ) :
                        $current_user = wp_get_current_user();
                    ?>
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center shrink-0 font-bold">
                                <i class="fa-solid fa-user text-sm"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-gray-900 truncate"><?php echo esc_html($current_user->display_name ?: 'Pengguna'); ?></div>
                                <div class="text-xs text-gray-500 truncate"><?php echo current_user_can('administrator') ? 'Administrator Toko' : 'Akun Pelanggan'; ?></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="<?php echo esc_url($profile_url); ?>" class="flex-1 py-2 px-3 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold text-center transition"><?php echo current_user_can('administrator') ? 'Kelola Toko' : 'Profil Saya'; ?></a>
                            <a href="<?php echo wp_logout_url(home_url()); ?>" class="py-2 px-3 rounded-xl bg-white border border-gray-200 hover:bg-gray-100 text-gray-700 text-xs font-semibold text-center transition">Keluar</a>
                        </div>
                    <?php else : ?>
                        <p class="text-xs font-medium text-gray-600 mb-3">Masuk untuk pengalaman belanja lebih mudah dan simpan produk favorit.</p>
                        <div class="flex items-center gap-2">
                            <a href="<?php echo esc_url(get_option('furnihub_nav_login_link', home_url('/login/'))); ?>" class="flex-1 py-2 px-3 rounded-xl bg-white border border-primary-600 text-primary-700 text-xs font-bold text-center transition">Masuk</a>
                            <a href="<?php echo esc_url(get_option('furnihub_nav_register_link', home_url('/login/'))); ?>" class="flex-1 py-2 px-3 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold text-center transition">Daftar</a>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Navigasi Utama -->
                <div>
                    <div class="px-1 mb-2 text-[11px] font-bold uppercase tracking-wider text-gray-400">Jelajahi</div>
                    <div class="space-y-1">
                        <a href="<?php echo esc_url(home_url('/')); ?>" class="furnihub-drawer-nav-item <?php echo is_front_page() ? 'is-active' : ''; ?>">
                            <span class="flex items-center gap-3">
                                <i class="fa-solid fa-house w-5 text-center text-gray-500"></i>
                                <span>Beranda</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-gray-300"></i>
                        </a>
                        <a href="<?php echo esc_url(get_option('furnihub_nav_shop_link', $shop_default_link)); ?>" class="furnihub-drawer-nav-item <?php echo $is_shop ? 'is-active' : ''; ?>">
                            <span class="flex items-center gap-3">
                                <i class="fa-solid fa-store w-5 text-center text-primary-600"></i>
                                <span><?php echo esc_html(get_option('furnihub_nav_shop_text', 'Semua Produk')); ?></span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-gray-300"></i>
                        </a>
                        <a href="<?php echo esc_url(get_option('furnihub_nav_promo_link', '#')); ?>" class="furnihub-drawer-nav-item">
                            <span class="flex items-center gap-3">
                                <i class="fa-solid fa-tag w-5 text-center text-amber-600"></i>
                                <span><?php echo esc_html(get_option('furnihub_nav_promo_text', 'Promo')); ?></span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-gray-300"></i>
                        </a>
                        <a href="<?php echo esc_url(get_option('furnihub_nav_inspiration_link', '#')); ?>" class="furnihub-drawer-nav-item">
                            <span class="flex items-center gap-3">
                                <i class="fa-regular fa-newspaper w-5 text-center text-gray-500"></i>
                                <span><?php echo esc_html(get_option('furnihub_nav_inspiration_text', 'Inspirasi Ruangan')); ?></span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-gray-300"></i>
                        </a>
                        <?php if ( ! function_exists('furnihub_is_cart_enabled') || furnihub_is_cart_enabled() ) : ?>
                        <a href="<?php echo esc_url($cart_url); ?>" class="furnihub-drawer-nav-item">
                            <span class="flex items-center gap-3">
                                <i class="fa-solid fa-cart-shopping w-5 text-center text-gray-500"></i>
                                <span>Keranjang Belanja</span>
                            </span>
                            <?php if ( ! empty($cart_count) && $cart_count > 0 ) : ?>
                                <span class="px-2 py-0.5 rounded-full bg-red-600 text-white text-[11px] font-bold"><?php echo esc_html($cart_count); ?></span>
                            <?php else : ?>
                                <i class="fa-solid fa-chevron-right text-xs text-gray-300"></i>
                            <?php endif; ?>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Kategori Produk Cepat -->
                <?php if ( class_exists('WooCommerce') ) :
                    $drawer_cats = get_terms( array(
                        'taxonomy'   => 'product_cat',
                        'hide_empty' => true,
                        'orderby'    => 'name',
                        'order'      => 'ASC',
                        'number'     => 15,
                    ) );
                    if ( ! empty($drawer_cats) && ! is_wp_error($drawer_cats) ) :
                ?>
                <div class="pt-3 border-t border-gray-100">
                    <div class="px-1 mb-2 text-[11px] font-bold uppercase tracking-wider text-gray-400">Kategori Produk</div>
                    <div class="space-y-1">
                        <?php foreach ( $drawer_cats as $dcat ) :
                            $is_dcat_active = is_product_category($dcat->slug);
                        ?>
                        <a href="<?php echo esc_url(get_term_link($dcat)); ?>" class="furnihub-drawer-nav-item <?php echo $is_dcat_active ? 'is-active' : ''; ?>">
                            <span class="flex items-center gap-3 min-w-0">
                                <i class="fa-solid fa-layer-group w-5 text-center text-gray-400 shrink-0"></i>
                                <span class="truncate"><?php echo esc_html($dcat->name); ?></span>
                            </span>
                            <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 font-semibold shrink-0"><?php echo esc_html($dcat->count); ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; endif; ?>
            </div>

            <!-- Drawer Footer -->
            <div class="px-4 py-3 border-t border-gray-100 bg-gray-50 text-center text-xs text-gray-400 shrink-0">
                &copy; <?php echo esc_html( date_i18n('Y') . ' ' . $drawer_site_title ); ?>
            </div>
        </div>
    </div>
