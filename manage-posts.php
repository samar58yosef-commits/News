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
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function excerpt($text, $limit = 180) {
    $clean = trim(strip_tags((string)$text));

    if ($clean === '') {
        return 'لا توجد تفاصيل متاحة لهذا الخبر.';
    }

    if (mb_strlen($clean, 'UTF-8') <= $limit) {
        return $clean;
    }

    return mb_substr($clean, 0, $limit, 'UTF-8') . '...';
}

function formatArabicDate($date) {
    if (empty($date) || $date === '0000-00-00 00:00:00') {
        return 'غير متوفر';
    }

    $timestamp = strtotime($date);
    if (!$timestamp) {
        return $date;
    }

    return date('Y-m-d h:i A', $timestamp);
}

$flash = null;
if (isset($_GET['added'])) {
    $flash = ['type' => 'success', 'text' => 'تمت إضافة الخبر بنجاح.'];
} elseif (isset($_GET['updated'])) {
    $flash = ['type' => 'primary', 'text' => 'تم تحديث الخبر بنجاح.'];
} elseif (isset($_GET['disabled'])) {
    $flash = ['type' => 'warning', 'text' => 'تم تعطيل الخبر بنجاح.'];
}

$stmt = $conn->prepare("
    SELECT 
        p.id,
        p.PostTitle,
        p.PostDetails,
        p.PostImage,
        p.created_at,
        p.updated_at,
        COALESCE(c.CategoryName, 'بدون تصنيف') AS CategoryName,
        COALESCE(s.Subcategory, 'بدون تصنيف فرعي') AS Subcategory,
        COALESCE(u.name, 'غير معروف') AS author_name
    FROM posts AS p
    LEFT JOIN tblcategory AS c ON p.CategoryId = c.id
    LEFT JOIN tblsubcategory AS s ON p.SubCategoryId = s.SubCategoryId
    LEFT JOIN users AS u ON p.user_id = u.id
    WHERE p.Is_Active = 1
      AND p.user_id = ?
    ORDER BY p.id DESC
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$postCount = $result->num_rows;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة الأخبار | نظام الأخبار</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #0f766e;
            --primary-dark: #0b5e58;
            --secondary: #14b8a6;
            --bg: #f4f7fb;
            --surface: rgba(255, 255, 255, 0.98);
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
            --radius-xl: 24px;
            --radius-lg: 18px;
            --radius-md: 14px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background:
                radial-gradient(circle at top right, rgba(20, 184, 166, 0.08), transparent 25%),
                linear-gradient(180deg, #f8fafc, #eef5f7);
            min-height: 100vh;
            margin: 0;
            color: var(--text);
        }

        .page-shell {
            padding: 32px 0 48px;
        }

        .hero-bar {
            background: linear-gradient(135deg, #0f766e, #14b8a6);
            color: #fff;
            border-radius: 28px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }

        .hero-title {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 800;
        }

        .hero-subtitle {
            margin: 0.5rem 0 0;
            opacity: 0.95;
            font-size: 0.95rem;
            line-height: 1.9;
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
            transition: 0.25s ease;
        }

        .hero-btn-light {
            background: #fff;
            color: var(--primary);
        }

        .hero-btn-light:hover {
            color: var(--primary-dark);
            background: #f8fafc;
        }

        .hero-btn-outline {
            background: rgba(255,255,255,0.12);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.16);
        }

        .hero-btn-outline:hover {
            background: rgba(255,255,255,0.18);
            color: #fff;
        }

        .stat-card,
        .section-card {
            background: var(--surface);
            border-radius: 26px;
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
            background: #ecfeff;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 0.9rem;
        }

        .stat-label {
            color: var(--muted);
            font-size: 0.95rem;
            margin-bottom: 0.35rem;
        }

        .stat-value {
            font-size: 1.7rem;
            font-weight: 800;
            margin: 0;
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 1.2rem;
        }

        .section-title {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 800;
        }

        .section-note {
            margin: 0.35rem 0 0;
            color: var(--muted);
            font-size: 0.95rem;
        }

        .news-card {
            background: #fff;
            border: 1px solid #edf2f7;
            border-radius: 22px;
            overflow: hidden;
            transition: 0.25s ease;
            margin-bottom: 1rem;
        }

        .news-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 35px rgba(15, 23, 42, 0.07);
        }

        .news-card:last-child {
            margin-bottom: 0;
        }

        .news-image-wrap {
            min-height: 220px;
            height: 100%;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            border-right: 1px solid #edf2f7;
        }

        .news-image {
            width: 100%;
            height: 100%;
            max-height: 260px;
            object-fit: cover;
            display: block;
        }

        .news-image-placeholder {
            text-align: center;
            color: var(--muted);
            padding: 1.5rem;
        }

        .news-body {
            padding: 1.35rem;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .news-meta-top {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 0.9rem;
        }

        .badge-soft-primary {
            background: #ecfeff;
            color: #0f766e;
            border: 1px solid #c7f9f1;
        }

        .badge-soft-dark {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #e5e7eb;
        }

        .news-title {
            font-size: 1.2rem;
            font-weight: 800;
            margin-bottom: 0.6rem;
            line-height: 1.8;
            color: #111827;
        }

        .news-author,
        .news-date {
            color: var(--muted);
            font-size: 0.93rem;
            margin-bottom: 0.45rem;
        }

        .news-text {
            color: var(--muted);
            line-height: 1.95;
            margin: 0.45rem 0 1rem;
        }

        .news-footer {
            margin-top: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            border-top: 1px solid #f1f5f9;
            padding-top: 1rem;
        }

        .news-id {
            color: #94a3b8;
            font-size: 0.9rem;
            font-weight: 700;
        }

        .action-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-action {
            border-radius: 12px;
            font-weight: 700;
            padding: 0.55rem 0.95rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--muted);
        }

        .empty-state .icon {
            width: 80px;
            height: 80px;
            border-radius: 22px;
            margin: 0 auto 1rem;
            background: #f3f4f6;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
        }

        .alert {
            border-radius: 18px;
            font-weight: 600;
        }

        @media (max-width: 767px) {
            .hero-actions {
                justify-content: stretch;
            }

            .hero-actions .hero-btn {
                width: 100%;
                justify-content: center;
            }

            .news-image-wrap {
                min-height: 180px;
                border-right: 0;
                border-bottom: 1px solid #edf2f7;
            }

            .news-footer {
                flex-direction: column;
                align-items: stretch;
            }

            .action-group {
                width: 100%;
            }

            .action-group a {
                flex: 1;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container page-shell">
        <div class="hero-bar">
            <div class="row align-items-center g-3">
                <div class="col-lg-7">
                    <h1 class="hero-title">
                        <i class="fas fa-newspaper ms-2"></i>
                        إدارة الأخبار
                    </h1>
                    <p class="hero-subtitle">
                        استعرض الأخبار الخاصة بك، تابع آخر تحديثاتها، وقم بالتعديل أو التعطيل من واجهة منظمة وعصرية.
                    </p>
                </div>

                <div class="col-lg-5">
                    <div class="hero-actions">
                        <a href="add-post.php" class="hero-btn hero-btn-light">
                            <i class="fas fa-plus-circle"></i>
                            إضافة خبر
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
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-folder-open"></i></div>
                    <div class="stat-label">عدد الأخبار النشطة</div>
                    <p class="stat-value"><?= e($postCount) ?></p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-user-edit"></i></div>
                    <div class="stat-label">الكاتب الحالي</div>
                    <p class="stat-value" style="font-size: 1.15rem;">
                        <?= isset($_SESSION['user_name']) ? e($_SESSION['user_name']) : 'المستخدم' ?>
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-label">حالة الصفحة</div>
                    <p class="stat-value" style="font-size: 1.15rem;">محدثة وجاهزة للإدارة</p>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-head">
                <div>
                    <h2 class="section-title">قائمة الأخبار</h2>
                    <p class="section-note">يمكنك عرض الخبر أو تعديله أو تعطيله مباشرة من هذه الصفحة.</p>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['text']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
                </div>
            <?php endif; ?>

            <?php if ($postCount > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <article class="news-card">
                        <div class="row g-0">
                            <div class="col-md-8">
                                <div class="news-body">
                                    <div class="news-meta-top">
                                        <span class="badge rounded-pill badge-soft-primary">
                                            <?= e($row['CategoryName']) ?>
                                        </span>

                                        <span class="badge rounded-pill badge-soft-dark">
                                            <?= e($row['Subcategory']) ?>
                                        </span>
                                    </div>

                                    <div class="news-title"><?= e($row['PostTitle']) ?></div>

                                    <div class="news-author">
                                        <i class="fas fa-user ms-1"></i>
                                        الكاتب: <?= e($row['author_name']) ?>
                                    </div>

                                    <div class="news-date">
                                        <i class="fas fa-calendar-plus ms-1"></i>
                                        الإنشاء: <?= e(formatArabicDate($row['created_at'])) ?>
                                    </div>

                                    <div class="news-date">
                                        <i class="fas fa-clock ms-1"></i>
                                        آخر تحديث: <?= e(formatArabicDate($row['updated_at'])) ?>
                                    </div>

                                    <div class="news-text">
                                        <?= e(excerpt($row['PostDetails'])) ?>
                                    </div>

                                    <div class="news-footer">
                                        <div class="news-id">
                                            #<?= (int)$row['id'] ?>
                                        </div>

                                        <div class="action-group">
                                            <a href="post.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-info text-white btn-action">
                                                <i class="fas fa-eye"></i>
                                                عرض
                                            </a>

                                            <a href="edit-post.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-primary btn-action">
                                                <i class="fas fa-edit"></i>
                                                تعديل
                                            </a>

                                            <a href="soft-delete.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning btn-action"
                                               onclick="return confirm('هل تريد تعطيل هذا الخبر؟')">
                                                <i class="fas fa-trash-alt"></i>
                                                تعطيل
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="news-image-wrap">
                                    <?php if (!empty($row['PostImage']) && is_file(__DIR__ . '/uploads/' . $row['PostImage'])): ?>
                                        <img src="uploads/<?= e($row['PostImage']) ?>" class="news-image" alt="صورة الخبر">
                                    <?php else: ?>
                                        <div class="news-image-placeholder">
                                            <i class="fas fa-image d-block fs-2 mb-2"></i>
                                            لا توجد صورة
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <h3 class="mb-2">لا توجد أخبار حالياً</h3>
                    <p class="mb-3">ابدأ بإضافة أول خبر ليظهر هنا داخل لوحة الإدارة.</p>
                    <a href="add-post.php" class="btn btn-success btn-action">
                        <i class="fas fa-plus-circle ms-1"></i>
                        إضافة خبر جديد
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>