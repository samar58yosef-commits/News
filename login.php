<?php
session_start();
require_once 'db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

$errors = [];
$email = '';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';

    if ($email === '') {
        $errors[] = "البريد الإلكتروني مطلوب.";
    }

    if ($password === '') {
        $errors[] = "كلمة المرور مطلوبة.";
    }

    if (!$errors) {
        $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            $stmt->bind_result($id, $name, $hashed_password);
            $stmt->fetch();

            if (password_verify($password, $hashed_password)) {
                $_SESSION["user_id"] = $id;
                $_SESSION["user_name"] = $name;
                $_SESSION["login"] = true;

                header("Location: dashboard.php");
                exit;
            } else {
                $errors[] = "كلمة المرور غير صحيحة.";
            }
        } else {
            $errors[] = "لا يوجد حساب بهذا البريد الإلكتروني.";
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
    <title>تسجيل الدخول</title>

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

        .login-card {
            width: 100%;
            max-width: 460px;
            background: rgba(255, 255, 255, 0.97);
            border-radius: 24px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(135deg, #0f766e, #14b8a6);
            color: #fff;
            text-align: center;
            padding: 2rem 1.5rem;
        }

        .login-icon {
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

        .login-header h1 {
            font-size: 1.7rem;
            font-weight: 800;
            margin-bottom: 0.4rem;
        }

        .login-header p {
            font-size: 0.95rem;
            opacity: 0.95;
        }

        .login-body {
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
            margin-bottom: 1.2rem;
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

        .helper-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 0.35rem;
            flex-wrap: wrap;
        }

        .helper-link {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.92rem;
            font-weight: 600;
        }

        .helper-link:hover {
            color: #0b5e58;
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
            .login-header {
                padding: 1.6rem 1rem;
            }

            .login-body {
                padding: 1.25rem;
            }

            .login-header h1 {
                font-size: 1.45rem;
            }

            .login-icon {
                width: 68px;
                height: 68px;
                font-size: 1.7rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <div class="login-icon">
                <i class="fas fa-user-shield"></i>
            </div>
            <h1>تسجيل الدخول</h1>
            <p>أدخل بياناتك للوصول إلى لوحة التحكم</p>
        </div>

        <div class="login-body">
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
                    <label for="email" class="form-label">البريد الإلكتروني</label>
                    <div class="input-wrap">
                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-input"
                            placeholder="example@domain.com"
                            required
                            autocomplete="email"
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
                            required
                            autocomplete="current-password">
                        <i class="fas fa-lock input-icon"></i>
                    </div>

                    <div class="helper-row">
                        <span></span>
                        <a href="forgot-password.php" class="helper-link">نسيت كلمة المرور؟</a>
                    </div>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>دخول</span>
                </button>
            </form>

            <div class="bottom-link">
                لا تملك حسابًا؟
                <a href="register.php">إنشاء حساب جديد</a>
            </div>
        </div>
    </div>
</body>
</html>