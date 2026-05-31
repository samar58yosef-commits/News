<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['login']) || !isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$user_id = (int) $_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("معرف غير صالح.");
}

$id = (int) $_GET['id'];

$categories = [];
$subcategoriesByCategory = [];

$catResult = $conn->query("SELECT id, CategoryName FROM tblcategory ORDER BY CategoryName ASC");
while ($row = $catResult->fetch_assoc()) {
    $categories[] = $row;
}

$subResult = $conn->query("SELECT SubCategoryId, CategoryId, Subcategory FROM tblsubcategory ORDER BY CategoryId ASC, Subcategory ASC");
while ($row = $subResult->fetch_assoc()) {
    $catId = (string) $row['CategoryId'];

    if (!isset($subcategoriesByCategory[$catId])) {
        $subcategoriesByCategory[$catId] = [];
    }

    $subcategoriesByCategory[$catId][] = [
        'id' => (int) $row['SubCategoryId'],
        'name' => $row['Subcategory']
    ];
}

$stmt = $conn->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("هذا الخبر غير موجود أو لا تملك صلاحية تعديله.");
}

$post = $result->fetch_assoc();

$errors = [];
$successMessage = '';

$title = $post['PostTitle'];
$category = (string) $post['CategoryId'];
$subcategory = (string) $post['SubCategoryId'];
$details = $post['PostDetails'];
$currentImage = $post['PostImage'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title       = trim($_POST['title'] ?? '');
    $category    = trim($_POST['category'] ?? '');
    $subcategory = trim($_POST['subcategory'] ?? '');
    $details     = trim($_POST['details'] ?? '');

    $catId = ctype_digit($category) ? (int) $category : 0;
    $subId = ctype_digit($subcategory) ? (int) $subcategory : 0;

    if ($title === '') {
        $errors[] = 'عنوان الخبر مطلوب.';
    }

    if ($catId <= 0) {
        $errors[] = 'يرجى اختيار تصنيف رئيسي صحيح.';
    }

    if ($subId <= 0) {
        $errors[] = 'يرجى اختيار تصنيف فرعي صحيح.';
    }

    if ($details === '') {
        $errors[] = 'تفاصيل الخبر مطلوبة.';
    }

    if (!$errors) {
        $checkStmt = $conn->prepare("
            SELECT SubCategoryId
            FROM tblsubcategory
            WHERE SubCategoryId = ?
              AND CategoryId = ?
            LIMIT 1
        ");
        $checkStmt->bind_param('ii', $subId, $catId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {
            $errors[] = 'التصنيف الفرعي لا يتبع التصنيف الرئيسي المحدد.';
        }

        $checkStmt->close();
    }

    $newImageName = $currentImage;

    if (!$errors && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'حدث خطأ أثناء رفع الصورة.';
        } else {
            $tmpPath = $_FILES['image']['tmp_name'];
            $fileSize = filesize($tmpPath);

            if ($fileSize === 0) {
                $errors[] = 'ملف الصورة فارغ.';
            }

            if ($fileSize > 3 * 1024 * 1024) {
                $errors[] = 'حجم الصورة يجب ألا يتجاوز 3 ميجابايت.';
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $tmpPath);
            finfo_close($finfo);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                'image/gif'  => 'gif'
            ];

            if (!array_key_exists($mimeType, $allowedTypes)) {
                $errors[] = 'نوع الصورة غير مسموح. المسموح: JPG, PNG, WEBP, GIF.';
            }

            if (!$errors) {
                $uploadDir = __DIR__ . '/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $newImageName = 'post_' . bin2hex(random_bytes(8)) . '.' . $allowedTypes[$mimeType];
                $targetPath = $uploadDir . $newImageName;

                if (!move_uploaded_file($tmpPath, $targetPath)) {
                    $errors[] = 'تعذر حفظ الصورة الجديدة على السيرفر.';
                } else {
                    if (!empty($currentImage)) {
                        $oldImagePath = $uploadDir . $currentImage;
                        if (is_file($oldImagePath)) {
                            @unlink($oldImagePath);
                        }
                    }
                }
            }
        }
    }

    if (!$errors) {
        $sql = "UPDATE posts SET PostTitle=?, CategoryId=?, SubCategoryId=?, PostDetails=?, PostImage=? WHERE id=? AND user_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("siissii", $title, $catId, $subId, $details, $newImageName, $id, $user_id);

        try {
            $stmt->execute();
            $successMessage = "تم تعديل الخبر بنجاح!";
            $currentImage = $newImageName;

            $refreshStmt = $conn->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
            $refreshStmt->bind_param("ii", $id, $user_id);
            $refreshStmt->execute();
            $post = $refreshStmt->get_result()->fetch_assoc();

            $title = $post['PostTitle'];
            $category = (string) $post['CategoryId'];
            $subcategory = (string) $post['SubCategoryId'];
            $details = $post['PostDetails'];
            $currentImage = $post['PostImage'];
        } catch (mysqli_sql_exception $e) {
            $errors[] = 'تعذر تحديث الخبر: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعديل الخبر</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #0f766e;
            --border: #e5e7eb;
            --text: #1f2937;
            --muted: #6b7280;
            --shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
        }

        body {
            font-family: 'Cairo', sans-serif;
            background:
                radial-gradient(circle at top right, rgba(15, 118, 110, 0.08), transparent 25%),
                linear-gradient(180deg, #f8fafc, #eef5f7);
            min-height: 100vh;
            color: var(--text);
        }

        .page-shell {
            padding: 32px 0;
        }

        .topbar {
            background: linear-gradient(135deg, #0f766e, #14b8a6);
            border-radius: 24px;
            color: #fff;
            padding: 1.25rem 1.5rem;
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }

        .topbar .title {
            margin: 0;
            font-size: 1.4rem;
            font-weight: 800;
        }

        .quick-back {
            text-decoration: none;
            background: rgba(255,255,255,0.16);
            color: #fff;
            padding: 0.8rem 1rem;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
        }

        .quick-back:hover {
            background: rgba(255,255,255,0.22);
            color: #fff;
        }

        .content-card {
            background: rgba(255,255,255,0.96);
            border-radius: 24px;
            box-shadow: var(--shadow);
            padding: 2rem;
        }

        .section-heading {
            font-size: 1.25rem;
            font-weight: 800;
            margin-bottom: 1.25rem;
            color: #111827;
        }

        .form-label {
            font-weight: 700;
            margin-bottom: 0.55rem;
        }

        .form-control,
        .form-select {
            border-radius: 14px;
            padding: 0.85rem 1rem;
            border: 1px solid #dbe1e8;
            box-shadow: none;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #14b8a6;
            box-shadow: 0 0 0 0.2rem rgba(20, 184, 166, 0.15);
        }

        textarea.form-control {
            min-height: 190px;
            resize: vertical;
        }

        .preview-box {
            border: 1px dashed #cbd5e1;
            border-radius: 18px;
            padding: 1rem;
            background: #f8fafc;
            text-align: center;
        }

        .preview-box img {
            max-width: 100%;
            max-height: 240px;
            border-radius: 14px;
            margin: 0 auto 0.75rem;
            object-fit: cover;
            display: block;
        }

        .preview-placeholder {
            color: var(--muted);
            font-size: 0.95rem;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 1.75rem;
        }

        .btn-save {
            background: linear-gradient(135deg, #0f766e, #14b8a6);
            color: #fff;
            border: none;
            border-radius: 14px;
            padding: 0.9rem 1.5rem;
            font-weight: 800;
        }

        .btn-save:hover {
            color: #fff;
            opacity: 0.96;
        }

        .btn-cancel {
            background: #fff1f2;
            color: #be123c;
            border: none;
            border-radius: 14px;
            padding: 0.9rem 1.5rem;
            font-weight: 800;
            text-decoration: none;
        }

        .btn-cancel:hover {
            background: #ffe4e6;
            color: #9f1239;
        }

        .alert {
            border-radius: 16px;
        }

        .meta-note {
            font-size: 0.88rem;
            color: var(--muted);
            margin-top: 0.45rem;
        }

        .current-image-label {
            display: inline-block;
            margin-bottom: 0.7rem;
            font-weight: 700;
            color: #111827;
        }
    </style>
</head>
<body>
    <div class="container page-shell">
        <div class="topbar">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <h1 class="title"><i class="fas fa-pen-to-square ms-2"></i>تعديل الخبر</h1>
                <a href="manage-posts.php" class="quick-back">
                    <i class="fas fa-arrow-right"></i>
                    العودة لإدارة الأخبار
                </a>
            </div>
        </div>

        <div class="content-card">
            <main>
                <h3 class="section-heading">تحديث بيانات الخبر</h3>

                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success"><?= e($successMessage) ?></div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <strong>تعذر تحديث الخبر:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="title" class="form-label">عنوان الخبر</label>
                        <input
                            type="text"
                            class="form-control"
                            name="title"
                            id="title"
                            required
                            value="<?= e($title) ?>"
                            placeholder="اكتب عنوان الخبر هنا">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="category" class="form-label">التصنيف الرئيسي</label>
                            <select class="form-select" name="category" id="category" required>
                                <option value="">-- اختر التصنيف الرئيسي --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>" <?= $category === (string)$cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['CategoryName']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="subcategory" class="form-label">التصنيف الفرعي</label>
                            <select class="form-select" name="subcategory" id="subcategory" required>
                                <option value="">-- اختر التصنيف الفرعي --</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="details" class="form-label">تفاصيل الخبر</label>
                        <textarea
                            name="details"
                            id="details"
                            rows="6"
                            class="form-control"
                            required
                            placeholder="اكتب تفاصيل الخبر..."><?= e($details) ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="image" class="form-label">تحديث الصورة (اختياري)</label>
                        <input
                            type="file"
                            name="image"
                            id="image"
                            accept=".jpg,.jpeg,.png,.webp,.gif,image/*"
                            class="form-control">

                        <div class="meta-note">الحد الأقصى للصورة 3MB.</div>

                        <div class="preview-box mt-3">
                            <?php if (!empty($currentImage) && is_file(__DIR__ . '/uploads/' . $currentImage)): ?>
                                <span class="current-image-label">الصورة الحالية</span>
                                <img src="uploads/<?= e($currentImage) ?>" id="imagePreview" alt="صورة الخبر الحالية">
                                <div id="previewPlaceholder" class="preview-placeholder" style="display:none;">
                                    <i class="fas fa-image mb-2 d-block fs-3 text-secondary"></i>
                                    معاينة الصورة
                                </div>
                            <?php else: ?>
                                <img id="imagePreview" alt="معاينة الصورة" style="display:none;">
                                <div id="previewPlaceholder" class="preview-placeholder">
                                    <i class="fas fa-image mb-2 d-block fs-3 text-secondary"></i>
                                    لا توجد صورة حالية
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-save">
                            <i class="fas fa-floppy-disk ms-1"></i>
                            حفظ التعديلات
                        </button>

                        <a href="manage-posts.php" class="btn btn-cancel">
                            <i class="fas fa-times-circle ms-1"></i>
                            إلغاء
                        </a>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script>
        const subcategoriesByCategory = <?= json_encode($subcategoriesByCategory, JSON_UNESCAPED_UNICODE) ?>;
        const categorySelect = document.getElementById('category');
        const subcategorySelect = document.getElementById('subcategory');
        const currentSubcategory = <?= json_encode($subcategory, JSON_UNESCAPED_UNICODE) ?>;

        function updateSubcategories() {
            const selectedCategory = categorySelect.value;
            const subcategories = subcategoriesByCategory[selectedCategory] || [];

            subcategorySelect.innerHTML = '<option value="">-- اختر التصنيف الفرعي --</option>';

            subcategories.forEach(function (subcat) {
                const option = document.createElement('option');
                option.value = subcat.id;
                option.textContent = subcat.name;

                if (String(subcat.id) === String(currentSubcategory)) {
                    option.selected = true;
                }

                subcategorySelect.appendChild(option);
            });
        }

        categorySelect.addEventListener('change', updateSubcategories);
        updateSubcategories();

        const imageInput = document.getElementById('image');
        const imagePreview = document.getElementById('imagePreview');
        const previewPlaceholder = document.getElementById('previewPlaceholder');

        imageInput.addEventListener('change', function () {
            const file = this.files && this.files[0];

            if (!file) {
                <?php if (!empty($currentImage) && is_file(__DIR__ . '/uploads/' . $currentImage)): ?>
                    imagePreview.style.display = 'block';
                    previewPlaceholder.style.display = 'none';
                <?php else: ?>
                    imagePreview.style.display = 'none';
                    imagePreview.removeAttribute('src');
                    previewPlaceholder.style.display = 'block';
                <?php endif; ?>
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
                previewPlaceholder.style.display = 'none';
            };
            reader.readAsDataURL(file);
        });

        (() => {
            'use strict';
            const forms = document.querySelectorAll('.needs-validation');
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
</body>
</html>