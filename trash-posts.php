<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['login']) || !isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

$user_id = (int) $_SESSION['user_id'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$flash = null;
if (isset($_GET['restored'])) {
    $flash = ['type' => 'success', 'text' => 'تم استرجاع الخبر بنجاح.'];
} elseif (isset($_GET['deleted'])) {
    $flash = ['type' => 'danger', 'text' => 'تم حذف الخبر نهائيًا.'];
}

$stmt = $conn->prepare("
    SELECT id, PostTitle, PostImage
    FROM posts
    WHERE Is_Active = 0 AND user_id = ?
    ORDER BY id DESC
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$res = $stmt->get_result();
$trashCount = $res->num_rows;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سلة المحذوفات - الأخبار</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --danger: #dc2626;
            --danger-soft: #fef2f2;
            --primary: #0f766e;
            --bg: #f5f7fb;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
        }

        body {
            font-family: 'Cairo', sans-serif;
            background:
                radial-gradient(circle at top right, rgba(220, 38, 38, 0.06), transparent 25%),
                linear-gradient(180deg, #f8fafc, #eef2f7);
            min-height: 100vh;
            margin: 0;
            color: var(--text);
        }

        .page-shell {
            padding: 32px 0;
        }

        .hero-bar {
            background: linear-gradient(135deg, #b91c1c, #ef4444);
            color: #fff;
            border-radius: 26px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }

        .hero-title {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 800;
        }

        .hero-subtitle {
            margin: 0.45rem 0 0;
            font-size: 0.96rem;
            opacity: 0.92;
        }

        .hero-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .hero-btn {
            text-decoration: none;
            border-radius: 14px;
            padding: 0.85rem 1rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .hero-btn-light {
            background: #fff;
            color: #b91c1c;
        }

        .hero-btn-light:hover {
            background: #fff5f5;
            color: #991b1b;
        }

        .hero-btn-outline {
            background: rgba(255,255,255,0.12);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .hero-btn-outline:hover {
            background: rgba(255,255,255,0.18);
            color: #fff;
        }

        .stat-card,
        .section-card {
            background: rgba(255,255,255,0.97);
            border-radius: 24px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            height: 100%;
        }

        .stats-row {
            margin-bottom: 1.5rem;
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            background: var(--danger-soft);
            color: var(--danger);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-bottom: 0.9rem;
        }

        .stat-label {
            color: var(--muted);
            font-size: 0.95rem;
            margin-bottom: 0.35rem;
        }

        .stat-value {
            margin: 0;
            font-size: 1.7rem;
            font-weight: 800;
        }

        .section-head {
            margin-bottom: 1.2rem;
        }

        .section-title {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 800;
        }

        .section-note {
            margin: 0.4rem 0 0;
            color: var(--muted);
            font-size: 0.95rem;
        }

        .trash-card {
            border: 1px solid #edf2f7;
            border-radius: 20px;
            background: #fff;
            overflow: hidden;
            transition: 0.25s ease;
            margin-bottom: 1rem;
        }

        .trash-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 35px rgba(15, 23, 42, 0.07);
        }

        .trash-card:last-child {
            margin-bottom: 0;
        }

        .trash-image-wrap {
            height: 100%;
            min-height: 180px;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            border-right: 1px solid #edf2f7;
        }

        .trash-image {
            width: 100%;
            height: 100%;
            max-height: 220px;
            object-fit: cover;
            display: block;
        }

        .trash-placeholder {
            text-align: center;
            color: var(--muted);
            padding: 1.5rem;
        }

        .trash-body {
            padding: 1.35rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .trash-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--danger-soft);
            color: var(--danger);
            border: 1px solid #fecaca;
            border-radius: 999px;
            padding: 0.45rem 0.8rem;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 0.9rem;
            width: fit-content;
        }

        .trash-title {
            font-weight: 800;
            font-size: 1.15rem;
            color: #111827;
            margin-bottom: 0.75rem;
            line-height: 1.8;
        }

        .trash-note {
            color: var(--muted);
            margin-bottom: 1rem;
            line-height: 1.8;
        }

        .trash-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-action {
            border-radius: 12px;
            font-weight: 700;
            padding: 0.6rem 1rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--muted);
        }

        .empty-state .icon {
            width: 78px;
            height: 78px;
            border-radius: 24px;
            background: #f3f4f6;
            color: #6b7280;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
        }

        .alert {
            border-radius: 18px;
        }

        @media (max-width: 767px) {
            .hero-actions {
                justify-content: stretch;
            }

            .hero-actions .hero-btn {
                width: 100%;
                justify-content: center;
            }

            .trash-image-wrap {
                min-height: 170px;
                border-right: 0;
                border-bottom: 1px solid #edf2f7;
            }
        }
    </style>
</head>
<body>
    <div class="container page-shell">
        <div class="hero-bar">
            <div class="row align-items-center g-3">
                <div class="col-lg-7">
                    <h1 class="hero-title"><i class="fas fa-trash ms-2"></i>سلة المحذوفات</h1>
                    <p class="hero-subtitle">راجع الأخبار المعطلة، ثم استرجعها أو احذفها نهائيًا من النظام.</p>
                </div>

                <div class="col-lg-5">
                    <div class="hero-actions">
                        <a href="manage-posts.php" class="hero-btn hero-btn-light">
                            <i class="fas fa-newspaper"></i>
                            إدارة الأخبار
                        </a>
                        <a href="dashboard.php" class="hero-btn hero-btn-outline">
                            <i class="fas fa-arrow-right"></i>
                            العودة للوحة التحكم
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row stats-row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-trash-alt"></i></div>
                    <div class="stat-label">عدد الأخبار في السلة</div>
                    <p class="stat-value"><?= e($trashCount) ?></p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-rotate-left"></i></div>
                    <div class="stat-label">الإجراء المتاح</div>
                    <p class="stat-value" style="font-size:1.1rem;">استرجاع أو حذف نهائي</p>
                </div>
            </div>

            <div class="col-md-12 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shield-alt"></i></div>
                    <div class="stat-label">تنبيه</div>
                    <p class="stat-value" style="font-size:1.1rem;">الحذف النهائي لا يمكن التراجع عنه</p>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-head">
                <h2 class="section-title">الأخبار المعطلة</h2>
                <p class="section-note">يمكنك استرجاع الخبر إلى القائمة النشطة أو حذفه نهائيًا.</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['text']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
                </div>
            <?php endif; ?>

            <?php if ($trashCount === 0): ?>
                <div class="empty-state">
                    <div class="icon">
                        <i class="fas fa-trash"></i>
                    </div>
                    <h3 class="mb-2">سلة المحذوفات فارغة</h3>
                    <p class="mb-3">لا توجد أخبار معطلة حاليًا ضمن حسابك.</p>
                    <a href="manage-posts.php" class="btn btn-primary btn-action">
                        <i class="fas fa-arrow-right ms-1"></i>
                        العودة لإدارة الأخبار
                    </a>
                </div>
            <?php else: ?>
                <?php while ($row = $res->fetch_assoc()): ?>
                    <article class="trash-card">
                        <div class="row g-0">
                            <div class="col-md-8">
                                <div class="trash-body">
                                    <div class="trash-badge">
                                        <i class="fas fa-box-archive"></i>
                                        في سلة المحذوفات
                                    </div>

                                    <div class="trash-title"><?= e($row['PostTitle']) ?></div>

                                    <div class="trash-note">
                                        هذا الخبر معطل حاليًا، ويمكنك استرجاعه إلى الأخبار النشطة أو حذفه نهائيًا.
                                    </div>

                                    <div class="trash-actions">
                                        <a class="btn btn-success btn-action"
                                           href="delete-post.php?id=<?= (int)$row['id'] ?>&action=activate">
                                            <i class="fas fa-undo"></i>
                                            استرجاع
                                        </a>

                                        <a class="btn btn-danger btn-action"
                                           href="delete-post.php?id=<?= (int)$row['id'] ?>&action=delete"
                                           onclick="return confirm('هل أنت متأكد من الحذف النهائي؟ لا يمكن التراجع عن هذا الإجراء.');">
                                            <i class="fas fa-trash-alt"></i>
                                            حذف نهائي
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="trash-image-wrap">
                                    <?php if (!empty($row['PostImage']) && file_exists(__DIR__ . '/uploads/' . $row['PostImage'])): ?>
                                        <img
                                            src="uploads/<?= e($row['PostImage']) ?>"
                                            class="trash-image"
                                            alt="صورة الخبر">
                                    <?php else: ?>
                                        <div class="trash-placeholder">
                                            <i class="fas fa-image d-block fs-2 mb-2"></i>
                                            لا توجد صورة
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>