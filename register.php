<?php
session_start();
require_once 'db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

$errors = [];
$name = '';
$email = '';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';
    $confirm_password = $_POST["confirm_password"] ?? '';

    if ($name === '' || $email === '' || $password === '' || $confirm_password === '') {
        $errors[] = "جميع الحقول مطلوبة.";
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "البريد الإلكتروني غير صالح.";
    }

    if ($password !== '' && strlen($password) < 6) {
        $errors[] = "كلمة المرور يجب أن تكون 6 أحرف على الأقل.";
    }

    if ($password !== '' && $confirm_password !== '' && $password !== $confirm_password) {
        $errors[] = "كلمتا المرور غير متطابقتين.";
    }

    if (!$errors) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = "هذا البريد مستخدم مسبقًا.";
        }

        $stmt->close();
    }

    if (!$errors) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $hashed_password);

        if ($stmt->execute()) {
            $_SESSION["user_id"] = $stmt->insert_id;
            $_SESSION["user_name"] = $name;
            $_SESSION["login"] = true;

            header("Location: dashboard.php");
            exit;
        } else {
            $errors[] = "حدث خطأ أثناء إنشاء الحساب.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب جديد</title>

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #0f766e;
            --primary-light: #14b8a6;
            --bg: #f4f7fb;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #dbe1e8;
            --danger-bg: #fef2f2;
            --danger-border: #fecaca;
            --danger-text: #b91c1c;
            --shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background:
                radial-gradient(circle at top right, rgba(20, 184, 166, 0.10), transparent 25%),
                linear-gradient(180deg, #f8fafc, #eef5f7);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: var(--text);
        }

        .register-card {
            width: 100%;
            max-width: 500px;
            background: rgba(255, 255, 255, 0.97);
            border-radius: 24px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .register-header {
            background: linear-gradient(135deg, #0f766e, #14b8a6);
            color: #fff;
            text-align: center;
            padding: 2rem 1.5rem;
        }

        .register-icon {
            width: 78px;
            height: 78px;
            margin: 0 auto 1rem;
            border-radius: 20px;
            background: rgba(255,255,255,0.16);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }

        .register-header h1 {
            font-size: 1.7rem;
            font-weight: 800;
            margin-bottom: 0.4rem;
        }

        .register-header p {
            font-size: 0.95rem;
            opacity: 0.95;
        }

        .register-body {
            padding: 2rem;
        }

        .error-box {
            background: var(--danger-bg);
            border: 1px solid var(--danger-border);
            color: var(--danger-text);
            border-radius: 16px;
            padding: 1rem;
            margin-bottom: 1.25rem;
        }

        .error-box ul {
            margin: 0;
            padding-right: 1.2rem;
        }

        .error-box li {
            margin-bottom: 0.35rem;
        }

        .error-box li:last-child {
            margin-bottom: 0;
        }

        .form-group {
            margin-bottom: 1.15rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.55rem;
            font-weight: 700;
            color: #111827;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1rem;
        }

        .form-input {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 0.95rem 2.8rem 0.95rem 1rem;
            font-size: 1rem;
            font-family: 'Cairo', sans-serif;
            outline: none;
            transition: 0.25s ease;
            background: #fff;
            color: var(--text);
        }

        .form-input:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 0.2rem rgba(20, 184, 166, 0.14);
        }

        .helper-text {
            color: var(--muted);
            font-size: 0.88rem;
            margin-top: 0.45rem;
        }

        .submit-btn {
            width: 100%;
            border: none;
            border-radius: 14px;
            padding: 1rem;
            background: linear-gradient(135deg, #0f766e, #14b8a6);
            color: #fff;
            font-size: 1rem;
            font-weight: 800;
            font-family: 'Cairo', sans-serif;
            cursor: pointer;
            transition: 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 1.5rem;
        }

        .submit-btn:hover {
            opacity: 0.96;
            transform: translateY(-2px);
        }

        .bottom-link {
            text-align: center;
            margin-top: 1.5rem;
            color: var(--muted);
            font-size: 0.95rem;
        }

        .bottom-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            margin-right: 6px;
        }

        .bottom-link a:hover {
            color: #0b5e58;
        }

        @media (max-width: 576px) {
            .register-header {
                padding: 1.6rem 1rem;
            }

            .register-body {
                padding: 1.25rem;
            }

            .register-header h1 {
                font-size: 1.45rem;
            }

            .register-icon {
                width: 68px;
                height: 68px;
                font-size: 1.7rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="register-header">
            <div class="register-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <h1>إنشاء حساب جديد</h1>
            <p>أدخل بياناتك لإنشاء حسابك والبدء مباشرة</p>
        </div>

        <div class="register-body">
            <?php if (!empty($errors)): ?>
                <div class="error-box">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="form-group">
                    <label for="name" class="form-label">الاسم الكامل</label>
                    <div class="input-wrap">
                        <input
                            type="text"
                            name="name"
                            id="name"
                            class="form-input"
                            placeholder="أدخل اسمك الكامل"
                            required
                            value="<?= e($name) ?>">
                        <i class="fas fa-user input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">البريد الإلكتروني</label>
                    <div class="input-wrap">
                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-input"
                            placeholder="example@domain.com"
                            required
                            value="<?= e($email) ?>">
                        <i class="fas fa-envelope input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">كلمة المرور</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-input"
                            placeholder="أدخل كلمة المرور"
                            required>
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                    <div class="helper-text">يجب أن تكون 6 أحرف على الأقل.</div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            name="confirm_password"
                            id="confirm_password"
                            class="form-input"
                            placeholder="أعد إدخال كلمة المرور"
                            required>
                        <i class="fas fa-lock-open input-icon"></i>
                    </div>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="fas fa-check-circle"></i>
                    <span>إنشاء الحساب</span>
                </button>
            </form>

            <div class="bottom-link">
                لديك حساب بالفعل؟
                <a href="login.php">تسجيل الدخول</a>
            </div>
        </div>
    </div>
</body>
</html>