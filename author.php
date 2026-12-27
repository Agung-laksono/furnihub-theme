<?php
/**
 * Template Name: Author / Seller Profile
 * Halaman publik profil toko penjual menggunakan author archive WordPress
 * URL otomatis: /author/username/
 */

get_header();

// Ambil data seller dari objek query WordPress saat ini
$seller = get_queried_object();

if ( !$seller || !isset($seller->ID) ) {
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    nocache_headers();
    include( get_query_template( '404' ) );
    exit;
}

$seller_id = $seller->ID;

$site_logo_val = get_option('furnihub_footer_logo_icon', 'fa-couch');
$is_site_logo_url = filter_var($site_logo_val, FILTER_VALIDATE_URL) || strpos($site_logo_val, 'http') === 0 || strpos($site_logo_val, '/') === 0;
$site_brand_name = get_option('furnihub_footer_logo_text', '');

$store_name = get_user_meta($seller_id, 'store_name', true);
if ( empty($store_name) ) {
    $store_name = ! empty($site_brand_name) ? $site_brand_name : $seller->display_name;
}

$store_desc = get_user_meta($seller_id, 'store_description', true) ?: 'Dapatkan koleksi furnitur berkualitas tinggi langsung dari pengrajin lokal terpercaya dengan garansi keaslian kayu solid.';
$store_city = get_user_meta($seller_id, 'store_city', true);
$store_province = get_user_meta($seller_id, 'store_province', true);
$store_phone = get_user_meta($seller_id, 'store_phone', true);
$store_banner = get_user_meta($seller_id, 'store_banner_url', true);
$store_avatar = get_user_meta($seller_id, 'store_avatar_url', true);
if ( empty($store_avatar) && $is_site_logo_url ) {
    $store_avatar = $site_logo_val;
}
$location = trim($store_city . ($store_province ? ', ' . $store_province : ''));

// Count products
$product_count = count_user_posts($seller_id, 'product');

// Total terjual seller
global $wpdb;
$seller_total_sold = (int) $wpdb->get_var($wpdb->prepare("
    SELECT SUM(CAST(pm.meta_value AS UNSIGNED))
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
    WHERE p.post_author = %d
      AND p.post_type = 'product'
      AND p.post_status = 'publish'
      AND pm.meta_key = 'total_sales'
", $seller_id));

// Clean WhatsApp number
$wa_number = '';
if ($store_phone) {
    $clean_p = preg_replace('/[^0-9]/', '', $store_phone);
    if (!empty($clean_p)) {
        if (substr($clean_p, 0, 1) == '0') {
            $wa_number = '62' . substr($clean_p, 1);
        } else {
            $wa_number = $clean_p;
        }
    }
}

// Fetch all product IDs by this seller to extract active categories and total count
$seller_product_ids = get_posts(array(
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'author'         => $seller_id,
    'posts_per_page' => -1,
    'fields'         => 'ids',
));
$total_seller_products = count($seller_product_ids);

// Fetch categories dynamically for this seller's products only
$seller_categories = array();
if ( ! empty($seller_product_ids) ) {
    $terms = wp_get_object_terms( $seller_product_ids, 'product_cat', array(
        'orderby' => 'name',
        'order'   => 'ASC',
    ) );
    if ( ! is_wp_error($terms) && ! empty($terms) ) {
        $unique_cats = array();
        foreach ( $terms as $cat ) {
            if ( $cat->slug !== 'uncategorized' && ! isset($unique_cats[$cat->term_id]) ) {
                $cat_prod_count = 0;
                foreach ($seller_product_ids as $pid) {
                    if (has_term($cat->term_id, 'product_cat', $pid)) {
                        $cat_prod_count++;
                    }
                }
                $cat->seller_count = $cat_prod_count;
                $thumb_id = get_term_meta( $cat->term_id, 'thumbnail_id', true );
                $cat->image_url = $thumb_id ? wp_get_attachment_thumb_url( $thumb_id ) : '';
                $unique_cats[$cat->term_id] = $cat;
            }
        }
        $seller_categories = array_values($unique_cats);
    }
}

// URL parameters for filtering & sorting
$paged          = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;
$current_filter = isset($_GET['filter']) ? sanitize_text_field($_GET['filter']) : '';
$current_cat    = isset($_GET['cat']) ? sanitize_text_field($_GET['cat']) : '';
$current_sort   = isset($_GET['sort']) ? sanitize_text_field($_GET['sort']) : 'terbaru';

$base_url = get_author_posts_url( $seller_id );

// Query args for products
$query_args = array(
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'author'         => $seller_id,
    'posts_per_page' => 20,
    'paged'          => $paged,
);

// Filter: Category / Diskon / Terjual / Preorder
if ( ! empty($current_cat) ) {
    $query_args['tax_query'] = array(
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => $current_cat,
        ),
    );
} elseif ( $current_filter === 'diskon' ) {
    $product_ids_on_sale = wc_get_product_ids_on_sale();
    $query_args['post__in'] = !empty($product_ids_on_sale) ? $product_ids_on_sale : array(0);
} elseif ( $current_filter === 'terjual' ) {
    $query_args['meta_query'] = array(
        array(
            'key'     => 'total_sales',
            'value'   => 0,
            'compare' => '>',
            'type'    => 'NUMERIC',
        ),
    );
} elseif ( $current_filter === 'preorder' ) {
    $query_args['meta_query'] = array(
        'relation' => 'OR',
        array(
            'key'     => '_backorders',
            'value'   => array('yes', 'notify'),
            'compare' => 'IN',
        ),
        array(
            'key'     => '_furnihub_is_preorder',
            'value'   => '1',
            'compare' => '=',
        ),
    );
}

// Sorting
if ( $current_sort === 'harga_rendah' ) {
    $query_args['meta_key'] = '_price';
    $query_args['orderby']  = 'meta_value_num';
    $query_args['order']    = 'ASC';
} elseif ( $current_sort === 'harga_tinggi' ) {
    $query_args['meta_key'] = '_price';
    $query_args['orderby']  = 'meta_value_num';
    $query_args['order']    = 'DESC';
} elseif ( $current_sort === 'terlaris' ) {
    $query_args['meta_key'] = 'total_sales';
    $query_args['orderby']  = 'meta_value_num';
    $query_args['order']    = 'DESC';
} else {
    $query_args['orderby']  = 'date';
    $query_args['order']    = 'DESC';
}

$seller_products_query = new WP_Query( $query_args );
$shown_products_count = $seller_products_query->found_posts;

// Active label
$current_label = 'Semua Produk';
if ( ! empty($current_cat) ) {
    $active_term = get_term_by('slug', $current_cat, 'product_cat');
    if ($active_term) $current_label = $active_term->name;
} elseif ( $current_filter === 'diskon' ) {
    $current_label = 'Diskon';
} elseif ( $current_filter === 'terjual' ) {
    $current_label = 'Produk Terjual';
} elseif ( $current_filter === 'preorder' ) {
    $current_label = 'Preorder';
}

$is_all_active     = empty($current_filter) && empty($current_cat);
$is_diskon_active  = ($current_filter === 'diskon');
$is_terjual_active = ($current_filter === 'terjual');
$is_preorder_active= ($current_filter === 'preorder');
?>

    <!-- ========================================================= -->
    <!-- ATURAN DISPLAY RESPONSIVE: PC (Gambar 1) vs HP & Tablet (Gambar 2) -->
    <!-- ========================================================= -->
    <style>
        /* DESKTOP PC (>= 1024px): 100% Persis Gambar 1 */
        @media (min-width: 1024px) {
            .furnihub-author-pc {
                display: block !important;
            }
            .furnihub-author-pc-flex {
                display: flex !important;
            }
            .furnihub-author-mobile,
            .furnihub-author-mobile-flex,
            .furnihub-author-bottom-nav {
                display: none !important;
            }
            #product-container {
                display: grid !important;
                grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
            }
            .furnihub-author-main {
                padding-bottom: 2rem !important;
            }
        }

        /* HP & TABLET (< 1024px): Gambar 2 + Menu Navigasi Bawah */
        @media (max-width: 1023px) {
            .furnihub-author-pc,
            .furnihub-author-pc-flex {
                display: none !important;
            }
            .furnihub-author-mobile {
                display: block !important;
            }
            .furnihub-author-mobile-flex {
                display: flex !important;
            }
            .furnihub-author-bottom-nav {
                display: block !important;
            }
            .furnihub-author-main {
                padding-bottom: 5rem !important;
            }
        }
    </style>

    <!-- ======================================================== -->
    <!-- 1. HEADER KHUSUS DESKTOP PC (Persis Gambar 1)             -->
    <!-- ======================================================== -->
    <div class="furnihub-author-pc bg-white border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            
            <!-- Banner Hijau Toko -->
            <div class="w-full h-48 xl:h-56 rounded-2xl overflow-hidden relative bg-[#15803d]">
                <?php if ($store_banner) : ?>
                    <img src="<?php echo esc_url($store_banner); ?>" class="absolute inset-0 w-full h-full object-cover">
                <?php else : ?>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <i class="fa-solid fa-couch text-white/25 text-7xl"></i>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Profile Info Overlapping Banner -->
            <div class="px-6 pb-2 relative z-10">
                <div class="flex items-end justify-between gap-4">
                    
                    <!-- Avatar & Info Toko -->
                    <div class="flex items-end gap-5">
                        <div class="-mt-14 w-28 h-28 rounded-2xl border-4 border-white bg-white shadow-md overflow-hidden flex-shrink-0 flex items-center justify-center p-2">
                            <?php if ($store_avatar) : ?>
                                <img src="<?php echo esc_url($store_avatar); ?>" alt="<?php echo esc_attr($store_name); ?>" class="max-w-full max-h-full object-contain">
                            <?php else : ?>
                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($store_name); ?>&background=16a34a&color=fff&size=256" alt="<?php echo esc_attr($store_name); ?>" class="w-full h-full object-cover rounded-xl">
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-2">
                            <div class="flex items-center gap-2 mb-1">
                                <h1 class="text-2xl font-bold text-gray-900"><?php echo esc_html($store_name); ?></h1>
                                <span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wide flex items-center gap-1">
                                    <i class="fa-solid fa-circle-check"></i> TERVERIFIKASI
                                </span>
                            </div>
                            <?php if ($location) : ?>
                            <p class="text-gray-600 text-xs flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-[#16a34a]"></i> <?php echo esc_html($location); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tombol Chat Penjual PC -->
                    <div class="mb-2">
                        <?php if (!empty($wa_number)) : ?>
                        <a href="https://wa.me/<?php echo esc_attr($wa_number); ?>?text=Halo%20<?php echo urlencode($store_name); ?>,%20saya%20tertarik%20dengan%20produk%20di%20toko%20Anda" target="_blank" class="bg-[#16a34a] hover:bg-[#15803d] text-white px-6 py-2.5 rounded-xl font-bold text-sm transition flex items-center gap-2 shadow-xs">
                            <i class="fa-brands fa-whatsapp text-lg"></i> Chat Penjual
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Stats Bar PC (Penilaian, Bergabung, Produk, Respon Chat) -->
            <div class="grid grid-cols-4 gap-4 py-4 mt-3 border-t border-gray-100 text-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-amber-50 text-amber-500 flex items-center justify-center text-base">
                        <i class="fa-solid fa-star"></i>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400 font-bold uppercase tracking-wider">PENILAIAN</p>
                        <p class="font-bold text-gray-900">4.9</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-base">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400 font-bold uppercase tracking-wider">BERGABUNG</p>
                        <p class="font-bold text-gray-900"><?php echo date('M Y', strtotime($seller->user_registered)); ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-green-50 text-green-600 flex items-center justify-center text-base">
                        <i class="fa-solid fa-box-open"></i>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400 font-bold uppercase tracking-wider">PRODUK</p>
                        <p class="font-bold text-gray-900"><?php echo $product_count; ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center text-base">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400 font-bold uppercase tracking-wider">RESPON CHAT</p>
                        <p class="font-bold text-gray-900">Cepat</p>
                    </div>
                </div>
            </div>

        </div>
    </div>


    <!-- ======================================================== -->
    <!-- 2. HEADER KHUSUS HP & TABLET (Sesuai Gambar 1)             -->
    <!-- ======================================================== -->
    <div class="furnihub-author-mobile bg-white border-b border-gray-100 shadow-xs">
        <div class="px-4 pt-4 pb-3">
            <!-- Profil Toko: Avatar, Nama, Badge Terverifikasi, Lokasi & Rating (Persis Gambar 1) -->
            <div class="flex items-start gap-3.5">
                <!-- Avatar Toko (Kotak Sudut Tumpul Bersih) -->
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white overflow-hidden flex-shrink-0 border border-gray-200 flex items-center justify-center p-1.5 shadow-2xs">
                    <?php if ($store_avatar) : ?>
                        <img src="<?php echo esc_url($store_avatar); ?>" alt="<?php echo esc_attr($store_name); ?>" class="max-w-full max-h-full w-auto h-auto object-contain">
                    <?php else : ?>
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($store_name); ?>&background=16a34a&color=fff&size=160" alt="<?php echo esc_attr($store_name); ?>" class="w-full h-full object-cover rounded-xl">
                    <?php endif; ?>
                </div>
                
                <!-- Info Toko (Nama, Badge, Lokasi, Rating) -->
                <div class="min-w-0 flex-1">
                    <!-- Judul Toko (Tidak terpotong) -->
                    <h1 class="text-base sm:text-lg font-bold text-gray-900 leading-snug">
                        <?php echo esc_html($store_name); ?>
                    </h1>
                    
                    <!-- Badge Terverifikasi (Tepat di Bawah Judul Toko) -->
                    <div class="mt-1">
                        <span class="bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold px-2 py-0.5 rounded-md uppercase tracking-wider inline-flex items-center gap-1 shadow-2xs">
                            <i class="fa-solid fa-circle-check text-blue-600"></i> Terverifikasi
                        </span>
                    </div>

                    <!-- Lokasi & Rating Toko (Persis Format Gambar 1) -->
                    <div class="space-y-0.5 mt-1.5 text-xs text-gray-600">
                        <?php if ($location) : ?>
                        <div class="flex items-center gap-1.5 text-gray-600">
                            <i class="fa-solid fa-location-dot text-[#16a34a] text-xs"></i>
                            <span class="truncate"><?php echo esc_html($location); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex items-center gap-1.5">
                            <i class="fa-solid fa-star text-amber-500 text-xs"></i>
                            <span class="font-bold text-gray-800">4.9</span>
                            <span class="text-gray-400 font-normal">(Rata-rata)</span>
                            <?php if ($seller_total_sold > 0) : ?>
                            <span class="text-gray-300">•</span>
                            <span class="text-gray-500"><?php echo number_format($seller_total_sold, 0, ',', '.'); ?> terjual</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi: Follow & Chat Penjual (Rapi & Mudah Ditekan di HP) -->
            <div class="flex items-center gap-2 mt-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="this.classList.toggle('bg-[#16a34a]'); this.classList.toggle('bg-gray-100'); this.classList.toggle('text-white'); this.classList.toggle('text-gray-700'); this.textContent = this.classList.contains('text-white') ? 'Mengikuti' : 'Follow';" class="flex-1 py-2 text-xs font-bold bg-[#16a34a] hover:bg-[#15803d] text-white rounded-xl transition shadow-2xs flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-user-plus text-[11px]"></i> Follow
                </button>
                <?php if (!empty($wa_number)) : ?>
                    <a href="https://wa.me/<?php echo esc_attr($wa_number); ?>?text=Halo%20<?php echo urlencode($store_name); ?>,%20saya%20tertarik%20dengan%20produk%20di%20toko%20Anda" target="_blank" class="flex-1 py-2 text-xs font-semibold border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-xl transition flex items-center justify-center gap-1.5 shadow-2xs">
                        <i class="fa-brands fa-whatsapp text-green-600 text-sm"></i> Chat Penjual
                    </a>
                <?php endif; ?>
            </div>

            <!-- Detail Info Kepercayaan (Chat Dibalas & Lama Berjualan) -->
            <div class="flex items-center gap-2.5 text-[11px] text-gray-400 mt-2 pt-2 border-t border-gray-50 flex-wrap">
                <span class="inline-flex items-center gap-1">
                    <i class="fa-solid fa-bolt text-gray-400"></i> ± 60 mnt dibalas
                </span>
                <span class="text-gray-300">•</span>
                <span class="inline-flex items-center gap-1">
                    <i class="fa-solid fa-store text-gray-400"></i> 1 th berjualan
                </span>
                <span class="text-gray-300">•</span>
                <span class="inline-flex items-center gap-1">
                    <i class="fa-solid fa-box text-gray-400"></i> <?php echo esc_html($total_seller_products); ?> produk
                </span>
            </div>
        </div>
    </div>


    <!-- ======================================================== -->
    <!-- 3. KONTEN UTAMA: LAYOUT DUAL (PC vs MOBILE/TABLET)      -->
    <!-- ======================================================== -->
    <main class="furnihub-author-main max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex-grow w-full">
        
        <!-- Filter & Sorting Pills Bar (Hanya tampil di HP & Tablet) -->
        <div class="furnihub-author-mobile-flex items-center gap-2 overflow-x-auto hide-scrollbar pb-3 mb-2 pt-1">
            <button type="button" onclick="openEtalaseModal()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-gray-300 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-50 transition shadow-2xs whitespace-nowrap">
                <i class="fa-solid fa-sliders text-[11px]"></i> Filter
            </button>

            <div class="relative shrink-0">
                <select onchange="location = this.value;" class="appearance-none inline-flex items-center gap-1 pl-3 pr-6 py-1.5 rounded-full border border-gray-300 bg-white text-gray-700 text-xs font-semibold hover:bg-gray-50 transition shadow-2xs cursor-pointer focus:outline-none focus:ring-1 focus:ring-[#16a34a]">
                    <?php
                    $sort_options = array(
                        'terbaru'      => 'Terbaru',
                        'terlaris'     => 'Paling Laris',
                        'harga_rendah' => 'Harga Terendah',
                        'harga_tinggi' => 'Harga Tertinggi',
                    );
                    foreach ( $sort_options as $s_key => $s_label ) :
                        $opt_url = add_query_arg('sort', $s_key);
                    ?>
                        <option value="<?php echo esc_url($opt_url); ?>" <?php selected($current_sort, $s_key); ?>>
                            <?php echo esc_html($s_label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-1.5 text-gray-500">
                    <i class="fa-solid fa-chevron-down text-[9px]"></i>
                </div>
            </div>

            <button type="button" onclick="openEtalaseModal()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border <?php echo (!empty($current_cat) || !empty($current_filter)) ? 'border-[#16a34a] bg-green-50 text-[#16a34a]' : 'border-gray-300 bg-white text-gray-700'; ?> text-xs font-semibold hover:bg-gray-50 transition shadow-2xs whitespace-nowrap">
                <span><?php echo esc_html(!empty($current_cat) || !empty($current_filter) ? $current_label : 'Etalase Toko'); ?></span>
                <i class="fa-solid fa-chevron-down text-[9px]"></i>
            </button>

            <a href="<?php echo esc_url($base_url); ?>" class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition <?php echo $is_all_active ? 'bg-[#16a34a] text-white shadow-2xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                Semua Produk
            </a>
            <a href="<?php echo esc_url(add_query_arg('filter', 'diskon', $base_url)); ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition <?php echo $is_diskon_active ? 'bg-rose-600 text-white shadow-2xs' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'; ?>">
                Diskon <span class="bg-[#e11d48] text-white text-[8px] font-black px-1 py-0.2 rounded uppercase">PROMO</span>
            </a>
            <a href="<?php echo esc_url(add_query_arg('filter', 'terjual', $base_url)); ?>" class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition <?php echo $is_terjual_active ? 'bg-[#16a34a] text-white shadow-2xs' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'; ?>">
                Produk Terjual
            </a>
        </div>

        <!-- Box Tentang Toko (Tampil di PC: Gambar 1) -->
        <?php if ($store_desc) : ?>
        <div class="furnihub-author-pc bg-white rounded-2xl shadow-xs border border-gray-100 p-5 mb-6">
            <h2 class="font-bold text-gray-900 text-sm mb-1.5 flex items-center gap-2">
                <i class="fa-solid fa-store text-[#16a34a]"></i> Tentang Toko
            </h2>
            <p class="text-xs text-gray-600 leading-relaxed"><?php echo esc_html($store_desc); ?></p>
        </div>
        <?php endif; ?>

        <!-- Layout Utama: Sidebar Kiri (PC) + Grid Produk Kanan -->
        <div class="flex flex-col lg:flex-row gap-6 items-start">
            
            <!-- SIDEBAR KIRI ETALASE TOKO (Hanya di PC: Sesuai Gambar 1) -->
            <aside class="furnihub-author-pc w-56 xl:w-60 shrink-0">
                <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-xs lg:sticky lg:top-24">
                    <h3 class="font-bold text-gray-900 text-sm mb-3 pb-2.5 border-b border-gray-100">
                        Etalase Toko (<?php echo $total_seller_products; ?>)
                    </h3>
                    
                    <nav class="space-y-1">
                        <a href="<?php echo esc_url($base_url); ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition <?php echo $is_all_active ? 'bg-gray-100 text-gray-900 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50 font-medium'; ?>">
                            <span>Semua Produk</span>
                        </a>

                        <a href="<?php echo esc_url(add_query_arg('filter', 'diskon', $base_url)); ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition <?php echo $is_diskon_active ? 'bg-gray-100 text-gray-900 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50 font-medium'; ?>">
                            <span class="flex items-center gap-1.5">
                                Diskon <span class="bg-[#e11d48] text-white text-[8px] font-black px-1 py-0.2 rounded uppercase">PROMO</span>
                            </span>
                        </a>

                        <a href="<?php echo esc_url(add_query_arg('filter', 'terjual', $base_url)); ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition <?php echo $is_terjual_active ? 'bg-gray-100 text-gray-900 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50 font-medium'; ?>">
                            <span>Produk Terjual</span>
                        </a>

                        <a href="<?php echo esc_url(add_query_arg('filter', 'preorder', $base_url)); ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition <?php echo $is_preorder_active ? 'bg-gray-100 text-gray-900 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50 font-medium'; ?>">
                            <span>Preorder</span>
                        </a>

                        <?php if ( ! empty($seller_categories) ) : ?>
                            <div class="pt-2 mt-2 border-t border-gray-100 space-y-0.5">
                                <?php 
                                $s_idx = 0;
                                foreach ( $seller_categories as $scat ) : 
                                    $is_cat_active = ($current_cat === $scat->slug);
                                    $s_icon = function_exists('furnihub_get_category_icon_data') ? furnihub_get_category_icon_data( $scat->term_id, $s_idx ) : array('is_image' => false, 'icon' => 'fa-couch');
                                    $s_idx++;
                                ?>
                                <a href="<?php echo esc_url(add_query_arg('cat', $scat->slug, $base_url)); ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition <?php echo $is_cat_active ? 'bg-gray-100 text-gray-900 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50 font-medium'; ?>">
                                    <span class="truncate flex items-center gap-2">
                                        <?php if (!empty($s_icon['is_image']) && !empty($s_icon['url'])) : ?>
                                            <img src="<?php echo esc_url($s_icon['url']); ?>" class="w-4 h-4 rounded object-cover inline-block shrink-0" alt="" />
                                        <?php else : ?>
                                            <i class="fa-solid <?php echo esc_attr(!empty($s_icon['icon']) ? $s_icon['icon'] : 'fa-couch'); ?> text-gray-400 w-4 text-center shrink-0"></i>
                                        <?php endif; ?>
                                        <span><?php echo esc_html($scat->name); ?></span>
                                    </span>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </nav>
                </div>
            </aside>

            <!-- KONTEN PRODUK (KANAN DI PC, FULL WIDTH DI HP) -->
            <div class="flex-1 min-w-0 w-full">
                
                <!-- Baris Judul & Kontrol (Urutkan & Switcher) -->
                <div class="flex items-center justify-between gap-4 py-1 mb-4 border-b border-gray-100">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-gray-900 flex items-center gap-2">
                            <span><?php echo esc_html($current_label); ?></span>
                            <span class="text-xs font-normal text-gray-400">
                                (<?php echo $shown_products_count; ?>)
                            </span>
                        </h2>
                    </div>

                    <div class="flex items-center gap-3">
                        <!-- Urutkan Dropdown (Di PC Sesuai Gambar 1) -->
                        <div class="furnihub-author-pc-flex items-center gap-2 shrink-0">
                            <span class="text-xs text-gray-500 font-medium">Urutkan</span>
                            <select onchange="location = this.value;" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-lg px-2.5 py-1.5 focus:ring-1 focus:ring-primary-500 focus:outline-none shadow-2xs cursor-pointer">
                                <?php
                                $sort_options = array(
                                    'terbaru'      => 'Terbaru',
                                    'terlaris'     => 'Paling Laris',
                                    'harga_rendah' => 'Harga Terendah',
                                    'harga_tinggi' => 'Harga Tertinggi',
                                );
                                foreach ( $sort_options as $s_key => $s_label ) :
                                    $opt_url = add_query_arg('sort', $s_key);
                                ?>
                                    <option value="<?php echo esc_url($opt_url); ?>" <?php selected($current_sort, $s_key); ?>>
                                        <?php echo esc_html($s_label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Switcher Tampilan (Hanya Tampil di HP & Tablet: Gambar 2) -->
                        <div class="furnihub-author-mobile-flex items-center gap-2">
                            <span class="text-xs text-gray-500 font-medium">Tampilan</span>
                            <button type="button" id="btn-toggle-view" aria-label="Ubah Tampilan Grid atau Daftar" onclick="toggleViewMode()" class="w-8 h-8 flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 shadow-2xs transition focus:outline-none" title="Ubah Tampilan Grid / List">
                                <svg id="icon-view-grid" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="14" width="7" height="7"></rect>
                                    <rect x="3" y="14" width="7" height="7"></rect>
                                </svg>
                                <svg id="icon-view-list" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="8" y1="6" x2="21" y2="6"></line>
                                    <line x1="8" y1="12" x2="21" y2="12"></line>
                                    <line x1="8" y1="18" x2="21" y2="18"></line>
                                    <line x1="3" y1="6" x2="3.01" y2="6"></line>
                                    <line x1="3" y1="12" x2="3.01" y2="12"></line>
                                    <line x1="3" y1="18" x2="3.01" y2="18"></line>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Product Grid (Di PC: 5 Kolom Sesuai Gambar 1. Di Mobile: 2 Kolom / 1 Kolom Menurun) -->
                <?php $author_thumb_cfg = function_exists('furnihub_get_thumbnail_config') ? furnihub_get_thumbnail_config() : array('box_class' => 'w-full aspect-square overflow-hidden bg-gray-50 flex items-center justify-center', 'is_auto' => false, 'is_masonry' => false); ?>
                <div id="product-container" class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4 transition-all duration-200"<?php echo function_exists('furnihub_get_masonry_grid_attrs') ? furnihub_get_masonry_grid_attrs('2,2,2,5,5', 'gap-3 sm:gap-4') : ''; ?>>
                    <?php
                    if ($seller_products_query->have_posts()) :
                        $author_card_idx = 0;
                        while ($seller_products_query->have_posts()) : $seller_products_query->the_post();
                            $is_eager_card = ($author_card_idx < 2);
                            $author_card_idx++;
                            $product = wc_get_product(get_the_ID());
                            if (!$product) continue;

                            $price = $product->get_price();
                            $regular_price = floatval($product->get_regular_price());
                            $sale_price = floatval($product->get_sale_price());
                            $is_on_sale = $product->is_on_sale();

                            $discount_percent = 0;
                            if ($is_on_sale && $regular_price > 0 && $sale_price > 0 && $sale_price < $regular_price) {
                                $discount_percent = round((($regular_price - $sale_price) / $regular_price) * 100);
                            }
                            $total_sales = intval(get_post_meta(get_the_ID(), 'total_sales', true));
                    ?>
                    <!-- Product Item Card -->
                    <div class="product-item bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition group relative flex flex-col">
                        <button type="button" aria-label="Simpan ke Favorit" class="absolute top-2 right-2 p-1.5 bg-white/80 backdrop-blur-xs rounded-full text-gray-400 hover:text-red-500 transition z-20 focus:outline-none" onclick="this.querySelector('i').classList.toggle('fa-regular'); this.querySelector('i').classList.toggle('fa-solid'); this.querySelector('i').classList.toggle('text-red-500');">
                            <i class="fa-regular fa-heart text-xs"></i>
                        </button>

                        <a href="<?php the_permalink(); ?>" class="furnihub-card-link flex flex-col flex-grow min-w-0">
                            <!-- Image Container -->
                            <div class="product-image-box relative <?php echo esc_attr($author_thumb_cfg['box_class']); ?> shrink-0">
                                <?php if ($is_on_sale) : ?>
                                    <span class="absolute top-2 left-2 bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded shadow z-20">
                                        Diskon
                                    </span>
                                <?php endif; ?>

                                <div class="<?php echo ! empty($author_thumb_cfg['is_auto']) ? 'block w-full' : 'flex items-center justify-center w-full h-full'; ?>">
                                    <?php
                                    if ( function_exists('furnihub_render_card_thumbnail_img') ) {
                                        furnihub_render_card_thumbnail_img( get_the_ID(), get_the_title(), 'group-hover:scale-105 transition-transform duration-300', 'text-3xl', $is_eager_card );
                                    }
                                    ?>
                                </div>
                            </div>

                            <!-- Content Container -->
                            <div class="product-content-box p-3 sm:p-4 flex flex-col flex-grow justify-between">
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase tracking-wide mb-1 truncate"><?php echo esc_html($store_name); ?></p>
                                    <h3 class="text-xs sm:text-sm font-semibold text-gray-900 mb-1.5 line-clamp-2 leading-snug group-hover:text-primary-600 transition-colors">
                                        <?php the_title(); ?>
                                    </h3>
                                </div>

                                <div class="mt-auto pt-1">
                                    <!-- Harga Produk (Tebal & Harga Coret jika Diskon) -->
                                    <div class="flex items-center gap-2 flex-wrap mb-1">
                                        <span class="text-sm sm:text-base font-extrabold text-gray-900">Rp<?php echo number_format((float)$price, 0, ',', '.'); ?></span>
                                        <?php if ($is_on_sale && $regular_price > (float)$price) : ?>
                                            <span class="text-xs text-gray-400 line-through">Rp<?php echo number_format($regular_price, 0, ',', '.'); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Rating 1 Bintang & Terjual (Persis Format Produk Serupa: ⭐ 4.8 | 100+ terjual) -->
                                    <?php 
                                    $card_stats = function_exists('furnihub_get_product_stats') ? furnihub_get_product_stats(get_the_ID()) : null;
                                    $card_rating = $card_stats ? $card_stats['rating'] : '4.8';
                                    $card_sold = $card_stats ? $card_stats['sold'] : ($total_sales ?: '100+');
                                    $card_city = $location ?: (function_exists('furnihub_get_seller_city') ? furnihub_get_seller_city($seller_id) : 'Jepara');
                                    ?>
                                    <div class="flex items-center gap-1.5 text-xs text-gray-500 mb-2">
                                        <i class="fa-solid fa-star text-amber-500 text-xs"></i>
                                        <span class="font-bold text-gray-800 text-xs"><?php echo esc_html($card_rating); ?></span>
                                        <span class="text-gray-300">|</span>
                                        <span class="text-gray-500 text-xs"><?php echo esc_html($card_sold); ?> terjual</span>
                                    </div>

                                    <?php 
                                    $card_btn_text = get_option('furnihub_card_btn_text', 'Lihat Detail');
                                    $card_btn_bg = get_option('furnihub_card_btn_bg_color', '#f0fdf4');
                                    $card_btn_color = get_option('furnihub_card_btn_text_color', '#16a34a');
                                    ?>
                                    <!-- Button Lihat Detail -->
                                    <span style="background-color: <?php echo esc_attr($card_btn_bg); ?> !important; color: <?php echo esc_attr($card_btn_color); ?> !important;" class="furnihub-card-cta block w-full text-center py-1.5 sm:py-2 rounded-xl text-xs font-semibold transition mt-2 shadow-2xs"><?php echo esc_html($card_btn_text); ?></span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php
                        endwhile;
                    else :
                    ?>
                    <div class="col-span-full py-16 text-center text-gray-500 bg-white rounded-2xl border border-gray-100 p-8 shadow-xs">
                        <i class="fa-solid fa-box-open text-4xl mb-4 text-gray-300"></i>
                        <p class="text-base font-medium text-gray-700">Tidak ada produk ditemukan di etalase ini.</p>
                        <a href="<?php echo esc_url($base_url); ?>" class="inline-block mt-3 text-sm text-[#16a34a] hover:underline font-semibold">
                            Lihat Semua Produk
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ( $seller_products_query->max_num_pages > 1 ) : ?>
                <div class="mt-10 mb-8 flex justify-center">
                    <nav class="furnihub-pagination" aria-label="Pagination">
                        <?php
                        $big = 999999999;
                        echo paginate_links(array(
                            'base'      => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
                            'format'    => '?paged=%#%',
                            'current'   => max( 1, $paged ),
                            'total'     => $seller_products_query->max_num_pages,
                            'prev_text' => '<i class="fa-solid fa-chevron-left text-xs mr-1"></i> Prev',
                            'next_text' => 'Next <i class="fa-solid fa-chevron-right text-xs ml-1"></i>',
                            'type'      => 'plain',
                        ));
                        ?>
                    </nav>
                </div>
                <?php endif; wp_reset_postdata(); ?>

            </div>
        </div>
    </main>

    <!-- ======================================================== -->
    <!-- 4. BOTTOM APP BAR: HANYA TAMPIL DI HP & TABLET           -->
    <!-- ======================================================== -->
    <div class="furnihub-author-bottom-nav fixed bottom-0 inset-x-0 bg-white border-t border-gray-200 z-40 py-1.5 px-3 shadow-lg">
        <div class="max-w-md mx-auto flex items-center justify-around text-center">
            <!-- Home -->
            <a href="<?php echo home_url(); ?>" class="flex flex-col items-center text-gray-500 hover:text-[#16a34a] py-1 transition">
                <i class="fa-solid fa-house text-lg"></i>
                <span class="text-[10px] mt-0.5 font-medium">Home</span>
            </a>
            <!-- Product (Aktif) -->
            <a href="<?php echo esc_url($base_url); ?>" class="flex flex-col items-center text-[#16a34a] font-bold py-1 transition">
                <i class="fa-solid fa-box text-lg"></i>
                <span class="text-[10px] mt-0.5">Product</span>
            </a>
            <!-- Etalase (Membuka Drawer Kategori) -->
            <button type="button" onclick="openEtalaseModal()" class="flex flex-col items-center text-gray-500 hover:text-[#16a34a] py-1 transition focus:outline-none">
                <i class="fa-solid fa-layer-group text-lg"></i>
                <span class="text-[10px] mt-0.5 font-medium">Etalase</span>
            </button>
            <!-- Feed (Blog / Inspirasi Ruangan) -->
            <?php 
            $blog_url = get_option('furnihub_nav_inspiration_link');
            if (empty($blog_url) || $blog_url === '#' || $blog_url === home_url('/blog/')) {
                $posts_page_id = get_option('page_for_posts');
                if ($posts_page_id) {
                    $blog_url = get_permalink($posts_page_id);
                } else {
                    $cats = get_categories(array('number' => 1, 'hide_empty' => false));
                    if (!empty($cats) && !is_wp_error($cats)) {
                        $blog_url = get_category_link($cats[0]->term_id);
                    } else {
                        $blog_url = home_url('/?post_type=post');
                    }
                }
            }
            ?>
            <a href="<?php echo esc_url($blog_url); ?>" class="flex flex-col items-center text-gray-500 hover:text-[#16a34a] py-1 transition">
                <i class="fa-regular fa-newspaper text-lg"></i>
                <span class="text-[10px] mt-0.5 font-medium">Feed</span>
            </a>
            <!-- Chat WA Penjual -->
            <?php if (!empty($wa_number)) : 
                $bottom_wa_url = "https://wa.me/" . esc_attr($wa_number) . "?text=" . urlencode("Halo Toko *" . $store_name . "*, saya ingin bertanya seputar produk furnitur di toko Anda: " . $base_url . " ");
            ?>
                <a href="<?php echo esc_url($bottom_wa_url); ?>" target="_blank" class="flex flex-col items-center text-gray-500 hover:text-[#16a34a] py-1 transition">
                    <i class="fa-brands fa-whatsapp text-lg text-green-600"></i>
                    <span class="text-[10px] mt-0.5 font-medium">Chat WA</span>
                </a>
            <?php else : ?>
                <a href="https://wa.me/<?php echo esc_attr(get_option('furnihub_admin_wa_number', '6281234567890')); ?>?text=Halo%20Admin,%20saya%20ingin%20menghubungi%20toko%20<?php echo urlencode($store_name); ?>" target="_blank" class="flex flex-col items-center text-gray-500 hover:text-[#16a34a] py-1 transition">
                    <i class="fa-brands fa-whatsapp text-lg text-green-600"></i>
                    <span class="text-[10px] mt-0.5 font-medium">Chat WA</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- MODAL / DRAWER ETALASE TOKO (Mobile & Tablet) -->
    <div id="etalaseModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-2xs flex items-end sm:items-center justify-center hidden opacity-0 transition-opacity duration-300">
        <div id="etalaseModalBox" class="bg-white w-full sm:max-w-md max-h-[85vh] rounded-t-3xl sm:rounded-2xl shadow-2xl flex flex-col overflow-hidden transform translate-y-full sm:translate-y-0 transition-transform duration-300">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <button type="button" aria-label="Tutup Daftar Etalase" onclick="closeEtalaseModal()" class="w-8 h-8 rounded-full text-gray-600 hover:text-gray-900 hover:bg-gray-100 flex items-center justify-center transition">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                    <h3 class="text-base sm:text-lg font-bold text-gray-900">Etalase Toko</h3>
                </div>
            </div>

            <div class="p-4 border-b border-gray-100 shrink-0 bg-gray-50/50">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </div>
                    <input type="text" id="search-etalase-input" onkeyup="filterEtalaseList()" placeholder="Cari Etalase" class="w-full pl-9 pr-3.5 py-2 text-sm bg-white rounded-xl border border-gray-200 focus:outline-none focus:ring-1 focus:ring-[#16a34a] focus:border-[#16a34a]">
                </div>
            </div>

            <div id="etalase-list-wrapper" class="flex-1 overflow-y-auto p-2 space-y-1">
                <a href="<?php echo esc_url($base_url); ?>" class="etalase-item flex items-center gap-3.5 px-3.5 py-3 rounded-xl hover:bg-gray-50 transition border-b border-gray-50 last:border-b-0 <?php echo $is_all_active ? 'bg-green-50/70 font-bold' : ''; ?>">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-400 to-green-600 text-white flex items-center justify-center shrink-0 shadow-2xs text-lg">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <span class="etalase-name text-sm text-gray-900 block font-semibold truncate">Semua Produk</span>
                        <span class="text-xs text-gray-400"><?php echo $total_seller_products; ?> Produk</span>
                    </div>
                    <i class="fa-solid fa-chevron-right text-gray-300 text-xs"></i>
                </a>

                <a href="<?php echo esc_url(add_query_arg('filter', 'diskon', $base_url)); ?>" class="etalase-item flex items-center gap-3.5 px-3.5 py-3 rounded-xl hover:bg-gray-50 transition border-b border-gray-50 last:border-b-0 <?php echo $is_diskon_active ? 'bg-rose-50/70 font-bold' : ''; ?>">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 text-white flex items-center justify-center shrink-0 shadow-2xs text-lg">
                        <i class="fa-solid fa-scissors"></i>
                    </div>
                    <div class="flex-1 min-w-0 flex items-center gap-2">
                        <span class="etalase-name text-sm text-gray-900 font-semibold truncate">Diskon</span>
                        <span class="bg-[#e11d48] text-white text-[9px] font-black px-1.5 py-0.5 rounded uppercase tracking-wider">SALE</span>
                    </div>
                    <i class="fa-solid fa-chevron-right text-gray-300 text-xs"></i>
                </a>

                <a href="<?php echo esc_url(add_query_arg('filter', 'terjual', $base_url)); ?>" class="etalase-item flex items-center gap-3.5 px-3.5 py-3 rounded-xl hover:bg-gray-50 transition border-b border-gray-50 last:border-b-0 <?php echo $is_terjual_active ? 'bg-green-50/70 font-bold' : ''; ?>">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-400 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-2xs text-lg">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                    <div class="flex-1 min-w-0 flex items-center gap-2">
                        <span class="etalase-name text-sm text-gray-900 font-semibold truncate">Produk Terjual</span>
                        <span class="bg-amber-500 text-white text-[9px] font-black px-1.5 py-0.5 rounded uppercase tracking-wider">SOLD</span>
                    </div>
                    <i class="fa-solid fa-chevron-right text-gray-300 text-xs"></i>
                </a>

                <a href="<?php echo esc_url(add_query_arg('filter', 'preorder', $base_url)); ?>" class="etalase-item flex items-center gap-3.5 px-3.5 py-3 rounded-xl hover:bg-gray-50 transition border-b border-gray-50 last:border-b-0 <?php echo $is_preorder_active ? 'bg-green-50/70 font-bold' : ''; ?>">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-400 to-cyan-600 text-white flex items-center justify-center shrink-0 shadow-2xs text-lg">
                        <i class="fa-solid fa-cart-flatbed"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <span class="etalase-name text-sm text-gray-900 block font-semibold truncate">Preorder</span>
                    </div>
                    <i class="fa-solid fa-chevron-right text-gray-300 text-xs"></i>
                </a>

                <?php if (!empty($seller_categories)) : ?>
                    <?php 
                    $idx = 0;
                    foreach ($seller_categories as $scat) : 
                        $is_scat_active = ($current_cat === $scat->slug);
                        $icon_data = function_exists('furnihub_get_category_icon_data') 
                            ? furnihub_get_category_icon_data( $scat->term_id, $idx ) 
                            : array('is_image' => false, 'icon' => 'fa-couch');
                        $idx++;
                    ?>
                        <a href="<?php echo esc_url(add_query_arg('cat', $scat->slug, $base_url)); ?>" class="etalase-item flex items-center gap-3.5 px-3.5 py-3 rounded-xl hover:bg-gray-50 transition border-b border-gray-50 last:border-b-0 <?php echo $is_scat_active ? 'bg-green-50/70 font-bold' : ''; ?>">
                            <div class="w-10 h-10 rounded-xl overflow-hidden bg-gray-100 flex items-center justify-center shrink-0 shadow-2xs border border-gray-100">
                                <?php if (!empty($icon_data['is_image']) && !empty($icon_data['url'])) : ?>
                                    <img src="<?php echo esc_url($icon_data['url']); ?>" alt="<?php echo esc_attr($scat->name); ?>" class="w-full h-full object-cover" loading="lazy" decoding="async">
                                <?php else : ?>
                                    <i class="fa-solid <?php echo esc_attr(!empty($icon_data['icon']) ? $icon_data['icon'] : 'fa-couch'); ?> text-gray-500"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="etalase-name text-sm text-gray-900 block font-semibold truncate"><?php echo esc_html($scat->name); ?></span>
                                <?php if (isset($scat->seller_count) && $scat->seller_count > 0) : ?>
                                    <span class="text-xs text-gray-400"><?php echo $scat->seller_count; ?> Produk</span>
                                <?php endif; ?>
                            </div>
                            <i class="fa-solid fa-chevron-right text-gray-300 text-xs"></i>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Script Kontrol Tampilan & Modal Etalase -->
    <script>
        function openEtalaseModal() {
            const modal = document.getElementById('etalaseModal');
            const box = document.getElementById('etalaseModalBox');
            if (!modal || !box) return;

            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                box.classList.remove('translate-y-full');
            }, 10);
            document.body.style.overflow = 'hidden';
        }

        function closeEtalaseModal() {
            const modal = document.getElementById('etalaseModal');
            const box = document.getElementById('etalaseModalBox');
            if (!modal || !box) return;

            modal.classList.add('opacity-0');
            box.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }, 300);
        }

        document.getElementById('etalaseModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeEtalaseModal();
        });

        function filterEtalaseList() {
            const query = (document.getElementById('search-etalase-input')?.value || '').toLowerCase();
            const items = document.querySelectorAll('.etalase-item');
            items.forEach(item => {
                const name = (item.querySelector('.etalase-name')?.textContent || '').toLowerCase();
                if (name.includes(query)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        // Variable State Mode Tampilan Mobile: 'grid' atau 'list'
        let currentViewMode = localStorage.getItem('furnihub_author_view_mode') || 'grid';

        function toggleViewMode() {
            const newMode = (currentViewMode === 'grid') ? 'list' : 'grid';
            applyViewMode(newMode);
        }

        function applyViewMode(mode) {
            currentViewMode = mode;
            localStorage.setItem('furnihub_author_view_mode', mode);

            const container = document.getElementById('product-container');
            const iconGrid = document.getElementById('icon-view-grid');
            const iconList = document.getElementById('icon-view-list');
            if (!container) return;

            // Cek apakah di layar mobile / tablet (< 1024px)
            const isMobile = window.innerWidth < 1024;
            const items = container.querySelectorAll('.product-item');
            const imageBoxes = container.querySelectorAll('.product-image-box');
            const contentBoxes = container.querySelectorAll('.product-content-box');

            const isMasonry = container.hasAttribute('data-furnihub-masonry');

            if (!isMobile) {
                // Di PC: SELALU 5 Kolom Grid vertikal (Persis Gambar 1)
                if (isMasonry) {
                    container.removeAttribute('data-masonry-force-cols');
                    container.style.gridTemplateColumns = '';
                } else {
                    container.style.gridTemplateColumns = 'repeat(5, minmax(0, 1fr))';
                }
                items.forEach(el => {
                    el.classList.remove('flex-row', 'items-stretch');
                    el.classList.add('flex-col');
                });
                imageBoxes.forEach(el => {
                    el.classList.remove('w-36', 'sm:w-44');
                    el.classList.add('w-full');
                });
                contentBoxes.forEach(el => {
                    el.classList.remove('p-3', 'sm:p-4');
                });
                if (isMasonry && typeof window.furnihubReflowMasonry === 'function') {
                    window.furnihubReflowMasonry(container);
                }
                return;
            }

            // Di HP & Tablet (< 1024px)
            if (mode === 'list') {
                if (isMasonry) {
                    container.setAttribute('data-masonry-force-cols', '1');
                    if (typeof window.furnihubReflowMasonry === 'function') {
                        window.furnihubReflowMasonry(container);
                    }
                }
                container.style.gridTemplateColumns = 'repeat(1, minmax(0, 1fr))';

                items.forEach(el => {
                    el.classList.remove('flex-col');
                    el.classList.add('flex-row', 'items-stretch');
                });
                imageBoxes.forEach(el => {
                    el.classList.remove('w-full');
                    el.classList.add('w-36', 'sm:w-44');
                });
                contentBoxes.forEach(el => {
                    el.classList.add('p-3', 'sm:p-4');
                });

                if (iconGrid && iconList) {
                    iconGrid.classList.add('hidden');
                    iconList.classList.remove('hidden');
                }
            } else {
                if (isMasonry) {
                    container.removeAttribute('data-masonry-force-cols');
                    container.style.gridTemplateColumns = '';
                } else {
                    container.style.gridTemplateColumns = 'repeat(2, minmax(0, 1fr))';
                }

                items.forEach(el => {
                    el.classList.remove('flex-row', 'items-stretch');
                    el.classList.add('flex-col');
                });
                imageBoxes.forEach(el => {
                    el.classList.remove('w-36', 'sm:w-44');
                    el.classList.add('w-full');
                });
                contentBoxes.forEach(el => {
                    el.classList.remove('p-3', 'sm:p-4');
                });

                if (isMasonry && typeof window.furnihubReflowMasonry === 'function') {
                    window.furnihubReflowMasonry(container);
                }

                if (iconGrid && iconList) {
                    iconGrid.classList.remove('hidden');
                    iconList.classList.add('hidden');
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            applyViewMode(currentViewMode);
        });
        window.addEventListener('resize', function() {
            applyViewMode(currentViewMode);
        });
    </script>

<?php get_footer(); ?>
