<?php
/**
 * The template for displaying 404 pages (not found)
 * 
 * @package FurniHub
 */

get_header();
?>

<main class="min-h-[75vh] flex items-center justify-center py-20 px-4 sm:px-6 lg:px-8 bg-gray-50 relative overflow-hidden">
    <!-- Decorative background elements -->
    <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
        <div class="absolute -top-24 -left-24 w-96 h-96 bg-primary-200 rounded-full mix-blend-multiply filter blur-3xl opacity-50 animate-blob"></div>
        <div class="absolute top-1/2 -right-24 w-72 h-72 bg-amber-200 rounded-full mix-blend-multiply filter blur-3xl opacity-50 animate-blob animation-delay-2000"></div>
        <div class="absolute -bottom-32 left-1/2 w-80 h-80 bg-green-200 rounded-full mix-blend-multiply filter blur-3xl opacity-50 animate-blob animation-delay-4000"></div>
    </div>

    <?php 
    $code_text   = get_option('furnihub_404_code_text', '404');
    $icon_val    = get_option('furnihub_404_icon', 'fa-couch');
    $title_text  = get_option('furnihub_404_title', 'Oops! Halaman Tidak Ditemukan');
    $desc_text   = get_option('furnihub_404_desc', 'Sepertinya halaman atau furnitur yang Anda cari sudah dipindahkan, dihapus, atau mungkin tidak pernah ada di toko kami.');

    // Button 1
    $btn1_enable = get_option('furnihub_404_btn1_enable', '1');
    $btn1_text   = get_option('furnihub_404_btn1_text', 'Kembali ke Beranda');
    $btn1_link   = get_option('furnihub_404_btn1_link', '/');
    if ( empty($btn1_link) ) $btn1_link = '/';
    $btn1_url    = ( strpos($btn1_link, 'http') !== 0 && strpos($btn1_link, '#') !== 0 ) ? home_url($btn1_link) : $btn1_link;
    $btn1_bg     = get_option('furnihub_404_btn1_bg_color', '#16a34a');
    $btn1_color  = get_option('furnihub_404_btn1_text_color', '#ffffff');

    // Button 2
    $btn2_enable = get_option('furnihub_404_btn2_enable', '1');
    $btn2_text   = get_option('furnihub_404_btn2_text', 'Jelajahi Produk');
    $btn2_link   = get_option('furnihub_404_btn2_link', '/shop/');
    if ( empty($btn2_link) ) $btn2_link = '/shop/';
    $btn2_url    = ( strpos($btn2_link, 'http') !== 0 && strpos($btn2_link, '#') !== 0 ) ? ( class_exists('WooCommerce') && $btn2_link === '/shop/' ? wc_get_page_permalink('shop') : home_url($btn2_link) ) : $btn2_link;
    $btn2_bg     = get_option('furnihub_404_btn2_bg_color', '#ffffff');
    $btn2_color  = get_option('furnihub_404_btn2_text_color', '#374151');
    ?>

    <div class="max-w-2xl mx-auto text-center relative z-10">
        <div class="mb-6 relative inline-block">
            <h1 class="text-9xl md:text-[180px] font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-primary-500 to-green-700 drop-shadow-sm select-none leading-none">
                <?php echo esc_html(!empty($code_text) ? $code_text : '404'); ?>
            </h1>
            <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-full flex justify-center opacity-[0.06] -z-10 pointer-events-none">
                <?php 
                $is_bg_url = filter_var($icon_val, FILTER_VALIDATE_URL) || strpos($icon_val, 'http') === 0 || strpos($icon_val, '/') === 0;
                if ( $is_bg_url ) : ?>
                    <img src="<?php echo esc_url($icon_val); ?>" class="max-h-[180px] max-w-[180px] object-contain filter grayscale" alt="404 Logo" />
                <?php else : 
                    $fa_icon_class = ! empty($icon_val) ? $icon_val : 'fa-couch';
                    if ( strpos($fa_icon_class, 'fa-') !== 0 ) {
                        $fa_icon_class = 'fa-' . $fa_icon_class;
                    }
                ?>
                    <i class="fa-solid <?php echo esc_attr($fa_icon_class); ?> text-[200px] text-gray-900"></i>
                <?php endif; ?>
            </div>
        </div>
        
        <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-5 tracking-tight">
            <?php echo esc_html($title_text); ?>
        </h2>
        <p class="text-lg text-gray-600 mb-10 max-w-lg mx-auto leading-relaxed">
            <?php echo nl2br(esc_html($desc_text)); ?>
        </p>
        
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <?php if ( $btn1_enable === '1' && ! empty($btn1_text) ) : ?>
            <a href="<?php echo esc_url( $btn1_url ); ?>" style="background-color: <?php echo esc_attr($btn1_bg); ?> !important; color: <?php echo esc_attr($btn1_color); ?> !important;" class="w-full sm:w-auto inline-flex justify-center items-center px-8 py-3.5 text-base font-bold rounded-xl shadow-md transition-all duration-300 transform hover:-translate-y-0.5 hover:opacity-90 group">
                <i class="fa-solid fa-house mr-2 group-hover:scale-110 transition-transform"></i> <?php echo esc_html($btn1_text); ?>
            </a>
            <?php endif; ?>

            <?php if ( $btn2_enable === '1' && ! empty($btn2_text) ) : ?>
            <a href="<?php echo esc_url( $btn2_url ); ?>" style="background-color: <?php echo esc_attr($btn2_bg); ?> !important; color: <?php echo esc_attr($btn2_color); ?> !important;" class="w-full sm:w-auto inline-flex justify-center items-center px-8 py-3.5 border border-gray-200 text-base font-bold rounded-xl shadow-sm transition-all duration-300 transform hover:-translate-y-0.5 hover:opacity-90">
                <i class="fa-solid fa-store mr-2"></i> <?php echo esc_html($btn2_text); ?>
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
        @keyframes blob {
            0% { transform: translate(0px, 0px) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
            100% { transform: translate(0px, 0px) scale(1); }
        }
        .animate-blob {
            animation: blob 7s infinite;
        }
        .animation-delay-2000 {
            animation-delay: 2s;
        }
        .animation-delay-4000 {
            animation-delay: 4s;
        }
    </style>
</main>

<?php
get_footer();
