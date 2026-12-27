<?php
get_header(); ?>

    <!-- Hero/Banner Section (Hanya muncul di Shop layar sm ke atas, disembunyikan di HP agar produk langsung tampil) -->
    <?php if ( is_shop() && ! is_product_category() && ! is_product_tag() ) : ?>
    <div class="hidden sm:block bg-white border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12">
            <div class="text-center md:text-left md:flex items-center justify-between gap-8">
                <div class="md:w-1/2 mb-6 md:mb-0">
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 tracking-tight mb-4">
                        <?php echo esc_html( get_option('furnihub_shop_hero_title', 'Temukan Furnitur & Mebel Terbaik untuk Hunian Anda') ); ?>
                    </h1>
                    <p class="text-lg text-gray-600 mb-6 max-w-2xl">
                        <?php echo esc_html( get_option('furnihub_shop_hero_subtitle', 'Jelajahi ribuan koleksi mebel berkualitas premium dengan bahan kayu pilihan langsung dari pengrajin terpercaya. Dapatkan promo istimewa dan layanan custom desain.') ); ?>
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center md:justify-start">
                        <?php 
                        $btn1_text = get_option('furnihub_shop_hero_btn1_text', 'Jelajahi Sekarang');
                        $btn1_link = get_option('furnihub_shop_hero_btn1_link', '/shop/');
                        if ( ! empty($btn1_link) && strpos($btn1_link, 'http') !== 0 && strpos($btn1_link, '#') !== 0 ) {
                            $btn1_url = home_url($btn1_link);
                        } else {
                            $btn1_url = $btn1_link;
                        }
                        if ( ! empty($btn1_text) ) : ?>
                        <a href="<?php echo esc_url($btn1_url); ?>" class="bg-gray-900 text-center text-white px-6 py-3 rounded-xl font-semibold hover:bg-gray-800 transition shadow-sm"><?php echo esc_html($btn1_text); ?></a>
                        <?php endif; ?>
                        
                        <?php 
                        $btn2_text = get_option('furnihub_shop_hero_btn2_text', 'Artikel Terbaru');
                        $btn2_link = get_option('furnihub_shop_hero_btn2_link', '/blog/');
                        if ( ! empty($btn2_link) && strpos($btn2_link, 'http') !== 0 && strpos($btn2_link, '#') !== 0 ) {
                            $btn2_url = home_url($btn2_link);
                        } else {
                            $btn2_url = $btn2_link;
                        }
                        if ( ! empty($btn2_text) ) : ?>
                        <a href="<?php echo esc_url($btn2_url); ?>" target="<?php echo (strpos($btn2_url, 'wa.me') !== false) ? '_blank' : '_self'; ?>" class="bg-white text-center border border-gray-300 text-gray-700 px-6 py-3 rounded-xl font-semibold hover:bg-gray-50 transition shadow-2xs inline-flex items-center justify-center gap-2">
                            <?php if (strpos($btn2_url, 'wa.me') !== false) : ?>
                                <i class="fa-brands fa-whatsapp text-green-600 text-base"></i>
                            <?php endif; ?>
                            <span><?php echo esc_html($btn2_text); ?></span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="md:w-1/2 flex justify-center">
                    <div class="relative w-full max-w-md h-64 sm:h-72 rounded-2xl overflow-hidden shadow-lg group">
                        <?php $hero_image = get_option('furnihub_shop_hero_image', 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'); ?>
                        <img src="<?php echo esc_url($hero_image); ?>" alt="<?php echo esc_attr( get_option('furnihub_shop_hero_title', 'Koleksi Furnitur Terbaik Pengrajin Lokal') ); ?>" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" fetchpriority="high" loading="eager" decoding="async">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                        <div class="absolute bottom-4 left-4 text-white">
                            <?php $badge = get_option('furnihub_shop_hero_badge', 'Tren 2026'); ?>
                            <?php if ($badge) : ?>
                            <span class="bg-primary-500 text-xs font-bold px-2 py-1 rounded uppercase tracking-wider mb-2 inline-block"><?php echo esc_html($badge); ?></span>
                            <?php endif; ?>
                            <h3 class="text-xl font-semibold"><?php echo esc_html( get_option('furnihub_shop_hero_badge_title', 'Koleksi Furnitur Premium') ); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

<?php
// Hitung filter aktif & parameter
$current_min_price = isset($_GET['min_price']) ? sanitize_text_field($_GET['min_price']) : '';
$current_max_price = isset($_GET['max_price']) ? sanitize_text_field($_GET['max_price']) : '';
$is_cat_active     = is_product_category();
$current_cat_term  = $is_cat_active ? get_queried_object() : null;
$search_query      = get_search_query();

$active_filter_count = 0;
if ( $is_cat_active ) $active_filter_count++;
if ( ! empty($current_min_price) || ! empty($current_max_price) ) $active_filter_count++;
if ( ! empty($search_query) ) $active_filter_count++;

$has_price_filter        = ( ! empty($current_min_price) || ! empty($current_max_price) );
$mobile_filter_badge     = $has_price_filter ? 1 : 0;

$default_orderby  = apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) );
$selected_orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : $default_orderby;
$is_sort_active   = isset( $_GET['orderby'] ) && $_GET['orderby'] !== '' && $_GET['orderby'] !== $default_orderby;
$has_mobile_active_chips = ( $has_price_filter || ! empty($search_query) || $is_sort_active );
$orderby_options  = apply_filters( 'woocommerce_catalog_orderby', array(
    'menu_order' => 'Urutan Standar',
    'popularity' => 'Paling Populer',
    'rating'     => 'Rating Tertinggi',
    'date'       => 'Produk Terbaru',
    'price'      => 'Harga: Rendah ke Tinggi',
    'price-desc' => 'Harga: Tinggi ke Rendah',
) );
$shop_base_url    = get_permalink( wc_get_page_id( 'shop' ) );
$form_action_url  = ( $is_cat_active && $current_cat_term && ! is_wp_error( get_term_link( $current_cat_term ) ) ) ? get_term_link( $current_cat_term ) : $shop_base_url;

$all_cat_counts = function_exists('furnihub_get_product_category_counts') ? furnihub_get_product_category_counts() : array();

$raw_categories = get_terms( 'product_cat', array(
    'hide_empty' => false,
    'orderby'    => 'name',
    'order'      => 'ASC'
) );

// HANYA masukkan kategori yang sudah memiliki postingan produk (count > 0)
$product_categories = array();
if ( ! empty( $raw_categories ) && ! is_wp_error( $raw_categories ) ) {
    foreach ( $raw_categories as $cat ) {
        if ( function_exists('furnihub_get_category_product_count') ) {
            $cat_count = furnihub_get_category_product_count( $cat->term_id );
        } elseif ( isset( $all_cat_counts[$cat->term_id] ) ) {
            $cat_count = $all_cat_counts[$cat->term_id];
        } else {
            $cat_count = (int) $cat->count;
        }

        if ( $cat_count > 0 ) {
            $cat->real_count = $cat_count;
            $product_categories[] = $cat;
        }
    }
}
?>

<main id="furnihub-catalog-section" class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2.5 sm:py-6">
    
    <!-- ========================================================= -->
    <!-- MOBILE & TABLET TOKOPEDIA-STYLE 1-ROW CONTROL BAR (< lg)  -->
    <!-- Kategori Scroll Horizontal (Kiri) + Sort & Filter (Kanan) -->
    <!-- ========================================================= -->
    <div class="lg:hidden furnihub-tokopedia-filterbar">
        <!-- Quick Category Pills (Scroll Horizontal) -->
        <div class="flex-1 min-w-0 flex items-center gap-1.5 overflow-x-auto no-scrollbar py-0.5 text-xs">
            <a href="<?php echo esc_url( $shop_base_url ); ?>" class="shrink-0 px-3 py-1.5 rounded-full border font-semibold transition <?php echo ( ! $is_cat_active ) ? 'bg-primary-600 border-primary-600 text-white' : 'bg-white border-gray-200 text-gray-700 hover:border-primary-400'; ?>">Semua</a>
            <?php if ( ! empty( $product_categories ) ) : ?>
                <?php foreach ( $product_categories as $pcat ) : 
                    $is_curr_pill = ( $is_cat_active && $current_cat_term && (int) $current_cat_term->term_id === (int) $pcat->term_id );
                ?>
                    <a href="<?php echo esc_url( get_term_link( $pcat ) ); ?>" class="shrink-0 px-3 py-1.5 rounded-full border font-medium transition <?php echo $is_curr_pill ? 'bg-primary-600 border-primary-600 text-white font-semibold' : 'bg-white border-gray-200 text-gray-700 hover:border-primary-400'; ?>">
                        <?php echo esc_html( $pcat->name ); ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pinned Sort & Filter Buttons (Nempel di Kanan ala Tokopedia) -->
        <div class="furnihub-tokopedia-actions">
            <button type="button" onclick="openShopSortSheet()" class="furnihub-icon-pill <?php echo $is_sort_active ? 'is-active' : ''; ?>" aria-label="Urutkan Produk" title="Urutkan">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M7 16V4m0 0L3.5 7.5M7 4l3.5 3.5"></path>
                    <path d="M17 8v12m0 0 3.5-3.5M17 20l-3.5-3.5"></path>
                </svg>
            </button>
            <button type="button" onclick="openShopFilterDrawer()" class="furnihub-icon-pill <?php echo $mobile_filter_badge > 0 ? 'is-active' : ''; ?>" aria-label="Filter Produk" title="Filter">
                <i class="fa-solid fa-sliders text-xs"></i>
                <?php if ( $mobile_filter_badge > 0 ) : ?>
                    <span class="furnihub-pill-badge"><?php echo $mobile_filter_badge; ?></span>
                <?php endif; ?>
            </button>
        </div>
    </div>

    <!-- Filter & Sort Chips Aktif (Hanya Muncul Saat Ada Harga/Pencarian/Urutan Aktif) -->
    <?php if ( $has_mobile_active_chips ) : ?>
    <div class="lg:hidden mb-2 flex items-center gap-1.5 overflow-x-auto py-0.5 no-scrollbar text-xs">
        <span class="text-gray-400 font-medium shrink-0">Aktif:</span>

        <?php if ( $is_sort_active && isset( $orderby_options[ $selected_orderby ] ) ) : ?>
            <a href="<?php echo esc_url( remove_query_arg( array( 'orderby', 'paged' ) ) ); ?>" class="inline-flex items-center gap-1.5 bg-primary-50 border border-primary-200 text-primary-800 px-2.5 py-1 rounded-full font-medium shrink-0">
                <span><?php echo esc_html( $orderby_options[ $selected_orderby ] ); ?></span>
                <i class="fa-solid fa-xmark text-[10px]"></i>
            </a>
        <?php endif; ?>

        <?php if ( $has_price_filter ) : 
            $price_clean_url = remove_query_arg( array('min_price', 'max_price', 'paged') );
        ?>
            <a href="<?php echo esc_url($price_clean_url); ?>" class="inline-flex items-center gap-1.5 bg-amber-50 border border-amber-200 text-amber-800 px-2.5 py-1 rounded-full font-medium shrink-0">
                <span>Rp <?php echo esc_html($current_min_price ?: '0'); ?> - <?php echo esc_html($current_max_price ?: '∞'); ?></span>
                <i class="fa-solid fa-xmark text-[10px]"></i>
            </a>
        <?php endif; ?>

        <?php if ( ! empty($search_query) ) : ?>
            <a href="<?php echo esc_url( remove_query_arg( array('s', 'post_type', 'paged') ) ); ?>" class="inline-flex items-center gap-1.5 bg-gray-100 border border-gray-200 text-gray-700 px-2.5 py-1 rounded-full font-medium shrink-0">
                <span>"<?php echo esc_html($search_query); ?>"</span>
                <i class="fa-solid fa-xmark text-[10px]"></i>
            </a>
        <?php endif; ?>

        <a href="<?php echo esc_url( $form_action_url ); ?>" class="text-xs text-red-600 hover:underline shrink-0 font-semibold px-1">
            Reset
        </a>
    </div>
    <?php endif; ?>

    <div class="flex flex-col lg:flex-row gap-8">
        
        <!-- Sidebar / Filters (HANYA TAMPIL DI DESKTOP PC lg:) -->
        <aside class="hidden lg:block lg:w-64 flex-shrink-0">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 sticky top-20">
                
                <!-- Pencarian Desktop (Sidebar) -->
                <div class="mb-6">
                    <form action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" class="relative">
                        <input type="hidden" name="post_type" value="product" />
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fa-solid fa-search text-gray-400"></i>
                        </div>
                        <input type="text" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" class="block w-full pl-10 pr-3 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500 text-sm transition" placeholder="Cari furnitur...">
                    </form>
                </div>

                <div class="flex justify-between items-center mb-5">
                    <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <i class="fa-solid fa-sliders text-primary-600 text-sm"></i>
                        Filter Produk
                    </h2>
                    <?php if ( $active_filter_count > 0 ) : ?>
                        <a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); ?>" class="text-xs text-primary-600 hover:text-primary-700 font-medium">Reset Semua</a>
                    <?php endif; ?>
                </div>

                <!-- Kategori -->
                <div class="mb-6">
                    <h3 class="text-xs font-bold text-gray-800 mb-2.5 uppercase tracking-wider flex items-center justify-between">
                        <span>Kategori Ruangan</span>
                        <?php if ( is_product_category() ) : ?>
                            <a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); ?>" class="text-xs text-primary-600 hover:underline normal-case font-normal">Semua</a>
                        <?php endif; ?>
                    </h3>

                    <!-- Quick Search Kategori Desktop -->
                    <div class="relative mb-2.5">
                        <input type="text" id="furnihub-filter-cat-search" placeholder="Cari kategori..." class="w-full pl-8 pr-3 py-1.5 text-xs bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500 text-gray-700 transition-colors" autocomplete="off">
                        <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-gray-400 text-xs"></i>
                    </div>

                    <!-- Scrollable Container Kategori -->
                    <div id="furnihub-cat-filter-list" class="space-y-1 max-h-56 overflow-y-auto pr-1.5 custom-scrollbar">
                        <?php
                        if ( ! empty( $product_categories ) && ! is_wp_error( $product_categories ) ) :
                            foreach ( $product_categories as $category ) :
                                $is_current = is_product_category( $category->slug );
                                
                                if ( function_exists('furnihub_get_category_product_count') ) {
                                    $cat_count = furnihub_get_category_product_count( $category->term_id );
                                } elseif ( isset( $all_cat_counts[$category->term_id] ) ) {
                                    $cat_count = $all_cat_counts[$category->term_id];
                                } else {
                                    $cat_count = (int) $category->count;
                                }
                        ?>
                            <label class="cat-filter-item flex items-center justify-between cursor-pointer group text-xs sm:text-sm rounded-lg px-2 py-1.5 transition-colors <?php echo $is_current ? 'bg-primary-50 font-bold text-primary-800' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>" data-name="<?php echo esc_attr( strtolower( $category->name ) ); ?>" onclick="window.location.href='<?php echo esc_url( get_term_link( $category ) ); ?>'">
                                <div class="flex items-center min-w-0 pr-2">
                                    <input type="checkbox" <?php checked( $is_current ); ?> class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-4 w-4 pointer-events-none shrink-0">
                                    <span class="ml-2.5 truncate <?php echo $is_current ? 'text-primary-800' : 'text-gray-700 group-hover:text-primary-600'; ?>">
                                        <?php echo esc_html( $category->name ); ?>
                                    </span>
                                </div>
                                <span class="text-xs px-1.5 py-0.5 rounded-full shrink-0 <?php echo $cat_count > 0 ? 'bg-primary-100/70 text-primary-700 font-bold' : 'text-gray-400 font-normal'; ?>">
                                    (<?php echo esc_html( $cat_count ); ?>)
                                </span>
                            </label>
                        <?php 
                            endforeach;
                        endif;
                        ?>
                        <p id="furnihub-no-cat-found" class="text-xs text-gray-400 italic py-2 text-center hidden">Kategori tidak ditemukan</p>
                    </div>
                </div>

                <!-- Rentang Harga Desktop -->
                <form method="get" action="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); ?>">
                    <?php if ( is_search() ) : ?>
                        <input type="hidden" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" />
                        <input type="hidden" name="post_type" value="product" />
                    <?php endif; ?>
                    <div class="mb-4 pt-4 border-t border-gray-100">
                        <h3 class="text-xs font-bold text-gray-800 mb-3 uppercase tracking-wider">Harga (Rp)</h3>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="min-price" class="sr-only">Minimal</label>
                                <input type="number" name="min_price" id="min-price" value="<?php echo isset($_GET['min_price']) ? esc_attr($_GET['min_price']) : ''; ?>" class="w-full border-gray-200 rounded-lg shadow-2xs focus:ring-primary-500 focus:border-primary-500 text-xs text-gray-600 p-2 border" placeholder="Min">
                            </div>
                            <div>
                                <label for="max-price" class="sr-only">Maksimal</label>
                                <input type="number" name="max_price" id="max-price" value="<?php echo isset($_GET['max_price']) ? esc_attr($_GET['max_price']) : ''; ?>" class="w-full border-gray-200 rounded-lg shadow-2xs focus:ring-primary-500 focus:border-primary-500 text-xs text-gray-600 p-2 border" placeholder="Max">
                            </div>
                        </div>
                        <button type="submit" class="w-full mt-3 bg-gray-900 hover:bg-gray-800 text-white text-xs py-2 rounded-lg font-medium transition shadow-2xs">Terapkan Harga</button>
                    </div>
                </form>

            </div>
        </aside>

        <!-- Product Listing -->
        <div class="flex-1 min-w-0">

            <?php
            // === H1 DINAMIS UNTUK HALAMAN KATEGORI PRODUK (SEO KRITIS) ===
            // Halaman Shop sudah punya H1 di hero banner di atas.
            // Halaman Kategori Produk HARUS punya H1 yang mengandung kata kunci kategori.
            if ( is_product_category() && $current_cat_term ) :
                $cat_title       = $current_cat_term->name;
                $cat_description = $current_cat_term->description;
                $cat_count_total = function_exists('furnihub_get_category_product_count')
                    ? furnihub_get_category_product_count( $current_cat_term->term_id )
                    : (int) $current_cat_term->count;
            ?>
            <div class="furnihub-cat-header">
                <!-- Breadcrumb Kategori Produk (Hanya Tablet & Desktop) -->
                <nav class="hidden sm:flex text-xs text-gray-400 mb-2 overflow-x-auto no-scrollbar whitespace-nowrap" aria-label="Breadcrumb">
                    <ol class="inline-flex items-center gap-1">
                        <li><a href="<?php echo home_url(); ?>" class="hover:text-primary-600 transition">Beranda</a></li>
                        <li class="text-gray-300">/</li>
                        <li><a href="<?php echo esc_url( class_exists('WooCommerce') ? wc_get_page_permalink('shop') : home_url('/shop/') ); ?>" class="hover:text-primary-600 transition">Semua Produk</a></li>
                        <li class="text-gray-300">/</li>
                        <li class="text-primary-600 font-semibold" aria-current="page"><?php echo esc_html($cat_title); ?></li>
                    </ol>
                </nav>
                <div class="furnihub-cat-header-row">
                    <!-- H1 Kategori — Elemen SEO On-Page Terpenting -->
                    <h1 class="text-base sm:text-2xl font-extrabold text-gray-900 tracking-tight leading-tight sm:mb-1">
                        <?php echo esc_html($cat_title); ?>
                    </h1>
                    <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500 shrink-0">
                        <span><?php echo number_format($cat_count_total); ?> produk<span class="hidden sm:inline"> tersedia</span></span>
                        <?php if ( ! empty($cat_description) ) : ?>
                            <span class="hidden sm:inline text-gray-300">|</span>
                            <span class="hidden sm:inline text-gray-500 max-w-lg"><?php echo esc_html( wp_trim_words($cat_description, 18, '...') ); ?></span>
                        <?php else: ?>
                            <span class="hidden sm:inline text-gray-300">|</span>
                            <span class="hidden sm:inline text-gray-500">Furnitur &amp; mebel berkualitas dari pengrajin terpercaya Indonesia</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Sorting & Stats bar (Hanya Desktop lg: Karena Mobile sudah ada di atas) -->
            <div class="hidden lg:flex justify-between items-center mb-6 gap-4 bg-white p-4 rounded-2xl shadow-sm border border-gray-100">
                <div class="text-sm font-medium text-gray-600">
                    <?php woocommerce_result_count(); ?>
                </div>
                <div class="flex items-center gap-2">
                    <label for="sort" class="text-sm text-gray-600 whitespace-nowrap">Urutkan:</label>
                    <div class="sorting-wrapper">
                        <?php woocommerce_catalog_ordering(); ?>
                    </div>
                </div>
            </div>

            <style>
                .sorting-wrapper select {
                    display: block; width: 100%; padding-left: 0.75rem; padding-right: 2rem; padding-top: 0.5rem; padding-bottom: 0.5rem; font-size: 0.8125rem; border-color: #e5e7eb; border-radius: 0.75rem; background-color: #ffffff; border-width: 1px; cursor: pointer; color: #1f2937; font-weight: 500; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
                }
                .sorting-wrapper select:focus {
                    outline: none; ring: 1px #22c55e; border-color: #22c55e;
                }
                .sorting-wrapper-mobile {
                    width: 100%;
                    min-width: 0;
                }
                .sorting-wrapper-mobile form.woocommerce-ordering {
                    margin: 0 !important;
                    float: none !important;
                    width: 100% !important;
                }
                .sorting-wrapper-mobile select {
                    display: block !important;
                    width: 100% !important;
                    min-width: 0 !important;
                    box-sizing: border-box !important;
                    padding-left: 0.5rem !important;
                    padding-right: 1.5rem !important;
                    padding-top: 0.625rem !important;
                    padding-bottom: 0.625rem !important;
                    font-size: 0.75rem !important;
                    line-height: 1rem !important;
                    border-color: #e5e7eb !important;
                    border-radius: 0.75rem !important;
                    background-color: #ffffff !important;
                    border-width: 1px !important;
                    cursor: pointer;
                    color: #1f2937 !important;
                    font-weight: 500 !important;
                    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
                    background-position: right 0.35rem center !important;
                    white-space: nowrap !important;
                }
                @media (min-width: 420px) {
                    .sorting-wrapper-mobile select {
                        padding-left: 0.625rem !important;
                        padding-right: 1.75rem !important;
                        font-size: 0.8125rem !important;
                    }
                }
                .sorting-wrapper-mobile select:focus {
                    outline: none !important;
                    border-color: #22c55e !important;
                    box-shadow: 0 0 0 1px #22c55e !important;
                }
            </style>

            <!-- Product Grid (Disesuaikan dengan Pengaturan Admin: 3, 4, 5, atau 6 Kolom di PC) -->
            <?php
            $shop_pc_cols = get_option('furnihub_shop_products_columns', '5');
            switch ( $shop_pc_cols ) {
                case '3':
                    $grid_cols_class = 'grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-3 xl:grid-cols-3';
                    $masonry_cols_csv = '2,2,3,3,3';
                    break;
                case '4':
                    $grid_cols_class = 'grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-4';
                    $masonry_cols_csv = '2,3,3,4,4';
                    break;
                case '6':
                    $grid_cols_class = 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6';
                    $masonry_cols_csv = '2,3,4,5,6';
                    break;
                case '5':
                default:
                    $grid_cols_class = 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4 xl:grid-cols-5';
                    $masonry_cols_csv = '2,3,4,4,5';
                    break;
            }
            $archive_thumb_cfg = function_exists('furnihub_get_thumbnail_config') ? furnihub_get_thumbnail_config() : array('box_class' => 'w-full aspect-square overflow-hidden furnihub-img-skeleton p-1.5 sm:p-2', 'is_auto' => false, 'is_masonry' => false);
            $archive_card_h = ! empty($archive_thumb_cfg['is_masonry']) ? '' : ' h-full';

            global $wp_query;
            $total_pages = isset($wp_query) ? (int)$wp_query->max_num_pages : 1;
            $current_page = max( 1, get_query_var( 'paged' ) );
            $current_cat_id = ( is_product_category() && $current_cat_term ) ? $current_cat_term->term_id : 0;
            $current_orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'date';
            ?>
            <div id="furnihub-archive-grid" class="grid <?php echo esc_attr($grid_cols_class); ?> gap-2.5 sm:gap-4"<?php echo function_exists('furnihub_get_masonry_grid_attrs') ? furnihub_get_masonry_grid_attrs($masonry_cols_csv, 'gap-2.5 sm:gap-4') : ''; ?>>
                
                <?php
                if ( have_posts() ) {
                    $archive_card_idx = 0;
                    while ( have_posts() ) {
                        the_post();
                        global $product;
                        if (!$product) continue;
                        $is_eager_card = ($archive_card_idx < 2);
                        $archive_card_idx++;

                        $seller_id = get_post_field( 'post_author', get_the_ID() );
                        $store_name = get_user_meta( $seller_id, 'store_name', true ) ?: get_the_author_meta('display_name', $seller_id);
                        $store_city = function_exists('furnihub_get_seller_city') ? furnihub_get_seller_city($seller_id) : (get_user_meta( $seller_id, 'store_city', true ) ?: 'Jepara');
                        $price = $product->get_price();
                        ?>
                        <div class="bg-white rounded-xl sm:rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition group flex flex-col<?php echo esc_attr($archive_card_h); ?> relative">
                            <!-- Wishlist Button (Gray translucent circle with white heart, berada di luar <a>) -->
                            <button type="button" aria-label="Simpan ke Favorit" class="absolute top-2 right-2 w-8 h-8 bg-gray-900/25 hover:bg-gray-900/40 backdrop-blur-sm rounded-full flex items-center justify-center text-white transition-colors z-20 focus:outline-none" onclick="this.querySelector('i').classList.toggle('fa-regular'); this.querySelector('i').classList.toggle('fa-solid'); this.querySelector('i').classList.toggle('text-red-500');">
                                <i class="fa-regular fa-heart text-xs"></i>
                            </button>

                            <a href="<?php the_permalink(); ?>" class="furnihub-card-link flex flex-col flex-grow min-w-0">
                                <!-- Image Container -->
                                <div class="relative <?php echo esc_attr($archive_thumb_cfg['box_class']); ?> rounded-t-xl sm:rounded-t-2xl">
                                    <div class="<?php echo ! empty($archive_thumb_cfg['is_auto']) ? 'block w-full' : 'flex items-center justify-center w-full h-full'; ?>">
                                        <?php
                                        if ( function_exists('furnihub_render_card_thumbnail_img') ) {
                                            furnihub_render_card_thumbnail_img( $product->get_id(), get_the_title(), 'group-hover:scale-105 transition-transform duration-300', 'text-3xl', $is_eager_card );
                                        }
                                        ?>
                                    </div>
                                    
                                    <?php if ( $product->is_on_sale() ) : ?>
                                        <span class="absolute top-2 left-2 bg-red-500 text-white text-[10px] sm:text-[11px] font-bold px-1.5 py-0.5 rounded shadow-sm z-20">Diskon</span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Content -->
                                <div class="p-2.5 sm:p-3 flex flex-col flex-grow">
                                    <!-- Title -->
                                    <h3 class="text-xs sm:text-[13px] font-semibold text-gray-900 mb-1 line-clamp-2 leading-snug group-hover:text-primary-600 transition-colors">
                                        <?php the_title(); ?>
                                    </h3>
                                    
                                    <!-- Price (High Contrast Amber) -->
                                    <div class="text-amber-700 sm:text-[15px] font-extrabold text-sm leading-tight mb-1.5">
                                        Rp<?php echo number_format((float)$price, 0, ',', '.'); ?>
                                    </div>

                                    <?php 
                                    $card_stats = function_exists('furnihub_get_product_stats') ? furnihub_get_product_stats($product->get_id()) : null;
                                    $card_rating = $card_stats ? $card_stats['rating'] : '4.8';
                                    $card_sold = $card_stats ? $card_stats['sold'] : '100+';
                                    ?>
                                    <div class="flex items-center gap-1.5 text-[11px] text-gray-600 mb-2">
                                        <i class="fa-solid fa-star text-amber-500 text-xs"></i>
                                        <span class="font-bold text-gray-800"><?php echo esc_html($card_rating); ?></span>
                                        <span class="text-gray-300">|</span>
                                        <span><?php echo esc_html($card_sold); ?> terjual</span>
                                    </div>

                                    <?php 
                                    $card_btn_text = get_option('furnihub_card_btn_text', 'Lihat Detail');
                                    $card_btn_bg = get_option('furnihub_card_btn_bg_color', '#f0fdf4');
                                    $card_btn_color = get_option('furnihub_card_btn_text_color', '#16a34a');
                                    ?>
                                    <div class="mt-auto pt-1">
                                        <span style="background-color: <?php echo esc_attr($card_btn_bg); ?> !important; color: <?php echo esc_attr($card_btn_color); ?> !important;" class="furnihub-card-cta block w-full text-center py-2 rounded-lg sm:rounded-xl text-xs font-bold transition shadow-2xs"><?php echo esc_html($card_btn_text); ?></span>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <?php
                    }
                } else {
                    echo '<div class="col-span-full py-16 text-center text-gray-500 bg-white rounded-2xl border border-gray-100 p-8 shadow-sm"><i class="fa-solid fa-box-open text-4xl mb-4 text-gray-300"></i><p class="text-base font-medium text-gray-700 mt-2">Tidak ada produk ditemukan di lokasi/kategori ini.</p><a href="' . esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ) . '" class="inline-block mt-3 text-sm text-primary-600 hover:underline font-semibold">Reset Semua Filter</a></div>';
                }
                ?>
            </div>

            <!-- Mobile & Tablet Infinite Scroll Sentinel & Loader -->
            <div id="furnihub-archive-sentinel" class="w-full py-4 flex flex-col items-center justify-center lg:hidden"
                 data-page="<?php echo esc_attr($current_page); ?>"
                 data-max="<?php echo esc_attr($total_pages); ?>"
                 data-cat="<?php echo esc_attr($current_cat_id); ?>"
                 data-search="<?php echo esc_attr($search_query); ?>"
                 data-min="<?php echo esc_attr($current_min_price); ?>"
                 data-maxprice="<?php echo esc_attr($current_max_price); ?>"
                 data-orderby="<?php echo esc_attr($current_orderby); ?>">
                 
                <?php
                if ( function_exists('furnihub_render_infinite_scroll_blocks') ) {
                    furnihub_render_infinite_scroll_blocks(
                        'furnihub-archive-loader',
                        'furnihub-archive-retry',
                        'furnihub-archive-end',
                        'grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 sm:gap-4',
                        'Semua produk dalam kategori ini sudah ditampilkan.',
                        ($total_pages <= 1)
                    );
                }
                ?>
            </div>

            <!-- Pagination Desktop (Tetap Tampil di PC/Laptop, Disembunyikan di HP & Tablet) -->
            <div class="mt-12 mb-8 hidden lg:flex justify-center">
                <nav class="furnihub-pagination" aria-label="Pagination">
                    <?php
                    echo paginate_links( array(
                        'base'         => str_replace( 999999999, '%#%', esc_url( get_pagenum_link( 999999999 ) ) ),
                        'total'        => $total_pages,
                        'current'      => $current_page,
                        'format'       => '?paged=%#%',
                        'show_all'     => false,
                        'type'         => 'plain',
                        'end_size'     => 1,
                        'mid_size'     => 2,
                        'prev_next'    => true,
                        'prev_text'    => '<i class="fa-solid fa-chevron-left text-xs mr-1"></i> Prev',
                        'next_text'    => 'Next <i class="fa-solid fa-chevron-right text-xs ml-1"></i>',
                        'before_page_number' => '',
                        'after_page_number'  => ''
                    ) );
                    ?>
                </nav>
            </div>
        </div>
    </div>
</main>

<!-- ========================================================= -->
<!-- MODAL / DRAWER FILTER PRODUK (HP & Tablet: Layar < lg)    -->
<!-- ========================================================= -->
<div id="shopFilterDrawer" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-2xs flex items-end sm:items-center justify-center hidden opacity-0 transition-opacity duration-300">
    <div id="shopFilterDrawerBox" class="bg-white w-full sm:max-w-lg max-h-[88vh] rounded-t-3xl sm:rounded-2xl shadow-2xl flex flex-col overflow-hidden transform translate-y-full sm:translate-y-0 sm:scale-95 transition-transform duration-300">
        
        <!-- Drawer Header -->
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between shrink-0 bg-white">
            <div class="flex items-center gap-3">
                <button type="button" onclick="closeShopFilterDrawer()" class="w-8 h-8 rounded-full text-gray-500 hover:text-gray-800 hover:bg-gray-100 flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-gray-900">Filter &amp; Urutkan</h3>
                    <?php if ($active_filter_count > 0) : ?>
                        <span class="bg-primary-100 text-primary-700 text-xs px-2 py-0.5 rounded-full font-bold">
                            <?php echo $active_filter_count; ?> aktif
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="<?php echo esc_url( $shop_base_url ); ?>" class="text-xs text-primary-600 hover:text-primary-700 font-semibold">
                Reset Semua
            </a>
        </div>

        <!-- Drawer Body (Scrollable Form) -->
        <form id="shopDrawerForm" method="get" action="<?php echo esc_url( $form_action_url ); ?>" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-6 custom-scrollbar">
            <?php if ( is_search() && ! empty($search_query) ) : ?>
                <input type="hidden" name="s" value="<?php echo esc_attr($search_query); ?>" />
                <input type="hidden" name="post_type" value="product" />
            <?php endif; ?>

            <!-- 1. Urutkan Produk (Di dalam Modal Filter ala Tokopedia) -->
            <div>
                <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-2.5">Urutkan</h4>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ( $orderby_options as $order_key => $order_label ) :
                        $order_id = 'drawer-orderby-' . sanitize_html_class( $order_key );
                    ?>
                        <div>
                            <input type="radio" id="<?php echo esc_attr( $order_id ); ?>" name="orderby" value="<?php echo esc_attr( $order_key ); ?>" <?php checked( $selected_orderby, $order_key ); ?> class="hidden furnihub-sort-pill-input">
                            <label for="<?php echo esc_attr( $order_id ); ?>" class="furnihub-sort-pill-label">
                                <?php echo esc_html( $order_label ); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2. Kategori Ruangan -->
            <div class="pt-4 border-t border-gray-100">
                <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-2.5 flex items-center justify-between">
                    <span>Kategori Ruangan</span>
                    <?php if ( $is_cat_active ) : ?>
                        <a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); ?>" class="text-xs text-primary-600 font-normal">Hapus Kategori</a>
                    <?php endif; ?>
                </h4>

                <!-- Drawer Quick Search Kategori -->
                <div class="relative mb-2.5">
                    <input type="text" id="furnihub-drawer-cat-search" placeholder="Cari kategori..." class="w-full pl-8 pr-3 py-2 text-xs bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-500 text-gray-700 transition-colors" autocomplete="off">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400 text-xs"></i>
                </div>

                <div id="furnihub-drawer-cat-list" class="space-y-1 max-h-48 overflow-y-auto pr-1 custom-scrollbar">
                    <?php
                    if ( ! empty( $product_categories ) && ! is_wp_error( $product_categories ) ) :
                        foreach ( $product_categories as $category ) :
                            $is_current = is_product_category( $category->slug );
                            
                            if ( function_exists('furnihub_get_category_product_count') ) {
                                $cat_count = furnihub_get_category_product_count( $category->term_id );
                            } elseif ( isset( $all_cat_counts[$category->term_id] ) ) {
                                $cat_count = $all_cat_counts[$category->term_id];
                            } else {
                                $cat_count = (int) $category->count;
                            }
                    ?>
                        <label class="drawer-cat-item flex items-center justify-between cursor-pointer group text-xs sm:text-sm rounded-xl px-2.5 py-2 transition-colors <?php echo $is_current ? 'bg-primary-50 font-bold text-primary-800' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'; ?>" data-name="<?php echo esc_attr( strtolower( $category->name ) ); ?>" onclick="window.location.href='<?php echo esc_url( get_term_link( $category ) ); ?>'">
                            <div class="flex items-center min-w-0 pr-2">
                                <input type="checkbox" <?php checked( $is_current ); ?> class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-4 w-4 pointer-events-none shrink-0">
                                <span class="ml-2.5 truncate <?php echo $is_current ? 'text-primary-800' : 'text-gray-700'; ?>">
                                    <?php echo esc_html( $category->name ); ?>
                                </span>
                            </div>
                            <span class="text-xs px-2 py-0.5 rounded-full shrink-0 <?php echo $cat_count > 0 ? 'bg-primary-100 text-primary-700 font-bold' : 'text-gray-400 font-normal'; ?>">
                                (<?php echo esc_html( $cat_count ); ?>)
                            </span>
                        </label>
                    <?php 
                        endforeach;
                    endif;
                    ?>
                    <p id="furnihub-drawer-no-cat" class="text-xs text-gray-400 italic py-2 text-center hidden">Kategori tidak ditemukan</p>
                </div>
            </div>

            <!-- 2. Rentang Harga -->
            <div class="pt-4 border-t border-gray-100">
                <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-2.5">Rentang Harga (Rp)</h4>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-1">Harga Minimum</label>
                        <input type="number" name="min_price" value="<?php echo esc_attr($current_min_price); ?>" class="w-full border-gray-200 rounded-xl shadow-2xs focus:ring-primary-500 focus:border-primary-500 text-xs text-gray-700 p-2.5 border" placeholder="Min">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-1">Harga Maksimum</label>
                        <input type="number" name="max_price" value="<?php echo esc_attr($current_max_price); ?>" class="w-full border-gray-200 rounded-xl shadow-2xs focus:ring-primary-500 focus:border-primary-500 text-xs text-gray-700 p-2.5 border" placeholder="Max">
                    </div>
                </div>
            </div>

            <!-- Sticky Actions in Form -->
            <div class="pt-4 border-t border-gray-100 flex items-center gap-3">
                <button type="button" onclick="closeShopFilterDrawer()" class="flex-1 py-3 px-4 border border-gray-200 hover:bg-gray-50 text-gray-700 font-semibold rounded-xl text-xs sm:text-sm transition text-center">
                    Batal
                </button>
                <button type="submit" class="flex-2 py-3 px-4 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-xs sm:text-sm transition shadow-md text-center">
                    Terapkan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- QUICK SORT BOTTOM SHEET (Tombol ⇅ ala Tokopedia)          -->
<!-- ========================================================= -->
<div id="shopSortSheet" class="hidden furnihub-sort-sheet" role="dialog" aria-modal="true" aria-label="Urutkan Produk">
    <div id="shopSortSheetBox" class="furnihub-sort-sheet-box">
        <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-base font-bold text-gray-900">Urutkan</h3>
            <button type="button" onclick="closeShopSortSheet()" class="w-8 h-8 rounded-full text-gray-500 hover:text-gray-800 hover:bg-gray-100 flex items-center justify-center transition" aria-label="Tutup Urutkan">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="p-3 space-y-1">
            <?php foreach ( $orderby_options as $order_key => $order_label ) :
                $is_curr_sort = ( $selected_orderby === $order_key );
                $sort_url = add_query_arg( 'orderby', $order_key, remove_query_arg( 'paged' ) );
            ?>
                <a href="<?php echo esc_url( $sort_url ); ?>" class="flex items-center justify-between px-3.5 py-3 rounded-xl text-sm transition <?php echo $is_curr_sort ? 'bg-primary-50 text-primary-700 font-bold' : 'text-gray-700 hover:bg-gray-50 font-medium'; ?>">
                    <span><?php echo esc_html( $order_label ); ?></span>
                    <?php if ( $is_curr_sort ) : ?>
                        <i class="fa-solid fa-circle-check text-primary-600 text-base"></i>
                    <?php else : ?>
                        <span class="w-4 h-4 rounded-full border border-gray-300 inline-block"></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar {
        width: 5px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }
    .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>

<script>
    function openShopFilterDrawer(section) {
        const modal = document.getElementById('shopFilterDrawer');
        const box = document.getElementById('shopFilterDrawerBox');
        if (!modal || !box) return;

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            box.classList.remove('translate-y-full');
            box.classList.remove('sm:scale-95');

            if (section === 'category') {
                const catSearch = document.getElementById('furnihub-drawer-cat-search');
                if (catSearch) {
                    catSearch.focus();
                }
            }
        }, 10);
    }

    function closeShopFilterDrawer() {
        const modal = document.getElementById('shopFilterDrawer');
        const box = document.getElementById('shopFilterDrawerBox');
        if (!modal || !box) return;

        modal.classList.add('opacity-0');
        box.classList.add('translate-y-full');
        box.classList.add('sm:scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }, 300);
    }

    function openShopSortSheet() {
        const sheet = document.getElementById('shopSortSheet');
        if (!sheet) return;
        sheet.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(() => {
            sheet.classList.add('is-open');
        }, 10);
    }

    function closeShopSortSheet() {
        const sheet = document.getElementById('shopSortSheet');
        if (!sheet || sheet.classList.contains('hidden')) return;
        sheet.classList.remove('is-open');
        document.body.style.overflow = '';
        setTimeout(() => {
            sheet.classList.add('hidden');
        }, 280);
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Close sort sheet on backdrop click or Escape
        const sortSheet = document.getElementById('shopSortSheet');
        if (sortSheet) {
            sortSheet.addEventListener('click', function(e) {
                if (e.target === sortSheet) {
                    closeShopSortSheet();
                }
            });
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeShopSortSheet();
                closeShopFilterDrawer();
            }
        });
        // Auto-open jika ada parameter ?open_cat=1 atau hash #kategori
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('open_cat') === '1' || window.location.hash === '#kategori') {
            setTimeout(() => {
                openShopFilterDrawer('category');
            }, 100);
        }

        // Close modal when clicking backdrop
        const filterModal = document.getElementById('shopFilterDrawer');
        if (filterModal) {
            filterModal.addEventListener('click', function(e) {
                if (e.target === filterModal) {
                    closeShopFilterDrawer();
                }
            });
        }

        // Live category search in Desktop sidebar
        const searchInput = document.getElementById('furnihub-filter-cat-search');
        const catList = document.getElementById('furnihub-cat-filter-list');
        const noFoundMsg = document.getElementById('furnihub-no-cat-found');

        if (searchInput && catList) {
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                const items = catList.querySelectorAll('.cat-filter-item');
                let visibleCount = 0;

                items.forEach(function(item) {
                    const name = item.getAttribute('data-name') || '';
                    if (name.includes(query)) {
                        item.style.display = 'flex';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });

                if (noFoundMsg) {
                    noFoundMsg.classList.toggle('hidden', visibleCount > 0);
                }
            });
        }

        // Live category search in Mobile Drawer
        const drawerCatInput = document.getElementById('furnihub-drawer-cat-search');
        const drawerCatList = document.getElementById('furnihub-drawer-cat-list');
        const drawerNoCatMsg = document.getElementById('furnihub-drawer-no-cat');

        if (drawerCatInput && drawerCatList) {
            drawerCatInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                const items = drawerCatList.querySelectorAll('.drawer-cat-item');
                let visibleCount = 0;

                items.forEach(function(item) {
                    const name = item.getAttribute('data-name') || '';
                    if (name.includes(query)) {
                        item.style.display = 'flex';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });

                if (drawerNoCatMsg) {
                    drawerNoCatMsg.classList.toggle('hidden', visibleCount > 0);
                }
            });
        }

        // ========================================================
        // INFINITE SCROLL OTOMATIS DI HP & TABLET (< 1024px)
        // ========================================================
        if (typeof window.furnihubInitInfiniteScroll === 'function') {
            window.furnihubInitInfiniteScroll({
                sentinelId: 'furnihub-archive-sentinel',
                gridId: 'furnihub-archive-grid',
                loaderId: 'furnihub-archive-loader',
                retryId: 'furnihub-archive-retry',
                endId: 'furnihub-archive-end',
                ajaxUrl: '<?php echo esc_url(admin_url("admin-ajax.php")); ?>',
                onlyMobile: true,
                buildPayload: function(nextPage, sentinel) {
                    const formData = new FormData();
                    formData.append('action', 'furnihub_load_more_archive');
                    formData.append('page', nextPage);
                    formData.append('cat_id', sentinel.getAttribute('data-cat') || '0');
                    formData.append('search', sentinel.getAttribute('data-search') || '');
                    formData.append('min_price', sentinel.getAttribute('data-min') || '');
                    formData.append('max_price', sentinel.getAttribute('data-maxprice') || '');
                    formData.append('orderby', sentinel.getAttribute('data-orderby') || 'date');
                    return formData;
                }
            });
        }
    });
</script>

<?php get_footer(); ?>
