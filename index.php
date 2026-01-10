<?php
session_start();

// ============================================
// 1. إعداد الدوال المساعدة وتهيئة الجلسات
// ============================================

// دالة التنظيف
function sanitize($data)
{
    if (!isset($data)) return '';
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// دالة للتحقق من تسجيل الدخول
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function requireLogin()
{
    if (!isLoggedIn()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?action=login");
        exit();
    }
}

// تهيئة تخزين المنتجات في الجلسة إذا لم تكن موجودة
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [];
    // إضافة بعض المنتجات الافتراضية للتجربة
    $_SESSION['products'][] = [
        'id' => 1,
        'name' => 'لابتوب ديل',
        'description' => 'لابتوب قوي للأعمال',
        'price' => 1200.99,
        'category' => 'Electronics',
        'created_at' => date('Y-m-d H:i:s')
    ];
    $_SESSION['products'][] = [
        'id' => 2,
        'name' => 'كتاب البرمجة',
        'description' => 'كتاب تعلم PHP للمبتدئين',
        'price' => 29.99,
        'category' => 'Books',
        'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
    ];
}

// ============================================
// 2. تهيئة المتغيرات
// ============================================

$action = isset($_GET['action']) ? sanitize($_GET['action']) : 'index';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category_filter']) ? sanitize($_GET['category_filter']) : '';
$order_by = isset($_GET['order_by']) ? sanitize($_GET['order_by']) : 'created_at';
$order_dir = isset($_GET['order_dir']) ? sanitize($_GET['order_dir']) : 'DESC';

// قائمة التصنيفات
$categories = ['Electronics', 'Books', 'Clothing', 'Furniture', 'Other'];

// الرسائل
$successMessage = '';
$errorMessage = '';
$errors = [];

// ============================================
// 3. معالجة الإجراءات (تسجيل الدخول، تسجيل الخروج، CRUD)
// ============================================

// معالجة تسجيل الدخول
if ($action == 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];

    // مستخدمين افتراضيين
    $users = [
        'admin' => ['password' => 'admin', 'id' => 1, 'username' => 'admin'],
        'user' => ['password' => 'user123', 'id' => 2, 'username' => 'user']
    ];

    if (empty($username) || empty($password)) {
        $errorMessage = 'اسم المستخدم وكلمة المرور مطلوبان';
    } else {
        if (isset($users[$username]) && $users[$username]['password'] === $password) {
            $_SESSION['user_id'] = $users[$username]['id'];
            $_SESSION['username'] = $users[$username]['username'];
            $_SESSION['logged_in'] = true;

            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $errorMessage = 'اسم المستخدم أو كلمة المرور غير صحيحة';
        }
    }
}

// معالجة تسجيل الخروج
if ($action == 'logout') {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF'] . "?action=login");
    exit();
}

// التحقق من تسجيل الدخول (لجميع الصفحات ما عدا صفحة تسجيل الدخول)
if ($action != 'login') {
    requireLogin();
}

// معالجة إضافة منتج
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = sanitize($_POST['price']);
    $category = sanitize($_POST['category']);

    // التحقق من الصحة
    if (empty($name)) {
        $errors['name'] = 'اسم المنتج مطلوب';
    } elseif (strlen($name) < 3) {
        $errors['name'] = 'اسم المنتج يجب أن يكون 3 أحرف على الأقل';
    }

    if (empty($description)) {
        $errors['description'] = 'وصف المنتج مطلوب';
    }

    if (empty($price)) {
        $errors['price'] = 'سعر المنتج مطلوب';
    } elseif (!is_numeric($price) || $price <= 0) {
        $errors['price'] = 'السعر يجب أن يكون رقمًا موجبًا';
    }

    if (empty($category)) {
        $errors['category'] = 'التصنيف مطلوب';
    } elseif (!in_array($category, $categories)) {
        $errors['category'] = 'التصنيف غير صالح';
    }

    // إذا لم توجد أخطاء، المتابعة للإضافة
    if (empty($errors)) {
        // إنشاء معرف جديد للمنتج
        $new_id = 1;
        if (!empty($_SESSION['products'])) {
            $ids = array_column($_SESSION['products'], 'id');
            $new_id = max($ids) + 1;
        }

        // إضافة المنتج إلى الجلسة
        $_SESSION['products'][] = [
            'id' => $new_id,
            'name' => $name,
            'description' => $description,
            'price' => floatval($price),
            'category' => $category,
            'created_at' => date('Y-m-d H:i:s')
        ];

        $successMessage = 'تم إضافة المنتج بنجاح';
    }
}

// تحديث المنتج
if ($action == 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = sanitize($_POST['price']);
    $category = sanitize($_POST['category']);

    // التحقق من الصحة
    if (empty($name)) $errors['name'] = 'اسم المنتج مطلوب';
    if (empty($description)) $errors['description'] = 'الوصف مطلوب';
    if (empty($price) || !is_numeric($price) || $price <= 0) $errors['price'] = 'السعر غير صالح';
    if (empty($category) || !in_array($category, $categories)) $errors['category'] = 'التصنيف غير صالح';

    if (empty($errors) && $id > 0) {
        // البحث عن المنتج وتحديثه
        foreach ($_SESSION['products'] as &$product) {
            if ($product['id'] == $id) {
                $product['name'] = $name;
                $product['description'] = $description;
                $product['price'] = floatval($price);
                $product['category'] = $category;
                break;
            }
        }

        $successMessage = 'تم تحديث المنتج بنجاح';
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// حذف المنتج
if ($action == 'delete' && $id > 0) {
    // البحث عن المنتج وحذفه
    foreach ($_SESSION['products'] as $key => $product) {
        if ($product['id'] == $id) {
            unset($_SESSION['products'][$key]);
            // إعادة ترتيب المفاتيح
            $_SESSION['products'] = array_values($_SESSION['products']);
            $successMessage = 'تم حذف المنتج بنجاح';
            break;
        }
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// جلب المنتجات وتطبيق البحث والتصفية
$filtered_products = $_SESSION['products'];

// تطبيق البحث
if (!empty($search)) {
    $filtered_products = array_filter($filtered_products, function ($product) use ($search) {
        return stripos($product['name'], $search) !== false ||
            stripos($product['description'], $search) !== false;
    });
}

// تطبيق التصفية حسب الفئة
if (!empty($category_filter)) {
    $filtered_products = array_filter($filtered_products, function ($product) use ($category_filter) {
        return $product['category'] == $category_filter;
    });
}

// تطبيق الترتيب
$valid_order_columns = ['id', 'name', 'price', 'created_at', 'category'];
$valid_order_directions = ['ASC', 'DESC'];
$order_by = in_array($order_by, $valid_order_columns) ? $order_by : 'created_at';
$order_dir = in_array($order_dir, $valid_order_directions) ? $order_dir : 'DESC';

usort($filtered_products, function ($a, $b) use ($order_by, $order_dir) {
    if ($order_dir == 'ASC') {
        return $a[$order_by] <=> $b[$order_by];
    } else {
        return $b[$order_by] <=> $a[$order_by];
    }
});

$products = array_values($filtered_products);

// جلب بيانات المنتج للتعديل
$product_to_edit = null;
if ($action == 'edit' && $id > 0) {
    foreach ($_SESSION['products'] as $product) {
        if ($product['id'] == $id) {
            $product_to_edit = $product;
            break;
        }
    }

    if (!$product_to_edit) {
        $errorMessage = 'المنتج غير موجود';
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// ============================================
// عرض صفحة تسجيل الدخول
// ============================================

if ($action == 'login' && !isLoggedIn()) {
?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>تسجيل الدخول - نظام إدارة المنتجات</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
        <style>
            body {
                background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
                height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .login-container {
                background: white;
                padding: 40px;
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
                width: 100%;
                max-width: 400px;
            }

            .logo {
                text-align: center;
                margin-bottom: 30px;
                color: #6a11cb;
            }
        </style>
    </head>

    <body>
        <div class="login-container">
            <div class="logo">
                <h2><i class="bi bi-box-seam"></i> نظام إدارة المنتجات</h2>
                <p class="text-muted">تسجيل الدخول للموظفين</p>
            </div>

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
            <?php endif; ?>

            <form method="POST" action="?action=login">
                <div class="mb-3">
                    <label for="username" class="form-label">اسم المستخدم</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">كلمة المرور</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-box-arrow-in-right"></i> تسجيل الدخول
                </button>

                <div class="mt-3 text-center">
                    <small class="text-muted">بيانات الدخول الافتراضية: admin / admin أو user / user123</small>
                </div>
            </form>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>

    </html>
<?php
    exit();
}

// ============================================
// عرض صفحة تعديل المنتج
// ============================================

if ($action == 'edit' && $product_to_edit) {
?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>تعديل المنتج - نظام إدارة المنتجات</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
        <style>
            body {
                background-color: #f8f9fa;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                padding-top: 20px;
            }

            .header {
                background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
                color: white;
                padding: 1rem 0;
                margin-bottom: 2rem;
                border-radius: 10px;
            }
        </style>
    </head>

    <body>
        <div class="container">
            <!-- شريط التنقل -->
            <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 rounded">
                <div class="container-fluid">
                    <a class="navbar-brand" href="?">
                        <i class="bi bi-box-seam"></i> نظام المنتجات
                    </a>
                    <div class="collapse navbar-collapse">
                        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                            <li class="nav-item">
                                <a class="nav-link" href="?">
                                    <i class="bi bi-house"></i> الرئيسية
                                </a>
                            </li>
                            <li class="nav-item">
                                <span class="nav-link text-info">
                                    <i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?>
                                </span>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-danger" href="?action=logout">
                                    <i class="bi bi-box-arrow-right"></i> تسجيل خروج
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            <div class="header text-center">
                <h1><i class="bi bi-pencil"></i> تعديل المنتج</h1>
            </div>

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <?php echo $errorMessage; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <?php echo $successMessage; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="?action=edit&id=<?php echo $id; ?>">
                                <div class="mb-3">
                                    <label for="name" class="form-label">اسم المنتج</label>
                                    <input type="text" class="form-control <?php echo isset($errors['name']) ? 'is-invalid' : ''; ?>"
                                        id="name" name="name"
                                        value="<?php echo isset($_POST['name']) ? $_POST['name'] : $product_to_edit['name']; ?>" required>
                                    <?php if (isset($errors['name'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['name']; ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">الوصف</label>
                                    <textarea class="form-control <?php echo isset($errors['description']) ? 'is-invalid' : ''; ?>"
                                        id="description" name="description" rows="3" required><?php echo isset($_POST['description']) ? $_POST['description'] : $product_to_edit['description']; ?></textarea>
                                    <?php if (isset($errors['description'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['description']; ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label for="price" class="form-label">السعر ($)</label>
                                    <input type="number" step="0.01" class="form-control <?php echo isset($errors['price']) ? 'is-invalid' : ''; ?>"
                                        id="price" name="price"
                                        value="<?php echo isset($_POST['price']) ? $_POST['price'] : $product_to_edit['price']; ?>" required>
                                    <?php if (isset($errors['price'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['price']; ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-3">
                                    <label for="category" class="form-label">التصنيف</label>
                                    <select class="form-select <?php echo isset($errors['category']) ? 'is-invalid' : ''; ?>"
                                        id="category" name="category" required>
                                        <option value="">اختر التصنيف</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat; ?>"
                                                <?php echo ((isset($_POST['category']) && $_POST['category'] == $cat) ||
                                                    (!isset($_POST['category']) && $product_to_edit['category'] == $cat)) ? 'selected' : ''; ?>>
                                                <?php echo $cat; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['category'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['category']; ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" name="update_product" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> تحديث المنتج
                                    </button>
                                    <a href="?" class="btn btn-secondary">
                                        <i class="bi bi-arrow-left"></i> رجوع
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>

    </html>
<?php
    exit();
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام إدارة المنتجات</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .header {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 10px 10px;
        }

        .product-card {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            margin-bottom: 20px;
            background: white;
            transition: transform 0.3s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }

        .table th {
            background-color: #6a11cb;
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2575fc 0%, #6a11cb 100%);
        }

        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .price {
            font-weight: bold;
            color: #28a745;
        }

        .category-badge {
            background-color: #6a11cb;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 5px;
            font-size: 0.8rem;
        }

        .table-responsive::-webkit-scrollbar {
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: #6a11cb;
            border-radius: 4px;
        }

        .search-box {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 1rem;
        }

        .info-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>

<body>

    <div class="header text-center">
        <div class="container">
            <h1 class="display-4"><i class="bi bi-box-seam"></i> نظام إدارة المنتجات</h1>
            <p class="lead">مرحباً <?php echo $_SESSION['username']; ?>، يمكنك إدارة منتجاتك من هنا</p>
            <div class="info-box">
                <i class="bi bi-info-circle"></i>
                هذا التطبيق يستخدم الجلسات للتخزين المؤقت. سيتم فقدان البيانات عند إغلاق المتصفح.
            </div>
        </div>
    </div>

    <!-- شريط التنقل -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="?">
                <i class="bi bi-box-seam"></i> نظام المنتجات
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" href="?">
                            <i class="bi bi-house"></i> الرئيسية
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#products-list">
                            <i class="bi bi-list-check"></i> جميع المنتجات
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#add-form">
                            <i class="bi bi-plus-circle"></i> إضافة منتج
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="searchDropdown" role="button"
                            data-bs-toggle="dropdown">
                            <i class="bi bi-search"></i> بحث وتصفية
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#search-section">بحث بسيط</a></li>
                            <li><a class="dropdown-item" href="#advanced-search">بحث متقدم</a></li>
                            <li><a class="dropdown-item" href="?order_by=price&order_dir=ASC">المنتجات الأرخص</a></li>
                            <li><a class="dropdown-item" href="?order_by=price&order_dir=DESC">المنتجات الأغلى</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-warning" href="?action=clear_session"
                            onclick="return confirm('هل تريد مسح جميع المنتجات؟ سيتم فقدان جميع البيانات.')">
                            <i class="bi bi-trash"></i> مسح الجميع
                        </a>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link text-info">
                            <i class="bi bi-person-circle"></i> <?php echo $_SESSION['username']; ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger" href="?action=logout"
                            onclick="return confirm('هل تريد تسجيل الخروج؟')">
                            <i class="bi bi-box-arrow-right"></i> تسجيل خروج
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- ============================================ -->
    <!-- نهاية القائمة -->
    <!-- ============================================ -->

    <div class="container">
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <?php echo $successMessage; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?php echo $errorMessage; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- إضافة إجراء لمسح الجلسة -->
        <?php
        if (isset($_GET['action']) && $_GET['action'] == 'clear_session') {
            $_SESSION['products'] = [];
            $successMessage = 'تم مسح جميع المنتجات بنجاح';
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
        ?>

        <!-- قسم البحث -->
        <div class="search-box" id="search-section">
            <h4><i class="bi bi-search"></i> بحث عن المنتجات</h4>
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search"
                        placeholder="ابحث بالاسم أو الوصف..." value="<?php echo $search; ?>">
                </div>

                <div class="col-md-3">
                    <select class="form-select" name="category_filter">
                        <option value="">جميع الفئات</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat; ?>"
                                <?php echo ($category_filter == $cat) ? 'selected' : ''; ?>>
                                <?php echo $cat; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <select class="form-select" name="order_by">
                        <option value="created_at" <?php echo ($order_by == 'created_at') ? 'selected' : ''; ?>>ترتيب حسب التاريخ</option>
                        <option value="name" <?php echo ($order_by == 'name') ? 'selected' : ''; ?>>ترتيب حسب الاسم</option>
                        <option value="price" <?php echo ($order_by == 'price') ? 'selected' : ''; ?>>ترتيب حسب السعر</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> بحث
                    </button>
                </div>
            </form>

            <!-- خيارات البحث المتقدمة -->
            <div class="mt-3" id="advanced-search">
                <a class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" href="#advancedOptions">
                    <i class="bi bi-filter"></i> خيارات متقدمة
                </a>
                <div class="collapse mt-2" id="advancedOptions">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <input type="number" class="form-control" name="min_price"
                                placeholder="الحد الأدنى للسعر" step="0.01">
                        </div>
                        <div class="col-md-3">
                            <input type="number" class="form-control" name="max_price"
                                placeholder="الحد الأقصى للسعر" step="0.01">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="order_dir">
                                <option value="DESC">تنازلي</option>
                                <option value="ASC">تصاعدي</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel"></i> تصفية
                            </button>
                        </div>
                        <div class="col-md-2">
                            <a href="?" class="btn btn-secondary">إعادة تعيين</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- نموذج إضافة المنتجات -->
            <div class="col-md-5" id="add-form">
                <div class="form-container">
                    <h3><i class="bi bi-plus-circle"></i> إضافة منتج جديد</h3>
                    <form method="POST" action="" novalidate>
                        <div class="mb-3">
                            <label for="name" class="form-label">اسم المنتج</label>
                            <input type="text" class="form-control <?php echo isset($errors['name']) ? 'is-invalid' : ''; ?>"
                                id="name" name="name"
                                value="<?php echo isset($_POST['name']) ? $_POST['name'] : ''; ?>">
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo $errors['name']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">وصف المنتج</label>
                            <textarea class="form-control <?php echo isset($errors['description']) ? 'is-invalid' : ''; ?>"
                                id="description" name="description" rows="3"><?php echo isset($_POST['description']) ? $_POST['description'] : ''; ?></textarea>
                            <?php if (isset($errors['description'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo $errors['description']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="price" class="form-label">سعر المنتج ($)</label>
                            <input type="number" step="0.01" class="form-control <?php echo isset($errors['price']) ? 'is-invalid' : ''; ?>"
                                id="price" name="price"
                                value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>">
                            <?php if (isset($errors['price'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo $errors['price']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="category" class="form-label">التصنيف</label>
                            <select class="form-select <?php echo isset($errors['category']) ? 'is-invalid' : ''; ?>"
                                id="category" name="category">
                                <option value="">اختر التصنيف</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category; ?>"
                                        <?php echo (isset($_POST['category']) && $_POST['category'] === $category) ? 'selected' : ''; ?>>
                                        <?php echo $category; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo $errors['category']; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" name="add_product" class="btn btn-primary w-100">
                            <i class="bi bi-plus-lg"></i> إضافة المنتج
                        </button>
                    </form>
                </div>
            </div>

            <!-- قائمة المنتجات -->
            <div class="col-md-7" id="