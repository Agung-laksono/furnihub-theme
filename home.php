<?php 
// home.php - Halaman daftar artikel (Inspirasi Ruangan)
get_header(); 
?>

<div class="bg-white border-b">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 md:py-16 text-center">
        <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 tracking-tight mb-4">
            Inspirasi Ruangan
        </h1>
        <p class="text-lg text-gray-600 max-w-2xl mx-auto">
            Temukan berbagai ide, tips, dan tren terbaru untuk mempercantik hunian Anda. Dari desain minimalis hingga klasik, semuanya ada di sini.
        </p>
    </div>
</div>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <?php 
    $paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;
    $blog_query = new WP_Query( array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 9,
        'paged'          => $paged,
    ) );
    ?>
    <?php if ( $blog_query->have_posts() ) : ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php while ( $blog_query->have_posts() ) : $blog_query->the_post(); ?>
                <article class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-lg transition-shadow group flex flex-col">
                    <a href="<?php the_permalink(); ?>" class="block relative aspect-[16/10] overflow-hidden bg-gray-100">
                        <?php if ( has_post_thumbnail() ) : ?>
                            <?php the_post_thumbnail( 'large', array(
                                'class'   => 'w-full h-full object-cover group-hover:scale-105 transition-transform duration-500',
                                'alt'     => esc_attr( get_the_title() ),
                                'loading' => 'lazy',
                            ) ); ?>
                        <?php else : ?>
                            <div class="w-full h-full flex items-center justify-center text-gray-300">
                                <i class="fa-solid fa-image text-4xl"></i>
                            </div>
                        <?php endif; ?>
                    </a>
                    
                    <div class="p-6 flex flex-col flex-grow">
                        <div class="flex items-center gap-3 text-xs text-gray-500 mb-3">
                            <span class="flex items-center gap-1"><i class="fa-regular fa-calendar"></i> <?php echo get_the_date(); ?></span>
                            <?php 
                            $categories = get_the_category();
                            if ( ! empty( $categories ) ) : 
                            ?>
                                <span class="text-primary-600 font-semibold bg-primary-50 px-2 py-0.5 rounded-full">
                                    <?php echo esc_html( $categories[0]->name ); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <h2 class="text-xl font-bold text-gray-900 mb-3 line-clamp-2 hover:text-primary-600 transition-colors">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h2>
                        
                        <div class="text-gray-600 text-sm mb-5 line-clamp-3">
                            <?php echo wp_trim_words( get_the_excerpt(), 20 ); ?>
                        </div>
                        
                        <div class="mt-auto pt-4 border-t border-gray-100 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <?php echo get_avatar( get_the_author_meta('ID'), 32, '', '', array('class' => 'rounded-full w-8 h-8') ); ?>
                                <span class="text-sm font-medium text-gray-700"><?php the_author(); ?></span>
                            </div>
                            <a href="<?php the_permalink(); ?>" class="text-sm font-semibold text-primary-600 hover:text-primary-700 flex items-center gap-1">
                                Baca <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
        
        <!-- Pagination -->
        <div class="mt-12 flex justify-center">
            <nav class="furnihub-pagination" aria-label="Pagination">
                <?php 
                echo paginate_links( array(
                    'total'     => $blog_query->max_num_pages,
                    'current'   => $paged,
                    'prev_text' => '<i class="fa-solid fa-chevron-left text-xs mr-1"></i> Prev',
                    'next_text' => 'Next <i class="fa-solid fa-chevron-right text-xs ml-1"></i>',
                ) ); 
                ?>
            </nav>
        </div>
        <?php wp_reset_postdata(); ?>
        
    <?php else : ?>
        <div class="text-center py-16 bg-gray-50 rounded-2xl border border-gray-200 border-dashed">
            <i class="fa-regular fa-folder-open text-4xl text-gray-400 mb-4"></i>
            <h2 class="text-xl font-bold text-gray-700 mb-2">Belum ada artikel</h2>
            <p class="text-gray-500">Silakan kembali lagi nanti untuk melihat inspirasi terbaru.</p>
        </div>
    <?php endif; ?>
</main>

<?php get_footer(); ?>
