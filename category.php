<?php 
/**
 * category.php - Halaman Arsip Kategori Artikel / Blog Post
 */
get_header(); 

$category = get_queried_object();
$cat_name = $category ? $category->name : 'Kategori';
$cat_desc = $category ? $category->description : '';
?>

<div class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 md:py-14 text-center">
        <!-- Breadcrumb -->
        <div class="flex items-center justify-center gap-2 text-xs sm:text-sm text-gray-500 mb-3">
            <a href="<?php echo home_url(); ?>" class="hover:text-primary-600 transition">Beranda</a>
            <i class="fa-solid fa-chevron-right text-[10px] text-gray-400"></i>
            <span class="text-gray-400">Blog / Inspirasi</span>
            <i class="fa-solid fa-chevron-right text-[10px] text-gray-400"></i>
            <span class="text-primary-600 font-semibold"><?php echo esc_html($cat_name); ?></span>
        </div>

        <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 tracking-tight mb-3">
            <?php echo esc_html($cat_name); ?>
        </h1>
        <?php if (!empty($cat_desc)) : ?>
            <p class="text-base text-gray-600 max-w-2xl mx-auto leading-relaxed">
                <?php echo esc_html($cat_desc); ?>
            </p>
        <?php else : ?>
            <p class="text-base text-gray-500 max-w-2xl mx-auto">
                Kumpulan artikel, tips, dan ide seputar <?php echo esc_html($cat_name); ?>.
            </p>
        <?php endif; ?>
    </div>
</div>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 md:py-14">
    <?php if ( have_posts() ) : ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
            <?php while ( have_posts() ) : the_post(); ?>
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
                                <span class="text-primary-600 font-semibold bg-primary-50 px-2.5 py-0.5 rounded-full">
                                    <?php echo esc_html( $categories[0]->name ); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <h2 class="text-lg sm:text-xl font-bold text-gray-900 mb-2.5 line-clamp-2 hover:text-primary-600 transition-colors">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h2>
                        
                        <div class="text-gray-600 text-sm mb-5 line-clamp-3 leading-relaxed">
                            <?php echo wp_trim_words( get_the_excerpt(), 20 ); ?>
                        </div>
                        
                        <div class="mt-auto pt-4 border-t border-gray-100 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <?php echo get_avatar( get_the_author_meta('ID'), 28, '', '', array('class' => 'rounded-full w-7 h-7') ); ?>
                                <span class="text-xs sm:text-sm font-medium text-gray-700"><?php the_author(); ?></span>
                            </div>
                            <a href="<?php the_permalink(); ?>" class="text-xs sm:text-sm font-semibold text-primary-600 hover:text-primary-700 flex items-center gap-1">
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
                    'prev_text' => '<i class="fa-solid fa-chevron-left text-xs mr-1"></i> Prev',
                    'next_text' => 'Next <i class="fa-solid fa-chevron-right text-xs ml-1"></i>',
                ) ); 
                ?>
            </nav>
        </div>
        
    <?php else : ?>
        <div class="text-center py-16 bg-gray-50 rounded-2xl border border-gray-200 border-dashed max-w-xl mx-auto p-8">
            <i class="fa-regular fa-folder-open text-4xl text-gray-400 mb-4"></i>
            <h2 class="text-xl font-bold text-gray-700 mb-2">Belum ada postingan</h2>
            <p class="text-gray-500 text-sm mb-6">Belum ada artikel yang dipublikasikan pada kategori ini.</p>
            <a href="<?php echo esc_url( home_url() ); ?>" class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold hover:bg-primary-700 transition">
                <i class="fa-solid fa-house"></i> Kembali ke Beranda
            </a>
        </div>
    <?php endif; ?>
</main>

<?php get_footer(); ?>
