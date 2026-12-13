<?php
<<<<<<< HEAD
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth_admin.php';

$pageTitle           = 'Monitoring Berkas Pendaftar — ' . APP_NAME;
$adminPageHeading    = 'Monitoring & Rekap Berkas Pendaftar';
$adminPageSubheading = 'Pantau kelengkapan dan status pemeriksaan berkas seluruh calon mahasiswa';

$statusFilter  = trim((string) ($_GET['status'] ?? 'all'));
$keywordFilter = trim((string) ($_GET['q'] ?? ''));

$stats = [
    'total'    => 0,
    'pending'  => 0,
    'verified' => 0,
    'rejected' => 0,
];
$documents = [];

try {
    // Hitung ringkasan jumlah dokumen berdasarkan status
    $stmtStat = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN verification_status = 'pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) AS verified,
            SUM(CASE WHEN verification_status = 'rejected' THEN 1 ELSE 0 END) AS rejected
        FROM application_documents
    ");
    $statRow = $stmtStat->fetch();
    if ($statRow) {
        $stats['total']    = (int) $statRow['total'];
        $stats['pending']  = (int) $statRow['pending'];
        $stats['verified'] = (int) $statRow['verified'];
        $stats['rejected'] = (int) $statRow['rejected'];
    }

    $sql = "
        SELECT ad.id, ad.application_id, ad.file_path, ad.file_name,
               ad.verification_status, ad.verification_notes, ad.uploaded_at, ad.verified_at,
               dt.document_name, dt.is_required,
               app.registration_number AS application_number,
               a.registration_number,
               COALESCE(NULLIF(a.full_name, ''), u.full_name) AS full_name,
               v.full_name AS verifier_name
        FROM application_documents ad
        INNER JOIN document_types dt ON ad.document_type_id = dt.id
        INNER JOIN applications app ON ad.application_id = app.id
        INNER JOIN applicants a ON app.applicant_id = a.id
        INNER JOIN users u ON a.user_id = u.id
        LEFT JOIN users v ON ad.verified_by = v.id
        WHERE 1=1
    ";

    $params = [];
    if ($statusFilter !== 'all' and in_array($statusFilter, ['pending', 'verified', 'rejected'], true)) {
        $sql .= " AND ad.verification_status = :vstatus";
        $params[':vstatus'] = $statusFilter;
    }

    if ($keywordFilter !== '') {
        $sql .= " AND (u.full_name LIKE :kw1 OR a.full_name LIKE :kw2 OR app.registration_number LIKE :kw3 OR dt.document_name LIKE :kw4)";
        $likeVal = '%' . $keywordFilter . '%';
        $params[':kw1'] = $likeVal;
        $params[':kw2'] = $likeVal;
        $params[':kw3'] = $likeVal;
        $params[':kw4'] = $likeVal;
    }

    $sql .= " ORDER BY ad.uploaded_at DESC, ad.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $documents = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[PMB-UNBOR admin/dokumen/index.php] ' . $e->getMessage());
}

$statusBadges = [
    'pending'  => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-100 text-[#D97706]'],
    'verified' => ['label' => 'Valid / Disetujui', 'class' => 'bg-emerald-100 text-[#16A34A]'],
    'rejected' => ['label' => 'Ditolak / Revisi', 'class' => 'bg-red-100 text-[#DC2626]'],
];

require_once dirname(__DIR__, 2) . '/includes/header.php';
require_once dirname(__DIR__, 2) . '/includes/sidebar.php';
?>

<!-- Kartu Ringkasan Status Berkas -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <a href="<?= e(url('admin/dokumen/index.php?status=all')) ?>"
       class="bg-white p-5 rounded-2xl border transition-colors <?= $statusFilter === 'all' ? 'border-[#1E3A8A] ring-1 ring-[#1E3A8A]/20' : 'border-[#E2E8F0] hover:border-[#2563EB]' ?>">
        <span class="text-xs font-medium text-[#64748B]">Total Berkas Masuk</span>
        <p class="text-2xl font-bold text-[#1E3A8A] mt-1"><?= $stats['total'] ?></p>
    </a>
    <a href="<?= e(url('admin/dokumen/index.php?status=pending')) ?>"
       class="bg-white p-5 rounded-2xl border transition-colors <?= $statusFilter === 'pending' ? 'border-[#D97706] ring-1 ring-[#D97706]/20' : 'border-[#E2E8F0] hover:border-[#D97706]' ?>">
        <span class="text-xs font-medium text-[#64748B]">Menunggu Verifikasi</span>
        <p class="text-2xl font-bold text-[#D97706] mt-1"><?= $stats['pending'] ?></p>
    </a>
    <a href="<?= e(url('admin/dokumen/index.php?status=verified')) ?>"
       class="bg-white p-5 rounded-2xl border transition-colors <?= $statusFilter === 'verified' ? 'border-[#16A34A] ring-1 ring-[#16A34A]/20' : 'border-[#E2E8F0] hover:border-[#16A34A]' ?>">
        <span class="text-xs font-medium text-[#64748B]">Berkas Valid</span>
        <p class="text-2xl font-bold text-[#16A34A] mt-1"><?= $stats['verified'] ?></p>
    </a>
    <a href="<?= e(url('admin/dokumen/index.php?status=rejected')) ?>"
       class="bg-white p-5 rounded-2xl border transition-colors <?= $statusFilter === 'rejected' ? 'border-[#DC2626] ring-1 ring-[#DC2626]/20' : 'border-[#E2E8F0] hover:border-[#DC2626]' ?>">
        <span class="text-xs font-medium text-[#64748B]">Ditolak / Perlu Revisi</span>
        <p class="text-2xl font-bold text-[#DC2626] mt-1"><?= $stats['rejected'] ?></p>
    </a>
</div>

<!-- Filter & Pencarian -->
<div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#E2E8F0] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= e(url('admin/dokumen/index.php?status=all')) ?>"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors <?= $statusFilter === 'all' ? 'bg-[#1E3A8A] text-white' : 'bg-[#F8FAFC] text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A]' ?>">
            Semua
        </a>
        <a href="<?= e(url('admin/dokumen/index.php?status=pending')) ?>"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors <?= $statusFilter === 'pending' ? 'bg-[#1E3A8A] text-white' : 'bg-[#F8FAFC] text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A]' ?>">
            Menunggu
        </a>
        <a href="<?= e(url('admin/dokumen/index.php?status=verified')) ?>"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors <?= $statusFilter === 'verified' ? 'bg-[#1E3A8A] text-white' : 'bg-[#F8FAFC] text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A]' ?>">
            Valid
        </a>
        <a href="<?= e(url('admin/dokumen/index.php?status=rejected')) ?>"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors <?= $statusFilter === 'rejected' ? 'bg-[#1E3A8A] text-white' : 'bg-[#F8FAFC] text-[#64748B] border border-[#E2E8F0] hover:text-[#1E3A8A]' ?>">
            Ditolak
        </a>
    </div>

    <form method="GET" action="" class="flex items-center gap-2">
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
        <input type="text" name="q" value="<?= e($keywordFilter) ?>"
               placeholder="Cari pendaftar / jenis berkas..."
               class="px-3.5 py-2 rounded-xl text-xs sm:text-sm bg-[#F8FAFC] border border-[#E2E8F0] w-full sm:w-64 focus:outline-none focus:border-[#2563EB]">
        <button type="submit" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] cursor-pointer">
            Cari
        </button>
    </form>
</div>

<!-- Tabel Rekap & Monitoring Berkas -->
<div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
    <div class="px-6 py-4 border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm sm:text-base font-bold text-[#1E3A8A]">
            Log & Status Berkas Pendaftar (<?= count($documents) ?> Berkas)
        </h2>
        <span class="text-xs text-[#64748B]">
            <i class="fa-solid fa-circle-info text-[#2563EB] mr-1"></i> Validasi berkas dilakukan terpusat pada halaman detail pendaftar
        </span>
    </div>

    <?php if (!empty($documents)): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[11px] uppercase text-[#64748B]">
                        <th class="py-3.5 px-4">Pendaftar</th>
                        <th class="py-3.5 px-4">Jenis Dokumen</th>
                        <th class="py-3.5 px-4">Status Verifikasi</th>
                        <th class="py-3.5 px-4">Catatan / Pemeriksa</th>
                        <th class="py-3.5 px-4 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    <?php foreach ($documents as $doc): ?>
                        <?php
                            $vStatus = (string) ($doc['verification_status'] ?? 'pending');
                            $stBadge = $statusBadges[$vStatus] ?? $statusBadges['pending'];
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-[#1E293B] block"><?= e($doc['full_name']) ?></span>
                                <span class="text-[11px] font-medium text-[#2563EB]">
                                    <?= e($doc['application_number'] ?: $doc['registration_number']) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-medium text-[#1E293B] block"><?= e($doc['document_name']) ?></span>
                                <span class="text-[11px] text-[#64748B]">
                                    Diunggah: <?= format_tanggal_indo($doc['uploaded_at'], true) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold <?= e($stBadge['class']) ?>">
                                    <?= e($stBadge['label']) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-[#64748B]">
                                <?php if (!empty($doc['verification_notes'])): ?>
                                    <span class="text-[#1E293B] block">"<?= e($doc['verification_notes']) ?>"</span>
                                <?php endif; ?>
                                <?php if (!empty($doc['verifier_name'])): ?>
                                    <span class="text-[11px]">Oleh: <?= e($doc['verifier_name']) ?></span>
                                <?php elseif (empty($doc['verification_notes'])): ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <?php if (!empty($doc['file_path'])): ?>
                                        <button type="button"
                                                onclick="openDocPreview(<?= htmlspecialchars(json_encode(asset_or_url($doc['file_path'])), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($doc['document_name'] . ' — ' . $doc['full_name']), ENT_QUOTES, 'UTF-8') ?>)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-[#1E293B] hover:bg-slate-200 transition-colors cursor-pointer">
                                            <i class="fa-solid fa-eye"></i> Pratinjau
                                        </button>
                                    <?php endif; ?>
                                    <a href="<?= e(url('admin/pendaftar/detail.php?id=' . (int) $doc['application_id'] . '#dokumen-section')) ?>"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#1E3A8A] text-white hover:bg-[#172554] transition-colors">
                                        <i class="fa-solid fa-user-check"></i> Periksa Pendaftar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="p-10 text-center text-sm text-[#64748B]">
            Tidak ditemukan berkas yang sesuai dengan filter saat ini.
        </div>
    <?php endif; ?>
</div>

<!-- Floating Modal Pratinjau Berkas -->
<div id="doc-preview-modal" onclick="if (event.target === this) closeDocPreview();"
     class="fixed inset-0 z-50 hidden bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5">
    <div class="bg-white rounded-2xl border border-[#E2E8F0] w-full max-w-6xl h-[92vh] flex flex-col overflow-hidden shadow-2xl">
        <div class="px-5 py-3.5 border-b border-[#E2E8F0] flex items-center justify-between gap-3 bg-[#F8FAFC] shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-lg bg-blue-50 text-[#1E3A8A] flex items-center justify-center shrink-0">
                    <i class="fa-regular fa-file-lines"></i>
                </span>
                <h4 id="doc-preview-title" class="text-sm font-bold text-[#1E293B] truncate">Pratinjau Dokumen</h4>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a id="doc-preview-newtab" href="#" target="_blank" rel="noopener noreferrer"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-[#E2E8F0] text-[#1E293B] hover:bg-slate-100 transition-colors">
                    <i class="fa-solid fa-up-right-from-square mr-1"></i> Tab Baru
                </a>
                <a id="doc-preview-download" href="#" download
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-[#1E3A8A] hover:bg-[#1E3A8A] hover:text-white transition-colors">
                    <i class="fa-solid fa-download mr-1"></i> Unduh
                </a>
                <button type="button" onclick="closeDocPreview()"
                        class="w-8 h-8 rounded-lg bg-slate-100 text-[#64748B] hover:bg-red-50 hover:text-[#DC2626] flex items-center justify-center cursor-pointer transition-colors">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
        <div id="doc-preview-body" class="flex-1 overflow-hidden bg-slate-800 flex items-center justify-center"></div>
    </div>
</div>

<script>
function openDocPreview(fileUrl, title) {
    var modal = document.getElementById('doc-preview-modal');
    var titleEl = document.getElementById('doc-preview-title');
    var dlEl = document.getElementById('doc-preview-download');
    var tabEl = document.getElementById('doc-preview-newtab');
    var bodyEl = document.getElementById('doc-preview-body');

    titleEl.textContent = title || 'Pratinjau Dokumen';
    dlEl.href = fileUrl;
    tabEl.href = fileUrl;
    bodyEl.innerHTML = '';

    var cleanPath = fileUrl.split('?')[0].split('#')[0].toLowerCase();
    if (cleanPath.endsWith('.pdf')) {
        bodyEl.className = 'flex-1 overflow-hidden bg-slate-800 flex items-stretch justify-center p-0';
        var pdfViewerUrl = fileUrl.split('#')[0] + '#toolbar=1&navpanes=0&scrollbar=1&view=FitH';
        var iframe = document.createElement('iframe');
        iframe.src = pdfViewerUrl;
        iframe.className = 'w-full h-full border-0 bg-white';
        bodyEl.appendChild(iframe);
    } else {
        bodyEl.className = 'flex-1 overflow-auto bg-slate-100 flex items-center justify-center p-4';
        var img = document.createElement('img');
        img.src = fileUrl;
        img.alt = title || 'Berkas Pendaftar';
        img.className = 'max-w-full max-h-full rounded-xl shadow-md object-contain bg-white';
        bodyEl.appendChild(img);
    }

    modal.classList.remove('hidden');
}

function closeDocPreview() {
    var modal = document.getElementById('doc-preview-modal');
    var bodyEl = document.getElementById('doc-preview-body');
    modal.classList.add('hidden');
    bodyEl.innerHTML = '';
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeDocPreview();
    }
});
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/footer_admin.php'; ?>
=======
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

auth_require_admin();

$activeMenu = 'dokumen';
$keyword = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$applicationId = (int) ($_GET['application_id'] ?? 0);

$allowedStatuses = ['pending', 'verified', 'rejected'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(
        a.full_name LIKE :keyword1
        OR ap.registration_number LIKE :keyword2
        OR dt.document_name LIKE :keyword3
        OR ad.file_name LIKE :keyword4
    )";

    $searchValue = '%' . $keyword . '%';

    $params['keyword1'] = $searchValue;
    $params['keyword2'] = $searchValue;
    $params['keyword3'] = $searchValue;
    $params['keyword4'] = $searchValue;
}

if ($status !== '') {
    $where[] = 'ad.verification_status = :status';
    $params['status'] = $status;
}

if ($applicationId > 0) {
    $where[] = 'ad.application_id = :application_id';
    $params['application_id'] = $applicationId;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT
        ad.id,
        ad.application_id,
        ad.file_name,
        ad.file_extension,
        ad.file_size,
        ad.verification_status,
        ad.verification_notes,
        ad.uploaded_at,
        dt.document_name,
        a.full_name,
        ap.registration_number
    FROM application_documents ad
    INNER JOIN document_types dt ON dt.id = ad.document_type_id
    INNER JOIN applications ap ON ap.id = ad.application_id
    INNER JOIN applicants a ON a.id = ap.applicant_id
    $whereSql
    ORDER BY
        CASE ad.verification_status
            WHEN 'pending' THEN 1
            WHEN 'rejected' THEN 2
            WHEN 'verified' THEN 3
        END,
        ad.uploaded_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

$counts = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(verification_status = 'pending') AS pending,
        SUM(verification_status = 'verified') AS verified,
        SUM(verification_status = 'rejected') AS rejected
    FROM application_documents
")->fetch();

$labels = [
    'pending' => 'Menunggu Verifikasi',
    'verified' => 'Terverifikasi',
    'rejected' => 'Ditolak',
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Dokumen | PMB UNBOR</title>
    <link rel="stylesheet" href="../admin.css">
</head>

<body>

    <?php include __DIR__ . '/../../components/admin-sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div style="display:flex;align-items:center;gap:12px">
                <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()">☰</button>
                <div>
                    <div class="admin-topbar-title">Verifikasi Dokumen</div>
                    <div class="admin-topbar-subtitle">Pemeriksaan berkas calon mahasiswa</div>
                </div>
            </div>
            <strong style="font-size:12px;color:#6d28d9">
                <?= auth_escape($_SESSION['user']['full_name'] ?? 'Admin') ?>
            </strong>
        </header>

        <main class="admin-content">
            <div class="admin-page-heading">
                <small>ADMINISTRATION / DOKUMEN</small>
                <h1>Verifikasi Dokumen</h1>
                <p>Periksa dokumen persyaratan yang telah diunggah oleh pendaftar.</p>
            </div>

            <?php if (isset($_GET['updated'])): ?>
            <div class="admin-alert success">
                Status verifikasi dokumen berhasil diperbarui.
            </div>
            <?php endif; ?>

            <div class="admin-detail-grid" style="margin-bottom:20px">
                <div class="admin-panel">
                    <div class="admin-muted">Total dokumen</div>
                    <div style="font-size:26px;font-weight:800;margin-top:7px">
                        <?= number_format((int) ($counts['total'] ?? 0)) ?>
                    </div>
                </div>
                <div class="admin-panel">
                    <div class="admin-muted">Menunggu verifikasi</div>
                    <div style="font-size:26px;font-weight:800;color:#c2410c;margin-top:7px">
                        <?= number_format((int) ($counts['pending'] ?? 0)) ?>
                    </div>
                </div>
                <div class="admin-panel">
                    <div class="admin-muted">Terverifikasi</div>
                    <div style="font-size:26px;font-weight:800;color:#047857;margin-top:7px">
                        <?= number_format((int) ($counts['verified'] ?? 0)) ?>
                    </div>
                </div>
            </div>

            <section class="admin-panel">
                <form method="GET" class="admin-filter">
                    <?php if ($applicationId > 0): ?>
                    <input type="hidden" name="application_id" value="<?= $applicationId ?>">
                    <?php endif; ?>

                    <input type="search" name="q" placeholder="Cari nama, nomor registrasi, jenis dokumen..."
                        value="<?= auth_escape($keyword) ?>">

                    <select name="status">
                        <option value="">Semua status</option>
                        <?php foreach ($allowedStatuses as $item): ?>
                        <option value="<?= $item ?>" <?= $status === $item ? 'selected' : '' ?>>
                            <?= auth_escape($labels[$item]) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="admin-btn">Filter</button>
                    <a href="index.php" class="admin-btn secondary">Reset</a>
                </form>

                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Pendaftar</th>
                                <th>Nomor Registrasi</th>
                                <th>Jenis Dokumen</th>
                                <th>Nama File</th>
                                <th>Diunggah</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$documents): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="admin-empty">
                                        Belum ada dokumen yang sesuai filter.
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td>
                                    <strong><?= auth_escape($doc['full_name']) ?></strong>
                                </td>
                                <td><?= auth_escape($doc['registration_number']) ?></td>
                                <td><?= auth_escape($doc['document_name']) ?></td>
                                <td>
                                    <?= auth_escape($doc['file_name']) ?><br>
                                    <span class="admin-muted">
                                        <?= number_format(((int) $doc['file_size']) / 1024, 1) ?> KB
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($doc['uploaded_at'])) ?></td>
                                <td>
                                    <span class="admin-badge badge-<?= auth_escape($doc['verification_status']) ?>">
                                        <?= auth_escape($labels[$doc['verification_status']] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        <a class="admin-btn secondary" href="lihat.php?id=<?= (int) $doc['id'] ?>"
                                            target="_blank">
                                            Lihat
                                        </a>
                                        <a class="admin-btn" href="verifikasi.php?id=<?= (int) $doc['id'] ?>">
                                            Periksa
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script>
    function toggleAdminSidebar() {
        document.getElementById('adminSidebar').classList.toggle('open');
    }
    </script>
</body>

</html>
>>>>>>> 1dca0910e9913e76f29629df5a4407ef4093902d
