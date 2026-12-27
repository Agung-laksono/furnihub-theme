<?php
/**
 * Template Name: Login & Register
 * Description: Custom page template for login and registration
 */

// Handle Registration and Login Logic
$error_message = '';
$success_message = '';

if ( $_SERVER['REQUEST_METHOD'] == 'POST' ) {
    
    // Handle Login
    if ( isset($_POST['action']) && $_POST['action'] == 'furnihub_login' ) {
        // 1. Validasi Nonce CSRF
        if ( ! isset($_POST['_furnihub_login_nonce']) || ! wp_verify_nonce( $_POST['_furnihub_login_nonce'], 'furnihub_login_action' ) ) {
            $error_message = 'Sesi keamanan formulir kadaluarsa. Silakan muat ulang halaman.';
        } else {
            // 2. Validasi Captcha Penjumlahan Acak
            $captcha_ans  = isset($_POST['furnihub_captcha_answer']) ? trim($_POST['furnihub_captcha_answer']) : '';
            $captcha_sig  = isset($_POST['furnihub_captcha_sig']) ? trim($_POST['furnihub_captcha_sig']) : '';
            $captcha_time = isset($_POST['furnihub_captcha_time']) ? intval($_POST['furnihub_captcha_time']) : 0;

            if ( ! function_exists('furnihub_verify_math_captcha') || ! furnihub_verify_math_captcha( $captcha_ans, $captcha_sig, $captcha_time ) ) {
                $error_message = 'Jawaban verifikasi keamanan (captcha) salah atau kadaluarsa. Silakan hitung kembali.';
            } else {
                $creds = array(
                    'user_login'    => sanitize_text_field( $_POST['email'] ),
                    'user_password' => $_POST['password'],
                    'remember'      => isset( $_POST['remember-me'] ) ? true : false
                );

                $user = wp_signon( $creds, false );

                if ( is_wp_error( $user ) ) {
                    $error_message = $user->get_error_message();
                } else {
                    // Redirect based on role
                    if ( in_array( 'administrator', (array) $user->roles ) ) {
                        wp_redirect( admin_url() );
                    } else {
                        $buyer_pages = get_pages(array(
                            'meta_key' => '_wp_page_template',
                            'meta_value' => 'page-buyer-dashboard.php'
                        ));
                        if (!empty($buyer_pages)) {
                            wp_redirect( get_permalink($buyer_pages[0]->ID) );
                        } else {
                            wp_redirect( home_url() );
                        }
                    }
                    exit;
                }
            }
        }
    }

    // Handle Registration
    if ( isset($_POST['action']) && $_POST['action'] == 'furnihub_register' ) {
        // 1. Validasi Nonce CSRF
        if ( ! isset($_POST['_furnihub_register_nonce']) || ! wp_verify_nonce( $_POST['_furnihub_register_nonce'], 'furnihub_register_action' ) ) {
            $error_message = 'Sesi keamanan formulir kadaluarsa. Silakan muat ulang halaman.';
        } else {
            // 2. Validasi Captcha Penjumlahan Acak
            $captcha_ans  = isset($_POST['furnihub_captcha_answer']) ? trim($_POST['furnihub_captcha_answer']) : '';
            $captcha_sig  = isset($_POST['furnihub_captcha_sig']) ? trim($_POST['furnihub_captcha_sig']) : '';
            $captcha_time = isset($_POST['furnihub_captcha_time']) ? intval($_POST['furnihub_captcha_time']) : 0;

            if ( ! function_exists('furnihub_verify_math_captcha') || ! furnihub_verify_math_captcha( $captcha_ans, $captcha_sig, $captcha_time ) ) {
                $error_message = 'Jawaban verifikasi keamanan (captcha) salah atau kadaluarsa. Silakan hitung kembali.';
            } else {
                $name     = sanitize_text_field( $_POST['name'] );
                $email    = sanitize_email( $_POST['email'] );
                $password = $_POST['password'];
                $role     = 'subscriber';

                if ( strlen($password) < 6 ) {
                    $error_message = 'Kata sandi minimal 6 karakter demi keamanan akun Anda.';
                } elseif ( username_exists( $email ) || email_exists( $email ) ) {
                    $error_message = 'Email sudah terdaftar. Silakan gunakan email lain atau masuk.';
                } else {
                    $user_id = wp_create_user( $email, $password, $email );
                    if ( ! is_wp_error( $user_id ) ) {
                        wp_update_user( array(
                            'ID'           => $user_id,
                            'display_name' => $name,
                            'first_name'   => $name
                        ) );

                        $user = new WP_User( $user_id );
                        $user->set_role( $role );

                        $success_message = 'Pendaftaran berhasil! Silakan masuk dengan akun Anda.';
                    } else {
                        $error_message = $user_id->get_error_message();
                    }
                }
            }
        }
    }
}

// If already logged in, redirect to home
if ( is_user_logged_in() ) {
    wp_redirect( home_url() );
    exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php wp_title('|', true, 'right'); ?></title>
    <link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/tailwind.min.css?ver=1.0.5'); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; }
        .fade-in { animation: fadeIn 0.3s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
    </style>
    <?php wp_head(); ?>
</head>
<body class="antialiased text-gray-800 min-h-screen flex">

    <!-- Left Side: Branding & Imagery (Hidden on Mobile) -->
    <div class="hidden lg:flex lg:w-1/2 relative bg-gray-900 overflow-hidden">
        <img src="https://images.unsplash.com/photo-1618220179428-22790b46a0eb?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80" alt="Interior Design" class="absolute inset-0 h-full w-full object-cover opacity-50 mix-blend-overlay">
        <div class="absolute inset-0 bg-gradient-to-t from-gray-900/90 via-gray-900/50 to-transparent"></div>
        <div class="relative z-10 flex flex-col justify-between p-12 h-full w-full">
            <div>
                <a href="<?php echo home_url(); ?>" class="flex items-center gap-2 text-white">
                    <?php echo furnihub_render_logo('h-10 w-auto object-contain', 'text-primary-500 text-3xl'); ?>
                    <span class="font-bold text-2xl tracking-tight"><?php echo esc_html(get_option('furnihub_footer_logo_text', 'FurniHub')); ?></span>
                </a>
            </div>
            
            <div class="max-w-md">
                <h1 class="text-4xl font-bold text-white mb-4 leading-tight">Ubah Rumah Anda Menjadi Mahakarya.</h1>
                <p class="text-lg text-gray-300">Temukan berbagai koleksi furnitur berkualitas tinggi langsung dari kami dengan garansi keaslian kayu solid dan pengerjaan terbaik.</p>
                
                <div class="mt-8 flex items-center gap-4 bg-white/10 backdrop-blur-sm p-4 rounded-xl border border-white/20">
                    <div class="flex -space-x-2">
                        <img class="w-8 h-8 rounded-full border-2 border-gray-800" src="https://i.pravatar.cc/100?img=1" alt="User">
                        <img class="w-8 h-8 rounded-full border-2 border-gray-800" src="https://i.pravatar.cc/100?img=2" alt="User">
                        <img class="w-8 h-8 rounded-full border-2 border-gray-800" src="https://i.pravatar.cc/100?img=3" alt="User">
                    </div>
                    <p class="text-sm text-gray-300 font-medium">Dipercaya oleh <span class="text-white font-bold">10,000+</span> pengguna</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Side: Authentication Forms -->
    <div class="w-full lg:w-1/2 flex flex-col bg-white relative">
        
        <!-- Mobile Header & Back Button -->
        <div class="p-6 lg:absolute lg:top-0 lg:right-0 w-full flex justify-between items-center z-10">
            <a href="<?php echo home_url(); ?>" class="flex items-center gap-2 text-gray-500 hover:text-gray-900 transition font-medium">
                <i class="fa-solid fa-arrow-left"></i> <span class="text-sm">Kembali</span>
            </a>
            <!-- Mobile Logo -->
            <a href="<?php echo home_url(); ?>" class="flex lg:hidden items-center gap-2 text-gray-900">
                <?php echo furnihub_render_logo('h-6 w-auto object-contain', 'text-primary-600 text-xl'); ?>
                <span class="font-bold text-lg tracking-tight"><?php echo esc_html(get_option('furnihub_footer_logo_text', 'FurniHub')); ?></span>
            </a>
        </div>

        <!-- Form Area Container -->
        <div class="flex-1 flex flex-col justify-center py-10 px-6 sm:px-12 lg:px-20 xl:px-24">
            <div class="mx-auto w-full max-w-md">
                
                <!-- Messages -->
                <?php if ( $error_message ) : ?>
                    <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 text-red-700 text-sm">
                        <?php echo esc_html($error_message); ?>
                    </div>
                <?php endif; ?>
                <?php if ( $success_message ) : ?>
                    <div class="mb-4 bg-green-50 border-l-4 border-green-500 p-4 text-green-700 text-sm">
                        <?php echo esc_html($success_message); ?>
                    </div>
                <?php endif; ?>

                <!-- Welcome Text -->
                <div class="text-center lg:text-left mb-8">
                    <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2">Selamat Datang</h2>
                    <p class="text-gray-500 text-sm">Masuk untuk melanjutkan atau buat akun baru.</p>
                </div>

                <!-- Tabs -->
                <?php $active_tab = ( isset($_POST['action']) && $_POST['action'] === 'furnihub_register' && empty($success_message) ) ? 'register' : 'login'; ?>
                <div class="flex border-b border-gray-200 mb-8 relative">
                    <button id="tab-login" class="flex-1 pb-4 text-center font-semibold <?php echo $active_tab === 'login' ? 'text-primary-600 border-b-2 border-primary-600' : 'text-gray-500 hover:text-gray-700 border-b-2 border-transparent'; ?> transition-colors focus:outline-none" onclick="switchForm('login')">
                        Masuk
                    </button>
                    <button id="tab-register" class="flex-1 pb-4 text-center font-semibold <?php echo $active_tab === 'register' ? 'text-primary-600 border-b-2 border-primary-600' : 'text-gray-500 hover:text-gray-700 border-b-2 border-transparent'; ?> transition-colors focus:outline-none" onclick="switchForm('register')">
                        Daftar Baru
                    </button>
                </div>

                <!-- LOGIN FORM -->
                <div id="login-form" class="fade-in <?php echo $active_tab === 'login' ? 'block' : 'hidden'; ?>">
                    <form action="" method="POST" class="space-y-5">
                        <input type="hidden" name="action" value="furnihub_login">
                        
                        <!-- Email Input -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fa-regular fa-envelope text-gray-400"></i>
                                </div>
                                <input id="email" name="email" type="email" autocomplete="email" required 
                                    class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-gray-50 focus:bg-white transition-colors" 
                                    placeholder="nama@email.com">
                            </div>
                        </div>

                        <!-- Password Input -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="password" class="block text-sm font-medium text-gray-700">Kata Sandi</label>
                            </div>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fa-solid fa-lock text-gray-400"></i>
                                </div>
                                <input id="password" name="password" type="password" autocomplete="current-password" required 
                                    class="block w-full pl-10 pr-10 py-2.5 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-gray-50 focus:bg-white transition-colors" 
                                    placeholder="••••••••">
                                <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none" onclick="togglePassword('password', this)">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Remember Me -->
                        <div class="flex items-center">
                            <input id="remember-me" name="remember-me" type="checkbox" class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded cursor-pointer">
                            <label for="remember-me" class="ml-2 block text-sm text-gray-600 cursor-pointer">
                                Ingat saya
                            </label>
                        </div>

                        <!-- Captcha Penjumlahan Acak (Anti Bot & Brute Force) -->
                        <?php if ( function_exists('furnihub_render_math_captcha_field') ) {
                            furnihub_render_math_captcha_field('login');
                        } ?>
                        <?php wp_nonce_field( 'furnihub_login_action', '_furnihub_login_nonce' ); ?>

                        <!-- Submit Button -->
                        <div>
                            <button type="submit" class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition-colors">
                                Masuk ke Akun
                            </button>
                        </div>
                    </form>
                    <p class="mt-6 text-center text-sm text-gray-500">
                        Belum punya akun? <a href="#" class="font-medium text-primary-600 hover:text-primary-500" onclick="switchForm('register'); return false;">Daftar di sini</a>
                    </p>
                </div>

                <!-- REGISTER FORM -->
                <div id="register-form" class="fade-in <?php echo $active_tab === 'register' ? 'block' : 'hidden'; ?>">
                    <form action="" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="furnihub_register">
                        


                        <!-- Full Name -->
                        <div>
                            <label for="reg-name" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fa-regular fa-user text-gray-400"></i>
                                </div>
                                <input id="reg-name" name="name" type="text" required 
                                    class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-gray-50 focus:bg-white transition-colors" 
                                    placeholder="Budi Santoso">
                            </div>
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="reg-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fa-regular fa-envelope text-gray-400"></i>
                                </div>
                                <input id="reg-email" name="email" type="email" required 
                                    class="block w-full pl-10 pr-3 py-2.5 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-gray-50 focus:bg-white transition-colors" 
                                    placeholder="nama@email.com">
                            </div>
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="reg-password" class="block text-sm font-medium text-gray-700 mb-1">Kata Sandi</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fa-solid fa-lock text-gray-400"></i>
                                </div>
                                <input id="reg-password" name="password" type="password" required 
                                    class="block w-full pl-10 pr-10 py-2.5 border border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500 sm:text-sm bg-gray-50 focus:bg-white transition-colors" 
                                    placeholder="Minimal 8 karakter">
                                <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none" onclick="togglePassword('reg-password', this)">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <!-- T&C Checkbox -->
                        <div class="flex items-start mt-2">
                            <div class="flex items-center h-5">
                                <input id="terms" name="terms" type="checkbox" required class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded cursor-pointer">
                            </div>
                            <div class="ml-2 text-sm">
                                <label for="terms" class="text-gray-500 cursor-pointer">Saya setuju dengan <a href="#" class="text-primary-600 font-medium hover:underline">Syarat & Ketentuan</a></label>
                            </div>
                        </div>

                        <!-- Captcha Penjumlahan Acak (Anti Bot & Brute Force) -->
                        <?php if ( function_exists('furnihub_render_math_captcha_field') ) {
                            furnihub_render_math_captcha_field('register');
                        } ?>
                        <?php wp_nonce_field( 'furnihub_register_action', '_furnihub_register_nonce' ); ?>

                        <!-- Submit Button -->
                        <div class="pt-2">
                            <button type="submit" class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-gray-900 hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-900 transition-colors">
                                Buat Akun Baru
                            </button>
                        </div>
                    </form>
                    
                    <p class="mt-4 text-center text-sm text-gray-500">
                        Sudah punya akun? <a href="#" class="font-medium text-primary-600 hover:text-primary-500" onclick="switchForm('login'); return false;">Masuk di sini</a>
                    </p>
                </div>

            </div>
        </div>
    </div>

    <script>
        function switchForm(formType) {
            const loginForm = document.getElementById('login-form');
            const registerForm = document.getElementById('register-form');
            const tabLogin = document.getElementById('tab-login');
            const tabRegister = document.getElementById('tab-register');

            if (formType === 'login') {
                registerForm.classList.remove('block');
                registerForm.classList.add('hidden');
                loginForm.classList.remove('hidden');
                loginForm.classList.add('block');
                tabLogin.classList.remove('text-gray-500', 'border-transparent');
                tabLogin.classList.add('text-primary-600', 'border-primary-600');
                tabRegister.classList.remove('text-primary-600', 'border-primary-600');
                tabRegister.classList.add('text-gray-500', 'border-transparent');
            } else {
                loginForm.classList.remove('block');
                loginForm.classList.add('hidden');
                registerForm.classList.remove('hidden');
                registerForm.classList.add('block');
                tabRegister.classList.remove('text-gray-500', 'border-transparent');
                tabRegister.classList.add('text-primary-600', 'border-primary-600');
                tabLogin.classList.remove('text-primary-600', 'border-primary-600');
                tabLogin.classList.add('text-gray-500', 'border-transparent');
            }
        }

        function togglePassword(inputId, buttonEl) {
            const input = document.getElementById(inputId);
            const icon = buttonEl.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
    <?php wp_footer(); ?>
</body>
</html>
