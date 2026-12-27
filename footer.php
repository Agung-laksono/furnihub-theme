<?php
    if (!function_exists('furnihub_get_footer_links')) {
        function furnihub_get_footer_links($option_name, $default) {
            $raw = get_option($option_name, $default);
            $links = [];
            $lines = explode("\n", $raw);
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                $parts = explode('|', $line);
                if (count($parts) >= 2) {
                    $links[] = ['title' => trim($parts[0]), 'url' => trim($parts[1])];
                } else {
                    $links[] = ['title' => trim($parts[0]), 'url' => '#'];
                }
            }
            return $links;
        }
    }
    $col1_title = get_option('furnihub_footer_col1_title', 'Beli');
    $col1_links = furnihub_get_footer_links('furnihub_footer_col1_links', "Cara Belanja | #\nPembayaran | #\nPengiriman | #\nGaransi & Retur | #");
    $col2_title = get_option('furnihub_footer_col2_title', 'Layanan');
    $col2_links = furnihub_get_footer_links('furnihub_footer_col2_links', "Custom Desain | #\nKonsultasi Furnitur | #\nKatalog Produk | /shop/\nGaransi Kayu Solid | #");
    $col3_title = get_option('furnihub_footer_col3_title', 'Bantuan');
    $col3_links = furnihub_get_footer_links('furnihub_footer_col3_links', "Hubungi Kami | #\nFAQ | #\nSyarat & Ketentuan | #\nKebijakan Privasi | #");

    $socials_raw = [
        'instagram' => get_option('furnihub_social_ig', ''),
        'facebook'  => get_option('furnihub_social_fb', ''),
        'x-twitter' => get_option('furnihub_social_x', ''),
        'youtube'   => get_option('furnihub_social_yt', ''),
        'tiktok'    => get_option('furnihub_social_tiktok', ''),
        'threads'   => get_option('furnihub_social_threads', '')
    ];
    $socials = [];
    foreach ($socials_raw as $icon => $url) {
        $trimmed_url = trim($url);
        if ( ! empty($trimmed_url) && $trimmed_url !== '#' ) {
            $socials[$icon] = $trimmed_url;
        }
    }
?>
    <!-- Footer (Disembunyikan di HP khusus halaman produk agar tampilan tetap ringkas & minimalis) -->
    <?php
    $show_bottom_nav = function_exists('furnihub_is_bottom_nav_enabled') && furnihub_is_bottom_nav_enabled() && ! is_singular('product') && ! is_author();
    $footer_visibility = is_singular('product') ? 'hidden md:block ' : '';
    $footer_pb = ( $show_bottom_nav || is_author() ) ? 'pb-20 lg:pb-8' : 'pb-8';
    ?>
    <footer class="<?php echo esc_attr($footer_visibility . $footer_pb); ?> bg-gray-900 text-white pt-8 sm:pt-12 border-t border-gray-800 mt-6 sm:mt-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 sm:gap-8 mb-6 sm:mb-8">
                <div class="col-span-1 md:col-span-2 lg:col-span-2 pr-0 lg:pr-6">
                    <a href="<?php echo home_url(); ?>" class="flex items-center gap-2 mb-4">
                        <?php echo furnihub_render_logo('h-8 w-auto object-contain', 'text-primary-500 text-2xl'); ?>
                        <?php 
                        $footer_logo_text = get_option('furnihub_footer_logo_text', 'FurniHub');
                        if ( ! empty(trim($footer_logo_text)) ) : ?>
                            <span class="font-bold text-xl tracking-tight text-white"><?php echo esc_html($footer_logo_text); ?></span>
                        <?php endif; ?>
                    </a>
                    <p class="text-gray-400 text-sm mb-4 leading-relaxed max-w-md">
                        <?php echo esc_html(get_option('furnihub_footer_description', 'Penyedia furnitur dan mebel kayu jati berkualitas tinggi langsung dari pengrajin terbaik Jepara dengan garansi keaslian kayu solid serta pengiriman aman ke seluruh Indonesia.')); ?>
                    </p>
                    <?php if ( ! empty($socials) ) : ?>
                    <div class="flex flex-wrap gap-4 mt-4">
                        <?php foreach($socials as $icon => $url) : ?>
                            <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr(ucfirst($icon)); ?>" class="text-gray-400 hover:text-white transition-colors"><i class="fa-brands fa-<?php echo esc_attr($icon); ?> text-xl"></i></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div>
                    <h3 class="text-sm font-semibold text-gray-300 tracking-wider uppercase mb-4"><?php echo esc_html($col1_title); ?></h3>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <?php foreach($col1_links as $link) : ?>
                            <li><a href="<?php echo esc_url($link['url']); ?>" class="hover:text-primary-400 transition-colors"><?php echo esc_html($link['title']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-gray-300 tracking-wider uppercase mb-4"><?php echo esc_html($col2_title); ?></h3>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <?php foreach($col2_links as $link) : ?>
                            <li><a href="<?php echo esc_url($link['url']); ?>" class="hover:text-primary-400 transition-colors"><?php echo esc_html($link['title']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-gray-300 tracking-wider uppercase mb-4"><?php echo esc_html($col3_title); ?></h3>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <?php foreach($col3_links as $link) : ?>
                            <li><a href="<?php echo esc_url($link['url']); ?>" class="hover:text-primary-400 transition-colors"><?php echo esc_html($link['title']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 pt-8 flex flex-col md:flex-row justify-between items-center">
                <p class="text-sm text-gray-500 mb-4 md:mb-0">
                    <?php echo wp_kses_post(get_option('furnihub_footer_text', '&copy; ' . date('Y') . ' FurniHub. All rights reserved.')); ?>
                </p>
                <div class="flex items-center gap-4">
                    <i class="fa-brands fa-cc-visa text-2xl text-gray-600"></i>
                    <i class="fa-brands fa-cc-mastercard text-2xl text-gray-600"></i>
                    <i class="fa-brands fa-cc-paypal text-2xl text-gray-600"></i>
                </div>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const mobileMenuBtn = document.getElementById('mobile-menu-toggle');
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileMenuClose = document.getElementById('mobile-menu-close');
            const mobileMenuBackdrop = document.getElementById('mobile-menu-backdrop');
            const mainNavbarRow = document.getElementById('main-navbar-row');
            const mobileSearchBtn = document.getElementById('mobile-search-toggle');
            const mobileSearchClose = document.getElementById('mobile-search-close');
            const mobileSearchOverlay = document.getElementById('mobile-search-overlay');
            const mobileSearchInput = document.getElementById('mobile-search-input');

            const openMobileMenu = () => {
                if (!mobileMenu) return;
                closeMobileSearch();
                mobileMenu.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', 'true');
                setTimeout(() => {
                    mobileMenu.classList.add('is-open');
                }, 10);
            };

            const closeMobileMenu = () => {
                if (!mobileMenu || mobileMenu.classList.contains('hidden')) return;
                mobileMenu.classList.remove('is-open');
                document.body.style.overflow = '';
                if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', 'false');
                setTimeout(() => {
                    mobileMenu.classList.add('hidden');
                }, 280);
            };

            const openMobileSearch = () => {
                if (!mobileSearchOverlay || !mainNavbarRow) return;
                closeMobileMenu();
                mainNavbarRow.classList.remove('flex');
                mainNavbarRow.classList.add('hidden', 'sm:flex');
                mobileSearchOverlay.classList.remove('hidden');
                mobileSearchOverlay.classList.add('flex');
                if (mobileSearchInput) {
                    setTimeout(() => mobileSearchInput.focus(), 50);
                }
            };

            const closeMobileSearch = () => {
                if (!mobileSearchOverlay || !mainNavbarRow) return;
                mobileSearchOverlay.classList.add('hidden');
                mobileSearchOverlay.classList.remove('flex');
                mainNavbarRow.classList.remove('hidden', 'sm:flex');
                mainNavbarRow.classList.add('flex');
            };

            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', () => {
                    if (mobileMenu.classList.contains('hidden')) {
                        openMobileMenu();
                    } else {
                        closeMobileMenu();
                    }
                });
            }
            if (mobileMenuClose) {
                mobileMenuClose.addEventListener('click', closeMobileMenu);
            }
            if (mobileMenuBackdrop) {
                mobileMenuBackdrop.addEventListener('click', closeMobileMenu);
            }
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeMobileMenu();
                }
            });

            if (mobileSearchBtn) {
                mobileSearchBtn.addEventListener('click', openMobileSearch);
            }
            if (mobileSearchClose) {
                mobileSearchClose.addEventListener('click', closeMobileSearch);
            }
            if (mobileSearchInput) {
                mobileSearchInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') closeMobileSearch();
                });
            }

            const heartButtons = document.querySelectorAll('.fa-heart');
            heartButtons.forEach(btn => {
                btn.parentElement.addEventListener('click', (e) => {
                    e.preventDefault(); 
                    if(btn.classList.contains('fa-regular')) {
                        btn.classList.remove('fa-regular');
                        btn.classList.add('fa-solid', 'text-red-500');
                        if(btn.parentElement.classList.contains('text-gray-400')){
                            btn.parentElement.classList.remove('text-gray-400');
                            btn.parentElement.classList.add('text-red-500');
                        }
                    } else {
                        btn.classList.remove('fa-solid', 'text-red-500');
                        btn.classList.add('fa-regular');
                        if(btn.parentElement.classList.contains('text-red-500') && !btn.parentElement.classList.contains('text-red-600')){
                             btn.parentElement.classList.remove('text-red-500');
                             btn.parentElement.classList.add('text-gray-400');
                        }
                    }
                });
            });

            // Instant Navigation: Mark cached skeleton images as loaded + Speculative Link Prefetch
            document.querySelectorAll('.furnihub-img-skeleton img').forEach(img => {
                if (img.complete) {
                    const box = img.closest('.furnihub-img-skeleton');
                    if (box) box.classList.add('is-loaded');
                }
            });

            const supportsSpeculation = ('HTMLScriptElement' in window) && typeof HTMLScriptElement.supports === 'function' && HTMLScriptElement.supports('speculationrules');
            if (!supportsSpeculation) {
                const prefetchedUrls = new Set();
                const prefetchLimit = 6;
                const maybePrefetch = (el) => {
                    const link = el && el.closest ? el.closest('a[href]') : null;
                    if (!link || prefetchedUrls.size >= prefetchLimit) return;
                    const href = link.getAttribute('href');
                    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.includes('wa.me') || href.includes('wp-admin') || href.includes('action=logout')) return;
                    try {
                        const targetUrl = new URL(href, window.location.origin);
                        if (targetUrl.origin !== window.location.origin || targetUrl.href === window.location.href || prefetchedUrls.has(targetUrl.href)) return;
                        prefetchedUrls.add(targetUrl.href);
                        const hint = document.createElement('link');
                        hint.rel = 'prefetch';
                        hint.href = targetUrl.href;
                        document.head.appendChild(hint);
                    } catch (e) {}
                };
                document.addEventListener('pointerenter', (e) => maybePrefetch(e.target), true);
                document.addEventListener('touchstart', (e) => maybePrefetch(e.target), { passive: true });
            }
        });

        // Masonry Layout Dinamis (Auto + Masonry Pinterest) dengan dukungan Infinite Scroll
        (function() {
            const getColsForGrid = (grid) => {
                const forced = parseInt(grid.getAttribute('data-masonry-force-cols') || '0', 10);
                if (forced > 0) return forced;
                const raw = (grid.getAttribute('data-masonry-cols') || '2,3,4,4,5').split(',').map(n => parseInt(n.trim(), 10) || 2);
                const w = window.innerWidth;
                if (w >= 1280 && raw[4]) return raw[4];
                if (w >= 1024 && raw[3]) return raw[3];
                if (w >= 768 && raw[2]) return raw[2];
                if (w >= 640 && raw[1]) return raw[1];
                return raw[0] || 2;
            };

            const shortestCol = (cols) => {
                let best = cols[0];
                let minH = cols[0].offsetHeight;
                for (let i = 1; i < cols.length; i++) {
                    const h = cols[i].offsetHeight;
                    if (h < minH) { minH = h; best = cols[i]; }
                }
                return best;
            };

            const markLoaded = (root) => {
                root.querySelectorAll('.furnihub-img-skeleton img').forEach(img => {
                    if (img.complete) {
                        const box = img.closest('.furnihub-img-skeleton');
                        if (box) box.classList.add('is-loaded');
                    }
                });
            };

            const reflowGrid = (grid, forceRebuild) => {
                if (!grid || !grid.hasAttribute('data-furnihub-masonry')) return;
                if (!grid.dataset.origGridClass) {
                    grid.dataset.origGridClass = grid.className;
                }
                if (typeof grid.__masonryIdx !== 'number') {
                    grid.__masonryIdx = 0;
                }

                const targetCols = getColsForGrid(grid);
                const existingCols = Array.from(grid.children).filter(el => el.classList && el.classList.contains('furnihub-masonry-col'));
                const directCards = Array.from(grid.children).filter(el => el.classList && !el.classList.contains('furnihub-masonry-col'));

                // Jika mode 1 kolom (mis. List view di halaman toko): bongkar kolom masonry
                if (targetCols <= 1) {
                    if (existingCols.length > 0) {
                        const allCards = [];
                        existingCols.forEach(c => Array.from(c.children).forEach(item => allCards.push(item)));
                        directCards.forEach(item => allCards.push(item));
                        allCards.sort((a, b) => (parseInt(a.dataset.masonryIdx || '0', 10) - parseInt(b.dataset.masonryIdx || '0', 10)));
                        grid.className = grid.dataset.origGridClass;
                        grid.innerHTML = '';
                        allCards.forEach(item => grid.appendChild(item));
                    }
                    grid.dataset.masonryActiveCols = '1';
                    return;
                }

                // Cek apakah ada empty-state (.col-span-full) tanpa kartu produk
                if (existingCols.length === 0 && directCards.length === 1 && directCards[0].classList.contains('col-span-full')) {
                    return;
                }

                const gapClass = grid.getAttribute('data-masonry-gap') || 'gap-2.5 sm:gap-5';

                // Rebuild penuh jika jumlah kolom berubah atau belum di-mount
                if (forceRebuild || existingCols.length !== targetCols) {
                    const allCards = [];
                    existingCols.forEach(c => Array.from(c.children).forEach(item => allCards.push(item)));
                    directCards.forEach(item => {
                        if (!item.classList.contains('col-span-full')) allCards.push(item);
                    });
                    if (allCards.length === 0) return;

                    allCards.forEach(item => {
                        if (!item.dataset.masonryIdx) item.dataset.masonryIdx = String(grid.__masonryIdx++);
                    });
                    allCards.sort((a, b) => (parseInt(a.dataset.masonryIdx, 10) - parseInt(b.dataset.masonryIdx, 10)));

                    grid.__masonryUpdating = true;
                    grid.className = 'flex items-start ' + gapClass;
                    grid.innerHTML = '';

                    const cols = [];
                    for (let i = 0; i < targetCols; i++) {
                        const col = document.createElement('div');
                        col.className = 'furnihub-masonry-col flex-1 flex flex-col min-w-0 ' + gapClass;
                        grid.appendChild(col);
                        cols.push(col);
                    }
                    allCards.forEach(item => shortestCol(cols).appendChild(item));
                    grid.dataset.masonryActiveCols = String(targetCols);
                    grid.__masonryUpdating = false;
                    markLoaded(grid);
                    return;
                }

                // Append inkremental untuk item baru dari Infinite Scroll
                if (directCards.length > 0 && existingCols.length === targetCols) {
                    grid.__masonryUpdating = true;
                    directCards.forEach(item => {
                        if (item.classList.contains('col-span-full')) return;
                        if (!item.dataset.masonryIdx) item.dataset.masonryIdx = String(grid.__masonryIdx++);
                        shortestCol(existingCols).appendChild(item);
                    });
                    grid.__masonryUpdating = false;
                    markLoaded(grid);
                }
            };

            window.furnihubReflowMasonry = (target) => {
                if (target) reflowGrid(target, true);
            };

            const initAllMasonry = () => {
                const grids = document.querySelectorAll('[data-furnihub-masonry="1"]');
                if (!grids.length) return;
                grids.forEach(grid => {
                    reflowGrid(grid, false);
                    if (!grid.__masonryObserved) {
                        grid.__masonryObserved = true;
                        const mo = new MutationObserver(() => {
                            if (grid.__masonryUpdating) return;
                            reflowGrid(grid, false);
                        });
                        mo.observe(grid, { childList: true });
                    }
                });
            };

            initAllMasonry();
            let resizeTimer;
            window.addEventListener('resize', () => {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(() => {
                    document.querySelectorAll('[data-furnihub-masonry="1"]').forEach(g => reflowGrid(g, false));
                }, 120);
            });
        })();

        // Shared Infinite Scroll Engine (pre-fetch 700px sebelum dasar, timeout & tombol retry)
        window.furnihubInitInfiniteScroll = function(cfg) {
            if (!cfg) return;
            if (cfg.onlyMobile && window.innerWidth >= 1024) return;

            const sentinel = document.getElementById(cfg.sentinelId);
            const grid     = document.getElementById(cfg.gridId);
            const loader   = document.getElementById(cfg.loaderId);
            const retryBox = document.getElementById(cfg.retryId);
            const endText  = document.getElementById(cfg.endId);

            if (!sentinel || !grid) return;

            let currentPage = parseInt(sentinel.getAttribute('data-page'), 10) || 1;
            const maxPages  = parseInt(sentinel.getAttribute('data-max'), 10) || 1;
            let isLoading   = false;
            let observer    = null;

            const showEl = (el, displayClass) => {
                if (!el) return;
                el.classList.remove('hidden');
                if (displayClass) el.classList.add(displayClass);
            };
            const hideEl = (el, displayClass) => {
                if (!el) return;
                if (displayClass) el.classList.remove(displayClass);
                el.classList.add('hidden');
            };

            const finish = () => {
                if (observer) observer.disconnect();
                hideEl(loader, 'flex');
                hideEl(retryBox, 'flex');
                showEl(endText, 'flex');
            };

            if (currentPage >= maxPages) {
                finish();
                return;
            }

            const loadMore = () => {
                if (isLoading || currentPage >= maxPages) return;
                isLoading = true;
                hideEl(retryBox, 'flex');
                showEl(loader, 'flex');

                const nextPage = currentPage + 1;
                const formData = cfg.buildPayload(nextPage, sentinel);
                const controller = ('AbortController' in window) ? new AbortController() : null;
                const abortTimer = controller ? setTimeout(() => controller.abort(), 12000) : null;

                fetch(cfg.ajaxUrl, {
                    method: 'POST',
                    body: formData,
                    signal: controller ? controller.signal : undefined
                })
                .then(response => response.json())
                .then(res => {
                    if (res && res.success && res.data && res.data.html) {
                        grid.insertAdjacentHTML('beforeend', res.data.html);
                        currentPage = nextPage;
                        sentinel.setAttribute('data-page', currentPage);
                        if (!res.data.has_more || currentPage >= res.data.max_pages) {
                            finish();
                        }
                    } else {
                        finish();
                    }
                })
                .catch(() => {
                    showEl(retryBox, 'flex');
                })
                .finally(() => {
                    if (abortTimer) clearTimeout(abortTimer);
                    isLoading = false;
                    hideEl(loader, 'flex');
                });
            };

            if (retryBox) {
                const retryBtn = retryBox.querySelector('.furnihub-retry-btn');
                if (retryBtn) retryBtn.addEventListener('click', loadMore);
            }

            observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) loadMore();
                });
            }, {
                rootMargin: '700px 0px',
                threshold: 0.01
            });

            observer.observe(sentinel);
        };
    </script>

    <!-- Speculation Rules API (Prerender instan di Chrome/Android/Edge, fallback prefetch di browser lain) -->
    <script type="speculationrules" data-no-optimize="1">
    {
        "prerender": [
            {
                "where": {
                    "and": [
                        { "href_matches": "/*" },
                        { "not": { "href_matches": "/wp-*.php" } },
                        { "not": { "href_matches": "/wp-admin/*" } },
                        { "not": { "href_matches": "/wp-content/*" } },
                        { "not": { "href_matches": "/cart/*" } },
                        { "not": { "href_matches": "/keranjang/*" } },
                        { "not": { "href_matches": "/checkout/*" } },
                        { "not": { "href_matches": "/my-account/*" } },
                        { "not": { "href_matches": "/akun-saya/*" } },
                        { "not": { "href_matches": "*add-to-cart=*" } },
                        { "not": { "href_matches": "*action=logout*" } },
                        { "not": { "selector_matches": "[rel~=nofollow], [target=_blank], .no-prerender" } }
                    ]
                },
                "eagerness": "moderate"
            }
        ]
    }
    </script>

    <?php
    // Bottom App Bar Navigasi untuk HP & Tablet (< 1024px)
    // Dikontrol melalui saklar ON/OFF Pengaturan FurniHub -> Fitur Lanjutan (default OFF)
    // Dikecualikan di single-product dan author yang sudah punya bottom bar khusus masing-masing
    if ( $show_bottom_nav ) :
        $is_home_active    = is_front_page();
        $is_shop_active    = ( class_exists('WooCommerce') && ( is_shop() || is_product_taxonomy() ) );
        $is_feed_active    = ( is_home() || is_category() || is_tag() || is_singular('post') );
        $is_account_active = ( is_page('my-account') || is_page('akun-saya') || is_page('seller-dashboard') || is_page('buyer-dashboard') );
        
        $shop_page_url = class_exists('WooCommerce') ? wc_get_page_permalink('shop') : home_url('/shop/');
        if ( $is_shop_active ) {
            $cat_nav_url = 'javascript:void(0);';
            $cat_nav_attr = 'onclick="if(typeof openShopFilterDrawer===\'function\'){ openShopFilterDrawer(\'category\'); }"';
        } else {
            $cat_nav_url = add_query_arg('open_cat', '1', $shop_page_url);
            $cat_nav_attr = '';
        }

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

        if ( is_user_logged_in() ) {
            if ( current_user_can('administrator') ) {
                $account_url = admin_url();
            } else {
                $buyer_pages = get_pages(array('meta_key' => '_wp_page_template', 'meta_value' => 'page-buyer-dashboard.php'));
                $account_url = !empty($buyer_pages) ? get_permalink($buyer_pages[0]->ID) : (function_exists('wc_get_account_endpoint_url') ? wc_get_page_permalink('myaccount') : home_url('/akun-saya/'));
            }
        } else {
            $account_url = get_option('furnihub_nav_login_link', home_url('/login/'));
        }
    ?>
    <div class="furnihub-global-bottom-nav fixed bottom-0 inset-x-0 bg-white border-t border-gray-200 z-40 py-1 px-3 shadow-lg" style="padding-bottom: max(0.25rem, env(safe-area-inset-bottom));">
        <div class="max-w-md mx-auto flex items-center justify-around text-center">
            <!-- 1. Home -->
            <a href="<?php echo home_url('/'); ?>" class="flex flex-col items-center justify-center min-h-[44px] px-2 <?php echo $is_home_active ? 'text-[#16a34a] font-bold' : 'text-gray-600 hover:text-[#16a34a]'; ?> transition">
                <i class="fa-solid fa-house text-lg"></i>
                <span class="text-[11px] mt-0.5 <?php echo $is_home_active ? '' : 'font-medium'; ?>">Home</span>
            </a>

            <!-- 2. Product -->
            <a href="<?php echo esc_url($shop_page_url); ?>" class="flex flex-col items-center justify-center min-h-[44px] px-2 <?php echo $is_shop_active ? 'text-[#16a34a] font-bold' : 'text-gray-600 hover:text-[#16a34a]'; ?> transition">
                <i class="fa-solid fa-box text-lg"></i>
                <span class="text-[11px] mt-0.5 <?php echo $is_shop_active ? '' : 'font-medium'; ?>">Product</span>
            </a>

            <!-- 3. Kategori (Buka Kategori di Shop yang sudah ada postingannya) -->
            <a href="<?php echo esc_url($cat_nav_url); ?>" <?php echo $cat_nav_attr; ?> class="flex flex-col items-center justify-center min-h-[44px] px-2 text-gray-600 hover:text-[#16a34a] transition cursor-pointer">
                <i class="fa-solid fa-layer-group text-lg"></i>
                <span class="text-[11px] mt-0.5 font-medium">Kategori</span>
            </a>

            <!-- 4. Feed -->
            <a href="<?php echo esc_url($blog_url); ?>" class="flex flex-col items-center justify-center min-h-[44px] px-2 <?php echo $is_feed_active ? 'text-[#16a34a] font-bold' : 'text-gray-600 hover:text-[#16a34a]'; ?> transition">
                <i class="fa-regular fa-newspaper text-lg"></i>
                <span class="text-[11px] mt-0.5 <?php echo $is_feed_active ? '' : 'font-medium'; ?>">Feed</span>
            </a>

            <?php
            $visitor_login_enabled = ! function_exists('furnihub_is_visitor_login_enabled') || furnihub_is_visitor_login_enabled();
            if ( $visitor_login_enabled || ( is_user_logged_in() && current_user_can('administrator') ) ) :
            ?>
            <!-- 5. Akun -->
            <a href="<?php echo esc_url($account_url); ?>" class="flex flex-col items-center justify-center min-h-[44px] px-2 <?php echo $is_account_active ? 'text-[#16a34a] font-bold' : 'text-gray-600 hover:text-[#16a34a]'; ?> transition">
                <i class="fa-regular fa-user text-lg"></i>
                <span class="text-[11px] mt-0.5 <?php echo $is_account_active ? '' : 'font-medium'; ?>">Akun</span>
            </a>
            <?php endif; ?>
        </div>
    </div>

    <style>
        /* Global Mobile Bottom App Bar: Hanya tampil di HP & Tablet (< 1024px), Tersembunyi di PC */
        @media (min-width: 1024px) {
            .furnihub-global-bottom-nav {
                display: none !important;
            }
        }
        @media (max-width: 1023px) {
            .furnihub-global-bottom-nav {
                display: block !important;
            }
            body {
                padding-bottom: 60px !important;
            }
        }
    </style>
    <?php endif; ?>

    <?php
    $nav_sholawat = function_exists('furnihub_get_nav_sholawat_config') ? furnihub_get_nav_sholawat_config() : array('enabled' => false);
    if ( ! empty($nav_sholawat['enabled']) ) :
    ?>
    <!-- Top Progress Bar & Full-Screen Overlay Putih Transparan Sholawat -->
    <style>
        #furnihub-nav-progress {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            z-index: 2147483647;
            background: rgba(16, 185, 129, 0.16);
            overflow: hidden;
            pointer-events: none;
        }
        #furnihub-nav-progress.is-active {
            display: block;
        }
        #furnihub-nav-progress > span {
            display: block;
            width: 42%;
            height: 100%;
            background: linear-gradient(90deg, #10b981, #059669, #d97706);
            border-radius: 9999px;
            animation: furnihubNavSlide 1.05s ease-in-out infinite;
        }
        #furnihub-nav-loader {
            display: none;
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            z-index: 2147483646;
            background: rgba(255, 255, 255, 0.86);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            align-items: center;
            justify-content: center;
            padding: 24px;
            text-align: center;
        }
        #furnihub-nav-loader.is-active {
            display: flex;
        }
        .furnihub-sholawat-wrap {
            max-width: 440px;
            width: 100%;
        }
        .furnihub-sholawat-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .furnihub-sholawat-item {
            display: none;
        }
        .furnihub-sholawat-item.is-visible {
            display: block;
            animation: furnihubSholawatStepIn 0.28s ease-out both;
        }
        .furnihub-sholawat-ar {
            font-size: clamp(1.85rem, 5vw, 2.35rem);
            line-height: 1.9;
            font-weight: 700;
            color: #065f46;
            margin: 0;
        }
        .furnihub-sholawat-latin {
            font-size: 1rem;
            line-height: 1.5;
            font-weight: 600;
            color: #1f2937;
            margin: 4px 0 0;
        }
        .furnihub-sholawat-bar {
            width: 148px;
            height: 4px;
            margin: 18px auto 0;
            border-radius: 9999px;
            background: rgba(16, 185, 129, 0.18);
            overflow: hidden;
        }
        .furnihub-sholawat-bar > span {
            display: block;
            width: 42%;
            height: 100%;
            border-radius: 9999px;
            background: #16a34a;
            animation: furnihubNavSlide 1.05s ease-in-out infinite;
        }
        .furnihub-sholawat-status {
            margin: 10px 0 0;
            font-size: 13px;
            font-weight: 500;
            color: #6b7280;
            letter-spacing: 0.02em;
        }
        .furnihub-sholawat-slow {
            display: none;
            font-size: 1.05rem;
            line-height: 1.6;
            font-weight: 600;
            color: #065f46;
            padding: 12px 16px;
            margin: 0 auto;
        }
        .furnihub-sholawat-slow.is-visible {
            display: block;
            animation: furnihubSholawatStepIn 0.28s ease-out both;
        }
        .furnihub-sholawat-close {
            display: none;
            margin: 14px auto 0;
            padding: 5px 14px;
            font-size: 12px;
            font-weight: 500;
            color: #6b7280;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid #d1d5db;
            border-radius: 9999px;
            cursor: pointer;
        }
        .furnihub-sholawat-close.is-visible {
            display: inline-block;
        }
        @keyframes furnihubSholawatStepIn {
            0% { opacity: 0; transform: translateY(6px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        @keyframes furnihubNavSlide {
            0% { transform: translateX(-120%); }
            100% { transform: translateX(280%); }
        }
    </style>

    <div id="furnihub-nav-progress" aria-hidden="true"><span></span></div>

    <div id="furnihub-nav-loader" data-step-ms="<?php echo esc_attr( intval($nav_sholawat['interval']) * 1000 ); ?>" role="status" aria-live="polite" aria-hidden="true">
        <div class="furnihub-sholawat-wrap">
            <p id="furnihub-sholawat-slow" class="furnihub-sholawat-slow"><?php echo esc_html($nav_sholawat['slow_msg']); ?></p>
            <div class="furnihub-sholawat-list">
                <?php foreach ( $nav_sholawat['items'] as $idx => $sholawat_item ) : ?>
                    <div class="furnihub-sholawat-item<?php echo ($idx === 0) ? ' is-visible' : ''; ?>">
                        <?php if ( ! empty($sholawat_item['arabic']) ) : ?>
                            <p dir="rtl" lang="ar" class="furnihub-sholawat-ar"><?php echo esc_html($sholawat_item['arabic']); ?></p>
                        <?php endif; ?>
                        <?php if ( ! empty($sholawat_item['latin']) ) : ?>
                            <p class="furnihub-sholawat-latin"><?php echo esc_html($sholawat_item['latin']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="furnihub-sholawat-bar"><span></span></div>
            <p class="furnihub-sholawat-status">Sedang membuka halaman...</p>
            <button type="button" id="furnihub-sholawat-close" class="furnihub-sholawat-close">Tutup</button>
        </div>
    </div>

    <script>
        (function() {
            const progress = document.getElementById('furnihub-nav-progress');
            const modal = document.getElementById('furnihub-nav-loader');
            if (!progress || !modal) return;

            const items = Array.from(modal.querySelectorAll('.furnihub-sholawat-item'));
            const slowEl = document.getElementById('furnihub-sholawat-slow');
            const closeBtn = document.getElementById('furnihub-sholawat-close');
            const stepMs = Math.max(1000, parseInt(modal.getAttribute('data-step-ms') || '2000', 10));
            let stepTimer = null;
            let shownCount = 1;
            let inSlowIntermission = false;

            const resetSteps = (showFirst) => {
                clearInterval(stepTimer);
                stepTimer = null;
                shownCount = showFirst ? 1 : 0;
                inSlowIntermission = false;
                if (slowEl) slowEl.classList.remove('is-visible');
                if (closeBtn) closeBtn.classList.remove('is-visible');
                items.forEach((el, idx) => {
                    el.classList.toggle('is-visible', showFirst && idx === 0);
                });
            };

            const showNavLoader = () => {
                resetSteps(true);
                progress.classList.add('is-active');
                modal.classList.add('is-active');
                modal.setAttribute('aria-hidden', 'false');

                if (items.length > 0) {
                    stepTimer = setInterval(() => {
                        if (inSlowIntermission) {
                            inSlowIntermission = false;
                            if (slowEl) slowEl.classList.remove('is-visible');
                            items.forEach((el, idx) => el.classList.toggle('is-visible', idx === 0));
                            shownCount = 1;
                        } else if (shownCount < items.length) {
                            items[shownCount].classList.add('is-visible');
                            shownCount++;
                        } else {
                            inSlowIntermission = true;
                            items.forEach(el => el.classList.remove('is-visible'));
                            if (slowEl) slowEl.classList.add('is-visible');
                            if (closeBtn) closeBtn.classList.add('is-visible');
                        }
                    }, stepMs);
                }
            };

            const hideNavLoader = () => {
                resetSteps(true);
                progress.classList.remove('is-active');
                modal.classList.remove('is-active');
                modal.setAttribute('aria-hidden', 'true');
            };

            if (closeBtn) {
                closeBtn.addEventListener('click', hideNavLoader);
            }

            document.addEventListener('click', function(e) {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                const link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
                if (!link) return;
                if (link.hasAttribute('download') || link.hasAttribute('data-no-loader')) return;
                if (link.target && link.target.toLowerCase() !== '_self') return;
                if (link.closest('.no-loader, #wpadminbar, #furnihub-lightbox, .fslightbox-container')) return;

                const rawHref = (link.getAttribute('href') || '').trim();
                if (!rawHref || rawHref.charAt(0) === '#') return;
                const lower = rawHref.toLowerCase();
                if (
                    lower.startsWith('javascript:') ||
                    lower.startsWith('mailto:') ||
                    lower.startsWith('tel:') ||
                    lower.startsWith('sms:') ||
                    lower.startsWith('whatsapp:') ||
                    lower.includes('wa.me/') ||
                    lower.includes('api.whatsapp.com')
                ) return;

                try {
                    const url = new URL(link.href, window.location.href);
                    if (url.origin === window.location.origin && url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
                        return;
                    }
                    if (url.href === window.location.href) return;
                } catch (err) {
                    return;
                }

                showNavLoader();
            }, false);

            document.addEventListener('submit', function(e) {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (!form || form.hasAttribute('data-no-loader') || form.classList.contains('no-loader') || form.classList.contains('furnihub-no-loader')) return;
                if (form.target && form.target.toLowerCase() !== '_self') return;
                const action = (form.getAttribute('action') || '').toLowerCase();
                if (action.includes('wa.me') || action.includes('whatsapp.com')) return;
                showNavLoader();
            }, false);

            window.addEventListener('pageshow', hideNavLoader);
            window.addEventListener('pagehide', hideNavLoader);
        })();
    </script>
    <?php endif; ?>

    <?php
    $first_welcome = function_exists('furnihub_get_first_welcome_config') ? furnihub_get_first_welcome_config() : array('enabled' => false);
    ?>
    <!-- Deteksi Pengunjung Pertama vs Berulang & Modal Sambutan Assalamu'alaikum -->
    <?php if ( ! empty($first_welcome['enabled']) ) : ?>
    <style>
        #furnihub-welcome-modal {
            display: none;
            position: fixed;
            z-index: 2147483645;
            opacity: 1;
            transition: opacity 0.28s ease;
        }
        #furnihub-welcome-modal.is-fullscreen {
            inset: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            background: rgba(255, 255, 255, 0.86);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            align-items: center;
            justify-content: center;
            padding: 24px;
            text-align: center;
        }
        #furnihub-welcome-modal.is-toast {
            left: 16px;
            right: 16px;
            top: 72px;
            margin: 0 auto;
            max-width: 460px;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid #d1fae5;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.12);
            padding: 18px 20px;
            text-align: center;
        }
        #furnihub-welcome-modal.is-active {
            display: flex;
            flex-direction: column;
        }
        #furnihub-welcome-modal.is-hiding {
            opacity: 0;
            pointer-events: none;
        }
        .furnihub-welcome-inner {
            max-width: 460px;
            width: 100%;
            margin: 0 auto;
        }
        .furnihub-welcome-ar {
            font-size: clamp(1.75rem, 5vw, 2.3rem);
            line-height: 1.9;
            font-weight: 700;
            color: #065f46;
            margin: 0;
        }
        #furnihub-welcome-modal.is-toast .furnihub-welcome-ar {
            font-size: clamp(1.35rem, 4.2vw, 1.65rem);
            line-height: 1.75;
        }
        .furnihub-welcome-latin {
            font-size: 1rem;
            line-height: 1.5;
            font-weight: 600;
            color: #1f2937;
            margin: 4px 0 0;
        }
        .furnihub-welcome-sub {
            font-size: 0.85rem;
            line-height: 1.5;
            color: #6b7280;
            margin: 8px 0 0;
        }
    </style>

    <div id="furnihub-welcome-modal" class="<?php echo ($first_welcome['mode'] === 'toast_non_lcp') ? 'is-toast' : 'is-fullscreen'; ?>" data-duration="<?php echo esc_attr($first_welcome['ms']); ?>" role="dialog" aria-label="Sambutan Pengunjung" aria-hidden="true">
        <div class="furnihub-welcome-inner">
            <p dir="rtl" lang="ar" class="furnihub-welcome-ar"><?php echo esc_html($first_welcome['arabic']); ?></p>
            <p class="furnihub-welcome-latin"><?php echo esc_html($first_welcome['latin']); ?></p>
            <?php if ( ! empty($first_welcome['sub']) ) : ?>
                <p class="furnihub-welcome-sub"><?php echo esc_html($first_welcome['sub']); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <script>
        (function() {
            const runVisitorAndWelcome = () => {
                let isFirstVisit = false;
                let visitCount = 1;
                try {
                    const prev = localStorage.getItem('furnihub_visited_v1');
                    if (!prev) {
                        isFirstVisit = true;
                        localStorage.setItem('furnihub_visited_v1', String(Date.now()));
                        localStorage.setItem('furnihub_visit_count', '1');
                    } else {
                        visitCount = (parseInt(localStorage.getItem('furnihub_visit_count') || '1', 10) || 1) + 1;
                        localStorage.setItem('furnihub_visit_count', String(visitCount));
                    }
                    document.cookie = 'furnihub_visited=1; path=/; max-age=2592000; SameSite=Lax';
                } catch (e) {}

                document.body.classList.add(isFirstVisit ? 'furnihub-first-visit' : 'furnihub-returning-visit');
                window.furnihubVisitor = { isFirstVisit: isFirstVisit, visitCount: visitCount };

                const welcome = document.getElementById('furnihub-welcome-modal');
                if (!welcome || !isFirstVisit) return;

                const duration = Math.max(800, parseInt(welcome.getAttribute('data-duration') || '1800', 10));
                let dismissed = false;
                let autoTimer = null;

                const dismissWelcome = () => {
                    if (dismissed) return;
                    dismissed = true;
                    clearTimeout(autoTimer);
                    welcome.classList.add('is-hiding');
                    welcome.setAttribute('aria-hidden', 'true');
                    setTimeout(() => {
                        welcome.classList.remove('is-active', 'is-hiding');
                    }, 300);
                };

                welcome.classList.add('is-active');
                welcome.setAttribute('aria-hidden', 'false');
                autoTimer = setTimeout(dismissWelcome, duration);

                welcome.addEventListener('click', dismissWelcome, { once: true });
                welcome.addEventListener('touchstart', dismissWelcome, { once: true, passive: true });
                window.addEventListener('scroll', dismissWelcome, { once: true, passive: true });
                window.addEventListener('keydown', dismissWelcome, { once: true });
            };

            if (document.prerendering) {
                document.addEventListener('prerenderingchange', runVisitorAndWelcome, { once: true });
            } else {
                runVisitorAndWelcome();
            }
        })();
    </script>

    <?php
    // Floating Pill WA Global untuk Beranda, Shop, Blog (otomatis sembunyi di Single Product & Toko agar tidak dobel)
    $floating_wa_enabled = function_exists('furnihub_is_floating_wa_enabled') && furnihub_is_floating_wa_enabled();
    $floating_wa_url     = function_exists('furnihub_get_floating_wa_url') ? furnihub_get_floating_wa_url() : '';
    if ( $floating_wa_enabled && ! empty($floating_wa_url) && ! is_singular('product') && ! is_author() ) :
        $floating_wa_text = trim((string) get_option('furnihub_floating_wa_text', 'Tanya Admin'));
        if ( $floating_wa_text === '' ) $floating_wa_text = 'Tanya Admin';
        $floating_wa_bg    = get_option('furnihub_wa_btn_bg_color', '#16a34a');
        $floating_wa_color = get_option('furnihub_wa_btn_text_color', '#ffffff');
        $floating_wa_att   = function_exists('furnihub_is_wa_attention_enabled') && furnihub_is_wa_attention_enabled();
        $floating_pos_cls  = ! empty($show_bottom_nav) ? ' has-bottom-nav' : '';
    ?>
        <div class="furnihub-floating-wa-wrap<?php echo esc_attr($floating_pos_cls); ?>">
            <?php if ( function_exists('furnihub_render_wa_mascot') ) furnihub_render_wa_mascot('floating'); ?>
            <a href="<?php echo esc_url($floating_wa_url); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($floating_wa_text . ' via WhatsApp'); ?>" style="background-color: <?php echo esc_attr($floating_wa_bg); ?> !important; color: <?php echo esc_attr($floating_wa_color); ?> !important;" class="furnihub-floating-wa<?php echo $floating_wa_att ? ' furnihub-wa-cta' : ''; ?>">
                <?php if ( $floating_wa_att ) : ?>
                    <span class="furnihub-wa-dot" aria-hidden="true"></span>
                <?php endif; ?>
                <i class="fa-brands fa-whatsapp text-base"></i>
                <span><?php echo esc_html($floating_wa_text); ?></span>
                <?php if ( $floating_wa_att ) : ?>
                    <span class="furnihub-wa-shimmer" aria-hidden="true"></span>
                <?php endif; ?>
            </a>
        </div>
    <?php endif; ?>

    <script>
        function furnihubDismissWaMascot(e) {
            if (e) { e.preventDefault(); e.stopPropagation(); }
            try { sessionStorage.setItem('furnihub_hide_mascot', '1'); } catch (err) {}
            document.querySelectorAll('[data-furnihub-mascot="1"]').forEach(el => { el.style.display = 'none'; });
        }
        try {
            if (sessionStorage.getItem('furnihub_hide_mascot') === '1') {
                document.querySelectorAll('[data-furnihub-mascot="1"]').forEach(el => { el.style.display = 'none'; });
            }
        } catch (err) {}
    </script>

    <?php wp_footer(); ?>
</body>
</html>
