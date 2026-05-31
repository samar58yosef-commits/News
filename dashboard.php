<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة التحكم | نظام إدارة الأخبار</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #0f766e;
            --primary-dark: #115e59;
            --bg: #f4f7fb;
            --card: #ffffff;
            --text: #1f2937;
            --muted: #6b7280;
            --danger: #dc2626;
            --warning: #f59e0b;
            --success: #16a34a;
            --shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            --radius: 18px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background: var(--bg);
            color: var(--text);
            margin: 0;
        }

        .topbar {
            background: linear-gradient(135deg, #0f766e, #0ea5a4);
            color: #fff;
            padding: 1rem 0;
            box-shadow: var(--shadow);
        }

        .brand-box {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(255,255,255,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .brand-title {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 800;
        }

        .brand-subtitle {
            margin: 0;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .user-box {
            display: flex;
            align-items: center;
            gap: 12px;
            justify-content: end;
        }

        .user-badge {
            background: rgba(255,255,255,0.14);
            border: 1px solid rgba(255,255,255,0.15);
            padding: 0.65rem 1rem;
            border-radius: 14px;
            font-weight: 600;
        }

        .logout-btn {
            background: #fff;
            color: var(--danger);
            border-radius: 12px;
            font-weight: 700;
            padding: 0.7rem 1rem;
            text-decoration: none;
            transition: 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: #fee2e2;
            color: #991b1b;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 800;
            margin-bottom: 1rem;
        }

        .action-card {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 1.4rem;
            text-decoration: none;
            color: var(--text);
            display: block;
            height: 100%;
            transition: 0.3s ease;
            border: 1px solid transparent;
        }

        .action-card:hover {
            transform: translateY(-5px);
            border-color: rgba(15, 118, 110, 0.18);
            color: var(--text);
        }

        .action-icon {
            width: 55px;
            height: 55px;
            border-radius: 16px;
            background: #ecfeff;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 1rem;
        }

        .action-card h5 {
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .action-card p {
            color: var(--muted);
            margin: 0;
            font-size: 0.95rem;
        }

        .panel-box {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
            height: 100%;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.9rem 0;
            border-bottom: 1px solid #edf2f7;
        }

        .activity-item:last-child {
            border-bottom: 0;
        }

        .activity-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #f0fdfa;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .activity-text {
            margin: 0;
            font-weight: 600;
        }

        .activity-time {
            margin: 0;
            font-size: 0.85rem;
            color: var(--muted);
        }

        footer {
            text-align: center;
            color: var(--muted);
            padding: 2rem 0 1rem;
            font-size: 0.95rem;
        }

        @media (max-width: 768px) {
            .user-box {
                justify-content: start;
                margin-top: 1rem;
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-7">
                <div class="brand-box">
                    <div class="brand-icon">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <div>
                        <h1 class="brand-title">نظام إدارة الأخبار</h1>
                        <p class="brand-subtitle">لوحة تحكم  لإدارة المحتوى والأخبار</p>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="user-box">
                    <div class="user-badge">
                        <i class="fas fa-user-circle ms-1"></i>
                        <?= htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        تسجيل الخروج
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<main class="container py-4">
    <section class="mb-4">
        <h3 class="section-title">الإجراءات السريعة</h3>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <a href="add-post.php" class="action-card">
                    <div class="action-icon"><i class="fas fa-plus-circle"></i></div>
                    <h5>إضافة خبر</h5>
                    <p>إنشاء خبر جديد ونشره داخل النظام.</p>
                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="manage-posts.php" class="action-card">
                    <div class="action-icon"><i class="fas fa-edit"></i></div>
                    <h5>إدارة الأخبار</h5>
                    <p>تعديل الأخبار الحالية وتنظيمها بسهولة.</p>
                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="trash-posts.php" class="action-card">
                    <div class="action-icon"><i class="fas fa-trash-alt"></i></div>
                    <h5>سلة المحذوفات</h5>
                    <p>استعراض الأخبار المحذوفة أو استعادتها.</p>
                </a>
            </div>

            <div class="col-md-6 col-lg-3">
                <a href="post-list.php" class="action-card">
                    <div class="action-icon"><i class="fas fa-eye"></i></div>
                    <h5>عرض أخباري</h5>
                    <p>مشاهدة جميع الأخبار الخاصة بك بسرعة.</p>
                </a>
            </div>
        </div>
    </section>

    <section>
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="panel-box">
                    <h3 class="section-title">آخر النشاطات</h3>

                    <div class="activity-item">
                        <div class="activity-icon"><i class="fas fa-plus"></i></div>
                        <div>
                            <p class="activity-text">تمت إضافة خبر جديد بعنوان "افتتاح قسم جديد"</p>
                            <p class="activity-time">منذ 10 دقائق</p>
                        </div>
                    </div>

                    <div class="activity-item">
                        <div class="activity-icon"><i class="fas fa-edit"></i></div>
                        <div>
                            <p class="activity-text">تم تعديل خبر "اجتماع الإدارة الأسبوعي"</p>
                            <p class="activity-time">منذ ساعة</p>
                        </div>
                    </div>

                    <div class="activity-item">
                        <div class="activity-icon"><i class="fas fa-trash"></i></div>
                        <div>
                            <p class="activity-text">تم نقل خبر إلى سلة المحذوفات</p>
                            <p class="activity-time">اليوم</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="panel-box">
                    <h3 class="section-title">روابط سريعة</h3>
                    <div class="d-grid gap-3">
                        <a href="add-post.php" class="btn btn-outline-success btn-lg">+ إضافة خبر جديد</a>
                        <a href="manage-posts.php" class="btn btn-outline-primary btn-lg">إدارة جميع الأخبار</a>
                        <a href="post-list.php" class="btn btn-outline-dark btn-lg">عرض قائمة الأخبار</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer>
        &copy; <?= date('Y') ?> - جميع الحقوق محفوظة لنظام إدارة الأخبار
    </footer>
</main>

</body>
</html>