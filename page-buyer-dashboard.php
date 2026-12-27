<?php
/**
 * Template Name: Buyer Dashboard
 * Description: Custom page template for buyer dashboard
 */

// Pastikan pengguna sudah login
if ( ! is_user_logged_in() ) {
    $login_page = get_pages(array('meta_key' => '_wp_page_template', 'meta_value' => 'page-login-register.php'));
    if (!empty($login_page)) {
        wp_redirect( get_permalink($login_page[0]->ID) );
    } else {
        wp_redirect( home_url() );
    }
    exit;
}

$current_user = wp_get_current_user();
$buyer_orders_enabled = ! function_exists('furnihub_is_buyer_orders_enabled') || furnihub_is_buyer_orders_enabled();
$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'dashboard';
if ( ! $buyer_orders_enabled && $current_tab === 'orders' ) {
    $current_tab = 'dashboard';
}

// Handle Update Account
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_account') {
    if ( wp_verify_nonce($_POST['_wpnonce'], 'update_account_nonce') ) {
        $first_name = sanitize_text_field($_POST['first_name']);
        $last_name = sanitize_text_field($_POST['last_name']);
        
        wp_update_user([
            'ID' => $current_user->ID,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'display_name' => $first_name . ' ' . $last_name
        ]);
        
        // Handle password change if provided
        if (!empty($_POST['password'])) {
            wp_set_password($_POST['password'], $current_user->ID);
            wp_set_auth_cookie($current_user->ID); // re-authenticate
        }
        
        $success_message = "Profil berhasil diperbarui.";
    }
}

// Handle Update Billing Address
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_address') {
    if ( wp_verify_nonce($_POST['_wpnonce'], 'update_address_nonce') ) {
        update_user_meta($current_user->ID, 'billing_address_1', sanitize_text_field($_POST['billing_address_1']));
        update_user_meta($current_user->ID, 'billing_city', sanitize_text_field($_POST['billing_city']));
        update_user_meta($current_user->ID, 'billing_postcode', sanitize_text_field($_POST['billing_postcode']));
        update_user_meta($current_user->ID, 'billing_phone', sanitize_text_field($_POST['billing_phone']));
        $success_message = "Alamat berhasil diperbarui.";
    }
}

// Handle Logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    wp_logout();
    wp_redirect(home_url());
    exit;
}

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dasbor Pembeli | <?php bloginfo('name'); ?></title>
    <link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/tailwind.min.css?ver=1.0.5'); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
    </style>
</head>
<body class="flex bg-gray-50 h-screen overflow-hidden">

    <!-- Sidebar -->
    <aside class="w-64 bg-gray-900 text-white flex flex-col h-full shrink-0 hidden md:flex z-20">
        <div class="h-16 flex items-center px-6 border-b border-gray-800 bg-gray-950">
            <a href="<?php echo esc_url(home_url()); ?>" class="text-xl font-bold tracking-tight text-white flex items-center gap-2">
                <?php echo furnihub_render_logo('h-6 w-auto object-contain', 'text-primary-500'); ?> <?php echo esc_html(get_option('furnihub_footer_logo_text', 'FurniHub')); ?> <span class="text-xs font-normal text-gray-400">Buyer</span>
            </a>
        </div>
        
        <div class="p-6 border-b border-gray-800 flex items-center gap-4 bg-gray-800/30">
            <div class="w-12 h-12 rounded-full bg-primary-600 flex items-center justify-center text-lg font-bold text-white shadow-inner">
                <?php echo esc_html(strtoupper(substr($current_user->display_name, 0, 1))); ?>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="font-bold text-white text-sm truncate"><?php echo esc_html($current_user->display_name); ?></h3>
                <p class="text-xs text-primary-400 flex items-center gap-1"><i class="fa-solid fa-circle text-[8px]"></i> Pelanggan</p>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 scrollbar-hide">
            <div class="pb-1">
                <a href="?tab=dashboard" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?php echo $current_tab == 'dashboard' ? 'bg-primary-600/10 text-primary-500 border border-primary-500/20' : 'text-gray-300 hover:bg-gray-800 hover:text-white'; ?>">
                    <i class="fa-solid fa-chart-pie w-5 text-center"></i>
                    <span class="text-sm font-medium">Ringkasan</span>
                </a>
            </div>
            
            <?php if ( $buyer_orders_enabled ) : ?>
            <div class="pt-4 pb-1">
                <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Aktivitas Belanja</p>
                <a href="?tab=orders" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?php echo $current_tab == 'orders' ? 'bg-primary-600/10 text-primary-500 border border-primary-500/20' : 'text-gray-300 hover:bg-gray-800 hover:text-white'; ?>">
                    <i class="fa-solid fa-box w-5 text-center"></i>
                    <span class="text-sm font-medium">Pesanan Saya</span>
                </a>
            </div>
            <?php endif; ?>
            
            <div class="pt-4 pb-1">
                <p class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Manajemen Akun</p>
                <a href="?tab=address" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?php echo $current_tab == 'address' ? 'bg-primary-600/10 text-primary-500 border border-primary-500/20' : 'text-gray-300 hover:bg-gray-800 hover:text-white'; ?>">
                    <i class="fa-solid fa-map-location-dot w-5 text-center"></i>
                    <span class="text-sm font-medium">Alamat Pengiriman</span>
                </a>
                <a href="?tab=account" class="flex items-center gap-3 px-3 py-2.5 mt-1 rounded-lg transition-colors <?php echo $current_tab == 'account' ? 'bg-primary-600/10 text-primary-500 border border-primary-500/20' : 'text-gray-300 hover:bg-gray-800 hover:text-white'; ?>">
                    <i class="fa-solid fa-user w-5 text-center"></i>
                    <span class="text-sm font-medium">Detail Profil</span>
                </a>
            </div>
        </nav>
        
        <div class="p-4 border-t border-gray-800 mt-auto">
            <a href="?action=logout" class="flex items-center justify-center gap-2 w-full bg-red-500/10 hover:bg-red-500 text-red-500 hover:text-white text-sm font-semibold py-2.5 px-4 rounded-lg transition-colors border border-red-500/20">
                <i class="fa-solid fa-right-from-bracket"></i>
                Keluar
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-screen overflow-hidden relative">
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-4 sm:px-6 z-10 shrink-0">
            <div class="flex items-center gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-700 focus:outline-none">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <div class="hidden sm:block">
                    <?php
                        $header_title = 'Ringkasan Dasbor';
                        if ($buyer_orders_enabled && $current_tab == 'orders') $header_title = 'Pesanan Saya';
                        if ($current_tab == 'address') $header_title = 'Alamat Pengiriman';
                        if ($current_tab == 'account') $header_title = 'Detail Profil';
                    ?>
                    <h2 class="text-xl font-bold text-gray-800"><?php echo $header_title; ?></h2>
                    <p class="text-xs text-gray-500">Selamat datang kembali, <?php echo esc_html($current_user->first_name ?: $current_user->display_name); ?>!</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="<?php echo esc_url(home_url()); ?>" class="text-gray-500 hover:text-primary-600 bg-gray-100 hover:bg-primary-50 w-9 h-9 rounded-full flex items-center justify-center transition-colors">
                    <i class="fa-solid fa-house"></i>
                </a>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto bg-gray-50 p-4 sm:p-6 lg:p-8">
            <div class="max-w-5xl mx-auto">
                
                <?php if (isset($success_message)): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg">
                    <div class="flex">
                        <div class="flex-shrink-0"><i class="fa-solid fa-circle-check text-green-500"></i></div>
                        <div class="ml-3"><p class="text-sm text-green-700 font-medium"><?php echo esc_html($success_message); ?></p></div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($current_tab == 'dashboard'): ?>
                <!-- Ringkasan -->
                <?php if ( $buyer_orders_enabled ) : ?>
                <?php 
                    $orders_count = 0;
                    $total_spent = 0;
                    if (function_exists('wc_get_orders')) {
                        $customer_orders = wc_get_orders([
                            'customer' => $current_user->ID,
                            'limit' => -1
                        ]);
                        $orders_count = count($customer_orders);
                        foreach($customer_orders as $o) {
                            if (in_array($o->get_status(), ['completed', 'processing'])) {
                                $total_spent += $o->get_total();
                            }
                        }
                    }
                ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 flex items-center gap-5 relative overflow-hidden group">
                        <div class="absolute -right-6 -top-6 text-blue-50 opacity-50 group-hover:scale-110 transition-transform"><i class="fa-solid fa-box text-9xl"></i></div>
                        <div class="w-14 h-14 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl relative z-10"><i class="fa-solid fa-box-open"></i></div>
                        <div class="relative z-10">
                            <p class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Total Pesanan</p>
                            <h3 class="text-3xl font-bold text-gray-900 mt-1"><?php echo $orders_count; ?></h3>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 flex items-center gap-5 relative overflow-hidden group">
                        <div class="absolute -right-6 -top-6 text-green-50 opacity-50 group-hover:scale-110 transition-transform"><i class="fa-solid fa-wallet text-9xl"></i></div>
                        <div class="w-14 h-14 rounded-xl bg-green-50 text-green-600 flex items-center justify-center text-2xl relative z-10"><i class="fa-solid fa-rupiah-sign"></i></div>
                        <div class="relative z-10">
                            <p class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Total Belanja</p>
                            <h3 class="text-3xl font-bold text-gray-900 mt-1">Rp <?php echo number_format($total_spent, 0, ',', '.'); ?></h3>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                        <h3 class="font-bold text-gray-800">Pesanan Terakhir</h3>
                        <a href="?tab=orders" class="text-sm text-primary-600 font-semibold hover:text-primary-700">Lihat Semua</a>
                    </div>
                    <div class="p-6">
                        <p class="text-gray-500 text-sm">Klik menu "Pesanan Saya" untuk melacak status dan detail belanjaan Anda.</p>
                    </div>
                </div>
                <?php else : ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <a href="?tab=address" class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 flex items-center gap-5 hover:border-primary-200 transition-colors">
                        <div class="w-14 h-14 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl"><i class="fa-solid fa-map-location-dot"></i></div>
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Alamat Pengiriman</p>
                            <p class="text-xs text-gray-500 mt-1">Kelola alamat dan nomor kontak Anda.</p>
                        </div>
                    </a>
                    <a href="?tab=account" class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 flex items-center gap-5 hover:border-primary-200 transition-colors">
                        <div class="w-14 h-14 rounded-xl bg-green-50 text-green-600 flex items-center justify-center text-2xl"><i class="fa-solid fa-user"></i></div>
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Detail Profil</p>
                            <p class="text-xs text-gray-500 mt-1">Perbarui nama tampilan dan kata sandi akun.</p>
                        </div>
                    </a>
                </div>
                <?php endif; ?>

                <?php elseif ($current_tab == 'orders' && $buyer_orders_enabled): ?>
                <!-- Pesanan Saya -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50">
                        <h3 class="font-bold text-gray-800">Riwayat Pesanan Saya</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-gray-600 whitespace-nowrap">
                            <thead class="bg-gray-50 text-gray-700 uppercase text-[10px] font-bold">
                                <tr>
                                    <th class="px-6 py-4">Pesanan</th>
                                    <th class="px-6 py-4">Tanggal</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <?php 
                                if (function_exists('wc_get_orders')) {
                                    $orders = wc_get_orders(['customer' => $current_user->ID]);
                                    if (!empty($orders)) {
                                        foreach($orders as $order) {
                                            $status_color = 'bg-gray-100 text-gray-800';
                                            if ($order->get_status() == 'processing') $status_color = 'bg-yellow-100 text-yellow-800';
                                            if ($order->get_status() == 'completed') $status_color = 'bg-green-100 text-green-800';
                                            if ($order->get_status() == 'cancelled') $status_color = 'bg-red-100 text-red-800';
                                            ?>
                                            <tr class="hover:bg-gray-50 transition-colors">
                                                <td class="px-6 py-4 font-medium text-gray-900">#<?php echo $order->get_order_number(); ?></td>
                                                <td class="px-6 py-4"><?php echo wc_format_datetime($order->get_date_created()); ?></td>
                                                <td class="px-6 py-4">
                                                    <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-semibold <?php echo $status_color; ?>"><?php echo wc_get_order_status_name($order->get_status()); ?></span>
                                                </td>
                                                <td class="px-6 py-4 font-medium">Rp <?php echo number_format($order->get_total(), 0, ',', '.'); ?> untuk <?php echo $order->get_item_count(); ?> item</td>
                                            </tr>
                                            <?php
                                        }
                                    } else {
                                        echo '<tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">Belum ada pesanan. Mulai belanja sekarang!</td></tr>';
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php elseif ($current_tab == 'address'): ?>
                <!-- Alamat -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <form method="post">
                        <input type="hidden" name="action" value="update_address">
                        <?php wp_nonce_field('update_address_nonce'); ?>
                        
                        <h3 class="text-lg font-bold text-gray-900 mb-6">Alamat Penagihan & Pengiriman</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Alamat Lengkap</label>
                                <textarea name="billing_address_1" rows="3" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-primary-500 text-sm"><?php echo esc_textarea(get_user_meta($current_user->ID, 'billing_address_1', true)); ?></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Kota / Kabupaten</label>
                                <input type="text" name="billing_city" value="<?php echo esc_attr(get_user_meta($current_user->ID, 'billing_city', true)); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-primary-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Kode Pos</label>
                                <input type="text" name="billing_postcode" value="<?php echo esc_attr(get_user_meta($current_user->ID, 'billing_postcode', true)); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-primary-500 text-sm">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Nomor HP</label>
                                <input type="text" name="billing_phone" value="<?php echo esc_attr(get_user_meta($current_user->ID, 'billing_phone', true)); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-primary-500 text-sm">
                            </div>
                        </div>
                        <div class="mt-8">
                            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 px-6 rounded-lg transition-colors">Simpan Alamat</button>
                        </div>
                    </form>
                </div>

                <?php elseif ($current_tab == 'account'): ?>
                <!-- Akun -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <form method="post">
                        <input type="hidden" name="action" value="update_account">
                        <?php wp_nonce_field('update_account_nonce'); ?>
                        
                        <h3 class="text-lg font-bold text-gray-900 mb-6">Informasi Pribadi</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Depan</label>
                                <input type="text" name="first_name" value="<?php echo esc_attr($current_user->first_name); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-primary-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Belakang</label>
                                <input type="text" name="last_name" value="<?php echo esc_attr($current_user->last_name); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-primary-500 text-sm">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                                <input type="email" value="<?php echo esc_attr($current_user->user_email); ?>" disabled class="w-full px-4 py-3 border border-gray-200 bg-gray-50 rounded-lg text-sm text-gray-500 cursor-not-allowed">
                                <p class="text-xs text-gray-500 mt-1">Email tidak dapat diubah.</p>
                            </div>
                        </div>

                        <hr class="my-8 border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900 mb-6">Ganti Kata Sandi</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Kata Sandi Baru</label>
                                <input type="password" name="password" placeholder="Biarkan kosong jika tidak ingin mengubah" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-primary-500 text-sm">
                            </div>
                        </div>
                        
                        <div class="mt-8">
                            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 px-6 rounded-lg transition-colors">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
                
                <?php endif; ?>

            </div>
        </div>
    </main>
</body>
</html>
