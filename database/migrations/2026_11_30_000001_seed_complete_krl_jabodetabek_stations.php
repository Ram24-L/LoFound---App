<?php

use App\Models\Stasiun;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stasiun')) {
            return;
        }

        // Fix historical Cilebut code (CTA -> CLT) if Citayam (CTA) is not yet present
        $cilebut = Stasiun::where('nama', 'Cilebut')->first();
        if ($cilebut && $cilebut->kode === 'CTA' && ! Stasiun::where('kode', 'CLT')->exists()) {
            $cilebut->update(['kode' => 'CLT']);
        }

        $hasOriginCols = Schema::hasColumn('stasiun', 'kode_pos');

        $stations = [
            // Lin Bogor
            ['kode' => 'BOO',  'nama' => 'Bogor',                 'lin' => 'Lin Bogor',         'kode_pos' => '16124', 'telepon_posko' => '081210000101', 'alamat_posko' => 'Posko CS Stasiun Bogor, Jl. Nyi Raja Permas, Cibogor, Bogor Tengah, Kota Bogor'],
            ['kode' => 'CLT',  'nama' => 'Cilebut',               'lin' => 'Lin Bogor',         'kode_pos' => '16710', 'telepon_posko' => '081210000102', 'alamat_posko' => 'Posko CS Stasiun Cilebut, Cilebut Timur, Sukaraja, Kabupaten Bogor'],
            ['kode' => 'DP',   'nama' => 'Depok',                 'lin' => 'Lin Bogor',         'kode_pos' => '16431', 'telepon_posko' => '081210000103', 'alamat_posko' => 'Posko CS Stasiun Depok, Jl. Stasiun Depok Lama, Pancoran Mas, Kota Depok'],
            ['kode' => 'UI',   'nama' => 'Universitas Indonesia', 'lin' => 'Lin Bogor',         'kode_pos' => '16424', 'telepon_posko' => '081210000104', 'alamat_posko' => 'Posko CS Stasiun Universitas Indonesia, Pondok Cina, Beji, Kota Depok'],
            ['kode' => 'MRI',  'nama' => 'Manggarai',             'lin' => 'Lin Bogor',         'kode_pos' => '12850', 'telepon_posko' => '081210000105', 'alamat_posko' => 'Posko CS Stasiun Manggarai, Jl. Dr. Saharjo No.1, Tebet, Jakarta Selatan'],
            ['kode' => 'JAKK', 'nama' => 'Jakarta Kota',          'lin' => 'Lin Bogor',         'kode_pos' => '11110', 'telepon_posko' => '081210000106', 'alamat_posko' => 'Posko CS Stasiun Jakarta Kota, Jl. Stasiun Kota No.1, Pinangsia, Tamansari, Jakarta Barat'],
            ['kode' => 'JAY',  'nama' => 'Jayakarta',             'lin' => 'Lin Bogor',         'kode_pos' => '10730', 'telepon_posko' => '081210000113', 'alamat_posko' => 'Posko CS Stasiun Jayakarta, Mangga Dua Selatan, Sawah Besar, Jakarta Pusat'],
            ['kode' => 'MGB',  'nama' => 'Mangga Besar',          'lin' => 'Lin Bogor',         'kode_pos' => '10740', 'telepon_posko' => '081210000114', 'alamat_posko' => 'Posko CS Stasiun Mangga Besar, Karang Anyar, Sawah Besar, Jakarta Pusat'],
            ['kode' => 'SW',   'nama' => 'Sawah Besar',           'lin' => 'Lin Bogor',         'kode_pos' => '10740', 'telepon_posko' => '081210000115', 'alamat_posko' => 'Posko CS Stasiun Sawah Besar, Karang Anyar, Sawah Besar, Jakarta Pusat'],
            ['kode' => 'JUA',  'nama' => 'Juanda',                'lin' => 'Lin Bogor',         'kode_pos' => '10120', 'telepon_posko' => '081210000116', 'alamat_posko' => 'Posko CS Stasiun Juanda, Pasar Baru, Sawah Besar, Jakarta Pusat'],
            ['kode' => 'GDD',  'nama' => 'Gondangdia',            'lin' => 'Lin Bogor',         'kode_pos' => '10340', 'telepon_posko' => '081210000117', 'alamat_posko' => 'Posko CS Stasiun Gondangdia, Kebon Sirih, Menteng, Jakarta Pusat'],
            ['kode' => 'CKI',  'nama' => 'Cikini',                'lin' => 'Lin Bogor',         'kode_pos' => '10330', 'telepon_posko' => '081210000118', 'alamat_posko' => 'Posko CS Stasiun Cikini, Pegangsaan, Menteng, Jakarta Pusat'],
            ['kode' => 'TEB',  'nama' => 'Tebet',                 'lin' => 'Lin Bogor',         'kode_pos' => '12810', 'telepon_posko' => '081210000119', 'alamat_posko' => 'Posko CS Stasiun Tebet, Tebet Timur, Tebet, Jakarta Selatan'],
            ['kode' => 'CW',   'nama' => 'Cawang',                'lin' => 'Lin Bogor',         'kode_pos' => '12830', 'telepon_posko' => '081210000120', 'alamat_posko' => 'Posko CS Stasiun Cawang, Cikoko, Pancoran, Jakarta Selatan'],
            ['kode' => 'DRN',  'nama' => 'Duren Kalibata',        'lin' => 'Lin Bogor',         'kode_pos' => '12740', 'telepon_posko' => '081210000121', 'alamat_posko' => 'Posko CS Stasiun Duren Kalibata, Kalibata, Pancoran, Jakarta Selatan'],
            ['kode' => 'PSMB', 'nama' => 'Pasar Minggu Baru',     'lin' => 'Lin Bogor',         'kode_pos' => '12510', 'telepon_posko' => '081210000122', 'alamat_posko' => 'Posko CS Stasiun Pasar Minggu Baru, Pejaten Timur, Pasar Minggu, Jakarta Selatan'],
            ['kode' => 'PSM',  'nama' => 'Pasar Minggu',          'lin' => 'Lin Bogor',         'kode_pos' => '12520', 'telepon_posko' => '081210000123', 'alamat_posko' => 'Posko CS Stasiun Pasar Minggu, Pasar Minggu, Jakarta Selatan'],
            ['kode' => 'TNT',  'nama' => 'Tanjung Barat',         'lin' => 'Lin Bogor',         'kode_pos' => '12530', 'telepon_posko' => '081210000124', 'alamat_posko' => 'Posko CS Stasiun Tanjung Barat, Tanjung Barat, Jagakarsa, Jakarta Selatan'],
            ['kode' => 'LNA',  'nama' => 'Lenteng Agung',         'lin' => 'Lin Bogor',         'kode_pos' => '12610', 'telepon_posko' => '081210000125', 'alamat_posko' => 'Posko CS Stasiun Lenteng Agung, Lenteng Agung, Jagakarsa, Jakarta Selatan'],
            ['kode' => 'UP',   'nama' => 'Universitas Pancasila', 'lin' => 'Lin Bogor',         'kode_pos' => '12630', 'telepon_posko' => '081210000126', 'alamat_posko' => 'Posko CS Stasiun Universitas Pancasila, Srengseng Sawah, Jagakarsa, Jakarta Selatan'],
            ['kode' => 'POC',  'nama' => 'Pondok Cina',           'lin' => 'Lin Bogor',         'kode_pos' => '16424', 'telepon_posko' => '081210000127', 'alamat_posko' => 'Posko CS Stasiun Pondok Cina, Pondok Cina, Beji, Kota Depok'],
            ['kode' => 'DPB',  'nama' => 'Depok Baru',            'lin' => 'Lin Bogor',         'kode_pos' => '16431', 'telepon_posko' => '081210000128', 'alamat_posko' => 'Posko CS Stasiun Depok Baru, Depok, Pancoran Mas, Kota Depok'],
            ['kode' => 'CTA',  'nama' => 'Citayam',               'lin' => 'Lin Bogor',         'kode_pos' => '16438', 'telepon_posko' => '081210000129', 'alamat_posko' => 'Posko CS Stasiun Citayam, Pabuaran, Bojonggede, Kabupaten Bogor'],
            ['kode' => 'PDRG', 'nama' => 'Pondok Rajeg',          'lin' => 'Lin Bogor',         'kode_pos' => '16914', 'telepon_posko' => '081210000130', 'alamat_posko' => 'Posko CS Stasiun Pondok Rajeg, Pondok Rajeg, Cibinong, Kabupaten Bogor'],
            ['kode' => 'CBN',  'nama' => 'Cibinong',              'lin' => 'Lin Bogor',         'kode_pos' => '16911', 'telepon_posko' => '081210000131', 'alamat_posko' => 'Posko CS Stasiun Cibinong, Pabuaran, Cibinong, Kabupaten Bogor'],
            ['kode' => 'NMO',  'nama' => 'Nambo',                 'lin' => 'Lin Bogor',         'kode_pos' => '16710', 'telepon_posko' => '081210000132', 'alamat_posko' => 'Posko CS Stasiun Nambo, Bantar Jati, Klapanunggal, Kabupaten Bogor'],
            ['kode' => 'BJD',  'nama' => 'Bojonggede',            'lin' => 'Lin Bogor',         'kode_pos' => '16922', 'telepon_posko' => '081210000133', 'alamat_posko' => 'Posko CS Stasiun Bojonggede, Bojonggede, Kabupaten Bogor'],

            // Lin Cikarang
            ['kode' => 'SUD',  'nama' => 'Sudirman',              'lin' => 'Lin Cikarang',      'kode_pos' => '10220', 'telepon_posko' => '081210000108', 'alamat_posko' => 'Posko CS Stasiun Sudirman, Jl. Kendal No.1, Dukuh Atas, Menteng, Jakarta Pusat'],
            ['kode' => 'BKS',  'nama' => 'Bekasi',                'lin' => 'Lin Cikarang',      'kode_pos' => '17121', 'telepon_posko' => '081210000109', 'alamat_posko' => 'Posko CS Stasiun Bekasi, Jl. Ir. H. Juanda, Marga Mulya, Bekasi Utara, Kota Bekasi'],
            ['kode' => 'CKR',  'nama' => 'Cikarang',              'lin' => 'Lin Cikarang',      'kode_pos' => '17530', 'telepon_posko' => '081210000134', 'alamat_posko' => 'Posko CS Stasiun Cikarang, Karangasih, Cikarang Utara, Kabupaten Bekasi'],
            ['kode' => 'TLM',  'nama' => 'Metland Telagamurni',   'lin' => 'Lin Cikarang',      'kode_pos' => '17520', 'telepon_posko' => '081210000135', 'alamat_posko' => 'Posko CS Stasiun Metland Telagamurni, Telagamurni, Cikarang Barat, Kabupaten Bekasi'],
            ['kode' => 'CBT',  'nama' => 'Cibitung',              'lin' => 'Lin Cikarang',      'kode_pos' => '17520', 'telepon_posko' => '081210000136', 'alamat_posko' => 'Posko CS Stasiun Cibitung, Wanasari, Cibitung, Kabupaten Bekasi'],
            ['kode' => 'TB',   'nama' => 'Tambun',                'lin' => 'Lin Cikarang',      'kode_pos' => '17510', 'telepon_posko' => '081210000137', 'alamat_posko' => 'Posko CS Stasiun Tambun, Mekarsari, Tambun Selatan, Kabupaten Bekasi'],
            ['kode' => 'BKST', 'nama' => 'Bekasi Timur',          'lin' => 'Lin Cikarang',      'kode_pos' => '17111', 'telepon_posko' => '081210000138', 'alamat_posko' => 'Posko CS Stasiun Bekasi Timur, Duren Jaya, Bekasi Timur, Kota Bekasi'],
            ['kode' => 'KRI',  'nama' => 'Kranji',                'lin' => 'Lin Cikarang',      'kode_pos' => '17135', 'telepon_posko' => '081210000139', 'alamat_posko' => 'Posko CS Stasiun Kranji, Kranji, Bekasi Barat, Kota Bekasi'],
            ['kode' => 'CUK',  'nama' => 'Cakung',                'lin' => 'Lin Cikarang',      'kode_pos' => '13950', 'telepon_posko' => '081210000140', 'alamat_posko' => 'Posko CS Stasiun Cakung, Pulogebang, Cakung, Jakarta Timur'],
            ['kode' => 'KLDB', 'nama' => 'Klender Baru',          'lin' => 'Lin Cikarang',      'kode_pos' => '13950', 'telepon_posko' => '081210000141', 'alamat_posko' => 'Posko CS Stasiun Klender Baru, Penggilingan, Cakung, Jakarta Timur'],
            ['kode' => 'BUA',  'nama' => 'Buaran',                'lin' => 'Lin Cikarang',      'kode_pos' => '13440', 'telepon_posko' => '081210000142', 'alamat_posko' => 'Posko CS Stasiun Buaran, Jatinegara, Cakung, Jakarta Timur'],
            ['kode' => 'KLD',  'nama' => 'Klender',               'lin' => 'Lin Cikarang',      'kode_pos' => '13470', 'telepon_posko' => '081210000143', 'alamat_posko' => 'Posko CS Stasiun Klender, Jatinegara Kaum, Pulo Gadung, Jakarta Timur'],
            ['kode' => 'JNG',  'nama' => 'Jatinegara',            'lin' => 'Lin Cikarang',      'kode_pos' => '13250', 'telepon_posko' => '081210000144', 'alamat_posko' => 'Posko CS Stasiun Jatinegara, Pisangan Baru, Matraman, Jakarta Timur'],
            ['kode' => 'MTR',  'nama' => 'Matraman',              'lin' => 'Lin Cikarang',      'kode_pos' => '13150', 'telepon_posko' => '081210000145', 'alamat_posko' => 'Posko CS Stasiun Matraman, Kebon Manggis, Matraman, Jakarta Timur'],
            ['kode' => 'BNI',  'nama' => 'BNI City',              'lin' => 'Lin Cikarang',      'kode_pos' => '10230', 'telepon_posko' => '081210000146', 'alamat_posko' => 'Posko CS Stasiun BNI City, Kebon Melati, Tanah Abang, Jakarta Pusat'],
            ['kode' => 'KRT',  'nama' => 'Karet',                 'lin' => 'Lin Cikarang',      'kode_pos' => '10220', 'telepon_posko' => '081210000147', 'alamat_posko' => 'Posko CS Stasiun Karet, Karet Tengsin, Tanah Abang, Jakarta Pusat'],
            ['kode' => 'AK',   'nama' => 'Angke',                 'lin' => 'Lin Cikarang',      'kode_pos' => '11250', 'telepon_posko' => '081210000148', 'alamat_posko' => 'Posko CS Stasiun Angke, Jembatan Lima, Tambora, Jakarta Barat'],
            ['kode' => 'KPB',  'nama' => 'Kampung Bandan',        'lin' => 'Lin Cikarang',      'kode_pos' => '14430', 'telepon_posko' => '081210000149', 'alamat_posko' => 'Posko CS Stasiun Kampung Bandan, Ancol, Pademangan, Jakarta Utara'],
            ['kode' => 'RJW',  'nama' => 'Rajawali',              'lin' => 'Lin Cikarang',      'kode_pos' => '10720', 'telepon_posko' => '081210000150', 'alamat_posko' => 'Posko CS Stasiun Rajawali, Gunung Sahari Utara, Sawah Besar, Jakarta Pusat'],
            ['kode' => 'KMO',  'nama' => 'Kemayoran',             'lin' => 'Lin Cikarang',      'kode_pos' => '10620', 'telepon_posko' => '081210000151', 'alamat_posko' => 'Posko CS Stasiun Kemayoran, Gunung Sahari Selatan, Kemayoran, Jakarta Pusat'],
            ['kode' => 'PSE',  'nama' => 'Pasar Senen',           'lin' => 'Lin Cikarang',      'kode_pos' => '10410', 'telepon_posko' => '081210000152', 'alamat_posko' => 'Posko CS Stasiun Pasar Senen, Senen, Jakarta Pusat'],
            ['kode' => 'GST',  'nama' => 'Gang Sentiong',         'lin' => 'Lin Cikarang',      'kode_pos' => '10450', 'telepon_posko' => '081210000153', 'alamat_posko' => 'Posko CS Stasiun Gang Sentiong, Kramat, Senen, Jakarta Pusat'],
            ['kode' => 'KMT',  'nama' => 'Kramat',                'lin' => 'Lin Cikarang',      'kode_pos' => '10450', 'telepon_posko' => '081210000154', 'alamat_posko' => 'Posko CS Stasiun Kramat, Paseban, Senen, Jakarta Pusat'],
            ['kode' => 'POK',  'nama' => 'Pondok Jati',           'lin' => 'Lin Cikarang',      'kode_pos' => '13140', 'telepon_posko' => '081210000155', 'alamat_posko' => 'Posko CS Stasiun Pondok Jati, Palmeriam, Matraman, Jakarta Timur'],

            // Lin Rangkasbitung
            ['kode' => 'THB',  'nama' => 'Tanah Abang',           'lin' => 'Lin Rangkasbitung', 'kode_pos' => '10250', 'telepon_posko' => '081210000107', 'alamat_posko' => 'Posko CS Stasiun Tanah Abang, Jl. Jatibaru Raya, Cideng, Gambir, Jakarta Pusat'],
            ['kode' => 'SRP',  'nama' => 'Serpong',               'lin' => 'Lin Rangkasbitung', 'kode_pos' => '15310', 'telepon_posko' => '081210000112', 'alamat_posko' => 'Posko CS Stasiun Serpong, Jl. Stasiun Serpong, Rawa Buntu, Tangerang Selatan'],
            ['kode' => 'PLM',  'nama' => 'Palmerah',              'lin' => 'Lin Rangkasbitung', 'kode_pos' => '10270', 'telepon_posko' => '081210000156', 'alamat_posko' => 'Posko CS Stasiun Palmerah, Gelora, Tanah Abang, Jakarta Pusat'],
            ['kode' => 'KBY',  'nama' => 'Kebayoran',             'lin' => 'Lin Rangkasbitung', 'kode_pos' => '12240', 'telepon_posko' => '081210000157', 'alamat_posko' => 'Posko CS Stasiun Kebayoran, Kebayoran Lama Utara, Jakarta Selatan'],
            ['kode' => 'PDJ',  'nama' => 'Pondok Ranji',          'lin' => 'Lin Rangkasbitung', 'kode_pos' => '15412', 'telepon_posko' => '081210000158', 'alamat_posko' => 'Posko CS Stasiun Pondok Ranji, Rengas, Ciputat Timur, Tangerang Selatan'],
            ['kode' => 'JRU',  'nama' => 'Jurangmangu',           'lin' => 'Lin Rangkasbitung', 'kode_pos' => '15413', 'telepon_posko' => '081210000159', 'alamat_posko' => 'Posko CS Stasiun Jurangmangu, Sawah Lama, Ciputat, Tangerang Selatan'],
            ['kode' => 'SDM',  'nama' => 'Sudimara',              'lin' => 'Lin Rangkasbitung', 'kode_pos' => '15414', 'telepon_posko' => '081210000160', 'alamat_posko' => 'Posko CS Stasiun Sudimara, Jombang, Ciputat, Tangerang Selatan'],
            ['kode' => 'RU',   'nama' => 'Rawabuntu',             'lin' => 'Lin Rangkasbitung', 'kode_pos' => '15318', 'telepon_posko' => '081210000161', 'alamat_posko' => 'Posko CS Stasiun Rawabuntu, Rawa Buntu, Serpong, Tangerang Selatan'],
            ['kode' => 'CSK',  'nama' => 'Cisauk',                'lin' => 'Lin Rangkasbitung', 'kode_pos' => '15341', 'telepon_posko' => '081210000162', 'alamat_posko' => 'Posko CS Stasiun Cisauk, Cibogo, Cisauk, Kabupaten Tangerang'],
            ['kode' => 'CCY',  'nama' => 'Cicayur',               'lin' => 'Lin Rangkasbitung', 'kode_pos' => '15341', 'telepon_posko' => '081210000163', 'alamat_posko' => 'Posko CS Stasiun Cicayur, Cisauk, Kabupaten Tangerang'],
            ['kode' => 'PRP',  'nama' => 'Parungpanjang',         'lin' => 'Lin Rangkasbitung', 'kode_pos' => '16360', 'telepon_posko' => '081210000164', 'alamat_posko' => 'Posko CS Stasiun Parungpanjang, Parungpanjang, Kabupaten Bogor'],
            ['kode' => 'CJT',  'nama' => 'Cilejit',               'lin' => 'Lin Rangkasbitung', 'kode_pos' => '16370', 'telepon_posko' => '081210000165', 'alamat_posko' => 'Posko CS Stasiun Cilejit, Batok, Tenjo, Kabupaten Bogor'],
            ['kode' => 'DAR',  'nama' => 'Daru',                  'lin' => 'Lin Rangkasbitung', 'kode_pos' => '15720', 'telepon_posko' => '081210000166', 'alamat_posko' => 'Posko CS Stasiun Daru, Daru, Jambe, Kabupaten Tangerang'],
            ['kode' => 'TJ',   'nama' => 'Tenjo',                 'lin' => 'Lin Rangkasbitung', 'kode_pos' => '16370', 'telepon_posko' => '081210000167', 'alamat_posko' => 'Posko CS Stasiun Tenjo, Tenjo, Kabupaten Bogor'],
            ['kode' => 'TGS',  'nama' => 'Tigaraksa',             'lin' => 'Lin Rangkasbitung', 'kode_pos' => '16370', 'telepon_posko' => '081210000168', 'alamat_posko' => 'Posko CS Stasiun Tigaraksa, Cikasungka, Solear, Kabupaten Tangerang'],
            ['kode' => 'CKY',  'nama' => 'Cikoya',                'lin' => 'Lin Rangkasbitung', 'kode_pos' => '15730', 'telepon_posko' => '081210000169', 'alamat_posko' => 'Posko CS Stasiun Cikoya, Cikuya, Solear, Kabupaten Tangerang'],
            ['kode' => 'MJ',   'nama' => 'Maja',                  'lin' => 'Lin Rangkasbitung', 'kode_pos' => '42381', 'telepon_posko' => '081210000170', 'alamat_posko' => 'Posko CS Stasiun Maja, Maja, Kabupaten Lebak'],
            ['kode' => 'CTR',  'nama' => 'Citeras',               'lin' => 'Lin Rangkasbitung', 'kode_pos' => '42312', 'telepon_posko' => '081210000171', 'alamat_posko' => 'Posko CS Stasiun Citeras, Citeras, Rangkasbitung, Kabupaten Lebak'],
            ['kode' => 'RK',   'nama' => 'Rangkasbitung',         'lin' => 'Lin Rangkasbitung', 'kode_pos' => '42314', 'telepon_posko' => '081210000172', 'alamat_posko' => 'Posko CS Stasiun Rangkasbitung, Muara Ciujung Timur, Rangkasbitung, Kabupaten Lebak'],

            // Lin Tangerang
            ['kode' => 'TNG',  'nama' => 'Tangerang',             'lin' => 'Lin Tangerang',     'kode_pos' => '15111', 'telepon_posko' => '081210000110', 'alamat_posko' => 'Posko CS Stasiun Tangerang, Jl. Kisamaun, Sukarasa, Tangerang, Kota Tangerang'],
            ['kode' => 'DU',   'nama' => 'Duri',                  'lin' => 'Lin Tangerang',     'kode_pos' => '11270', 'telepon_posko' => '081210000111', 'alamat_posko' => 'Posko CS Stasiun Duri, Jl. Duri Utara, Tambora, Jakarta Barat'],
            ['kode' => 'GG',   'nama' => 'Grogol',                'lin' => 'Lin Tangerang',     'kode_pos' => '11450', 'telepon_posko' => '081210000173', 'alamat_posko' => 'Posko CS Stasiun Grogol, Grogol, Grogol Petamburan, Jakarta Barat'],
            ['kode' => 'PSG',  'nama' => 'Pesing',                'lin' => 'Lin Tangerang',     'kode_pos' => '11460', 'telepon_posko' => '081210000174', 'alamat_posko' => 'Posko CS Stasiun Pesing, Wijaya Kusuma, Grogol Petamburan, Jakarta Barat'],
            ['kode' => 'TKO',  'nama' => 'Taman Kota',            'lin' => 'Lin Tangerang',     'kode_pos' => '11520', 'telepon_posko' => '081210000175', 'alamat_posko' => 'Posko CS Stasiun Taman Kota, Kembangan Utara, Kembangan, Jakarta Barat'],
            ['kode' => 'BOI',  'nama' => 'Bojong Indah',          'lin' => 'Lin Tangerang',     'kode_pos' => '11740', 'telepon_posko' => '081210000176', 'alamat_posko' => 'Posko CS Stasiun Bojong Indah, Rawa Buaya, Cengkareng, Jakarta Barat'],
            ['kode' => 'RW',   'nama' => 'Rawa Buaya',            'lin' => 'Lin Tangerang',     'kode_pos' => '11740', 'telepon_posko' => '081210000177', 'alamat_posko' => 'Posko CS Stasiun Rawa Buaya, Rawa Buaya, Cengkareng, Jakarta Barat'],
            ['kode' => 'KDS',  'nama' => 'Kalideres',             'lin' => 'Lin Tangerang',     'kode_pos' => '11840', 'telepon_posko' => '081210000178', 'alamat_posko' => 'Posko CS Stasiun Kalideres, Semanan, Kalideres, Jakarta Barat'],
            ['kode' => 'PI',   'nama' => 'Poris',                 'lin' => 'Lin Tangerang',     'kode_pos' => '15141', 'telepon_posko' => '081210000179', 'alamat_posko' => 'Posko CS Stasiun Poris, Poris Gaga, Batuceper, Kota Tangerang'],
            ['kode' => 'BPR',  'nama' => 'Batu Ceper',            'lin' => 'Lin Tangerang',     'kode_pos' => '15122', 'telepon_posko' => '081210000180', 'alamat_posko' => 'Posko CS Stasiun Batu Ceper, Poris Plawad Utara, Cipondoh, Kota Tangerang'],
            ['kode' => 'THI',  'nama' => 'Tanah Tinggi',          'lin' => 'Lin Tangerang',     'kode_pos' => '15119', 'telepon_posko' => '081210000181', 'alamat_posko' => 'Posko CS Stasiun Tanah Tinggi, Tanah Tinggi, Tangerang, Kota Tangerang'],

            // Lin Tanjung Priok
            ['kode' => 'AC',   'nama' => 'Ancol',                 'lin' => 'Lin Tanjung Priok', 'kode_pos' => '14430', 'telepon_posko' => '081210000182', 'alamat_posko' => 'Posko CS Stasiun Ancol, Ancol, Pademangan, Jakarta Utara'],
            ['kode' => 'TPK',  'nama' => 'Tanjung Priok',         'lin' => 'Lin Tanjung Priok', 'kode_pos' => '14310', 'telepon_posko' => '081210000183', 'alamat_posko' => 'Posko CS Stasiun Tanjung Priok, Tanjung Priok, Jakarta Utara'],
        ];

        foreach ($stations as $s) {
            if (Stasiun::where('kode', $s['kode'])->orWhere('nama', $s['nama'])->exists()) {
                continue;
            }
            $attrs = [
                'kode' => $s['kode'],
                'nama' => $s['nama'],
                'lin'  => $s['lin'],
            ];
            if ($hasOriginCols) {
                $attrs['kode_pos'] = $s['kode_pos'];
                $attrs['telepon_posko'] = $s['telepon_posko'];
                $attrs['alamat_posko'] = $s['alamat_posko'];
            }
            Stasiun::create($attrs);
        }
    }

    public function down(): void
    {
        // Non-destructive: do not delete stations on rollback
    }
};
