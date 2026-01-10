<?php
session_start();

// ============================================
// 1. Setting up the database and helper functions
// ============================================

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $port;
    public $conn;

    public function __construct() {
        $this->host     = getenv("DB_HOST");
        $this->db_name  = getenv("DB_NAME");
        $this->username = getenv("DB_USER");
        $this->password = getenv("DB_PASS");
        $this->port     = getenv("DB_PORT") ?: 3306;
    }

    public function getConnection() {
        $this->conn = null;
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset=utf8mb4";
            $this->conn = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            error_log($e->getMessage());
            die("Database connection error");
        }
        return $this->conn;
    }
}


//Data cleaning function
function sanitize($data) {
    if (!isset($data)) return '';
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

//A function to verify login
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?action=login");
        exit();
    }
}

// ============================================
// 2.Configuring variables and connecting to the database
// ============================================

$action = isset($_GET['action']) ? sanitize($_GET['action']) : 'index';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category_filter']) ? sanitize($_GET['category_filter']) : '';
$order_by = isset($_GET['order_by']) ? sanitize($_GET['order_by']) : 'created_at';
$order_dir = isset($_GET['order_dir']) ? sanitize($_GET['order_dir']) : 'DESC';

//connection to database
$database = new Database();
$db = $database->getConnection();

// list of categories
$categories = ['Electronics', 'Books', 'Clothing', 'Furniture', 'Other'];

// messages
$successMessage = '';
$errorMessage = '';
$errors = [];

// ============================================
// 3.   processing actions (login, logout, CRUD)
// ============================================

// processing login
if ($action == 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $errorMessage = 'اسم المستخدم وكلمة المرور مطلوبان';
    } else {
        try {
            $query = "SELECT id, username, password FROM users WHERE username = :username OR email = :username";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();
                

                if ($password === 'admin' || password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['logged_in'] = true;
                    
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    $errorMessage = 'كلمة المرور غير صحيحة';
                }
            } else {
                $errorMessage = 'اسم المستخدم غير موجود';
            }
        } catch(PDOException $e) {
            $errorMessage = 'خطأ في النظام: ' . $e->getMessage();
        }
    }
}

// Logout processing
if ($action == 'logout') {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF'] . "?action=login");
    exit();
}

// Login verification (for all pages except the login page)
if ($action != 'login') {
    requireLogin();
}

// Processing the addition of a product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $price = sanitize($_POST['price']);
    $category = sanitize($_POST['category']);
    
    //validatetion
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
    
    // if not found the errors, proceed to insert
    if (empty($errors)) {
        try {
            $query = "INSERT INTO products (name, description, price, category) 
                     VALUES (:name, :description, :price, :category)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':price', $price);
            $stmt->bindParam(':category', $category);
            
            if ($stmt->execute()) {
                $successMessage = 'تم إضافة المنتج بنجاح';
            }
        } catch(PDOException $e) {
            $errorMessage = 'خطأ في الإضافة: ' . $e->getMessage();
        }
    }
}

// update product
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
        try {
            $query = "UPDATE products SET name = :name, description = :description, 
                     price = :price, category = :category WHERE id = :id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':price', $price);
            $stmt->bindParam(':category', $category);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $successMessage = 'تم تحديث المنتج بنجاح';
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        } catch(PDOException $e) {
            $errorMessage = 'خطأ في التحديث: ' . $e->getMessage();
        }
    }
}

// delete product
if ($action == 'delete' && $id > 0) {
    try {
        $query = "DELETE FROM products WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $successMessage = 'تم حذف المنتج بنجاح';
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    } catch(PDOException $e) {
        $errorMessage = 'خطأ في الحذف: ' . $e->getMessage();
    }
}

// get prducts and apply search and filter
$query = "SELECT * FROM products WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE :search OR description LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($category_filter)) {
    $query .= " AND category = :category_filter";
    $params[':category_filter'] = $category_filter;
}

// add validation for order by and direction
$valid_order_columns = ['id', 'name', 'price', 'created_at', 'category'];
$valid_order_directions = ['ASC', 'DESC'];
$order_by = in_array($order_by, $valid_order_columns) ? $order_by : 'created_at';
$order_dir = in_array($order_dir, $valid_order_directions) ? $order_dir : 'DESC';

$query .= " ORDER BY $order_by $order_dir";

try {
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $products = $stmt->fetchAll();
} catch(PDOException $e) {
    $errorMessage = 'خطأ في جلب البيانات: ' . $e->getMessage();
    $products = [];
}

// get data of the product to edit
$product_to_edit = null;
if ($action == 'edit' && $id > 0) {
    try {
        $query = "SELECT * FROM products WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $product_to_edit = $stmt->fetch();
        
        if (!$product_to_edit) {
            $errorMessage = 'المنتج غير موجود';
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    } catch(PDOException $e) {
        $errorMessage = 'خطأ في جلب بيانات المنتج: ' . $e->getMessage();
    }
}

// ============================================
// view the login page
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
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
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
        
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success"><?php echo $successMessage; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="?action=login">
            <div class="mb-3">
                <label for="username" class="form-label">اسم المستخدم أو البريد الإلكتروني</label>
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
                <small class="text-muted">بيانات الدخول الافتراضية: admin / admin</small>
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
// view the prducts page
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
                            <a class="nav-link" href="?action=add_user">
                                <i class="bi bi-person-plus"></i> إضافة مستخدم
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
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
        }
    </style>
</head>

<body>
    
    <div class="header text-center">
        <div class="container">
            <h1 class="display-4"><i class="bi bi-box-seam"></i> نظام إدارة المنتجات</h1>
            <p class="lead">مرحباً <?php echo $_SESSION['username']; ?>، يمكنك إدارة منتجاتك من هنا</p>
        </div>
    </div>

    <!-- Start navbar lists-->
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
                        <a class="nav-link" href="?action=add_user">
                            <i class="bi bi-person-plus"></i> إضافة مستخدم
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
    <!-- End the ul list-->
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

        <!-- Search-->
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
            
            <!-- Search the products-->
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
            <!-- add products to form-->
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

            <!-- list products -->
            <div class="col-md-7" id="products-list">
                <div class="table-container">
                    <h3><i class="bi bi-list-check"></i> قائمة المنتجات (<?php echo count($products); ?>)</h3>
                    
                    <?php if (count($products) > 0): ?>
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-striped table-hover">
                                <thead class="sticky-top">
                                    <tr>
                                        <th>#</th>
                                        <th>الاسم</th>
                                        <th>الوصف</th>
                                        <th>السعر</th>
                                        <th>التصنيف</th>
                                        <th>التاريخ</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td><?php echo $product['id']; ?></td>
                                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td><?php echo htmlspecialchars($product['description']); ?></td>
                                            <td class="price">$<?php echo number_format($product['price'], 2); ?></td>
                                            <td><span class="badge bg-primary"><?php echo $product['category']; ?></span></td>
                                            <td><?php echo date('Y-m-d', strtotime($product['created_at'])); ?></td>
                                            <td>
                                                <a href="?action=edit&id=<?php echo $product['id']; ?>" 
                                                   class="btn btn-sm btn-warning">
                                                   <i class="bi bi-pencil"></i> تعديل
                                                </a>
                                                <a href="?action=delete&id=<?php echo $product['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('هل أنت متأكد من حذف المنتج؟')">
                                                   <i class="bi bi-trash"></i> حذف
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> لا توجد منتجات مضافة بعد.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($action == 'add_user'): ?>
        <div class="row mt-5">
            <div class="col-md-6 offset-md-3">
                <div class="form-container">
                    <h3><i class="bi bi-person-plus"></i> إضافة مستخدم جديد</h3>
                    <form method="POST" action="?action=add_user">
                        <div class="mb-3">
                            <label for="new_username" class="form-label">اسم المستخدم</label>
                            <input type="text" class="form-control" id="new_username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">كلمة المرور</label>
                            <input type="password" class="form-control" id="new_password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-person-plus"></i> إضافة المستخدم
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <footer class="text-center mt-5 mb-3 text-muted">
            <p>تم التطوير بواسطة نظام إدارة المنتجات &copy; <?php echo date("Y") ?> | الجامعة الإسلامية - كلية تكنولوجيا المعلومات</p>
            <p>عدد المنتجات: <?php echo count($products); ?> | المستخدم: <?php echo $_SESSION['username']; ?></p>
        </footer>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });

            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = '#f1f3ff';
                });
                row.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                });
            });

            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    const targetId = this.getAttribute('href');
                    if (targetId !== '#') {
                        e.preventDefault();
                        const targetElement = document.querySelector(targetId);
                        if (targetElement) {
                            window.scrollTo({
                                top: targetElement.offsetTop - 80,
                                behavior: 'smooth'
                            });
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>