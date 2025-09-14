<?php
// بدء الجلسة لحفظ الرسائل
session_start();

// مصفوفة المنتجات (مبدئياً فيها منتجين)
$products = [
    [
        "id" => 1,
        "name" => "Laptop",
        "description" => "Powerful gaming laptop",
        "price" => 1500,
        "category" => "Electronics"
    ],
    [
        "id" => 2,
        "name" => "T-Shirt",
        "description" => "Cotton T-shirt with logo",
        "price" => 20,
        "category" => "Clothing"
    ]
];

// مصفوفة الأخطاء
$errors = [];
$submittedData = [
    "name" => "",
    "description" => "",
    "price" => "",
    "category" => ""
];

// معالجة الفورم
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // تنظيف وإسناد البيانات
    $submittedData["name"] = trim($_POST["name"] ?? "");
    $submittedData["description"] = trim($_POST["description"] ?? "");
    $submittedData["price"] = trim($_POST["price"] ?? "");
    $submittedData["category"] = trim($_POST["category"] ?? "");

    // التحقق من الحقول
    if ($submittedData["name"] === "") {
        $errors["name"] = "Product name is required.";
    }
    if ($submittedData["description"] === "") {
        $errors["description"] = "Description is required.";
    }
    if ($submittedData["price"] === "" || !is_numeric($submittedData["price"]) || $submittedData["price"] <= 0) {
        $errors["price"] = "Price must be a positive number.";
    }
    if ($submittedData["category"] === "") {
        $errors["category"] = "Please select a category.";
    }

    // إذا لا يوجد أخطاء → أضف المنتج
    if (empty($errors)) {
        $newId = count($products) + 1;
        $products[] = [
            "id" => $newId,
            "name" => htmlspecialchars($submittedData["name"]),
            "description" => htmlspecialchars($submittedData["description"]),
            "price" => (float) $submittedData["price"],
            "category" => htmlspecialchars($submittedData["category"])
        ];

        $_SESSION["success"] = "Product added successfully!";
        $submittedData = ["name" => "", "description" => "", "price" => "", "category" => ""];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>PHP Product Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container mt-5">
        <h1 class="mb-4 text-center">Product Inventory</h1>

        <!-- رسائل التنبيه -->
        <?php if (!empty($_SESSION["success"])): ?>
        <div class="alert alert-success">
            <?= $_SESSION["success"]; unset($_SESSION["success"]); ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">Please fix the errors below.</div>
        <?php endif; ?>

        <!-- جدول عرض المنتجات -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">Product List</div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Price ($)</th>
                            <th>Category</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td>
                                <?= $product["id"] ?>
                            </td>
                            <td>
                                <?= $product["name"] ?>
                            </td>
                            <td>
                                <?= $product["description"] ?>
                            </td>
                            <td>
                                <?= number_format($product["price"], 2) ?>
                            </td>
                            <td>
                                <?= $product["category"] ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- فورم إضافة منتج -->
        <div class="card">
            <div class="card-header bg-success text-white">Add Product</div>
            <div class="card-body">
                <form method="post" novalidate>
                    <!-- Name -->
                    <div class="mb-3">
                        <label class="form-label">Product Name</label>
                        <input type="text" name="name" class="form-control <?= isset($errors[" name"]) ? "is-invalid"
                            : "" ?>" value="
                        <?= htmlspecialchars($submittedData["name"]) ?>">
                        <?php if (isset($errors["name"])): ?>
                        <div class="invalid-feedback">
                            <?= $errors["name"] ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control <?= isset($errors[" description"])
                            ? "is-invalid" : "" ?>"><?= htmlspecialchars($submittedData["description"]) ?></textarea>
                        <?php if (isset($errors["description"])): ?>
                        <div class="invalid-feedback">
                            <?= $errors["description"] ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Price -->
                    <div class="mb-3">
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" name="price" class="form-control <?= isset($errors[" price"])
                            ? "is-invalid" : "" ?>" value="
                        <?= htmlspecialchars($submittedData["price"]) ?>">
                        <?php if (isset($errors["price"])): ?>
                        <div class="invalid-feedback">
                            <?= $errors["price"] ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Category -->
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select <?= isset($errors[" category"]) ? "is-invalid" : ""
                            ?>">
                            <option value="">Select...</option>
                            <?php
                        $categories = ["Electronics", "Clothing", "Food", "Books"];
                        foreach ($categories as $cat): ?>
                            <option value="<?= $cat ?>" <?=$submittedData["category"]===$cat ? "selected" : "" ?>>
                                <?= $cat ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors["category"])): ?>
                        <div class="invalid-feedback">
                            <?= $errors["category"] ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-success">Add Product</button>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>