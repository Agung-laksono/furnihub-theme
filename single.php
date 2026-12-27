<?php 
// single.php - Halaman detail artikel blog
get_header(); 
?>

<!-- Breadcrumbs Bar -->
<div class="bg-white border-b border-gray-100">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5">
        <nav class="flex text-xs sm:text-sm text-gray-500 overflow-x-auto no-scrollbar py-1" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 sm:space-x-1.5 whitespace-nowrap">
                <li class="inline-flex items-center shrink-0">
                    <a href="<?php echo home_url(); ?>" class="hover:text-primary-600 transition-colors flex items-center gap-1">
                        <i class="fa-solid fa-house text-xs text-gray-400"></i>
                        <span>Beranda</span>
                    </a>
                </li>
                <li class="shrink-0">
                    <div class="flex items-center">
                        <i class="fa-solid fa-chevron-right text-[10px] mx-1 sm:mx-1.5 text-gray-400 shrink-0"></i>
                        <?php 
                        $blog_link = get_option('furnihub_nav_inspiration_link');
                        if (empty($blog_link) || $blog_link === '#') {
                            $blog_link = home_url('/blog/');
                        }
                        ?>
                        <a href="<?php echo esc_url($blog_link); ?>" class="hover:text-primary-600 transition-colors">
                            Inspirasi Ruangan
                        </a>
                    </div>
                </li>
                <?php
                $categories = get_the_category();
                if ( ! empty( $categories ) ) :
                    $main_cat = $categories[0];
                ?>
                <li class="shrink-0">
                    <div class="flex items-center">
                        <i class="fa-solid fa-chevron-right text-[10px] mx-1 sm:mx-1.5 text-gray-400 shrink-0"></i>
                        <a href="<?php echo esc_url( get_category_link( $main_cat->term_id ) ); ?>" class="hover:text-primary-600 transition-colors truncate max-w-[130px] sm:max-w-[200px] md:max-w-none inline-block align-middle" title="<?php echo esc_attr( $main_cat->name ); ?>">
                            <?php echo esc_html( $main_cat->name ); ?>
                        </a>
                    </div>
                </li>
                <?php endif; ?>
                <li aria-current="page" class="shrink-0">
                    <div class="flex items-center">
                        <i class="fa-solid fa-chevron-right text-[10px] mx-1 sm:mx-1.5 text-gray-400 shrink-0"></i>
                        <span class="text-gray-800 font-medium truncate max-w-[120px] sm:max-w-[220px] md:max-w-xs inline-block align-middle" title="<?php echo esc_attr( get_the_title() ); ?>"><?php echo wp_trim_words( get_the_title(), 5, '...' ); ?></span>
                    </div>
                </li>
            </ol>
        </nav>
    </div>
</div>

<main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-14">
    <?php while ( have_posts() ) : the_post(); ?>
        
        <!-- Header Artikel -->
        <header class="mb-10 text-center">
            <div class="flex items-center justify-center gap-3 text-sm text-gray-500 mb-4">
                <?php 
                if ( ! empty( $categories ) ) {
                    echo '<a href="' . esc_url( get_category_link( $categories[0]->term_id ) ) . '" class="text-primary-600 hover:text-primary-700 font-semibold uppercase tracking-wider">' . esc_html( $categories[0]->name ) . '</a>';
                    echo '<span class="text-gray-300">&bull;</span>';
                }
                ?>
                <span><i class="fa-regular fa-calendar mr-1"></i> <?php echo get_the_date(); ?></span>
            </div>
            
            <h1 class="text-xl sm:text-2xl md:text-3xl lg:text-4xl font-extrabold text-gray-900 tracking-tight leading-snug sm:leading-tight mb-4 sm:mb-6">
                <?php the_title(); ?>
            </h1>
            
            <div class="flex items-center justify-center gap-3">
                <?php echo get_avatar( get_the_author_meta('ID'), 48, '', '', array('class' => 'rounded-full w-10 h-10 sm:w-12 sm:h-12 shadow-sm') ); ?>
                <div class="text-left">
                    <div class="text-sm font-bold text-gray-900"><?php the_author(); ?></div>
                    <?php 
                    $blog_brand_name = get_option( 'furnihub_footer_logo_text', '' );
                    if ( empty( $blog_brand_name ) ) {
                        $blog_brand_name = get_bloginfo( 'name' );
                    }
                    if ( empty( $blog_brand_name ) ) {
                        $blog_brand_name = 'FurniHub';
                    }
                    ?>
                    <div class="text-xs text-gray-500">Penulis <?php echo esc_html( $blog_brand_name ); ?></div>
                </div>
            </div>
        </header>

        <!-- Featured Image -->
        <?php if ( has_post_thumbnail() ) : ?>
            <div class="rounded-2xl sm:rounded-3xl overflow-hidden shadow-lg mb-8 sm:mb-12">
                <?php the_post_thumbnail( 'full', array(
                    'class'         => 'w-full h-auto object-cover max-h-[600px]',
                    'alt'           => esc_attr( get_the_title() ),
                    'fetchpriority' => 'high',
                    'loading'       => 'eager',
                    'decoding'      => 'async',
                ) ); ?>
            </div>
        <?php endif; ?>

        <!-- Konten Artikel -->
        <article class="prose prose-lg prose-green max-w-none text-gray-700 mx-auto">
            <?php the_content(); ?>
        </article>

        <!-- Tags & Share -->
        <div class="mt-12 pt-8 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="flex items-center flex-wrap gap-2">
                <?php 
                $tags = get_the_tags();
                if ( $tags ) {
                    foreach ( $tags as $tag ) {
                        echo '<a href="' . esc_url( get_tag_link( $tag->term_id ) ) . '" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium px-3 py-1 rounded-full transition-colors">#' . esc_html( $tag->name ) . '</a>';
                    }
                }
                ?>
            </div>
            
            <div class="flex items-center gap-4">
                <span class="text-sm font-semibold text-gray-900">Bagikan:</span>
                <div class="flex items-center gap-2">
                    <?php 
                    $share_url = urlencode(get_permalink()); 
                    $share_title = urlencode(get_the_title()); 
                    ?>
                    <!-- WhatsApp -->
                    <a href="https://wa.me/?text=<?php echo $share_title; ?>%20<?php echo $share_url; ?>" target="_blank" class="w-9 h-9 flex items-center justify-center rounded-full bg-[#25D366]/10 text-[#25D366] hover:bg-[#25D366] hover:text-white transition-colors" title="Bagikan ke WhatsApp">
                        <i class="fa-brands fa-whatsapp text-lg"></i>
                    </a>
                    <!-- Facebook -->
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $share_url; ?>" target="_blank" class="w-9 h-9 flex items-center justify-center rounded-full bg-[#1877F2]/10 text-[#1877F2] hover:bg-[#1877F2] hover:text-white transition-colors" title="Bagikan ke Facebook">
                        <i class="fa-brands fa-facebook text-lg"></i>
                    </a>
                    <!-- X (Twitter) -->
                    <a href="https://twitter.com/intent/tweet?text=<?php echo $share_title; ?>&url=<?php echo $share_url; ?>" target="_blank" class="w-9 h-9 flex items-center justify-center rounded-full bg-gray-100 text-gray-800 hover:bg-black hover:text-white transition-colors" title="Bagikan ke X (Twitter)">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 1200 1227" xmlns="http://www.w3.org/2000/svg"><path d="M714.163 519.284L1160.89 0H1055.03L667.137 450.887L357.328 0H0L468.492 681.821L0 1226.37H105.866L515.491 750.218L842.672 1226.37H1200L714.137 519.284H714.163ZM569.165 687.828L521.697 619.934L144.011 79.6944H306.615L611.412 515.685L658.88 583.579L1055.08 1150.3H892.476L569.165 687.854V687.828Z"/></svg>
                    </a>
                    <!-- Threads -->
                    <a href="https://threads.net/intent/post?text=<?php echo $share_title; ?>%20<?php echo $share_url; ?>" target="_blank" class="w-9 h-9 flex items-center justify-center rounded-full bg-gray-100 text-gray-800 hover:bg-black hover:text-white transition-colors" title="Bagikan ke Threads">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 192 192" xmlns="http://www.w3.org/2000/svg"><path d="M141.537 88.9883C140.71 88.5919 139.87 88.2104 139.019 87.8451C137.537 60.5382 122.616 44.905 97.5619 44.745C97.4484 44.7443 97.3355 44.7443 97.222 44.7443C82.2364 44.7443 69.7731 51.1409 62.102 62.7807L75.881 72.2328C81.6116 63.5383 90.6052 61.6848 97.2286 61.6848C97.3051 61.6848 97.3819 61.6848 97.4576 61.6855C105.707 61.7381 111.932 64.1366 115.961 68.814C118.893 72.2193 120.854 76.925 121.825 82.8638C114.511 81.6207 106.601 81.2385 98.145 81.7233C74.3247 83.0954 59.0111 96.9879 60.0396 116.292C60.5615 126.084 65.4397 134.508 73.775 140.011C80.8224 144.663 89.899 146.938 99.3323 146.423C111.79 145.74 121.563 140.987 128.381 132.296C133.559 125.696 136.834 117.143 138.28 106.366C144.217 109.949 148.617 114.664 151.047 120.332C155.179 129.967 155.42 145.8 142.501 158.708C131.182 170.016 117.576 174.908 97.0135 175.059C74.2042 174.89 56.9538 167.575 45.7381 153.317C35.2355 139.966 29.8077 120.682 29.6052 96C29.8077 71.3178 35.2355 52.0336 45.7381 38.6827C56.9538 24.4249 74.2039 17.11 97.0132 16.9405C119.988 17.1113 137.539 24.4614 149.184 38.788C154.894 45.8136 159.199 54.6488 162.037 64.9503L178.184 60.6422C174.744 47.9622 169.331 37.0357 161.965 27.974C147.036 9.60668 125.202 0.195148 97.0695 0H96.9569C68.8816 0.194473 47.2921 9.6418 32.7883 28.0793C19.8819 44.4864 13.2244 67.3157 13.0007 95.9325L13 96L13.0007 96.0675C13.2244 124.684 19.8819 147.514 32.7883 163.921C47.2921 182.358 68.8816 191.806 96.9569 192H97.0695C122.03 191.827 139.624 185.292 154.118 170.811C173.081 151.866 172.51 128.119 166.26 113.541C161.776 103.087 153.227 94.5962 141.537 88.9883ZM98.4405 129.507C88.0005 130.095 77.1544 125.409 76.6196 115.372C76.2232 107.93 81.9158 99.626 99.0812 98.0476C101.049 97.8663 102.976 97.7392 104.838 97.6493C104.36 109.914 105.474 123.013 98.4405 129.507Z"/></svg>
                    </a>
                    <!-- Pinterest -->
                    <a href="https://pinterest.com/pin/create/button/?url=<?php echo $share_url; ?>&description=<?php echo $share_title; ?>" target="_blank" class="w-9 h-9 flex items-center justify-center rounded-full bg-[#E60023]/10 text-[#E60023] hover:bg-[#E60023] hover:text-white transition-colors" title="Bagikan ke Pinterest">
                        <i class="fa-brands fa-pinterest text-lg"></i>
                    </a>
                    <!-- Salin Link -->
                    <button onclick="copyToClipboard('<?php echo get_permalink(); ?>')" class="w-9 h-9 flex items-center justify-center rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-900 transition-colors" title="Salin Tautan">
                        <i class="fa-solid fa-link text-sm"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert('Tautan berhasil disalin!');
            });
        }
        </script>
        
        <!-- Artikel Terkait (Related Posts) -->
        <?php
        $curr_id = get_the_ID();
        $cats    = wp_get_post_categories( $curr_id );
        $tags    = wp_get_post_tags( $curr_id, array( 'fields' => 'ids' ) );

        $related_args = array(
            'post_type'      => 'post',
            'posts_per_page' => 3,
            'post__not_in'   => array( $curr_id ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        if ( ! empty( $tags ) ) {
            $related_args['tag__in'] = $tags;
        } elseif ( ! empty( $cats ) ) {
            $related_args['category__in'] = $cats;
        }

        $related_posts = new WP_Query( $related_args );

        // Fallback jika belum ada artikel dengan tag/kategori serupa
        if ( ! $related_posts->have_posts() ) {
            unset( $related_args['tag__in'] );
            unset( $related_args['category__in'] );
            $related_posts = new WP_Query( $related_args );
        }

        if ( $related_posts->have_posts() ) :
        ?>
        <section class="mt-16 pt-10 border-t border-gray-200">
            <div class="flex items-center justify-between mb-8">
                <h2 class="text-xl sm:text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-newspaper text-primary-600"></i> Artikel Terkait
                </h2>
                <?php 
                $blog_page_id = get_option( 'page_for_posts' );
                $blog_link    = $blog_page_id ? get_permalink( $blog_page_id ) : home_url( '/blog/' );
                ?>
                <a href="<?php echo esc_url( $blog_link ); ?>" class="text-xs sm:text-sm font-semibold text-primary-600 hover:text-primary-700 flex items-center gap-1 transition">
                    Lihat Semua <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php while ( $related_posts->have_posts() ) : $related_posts->the_post(); ?>
                    <article class="bg-white rounded-2xl border border-gray-100 overflow-hidden shadow-sm hover:shadow-md transition-all group flex flex-col">
                        <a href="<?php the_permalink(); ?>" class="block relative aspect-[16/10] overflow-hidden bg-gray-100">
                            <?php if ( has_post_thumbnail() ) : ?>
                                <?php the_post_thumbnail( 'medium', array(
                                    'class'   => 'w-full h-full object-cover group-hover:scale-105 transition-transform duration-500',
                                    'alt'     => esc_attr( get_the_title() ),
                                    'loading' => 'lazy',
                                ) ); ?>
                            <?php else : ?>
                                <div class="w-full h-full flex items-center justify-center text-gray-300">
                                    <i class="fa-solid fa-image text-3xl"></i>
                                </div>
                            <?php endif; ?>
                        </a>
                        
                        <div class="p-5 flex flex-col flex-grow">
                            <div class="flex items-center flex-wrap gap-x-2 gap-y-1 text-xs text-gray-500 mb-2.5">
                                <span class="inline-flex items-center shrink-0 whitespace-nowrap"><i class="fa-regular fa-calendar mr-1.5 text-gray-400"></i><?php echo get_the_date(); ?></span>
                                <?php 
                                $rel_cats = get_the_category();
                                if ( ! empty( $rel_cats ) ) :
                                ?>
                                    <span class="text-gray-300 shrink-0">&bull;</span>
                                    <span class="text-primary-600 font-semibold truncate hover:underline" title="<?php echo esc_attr( $rel_cats[0]->name ); ?>"><?php echo esc_html( $rel_cats[0]->name ); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <h3 class="text-base font-bold text-gray-900 mb-2 line-clamp-2 hover:text-primary-600 transition-colors">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                            
                            <p class="text-gray-500 text-xs line-clamp-2 mb-4">
                                <?php echo wp_trim_words( get_the_excerpt(), 14 ); ?>
                            </p>
                            
                            <div class="mt-auto pt-3 border-t border-gray-100 flex items-center justify-between">
                                <span class="text-xs text-gray-500"><?php the_author(); ?></span>
                                <a href="<?php the_permalink(); ?>" class="text-xs font-semibold text-primary-600 hover:text-primary-700 flex items-center gap-1 transition">
                                    Baca <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>
        </section>
        <?php endif; ?>
        
    <?php endwhile; ?>
</main>

<style>
/* Typography Heading & Konten Artikel yang Rapi dan Proporsional */
.prose h1, .prose h2, .prose h3, .prose h4 { 
    color: #111827; 
    font-weight: 700; 
    line-height: 1.35; 
    letter-spacing: -0.015em; 
}
.prose h2 { 
    font-size: 1.25rem; 
    margin-top: 1.75rem; 
    margin-bottom: 0.75rem; 
}
@media (min-width: 640px) { 
    .prose h2 { 
        font-size: 1.5rem; 
        margin-top: 2.25rem; 
        margin-bottom: 1rem; 
    } 
}
.prose h3 { 
    font-size: 1.125rem; 
    margin-top: 1.5rem; 
    margin-bottom: 0.65rem; 
    font-weight: 700; 
}
@media (min-width: 640px) { 
    .prose h3 { 
        font-size: 1.25rem; 
        margin-top: 1.75rem; 
        margin-bottom: 0.75rem; 
    } 
}
.prose h4 { 
    font-size: 1rem; 
    margin-top: 1.25rem; 
    margin-bottom: 0.5rem; 
    font-weight: 600; 
}
@media (min-width: 640px) { 
    .prose h4 { 
        font-size: 1.125rem; 
    } 
}
.prose p { 
    margin-bottom: 1.25rem; 
    line-height: 1.75; 
    font-size: 0.9375rem; 
    color: #374151; 
}
@media (min-width: 640px) { 
    .prose p { 
        font-size: 1rem; 
        line-height: 1.8; 
    } 
}
.prose img { 
    border-radius: 1rem; 
    margin: 1.75rem 0; 
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08); 
    width: 100%; 
    height: auto; 
}
.prose a { 
    color: #16a34a; 
    text-decoration: underline; 
    font-weight: 500; 
}
.prose ul { 
    list-style-type: disc; 
    padding-left: 1.25rem; 
    margin-bottom: 1.25rem; 
}
.prose ol { 
    list-style-type: decimal; 
    padding-left: 1.25rem; 
    margin-bottom: 1.25rem; 
}
.prose li { 
    margin-bottom: 0.4rem; 
}
.prose blockquote { 
    border-left: 4px solid #22c55e; 
    padding: 0.875rem 1.25rem; 
    font-style: italic; 
    color: #4b5563; 
    margin: 1.5rem 0; 
    background: #f0fdf4; 
    border-radius: 0 0.75rem 0.75rem 0; 
}
.prose iframe { 
    width: 100%; 
    border-radius: 1rem; 
    margin: 1.75rem 0; 
}
.no-scrollbar::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}
.no-scrollbar {
    -ms-overflow-style: none !important;
    scrollbar-width: none !important;
}
</style>

<?php get_footer(); ?>
