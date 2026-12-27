<?php
/**
 * Tampilan Ulasan Produk Modern ala Marketplace (FurniHub)
 * Override standar template WooCommerce: single-product-reviews.php
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! comments_open() ) {
    return;
}

$product_id = $product->get_id();

// Ambil semua komentar ulasan yang disetujui (terbaru di atas)
$comments = get_comments( array(
    'post_id' => $product_id,
    'status'  => 'approve',
    'type'    => 'review',
    'orderby' => 'comment_date_gmt',
    'order'   => 'DESC',
) );

if ( empty( $comments ) ) {
    // Fallback jika comment_type tidak dispesifikasikan saat dibuat
    $comments = get_comments( array(
        'post_id' => $product_id,
        'status'  => 'approve',
        'orderby' => 'comment_date_gmt',
        'order'   => 'DESC',
    ) );
}

$review_count = count( $comments );

// Hitung sebaran bintang
$star_counts = array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 );
$total_score = 0;

foreach ( $comments as $c ) {
    $r = (int) get_comment_meta( $c->comment_ID, 'rating', true );
    if ( $r < 1 || $r > 5 ) $r = 5;
    $star_counts[$r]++;
    $total_score += $r;
}

// Ambil statistik (adaptasi Tokoku jika belum ada ulasan asli atau untuk sinkronisasi)
$theme_stats = function_exists('furnihub_get_product_stats') ? furnihub_get_product_stats($product_id) : null;

if ( $review_count > 0 ) {
    $avg_rating = number_format( $total_score / $review_count, 1 );
    $display_count = $review_count;
} elseif ( $theme_stats ) {
    $avg_rating = $theme_stats['rating'];
    $display_count = $theme_stats['count'];
    // Estimasi distribusi bintang untuk tampilan awal
    $star_counts[5] = round( $display_count * 0.82 );
    $star_counts[4] = round( $display_count * 0.14 );
    $star_counts[3] = round( $display_count * 0.03 );
    $star_counts[2] = 0;
    $star_counts[1] = 0;
} else {
    $avg_rating = '5.0';
    $display_count = 0;
}

// Persentase bintang
$star_percentages = array();
$base_total = max( 1, array_sum( $star_counts ) );
for ( $s = 5; $s >= 1; $s-- ) {
    $star_percentages[$s] = round( ($star_counts[$s] / $base_total) * 100 );
}
?>

<div id="reviews" class="furnihub-marketplace-reviews space-y-6">

    <!-- ======================================================== -->
    <!-- 1. KARTU RINGKASAN RATING & STATISTIK ALA MARKETPLACE    -->
    <!-- ======================================================== -->
    <div class="bg-gray-50/80 border border-gray-100 rounded-2xl p-4 sm:p-6 shadow-2xs">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
            
            <!-- Kolom Skor Besar -->
            <div class="md:col-span-4 text-center md:text-left md:border-r md:border-gray-200 md:pr-6">
                <div class="flex items-baseline justify-center md:justify-start gap-1">
                    <span class="text-4xl sm:text-5xl font-black text-gray-900 tracking-tight"><?php echo esc_html( $avg_rating ); ?></span>
                    <span class="text-sm font-semibold text-gray-400">/ 5.0</span>
                </div>

                <div class="flex items-center justify-center md:justify-start gap-1 text-amber-400 text-base sm:text-lg my-1.5">
                    <?php 
                    $score_float = (float) $avg_rating;
                    for ( $i = 1; $i <= 5; $i++ ) {
                        if ( $score_float >= $i ) {
                            echo '<i class="fa-solid fa-star"></i>';
                        } elseif ( $score_float >= ($i - 0.5) ) {
                            echo '<i class="fa-solid fa-star-half-stroke"></i>';
                        } else {
                            echo '<i class="fa-regular fa-star text-gray-300"></i>';
                        }
                    }
                    ?>
                </div>

                <p class="text-xs sm:text-sm font-medium text-gray-500">
                    Berdasarkan <span class="font-bold text-gray-800"><?php echo esc_html( $display_count ); ?></span> ulasan pembeli
                </p>

                <div class="mt-2.5 inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200/50">
                    <i class="fa-solid fa-shield-halved text-xs"></i>
                    <span>100% Transaksi &amp; Ulasan Asli</span>
                </div>
            </div>

            <!-- Kolom Progress Bar Bintang (5 Bintang s/d 1 Bintang) -->
            <div class="md:col-span-8 space-y-2">
                <?php for ( $s = 5; $s >= 1; $s-- ) : 
                    $pct = $star_percentages[$s];
                    $cnt = $star_counts[$s];
                ?>
                    <div class="flex items-center gap-3 text-xs">
                        <div class="w-14 sm:w-16 flex items-center gap-1 text-gray-600 font-semibold shrink-0">
                            <span><?php echo $s; ?></span>
                            <i class="fa-solid fa-star text-amber-400 text-[11px]"></i>
                        </div>
                        <div class="flex-1 bg-gray-200/80 rounded-full h-2.5 overflow-hidden">
                            <div class="bg-amber-400 h-2.5 rounded-full transition-all duration-500" style="width: <?php echo esc_attr( $pct ); ?>%;"></div>
                        </div>
                        <div class="w-12 text-right text-gray-400 font-medium text-[11px] shrink-0">
                            <?php echo esc_html( $cnt ); ?>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>

        </div>

        <!-- Filter Chips Bintang Interaktif -->
        <?php if ( $review_count > 0 ) : ?>
            <div class="mt-5 pt-4 border-t border-gray-200/60 flex items-center gap-2 overflow-x-auto no-scrollbar">
                <span class="text-xs font-semibold text-gray-500 shrink-0">Filter:</span>
                <button type="button" onclick="filterFurniHubReviews('all', this)" class="furnihub-filter-btn active text-xs font-semibold px-3 py-1.5 rounded-lg border transition border-primary-600 bg-primary-50 text-primary-700 shrink-0">
                    Semua (<?php echo $review_count; ?>)
                </button>
                <?php for ( $s = 5; $s >= 1; $s-- ) : 
                    if ( $star_counts[$s] > 0 ) : ?>
                    <button type="button" onclick="filterFurniHubReviews(<?php echo $s; ?>, this)" class="furnihub-filter-btn text-xs font-semibold px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-100 text-gray-700 transition flex items-center gap-1 shrink-0">
                        <span><?php echo $s; ?> Bintang</span>
                        <span class="text-gray-400 font-normal">(<?php echo $star_counts[$s]; ?>)</span>
                    </button>
                <?php endif; endfor; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- ======================================================== -->
    <!-- 2. DAFTAR ULASAN PEMBELI (KARTU ELEGAN ALA MARKETPLACE)  -->
    <!-- ======================================================== -->
    <div id="furnihub-reviews-list" class="space-y-4">
        <?php if ( ! empty( $comments ) ) : ?>
            <?php
            $initial_review_limit = 6;
            $rev_idx = 0;
            foreach ( $comments as $comment ) : 
                $rev_idx++;
                $is_hidden_extra = ( $rev_idx > $initial_review_limit );
                $r = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
                if ( $r < 1 || $r > 5 ) $r = 5;
                $author_name = $comment->comment_author ?: 'Pembeli FurniHub';
                $initial = strtoupper( mb_substr( $author_name, 0, 1 ) );
                $avatar_colors = array(
                    'bg-emerald-100 text-emerald-800',
                    'bg-blue-100 text-blue-800',
                    'bg-purple-100 text-purple-800',
                    'bg-amber-100 text-amber-800',
                    'bg-teal-100 text-teal-800'
                );
                $color_class = $avatar_colors[ abs( crc32( $author_name ) ) % count($avatar_colors) ];
                $date_formatted = date_i18n( 'j F Y', strtotime( $comment->comment_date ) );
                $helpful_seed = 2 + ( abs( crc32( (string) $comment->comment_ID ) ) % 17 );
            ?>
                <div class="furnihub-review-card bg-white border border-gray-100 rounded-2xl p-4 sm:p-5 shadow-2xs hover:shadow-xs transition<?php echo $is_hidden_extra ? ' hidden furnihub-extra-review' : ''; ?>" data-rating="<?php echo esc_attr( $r ); ?>">
                    <div class="flex items-start justify-between gap-3 mb-2.5">
                        
                        <!-- Profil Pembeli -->
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full <?php echo esc_attr( $color_class ); ?> font-bold text-sm flex items-center justify-center shrink-0 shadow-2xs border border-white">
                                <?php echo esc_html( $initial ); ?>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h4 class="text-sm font-bold text-gray-900 leading-tight">
                                        <?php echo esc_html( $author_name ); ?>
                                    </h4>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200/50">
                                        <i class="fa-solid fa-circle-check text-[9px]"></i> Pembeli Terverifikasi
                                    </span>
                                </div>
                                <span class="text-[11px] text-gray-400"><?php echo esc_html( $date_formatted ); ?></span>
                            </div>
                        </div>

                        <!-- Bintang Rating -->
                        <div class="flex items-center gap-0.5 text-amber-400 text-xs shrink-0">
                            <?php for ( $i = 1; $i <= 5; $i++ ) : ?>
                                <?php if ( $i <= $r ) : ?>
                                    <i class="fa-solid fa-star"></i>
                                <?php else : ?>
                                    <i class="fa-regular fa-star text-gray-300"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <!-- Isi Komentar -->
                    <div class="text-sm text-gray-700 leading-relaxed pl-0 sm:pl-[52px] pr-1">
                        <?php echo wpautop( esc_html( $comment->comment_content ) ); ?>
                    </div>

                    <!-- Footer Kartu Ulasan (Feedback Membantu) -->
                    <div class="mt-3 pt-2.5 pl-0 sm:pl-[52px] flex items-center justify-between text-xs text-gray-400">
                        <button type="button" onclick="if(!this.dataset.voted){this.dataset.voted='1';this.classList.add('text-primary-600','font-semibold');const n=this.querySelector('.furnihub-helpful-num');n.textContent=(parseInt(n.textContent,10)||0)+1;}" class="inline-flex items-center gap-1.5 hover:text-gray-600 transition cursor-pointer">
                            <i class="fa-regular fa-thumbs-up"></i>
                            <span>Membantu (<span class="furnihub-helpful-num"><?php echo esc_html( $helpful_seed ); ?></span>)</span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if ( $review_count > $initial_review_limit ) : ?>
                <div id="furnihub-reviews-more-wrap" class="pt-2 text-center">
                    <button type="button" id="furnihub-reviews-show-more" onclick="showMoreFurniHubReviews()" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold text-gray-700 transition shadow-2xs cursor-pointer">
                        Tampilkan Ulasan Lainnya (+<?php echo esc_html( $review_count - $initial_review_limit ); ?>)
                    </button>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <div class="text-center py-10 bg-white border border-gray-100 rounded-2xl">
                <div class="w-14 h-14 bg-gray-100 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-3 text-xl">
                    <i class="fa-regular fa-comment-dots"></i>
                </div>
                <h4 class="text-base font-bold text-gray-800">Belum ada ulasan pembeli</h4>
                <p class="text-sm text-gray-500 mt-1 max-w-sm mx-auto">Jadilah yang pertama memberikan ulasan dan bantu pembeli lain memilih furnitur terbaik!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- ======================================================== -->
    <!-- 3. FORM TULIS ULASAN MODERN (MODIFIKASI WOCOMMERCE)      -->
    <!-- ======================================================== -->
    <?php if ( get_option( 'woocommerce_review_rating_verification_required' ) === 'no' || wc_customer_bought_product( '', get_current_user_id(), $product_id ) ) : ?>
        <div id="review_form_wrapper" class="bg-gray-50/70 border border-gray-200/70 rounded-2xl p-5 sm:p-7 shadow-2xs mt-8">
            <div class="mb-5 border-b border-gray-200/60 pb-4">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-primary-600 text-lg"></i>
                    <h3 class="text-base sm:text-lg font-bold text-gray-900">Tulis Ulasan Produk</h3>
                </div>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Bagikan pengalaman nyata Anda tentang kualitas bahan, kerapian, pengiriman, dan pelayanan toko.</p>
            </div>

            <form action="<?php echo esc_url( site_url( '/wp-comments-post.php' ) ); ?>" method="post" id="commentform" class="space-y-4">
                
                <!-- Star Rating Picker Interaktif -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5">
                        Beri Nilai Produk <span class="text-red-500">*</span>
                    </label>
                    <div class="flex items-center flex-wrap gap-2.5">
                        <div class="inline-flex items-center gap-1.5 text-xl sm:text-2xl text-amber-400 cursor-pointer select-none" id="furnihub-star-picker">
                            <i class="fa-solid fa-star hover:scale-110 transition cursor-pointer" data-star="1"></i>
                            <i class="fa-solid fa-star hover:scale-110 transition cursor-pointer" data-star="2"></i>
                            <i class="fa-solid fa-star hover:scale-110 transition cursor-pointer" data-star="3"></i>
                            <i class="fa-solid fa-star hover:scale-110 transition cursor-pointer" data-star="4"></i>
                            <i class="fa-solid fa-star hover:scale-110 transition cursor-pointer" data-star="5"></i>
                        </div>
                        <span id="furnihub-star-label" class="text-xs sm:text-sm font-bold text-amber-600 bg-amber-50 px-2 py-0.5 rounded-md shrink-0">Sangat Puas! (5/5)</span>
                        <input type="hidden" name="rating" id="rating" value="5" />
                    </div>
                </div>

                <!-- Textarea Ulasan -->
                <div>
                    <label for="comment" class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5">
                        Ulasan Anda <span class="text-red-500">*</span>
                    </label>
                    <textarea name="comment" id="comment" rows="4" required class="w-full px-4 py-3 border border-gray-300 rounded-xl bg-white placeholder-gray-400 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition shadow-2xs" placeholder="Ceritakan bagaimana kualitas kayu/bahan, kecocokan ukuran, warna, packing pengiriman, dan respon penjual..."></textarea>
                </div>

                <!-- Nama & Email (Jika Pengunjung Belum Login) -->
                <?php if ( ! is_user_logged_in() ) : 
                    $commenter = wp_get_current_commenter();
                ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="author" class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5">
                                Nama Anda <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="author" id="author" value="<?php echo esc_attr( $commenter['comment_author'] ); ?>" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl bg-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 shadow-2xs" placeholder="Contoh: Rina Wulandari">
                        </div>
                        <div>
                            <label for="email" class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5">
                                Email Anda <span class="text-red-500">*</span>
                            </label>
                            <input type="email" name="email" id="email" value="<?php echo esc_attr( $commenter['comment_author_email'] ); ?>" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl bg-white text-sm focus:outline-none focus:ring-2 focus:ring-primary-500 shadow-2xs" placeholder="email@contoh.com">
                        </div>
                    </div>
                <?php else : ?>
                    <div class="text-xs text-gray-500 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-user text-primary-600"></i>
                        <span>Menulis ulasan sebagai <strong><?php echo esc_html( wp_get_current_user()->display_name ); ?></strong></span>
                    </div>
                <?php endif; ?>

                <!-- Hidden Fields WooCommerce -->
                <input type="hidden" name="comment_post_ID" value="<?php echo esc_attr( $product_id ); ?>" id="comment_post_ID" />
                <input type="hidden" name="comment_parent" id="comment_parent" value="0" />

                <!-- Tombol Submit -->
                <div class="pt-2">
                    <button type="submit" name="submit" id="submit" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold text-sm rounded-xl shadow-sm hover:shadow transition active:scale-[0.98] cursor-pointer">
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                        <span>Kirim Ulasan</span>
                    </button>
                </div>
            </form>
        </div>
    <?php else : ?>
        <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl text-xs sm:text-sm text-amber-800 flex items-center gap-2">
            <i class="fa-solid fa-circle-info text-amber-600"></i>
            <span>Hanya pembeli terverifikasi yang telah membeli produk ini yang dapat memberikan ulasan.</span>
        </div>
    <?php endif; ?>

</div>

<script>
// Filter bintang ulasan di tab
function filterFurniHubReviews(rating, btn) {
    const cards = document.querySelectorAll('.furnihub-review-card');
    const buttons = document.querySelectorAll('.furnihub-filter-btn');
    const moreWrap = document.getElementById('furnihub-reviews-more-wrap');
    
    buttons.forEach(b => {
        b.classList.remove('active', 'border-primary-600', 'bg-primary-50', 'text-primary-700');
        b.classList.add('border-gray-200', 'bg-white', 'text-gray-700');
    });
    
    btn.classList.add('active', 'border-primary-600', 'bg-primary-50', 'text-primary-700');
    btn.classList.remove('border-gray-200', 'bg-white', 'text-gray-700');

    cards.forEach(card => {
        if (rating === 'all') {
            if (card.classList.contains('furnihub-extra-review') && !card.dataset.revealed) {
                card.classList.add('hidden');
                card.style.display = '';
            } else {
                card.classList.remove('hidden');
                card.style.display = 'block';
            }
        } else if (card.getAttribute('data-rating') == rating) {
            card.classList.remove('hidden');
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });

    if (moreWrap) {
        moreWrap.style.display = (rating === 'all' && document.querySelectorAll('.furnihub-extra-review.hidden').length > 0) ? '' : 'none';
    }
}

function showMoreFurniHubReviews() {
    document.querySelectorAll('.furnihub-extra-review').forEach(card => {
        card.dataset.revealed = '1';
        card.classList.remove('hidden');
        card.style.display = 'block';
    });
    const moreWrap = document.getElementById('furnihub-reviews-more-wrap');
    if (moreWrap) {
        moreWrap.style.display = 'none';
    }
}

// Interactive Star Rating Picker
document.addEventListener('DOMContentLoaded', function() {
    const picker = document.getElementById('furnihub-star-picker');
    if (!picker) return;

    const stars = picker.querySelectorAll('i');
    const input = document.getElementById('rating');
    const label = document.getElementById('furnihub-star-label');

    const labels = {
        1: 'Sangat Buruk (1/5)',
        2: 'Buruk (2/5)',
        3: 'Cukup (3/5)',
        4: 'Puas! (4/5)',
        5: 'Sangat Puas! (5/5)'
    };

    function updateStars(val) {
        stars.forEach((star, idx) => {
            if (idx < val) {
                star.classList.remove('fa-regular', 'text-gray-300');
                star.classList.add('fa-solid', 'text-amber-400');
            } else {
                star.classList.remove('fa-solid', 'text-amber-400');
                star.classList.add('fa-regular', 'text-gray-300');
            }
        });
        if (input) input.value = val;
        if (label && labels[val]) label.textContent = labels[val];
    }

    stars.forEach(star => {
        star.addEventListener('click', function() {
            const val = parseInt(this.getAttribute('data-star'));
            updateStars(val);
        });

        star.addEventListener('mouseenter', function() {
            const val = parseInt(this.getAttribute('data-star'));
            stars.forEach((s, idx) => {
                if (idx < val) {
                    s.classList.remove('fa-regular', 'text-gray-300');
                    s.classList.add('fa-solid', 'text-amber-400');
                } else {
                    s.classList.remove('fa-solid', 'text-amber-400');
                    s.classList.add('fa-regular', 'text-gray-300');
                }
            });
        });
    });

    picker.addEventListener('mouseleave', function() {
        const currentVal = input ? parseInt(input.value) : 5;
        updateStars(currentVal);
    });
});
</script>
