<?php
declare(strict_types=1);

// Lokasi file: admin/tampilan/index.php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$pageTitle           = 'Slider & Mitra Kampus — ' . APP_NAME;
$adminPageHeading    = 'Slider Beranda & Mitra Kerjasama';
$adminPageSubheading = 'Atur banner promosi utama di halaman depan dan logo mitra Universitas Borobudur';

$flash    = get_flash();
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid.';
    } else {
        try {
            if ($action === 'add_slider') {
                $judul      = trim((string) ($_POST['judul'] ?? ''));
                $deskripsi  = trim((string) ($_POST['deskripsi'] ?? ''));
                $gambar     = trim((string) ($_POST['gambar'] ?? ''));
                $tombolTeks = trim((string) ($_POST['tombol_teks'] ?? ''));
                $tombolLink = trim((string) ($_POST['tombol_link'] ?? ''));
                $urutan     = isset($_POST['urutan']) ? (int) $_POST['urutan'] : 1;

                if ($judul === '' or $gambar === '') {
                    $errorMsg = 'Judul slider dan URL gambar wajib diisi.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO pmb_sliders (judul, deskripsi, gambar, tombol_teks, tombol_link, urutan, aktif)
                        VALUES (:judul, :desk, :gbr, :tteks, :tlink, :urutan, 1)
                    ");
                    $stmt->execute([
                        ':judul'  => $judul,
                        ':desk'   => $deskripsi !== '' ? $deskripsi : null,
                        ':gbr'    => $gambar,
                        ':tteks'  => $tombolTeks !== '' ? $tombolTeks : 'Daftar Sekarang',
                        ':tlink'  => $tombolLink !== '' ? $tombolLink : 'register.php',
                        ':urutan' => $urutan,
                    ]);
                    set_flash('success', 'Slide banner baru berhasil ditambahkan.');
                    header('Location: ' . url('admin/tampilan/index.php'));
                    exit;
                }
            } elseif ($action === 'toggle_slider') {
                $sid = isset($_POST['slider_id']) ? (int) $_POST['slider_id'] : 0;
                if ($sid > 0) {
                    $stmt = $pdo->prepare("UPDATE pmb_sliders SET aktif = IF(aktif = 1, 0, 1) WHERE id = :id");
                    $stmt->execute([':id' => $sid]);
                    set_flash('success', 'Status tampilan slider diperbarui.');
                    header('Location: ' . url('admin/tampilan/index.php'));
                    exit;
                }
            } elseif ($action === 'delete_slider') {
                $sid = isset($_POST['slider_id']) ? (int) $_POST['slider_id'] : 0;
                if ($sid > 0) {
                    $stmt = $pdo->prepare("DELETE FROM pmb_sliders WHERE id = :id");
                    $stmt->execute([':id' => $sid]);
                    set_flash('success', 'Slide berhasil dihapus.');
                    header('Location: ' . url('admin/tampilan/index.php'));
                    exit;
                }
            } elseif ($action === 'add_mitra') {
                $nama    = trim((string) ($_POST['nama'] ?? ''));
                $domain  = trim((string) ($_POST['domain'] ?? ''));
                $logoUrl = trim((string) ($_POST['logo_url'] ?? ''));
                $tautan  = trim((string) ($_POST['tautan'] ?? ''));
                $urutan  = isset($_POST['urutan']) ? (int) $_POST['urutan'] : 1;

                if ($nama === '') {
                    $errorMsg = 'Nama institusi mitra wajib diisi.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO pmb_mitra (nama, domain, logo_url, tautan, urutan, aktif)
                        VALUES (:nama, :domain, :logo, :tautan, :urutan, 1)
                    ");
                    $stmt->execute([
                        ':nama'   => $nama,
                        ':domain' => $domain !== '' ? $domain : null,
                        ':logo'   => $logoUrl !== '' ? $logoUrl : null,
                        ':tautan' => $tautan !== '' ? $tautan : null,
                        ':urutan' => $urutan,
                    ]);
                    set_flash('success', 'Mitra kerjasama baru berhasil ditambahkan.');
                    header('Location: ' . url('admin/tampilan/index.php'));
                    exit;
                }
            } elseif ($action === 'toggle_mitra') {
                $mid = isset($_POST['mitra_id']) ? (int) $_POST['mitra_id'] : 0;
                if ($mid > 0) {
                    $stmt = $pdo->prepare("UPDATE pmb_mitra SET aktif = IF(aktif = 1, 0, 1) WHERE id = :id");
                    $stmt->execute([':id' => $mid]);
                    set_flash('success', 'Status tampil mitra diperbarui.');
                    header('Location: ' . url('admin/tampilan/index.php'));
                    exit;
                }
            } elseif ($action === 'delete_mitra') {
                $mid = isset($_POST['mitra_id']) ? (int) $_POST['mitra_id'] : 0;
                if ($mid > 0) {
                    $stmt = $pdo->prepare("DELETE FROM pmb_mitra WHERE id = :id");
                    $stmt->execute([':id' => $mid]);
                    set_flash('success', 'Data mitra berhasil dihapus.');
                    header('Location: ' . url('admin/tampilan/index.php'));
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('[PMB-UNBOR admin/tampilan/index.php] ' . $e->getMessage());
            $errorMsg = 'Terjadi kesalahan saat menyimpan data tampilan.';
        }
    }
}

$sliders = [];
$mitras  = [];

try {
    $sliders = $pdo->query("SELECT * FROM pmb_sliders ORDER BY urutan ASC, id ASC")->fetchAll();
    $mitras  = $pdo->query("SELECT * FROM pmb_mitra ORDER BY urutan ASC, id ASC")->fetchAll();
} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/tampilan/index.php fetch] ' . $e->getMessage());
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
require_once dirname(__DIR__, 2) . '/includes/sidebar.php';
?>

<?php if ($flash): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm text-[#16A34A]">
        <i class="fa-solid fa-circle-check mr-1.5"></i> <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<?php if ($errorMsg !== ''): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-xs sm:text-sm text-[#DC2626]">
        <i class="fa-solid fa-circle-exclamation mr-1.5"></i> <?= e($errorMsg) ?>
    </div>
<?php endif; ?>

<!-- Bagian 1: Hero Slider -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 lg:sticky lg:top-24 bg-white rounded-2xl p-6 border border-[#E2E8F0]">
        <h2 class="text-base font-bold text-[#1E3A8A] mb-4">Tambah Slide Hero</h2>
        <form method="POST" action="" class="space-y-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_slider">

            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Judul Utama Slide *</label>
                <input type="text" name="judul" required placeholder="Penerimaan Mahasiswa Baru 2026/2027"
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Deskripsi Singkat</label>
                <textarea name="deskripsi" rows="2" class="w-full px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">URL / Path Gambar Latar *</label>
                <input type="text" name="gambar" required placeholder="https://... atau assets/images/slider1.jpg"
                       class="w-full px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Teks Tombol</label>
                    <input type="text" name="tombol_teks" value="Daftar Sekarang"
                           class="w-full px-3 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Urutan</label>
                    <input type="number" name="urutan" value="1" min="1"
                           class="w-full px-3 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Link Tujuan Tombol</label>
                <input type="text" name="tombol_link" value="register.php"
                       class="w-full px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                Simpan Slider
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-bold text-[#1E3A8A]">Daftar Slider Beranda (<?= count($sliders) ?>)</h2>
        </div>
        <div class="divide-y divide-[#E2E8F0]">
            <?php foreach ($sliders as $sl): ?>
                <div class="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <img src="<?= e(asset_or_url($sl['gambar'])) ?>" alt="Slide"
                             class="w-16 h-11 rounded-lg object-cover bg-slate-100 border border-[#E2E8F0] shrink-0">
                        <div>
                            <span class="text-[11px] font-bold text-[#2563EB]">Urutan #<?= (int) $sl['urutan'] ?></span>
                            <h3 class="text-sm font-bold text-[#1E293B]"><?= e($sl['judul']) ?></h3>
                            <p class="text-xs text-[#64748B] line-clamp-1"><?= e($sl['deskripsi'] ?: '-') ?></p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_slider">
                            <input type="hidden" name="slider_id" value="<?= (int) $sl['id'] ?>">
                            <button type="submit" class="px-3 py-1 rounded-full text-xs font-semibold cursor-pointer <?= (int) $sl['aktif'] === 1 ? 'bg-emerald-100 text-[#16A34A]' : 'bg-slate-100 text-[#64748B]' ?>">
                                <?= (int) $sl['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </button>
                        </form>
                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_slider">
                            <input type="hidden" name="slider_id" value="<?= (int) $sl['id'] ?>">
                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-red-50 text-[#DC2626] hover:bg-[#DC2626] hover:text-white cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Bagian 2: Mitra Kerjasama -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 lg:sticky lg:top-24 bg-white rounded-2xl p-6 border border-[#E2E8F0]">
        <h2 class="text-base font-bold text-[#1E3A8A] mb-4">Tambah Mitra Kerjasama</h2>
        <form method="POST" action="" class="space-y-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_mitra">

            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Nama Institusi / Mitra *</label>
                <input type="text" name="nama" required placeholder="Contoh: Universitas Malaya"
                       class="w-full px-3.5 py-2 rounded-xl text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">Domain / Kategori</label>
                <input type="text" name="domain" placeholder="um.edu.my"
                       class="w-full px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#1E293B] mb-1">URL Logo Mitra</label>
                <input type="text" name="logo_url" placeholder="https://..."
                       class="w-full px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>
            <div class="grid grid-cols-3 gap-2.5">
                <div class="col-span-2">
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Tautan Website</label>
                    <input type="text" name="tautan" placeholder="https://..."
                           class="w-full px-3 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1E293B] mb-1">Urutan</label>
                    <input type="number" name="urutan" value="1" min="1"
                           class="w-full px-3 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                Simpan Mitra
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-bold text-[#1E3A8A]">Daftar Mitra Kerjasama (<?= count($mitras) ?>)</h2>
        </div>
        <div class="divide-y divide-[#E2E8F0]">
            <?php foreach ($mitras as $m): ?>
                <div class="p-4 sm:px-6 flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-bold text-[#1E293B]"><?= e($m['nama']) ?></h3>
                        <p class="text-xs text-[#64748B]"><?= e($m['tautan'] ?: ($m['domain'] ?: '-')) ?></p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_mitra">
                            <input type="hidden" name="mitra_id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" class="px-3 py-1 rounded-full text-xs font-semibold cursor-pointer <?= (int) $m['aktif'] === 1 ? 'bg-emerald-100 text-[#16A34A]' : 'bg-slate-100 text-[#64748B]' ?>">
                                <?= (int) $m['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </button>
                        </form>
                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_mitra">
                            <input type="hidden" name="mitra_id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-red-50 text-[#DC2626] hover:bg-[#DC2626] hover:text-white cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer_admin.php'; ?>