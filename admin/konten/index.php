<?php
declare(strict_types=1);

// Lokasi file: admin/konten/index.php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$pageTitle           = 'Konten & Informasi PMB — ' . APP_NAME;
$adminPageHeading    = 'Manajemen Konten & Informasi PMB';
$adminPageSubheading = 'Kelola berita kampus, profil institusi, pengumuman resmi, dan panduan pendaftaran';

$flash    = get_flash();
$errorMsg = '';

/**
 * Helper pembuat slug URL bersih
 */
function make_content_slug(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
    $slug = trim((string) $slug, '-');
    return $slug !== '' ? $slug : 'konten-' . time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf_token'] ?? '';
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($token)) {
        $errorMsg = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        try {
            if ($action === 'save_content') {
                $editId      = isset($_POST['content_id']) ? (int) $_POST['content_id'] : 0;
                $contentType = (string) ($_POST['content_type'] ?? 'news');
                $title       = trim((string) ($_POST['title'] ?? ''));
                $category    = trim((string) ($_POST['category'] ?? ''));
                $excerpt     = trim((string) ($_POST['excerpt'] ?? ''));
                $body        = trim((string) ($_POST['body'] ?? ''));
                $featuredImg = trim((string) ($_POST['featured_image'] ?? ''));
                $audience    = (string) ($_POST['audience'] ?? 'public');
                $status      = (string) ($_POST['status'] ?? 'published');
                $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;

                $allowedTypes     = ['news', 'profile', 'announcement', 'guide'];
                $allowedAudiences = ['public', 'student', 'both'];
                $allowedStatuses  = ['draft', 'published', 'archived'];

                if (!in_array($contentType, $allowedTypes, true)) {
                    $contentType = 'news';
                }
                if (!in_array($audience, $allowedAudiences, true)) {
                    $audience = 'public';
                }
                if (!in_array($status, $allowedStatuses, true)) {
                    $status = 'published';
                }

                if ($title === '' or $body === '') {
                    $errorMsg = 'Judul dan isi konten wajib diisi.';
                } else {
                    if ($editId > 0) {
                        $stmtUpd = $pdo->prepare("
                            UPDATE pmb_contents
                            SET content_type = :ctype,
                                title = :title,
                                category = :cat,
                                excerpt = :excerpt,
                                body = :body,
                                featured_image = :fimg,
                                audience = :aud,
                                status = :status,
                                is_featured = :feat,
                                published_at = IF(:status_check = 'published' AND published_at IS NULL, NOW(), published_at),
                                updated_at = NOW()
                            WHERE id = :id
                        ");
                        $stmtUpd->execute([
                            ':ctype'        => $contentType,
                            ':title'        => $title,
                            ':cat'          => $category !== '' ? $category : null,
                            ':excerpt'      => $excerpt !== '' ? $excerpt : null,
                            ':body'         => $body,
                            ':fimg'         => $featuredImg !== '' ? $featuredImg : null,
                            ':aud'          => $audience,
                            ':status'       => $status,
                            ':feat'         => $isFeatured,
                            ':status_check' => $status,
                            ':id'           => $editId,
                        ]);
                        set_flash('success', 'Konten informasi PMB berhasil diperbarui.');
                    } else {
                        $baseSlug = make_content_slug($title);
                        $slug     = $baseSlug . '-' . substr((string) time(), -4);

                        $stmtIns = $pdo->prepare("
                            INSERT INTO pmb_contents
                                (content_type, title, slug, excerpt, body, featured_image, category, audience, status, is_featured, published_at, created_by, created_at)
                            VALUES
                                (:ctype, :title, :slug, :excerpt, :body, :fimg, :cat, :aud, :status, :feat, :pub_at, :uid, NOW())
                        ");
                        $stmtIns->execute([
                            ':ctype'   => $contentType,
                            ':title'   => $title,
                            ':slug'    => $slug,
                            ':excerpt' => $excerpt !== '' ? $excerpt : null,
                            ':body'    => $body,
                            ':fimg'    => $featuredImg !== '' ? $featuredImg : null,
                            ':cat'     => $category !== '' ? $category : null,
                            ':aud'     => $audience,
                            ':status'  => $status,
                            ':feat'    => $isFeatured,
                            ':pub_at'  => $status === 'published' ? date('Y-m-d H:i:s') : null,
                            ':uid'     => (int) $_SESSION['user_id'],
                        ]);
                        set_flash('success', 'Konten baru berhasil dipublikasikan.');
                    }
                    header('Location: ' . url('admin/konten/index.php'));
                    exit;
                }
            } elseif ($action === 'delete_content') {
                $delId = isset($_POST['content_id']) ? (int) $_POST['content_id'] : 0;
                if ($delId > 0) {
                    $stmtDel = $pdo->prepare("DELETE FROM pmb_contents WHERE id = :id");
                    $stmtDel->execute([':id' => $delId]);
                    set_flash('success', 'Konten berhasil dihapus.');
                    header('Location: ' . url('admin/konten/index.php'));
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('[PMB-UNBOR admin/konten/index.php] ' . $e->getMessage());
            $errorMsg = 'Terjadi kesalahan database saat menyimpan konten.';
        }
    }
}

$editItem = null;
$editReqId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$contents = [];

try {
    if ($editReqId > 0) {
        $stmtEdit = $pdo->prepare("SELECT * FROM pmb_contents WHERE id = :id LIMIT 1");
        $stmtEdit->execute([':id' => $editReqId]);
        $editItem = $stmtEdit->fetch() ?: null;
    }

    $contents = $pdo->query("
        SELECT c.*, u.full_name AS author_name
        FROM pmb_contents c
        LEFT JOIN users u ON c.created_by = u.id
        ORDER BY c.is_featured DESC, c.created_at DESC, c.id DESC
    ")->fetchAll();
} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/konten/index.php fetch] ' . $e->getMessage());
}

$typeLabels = [
    'news'         => 'Berita',
    'profile'      => 'Profil',
    'announcement' => 'Pengumuman',
    'guide'        => 'Panduan',
];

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

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Form Tambah / Edit Konten (Compact & Muat 1 Layar Tanpa Scrollbar Internal) -->
    <div class="lg:col-span-5 lg:sticky lg:top-24 bg-white rounded-2xl p-5 border border-[#E2E8F0]">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-[#1E3A8A]">
                <?= $editItem ? 'Edit Konten Informasi' : 'Buat Konten Baru' ?>
            </h2>
            <?php if ($editItem): ?>
                <a href="<?= e(url('admin/konten/index.php')) ?>" class="text-xs font-semibold text-[#64748B] hover:text-[#1E293B]">
                    Batal Edit
                </a>
            <?php endif; ?>
        </div>

        <form method="POST" action="" class="space-y-2.5">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_content">
            <input type="hidden" name="content_id" value="<?= $editItem ? (int) $editItem['id'] : 0 ?>">

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Jenis Konten</label>
                    <select name="content_type" class="w-full px-3 py-1.5 rounded-xl text-xs bg-[#F8FAFC] border border-[#E2E8F0]">
                        <?php $curType = $editItem['content_type'] ?? 'announcement'; ?>
                        <option value="announcement" <?= $curType === 'announcement' ? 'selected' : '' ?>>Pengumuman</option>
                        <option value="guide" <?= $curType === 'guide' ? 'selected' : '' ?>>Panduan PMB</option>
                        <option value="news" <?= $curType === 'news' ? 'selected' : '' ?>>Berita Kampus</option>
                        <option value="profile" <?= $curType === 'profile' ? 'selected' : '' ?>>Profil Kampus</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Target Tampil</label>
                    <select name="audience" class="w-full px-3 py-1.5 rounded-xl text-xs bg-[#F8FAFC] border border-[#E2E8F0]">
                        <?php $curAud = $editItem['audience'] ?? 'both'; ?>
                        <option value="both" <?= $curAud === 'both' ? 'selected' : '' ?>>Publik & Mahasiswa</option>
                        <option value="public" <?= $curAud === 'public' ? 'selected' : '' ?>>Halaman Publik</option>
                        <option value="student" <?= $curAud === 'student' ? 'selected' : '' ?>>Portal Mahasiswa</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Judul Konten *</label>
                <input type="text" name="title" required value="<?= e($editItem['title'] ?? '') ?>"
                       placeholder="Contoh: Jadwal Seleksi Gelombang 1 TA 2026/2027"
                       class="w-full px-3 py-1.5 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]">
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Kategori Label</label>
                    <input type="text" name="category" value="<?= e($editItem['category'] ?? '') ?>"
                           placeholder="Akademik / Beasiswa"
                           class="w-full px-3 py-1.5 rounded-xl text-xs bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Status Publikasi</label>
                    <select name="status" class="w-full px-3 py-1.5 rounded-xl text-xs bg-[#F8FAFC] border border-[#E2E8F0]">
                        <?php $curSt = $editItem['status'] ?? 'published'; ?>
                        <option value="published" <?= $curSt === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="draft" <?= $curSt === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="archived" <?= $curSt === 'archived' ? 'selected' : '' ?>>Archived</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">URL Gambar Sampul</label>
                    <input type="text" name="featured_image" value="<?= e($editItem['featured_image'] ?? '') ?>"
                           placeholder="https://... atau assets/..."
                           class="w-full px-3 py-1.5 rounded-xl text-xs bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Ringkasan Singkat</label>
                    <input type="text" name="excerpt" value="<?= e($editItem['excerpt'] ?? '') ?>"
                           placeholder="Deskripsi singkat..."
                           class="w-full px-3 py-1.5 rounded-xl text-xs bg-[#F8FAFC] border border-[#E2E8F0]">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-[#1E293B] mb-1">Isi Lengkap Konten *</label>
                <textarea name="body" rows="3" required class="w-full px-3 py-1.5 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0]"><?= e($editItem['body'] ?? '') ?></textarea>
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#1E293B] cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" <?= !empty($editItem['is_featured']) ? 'checked' : '' ?> class="rounded">
                    Konten Unggulan
                </label>

                <button type="submit" class="px-5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
                    <?= $editItem ? 'Simpan Perubahan' : 'Publikasikan' ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Daftar Konten -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0]">
            <h2 class="text-base font-bold text-[#1E3A8A]">Daftar Publikasi PMB (<?= count($contents) ?>)</h2>
        </div>

        <?php if (!empty($contents)): ?>
            <div class="divide-y divide-[#E2E8F0]">
                <?php foreach ($contents as $c): ?>
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-[#1E3A8A]">
                                    <?= e($typeLabels[$c['content_type']] ?? 'Info') ?>
                                </span>
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold <?= $c['status'] === 'published' ? 'bg-emerald-100 text-[#16A34A]' : 'bg-slate-100 text-[#64748B]' ?>">
                                    <?= e(ucfirst((string) $c['status'])) ?>
                                </span>
                                <?php if ((int) $c['is_featured'] === 1): ?>
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-100 text-[#D97706]">Unggulan</span>
                                <?php endif; ?>
                            </div>
                            <h3 class="text-sm font-bold text-[#1E293B]"><?= e($c['title']) ?></h3>
                            <p class="text-[11px] text-[#64748B]">
                                Target: <strong><?= e($c['audience']) ?></strong> • <?= format_tanggal_indo($c['published_at'] ?: $c['created_at']) ?>
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <a href="<?= e(url('admin/konten/index.php?edit=' . (int) $c['id'])) ?>"
                               class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-[#1E3A8A] hover:bg-[#1E3A8A] hover:text-white transition-colors">
                                Edit
                            </a>
                            <form method="POST" action="" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_content">
                                <input type="hidden" name="content_id" value="<?= (int) $c['id'] ?>">
                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 text-[#DC2626] hover:bg-[#DC2626] hover:text-white transition-colors cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-8 text-center text-sm text-[#64748B]">Belum ada konten informasi yang dibuat.</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer_admin.php'; ?>