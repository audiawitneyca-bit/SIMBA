<?php
session_start();
if (isset($_SESSION['id_user'])) {
    $role = $_SESSION['role'] ?? 'pendaftar';
    if ($role === 'admin') {
        header("Location: dashboard_admin.php");
    } elseif ($role === 'provider') {
        header("Location: dashboard_provider.php");
    } else {
        header("Location: dashboard_pendaftar.php");
    }
    exit;
}

$initial_role = (isset($_GET['role']) && strtolower($_GET['role']) === 'provider') ? 'provider' : 'pendaftar';
$css_style_v  = @filemtime('../assets/css/style.css') ?: time();
$css_auth_v   = @filemtime('../assets/css/auth.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — SIMBA Beasiswa</title>
    <link rel="icon" type="image/png" href="../assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= $css_style_v ?>">
    <link rel="stylesheet" href="../assets/css/auth.css?v=<?= $css_auth_v ?>">
</head>
<body class="auth-body">

    <div class="auth-container">
        <!-- Panel Visual Kiri -->
        <div class="auth-visual">
            <div class="auth-blob-1"></div>
            <div class="auth-blob-2"></div>

            <a href="../index.php" class="auth-brand">
                <div class="brand-icon"><img src="../assets/img/logo.png" alt="Logo SIMBA"></div>
                <span>SIMBA</span>
            </a>

            <div class="auth-visual-content">
                <span class="pill-tag-dark" id="visualTag">
                    <?= $initial_role === 'provider' ? 'MITRA PENYEDIA BEASISWA RESMI' : 'LANGKAH AWAL MERAIH MIMPI' ?>
                </span>
                <h2 id="visualTitle">
                    <?= $initial_role === 'provider'
                        ? 'Kelola &amp; Seleksi Penerima Beasiswa Secara Mandiri.'
                        : 'Satu Akun untuk Semua Peluang Beasiswa.' ?>
                </h2>
                <p id="visualDesc">
                    <?= $initial_role === 'provider'
                        ? 'Daftarkan instansi resmimu, lengkapi legalitas anti-SCAM, susun tahapan seleksi custom, dan review langsung mahasiswa pendaftar di dashboard provider.'
                        : 'Buat akunmu dalam hitungan detik. Eksplorasi program terverifikasi Admin SIMBA, lihat rangkaian tahapannya, dan unggah berkasmu dengan mudah.' ?>
                </p>

                <ul class="auth-steps-preview" id="visualSteps">
                    <?php if ($initial_role === 'provider'): ?>
                        <li><span>1</span> Daftar akun instansi &amp; lengkapi legalitas anti-SCAM</li>
                        <li><span>2</span> Buat program + custom tahapan &amp; kirim untuk review Admin SIMBA</li>
                        <li><span>3</span> Terima &amp; seleksi pelamar langsung dari Dashboard Provider</li>
                    <?php else: ?>
                        <li><span>1</span> Registrasi akun mahasiswa singkat</li>
                        <li><span>2</span> Lengkapi profil akademik &amp; pilih program terverifikasi</li>
                        <li><span>3</span> Unggah berkas &amp; pantau tahapan seleksi dari provider</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <!-- Panel Form Kanan -->
        <div class="auth-form-side">
            <div class="auth-form-box">
                <a href="../index.php" class="back-home"><i class="ri-arrow-left-line"></i> Kembali ke Beranda</a>

                <div class="auth-header">
                    <h1>Buat Akun Baru</h1>
                    <p>Pilih peran akunmu terlebih dahulu untuk mulai bergabung di ekosistem SIMBA.</p>
                </div>

                <!-- Pilihan Peran Aktor (Mahasiswa vs Provider Beasiswa) -->
                <div class="role-switcher" role="tablist" aria-label="Pilih Jenis Akun">
                    <button type="button"
                            class="role-tab <?= $initial_role === 'pendaftar' ? 'active' : '' ?>"
                            data-role="pendaftar"
                            role="tab"
                            aria-selected="<?= $initial_role === 'pendaftar' ? 'true' : 'false' ?>">
                        <i class="ri-graduation-cap-fill"></i>
                        <div>
                            <strong>Mahasiswa</strong>
                            <small>Pencari Beasiswa</small>
                        </div>
                    </button>
                    <button type="button"
                            class="role-tab <?= $initial_role === 'provider' ? 'active' : '' ?>"
                            data-role="provider"
                            role="tab"
                            aria-selected="<?= $initial_role === 'provider' ? 'true' : 'false' ?>">
                        <i class="ri-building-2-fill"></i>
                        <div>
                            <strong>Provider Beasiswa</strong>
                            <small>Instansi / Penyelenggara</small>
                        </div>
                    </button>
                </div>

                <!-- Notifikasi Error dari Backend -->
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-error">
                        <i class="ri-error-warning-fill"></i>
                        <span><?= htmlspecialchars($_GET['error']) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Tombol Google SSO (Hanya untuk Mahasiswa) -->
                <div id="googleSsoWrap" class="<?= $initial_role === 'provider' ? 'is-hidden' : '' ?>">
                    <a href="../auth/google_login.php" class="btn-google">
                        <img src="https://www.svgrepo.com/show/475656/google-color.svg" alt="Google">
                        <span>Daftar dengan Google</span>
                    </a>

                    <div class="auth-divider">
                        <span>atau daftar dengan email</span>
                    </div>
                </div>

                <!-- Form terhubung ke ../auth/proses_register.php -->
                <form action="../auth/proses_register.php" method="POST" class="auth-form" id="registerForm">
                    <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($initial_role) ?>">

                    <!-- Field Khusus Provider Instansi -->
                    <div id="providerFields" class="<?= $initial_role === 'provider' ? '' : 'is-hidden' ?>">
                        <div class="auth-info-note">
                            <i class="ri-shield-check-fill"></i>
                            <span><strong>Anti-SCAM SIMBA:</strong> Setelah login, provider wajib melengkapi profil resmi &amp; dokumen legalitas instansi sebelum dapat mengajukan program beasiswa.</span>
                        </div>

                        <div class="form-group">
                            <label for="nama_instansi">Nama Resmi Instansi / Yayasan / Perusahaan *</label>
                            <div class="input-wrapper">
                                <i class="ri-building-4-line input-icon"></i>
                                <input type="text" id="nama_instansi" name="nama_instansi"
                                       placeholder="Contoh: Yayasan Pendidikan Nusantara"
                                       <?= $initial_role === 'provider' ? 'required' : '' ?>>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="jenis_instansi">Jenis Instansi *</label>
                            <div class="input-wrapper">
                                <i class="ri-government-line input-icon"></i>
                                <select id="jenis_instansi" name="jenis_instansi" <?= $initial_role === 'provider' ? 'required' : '' ?>>
                                    <option value="">-- Pilih Jenis Instansi --</option>
                                    <option value="Yayasan Pendidikan">Yayasan Pendidikan</option>
                                    <option value="Perusahaan / CSR">Perusahaan / CSR</option>
                                    <option value="Pemerintah / Kementerian">Pemerintah / Kementerian</option>
                                    <option value="Perguruan Tinggi">Perguruan Tinggi</option>
                                    <option value="Lembaga Sosial / NGO">Lembaga Sosial / NGO</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nama_lengkap" id="labelNama">
                            <?= $initial_role === 'provider' ? 'Nama Penanggung Jawab (PIC) *' : 'Nama Lengkap *' ?>
                        </label>
                        <div class="input-wrapper">
                            <i class="ri-user-3-line input-icon"></i>
                            <input type="text" id="nama_lengkap" name="nama_lengkap"
                                   placeholder="<?= $initial_role === 'provider' ? 'Contoh: Budi Santoso (Head of CSR)' : 'Contoh: Martin J. Edwards' ?>" required>
                        </div>
                    </div>

                    <!-- Field Khusus Mahasiswa -->
                    <div class="form-group <?= $initial_role === 'provider' ? 'is-hidden' : '' ?>" id="nimFieldGroup">
                        <label for="nim">NIM (Nomor Induk Mahasiswa)</label>
                        <div class="input-wrapper">
                            <i class="ri-id-card-line input-icon"></i>
                            <input type="text" id="nim" name="nim" placeholder="Contoh: 24.N1.0001 (opsional)">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email" id="labelEmail">
                            <?= $initial_role === 'provider' ? 'Email Resmi Instansi *' : 'Alamat Email Aktif *' ?>
                        </label>
                        <div class="input-wrapper">
                            <i class="ri-mail-line input-icon"></i>
                            <input type="email" id="email" name="email"
                                   placeholder="<?= $initial_role === 'provider' ? 'beasiswa@instansi.or.id' : 'nmartined@email.com' ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Buat Kata Sandi *</label>
                        <div class="input-wrapper">
                            <i class="ri-lock-2-line input-icon"></i>
                            <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" minlength="6" required>
                            <button type="button" class="toggle-pass" data-target="password" aria-label="Lihat sandi">
                                <i class="ri-eye-off-line"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-orange w-100 btn-lg" id="submitRegBtn">
                        <span id="submitRegText">
                            <?= $initial_role === 'provider' ? 'Daftar Akun Provider' : 'Daftar Akun Mahasiswa' ?>
                        </span>
                        <i class="ri-user-add-line"></i>
                    </button>
                </form>

                <p class="auth-switch">
                    Sudah punya akun SIMBA? <a href="login.php">Masuk di Sini</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('.toggle-pass').forEach(btn => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.target);
                const icon = btn.querySelector('i');
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.className = 'ri-eye-line';
                } else {
                    input.type = 'password';
                    icon.className = 'ri-eye-off-line';
                }
            });
        });

        // Switcher peran Mahasiswa vs Provider Beasiswa
        const roleTabs       = document.querySelectorAll('.role-tab');
        const roleInput      = document.getElementById('roleInput');
        const providerFields = document.getElementById('providerFields');
        const nimFieldGroup  = document.getElementById('nimFieldGroup');
        const googleSsoWrap  = document.getElementById('googleSsoWrap');
        const namaInstansiEl = document.getElementById('nama_instansi');
        const jenisInstansi  = document.getElementById('jenis_instansi');
        const labelNama      = document.getElementById('labelNama');
        const inputNama      = document.getElementById('nama_lengkap');
        const labelEmail     = document.getElementById('labelEmail');
        const inputEmail     = document.getElementById('email');
        const submitRegText  = document.getElementById('submitRegText');
        const visualTag      = document.getElementById('visualTag');
        const visualTitle    = document.getElementById('visualTitle');
        const visualDesc     = document.getElementById('visualDesc');
        const visualSteps    = document.getElementById('visualSteps');

        function applyRoleMode(role) {
            const isProvider = (role === 'provider');
            roleInput.value = isProvider ? 'provider' : 'pendaftar';

            roleTabs.forEach(tab => {
                const active = tab.dataset.role === roleInput.value;
                tab.classList.toggle('active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            providerFields.classList.toggle('is-hidden', !isProvider);
            nimFieldGroup.classList.toggle('is-hidden', isProvider);
            googleSsoWrap.classList.toggle('is-hidden', isProvider);

            namaInstansiEl.required = isProvider;
            jenisInstansi.required  = isProvider;

            if (isProvider) {
                labelNama.textContent  = 'Nama Penanggung Jawab (PIC) *';
                inputNama.placeholder  = 'Contoh: Budi Santoso (Head of CSR)';
                labelEmail.textContent = 'Email Resmi Instansi *';
                inputEmail.placeholder = 'beasiswa@instansi.or.id';
                submitRegText.textContent = 'Daftar Akun Provider';
                visualTag.textContent   = 'MITRA PENYEDIA BEASISWA RESMI';
                visualTitle.textContent = 'Kelola & Seleksi Penerima Beasiswa Secara Mandiri.';
                visualDesc.textContent  = 'Daftarkan instansi resmimu, lengkapi legalitas anti-SCAM, susun tahapan seleksi custom, dan review langsung mahasiswa pendaftar di dashboard provider.';
                visualSteps.innerHTML   =
                    '<li><span>1</span> Daftar akun instansi &amp; lengkapi legalitas anti-SCAM</li>' +
                    '<li><span>2</span> Buat program + custom tahapan &amp; kirim untuk review Admin SIMBA</li>' +
                    '<li><span>3</span> Terima &amp; seleksi pelamar langsung dari Dashboard Provider</li>';
            } else {
                labelNama.textContent  = 'Nama Lengkap *';
                inputNama.placeholder  = 'Contoh: Martin J. Edwards';
                labelEmail.textContent = 'Alamat Email Aktif *';
                inputEmail.placeholder = 'nmartined@email.com';
                submitRegText.textContent = 'Daftar Akun Mahasiswa';
                visualTag.textContent   = 'LANGKAH AWAL MERAIH MIMPI';
                visualTitle.textContent = 'Satu Akun untuk Semua Peluang Beasiswa.';
                visualDesc.textContent  = 'Buat akunmu dalam hitungan detik. Eksplorasi program terverifikasi Admin SIMBA, lihat rangkaian tahapannya, dan unggah berkasmu dengan mudah.';
                visualSteps.innerHTML   =
                    '<li><span>1</span> Registrasi akun mahasiswa singkat</li>' +
                    '<li><span>2</span> Lengkapi profil akademik &amp; pilih program terverifikasi</li>' +
                    '<li><span>3</span> Unggah berkas &amp; pantau tahapan seleksi dari provider</li>';
            }
        }

        roleTabs.forEach(tab => {
            tab.addEventListener('click', () => applyRoleMode(tab.dataset.role));
        });
    </script>
</body>
</html>