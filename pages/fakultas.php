<?php
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Fakultas & Program Studi | Universitas Borobudur';
$pageDescription = 'Informasi fakultas, program studi, jenjang pendidikan, dan akreditasi Universitas Borobudur.';
$headerTitle = 'Fakultas & Program Studi';
$activeMenu = 'fakultas';

// Mitra untuk footer
$mitra = [];
$stmtMitra = $pdo->query("
    SELECT id, nama, domain, logo_url, tautan
    FROM pmb_mitra
    WHERE aktif = 1
    ORDER BY urutan ASC, nama ASC
");
$mitra = $stmtMitra->fetchAll();

// Ambil fakultas dan program studi dari database
$stmt = $pdo->query("
    SELECT
        f.id AS faculty_id,
        f.faculty_name,
        f.faculty_code,
        f.description AS faculty_description,

        sp.id AS program_id,
        sp.program_name,
        sp.program_code,
        sp.accreditation,

        el.level_code,
        el.level_name,
        el.degree_name

    FROM faculties f

    LEFT JOIN study_programs sp
        ON sp.faculty_id = f.id
        AND sp.is_active = 1

    LEFT JOIN education_levels el
        ON el.id = sp.education_level_id

    WHERE f.is_active = 1

    ORDER BY
        f.id ASC,
        el.id ASC,
        sp.program_name ASC
");

$rows = $stmt->fetchAll();

// Kelompokkan program studi berdasarkan fakultas
$faculties = [];

foreach ($rows as $row) {
    $facultyId = $row['faculty_id'];

    if (!isset($faculties[$facultyId])) {
        $faculties[$facultyId] = [
            'name' => $row['faculty_name'],
            'code' => $row['faculty_code'],
            'description' => $row['faculty_description'],
            'programs' => []
        ];
    }

    if (!empty($row['program_id'])) {
        $faculties[$facultyId]['programs'][] = [
            'name' => $row['program_name'],
            'code' => $row['program_code'],
            'accreditation' => $row['accreditation'],
            'level' => $row['level_name'],
            'level_code' => $row['level_code'],
            'degree' => $row['degree_name']
        ];
    }
}

$totalFaculty = count($faculties);
$totalProgram = 0;

foreach ($faculties as $faculty) {
    $totalProgram += count($faculty['programs']);
}
?>

<?php include __DIR__ . '/../components/head.php'; ?>
<?php include __DIR__ . '/../components/sidebar.php'; ?>

<div id="sidebar-overlay" class="sidebar-overlay"></div>

<div class="app-shell">

    <?php include __DIR__ . '/../components/header.php'; ?>

    <main class="main-content">

        <style>
        .public-hero {
            padding: 32px;
            margin-bottom: 25px;
            border-radius: 18px;
            color: #fff;
            background: linear-gradient(120deg, #173451, #254f70);
        }

        .public-hero .section-kicker {
            color: #facc15;
        }

        .public-hero h2 {
            margin: 0 0 12px;
            color: #fff;
            font-size: clamp(24px, 3vw, 34px);
            font-weight: 800;
        }

        .public-hero p {
            max-width: 720px;
            margin: 0;
            color: #e2e8f0;
            line-height: 1.8;
        }

        .faculty-summary {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 30px;
        }

        .faculty-summary-card {
            padding: 20px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
        }

        .faculty-summary-card span {
            display: block;
            color: #64748b;
            font-size: 12px;
        }

        .faculty-summary-card strong {
            display: block;
            margin-top: 5px;
            color: #1e293b;
            font-size: 28px;
            font-weight: 800;
        }

        .faculty-list {
            display: grid;
            gap: 18px;
        }

        .faculty-card {
            overflow: hidden;
            border: 1px solid #e5e7eb;
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 4px 14px rgba(15, 23, 42, .035);
        }

        .faculty-card-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 20px 22px;
            border-bottom: 1px solid #f1f5f9;
            background: #fffcf3;
        }

        .faculty-card-icon {
            display: grid;
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            place-items: center;
            border-radius: 13px;
            background: #fef3c7;
            color: #92400e;
            font-size: 20px;
        }

        .faculty-card-header h3 {
            margin: 0;
            color: #1e293b;
            font-size: 17px;
            font-weight: 800;
        }

        .faculty-card-header p {
            margin: 4px 0 0;
            color: #64748b;
            font-size: 12px;
        }

        .program-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 18px 22px 22px;
        }

        .program-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 14px;
            border: 1px solid #e5e7eb;
            border-radius: 11px;
            background: #fff;
        }

        .program-item h4 {
            margin: 0 0 6px;
            color: #334155;
            font-size: 13px;
            font-weight: 800;
        }

        .program-item p {
            margin: 0;
            color: #64748b;
            font-size: 11px;
        }

        .accreditation-badge {
            display: inline-block;
            flex: 0 0 auto;
            padding: 6px 9px;
            border-radius: 7px;
            background: #ecfdf5;
            color: #047857;
            font-size: 10px;
            font-weight: 800;
            text-align: center;
        }

        .accreditation-empty {
            display: inline-block;
            flex: 0 0 auto;
            max-width: 125px;
            padding: 6px 9px;
            border-radius: 7px;
            background: #f1f5f9;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
        }

        .faculty-empty {
            padding: 25px;
            color: #64748b;
            text-align: center;
        }

        .faculty-note {
            margin-top: 22px;
            padding: 15px 18px;
            border-left: 4px solid #eab308;
            border-radius: 8px;
            background: #fffbeb;
            color: #78350f;
            font-size: 12px;
            line-height: 1.7;
        }

        @media (max-width: 650px) {
            .public-hero {
                padding: 24px 20px;
            }

            .faculty-summary {
                gap: 10px;
            }

            .faculty-summary-card {
                padding: 15px;
            }

            .faculty-summary-card strong {
                font-size: 23px;
            }

            .program-list {
                grid-template-columns: 1fr;
                padding: 14px;
            }

            .faculty-card-header {
                padding: 16px;
            }

            .program-item {
                padding: 12px;
            }
        }
        </style>

        <section class="public-hero">
            <span class="section-kicker">PILIHAN PENDIDIKAN</span>

            <h2>Temukan Program Studi Impianmu</h2>

            <p>
                Universitas Borobudur menyediakan berbagai pilihan
                bidang pendidikan dari jenjang diploma, sarjana,
                profesi, magister, hingga doktor. Kenali fakultas
                dan program studi yang sesuai dengan minatmu.
            </p>
        </section>

        <section class="faculty-summary">

            <div class="faculty-summary-card">
                <span>Fakultas dan Unit Akademik</span>
                <strong><?= $totalFaculty ?></strong>
            </div>

            <div class="faculty-summary-card">
                <span>Program Studi Aktif</span>
                <strong><?= $totalProgram ?></strong>
            </div>

        </section>

        <section>

            <div class="section-heading">
                <div>
                    <span class="section-kicker">JELAJAHI PILIHANMU</span>
                    <h2>Fakultas & Program Studi</h2>
                    <p>
                        Informasi berikut ditampilkan berdasarkan
                        data program studi yang tersimpan di sistem PMB.
                    </p>
                </div>
            </div>

            <div class="faculty-list">

                <?php if (!empty($faculties)): ?>

                <?php foreach ($faculties as $faculty): ?>

                <article class="faculty-card">

                    <div class="faculty-card-header">

                        <div class="faculty-card-icon">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>

                        <div>
                            <h3>
                                <?= htmlspecialchars(
                                            $faculty['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars(
                                            $faculty['code'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                &nbsp;·&nbsp;
                                <?= count($faculty['programs']) ?>
                                Program Studi
                            </p>
                        </div>

                    </div>

                    <?php if (!empty($faculty['programs'])): ?>

                    <div class="program-list">

                        <?php foreach ($faculty['programs'] as $program): ?>

                        <div class="program-item">

                            <div>
                                <h4>
                                    <?= htmlspecialchars(
                                                        $program['name'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                                </h4>

                                <p>
                                    <?= htmlspecialchars(
                                                        $program['level'] ?? '-',
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>

                                    <?php if (!empty($program['degree'])): ?>
                                    · <?= htmlspecialchars(
                                                            $program['degree'],
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <?php if (!empty($program['accreditation'])): ?>

                            <span class="accreditation-badge">
                                <?= htmlspecialchars(
                                                        $program['accreditation'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                            </span>

                            <?php else: ?>

                            <span class="accreditation-empty">
                                Akreditasi belum tersedia
                            </span>

                            <?php endif; ?>

                        </div>

                        <?php endforeach; ?>

                    </div>

                    <?php else: ?>

                    <div class="faculty-empty">
                        Informasi program studi belum tersedia.
                    </div>

                    <?php endif; ?>

                </article>

                <?php endforeach; ?>

                <?php else: ?>

                <div class="faculty-empty">
                    Data fakultas belum tersedia.
                </div>

                <?php endif; ?>

            </div>

        </section>

        <div class="faculty-note">
            <strong>Informasi akreditasi:</strong>
            Status akreditasi ditampilkan berdasarkan data yang
            tersedia di database PMB. Untuk program studi yang belum
            memiliki data akreditasi, silakan menghubungi pihak
            Universitas Borobudur untuk memperoleh informasi terbaru.
        </div>

    </main>

    <?php include __DIR__ . '/../components/footer.php'; ?>

</div>