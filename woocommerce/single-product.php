<?php
/**
 * Custom Single Product Template for FurniHub
 */
get_header(); 

while ( have_posts() ) :
    the_post();
    global $product;
    
    // Get store name & contact
    $seller_id = get_the_author_meta('ID');
    
    // Ambil logo & nama brand dari FurniHub Settings (Footer & Branding) sebagai preferensi utama/fallback
    $site_logo_val = get_option('furnihub_footer_logo_icon', 'fa-couch');
    $is_site_logo_url = filter_var($site_logo_val, FILTER_VALIDATE_URL) || strpos($site_logo_val, 'http') === 0 || strpos($site_logo_val, '/') === 0;
    $site_brand_name = get_option('furnihub_footer_logo_text', '');
    
    $store_name = get_user_meta( $seller_id, 'store_name', true );
    if ( empty($store_name) ) {
        $store_name = ! empty($site_brand_name) ? $site_brand_name : get_the_author_meta('display_name');
    }

    $store_avatar = get_user_meta( $seller_id, 'store_avatar_url', true );
    if ( empty($store_avatar) && $is_site_logo_url ) {
        $store_avatar = $site_logo_val;
    }
    
    $store_phone = get_user_meta( $seller_id, 'store_phone', true );
    $seller_wa_number = '';
    if ( $store_phone ) {
        $clean_phone = preg_replace('/[^0-9]/', '', $store_phone);
        if ( ! empty($clean_phone) ) {
            if ( substr($clean_phone, 0, 1) === '0' ) {
                $seller_wa_number = '62' . substr($clean_phone, 1);
            } else {
                $seller_wa_number = $clean_phone;
            }
        }
    }

    // Cek status masa sewa / kedaluwarsa kuota produk
    $expiry_info = function_exists('furnihub_get_product_expiry_info') ? furnihub_get_product_expiry_info( get_the_ID(), $seller_id ) : array('is_expired' => false);
    $is_product_expired = ! empty( $expiry_info['is_expired'] );

    // Nomor WA Admin Web untuk pengalihan saat produk kadaluarsa
    $admin_wa_raw = get_option('furnihub_admin_wa_number', '6281234567890');
    $admin_wa_number = preg_replace('/[^0-9]/', '', $admin_wa_raw);
    if ( substr($admin_wa_number, 0, 1) === '0' ) {
        $admin_wa_number = '62' . substr($admin_wa_number, 1);
    }
    if ( empty($admin_wa_number) ) {
        $admin_wa_number = '6281234567890';
    }

    // Tentukan nomor WA tujuan chat (Seller jika aktif, Admin Web jika produk kadaluarsa)
    $active_wa_number = ( $is_product_expired || empty($seller_wa_number) ) ? $admin_wa_number : $seller_wa_number;
?>

    <!-- Breadcrumbs (Disembunyikan di HP agar hemat space, tetap tampil di Tablet/Desktop) -->
    <div class="hidden md:block bg-white border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-3 md:px-6 lg:px-8 py-2 sm:py-3">
            <nav class="flex text-xs sm:text-sm text-gray-500 overflow-x-auto no-scrollbar" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 sm:space-x-1.5 md:space-x-2 whitespace-nowrap">
                    <li class="inline-flex items-center shrink-0">
                        <a href="<?php echo home_url(); ?>" class="hover:text-primary-600 transition-colors flex items-center gap-1">
                            <i class="fa-solid fa-house text-[11px] text-gray-400"></i>
                            <span>Beranda</span>
                        </a>
                    </li>
                    <?php
                    $terms = get_the_terms( $post->ID, 'product_cat' );
                    if ( $terms && ! is_wp_error( $terms ) ) {
                        $cat = $terms[0];
                        foreach ( $terms as $t ) {
                            if ( $t->parent !== 0 ) {
                                $cat = $t;
                                break;
                            }
                        }
                        echo '<li class="inline-flex items-center shrink-0">
                            <div class="flex items-center">
                                <i class="fa-solid fa-chevron-right text-[10px] sm:text-xs mx-1 sm:mx-1.5 md:mx-2 text-gray-400 shrink-0"></i>
                                <a href="' . esc_url( get_term_link( $cat ) ) . '" class="hover:text-primary-600 transition-colors truncate max-w-[130px] sm:max-w-[200px] md:max-w-none inline-block align-middle" title="' . esc_attr( $cat->name ) . '">' . esc_html( $cat->name ) . '</a>
                            </div>
                        </li>';
                    }
                    ?>
                    <li aria-current="page" class="inline-flex items-center shrink-0">
                        <div class="flex items-center">
                            <i class="fa-solid fa-chevron-right text-[10px] sm:text-xs mx-1 sm:mx-1.5 md:mx-2 text-gray-400 shrink-0"></i>
                            <span class="text-gray-800 font-medium truncate max-w-[120px] sm:max-w-[200px] md:max-w-xs inline-block align-middle" title="<?php echo esc_attr( get_the_title() ); ?>"><?php echo esc_html( wp_trim_words( get_the_title(), 5, '...' ) ); ?></span>
                        </div>
                    </li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Main Product Section -->
    <main class="max-w-7xl mx-auto px-0 pt-0 pb-24 md:px-6 lg:px-8 md:py-6 md:pb-10 flex-grow">
        <div class="bg-white md:rounded-2xl md:shadow-sm md:border md:border-gray-100 overflow-hidden mb-2.5 md:mb-8">
            <div class="flex flex-col md:flex-row">
                
                <!-- Product Images (Left) -->
                <div class="w-full md:w-1/2 lg:w-5/12 p-0 md:p-6 border-b md:border-b-0 md:border-r border-gray-100">
                    <?php
                    $main_thumb_id = get_post_thumbnail_id($post->ID);
                    $main_img_data = $main_thumb_id ? (wp_get_attachment_image_src($main_thumb_id, 'large') ?: wp_get_attachment_image_src($main_thumb_id, 'full')) : false;
                    $main_image_url = $main_img_data ? $main_img_data[0] : 'https://via.placeholder.com/800';
                    $main_img_w = ($main_img_data && !empty($main_img_data[1])) ? (int) $main_img_data[1] : 0;
                    $main_img_h = ($main_img_data && !empty($main_img_data[2])) ? (int) $main_img_data[2] : 0;
                    $main_image_srcset = $main_thumb_id ? wp_get_attachment_image_srcset($main_thumb_id, 'large') : '';
                    $main_image_full = $main_thumb_id ? wp_get_attachment_image_url($main_thumb_id, 'full') : $main_image_url;
                    $attachment_ids = $product->get_gallery_image_ids();
                    if ( $attachment_ids && has_post_thumbnail() ) {
                        array_unshift($attachment_ids, $main_thumb_id); // add main image to gallery
                    }
                    $gallery_urls = array();
                    if ( ! empty($attachment_ids) ) {
                        foreach ( $attachment_ids as $att_id ) {
                            $u = wp_get_attachment_image_url( $att_id, 'full' );
                            if ( $u ) $gallery_urls[] = $u;
                        }
                    }
                    if ( empty($gallery_urls) ) {
                        $gallery_urls[] = $main_image_full;
                    }
                    ?>
                    <!-- Main Image (Full-bleed width on mobile with natural height; square card on desktop) -->
                    <div class="relative w-full md:aspect-square rounded-none md:rounded-xl overflow-hidden furnihub-img-skeleton flex items-center justify-center mb-0 md:mb-4 group cursor-zoom-in p-0 md:p-3" id="zoom-container" onclick="openProductLightbox(currentGalleryIndex)">
                        <img id="main-image" src="<?php echo esc_url($main_image_url); ?>"<?php echo $main_image_srcset ? ' srcset="' . esc_attr($main_image_srcset) . '" sizes="(max-width: 768px) 100vw, 50vw"' : ''; ?><?php echo ($main_img_w > 0 && $main_img_h > 0) ? ' width="' . $main_img_w . '" height="' . $main_img_h . '"' : ''; ?> alt="<?php the_title_attribute(); ?>" class="block w-full h-auto md:h-full max-w-full md:max-h-full md:object-contain transition-transform duration-100 ease-out" fetchpriority="high" loading="eager" decoding="async" onload="this.parentElement.classList.add('is-loaded')">
                        <!-- Badges -->
                        <?php if ( $product->is_on_sale() ) : 
                            $regular = (float) $product->get_regular_price();
                            $sale = (float) $product->get_sale_price();
                            $pct = $regular > 0 ? round((($regular - $sale) / $regular) * 100) : 0;
                        ?>
                            <div class="absolute top-3 left-3 md:top-4 md:left-4 flex flex-col gap-2 z-10 pointer-events-none">
                                <span class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded shadow-sm">Diskon <?php echo $pct; ?>%</span>
                            </div>
                        <?php endif; ?>
                        <button type="button" onclick="event.stopPropagation(); openProductLightbox(currentGalleryIndex);" class="absolute bottom-3 right-3 bg-white/90 hover:bg-white text-gray-700 hover:text-primary-600 text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-sm border border-gray-200 flex items-center gap-1.5 transition z-10" aria-label="Lihat Gambar Penuh">
                            <i class="fa-solid fa-expand"></i>
                            <span class="hidden sm:inline">Lihat Penuh</span>
                        </button>
                    </div>
                    
                    <!-- Thumbnails -->
                    <?php
                    if ( !empty($attachment_ids) ) :
                    ?>
                    <div class="flex gap-2.5 overflow-x-auto thumb-scroll px-3 py-2.5 md:px-0 md:pt-0 md:pb-2">
                        <?php foreach ( $attachment_ids as $index => $attachment_id ) : 
                            $large_url = wp_get_attachment_image_url( $attachment_id, 'large' ) ?: wp_get_attachment_image_url( $attachment_id, 'full' );
                            $thumb_url = wp_get_attachment_image_url( $attachment_id, 'medium' );
                            $border_class = $index === 0 ? 'border-primary-500' : 'border-transparent hover:border-gray-300';
                        ?>
                        <button type="button" aria-label="Lihat gambar produk <?php echo (int) ($index + 1); ?>" class="thumbnail-btn flex-shrink-0 w-14 h-14 sm:w-20 sm:h-20 rounded-lg overflow-hidden border-2 bg-gray-50 p-0.5 <?php echo $border_class; ?> relative transition-colors flex items-center justify-center" onclick="changeImage('<?php echo esc_url($large_url); ?>', this, <?php echo (int) $index; ?>)">
                            <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr( get_the_title() . ' - Galeri foto ' . ($index + 1) ); ?>" class="w-full h-full max-w-full max-h-full object-contain" loading="lazy" decoding="async">
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Product Details (Right) -->
                <div class="w-full md:w-1/2 lg:w-7/12 p-4 md:p-6 lg:p-8 flex flex-col">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-sm text-primary-600 font-medium bg-primary-50 px-2 py-1 rounded">
                            <?php echo $terms ? esc_html($terms[0]->name) : 'Produk'; ?>
                        </span>
                        <div class="flex gap-2">
                            <!-- Share Dropdown Wrapper -->
                            <div class="relative">
                                <button class="text-gray-400 hover:text-gray-600 w-8 h-8 flex items-center justify-center rounded-full bg-gray-50 hover:bg-gray-100 transition" aria-label="Bagikan" onclick="toggleShareMenu()">
                                    <i class="fa-solid fa-share-nodes"></i>
                                </button>
                                <!-- Dropdown Menu -->
                                <div id="share-menu" class="hidden absolute right-0 top-10 w-56 bg-white border border-gray-100 shadow-xl rounded-xl z-50 p-2 flex flex-col gap-1">
                                    <?php 
                                    $share_url = urlencode(get_permalink()); 
                                    $share_title = urlencode(get_the_title()); 
                                    ?>
                                    <a href="https://wa.me/?text=<?php echo $share_title; ?>%20<?php echo $share_url; ?>" target="_blank" class="flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-green-50 hover:text-green-600 rounded-lg transition"><i class="fa-brands fa-whatsapp w-4"></i> WhatsApp</a>
                                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $share_url; ?>" target="_blank" class="flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-lg transition"><i class="fa-brands fa-facebook w-4"></i> Facebook</a>
                                    <a href="https://twitter.com/intent/tweet?text=<?php echo $share_title; ?>&url=<?php echo $share_url; ?>" target="_blank" class="flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-black hover:text-white rounded-lg transition">
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 1200 1227" xmlns="http://www.w3.org/2000/svg"><path d="M714.163 519.284L1160.89 0H1055.03L667.137 450.887L357.328 0H0L468.492 681.821L0 1226.37H105.866L515.491 750.218L842.672 1226.37H1200L714.137 519.284H714.163ZM569.165 687.828L521.697 619.934L144.011 79.6944H306.615L611.412 515.685L658.88 583.579L1055.08 1150.3H892.476L569.165 687.854V687.828Z"/></svg>
                                        X (Twitter)
                                    </a>
                                    <a href="https://threads.net/intent/post?text=<?php echo $share_title; ?>%20<?php echo $share_url; ?>" target="_blank" class="flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-black rounded-lg transition">
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 192 192" xmlns="http://www.w3.org/2000/svg"><path d="M141.537 88.9883C140.71 88.5919 139.87 88.2104 139.019 87.8451C137.537 60.5382 122.616 44.905 97.5619 44.745C97.4484 44.7443 97.3355 44.7443 97.222 44.7443C82.2364 44.7443 69.7731 51.1409 62.102 62.7807L75.881 72.2328C81.6116 63.5383 90.6052 61.6848 97.2286 61.6848C97.3051 61.6848 97.3819 61.6848 97.4576 61.6855C105.707 61.7381 111.932 64.1366 115.961 68.814C118.893 72.2193 120.854 76.925 121.825 82.8638C114.511 81.6207 106.601 81.2385 98.145 81.7233C74.3247 83.0954 59.0111 96.9879 60.0396 116.292C60.5615 126.084 65.4397 134.508 73.775 140.011C80.8224 144.663 89.899 146.938 99.3323 146.423C111.79 145.74 121.563 140.987 128.381 132.296C133.559 125.696 136.834 117.143 138.28 106.366C144.217 109.949 148.617 114.664 151.047 120.332C155.179 129.967 155.42 145.8 142.501 158.708C131.182 170.016 117.576 174.908 97.0135 175.059C74.2042 174.89 56.9538 167.575 45.7381 153.317C35.2355 139.966 29.8077 120.682 29.6052 96C29.8077 71.3178 35.2355 52.0336 45.7381 38.6827C56.9538 24.4249 74.2039 17.11 97.0132 16.9405C119.988 17.1113 137.539 24.4614 149.184 38.788C154.894 45.8136 159.199 54.6488 162.037 64.9503L178.184 60.6422C174.744 47.9622 169.331 37.0357 161.965 27.974C147.036 9.60668 125.202 0.195148 97.0695 0H96.9569C68.8816 0.194473 47.2921 9.6418 32.7883 28.0793C19.8819 44.4864 13.2244 67.3157 13.0007 95.9325L13 96L13.0007 96.0675C13.2244 124.684 19.8819 147.514 32.7883 163.921C47.2921 182.358 68.8816 191.806 96.9569 192H97.0695C122.03 191.827 139.624 185.292 154.118 170.811C173.081 151.866 172.51 128.119 166.26 113.541C161.776 103.087 153.227 94.5962 141.537 88.9883ZM98.4405 129.507C88.0005 130.095 77.1544 125.409 76.6196 115.372C76.2232 107.93 81.9158 99.626 99.0812 98.0476C101.049 97.8663 102.976 97.7392 104.838 97.6493C104.36 109.914 105.474 123.013 98.4405 129.507Z"/></svg>
                                        Threads
                                    </a>
                                    <a href="https://pinterest.com/pin/create/button/?url=<?php echo $share_url; ?>&description=<?php echo $share_title; ?>" target="_blank" class="flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-red-50 hover:text-red-600 rounded-lg transition"><i class="fa-brands fa-pinterest w-4"></i> Pinterest</a>
                                    <button onclick="copyToClipboard('<?php echo get_permalink(); ?>')" class="flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg transition w-full text-left"><i class="fa-solid fa-link w-4"></i> Salin Link</button>
                                </div>
                            </div>
                            <button class="text-gray-400 hover:text-red-500 w-8 h-8 flex items-center justify-center rounded-full bg-gray-50 hover:bg-gray-100 transition" aria-label="Simpan ke Wishlist">
                                <i class="fa-regular fa-heart"></i>
                            </button>
                        </div>
                    </div>

                    <h1 class="sr-only md:not-sr-only md:text-3xl font-bold text-gray-900 md:mb-2 leading-tight"><?php the_title(); ?></h1>
                    
                    <?php 
                    $product_stats = function_exists('furnihub_get_product_stats') ? furnihub_get_product_stats($product->get_id()) : null;
                    if ( $product_stats ) : 
                    ?>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 mb-3.5 sm:mb-5 text-xs sm:text-sm">
                        <div class="flex items-center">
                            <?php echo function_exists('furnihub_render_stars_html') ? furnihub_render_stars_html($product_stats['rating'], 'text-xs sm:text-sm') : ''; ?>
                            <span class="font-medium text-gray-700 ml-1.5"><?php echo esc_html($product_stats['rating']); ?></span>
                            <span class="text-gray-400 mx-1">(<?php echo esc_html($product_stats['count']); ?> Ulasan)</span>
                        </div>
                        <div class="w-1 h-1 bg-gray-300 rounded-full hidden sm:block"></div>
                        <div class="text-gray-600"><span class="font-bold text-gray-900"><?php echo esc_html($product_stats['sold']); ?></span> Terjual</div>
                        <div class="w-1 h-1 bg-gray-300 rounded-full hidden sm:block"></div>
                        <div class="text-gray-600 flex items-center gap-1"><i class="fa-solid fa-check-circle text-green-500"></i> Garansi 1 Tahun</div>
                    </div>
                    <?php endif; ?>

                    <?php
                    $regular_price = (float) $product->get_regular_price();
                    $sale_price = (float) $product->get_sale_price();

                    if ( $product->is_on_sale() && $regular_price > 0 ) :
                        $saved_amount = $regular_price - $sale_price;
                        $saved_percentage = round( ( $saved_amount / $regular_price ) * 100 );
                    ?>
                        <div class="mb-3.5 sm:mb-5">
                            <div class="flex items-end gap-3 mb-1">
                                <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900"><?php echo wc_price($sale_price); ?></h2>
                                <span class="text-base sm:text-lg text-gray-400 line-through mb-0.5"><?php echo wc_price($regular_price); ?></span>
                            </div>
                            <p class="text-xs sm:text-sm text-green-600 font-medium">Anda hemat <?php echo wc_price($saved_amount); ?> (<?php echo $saved_percentage; ?>%)</p>
                        </div>
                    <?php else : ?>
                        <div class="mb-3.5 sm:mb-5">
                            <div class="flex items-end gap-3 mb-1">
                                <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900"><?php echo wc_price($regular_price ?: $product->get_price()); ?></h2>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="border-t border-b border-gray-100 py-3.5 my-3.5 sm:py-5 sm:my-5 flex-grow">
                        <!-- Add to Cart / Expired Status -->
                        <?php if ( $is_product_expired ) : 
                            $admin_msg = urlencode("Halo Admin FurniHub, saya tertarik dengan produk *" . get_the_title() . "* di toko *" . $store_name . "* (" . get_permalink() . " ). Karena etalase produk ini sedang berakhir, bisakah dibantu ketersediaan produk dan kontak tokonya? Terima kasih.");
                        ?>
                            <!-- Banner Produk Kadaluarsa / Sewa Habis -->
                            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 mb-6 text-amber-900 shadow-2xs">
                                <div class="flex items-start gap-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center text-lg shrink-0 shadow-2xs">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-sm text-amber-900">Masa Sewa Etalase Toko Telah Berakhir</h4>
                                        <p class="text-xs text-amber-800 leading-relaxed mt-1">
                                            Postingan produk dari toko ini sedang dalam masa perpanjangan sewa kuota. Fitur tambah keranjang dinonaktifkan sementara.
                                            Anda tetap dapat menghubungi <strong>Admin FurniHub</strong> via WhatsApp di bawah untuk bantuan informasi dan ketersediaan stok.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-3 mb-6">
                                <a href="https://wa.me/<?php echo esc_attr($admin_wa_number); ?>?text=<?php echo $admin_msg; ?>" target="_blank" data-track-btn="whatsapp_admin" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" class="furnihub-track-btn flex-1 bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-3.5 rounded-xl font-bold flex items-center justify-center gap-2 transition-colors shadow-md shadow-emerald-600/30">
                                    <i class="fa-brands fa-whatsapp text-xl"></i> Chat Admin Web (Tanya Produk Ini)
                                </a>
                            </div>

                        <?php elseif ( $product->is_in_stock() ) :
                            $cart_enabled = ! function_exists('furnihub_is_cart_enabled') || furnihub_is_cart_enabled();
                        ?>
                            <?php if ( $cart_enabled ) : ?>
                            <?php do_action( 'woocommerce_before_add_to_cart_form' ); ?>
                            
                            <form class="cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype='multipart/form-data'>
                                <?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
                                
                                <h3 class="text-sm font-medium text-gray-900 mb-3">Kuantitas & Stok</h3>
                                <div class="flex items-center gap-4 mb-6">
                                    <div class="flex items-center border border-gray-300 rounded-lg bg-white overflow-hidden h-10">
                                        <button type="button" aria-label="Kurangi jumlah" class="w-10 h-full flex items-center justify-center text-gray-500 hover:bg-gray-100 hover:text-primary-600 transition" onclick="document.getElementById('qty-input').stepDown()">
                                            <i class="fa-solid fa-minus text-xs"></i>
                                        </button>
                                        <input type="number" id="qty-input" name="quantity" aria-label="Jumlah produk" value="1" min="1" max="<?php echo $product->get_stock_quantity() ?: ''; ?>" class="w-12 h-full text-center text-sm font-medium border-x border-gray-300 focus:outline-none">
                                        <button type="button" aria-label="Tambah jumlah" class="w-10 h-full flex items-center justify-center text-gray-500 hover:bg-gray-100 hover:text-primary-600 transition" onclick="document.getElementById('qty-input').stepUp()">
                                            <i class="fa-solid fa-plus text-xs"></i>
                                        </button>
                                    </div>
                                    <span class="text-sm text-gray-500">
                                        <?php if ($product->get_stock_quantity()) : ?>
                                            Sisa stok: <span class="font-semibold text-orange-500"><?php echo $product->get_stock_quantity(); ?> buah</span>
                                        <?php else: ?>
                                            Status: <span class="font-semibold text-green-500">Tersedia</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php else : ?>
                                <div class="flex items-center gap-2 mb-0 lg:mb-4 text-xs sm:text-sm text-gray-600">
                                    <?php if ($product->get_stock_quantity()) :
                                        $stock_qty = (int) $product->get_stock_quantity();
                                    ?>
                                        <?php if ( $stock_qty <= 3 ) : ?>
                                            <span class="inline-flex items-center gap-1.5 text-orange-700 font-semibold"><i class="fa-solid fa-fire text-orange-500"></i> Stok Terbatas &bull; Sisa <?php echo $stock_qty; ?> unit siap kirim</span>
                                        <?php else : ?>
                                            <span class="inline-flex items-center gap-1.5 text-green-700 font-semibold"><i class="fa-solid fa-circle-check text-green-600"></i> Ready Stock &bull; <?php echo $stock_qty; ?> unit siap kirim</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 text-green-700 font-semibold"><i class="fa-solid fa-circle-check text-green-600"></i> Siap Dipesan &bull; Bisa Custom Ukuran &amp; Finishing</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                                <div class="<?php echo $cart_enabled ? 'flex' : 'hidden lg:flex'; ?> flex-col sm:flex-row gap-3 mb-1 sm:mb-2">
                                    <?php if ( $cart_enabled ) : ?>
                                    <button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>" data-track-btn="cart" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" class="furnihub-track-btn flex-1 bg-white border-2 border-primary-600 text-primary-600 hover:bg-primary-50 px-6 py-3 rounded-xl font-semibold flex items-center justify-center gap-2 transition-colors">
                                        <i class="fa-solid fa-cart-plus"></i> Masukkan Keranjang
                                    </button>
                                    <?php endif; ?>
                                    <?php
                                    $wa_btn_text = get_option('furnihub_wa_btn_text', 'Chat WhatsApp');
                                    $wa_btn_bg = get_option('furnihub_wa_btn_bg_color', '#16a34a');
                                    $wa_btn_color = get_option('furnihub_wa_btn_text_color', '#ffffff');
                                    $wa_attention_on = function_exists('furnihub_is_wa_attention_enabled') && furnihub_is_wa_attention_enabled();
                                    $wa_msg_encoded = function_exists('furnihub_build_wa_product_message') ? furnihub_build_wa_product_message($product->get_id()) : urlencode("Halo, saya tertarik dengan produk " . get_the_title() . " " . get_permalink() . " ");
                                    ?>
                                    <div class="relative flex-1 flex">
                                        <?php if ( function_exists('furnihub_render_wa_mascot') ) furnihub_render_wa_mascot('desktop'); ?>
                                        <a href="https://wa.me/<?php echo esc_attr($active_wa_number); ?>?text=<?php echo $wa_msg_encoded; ?>" target="_blank" rel="noopener noreferrer" data-track-btn="whatsapp" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" style="background-color: <?php echo esc_attr($wa_btn_bg); ?> !important; color: <?php echo esc_attr($wa_btn_color); ?> !important;" class="furnihub-track-btn<?php echo $wa_attention_on ? ' furnihub-wa-cta' : ''; ?> flex-1 px-6 py-3 rounded-xl font-semibold flex items-center justify-center gap-2 transition-opacity hover:opacity-90 shadow-md">
                                            <?php if ( $wa_attention_on ) : ?>
                                                <span class="furnihub-wa-dot" aria-hidden="true"></span>
                                            <?php endif; ?>
                                            <i class="fa-brands fa-whatsapp text-lg"></i>
                                            <span><?php echo esc_html($wa_btn_text); ?></span>
                                            <?php if ( $wa_attention_on ) : ?>
                                                <span class="furnihub-wa-shimmer" aria-hidden="true"></span>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                </div>
                            <?php if ( $cart_enabled ) : ?>
                                <?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
                            </form>
                            
                            <?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>
                            <?php endif; ?>

                        <?php else : ?>
                            <p class="text-red-500 font-bold">Stok Habis</p>
                        <?php endif; ?>
                    </div>

                    <!-- Additional Info (Badges) -->
                    <?php if ( ! function_exists('furnihub_is_product_badges_enabled') || furnihub_is_product_badges_enabled() ) :
                        $badge_items = array(
                            array(
                                'icon'  => get_option('furnihub_badge1_icon', 'fa-solid fa-truck-fast'),
                                'title' => get_option('furnihub_badge1_title', 'Pengiriman Tersedia'),
                                'desc'  => get_option('furnihub_badge1_desc', 'Silakan lanjut ke pembayaran untuk melihat opsi kurir.'),
                            ),
                            array(
                                'icon'  => get_option('furnihub_badge2_icon', 'fa-solid fa-shield-halved'),
                                'title' => get_option('furnihub_badge2_title', 'Jaminan Aman FurniHub'),
                                'desc'  => get_option('furnihub_badge2_desc', 'Terima pesanan dengan aman atau uang Anda kembali.'),
                            ),
                        );
                        $visible_badges = array_filter($badge_items, function($b) {
                            return ! empty(trim((string) $b['title'])) || ! empty(trim((string) $b['desc']));
                        });

                        if ( ! empty($visible_badges) ) :
                            $badge_bg     = get_option('furnihub_badge_bg_color', '#f9fafb');
                            $badge_border = get_option('furnihub_badge_border_color', '#f3f4f6');
                            $badge_icon_c = get_option('furnihub_badge_icon_color', '#16a34a');
                            $badge_title_c = get_option('furnihub_badge_title_color', '#111827');
                            $badge_desc_c = get_option('furnihub_badge_desc_color', '#6b7280');
                    ?>
                    <div class="rounded-xl p-3 sm:p-4 flex flex-col gap-2.5 sm:gap-3 text-xs sm:text-sm border" style="background-color: <?php echo esc_attr($badge_bg); ?>; border-color: <?php echo esc_attr($badge_border); ?>;">
                        <?php foreach ( $visible_badges as $badge_item ) : ?>
                        <div class="flex items-start gap-3">
                            <?php if ( ! empty(trim((string) $badge_item['icon'])) ) : ?>
                                <i class="<?php echo esc_attr($badge_item['icon']); ?> mt-0.5 shrink-0" style="color: <?php echo esc_attr($badge_icon_c); ?>;"></i>
                            <?php endif; ?>
                            <div>
                                <?php if ( ! empty(trim((string) $badge_item['title'])) ) : ?>
                                    <span class="font-semibold block" style="color: <?php echo esc_attr($badge_title_c); ?>;"><?php echo esc_html($badge_item['title']); ?></span>
                                <?php endif; ?>
                                <?php if ( ! empty(trim((string) $badge_item['desc'])) ) : ?>
                                    <span class="block mt-0.5" style="color: <?php echo esc_attr($badge_desc_c); ?>;"><?php echo esc_html($badge_item['desc']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; endif; ?>
                </div>
            </div>
        </div>

        <?php if ( ! function_exists('furnihub_is_seller_box_enabled') || furnihub_is_seller_box_enabled() ) : ?>
        <!-- Seller Info Section -->
        <div class="bg-white md:rounded-2xl md:shadow-sm border-y md:border border-gray-100 p-4 md:p-6 mb-2.5 md:mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-6">
            <div class="flex items-start sm:items-center gap-3.5 sm:gap-4 min-w-0">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-white overflow-hidden flex-shrink-0 border border-gray-200 flex items-center justify-center p-1 shadow-2xs">
                    <?php if ( ! empty($store_avatar) ) : ?>
                        <img src="<?php echo esc_url($store_avatar); ?>" alt="<?php echo esc_attr($store_name); ?>" class="max-w-full max-h-full w-auto h-auto object-contain" loading="lazy" decoding="async">
                    <?php elseif ( ! empty($site_logo_val) && ! $is_site_logo_url ) : ?>
                        <i class="fa-solid <?php echo esc_attr($site_logo_val); ?> text-primary-600 text-2xl sm:text-3xl"></i>
                    <?php else : ?>
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($store_name); ?>&background=16a34a&color=fff&size=128" alt="<?php echo esc_attr($store_name); ?>" class="w-full h-full object-cover rounded-lg" loading="lazy" decoding="async">
                    <?php endif; ?>
                </div>
                <div class="min-w-0 flex-1">
                    <!-- Judul Toko -->
                    <h3 class="text-base sm:text-lg font-bold text-gray-900 leading-snug">
                        <a href="<?php echo esc_url(furnihub_get_seller_url(get_the_author_meta('ID'))); ?>" class="hover:text-primary-600 transition-colors"><?php echo esc_html($store_name); ?></a>
                    </h3>
                    
                    <!-- Badge Terverifikasi (Di Bawah Judul Toko) -->
                    <div class="mt-1">
                        <span class="bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold px-2 py-0.5 rounded-md uppercase tracking-wider inline-flex items-center gap-1 shadow-2xs">
                            <i class="fa-solid fa-circle-check text-blue-600"></i> Terverifikasi
                        </span>
                    </div>

                    <!-- Rating Toko (Rapi & Responsif) -->
                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-gray-500 mt-1.5">
                        <span class="inline-flex items-center gap-1 font-semibold text-amber-500 whitespace-nowrap">
                            <i class="fa-solid fa-star text-xs"></i> 4.9 <span class="text-gray-400 font-normal">(Rata-rata)</span>
                        </span>
                    </div>
                </div>
            </div>
            
            <?php 
            $seller_product_count = count_user_posts($seller_id, 'product');
            $catalog_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
            ?>
            <div class="flex flex-col sm:flex-row items-center gap-4 w-full md:w-auto border-t border-gray-100 md:border-t-0 pt-4 md:pt-0">
                <div class="flex items-center justify-center gap-4 w-full sm:w-auto text-center">
                    <div class="px-3 sm:px-4">
                        <span class="block text-base font-bold text-gray-900"><?php echo esc_html($seller_product_count); ?></span>
                        <span class="text-xs text-gray-400">Total Produk</span>
                    </div>
                </div>
                <div class="flex gap-2 w-full sm:w-auto">
                    <?php if ( ! empty($active_wa_number) ) : 
                        $store_chat_msg = function_exists('furnihub_build_wa_product_message') ? furnihub_build_wa_product_message($product->get_id()) : urlencode("Halo, saya ingin bertanya tentang produk *" . get_the_title() . "*: " . get_permalink() . " ");
                    ?>
                    <a href="https://wa.me/<?php echo esc_attr($active_wa_number); ?>?text=<?php echo $store_chat_msg; ?>" target="_blank" class="flex-1 sm:flex-none border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition flex items-center justify-center gap-1.5 shadow-2xs"><i class="fa-brands fa-whatsapp text-green-600 text-base"></i> Chat</a>
                    <?php endif; ?>
                    <a href="<?php echo esc_url($catalog_url); ?>" class="flex-1 sm:flex-none bg-gray-900 text-white hover:bg-gray-800 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition flex items-center justify-center gap-1.5 shadow-2xs"><i class="fa-solid fa-boxes-stacked text-xs"></i> Lihat Katalog</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Product Tabs / Accordion -->
        <?php
        $acc_style   = get_option('furnihub_product_accordion_style', 'accordion'); // 'accordion' or 'tabs'
        $acc_default = get_option('furnihub_product_accordion_default', 'desc'); // 'desc', 'specs', 'reviews', 'all_open', 'all_closed'
        $title_desc  = get_option('furnihub_accordion_title_desc', 'Deskripsi Produk');
        if ( empty($title_desc) ) $title_desc = 'Deskripsi Produk';
        $title_specs = get_option('furnihub_accordion_title_specs', 'Spesifikasi Produk');
        if ( empty($title_specs) ) $title_specs = 'Spesifikasi Produk';
        $title_rev   = get_option('furnihub_accordion_title_reviews', 'Ulasan Pembeli');
        if ( empty($title_rev) ) $title_rev = 'Ulasan Pembeli';

        $is_desc_open  = in_array($acc_default, array('desc', 'all_open'));
        $is_specs_open = in_array($acc_default, array('specs', 'all_open'));
        $is_rev_open   = in_array($acc_default, array('reviews', 'all_open'));
        $is_accordion_mode = ($acc_style === 'accordion');
        ?>
        <?php
        // Untuk desktop Tabs, tentukan tab mana yang aktif (default tab-desc)
        $desktop_active = 'tab-desc';
        if ( $acc_default === 'specs' ) {
            $desktop_active = 'tab-specs';
        } elseif ( $acc_default === 'reviews' ) {
            $desktop_active = 'tab-reviews';
        }
        ?>
        <div class="bg-white md:rounded-2xl md:shadow-sm border-y md:border border-gray-100 overflow-hidden mb-4 md:mb-10">
            <?php if ( ! $is_accordion_mode ) : ?>
            <!-- Desktop Tab Headers: Tampil jika format diatur sebagai Tab Horizontal -->
            <div class="hidden md:flex border-b border-gray-200 bg-gray-50/50">
                <button class="product-tab-btn <?php echo ($desktop_active === 'tab-desc') ? 'active text-primary-600 border-primary-600 font-semibold bg-white' : 'text-gray-500 border-transparent font-medium hover:text-gray-700'; ?> px-6 py-4 text-sm border-b-2 whitespace-nowrap focus:outline-none transition-colors" onclick="openProductTab('tab-desc', this, null)"><?php echo esc_html($title_desc); ?></button>
                <button class="product-tab-btn <?php echo ($desktop_active === 'tab-specs') ? 'active text-primary-600 border-primary-600 font-semibold bg-white' : 'text-gray-500 border-transparent font-medium hover:text-gray-700'; ?> px-6 py-4 text-sm border-b-2 whitespace-nowrap focus:outline-none transition-colors" onclick="openProductTab('tab-specs', this, null)"><?php echo esc_html($title_specs); ?></button>
                <?php
                $tab_review_count = (int) ($product_stats ? $product_stats['count'] : $product->get_review_count());
                $rev_heading_label = ($tab_review_count > 0)
                    ? $title_rev . ' (' . $tab_review_count . ')'
                    : ($title_rev === 'Ulasan Pembeli' ? 'Ulasan & Testimoni Pembeli' : $title_rev);
                ?>
                <button class="product-tab-btn <?php echo ($desktop_active === 'tab-reviews') ? 'active text-primary-600 border-primary-600 font-semibold bg-white' : 'text-gray-500 border-transparent font-medium hover:text-gray-700'; ?> px-6 py-4 text-sm border-b-2 whitespace-nowrap focus:outline-none transition-colors" onclick="openProductTab('tab-reviews', this, null)"><?php echo esc_html($rev_heading_label); ?></button>
            </div>
            <?php endif; ?>

            <!-- Content Area (Tabs / Accordion) -->
            <div class="p-0 <?php echo (! $is_accordion_mode) ? 'md:p-8' : ''; ?>">
                <!-- 1. Deskripsi Produk -->
                <button class="<?php echo $is_accordion_mode ? 'flex' : 'md:hidden flex'; ?> w-full justify-between items-center px-4 py-3.5 sm:px-6 sm:py-4 border-b border-gray-100 font-bold text-gray-900 bg-gray-50 hover:bg-gray-100/70 transition-colors focus:outline-none product-accordion-header cursor-pointer select-none" onclick="toggleProductAccordion('tab-desc', this)">
                    <span class="flex items-center gap-2.5 text-sm md:text-base"><i class="fa-solid fa-align-left text-primary-600"></i> <?php echo esc_html($title_desc); ?></span>
                    <i class="fa-solid <?php echo $is_desc_open ? 'fa-chevron-down' : 'fa-chevron-right'; ?> accordion-icon text-gray-400 text-sm transition-transform duration-200"></i>
                </button>
                <div id="tab-desc" class="product-tab-content <?php if (! $is_accordion_mode) { echo ($desktop_active === 'tab-desc') ? 'md:block ' : 'md:hidden '; } ?> <?php echo $is_desc_open ? 'block' : 'hidden'; ?> p-4 sm:p-6 <?php echo $is_accordion_mode ? 'border-b border-gray-100' : 'md:p-0'; ?> prose max-w-none text-gray-600 text-sm md:text-base space-y-3 sm:space-y-4">
                    <?php the_content(); ?>
                </div>

                <!-- 2. Spesifikasi Produk -->
                <button class="<?php echo $is_accordion_mode ? 'flex' : 'md:hidden flex'; ?> w-full justify-between items-center px-4 py-3.5 sm:px-6 sm:py-4 border-b border-gray-100 font-bold text-gray-900 bg-gray-50 hover:bg-gray-100/70 transition-colors focus:outline-none product-accordion-header cursor-pointer select-none" onclick="toggleProductAccordion('tab-specs', this)">
                    <span class="flex items-center gap-2.5 text-sm md:text-base"><i class="fa-solid fa-sliders text-primary-600"></i> <?php echo esc_html($title_specs); ?></span>
                    <i class="fa-solid <?php echo $is_specs_open ? 'fa-chevron-down' : 'fa-chevron-right'; ?> accordion-icon text-gray-400 text-sm transition-transform duration-200"></i>
                </button>
                <div id="tab-specs" class="product-tab-content <?php if (! $is_accordion_mode) { echo ($desktop_active === 'tab-specs') ? 'md:block ' : 'md:hidden '; } ?> <?php echo $is_specs_open ? 'block' : 'hidden'; ?> p-4 sm:p-6 <?php echo $is_accordion_mode ? 'border-b border-gray-100' : 'md:p-0'; ?> text-gray-600 text-xs sm:text-sm md:text-base">
                    <?php 
                        $attributes = $product->get_attributes();
                        $has_specs = false;
                        $specs_html = '<div class="overflow-x-auto"><table class="w-full text-left border-collapse border border-gray-200 rounded-lg text-xs sm:text-sm">';
                        
                        // Dimensions & Weight
                        $weight = $product->get_weight();
                        if ( !empty($weight) ) {
                            $has_specs = true;
                            $specs_html .= '<tr class="border-b border-gray-200 last:border-0">';
                            $specs_html .= '<th class="py-2.5 px-3 sm:py-3 sm:px-4 bg-gray-50 font-medium text-gray-700 w-1/3 border-r border-gray-200">Berat</th>';
                            $specs_html .= '<td class="py-2.5 px-3 sm:py-3 sm:px-4 text-gray-600">' . esc_html($weight . ' ' . get_option('woocommerce_weight_unit')) . '</td>';
                            $specs_html .= '</tr>';
                        }
                        
                        $length = $product->get_length();
                        $width = $product->get_width();
                        $height = $product->get_height();
                        if ( !empty($length) || !empty($width) || !empty($height) ) {
                            $has_specs = true;
                            $dim_string = '';
                            if (!empty($length)) $dim_string .= $length;
                            if (!empty($width)) $dim_string .= ($dim_string ? ' x ' : '') . $width;
                            if (!empty($height)) $dim_string .= ($dim_string ? ' x ' : '') . $height;
                            $dim_string .= ' ' . get_option('woocommerce_dimension_unit');
                            
                            $specs_html .= '<tr class="border-b border-gray-200 last:border-0">';
                            $specs_html .= '<th class="py-2.5 px-3 sm:py-3 sm:px-4 bg-gray-50 font-medium text-gray-700 w-1/3 border-r border-gray-200">Dimensi (P x L x T)</th>';
                            $specs_html .= '<td class="py-2.5 px-3 sm:py-3 sm:px-4 text-gray-600">' . esc_html($dim_string) . '</td>';
                            $specs_html .= '</tr>';
                        }
                        
                        if ( !empty($attributes) && is_array($attributes) ) {
                            foreach ( $attributes as $attribute ) {
                                if ( !is_object($attribute) ) continue;
                                
                                $name = wc_attribute_label( $attribute->get_name() );
                                $has_specs = true;
                                $values = array();
                                
                                if ( $attribute->is_taxonomy() ) {
                                    $attribute_values = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'all' ) );
                                    if ( !is_wp_error($attribute_values) && is_array($attribute_values) ) {
                                        foreach ( $attribute_values as $attribute_value ) {
                                             if ( is_object($attribute_value) && isset($attribute_value->name) ) {
                                                $values[] = esc_html( $attribute_value->name );
                                            }
                                        }
                                    }
                                } else {
                                    $raw_options = $attribute->get_options();
                                    if ( is_array($raw_options) ) {
                                        foreach ( $raw_options as $opt ) {
                                            $values[] = esc_html( $opt );
                                        }
                                    }
                                }
                                
                                if ( !empty($values) ) {
                                    $specs_html .= '<tr class="border-b border-gray-200 last:border-0">';
                                    $specs_html .= '<th class="py-2.5 px-3 sm:py-3 sm:px-4 bg-gray-50 font-medium text-gray-700 w-1/3 border-r border-gray-200">' . esc_html($name) . '</th>';
                                    $specs_html .= '<td class="py-2.5 px-3 sm:py-3 sm:px-4 text-gray-600">' . implode(', ', $values) . '</td>';
                                    $specs_html .= '</tr>';
                                }
                            }
                        }
                        
                        $specs_html .= '</table></div>';
                        
                        if ($has_specs) {
                            echo $specs_html;
                        } else {
                            echo '<p class="text-gray-500 italic">Belum ada spesifikasi teknis untuk produk ini.</p>';
                        }
                    ?>
                </div>

                <!-- 3. Ulasan Pembeli -->
                <?php
                $tab_review_count = (int) ($product_stats ? $product_stats['count'] : $product->get_review_count());
                $rev_heading_label = ($tab_review_count > 0)
                    ? $title_rev . ' (' . $tab_review_count . ')'
                    : ($title_rev === 'Ulasan Pembeli' ? 'Ulasan & Testimoni Pembeli' : $title_rev);
                ?>
                <button class="<?php echo $is_accordion_mode ? 'flex' : 'md:hidden flex'; ?> w-full justify-between items-center px-4 py-3.5 sm:px-6 sm:py-4 border-b border-gray-100 font-bold text-gray-900 bg-gray-50 hover:bg-gray-100/70 transition-colors focus:outline-none product-accordion-header cursor-pointer select-none" onclick="toggleProductAccordion('tab-reviews', this)">
                    <span class="flex items-center gap-2.5 text-sm md:text-base"><i class="fa-solid fa-comments text-primary-600"></i> <?php echo esc_html($rev_heading_label); ?></span>
                    <i class="fa-solid <?php echo $is_rev_open ? 'fa-chevron-down' : 'fa-chevron-right'; ?> accordion-icon text-gray-400 text-sm transition-transform duration-200"></i>
                </button>
                <div id="tab-reviews" class="product-tab-content <?php if (! $is_accordion_mode) { echo ($desktop_active === 'tab-reviews') ? 'md:block ' : 'md:hidden '; } ?> <?php echo $is_rev_open ? 'block' : 'hidden'; ?> p-4 sm:p-6 <?php echo $is_accordion_mode ? '' : 'md:p-0'; ?>">
                    <?php 
                        if ( comments_open() ) {
                            comments_template( '/woocommerce/single-product-reviews.php' );
                        } else {
                            echo '<p class="text-gray-500 italic">Ulasan ditutup untuk produk ini.</p>';
                        }
                    ?>
                </div>
            </div>
        </div>

        <script>
            // Toggle fungsi khusus accordion (bisa buka-tutup independen di PC & HP)
            function toggleProductAccordion(tabId, btn) {
                const content = document.getElementById(tabId);
                const icon = btn ? btn.querySelector('.accordion-icon') : null;
                if (!content) return;

                const isCurrentlyHidden = content.classList.contains('hidden') || (!content.classList.contains('block') && content.classList.contains('md:hidden'));

                if (isCurrentlyHidden) {
                    content.classList.remove('hidden', 'md:hidden');
                    content.classList.add('block');
                    if (icon) {
                        icon.classList.remove('fa-chevron-right');
                        icon.classList.add('fa-chevron-down');
                    }
                } else {
                    content.classList.remove('block');
                    content.classList.add('hidden');
                    if (icon) {
                        icon.classList.remove('fa-chevron-down');
                        icon.classList.add('fa-chevron-right');
                    }
                }
            }

            // Fungsi khusus tab horizontal (di PC jika memilih format Tab)
            function openProductTab(tabId, desktopBtn, mobileBtn) {
                const isMobile = window.innerWidth < 768;

                if (isMobile || !desktopBtn) {
                    toggleProductAccordion(tabId, mobileBtn);
                    return;
                }

                // Di desktop Tabs: Sembunyikan semua tab lainnya
                document.querySelectorAll('.product-tab-content').forEach(el => {
                    el.classList.remove('block', 'md:block');
                    el.classList.add('hidden', 'md:hidden');
                });
                
                // Tampilkan tab yang dipilih
                const targetContent = document.getElementById(tabId);
                if (targetContent) {
                    targetContent.classList.remove('hidden', 'md:hidden');
                    targetContent.classList.add('block', 'md:block');
                }
                
                // Update styling Tab Header di Desktop
                document.querySelectorAll('.product-tab-btn').forEach(el => {
                    el.classList.remove('text-primary-600', 'border-primary-600', 'font-semibold', 'active', 'bg-white');
                    el.classList.add('text-gray-500', 'border-transparent', 'font-medium');
                });
                
                if (desktopBtn) {
                    desktopBtn.classList.remove('text-gray-500', 'border-transparent', 'font-medium');
                    desktopBtn.classList.add('text-primary-600', 'border-primary-600', 'font-semibold', 'active', 'bg-white');
                }
            }
        </script>
        <!-- Produk Paling Diminati (Social Proof & Infinite Scroll ke Bawah) -->
        <?php
        $seller_id = get_the_author_meta('ID');
        $current_product_id = get_the_ID();
        $cats = wp_get_post_terms( $current_product_id, 'product_cat', array('fields' => 'ids') );
        $cats_csv = ( ! is_wp_error( $cats ) && ! empty( $cats ) ) ? implode(',', $cats) : '';
        
        $initial_args = function_exists('furnihub_get_popular_similar_args')
            ? furnihub_get_popular_similar_args($current_product_id, $cats, 1, 8)
            : array('post_type' => 'product', 'posts_per_page' => 8, 'post__not_in' => array($current_product_id));

        $related_query = new WP_Query($initial_args);

        // Fallback jika belum ada produk lain dalam kategori yang sama
        if ( ! $related_query->have_posts() && ! empty( $cats ) ) {
            unset($initial_args['tax_query']);
            $related_query = new WP_Query($initial_args);
        }

        if ( $related_query->have_posts() ) :
            $max_pages = $related_query->max_num_pages;
            $sim_sec_title = get_option('furnihub_similar_section_title', 'Produk Paling Diminati');
            if ( empty(trim($sim_sec_title)) ) $sim_sec_title = 'Produk Paling Diminati';
            $sim_sec_sub = get_option('furnihub_similar_section_subtitle', 'Pilihan favorit yang paling sering dipesan & dikonsultasikan pembeli minggu ini.');
        ?>
            <div class="px-3 md:px-0 mt-5 md:mt-12 border-t border-gray-100 pt-5 md:pt-10">
                <div class="flex items-center justify-between gap-3 mb-4 sm:mb-6">
                    <div>
                        <h2 class="text-base sm:text-xl font-bold text-gray-900 tracking-tight"><?php echo esc_html($sim_sec_title); ?></h2>
                        <?php if ( ! empty(trim($sim_sec_sub)) ) : ?>
                        <p class="text-xs text-gray-500 mt-0.5"><?php echo esc_html($sim_sec_sub); ?></p>
                        <?php endif; ?>
                    </div>
                    <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="text-xs sm:text-sm text-primary-600 font-semibold hover:text-primary-700 whitespace-nowrap inline-flex items-center gap-1 group shrink-0">
                        Lihat Semua <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
                    </a>
                </div>

                <!-- Vertical Product Grid -->
                <div id="furnihub-similar-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4 gap-2.5 sm:gap-5"<?php echo function_exists('furnihub_get_masonry_grid_attrs') ? furnihub_get_masonry_grid_attrs('2,3,4,4,4', 'gap-2.5 sm:gap-5') : ''; ?>>
                    <?php 
                    while ( $related_query->have_posts() ) : 
                        $related_query->the_post(); 
                        if ( function_exists('furnihub_render_product_card') ) {
                            furnihub_render_product_card( get_the_ID() );
                        }
                    endwhile; 
                    wp_reset_postdata(); 
                    ?>
                </div>

                <!-- Infinite Scroll Trigger Sentinel & Skeleton Loading Cards -->
                <div id="furnihub-infinite-sentinel" class="py-5 flex flex-col items-center justify-center text-center" data-page="1" data-max="<?php echo esc_attr($max_pages); ?>" data-cats="<?php echo esc_attr($cats_csv); ?>" data-exclude="<?php echo esc_attr($current_product_id); ?>">
                    <?php
                    if ( function_exists('furnihub_render_infinite_scroll_blocks') ) {
                        furnihub_render_infinite_scroll_blocks(
                            'furnihub-infinite-loader',
                            'furnihub-infinite-retry',
                            'furnihub-infinite-end',
                            'grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 sm:gap-5',
                            'Semua produk favorit pilihan sudah ditampilkan.',
                            ($max_pages <= 1)
                        );
                    }
                    ?>
                </div>
            </div>
        <?php endif; ?>

    </main>

    <!-- Sticky Bottom Bar untuk Single Product (Hanya Tampil di HP & Tablet: < 1024px) -->
    <!-- Menu Aksi Sesuai Gambar: Chat / Toko, Keranjang, Beli Pakai Promo / Chat WA -->
    <?php
    $sticky_cart_enabled = ! function_exists('furnihub_is_cart_enabled') || furnihub_is_cart_enabled();
    $sticky_wa_attention = function_exists('furnihub_is_wa_attention_enabled') && furnihub_is_wa_attention_enabled();
    $sticky_micro_hint   = trim((string) get_option('furnihub_wa_micro_hint', 'Balas cepat · Tanya ukuran & ongkir'));
    $sticky_wa_bg        = get_option('furnihub_wa_btn_bg_color', '#16a34a');
    $sticky_wa_color     = get_option('furnihub_wa_btn_text_color', '#ffffff');
    $is_compact_wa_mode  = ( ! $is_product_expired && ! $sticky_cart_enabled && ! empty($active_wa_number) );
    ?>
    <div class="furnihub-product-mobile-bar<?php echo $is_compact_wa_mode ? ' is-compact-wa' : ''; ?> fixed bottom-0 inset-x-0 bg-white border-t border-gray-200 z-40 py-2 px-3 sm:px-6 shadow-[0_-4px_20px_rgba(0,0,0,0.08)]">
        <?php if ( ! $is_product_expired && ! empty($active_wa_number) && function_exists('furnihub_render_wa_mascot') ) furnihub_render_wa_mascot('sticky'); ?>
        <div class="<?php echo $is_compact_wa_mode ? 'furnihub-compact-wa-inner' : 'max-w-4xl mx-auto flex items-center justify-between gap-2 sm:gap-3'; ?>">
            
            <?php if ( $is_product_expired ) : 
                $admin_mobile_msg = urlencode("Halo Admin FurniHub, saya tertarik dengan produk *" . get_the_title() . "* di toko *" . $store_name . "* (" . get_permalink() . " ). Karena status etalase produk ini kadaluarsa, bisakah dibantu info ketersediaannya? Terima kasih.");
            ?>
                <!-- Mode Kadaluarsa di HP: Alihkan ke WA Admin Web -->
                <a href="https://wa.me/<?php echo esc_attr($admin_wa_number); ?>?text=<?php echo $admin_mobile_msg; ?>" target="_blank" rel="noopener noreferrer" data-track-btn="whatsapp_admin" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" class="furnihub-track-btn flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition shadow-md shadow-emerald-600/20 whitespace-nowrap">
                    <i class="fa-brands fa-whatsapp text-lg"></i>
                    <span>Hubungi Admin Web (Tanya Produk)</span>
                </a>
            <?php else : ?>

                <?php $author_url = get_author_posts_url($seller_id); ?>

                <!-- Tombol 1: Chat Toko (Hanya tampil jika Keranjang ON, atau jika WA tidak aktif sebagai tombol Kunjungi Toko) -->
                <?php if ( $sticky_cart_enabled || empty($active_wa_number) ) : ?>
                    <?php if (!empty($active_wa_number)) : 
                        $chat_store_msg = function_exists('furnihub_build_wa_product_message') ? furnihub_build_wa_product_message($product->get_id()) : urlencode("Halo *" . $store_name . "*, saya ingin bertanya seputar produk *" . get_the_title() . "*: " . get_permalink() . " ");
                        $chat_store_wa_url = "https://wa.me/" . esc_attr($active_wa_number) . "?text=" . $chat_store_msg;
                    ?>
                        <a href="<?php echo esc_url($chat_store_wa_url); ?>" target="_blank" data-track-btn="chat_icon" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" class="furnihub-track-btn w-11 h-11 sm:w-12 sm:h-12 flex-shrink-0 flex items-center justify-center rounded-xl border border-gray-300 text-gray-700 hover:text-[#16a34a] hover:border-[#16a34a] bg-white transition shadow-2xs" title="Chat Toko">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </a>
                    <?php else : ?>
                        <a href="<?php echo esc_url($author_url); ?>" class="w-11 h-11 sm:w-12 sm:h-12 flex-shrink-0 flex items-center justify-center rounded-xl border border-gray-300 text-gray-700 hover:text-[#16a34a] hover:border-[#16a34a] bg-white transition shadow-2xs" title="Kunjungi Toko">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </a>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Tombol 2: Keranjang (+ Keranjang) -->
                <?php if ( $sticky_cart_enabled && $product->is_in_stock() ) : ?>
                    <button type="button" onclick="furnihubSubmitAddToCart(false)" data-track-btn="cart" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" class="furnihub-track-btn flex-1 sm:flex-none sm:px-6 py-2.5 sm:py-3 rounded-xl border-2 border-[#16a34a] text-[#16a34a] hover:bg-green-50 font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 transition shadow-2xs whitespace-nowrap">
                        <i class="fa-solid fa-cart-plus text-sm"></i>
                        <span>+ Keranjang</span>
                    </button>
                <?php endif; ?>

                <!-- Tombol 3: Chat WA Tunggal / Beli Sekarang -->
                <?php if ( ! empty($active_wa_number) ) : 
                    $sticky_wa_msg = function_exists('furnihub_build_wa_product_message') ? furnihub_build_wa_product_message($product->get_id()) : urlencode("Halo, saya ingin memesan produk *" . get_the_title() . "*: " . get_permalink() . " ");
                    $buy_wa_url = "https://wa.me/" . esc_attr($active_wa_number) . "?text=" . $sticky_wa_msg;
                ?>
                    <?php
                    $wa_sticky_label = trim((string) get_option('furnihub_wa_sticky_btn_text', 'Konsultasi & Pesan via WhatsApp'));
                    if ( $wa_sticky_label === '' || $wa_sticky_label === 'Konsultasi & Pesan via WhatsApp' ) {
                        $wa_compact_label = 'Pesan via WA';
                    } else {
                        $wa_compact_label = $wa_sticky_label;
                    }
                    $wa_compact_sub = ( $sticky_micro_hint !== '' ) ? 'Balas cepat' : '';
                    ?>
                    <a id="furnihub-sticky-wa-btn" href="<?php echo esc_url($buy_wa_url); ?>" target="_blank" rel="noopener noreferrer" data-track-btn="whatsapp" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" style="background-color: <?php echo esc_attr($sticky_wa_bg); ?> !important; color: <?php echo esc_attr($sticky_wa_color); ?> !important;" class="furnihub-track-btn<?php echo $sticky_wa_attention ? ' furnihub-wa-cta' : ''; ?> <?php echo $sticky_cart_enabled ? 'flex-1 sm:flex-none sm:px-6 min-h-[44px] py-2.5 sm:py-3 px-4 rounded-xl text-sm shadow-md shadow-green-600/20' : ''; ?> font-bold flex items-center justify-center gap-2 transition whitespace-nowrap">
                        <?php if ( $sticky_wa_attention ) : ?>
                            <span class="furnihub-wa-dot" aria-hidden="true"></span>
                        <?php endif; ?>
                        <i class="fa-brands fa-whatsapp text-xl shrink-0"></i>
                        <?php if ( $sticky_cart_enabled ) : ?>
                            <span>Chat WA</span>
                        <?php else : ?>
                            <span class="flex flex-col items-start leading-tight text-left min-w-0">
                                <span class="text-[13px] font-extrabold tracking-tight truncate furnihub-compact-wa-title"><?php echo esc_html($wa_compact_label); ?></span>
                                <?php if ( $wa_compact_sub !== '' ) : ?>
                                    <span class="text-[10px] font-medium opacity-90 leading-none furnihub-compact-wa-sub"><?php echo esc_html($wa_compact_sub); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                        <?php if ( $sticky_wa_attention ) : ?>
                            <span class="furnihub-wa-shimmer" aria-hidden="true"></span>
                        <?php endif; ?>
                    </a>
                <?php elseif ( $sticky_cart_enabled ) : ?>
                    <button type="button" onclick="furnihubSubmitAddToCart(true)" class="flex-1 sm:flex-none sm:px-6 py-2.5 sm:py-3 rounded-xl bg-[#16a34a] hover:bg-[#15803d] text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 transition shadow-md shadow-green-600/20 whitespace-nowrap">
                        <span>Beli Sekarang</span>
                    </button>
                <?php else : ?>
                    <a href="<?php echo esc_url($author_url); ?>" class="flex-1 sm:flex-none sm:px-6 py-2.5 sm:py-3 rounded-xl bg-[#16a34a] hover:bg-[#15803d] text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 transition shadow-md shadow-green-600/20 whitespace-nowrap">
                        <i class="fa-solid fa-store text-sm"></i>
                        <span>Kunjungi Toko</span>
                    </a>
                <?php endif; ?>

            <?php endif; ?>

        </div>
    </div>

    <style>
        /* Sticky Action Bar Product: Hanya tampil di HP & Tablet (< 1024px), Sembunyi di PC (>= 1024px) */
        @media (min-width: 1024px) {
            .furnihub-product-mobile-bar {
                display: none !important;
            }
        }
        @media (max-width: 1023px) {
            .furnihub-product-mobile-bar {
                display: block !important;
            }
        }

        input[type="number"]::-webkit-inner-spin-button, input[type="number"]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        input[type="number"] { -moz-appearance: textfield; }
        .thumb-scroll::-webkit-scrollbar { height: 6px; }
        .thumb-scroll::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 4px; }
        .thumb-scroll::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 4px; }
        .thumb-scroll::-webkit-scrollbar-thumb:hover { background: #9ca3af; }
        #furnihub-similar-track::-webkit-scrollbar { display: none; }
        #furnihub-similar-track { -ms-overflow-style: none; scrollbar-width: none; }
    </style>

    <!-- Fullscreen Image Lightbox Modal -->
    <div id="furnihub-lightbox" class="fixed inset-0 z-[9999] hidden bg-black/95 flex flex-col justify-between select-none" role="dialog" aria-modal="true" aria-label="Pratinjau Foto Produk">
        <!-- Top Toolbar -->
        <div class="flex items-center justify-between px-4 sm:px-6 py-3 text-white bg-black/40 border-b border-white/10">
            <div class="flex items-center gap-3 min-w-0">
                <span id="lightbox-counter" class="text-xs sm:text-sm font-semibold bg-white/15 px-2.5 py-1 rounded-full shrink-0">1 / 1</span>
                <span class="text-xs sm:text-sm text-gray-300 truncate hidden sm:inline"><?php echo esc_html( get_the_title() ); ?></span>
            </div>
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <button type="button" onclick="adjustLightboxZoom(-0.5)" class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center transition" title="Perkecil"><i class="fa-solid fa-magnifying-glass-minus text-sm"></i></button>
                <span id="lightbox-zoom-label" class="text-xs font-semibold w-12 text-center">100%</span>
                <button type="button" onclick="adjustLightboxZoom(0.5)" class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center transition" title="Perbesar"><i class="fa-solid fa-magnifying-glass-plus text-sm"></i></button>
                <button type="button" onclick="resetLightboxZoom()" class="px-2.5 h-9 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold transition hidden sm:inline-flex items-center">Reset</button>
                <button type="button" onclick="closeProductLightbox()" class="w-9 h-9 ml-1 rounded-lg bg-white/15 hover:bg-red-600 flex items-center justify-center transition" aria-label="Tutup"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
        </div>

        <!-- Main Viewport -->
        <div class="relative flex-1 flex items-center justify-center overflow-hidden p-3 sm:p-6" id="lightbox-stage" onclick="if(event.target === this) closeProductLightbox()">
            <button type="button" id="lightbox-prev" onclick="event.stopPropagation(); stepProductLightbox(-1)" class="hidden absolute left-2 sm:left-5 top-1/2 -translate-y-1/2 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white/15 hover:bg-white/30 text-white flex items-center justify-center transition z-20" aria-label="Foto Sebelumnya">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <img id="lightbox-img" src="" alt="<?php the_title_attribute(); ?>" class="max-w-full max-h-full w-auto h-auto object-contain transition-transform duration-150 cursor-zoom-in" style="max-height: 78vh; max-width: 92vw;" onclick="event.stopPropagation(); toggleLightboxClickZoom(event);">
            <button type="button" id="lightbox-next" onclick="event.stopPropagation(); stepProductLightbox(1)" class="hidden absolute right-2 sm:right-5 top-1/2 -translate-y-1/2 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white/15 hover:bg-white/30 text-white flex items-center justify-center transition z-20" aria-label="Foto Berikutnya">
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>

        <!-- Bottom Thumbnails -->
        <div id="lightbox-thumbs" class="hidden px-4 py-3 bg-black/50 border-t border-white/10 flex items-center justify-center gap-2 overflow-x-auto thumb-scroll"></div>
    </div>

    <script>
        const furnihubGalleryImages = <?php echo wp_json_encode( array_values($gallery_urls) ); ?>;
        let currentGalleryIndex = 0;
        let lightboxIndex = 0;
        let lightboxZoom = 1;

        function changeImage(newSrc, element, idx) {
            const mainImgEl = document.getElementById('main-image');
            if (mainImgEl) {
                mainImgEl.removeAttribute('srcset');
                mainImgEl.removeAttribute('sizes');
                mainImgEl.removeAttribute('width');
                mainImgEl.removeAttribute('height');
                mainImgEl.src = newSrc;
            }
            if (typeof idx === 'number') {
                currentGalleryIndex = idx;
            }
            const thumbs = document.querySelectorAll('.thumbnail-btn');
            thumbs.forEach(thumb => {
                thumb.classList.remove('border-primary-500');
                thumb.classList.add('border-transparent');
            });
            if (element) {
                element.classList.remove('border-transparent');
                element.classList.add('border-primary-500');
            }
        }

        function openProductLightbox(index) {
            if (!furnihubGalleryImages || furnihubGalleryImages.length === 0) return;
            const modal = document.getElementById('furnihub-lightbox');
            if (!modal) return;
            lightboxIndex = (typeof index === 'number' && index >= 0 && index < furnihubGalleryImages.length) ? index : 0;
            resetLightboxZoom();
            renderLightboxView();
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';

            // Reset hover zoom on main image so it stays clean behind modal
            const mainImgEl = document.getElementById('main-image');
            if (mainImgEl) {
                mainImgEl.style.transformOrigin = 'center center';
                mainImgEl.style.transform = 'scale(1)';
            }
        }

        function closeProductLightbox() {
            const modal = document.getElementById('furnihub-lightbox');
            if (!modal) return;
            modal.classList.add('hidden');
            document.body.style.overflow = '';
            resetLightboxZoom();
        }

        function stepProductLightbox(delta) {
            if (!furnihubGalleryImages || furnihubGalleryImages.length <= 1) return;
            lightboxIndex = (lightboxIndex + delta + furnihubGalleryImages.length) % furnihubGalleryImages.length;
            resetLightboxZoom();
            renderLightboxView();
        }

        function renderLightboxView() {
            const img = document.getElementById('lightbox-img');
            const counter = document.getElementById('lightbox-counter');
            const prevBtn = document.getElementById('lightbox-prev');
            const nextBtn = document.getElementById('lightbox-next');
            const thumbsWrap = document.getElementById('lightbox-thumbs');

            if (img) img.src = furnihubGalleryImages[lightboxIndex];
            if (counter) counter.textContent = (lightboxIndex + 1) + ' / ' + furnihubGalleryImages.length;

            const hasMultiple = furnihubGalleryImages.length > 1;
            if (prevBtn) prevBtn.classList.toggle('hidden', !hasMultiple);
            if (nextBtn) nextBtn.classList.toggle('hidden', !hasMultiple);

            if (thumbsWrap) {
                if (hasMultiple) {
                    thumbsWrap.classList.remove('hidden');
                    thumbsWrap.innerHTML = '';
                    furnihubGalleryImages.forEach(function(url, i) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'w-14 h-14 rounded-lg overflow-hidden border-2 bg-white/10 p-0.5 shrink-0 transition ' + (i === lightboxIndex ? 'border-primary-500' : 'border-transparent opacity-60 hover:opacity-100');
                        btn.onclick = function(e) {
                            e.stopPropagation();
                            lightboxIndex = i;
                            resetLightboxZoom();
                            renderLightboxView();
                        };
                        const tImg = document.createElement('img');
                        tImg.src = url;
                        tImg.className = 'w-full h-full object-contain';
                        btn.appendChild(tImg);
                        thumbsWrap.appendChild(btn);
                    });
                } else {
                    thumbsWrap.classList.add('hidden');
                }
            }
        }

        function applyLightboxZoom(originX, originY) {
            const img = document.getElementById('lightbox-img');
            const label = document.getElementById('lightbox-zoom-label');
            if (!img) return;
            if (typeof originX === 'number' && typeof originY === 'number') {
                img.style.transformOrigin = `${originX}% ${originY}%`;
            } else if (lightboxZoom <= 1) {
                img.style.transformOrigin = 'center center';
            }
            img.style.transform = `scale(${lightboxZoom})`;
            img.style.cursor = lightboxZoom > 1 ? 'zoom-out' : 'zoom-in';
            if (label) label.textContent = Math.round(lightboxZoom * 100) + '%';
        }

        function adjustLightboxZoom(step) {
            lightboxZoom = Math.min(3, Math.max(1, lightboxZoom + step));
            applyLightboxZoom();
        }

        function resetLightboxZoom() {
            lightboxZoom = 1;
            applyLightboxZoom(50, 50);
        }

        function toggleLightboxClickZoom(e) {
            if (lightboxZoom > 1) {
                resetLightboxZoom();
            } else {
                const img = document.getElementById('lightbox-img');
                if (img) {
                    const rect = img.getBoundingClientRect();
                    const x = ((e.clientX - rect.left) / rect.width) * 100;
                    const y = ((e.clientY - rect.top) / rect.height) * 100;
                    lightboxZoom = 2;
                    applyLightboxZoom(x, y);
                }
            }
        }

        const lightboxImgEl = document.getElementById('lightbox-img');
        if (lightboxImgEl) {
            lightboxImgEl.addEventListener('mousemove', function(e) {
                if (lightboxZoom <= 1) return;
                const rect = lightboxImgEl.getBoundingClientRect();
                const x = ((e.clientX - rect.left) / rect.width) * 100;
                const y = ((e.clientY - rect.top) / rect.height) * 100;
                lightboxImgEl.style.transformOrigin = `${x}% ${y}%`;
            });
        }

        document.addEventListener('keydown', function(e) {
            const modal = document.getElementById('furnihub-lightbox');
            if (!modal || modal.classList.contains('hidden')) return;
            if (e.key === 'Escape') closeProductLightbox();
            if (e.key === 'ArrowLeft') stepProductLightbox(-1);
            if (e.key === 'ArrowRight') stepProductLightbox(1);
        });

        // Touch swipe navigation on mobile Lightbox
        const lightboxStage = document.getElementById('lightbox-stage');
        if (lightboxStage) {
            let touchStartX = 0;
            let touchStartY = 0;
            lightboxStage.addEventListener('touchstart', function(e) {
                if (e.touches && e.touches.length === 1) {
                    touchStartX = e.touches[0].clientX;
                    touchStartY = e.touches[0].clientY;
                }
            }, { passive: true });
            lightboxStage.addEventListener('touchend', function(e) {
                if (lightboxZoom > 1 || !e.changedTouches || e.changedTouches.length !== 1) return;
                const dx = e.changedTouches[0].clientX - touchStartX;
                const dy = e.changedTouches[0].clientY - touchStartY;
                if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) {
                    stepProductLightbox(dx < 0 ? 1 : -1);
                }
            }, { passive: true });
        }

        // Share Menu Logic
        function toggleShareMenu() {
            const menu = document.getElementById('share-menu');
            menu.classList.toggle('hidden');
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert('Tautan berhasil disalin!');
                document.getElementById('share-menu').classList.add('hidden');
            });
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('share-menu');
            const shareBtn = event.target.closest('button[aria-label="Bagikan"]');
            if (menu && !menu.classList.contains('hidden') && !shareBtn && !menu.contains(event.target)) {
                menu.classList.add('hidden');
            }
        });

        // Zoom Image Logic (Desktop Hover 2.5x dipertahankan)
        const zoomContainer = document.getElementById('zoom-container');
        const mainImage = document.getElementById('main-image');
        if (zoomContainer && mainImage) {
            if (mainImage.complete) {
                zoomContainer.classList.add('is-loaded');
            }
            const canHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;
            zoomContainer.addEventListener('mousemove', function(e) {
                if (!canHover) return;
                const rect = zoomContainer.getBoundingClientRect();
                const x = ((e.clientX - rect.left) / rect.width) * 100;
                const y = ((e.clientY - rect.top) / rect.height) * 100;
                mainImage.style.transformOrigin = `${x}% ${y}%`;
                mainImage.style.transform = 'scale(2.5)';
            });
            zoomContainer.addEventListener('mouseleave', function() {
                mainImage.style.transformOrigin = 'center center';
                mainImage.style.transform = 'scale(1)';
            });
        }

        // Tracking Kunjungan / Klik Produk (Hanya dihitung saat halaman benar-benar aktif/dilihat, bukan saat prerender)
        (function() {
            const pId = '<?php echo esc_js( get_the_ID() ); ?>';
            const sendProductView = function() {
                if (pId && window.fetch) {
                    const viewData = new FormData();
                    viewData.append('action', 'furnihub_track_button');
                    viewData.append('product_id', pId);
                    viewData.append('button_type', 'view');
                    fetch('<?php echo esc_url( admin_url('admin-ajax.php') ); ?>', {
                        method: 'POST',
                        body: viewData,
                        keepalive: true
                    }).catch(function(e){ console.log(e); });
                }
            };
            if (document.prerendering) {
                document.addEventListener('prerenderingchange', sendProductView, { once: true });
            } else {
                sendProductView();
            }
        })();

        // Tracking Klik Button Masukkan Keranjang & Chat Penjual
        document.querySelectorAll('.furnihub-track-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const pId = this.getAttribute('data-product-id');
                const btnType = this.getAttribute('data-track-btn');
                if (pId && btnType && window.fetch) {
                    const formData = new FormData();
                    formData.append('action', 'furnihub_track_button');
                    formData.append('product_id', pId);
                    formData.append('button_type', btnType);

                    // Kirim async beacon / fetch tanpa mengganggu transisi / submit form
                    fetch('<?php echo esc_url( admin_url('admin-ajax.php') ); ?>', {
                        method: 'POST',
                        body: formData,
                        keepalive: true
                    }).catch(function(e){ console.log(e); });
                }
            });
        });

        // Infinite Scroll Logic untuk Produk Serupa (memakai engine bersama dari footer)
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.furnihubInitInfiniteScroll !== 'function') return;
            window.furnihubInitInfiniteScroll({
                sentinelId: 'furnihub-infinite-sentinel',
                gridId: 'furnihub-similar-grid',
                loaderId: 'furnihub-infinite-loader',
                retryId: 'furnihub-infinite-retry',
                endId: 'furnihub-infinite-end',
                ajaxUrl: '<?php echo esc_url(admin_url("admin-ajax.php")); ?>',
                onlyMobile: false,
                buildPayload: function(nextPage, sentinel) {
                    const formData = new FormData();
                    formData.append('action', 'furnihub_load_more_similar');
                    formData.append('page', nextPage);
                    formData.append('categories', sentinel.getAttribute('data-cats') || '');
                    formData.append('exclude_id', sentinel.getAttribute('data-exclude') || '');
                    return formData;
                }
            });
        });

        // 1x denyut halus pada tombol WA sticky saat pengunjung mulai scroll ke bawah
        (function() {
            const stickyWa = document.getElementById('furnihub-sticky-wa-btn');
            if (!stickyWa || !stickyWa.classList.contains('furnihub-wa-cta')) return;
            let nudged = false;
            const onScrollCue = function() {
                if (nudged || window.scrollY < 240) return;
                nudged = true;
                stickyWa.classList.add('furnihub-wa-nudge');
                window.removeEventListener('scroll', onScrollCue);
            };
            window.addEventListener('scroll', onScrollCue, { passive: true });
        })();

        // Handler Tombol Keranjang / Beli Sekarang di Bottom Sticky Bar
        function furnihubSubmitAddToCart(isBuyNow) {
            const form = document.querySelector('form.cart');
            if (!form) return;

            // Jika "Beli Sekarang", tambahkan input redirect ke checkout jika didukung
            if (isBuyNow) {
                let buyInput = form.querySelector('input[name="furnihub_buy_now"]');
                if (!buyInput) {
                    buyInput = document.createElement('input');
                    buyInput.type = 'hidden';
                    buyInput.name = 'furnihub_buy_now';
                    buyInput.value = '1';
                    form.appendChild(buyInput);
                }
            }

            // Cari tombol submit bawaan
            const submitBtn = form.querySelector('button[name="add-to-cart"], button[type="submit"]');
            if (submitBtn) {
                submitBtn.click();
            } else {
                form.submit();
            }
        }
    </script>
<?php
endwhile;

get_footer(); 
?>
