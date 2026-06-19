<?php
// index.php - الصفحة الرئيسية للبوابة الأكاديمية وبوابة تسجيل الدخول
require_once 'config/db.php';

// إذا كان المستخدم مسجلاً دخوله بالفعل، نقوم بتوجيهه للوحة المناسبة
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit;
    } else if ($_SESSION['role'] === 'student') {
        header("Location: student/dashboard.php");
        exit;
    }
}

$error_msg = "";

// معالجة طلب تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error_msg = "الرجاء إدخال اسم المستخدم وكلمة المرور.";
    } else {
        // الاستعلام عن حساب المستخدم باستخدام Prepared Statements لمنع SQL Injection
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // نجاح عملية التحقق من الهوية (Authentication)
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];

            if ($user['role'] === 'student') {
                // جلب بيانات الطالب المقترنة بحساب المستخدم
                $studentStmt = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
                $studentStmt->execute([$user['id']]);
                $student = $studentStmt->fetch();

                if ($student) {
                    $_SESSION['student_id'] = $student['id'];
                    $_SESSION['student_number'] = $student['student_number'];
                    $_SESSION['student_name'] = $student['first_name'] . ' ' . $student['last_name'];
                }
                header("Location: student/dashboard.php");
                exit;
            } else {
                // المسؤول (Admin)
                $_SESSION['admin_name'] = 'مدير النظام الأكاديمي';
                header("Location: admin/dashboard.php");
                exit;
            }
        } else {
            $error_msg = "اسم المستخدم أو كلمة المرور غير صحيحة.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>البوابة الأكاديمية | تسجيل الدخول</title>
    <!-- ملفات التنسيق والأيقونات -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- شريط التنقل العلوي -->
    <nav class="navbar glass-panel">
        <div class="logo">
            <i class="fa-solid fa-graduation-cap"></i>
            <span> البوابة الأكاديمية الي كلية العلوم التنموية و التكنلوجية</span>
        </div>
        <div class="nav-actions">
            <button id="theme-toggle" class="btn-icon">
                <i class="fas fa-moon"></i>
            </button>
        </div>
    </nav>

    <!-- محتوى الصفحة الرئيسي -->
    <div class="hero-container">
        <div class="hero-text">
            <h1>مرحباً بك في البوابة الأكاديمية الي كلية العلوم التنموية و التكنلوجية</h1>
            <p>
                نظام ويب متكامل يهدف إلى تسهيل العمليات الأكاديمية لطلاب الجامعة وأعضاء الهيئة الإدارية. يتيح لك النظام تسجيل المواد الدراسية، متابعة سجلات الحضور، واستخراج ومتابعة نتائج الامتحانات إلكترونياً وبكل سهولة وأمان.
            </p>
            <div class="hero-buttons">
                <a href="#login-form-card" class="btn-primary">
                    <i class="fas fa-sign-in-alt"></i> ابدأ الآن
                </a>
            </div>
        </div>

        <!-- بطاقة تسجيل الدخول -->
        <div id="login-form-card" class="auth-card glass-panel">
            <div class="auth-header">
                <h2>تسجيل الدخول</h2>
                <p>الرجاء إدخال بياناتك الأكاديمية للولوج إلى البوابة</p>
            </div>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error_msg); ?></span>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST" autocomplete="off">
                <div class="form-group">
                    <label class="form-label" for="username">اسم المستخدم</label>
                    <div class="input-container">
                        <i class="fas fa-user"></i>
                        <input class="form-input" type="text" id="username" name="username" placeholder="مثال: student أو admin" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">كلمة المرور</label>
                    <div class="input-container">
                        <i class="fas fa-lock"></i>
                        <input class="form-input" type="password" id="password" name="password" placeholder="••••••••" required>
                        <i class="fas fa-eye toggle-password" data-target="password"></i>
                    </div>
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 1rem;">
                    <i class="fas fa-sign-in-alt"></i> دخول آمن
                </button>
            </form>

            <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem;">
                <span style="color: var(--text-secondary);">ليس لديك حساب طالب؟</span>
                <a href="auth/register.php" style="color: var(--primary); font-weight: 600; margin-right: 5px;">سجل الآن مجاناً</a>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; 2026 البوابة الأكاديمية الذكية للطلاب. جميع الحقوق محفوظة.</p>
    </footer>

    <!-- ملفات الجافا سكريبت -->
    <script src="assets/js/main.js"></script>
</body>
</html>
