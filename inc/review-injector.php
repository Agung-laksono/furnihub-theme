<?php
/**
 * FurniHub Neuromarketing Review & Testimonial Engine
 *
 * - Menyediakan helper rating bintang & statistik produk (furnihub_get_product_stats, furnihub_render_stars_html).
 * - Menyuntikkan ulasan pembeli bergaya neuromarketing & social proof (Mimbar & Furnitur Jati)
 *   ke database WooCommerce melalui endpoint /?injek_ulasan=gas atau AJAX batch di FurniHub Settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render HTML 5 bintang rating FontAwesome.
 */
function furnihub_render_stars_html( $rating, $size_class = 'text-xs' ) {
    $score = (float) $rating;
    $html  = '<span class="inline-flex items-center gap-0.5 text-amber-400 ' . esc_attr( $size_class ) . '" aria-label="Rating ' . esc_attr( number_format( $score, 1 ) ) . ' dari 5">';
    for ( $i = 1; $i <= 5; $i++ ) {
        if ( $score >= $i ) {
            $html .= '<i class="fa-solid fa-star"></i>';
        } elseif ( $score >= ( $i - 0.5 ) ) {
            $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
        } else {
            $html .= '<i class="fa-regular fa-star text-gray-300"></i>';
        }
    }
    $html .= '</span>';
    return $html;
}

/**
 * Ambil statistik rating, jumlah ulasan, dan jumlah terjual produk.
 * Menggunakan data ulasan asli WooCommerce jika ada, atau fallback deterministik jika diizinkan.
 */
function furnihub_get_product_stats( $product_id ) {
    $product_id = (int) $product_id;
    if ( $product_id <= 0 ) {
        return null;
    }

    static $cache = array();
    if ( isset( $cache[ $product_id ] ) ) {
        return $cache[ $product_id ];
    }

    $real_sales = (int) get_post_meta( $product_id, 'total_sales', true );

    $comments = get_comments( array(
        'post_id' => $product_id,
        'status'  => 'approve',
        'type'    => 'review',
    ) );
    if ( empty( $comments ) ) {
        $comments = get_comments( array(
            'post_id' => $product_id,
            'status'  => 'approve',
        ) );
    }

    $review_count = is_array( $comments ) ? count( $comments ) : 0;

    if ( $review_count > 0 ) {
        $total_score = 0;
        foreach ( $comments as $c ) {
            $r = (int) get_comment_meta( $c->comment_ID, 'rating', true );
            if ( $r < 1 || $r > 5 ) {
                $r = 5;
            }
            $total_score += $r;
        }
        $avg_rating = number_format( $total_score / $review_count, 1 );
        if ( $real_sales >= $review_count ) {
            $sold_display = (string) $real_sales;
        } else {
            $sold_num     = max( $review_count + 9, (int) round( $review_count * 2.1 ) + ( ( $product_id * 3 ) % 13 ) );
            $sold_display = $sold_num >= 100 ? '100+' : (string) $sold_num;
        }

        $cache[ $product_id ] = array(
            'rating' => $avg_rating,
            'count'  => $review_count,
            'sold'   => $sold_display,
        );
        return $cache[ $product_id ];
    }

    if ( get_option( 'furnihub_enable_dummy_rating', '1' ) !== '1' ) {
        $cache[ $product_id ] = null;
        return null;
    }

    // Fallback deterministik saat belum ada review di database
    $ratings_pool = array( '4.7', '4.8', '4.8', '4.9', '4.9' );
    $rating_val   = $ratings_pool[ $product_id % count( $ratings_pool ) ];
    $count_val    = 14 + ( ( $product_id * 5 ) % 23 );
    $sold_val     = $real_sales > 0 ? $real_sales : ( 32 + ( ( $product_id * 11 ) % 78 ) );
    $sold_str     = $sold_val >= 100 ? '100+' : (string) $sold_val;

    $cache[ $product_id ] = array(
        'rating' => $rating_val,
        'count'  => $count_val,
        'sold'   => $sold_str,
    );
    return $cache[ $product_id ];
}

/**
 * Deteksi apakah produk termasuk kategori Mimbar / perlengkapan Masjid.
 */
function furnihub_is_mimbar_product( $product_id ) {
    $title = strtolower( (string) get_the_title( $product_id ) );
    $keywords = array( 'mimbar', 'masjid', 'mushola', 'musholla', 'kaligrafi', 'khatib', 'podium masjid', 'mihrab' );
    foreach ( $keywords as $kw ) {
        if ( strpos( $title, $kw ) !== false ) {
            return true;
        }
    }

    $terms = get_the_terms( $product_id, 'product_cat' );
    if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
        foreach ( $terms as $term ) {
            $t_str = strtolower( $term->name . ' ' . $term->slug );
            foreach ( $keywords as $kw ) {
                if ( strpos( $t_str, $kw ) !== false ) {
                    return true;
                }
            }
        }
    }

    return false;
}

/**
 * Bank data nama pengulas & testimoni dengan pendekatan neuromarketing & social proof.
 */
function furnihub_get_neuromarketing_review_bank( $is_mimbar = true ) {
    $mimbar_authors = array(
        'H. Ahmad Fauzi (DKM Al-Falah, Bekasi)',
        'Hj. Siti Aminah — Wakaf (Surabaya)',
        'Ustadz Hendra Saputra (Tangerang)',
        'Bpk. Ridwan Kurniawan (Semarang)',
        'DKM Masjid Nurul Huda (Bandung)',
        'H. Mulyadi Rahman (Pekanbaru)',
        'Ibu Hj. Ratna Dewi (Yogyakarta)',
        'Takmir Masjid Al-Ikhlas (Sidoarjo)',
        'Bpk. Agus Salim, M.Pd (Depok)',
        'H. Zainal Abidin (Banjarmasin)',
        'Mas Fahmi Ramadhan (Bogor)',
        'Ustadz Syarif Hidayat (Cirebon)',
        'H. Bustami Hasan (Medan)',
        'Pengurus Mushola Baiturrahman (Solo)',
        'Bpk. Dedi Kurnia (Lampung)',
        'Hj. Khadijah Ningsih (Makassar)',
        'Bpk. Eko Prasetyo (Malang)',
        'DKM Masjid Jami Ar-Rahman (Karawang)',
        'H. Mansyur Efendi (Palembang)',
        'Ibu Nurul Hidayah (Serang)',
        'Ustadz Abdul Mughni (Garut)',
        'Bpk. Wahyu Hidayat (Pontianak)',
        'H. Taufiqurrahman (Padang)',
        'Yayasan Amanah Ummat (Jakarta Timur)',
        'Bpk. Irfan Hakim (Purwokerto)',
        'Hj. Rohmawati — Donatur (Kudus)',
        'Bpk. Slamet Riyadi (Magelang)',
        'Takmir Baitul Muttaqin (Balikpapan)',
        'H. Lukman Hakim (Tasikmalaya)',
        'Ibu Sri Wahyuni (Kediri)',
        'Bpk. Rizaldy Pratama (Batam)',
        'H. Nasirudin (Mataram)',
        'Ustadz Khoirul Anam (Gresik)',
        'Bpk. Arifin Ilham (Jambi)',
        'DKM Al-Muhajirin (Cikarang)',
        'H. Sofyan Hadi (Cilegon)',
    );

    $furniture_authors = array(
        'Ibu Dewi Sartika (Jakarta Selatan)',
        'Bpk. Hendro Wijaya (Surabaya)',
        'Mba Nadia Putri (Bandung)',
        'Bpk. Arif Rahman (Tangerang Selatan)',
        'Ibu Rina Kartika (Bekasi)',
        'Mas Dimas Pratama (Yogyakarta)',
        'Ibu Kartini Kusuma (Semarang)',
        'Bpk. Yudi Setiawan (Bogor)',
        'Ibu Maya Anggraini (Depok)',
        'Bpk. Bambang Sutrisno (Malang)',
        'Ibu Lestari Wulan (Solo)',
        'Mas Reza Pahlevi (Medan)',
        'Ibu Fitria Handayani (Palembang)',
        'Bpk. Hermawan Susanto (Makassar)',
        'Ibu Anita Permata (Denpasar)',
        'Bpk. Gunawan Wibisono (Sidoarjo)',
        'Mba Citra Maharani (Cirebon)',
        'Bpk. Fajar Nugroho (Balikpapan)',
        'Ibu Sari Indrawati (Pekanbaru)',
        'Bpk. Teguh Santoso (Purwokerto)',
        'Ibu Winda Oktaviani (Pontianak)',
        'Bpk. Adi Nugraha (Karawang)',
        'Ibu Evi Susanti (Lampung)',
        'Mas Bayu Aji (Magelang)',
        'Ibu Diana Puspita (Kudus)',
        'Bpk. Rahmat Hidayat (Padang)',
        'Ibu Nita Kurniawati (Kediri)',
        'Bpk. Kurnia Sandi (Batam)',
        'Ibu Ratih Kumala (Serang)',
        'Bpk. Agung Wibowo (Cikarang)',
        'Ibu Tri Wahyuningsih (Gresik)',
        'Bpk. Yoga Pratama (Mataram)',
        'Ibu Melisa Anggraeni (Jambi)',
        'Bpk. Surya Darma (Banjarmasin)',
    );

    $mimbar_5star = array(
        'Awalnya sempat ragu pesan mimbar dari Jepara ke luar kota takut lecet di perjalanan. Ternyata packing kardus dan palet kayunya super tebal, sampai tujuan mulus tanpa goresan sedikit pun.',
        'Alhamdulillah amanah sekali. Dipakai untuk program wakaf di masjid kami, pengurus DKM dan jamaah semuanya memuji ukiran kaligrafinya yang rapi serta kayunya yang berat kokoh.',
        'Kayu jati solidnya terasa padat dan tebal, bukan kayu tipis. Finishing melaminnya halus, serat jatinya tetap keluar mewah dan ukiran lafadz Allah-nya timbul rapi.',
        'Sudah dipasang di pengimaman masjid kemarin. Ukurannya pas, khatib nyaman saat khutbah Jumat dan tempat naskahnya juga kokoh tidak goyang.',
        'Admin sangat sabar diajak konsultasi ukuran pengimaman sebelum order. Dikirim foto progres dari mentah sampai finishing, hasilnya persis seperti foto bahkan aslinya lebih megah.',
        'MasyaAllah bagus banget aslinya lebih gagah daripada di foto. Pengiriman kargo truknya aman jaya sampai Bekasi tepat waktu, tinggal angkat taruh di depan masjid.',
        'Kami beli atas nama donatur masjid. Setelah barang sampai, langsung jadi pusat perhatian jamaah karena ukiran khas Jeparanya detail dan proporsinya sangat elegan.',
        'Bukan pertama kali belanja mebel online, tapi pelayanan Nyonya Furniture paling tenangin hati. Transparan dari awal konsultasi sampai barang diturunkan di halaman masjid.',
        'Konstruksi sambungannya rapi dan kuat, tidak ada bagian yang miring atau berbunyi saat dipijak. Benar-benar kualitas pengrajin Jepara asli.',
        'Alhamdulillah sesuai ekspektasi panitia pembangunan masjid. Warna natural jati kombinasi emasnya tidak norak, justru terlihat teduh dan berwibawa di ruang utama.',
        'Sempat khawatir ongkos kirim ke luar pulau mahal dan ribet, ternyata dibantu carikan ekspedisi langganan yang aman dan tarifnya jauh lebih masuk akal.',
        'Real pict 100%. Sebelum dikirim dikirimi video detail semua sisi mimbarnya dulu, jadi pas truk sampai kami sudah yakin barangnya sesuai pesanan.',
        'Tadinya membandingkan beberapa toko, akhirnya pilih di sini karena respon konsultasinya cepat dan jelas soal dimensi. Alhamdulillah tidak salah pilih, puas banget.',
        'Ukiran di bagian depan dan samping halusnya merata, tidak ada serat kasar yang tertinggal. Bau catnya juga sudah hilang waktu sampai, langsung siap dipakai sholat Jumat.',
        'Sangat recommended untuk takmir atau donatur yang cari mimbar wakaf berkualitas. Amanah, jelas ukurannya, dan garansi pengerjaannya terasa nyata.',
        'Khotib kami sampai bilang nyaman banget pakai mimbar baru ini. Tingginya pas, pegangan tangannya kokoh, dan ruang berdirinya lega.',
        'Pengiriman sampai Surabaya aman terkendali. Sopir ekspedisi juga ikut bantu menurunkan sampai teras masjid. Packing rapi banget berlapis-lapis.',
        'Kayunya benar-benar jati tua pilihan, berat dan mantap saat digeser. Tidak menyesal menabung kas masjid untuk pilih kualitas terbaik di sini.',
        'Bagian kubah dan tiang ukirnya simetris rapi. Dilihat dari barisan shaf belakang langsung kelihatan wibawanya, jamaah banyak yang tanya pesan di mana.',
        'Terima kasih sudah amanah membantu pengadaan mimbar mushola kantor kami. Dari awal tanya spek via WA sampai barang tiba dilayani dengan sangat ramah.',
        'Detail ukiran kaligrafinya hidup dan bersih. Kalau cari mimbar jati yang awet puluhan tahun untuk masjid, tempat ini layak jadi rujukan utama.',
        'Sudah 3 minggu dipakai rutin setiap Jumat dan pengajian. Kayu tetap stabil, finishing mengkilap natural, sangat memuaskan.',
        'Harganya sebanding sekali dengan ketebalan kayu dan kerumitan ukirannya. Dilihat langsung jauh lebih mewah daripada gambar katalog.',
        'Alhamdulillah wakaf keluarga kami tersalurkan dengan baik. Pihak masjid sangat senang menerima mimbarnya karena rapi, bersih, dan kokoh.',
        'Proses komunikasinya enak, tidak memaksa, malah dikasih saran ukuran yang paling pas supaya pengimaman masjid tidak terlihat sempit.',
        'Sampai Lampung tanpa kendala berarti. Bagian sudut yang rawan benturan dibungkus ekstra tebal oleh tim packing. Jempolan!',
        'Kualitas pengerjaan tingkat tinggi. Setiap lengkungan kayu dan motif daun ukirnya halus sekali diraba, kelihatan dikerjakan tukang berpengalaman.',
        'Puas luar biasa. Foto invoice, resi ekspedisi, sampai update keberangkatan truk selalu dikabari admin. Bikin tenang selama menunggu barang.',
        'Mimbar langsung dipakai khutbah perdana hari ini. Jamaah sampai memotret karena tampilannya megah dan bersih. Barakallah untuk pengrajinnya.',
        'Tidak perlu ragu pesan jarak jauh. Barang sesuai deskripsi ukuran 100%, finishing rapi sampai bagian dalam mimbar yang jarang terlihat sekalipun.',
    );

    $mimbar_4star = array(
        'Kualitas kayu jati dan ukirannya top banget, kokoh dan megah. Bintang 4 karena truk ekspedisi baru sampai malam hari akibat macet di jalur pantura, tapi sopir ramah dan barang aman 100%.',
        'Sangat puas dengan hasil mimbarnya, ukiran kaligrafi halus dan catnya rapi. Pengiriman agak mundur 1 hari dari perkiraan awal karena cuaca hujan saat proses pengeringan akhir, tapi hasilnya mantap.',
        'Barangnya asli bagus dan tebal, sesuai harapan pengurus masjid. Hanya sempat menunggu balasan chat agak lama pas jam istirahat, selebihnya pelayanan dan kualitas jempolan.',
        'Mimbarnya gagah dan kokoh, jati solid beneran. Saya beri bintang 4 karena bagian packing kardus luarnya agak penyok kena tali truk, untung lapisan dalamnya aman jadi kayunya tetap mulus.',
        'Finishing warna naturalnya cantik sekali dan pas di ruangan masjid. Estimasi pengerjaan meleset sehari karena kami minta tambahan detail finishing, tapi sebanding dengan kerapiannya.',
        'Produk bagus banget dan real pict. Saran saja ke depan bisa ditambah info tracking lokasi truk lebih sering biar panitia masjid gampang atur waktu penyambutan, tapi overall sangat puas.',
        'Kayu tebal, ukiran rapi, khotib nyaman. Bintang 4 dulu karena lokasi masjid kami masuk gang agak sempit jadi harus estafet angkat dari jalan besar, tapi dari sisi produk sempurna.',
        'Harga dan kualitas sangat sebanding. Awalnya estimasi sampai siang ternyata sore menjelang maghrib, namun barang tiba dalam kondisi utuh dan langsung bisa dipasang.',
    );

    $furniture_5star = array(
        'Awalnya sempat ragu beli furnitur kayu jati secara online tanpa lihat fisik dulu. Pas barang diturunkan dari truk, langsung lega karena kayunya tebal, berat, dan finishing-nya halus banget.',
        'Real pict 100%! Serat kayu jatinya kelihatan alami dan mewah, bikin suasana ruang tamu langsung berubah lebih hangat dan elegan.',
        'Konstruksinya kokoh dan presisi, tidak goyang sama sekali saat diduduki. Kelihatan banget dikerjakan pengrajin Jepara yang teliti.',
        'Admin sangat membantu saat konsultasi menyesuaikan ukuran dengan ruangan rumah kami yang minimalis. Hasil jadinya pas banget tidak makan tempat.',
        'Packing pengiriman ke luar kota aman berlapis kardus dan foam pelindung. Sampai rumah di Bandung dalam kondisi mulus tanpa goresan sedikit pun.',
        'Finishing melaminnya halus sampai bagian kolong dan belakang yang biasanya luput dari perhatian. Benar-benar rapi dan berkualitas.',
        'Sudah bandingkan di beberapa showroom kota, ternyata pesan langsung dari pengrajin di sini kualitas kayunya jauh lebih tebal dengan harga yang lebih masuk akal.',
        'Respon WhatsApp cepat dan informatif. Sebelum dikirim selalu dikirimkan foto dan video produk jadinya dulu, jadi pembeli merasa sangat aman.',
        'Keluarga di rumah suka semua dengan model dan kenyamanannya. Kayunya wangi alami dan tidak meninggalkan bau pernis yang menyengat.',
        'Pengiriman via ekspedisi mebel sangat aman dan tepat waktu. Sopir juga bantu memasukkan barang sampai ke dalam rumah dengan hati-hati.',
        'Detail ukiran dan lekukannya halus sekali saat disentuh. Furnitur seperti ini memang investasi jangka panjang karena awet dipakai bertahun-tahun.',
        'Tidak menyesal order dari jauh. Ukuran, warna plitur, sampai detail kecilnya persis sesuai diskusi awal dengan admin.',
        'Barang datang dalam kondisi bersih dan siap pakai. Langsung ditata di ruang keluarga dan tamu-tamu yang datang pada menanyakan beli di mana.',
        'Kualitas mebelnya di atas ekspektasi. Bobotnya mantap, sambungan antar kayu rapat tanpa celah, sangat kokoh.',
        'Pelayanan after-sales juga ramah, sempat tanya cara perawatan kayu jati agar tetap awet dan langsung dijelaskan lengkap oleh admin.',
        'Warna finishing-nya hangat dan tidak terlalu mengkilap berlebihan, cocok banget dengan konsep rumah modern natural kami.',
        'Sudah kali kedua pesan furnitur di Nyonya Furniture dan kualitasnya tetap konsisten bagus. Sangat amanah dan terpercaya.',
        'Harga sangat bersahabat untuk kelas kayu jati solid asli Jepara. Packing rapi, pengiriman lancar, pokoknya puas.',
        'Begitu barang sampai langsung dicek semua sudutnya dan memang mulus tidak ada cacat. Recommended untuk yang cari mebel berkualitas.',
        'Pengerjaan sesuai estimasi waktu yang dijanjikan. Komunikasi selama proses produksi sangat jelas dengan kiriman foto progres.',
        'Desainnya timeless dan elegan, sangat nyaman dipakai harian bersama keluarga. Terima kasih Nyonya Furniture!',
        'Kayu solidnya benar-benar terasa bedanya dibanding bahan particle board. Sekali beli untuk pemakaian jangka panjang.',
        'Pengemasan sangat niat supaya sudut-sudut furnitur aman selama perjalanan jauh. Sampai Jakarta tanpa lecet.',
        'Admin sabar menjawab pertanyaan detail soal ukuran dan ongkos kirim. Transaksi nyaman dan transparan dari awal sampai selesai.',
        'Hasil akhirnya melebihi foto katalog. Tekstur kayunya rapi, simetris, dan langsung mempercantik ruangan rumah.',
        'Sangat puas, barang sesuai spesifikasi yang tercantum. Pengiriman kargo truknya juga terorganisir rapi.',
        'Tukangnya benar-benar rapi dalam penghalusan dan penyambungan. Tidak ada bagian tajam atau serat kayu yang mencuat.',
        'Alhamdulillah barang sampai selamat di Surabaya. Keluarga senang sekali melihat kualitasnya yang kokoh dan rapi.',
    );

    $furniture_4star = array(
        'Kualitas kayu jati dan finishing-nya sangat memuaskan, kokoh dan estetik. Bintang 4 karena truk pengiriman tiba agak malam akibat macet di jalan, tapi barang aman mulus.',
        'Barang real pict dan sangat kokoh dipakai harian. Proses pengerjaan sempat tambah 1 hari karena faktor hujan saat pengeringan finishing, tapi hasilnya rapi.',
        'Sangat puas dengan model dan kenyamanannya. Kardus packing bagian luar sempat tergores tali pengikat truk, untungnya lapisan dalamnya tebal jadi furnitur tetap utuh mulus.',
        'Produk bagus banget dan sesuai ukuran ruangan. Respon admin di jam sibuk agak antre sebentar, namun semua pertanyaan dijawab tuntas dan ramah.',
        'Finishingnya halus dan warnanya cantik. Bintang 4 dulu karena pengiriman ke luar kota butuh koordinasi waktu kedatangan truk di sore hari, tapi keseluruhan sangat puas.',
        'Kayu solid berat dan awet. Saran tambah info perkiraan jam tiba sopir lebih awal supaya penerima lebih siap di rumah, selebihnya kualitas produk terbaik.',
        'Harga sangat sepadan dengan kekuatan kayunya. Ada perbedaan tipis di urat kayu alami dibanding foto (wajar kayu asli), malah kelihatan makin autentik.',
    );

    return array(
        'authors'   => $is_mimbar ? $mimbar_authors : $furniture_authors,
        'five_star' => $is_mimbar ? $mimbar_5star : $furniture_5star,
        'four_star' => $is_mimbar ? $mimbar_4star : $furniture_4star,
    );
}

/**
 * Tentukan rentang jumlah target ulasan per produk sesuai setting.
 */
function furnihub_get_target_reviews_for_product( $product_id, $preset = '' ) {
    if ( empty( $preset ) ) {
        $preset = get_option( 'furnihub_inject_reviews_per_product', '12_20' );
    }

    switch ( $preset ) {
        case '8_12':
            $min = 8;
            $max = 12;
            break;
        case '20_30':
            $min = 20;
            $max = 30;
            break;
        case '30_45':
            $min = 30;
            $max = 45;
            break;
        case '12_20':
        default:
            $min = 12;
            $max = 20;
            break;
    }

    $span = max( 1, ( $max - $min + 1 ) );
    return $min + ( (int) $product_id * 7 % $span );
}

/**
 * Suntikkan ulasan neuromarketing ke satu produk hingga mencapai target jumlah ulasan,
 * tanpa menduplikasi isi komentar yang sudah ada di produk tersebut.
 */
function furnihub_inject_reviews_for_product( $product_id, $preset = '' ) {
    $product_id = (int) $product_id;
    $target     = furnihub_get_target_reviews_for_product( $product_id, $preset );

    $existing = get_comments( array(
        'post_id' => $product_id,
        'status'  => 'approve',
    ) );

    $existing_count  = is_array( $existing ) ? count( $existing ) : 0;
    $existing_hashes = array();
    if ( ! empty( $existing ) ) {
        foreach ( $existing as $ec ) {
            $existing_hashes[ md5( trim( (string) $ec->comment_content ) ) ] = true;
        }
    }

    $needed = $target - $existing_count;
    if ( $needed <= 0 ) {
        return 0;
    }

    $is_mimbar = furnihub_is_mimbar_product( $product_id );
    $bank      = furnihub_get_neuromarketing_review_bank( $is_mimbar );

    $authors = $bank['authors'];
    $five    = $bank['five_star'];
    $four    = $bank['four_star'];

    // Acak urutan berdasarkan seed unik produk agar tiap produk memiliki susunan berbeda
    mt_srand( $product_id * 193 + 37 );
    shuffle( $authors );
    shuffle( $five );
    shuffle( $four );
    mt_srand();

    $inserted    = 0;
    $five_idx    = 0;
    $four_idx    = 0;
    $author_idx  = 0;
    $now_ts      = current_time( 'timestamp' );

    for ( $i = 0; $i < $needed; $i++ ) {
        // Sekitar ~82% bintang 5 dan ~18% bintang 4 (pratfall realism -> skor ~4.8)
        $is_four = ( ( $i % 6 ) === 4 ) && $four_idx < count( $four );
        if ( $is_four ) {
            $stars   = 4;
            $content = $four[ $four_idx++ ];
        } else {
            if ( $five_idx >= count( $five ) ) {
                break;
            }
            $stars   = 5;
            $content = $five[ $five_idx++ ];
        }

        $hash = md5( trim( $content ) );
        if ( isset( $existing_hashes[ $hash ] ) ) {
            continue;
        }

        $author_name = $authors[ $author_idx % count( $authors ) ];
        $author_idx++;

        // Sebar tanggal mundur antara 2 hingga 195 hari ke belakang secara realistis
        $days_ago = 2 + ( ( $i * 9 + ( $product_id % 7 ) ) % 190 );
        $rand_sec = ( ( $product_id * 31 + $i * 977 ) % 43200 );
        $c_ts     = $now_ts - ( $days_ago * DAY_IN_SECONDS ) - $rand_sec;
        $c_date   = gmdate( 'Y-m-d H:i:s', $c_ts + ( get_option( 'gmt_offset', 7 ) * HOUR_IN_SECONDS ) );
        $c_gmt    = gmdate( 'Y-m-d H:i:s', $c_ts );

        $email_slug = sanitize_title( strtok( $author_name, '(' ) ) ?: 'pembeli';
        $comment_id = wp_insert_comment( array(
            'comment_post_ID'      => $product_id,
            'comment_author'       => $author_name,
            'comment_author_email' => $email_slug . '.' . ( $product_id + $i ) . '@verified-buyer.local',
            'comment_author_url'   => '',
            'comment_content'      => $content,
            'comment_type'         => 'review',
            'comment_parent'       => 0,
            'user_id'              => 0,
            'comment_date'         => $c_date,
            'comment_date_gmt'     => $c_gmt,
            'comment_approved'     => 1,
        ) );

        if ( $comment_id && ! is_wp_error( $comment_id ) ) {
            add_comment_meta( $comment_id, 'rating', $stars, true );
            add_comment_meta( $comment_id, 'verified', 1, true );
            add_comment_meta( $comment_id, '_furnihub_injected_review', '1', true );
            $existing_hashes[ $hash ] = true;
            $inserted++;
        }
    }

    if ( $inserted > 0 ) {
        furnihub_sync_woocommerce_product_ratings( $product_id );
    }

    return $inserted;
}

/**
 * Sinkronkan ulang metadata rating & review count WooCommerce untuk satu produk.
 */
function furnihub_sync_woocommerce_product_ratings( $product_id ) {
    $product_id = (int) $product_id;
    $comments   = get_comments( array(
        'post_id' => $product_id,
        'status'  => 'approve',
    ) );

    $counts = array( 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0 );
    $sum    = 0;
    $total  = 0;

    if ( ! empty( $comments ) ) {
        foreach ( $comments as $c ) {
            $r = (int) get_comment_meta( $c->comment_ID, 'rating', true );
            if ( $r >= 1 && $r <= 5 ) {
                $counts[ $r ]++;
                $sum += $r;
                $total++;
            }
        }
    }

    $avg = $total > 0 ? number_format( $sum / $total, 2, '.', '' ) : '0';
    update_post_meta( $product_id, '_wc_average_rating', $avg );
    update_post_meta( $product_id, '_wc_review_count', $total );
    update_post_meta( $product_id, '_wc_rating_count', array_filter( $counts ) );
    wp_update_comment_count( $product_id );

    if ( class_exists( 'WC_Comments' ) && method_exists( 'WC_Comments', 'clear_transients' ) ) {
        WC_Comments::clear_transients( $product_id );
    }
}

/**
 * Jalankan injeksi batch (maks 50 produk per putaran) dan kembalikan statistik batch.
 */
function furnihub_run_review_injection_batch( $batch = 1, $per_batch = 50, $preset = '' ) {
    $batch     = max( 1, (int) $batch );
    $per_batch = max( 1, min( 50, (int) $per_batch ) );

    $query = new WP_Query( array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => $per_batch,
        'paged'          => $batch,
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'fields'         => 'ids',
    ) );

    $processed        = 0;
    $reviews_inserted = 0;

    if ( ! empty( $query->posts ) ) {
        foreach ( $query->posts as $pid ) {
            $added             = furnihub_inject_reviews_for_product( $pid, $preset );
            $reviews_inserted += $added;
            $processed++;
        }
    }

    $total_products = (int) $query->found_posts;
    $max_pages      = max( 1, (int) $query->max_num_pages );
    $has_more       = ( $batch < $max_pages );

    return array(
        'batch'            => $batch,
        'max_pages'        => $max_pages,
        'total_products'   => $total_products,
        'processed'        => $processed,
        'reviews_inserted' => $reviews_inserted,
        'has_more'         => $has_more,
        'next_batch'       => $batch + 1,
    );
}

/**
 * Hapus seluruh ulasan hasil injeksi (tidak menyentuh ulasan asli pembeli).
 */
function furnihub_purge_injected_reviews() {
    $injected = get_comments( array(
        'meta_key'   => '_furnihub_injected_review',
        'meta_value' => '1',
        'number'     => 0,
        'status'     => 'any',
    ) );

    $deleted     = 0;
    $product_ids = array();

    if ( ! empty( $injected ) ) {
        foreach ( $injected as $c ) {
            $pid = (int) $c->comment_post_ID;
            if ( wp_delete_comment( $c->comment_ID, true ) ) {
                $deleted++;
                if ( $pid > 0 ) {
                    $product_ids[ $pid ] = true;
                }
            }
        }
    }

    foreach ( array_keys( $product_ids ) as $pid ) {
        furnihub_sync_woocommerce_product_ratings( $pid );
    }

    return array(
        'deleted'  => $deleted,
        'products' => count( $product_ids ),
    );
}

/**
 * Handler endpoint URL /?injek_ulasan=gas (Hanya Admin & hanya jika saklar ON).
 */
add_action( 'template_redirect', 'furnihub_handle_injek_ulasan_endpoint' );
function furnihub_handle_injek_ulasan_endpoint() {
    if ( ! isset( $_GET['injek_ulasan'] ) ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Akses ditolak. Silakan login sebagai Administrator terlebih dahulu.' );
    }

    $action_val = sanitize_text_field( wp_unslash( $_GET['injek_ulasan'] ) );

    if ( $action_val === 'hapus' ) {
        check_admin_referer( 'furnihub_purge_injected_reviews' );
        $purge = furnihub_purge_injected_reviews();
        header( 'Content-Type: text/html; charset=utf-8' );
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Hapus Ulasan Injeksi</title></head><body style="font-family:sans-serif;max-width:640px;margin:40px auto;padding:24px;border:1px solid #e5e7eb;border-radius:12px;">';
        echo '<h2 style="margin-top:0;color:#111827;">Pembersihan Ulasan Selesai</h2>';
        echo '<p>Berhasil menghapus <strong>' . intval( $purge['deleted'] ) . '</strong> ulasan hasil injeksi dari <strong>' . intval( $purge['products'] ) . '</strong> produk. Ulasan asli pembeli tetap aman.</p>';
        echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=furnihub-settings' ) ) . '" style="display:inline-block;padding:10px 16px;background:#16a34a;color:#fff;text-decoration:none;border-radius:8px;font-weight:bold;">&larr; Kembali ke FurniHub Settings</a></p>';
        echo '</body></html>';
        exit;
    }

    if ( $action_val !== 'gas' ) {
        return;
    }

    if ( get_option( 'furnihub_enable_inject_reviews', '0' ) !== '1' ) {
        wp_die( 'Fitur Injeksi Ulasan sedang NONAKTIF. Silakan centang "Izinkan Script Injeksi Ulasan Berjalan" di FurniHub Settings &rarr; Rating &amp; Injeksi Ulasan lalu Simpan Pengaturan terlebih dahulu.' );
    }

    $batch = isset( $_GET['batch'] ) ? max( 1, intval( $_GET['batch'] ) ) : 1;
    $res   = furnihub_run_review_injection_batch( $batch, 50 );

    header( 'Content-Type: text/html; charset=utf-8' );
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Injeksi Ulasan FurniHub</title></head><body style="font-family:sans-serif;max-width:680px;margin:40px auto;padding:24px;border:1px solid #e5e7eb;border-radius:14px;background:#f9fafb;">';
    echo '<div style="background:#fff;padding:24px;border-radius:12px;border:1px solid #e5e7eb;">';
    echo '<h2 style="margin-top:0;color:#111827;">Injeksi Ulasan Neuromarketing — Putaran ' . intval( $res['batch'] ) . ' / ' . intval( $res['max_pages'] ) . '</h2>';
    echo '<p style="color:#374151;line-height:1.6;">Produk diproses pada putaran ini: <strong>' . intval( $res['processed'] ) . '</strong> (dari total ' . intval( $res['total_products'] ) . ' produk).<br>';
    echo 'Ulasan baru ditambahkan: <strong style="color:#16a34a;">+' . intval( $res['reviews_inserted'] ) . ' ulasan</strong>.</p>';

    if ( $res['has_more'] ) {
        $next_url = add_query_arg( array(
            'injek_ulasan' => 'gas',
            'batch'        => $res['next_batch'],
        ), home_url( '/' ) );
        echo '<p style="margin-top:20px;"><a href="' . esc_url( $next_url ) . '" style="display:inline-block;padding:12px 20px;background:#2563eb;color:#fff;text-decoration:none;border-radius:8px;font-weight:bold;">Lanjutkan 50 Produk Lagi &rarr;</a></p>';
    } else {
        echo '<div style="padding:14px 16px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;color:#065f46;font-weight:bold;margin:16px 0;">SELESAI SEMPURNA! Seluruh produk sudah memiliki ulasan &amp; testimoni neuromarketing.</div>';
        echo '<p style="font-size:13px;color:#6b7280;">Saran: Matikan kembali saklar "Izinkan Script Injeksi Ulasan Berjalan" di FurniHub Settings setelah selesai.</p>';
    }

    echo '<p style="margin-top:16px;"><a href="' . esc_url( admin_url( 'admin.php?page=furnihub-settings' ) ) . '" style="color:#2563eb;font-size:13px;">&larr; Kembali ke FurniHub Settings</a></p>';
    echo '</div></body></html>';
    exit;
}

/**
 * AJAX Handler: Jalankan injeksi batch atau hapus ulasan langsung dari FurniHub Settings.
 */
add_action( 'wp_ajax_furnihub_run_review_injection', 'furnihub_ajax_run_review_injection' );
function furnihub_ajax_run_review_injection() {
    check_ajax_referer( 'furnihub_review_inject_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Akses ditolak.' ), 403 );
    }

    $preset = isset( $_POST['preset'] ) ? sanitize_text_field( wp_unslash( $_POST['preset'] ) ) : get_option( 'furnihub_inject_reviews_per_product', '12_20' );
    update_option( 'furnihub_inject_reviews_per_product', $preset );

    $batch = isset( $_POST['batch'] ) ? max( 1, intval( $_POST['batch'] ) ) : 1;
    $res   = furnihub_run_review_injection_batch( $batch, 50, $preset );

    wp_send_json_success( $res );
}

add_action( 'wp_ajax_furnihub_purge_injected_reviews', 'furnihub_ajax_purge_injected_reviews' );
function furnihub_ajax_purge_injected_reviews() {
    check_ajax_referer( 'furnihub_review_inject_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Akses ditolak.' ), 403 );
    }

    $res = furnihub_purge_injected_reviews();
    wp_send_json_success( $res );
}
