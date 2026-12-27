<?php
get_header(); 
?>

<!-- Hero Banner -->
<header class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 pt-3 pb-2 sm:py-6 w-full">
    <div class="relative rounded-2xl sm:rounded-3xl overflow-hidden bg-gray-900 text-white flex items-center shadow-lg sm:shadow-xl">
        <img src="<?php echo esc_url(get_option('furnihub_hero_image', 'https://images.unsplash.com/photo-1618220179428-22790b46a0eb?ixlib=rb-4.0.3&auto=format&fit=crop&w=1400&q=80')); ?>" alt="<?php echo esc_attr(get_option('furnihub_hero_title', 'Furnitur Kayu Jati Berkualitas — FurniHub Marketplace')); ?>" class="absolute inset-0 w-full h-full object-cover opacity-40" fetchpriority="high" loading="eager" decoding="async">
        <div class="absolute inset-0 bg-gradient-to-r from-gray-900 via-gray-900/65 to-transparent"></div>
        
        <div class="relative z-10 p-5 sm:p-10 md:p-14 max-w-3xl lg:max-w-4xl w-full">
            <?php 
            $badge = get_option('furnihub_hero_badge', 'Festival Mebel Jepara 2026');
            if ( ! empty( $badge ) ) : 
            ?>
                <span class="bg-primary-500 text-white text-[11px] sm:text-xs font-bold px-2.5 py-1 rounded-full uppercase tracking-wider mb-2.5 sm:mb-4 inline-block">
                    <?php echo esc_html($badge); ?>
                </span>
            <?php endif; ?>
            
            <?php
            $hero_brand_text  = get_option('furnihub_hero_brand_text', '');
            $hero_brand_color = get_option('furnihub_hero_brand_color', '#ffffff');
            $hero_title_text  = get_option('furnihub_hero_title', 'Sentuhan Kayu Jati Asli untuk Hunian Impian');
            $hero_title_color = get_option('furnihub_hero_title_color', '#ffffff');
            ?>
            <h1 class="tracking-tight mb-2.5 sm:mb-4 leading-tight">
                <?php if ( ! empty( trim($hero_brand_text) ) ) : ?>
                    <span class="block max-w-full text-2xl sm:text-4xl md:text-5xl font-extrabold uppercase tracking-tight" style="color: <?php echo esc_attr($hero_brand_color); ?>;">
                        <?php echo esc_html($hero_brand_text); ?>
                    </span>
                <?php endif; ?>
                <?php if ( ! empty( trim($hero_title_text) ) ) : ?>
                    <span class="<?php echo ! empty( trim($hero_brand_text) ) ? 'block mt-1.5 text-lg sm:text-2xl md:text-3xl font-semibold opacity-95' : 'text-2xl sm:text-4xl md:text-5xl font-extrabold'; ?>" style="color: <?php echo esc_attr($hero_title_color); ?>;">
                        <?php echo esc_html($hero_title_text); ?>
                    </span>
                <?php endif; ?>
            </h1>
            <p class="text-gray-200 text-xs sm:text-base mb-4 sm:mb-7 leading-relaxed max-w-2xl">
                <?php echo esc_html(get_option('furnihub_hero_subtitle', 'Dapatkan koleksi furnitur berkualitas tinggi langsung dari pengrajin lokal terpercaya dengan garansi keaslian kayu solid.')); ?>
            </p>
            <div class="flex flex-col sm:flex-row flex-wrap gap-2.5 sm:gap-4">
                <?php 
                $btn1_raw_link = get_option('furnihub_hero_btn1_link', '/shop/');
                if ( empty($btn1_raw_link) ) $btn1_raw_link = '/shop/';
                $btn1_url = ( strpos($btn1_raw_link, 'http') !== 0 && strpos($btn1_raw_link, '#') !== 0 ) ? home_url($btn1_raw_link) : $btn1_raw_link;
                $btn1_text = get_option('furnihub_hero_btn1_text', 'Belanja Sekarang');
                $btn1_bg = get_option('furnihub_hero_btn1_bg_color', '#16a34a');
                $btn1_color = get_option('furnihub_hero_btn1_text_color', '#ffffff');
                if ( ! empty($btn1_text) ) : ?>
                <a href="<?php echo esc_url($btn1_url); ?>" style="background-color: <?php echo esc_attr($btn1_bg); ?> !important; color: <?php echo esc_attr($btn1_color); ?> !important;" class="w-full sm:w-auto px-5 py-2.5 sm:px-6 sm:py-3 rounded-xl text-sm sm:text-base font-semibold transition shadow-lg flex items-center justify-center gap-2 hover:opacity-90">
                    <?php echo esc_html($btn1_text); ?> <i class="fa-solid fa-arrow-right text-sm"></i>
                </a>
                <?php endif; ?>

                <?php 
                $btn2_raw_link = get_option('furnihub_hero_btn2_link', '#kategori-pilihan');
                if ( empty($btn2_raw_link) ) $btn2_raw_link = '#kategori-pilihan';
                $btn2_url = ( strpos($btn2_raw_link, 'http') !== 0 && strpos($btn2_raw_link, '#') !== 0 ) ? home_url($btn2_raw_link) : $btn2_raw_link;
                $btn2_text = get_option('furnihub_hero_btn2_text', 'Lihat Koleksi');
                $btn2_bg = get_option('furnihub_hero_btn2_bg_color', '#374151');
                $btn2_color = get_option('furnihub_hero_btn2_text_color', '#ffffff');
                if ( ! empty($btn2_text) ) : ?>
                <a href="<?php echo esc_url($btn2_url); ?>" style="background-color: <?php echo esc_attr($btn2_bg); ?> !important; color: <?php echo esc_attr($btn2_color); ?> !important;" class="w-full sm:w-auto text-center px-5 py-2.5 sm:px-6 sm:py-3 rounded-xl text-sm sm:text-base font-semibold transition border border-white/20 hover:opacity-90">
                    <?php echo esc_html($btn2_text); ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<main class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-8 flex-grow w-full space-y-6 sm:space-y-10 pb-6 lg:pb-8">
    
    <!-- Kategori Pilihan -->
    <section id="kategori-pilihan" class="scroll-mt-20">
        <div class="flex justify-between items-center mb-3 sm:mb-5">
            <h2 class="text-lg sm:text-2xl font-bold text-gray-900">Kategori Pilihan</h2>
            <a href="<?php echo get_permalink( wc_get_page_id( 'shop' ) ); ?>" class="text-xs sm:text-sm font-semibold text-primary-600 hover:text-primary-700">Lihat Semua</a>
        </div>
        
        <div class="flex overflow-x-auto no-scrollbar gap-2.5 pb-1 sm:grid sm:grid-cols-3 md:grid-cols-6 sm:gap-4">
            <?php
            $raw_selected = get_option( 'furnihub_home_selected_categories', null );
            $home_cats_count = intval( get_option( 'furnihub_home_categories_count', '6' ) );
            if ( $home_cats_count <= 0 ) $home_cats_count = 6;

            $term_args = array(
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
            );

            if ( is_array( $raw_selected ) && ! empty( $raw_selected ) ) {
                $term_args['include'] = array_map( 'intval', $raw_selected );
                $term_args['orderby'] = 'include';
            } else {
                $term_args['number'] = $home_cats_count;
            }

            $categories = get_terms( $term_args );

            // Modern Icons mapping
            $icon_classes = [
                ['text-primary-600', 'bg-primary-50'],
                ['text-blue-600', 'bg-blue-50'],
                ['text-orange-600', 'bg-orange-50'],
                ['text-purple-600', 'bg-purple-50'],
                ['text-pink-600', 'bg-pink-50'],
                ['text-yellow-600', 'bg-yellow-50']
            ];
            
            $i = 0;
            if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
                foreach ( $categories as $category ) {
                    $style = $icon_classes[$i % count($icon_classes)];
                    $term_id = $category->term_id;
                    $icon_data = function_exists('furnihub_get_category_icon_data') ? furnihub_get_category_icon_data( $term_id, $i ) : array( 'is_image' => false, 'icon' => 'fa-couch' );

                    echo '<a href="' . esc_url( get_term_link( $category ) ) . '" class="shrink-0 w-24 sm:w-auto bg-white p-2.5 sm:p-4 rounded-xl sm:rounded-2xl border border-gray-100 shadow-2xs sm:shadow-sm hover:shadow-md transition text-center group flex flex-col items-center">';
                    
                    if ( ! empty($icon_data['is_image']) && ! empty($icon_data['url']) ) {
                        echo '<div class="w-11 h-11 sm:w-16 sm:h-16 rounded-full bg-gray-50 flex items-center justify-center p-1.5 sm:p-2 mb-2 sm:mb-3 group-hover:scale-110 transition-transform overflow-hidden border border-gray-100 shadow-xs">';
                        echo '<img src="' . esc_url( $icon_data['url'] ) . '" alt="' . esc_attr( $category->name ) . '" class="w-full h-full object-contain" loading="lazy" decoding="async" />';
                        echo '</div>';
                    } else {
                        $fa_icon = ! empty($icon_data['icon']) ? $icon_data['icon'] : 'fa-couch';
                        echo '<div class="w-11 h-11 sm:w-16 sm:h-16 rounded-full ' . $style[1] . ' ' . $style[0] . ' flex items-center justify-center text-lg sm:text-2xl mb-2 sm:mb-3 group-hover:scale-110 transition-transform">';
                        echo '<i class="fa-solid ' . esc_attr( $fa_icon ) . '"></i>';
                        echo '</div>';
                    }

                    echo '<span class="text-xs sm:text-sm font-semibold text-gray-800 line-clamp-1">' . esc_html( $category->name ) . '</span>';
                    echo '</a>';
                    $i++;
                }
            } else {
                echo '<p class="col-span-full text-center text-gray-500 py-4">Kategori belum tersedia.</p>';
            }
            ?>
        </div>
    </section>

    <!-- Produk Terlaris & Unggulan -->
    <section>
        <div class="flex justify-between items-center mb-3 sm:mb-6">
            <div>
                <h2 class="text-lg sm:text-2xl font-bold text-gray-900">Produk Terlaris &amp; Unggulan</h2>
                <p class="text-xs sm:text-sm text-gray-500">Pilihan favorit pembeli minggu ini</p>
            </div>
            <a href="<?php echo get_permalink( wc_get_page_id( 'shop' ) ); ?>" class="text-xs sm:text-sm font-semibold text-primary-600 hover:text-primary-700 shrink-0">Lihat Semua</a>
        </div>

        <?php
        $home_products_count = intval( get_option( 'furnihub_home_products_count', '4' ) );
        if ( $home_products_count <= 0 ) $home_products_count = 4;

        $home_products_columns = get_option( 'furnihub_home_products_columns', '4' );
        $grid_cols_class = ( $home_products_columns === '5' ) 
            ? 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 home-grid-cols-5' 
            : 'grid-cols-2 md:grid-cols-4 home-grid-cols-4';
        $home_masonry_cols = ( $home_products_columns === '5' ) ? '2,3,4,5,5' : '2,2,4,4,4';
        $home_thumb_cfg = function_exists('furnihub_get_thumbnail_config') ? furnihub_get_thumbnail_config() : array('box_class' => 'w-full aspect-square overflow-hidden furnihub-img-skeleton flex items-center justify-center p-1.5 sm:p-2');
        ?>
        <div class="grid <?php echo esc_attr( $grid_cols_class ); ?> gap-2.5 sm:gap-5"<?php echo function_exists('furnihub_get_masonry_grid_attrs') ? furnihub_get_masonry_grid_attrs($home_masonry_cols, 'gap-2.5 sm:gap-5') : ''; ?>>
            <?php
            $args = array(
                'post_type'      => 'product',
                'posts_per_page' => $home_products_count,
            );
            $loop = new WP_Query( $args );
            
            if ( $loop->have_posts() ) {
                $home_card_idx = 0;
                while ( $loop->have_posts() ) : $loop->the_post();
                    $is_eager_card = ($home_card_idx < 2);
                    $home_card_idx++;
                    $product = wc_get_product( get_the_ID() );
                    $price = $product->get_price();
                    $card_label = function_exists('furnihub_get_card_top_label')
                        ? furnihub_get_card_top_label( get_the_ID(), get_the_author_meta('ID') )
                        : (get_user_meta( get_the_author_meta('ID'), 'store_name', true ) ?: get_the_author_meta('display_name'));
                    ?>
                    
                    <div class="bg-white rounded-xl sm:rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition group flex flex-col">
                        <a href="<?php the_permalink(); ?>" class="relative block <?php echo esc_attr($home_thumb_cfg['box_class']); ?>">
                            <?php
                            if ( function_exists('furnihub_render_card_thumbnail_img') ) {
                                furnihub_render_card_thumbnail_img( get_the_ID(), get_the_title(), 'group-hover:scale-105 transition duration-500', 'text-4xl', $is_eager_card );
                            }
                            ?>
                            
                            <?php if ( $product->is_on_sale() ) : ?>
                                <span class="absolute top-2 left-2 z-20 bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded shadow">Diskon</span>
                            <?php endif; ?>
                        </a>
                        <div class="p-2.5 sm:p-3.5 flex flex-col flex-grow">
                            <?php if ( ! empty($card_label) ) : ?>
                            <p class="text-[11px] text-gray-500 uppercase tracking-wide mb-0.5 truncate"><?php echo esc_html($card_label); ?></p>
                            <?php endif; ?>
                            <h3 class="text-xs sm:text-sm font-semibold text-gray-900 mb-1 line-clamp-2 leading-snug">
                                <a href="<?php the_permalink(); ?>" class="hover:text-primary-600"><?php the_title(); ?></a>
                            </h3>
                            <?php 
                            $home_stats = function_exists('furnihub_get_product_stats') ? furnihub_get_product_stats($product->get_id()) : null;
                            $home_rating = $home_stats ? $home_stats['rating'] : '4.8';
                            $home_sold   = $home_stats ? $home_stats['sold'] : (get_post_meta(get_the_ID(), 'total_sales', true) ?: '100+');
                            ?>
                            <div class="flex items-center gap-1.5 text-[11px] sm:text-xs text-gray-500 mb-1.5">
                                <i class="fa-solid fa-star text-amber-500 text-xs"></i>
                                <span class="font-bold text-gray-800"><?php echo esc_html($home_rating); ?></span>
                                <span class="text-gray-300">|</span>
                                <span class="text-gray-600"><?php echo esc_html($home_sold); ?> terjual</span>
                            </div>
                            <div class="mt-auto pt-1">
                                <span class="text-sm sm:text-base font-extrabold text-amber-700 block mb-2">Rp <?php echo number_format((float)$price, 0, ',', '.'); ?></span>
                                <?php 
                                $card_btn_text = get_option('furnihub_card_btn_text', 'Lihat Detail');
                                $card_btn_bg = get_option('furnihub_card_btn_bg_color', '#f0fdf4');
                                $card_btn_color = get_option('furnihub_card_btn_text_color', '#16a34a');
                                ?>
                                <a href="<?php the_permalink(); ?>" style="background-color: <?php echo esc_attr($card_btn_bg); ?> !important; color: <?php echo esc_attr($card_btn_color); ?> !important;" class="block w-full text-center py-2 rounded-lg sm:rounded-xl text-xs font-bold transition hover:opacity-90 shadow-2xs"><?php echo esc_html($card_btn_text); ?></a>
                            </div>
                        </div>
                    </div>

                    <?php
                endwhile;
            } else {
                echo '<p class="col-span-full text-center text-gray-500 py-8">Belum ada produk yang diterbitkan.</p>';
            }
            wp_reset_postdata();
            ?>
        </div>
    </section>

    <!-- CTA Bawah -->
    <?php 
    $cta_bg_color       = get_option('furnihub_cta_bg_color', '#16a34a');
    $cta_text_color     = get_option('furnihub_cta_text_color', '#ffffff');
    $cta_btn_bg_color   = get_option('furnihub_cta_btn_bg_color', '#ffffff');
    $cta_btn_text_color = get_option('furnihub_cta_btn_text_color', '#15803d');
    ?>
    <section class="furnihub-cta-banner rounded-2xl sm:rounded-3xl p-5 sm:p-10 shadow-lg sm:shadow-xl flex flex-col md:flex-row items-center justify-between gap-4 sm:gap-6 text-center md:text-left" style="background-color: <?php echo esc_attr($cta_bg_color); ?> !important; color: <?php echo esc_attr($cta_text_color); ?> !important;">
        <div class="max-w-2xl">
            <h2 class="text-xl sm:text-3xl font-extrabold mb-2 sm:mb-3 tracking-tight" style="color: <?php echo esc_attr($cta_text_color); ?> !important;">
                <?php echo esc_html(get_option('furnihub_cta_title', 'Punya Masalah Interior?')); ?>
            </h2>
            <p class="text-xs sm:text-base leading-relaxed" style="color: <?php echo esc_attr($cta_text_color); ?> !important; opacity: 0.92;">
                <?php echo esc_html(get_option('furnihub_cta_text', 'Konsultasikan kebutuhan desain interior dan furnitur custom Anda langsung bersama pengrajin dan desainer ahli kami dengan material kayu solid terbaik.')); ?>
            </p>
        </div>
        <?php 
        $cta_raw_link = get_option('furnihub_cta_btn_link', '/shop/');
        if ( empty($cta_raw_link) || $cta_raw_link === '#' ) {
            $cta_raw_link = '/shop/';
        }
        if ( strpos($cta_raw_link, 'http') !== 0 && strpos($cta_raw_link, '#') !== 0 ) {
            $cta_link = home_url($cta_raw_link);
        } else {
            $cta_link = $cta_raw_link;
        }
        $cta_btn_label = get_option('furnihub_cta_btn_text', 'Menerima Order Custom');
        ?>
        <a href="<?php echo esc_url($cta_link); ?>" class="w-full sm:w-auto hover:opacity-90 px-6 sm:px-8 py-3 rounded-xl font-bold transition shadow-lg hover:shadow-xl whitespace-nowrap text-center text-sm sm:text-base shrink-0" style="background-color: <?php echo esc_attr($cta_btn_bg_color); ?> !important; color: <?php echo esc_attr($cta_btn_text_color); ?> !important; text-decoration: none !important;">
            <?php echo esc_html($cta_btn_label); ?>
        </a>
    </section>

</main>

<?php get_footer(); ?>
