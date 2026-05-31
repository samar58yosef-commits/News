<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

$user_id = (int) $_SESSION['user_id'];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$stmt = $conn->prepare("
    SELECT id, PostTitle, PostImage
    FROM posts
    WHERE user_id = ? AND Is_Active = 1
    ORDER BY id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$postCount = $res->num_rows;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>أخباري</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #0f766e;
            --primary-2: #14b8a6;
            --bg: #f4f7fb;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #e5e7eb;
            --shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
        }

        body {
            font-family: 'Cairo', sans-serif;
            background:
                radial-gradient(circle at top right, rgba(20, 184, 166, 0.08), transparent 25%),
                linear-gradient(180deg, #f8fafc, #eef5f7);
            padding: 2rem 0;
            min-height: 100vh;
            margin: 0;
            color: var(--text);
        }

        .hero-bar {
            background: linear-gradient(135deg, #0f766e, #14b8a6);
            color: #fff;
            border-radius: 24px;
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
            margin: 0.5rem 0 0;
            opacity: 0.92;
            font-size: 0.96rem;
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
            color: var(--primary);
        }

        .hero-btn-light:hover {
            background: #f8fafc;
            color: #0b5e58;
        }

        .hero-btn-outline {
            background: rgba(255,255,255,0.12);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.18);
        }

        .hero-btn-outline:hover {
            background: rgba(255,255,255,0.18);
            color: #fff;
        }

        .stats-row {
            margin-bottom: 1.5rem;
        }

        .stat-card,
        .section-card {
            background: rgba(255,255,255,0.97);
            border-radius: 24px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            height: 100%;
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
            color: var(--muted);
            margin: 0.4rem 0 0;
            font-size: 0.95rem;
        }

        .post-card {
            border: 1px solid #edf2f7;
            border-radius: 20px;
            background: #fff;
            overflow: hidden;
            transition: 0.25s ease;
            margin-bottom: 1rem;
        }

        .post-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 35px rgba(15, 23, 42, 0.07);
        }

        .post-card:last-child {
            margin-bottom: 0;
        }

        .post-image-wrap {
            min-height: 180px;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            border-right: 1px solid #edf2f7;
        }

        .post-image {
            width: 100%;
            height: 100%;
            max-height: 220px;
            object-fit: cover;
            display: block;
        }

        .post-placeholder {
            color: var(--muted);
            text-align: center;
            padding: 1.5rem;
        }

        .post-body {
            padding: 1.35rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 100%;
        }

        .post-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ecfeff;
            color: #0f766e;
            border: 1px solid #c7f9f1;
            border-radius: 999px;
            padding: 0.45rem 0.8rem;
            font-size: 0.85rem;
            font-weight: 700;
            width: fit-content;
            margin-bottom: 0.85rem;
        }

        .post-title {
            font-size: 1.15rem;
            font-weight: 800;
            margin-bottom: 0.85rem;
            line-height: 1.8;
        }

        .post-title a {
            color: #111827;
            text-decoration: none;
        }

        .post-title a:hover {
            color: var(--primary);
        }

        .post-note {
            color: var(--muted);
            margin-bottom: 1rem;
        }

        .post-actions {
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

        @media (max-width: 767px) {
            .hero-actions {
                justify-content: stretch;
            }

            .hero-actions .hero-btn {
                width: 100%;
                justify-content: center;
            }

            .post-image-wrap {
                border-right: 0;
                border-bottom: 1px solid #edf2f7;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="hero-bar">
            <div class="row align-items-center g-3">
                <div class="col-lg-7">
                    <h1 class="hero-title"><i class="fas fa-folder-open ms-2"></i>أخباري الخاصة</h1>
                    <p class="hero-subtitle">استعرض جميع الأخبار النشطة الخاصة بحسابك من واجهة مرتبة وواضحة.</p>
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
            <div class="col-md-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-newspaper"></i></div>
                    <div class="stat-label">عدد الأخبار النشطة</div>
                    <p class="stat-value"><?= e($postCount) ?></p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-eye"></i></div>
                    <div class="stat-label">الحالة</div>
                    <p class="stat-value" style="font-size:1.1rem;">منشورة وفعالة</p>
                </div>
            </div>

            <div class="col-md-12 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-images"></i></div>
                    <div class="stat-label">الوسائط</div>
                    <p class="stat-value" style="font-size:1.1rem;">صور مرتبطة بالأخبار</p>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-head">
                <h2 class="section-title">قائمة الأخبار</h2>
                <p class="section-note">اضغط على عنوان الخبر لعرضه بشكل كامل.</p>
            </div>

            <?php if ($postCount === 0): ?>
                <div class="empty-state">
                    <div class="icon">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <h3 class="mb-2">لا توجد أخبار حالياً</h3>
                    <p class="mb-3">ابدأ بإضافة خبر جديد ليظهر هنا ضمن قائمتك الخاصة.</p>
                    <a href="add-post.php" class="btn btn-success btn-action">
                        <i class="fas fa-plus-circle ms-1"></i>
                        إضافة خبر جديد
                    </a>
                </div>
            <?php else: ?>
                <?php while($row = $res->fetch_assoc()): ?>
                    <article class="post-card">
                        <div class="row g-0">
                            <div class="col-md-8">
                                <div class="post-body">
                                    <div class="post-badge">
                                        <i class="fas fa-circle-check"></i>
                                        خبر نشط
                                    </div>

                                    <div class="post-title">
                                        <a href="post.php?id=<?= (int)$row['id'] ?>">
                                            <?= e($row['PostTitle']) ?>
                                        </a>
                                    </div>

                                    <div class="post-note">
                                        يمكنك فتح الخبر للاطلاع على التفاصيل الكاملة من خلال رابط العنوان.
                                    </div>

                                    <div class="post-actions">
                                        <a href="post.php?id=<?= (int)$row['id'] ?>" class="btn btn-info text-white btn-action">
                                            <i class="fas fa-eye"></i>
                                            عرض الخبر
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="post-image-wrap">
                                    <?php if (!empty($row['PostImage']) && file_exists(__DIR__ . '/uploads/' . $row['PostImage'])): ?>
                                        <img src="uploads/<?= e($row['PostImage']) ?>" alt="صورة الخبر" class="post-image">
                                    <?php else: ?>
                                        <div class="post-placeholder">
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
</body>
</html>