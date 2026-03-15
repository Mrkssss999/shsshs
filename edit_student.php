<?php
declare(strict_types=1);

require __DIR__ . '/config/auth.php';
require __DIR__ . '/config/db.php';
require __DIR__ . '/helpers/functions.php';

$adminName = $_SESSION['admin_name'] ?? 'Admin';
$error = '';
$id = (int)($_GET['id'] ?? 0);

$allowedYearLevels = [
    '1st Year',
    '2nd Year',
    '3rd Year',
    '4th Year',
    '5th Year',
];

if ($id <= 0) {
    setFlash('students', 'Invalid student ID.', 'danger');
    header('Location: manage_students.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, student_no, first_name, last_name, year_level FROM students WHERE id = ?');
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('students', 'Student record not found.', 'danger');
    header('Location: manage_students.php');
    exit;
}

$form = [
    'student_no' => (string)($student['student_no'] ?? ''),
    'first_name' => (string)($student['first_name'] ?? ''),
    'last_name' => (string)($student['last_name'] ?? ''),
    'year_level' => (string)($student['year_level'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['student_no'] = trim((string)($_POST['student_no'] ?? ''));
    $form['first_name'] = trim((string)($_POST['first_name'] ?? ''));
    $form['last_name'] = trim((string)($_POST['last_name'] ?? ''));
    $form['year_level'] = trim((string)($_POST['year_level'] ?? ''));

    if (
        $form['student_no'] === '' ||
        $form['first_name'] === '' ||
        $form['last_name'] === '' ||
        $form['year_level'] === ''
    ) {
        $error = 'All fields are required.';
    } elseif (!preg_match('/^[0-9]{4,20}$/', $form['student_no'])) {
        $error = 'School ID must contain numbers only and must be 4 to 20 digits.';
    } elseif (!preg_match("/^[a-zA-ZÑñ' -]+$/", $form['first_name'])) {
        $error = 'First name must contain letters only.';
    } elseif (!preg_match("/^[a-zA-ZÑñ' -]+$/", $form['last_name'])) {
        $error = 'Last name must contain letters only.';
    } elseif (!in_array($form['year_level'], $allowedYearLevels, true)) {
        $error = 'Please select a valid year level.';
    } else {
        try {
            $check = $pdo->prepare('SELECT COUNT(*) AS c FROM students WHERE student_no = ? AND id <> ?');
            $check->execute([$form['student_no'], $id]);
            $result = $check->fetch();
            $exists = (int)($result['c'] ?? 0) > 0;

            if ($exists) {
                $error = 'That school ID is already assigned to another student.';
            } else {
                $update = $pdo->prepare('
                    UPDATE students
                    SET student_no = ?, first_name = ?, last_name = ?, year_level = ?
                    WHERE id = ?
                ');

                $update->execute([
                    $form['student_no'],
                    $form['first_name'],
                    $form['last_name'],
                    $form['year_level'],
                    $id,
                ]);

                setFlash('students', 'Student record updated successfully.', 'success');
                header('Location: manage_students.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Unable to update the student right now: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Student</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/styles.css?v=3" rel="stylesheet">
  <style>
    .form-page {
      min-height: 100vh;
      background: var(--bg-app);
      padding: 32px 20px;
    }

    .form-shell {
      max-width: 1100px;
      margin: 0 auto;
    }

    .form-topbar {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 16px;
      margin-bottom: 24px;
      flex-wrap: wrap;
    }

    .form-page-title {
      margin: 0;
      font-size: 2rem;
      font-weight: 800;
      color: var(--text-highest);
    }

    .form-page-subtitle {
      margin-top: 8px;
      color: var(--text-secondary);
      font-size: 1.05rem;
    }

    .form-top-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .form-card {
      max-width: 980px;
      border: 1px solid var(--border-main) !important;
      border-radius: 28px !important;
      box-shadow: var(--shadow-card) !important;
      background: var(--bg-card) !important;
    }

    .admin-pill {
      background: var(--bg-card);
      color: var(--text-dark);
      border: 1px solid var(--border-main);
      border-radius: 999px;
      padding: 10px 16px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .btn-back-students {
      background: var(--bg-card);
      color: var(--text-dark);
      border: 1px solid var(--border-main);
      border-radius: 14px;
      padding: 10px 16px;
      font-weight: 500;
    }

    .btn-back-students:hover {
      background: var(--color-primary-bg-subtle);
      color: var(--color-primary-dark);
      border-color: var(--color-primary-lightest);
    }

    .btn-cancel-neutral {
      background: var(--bg-card);
      color: var(--text-secondary);
      border: 1px solid var(--border-main);
      border-radius: 14px;
      padding: 10px 18px;
      font-weight: 500;
    }

    .btn-cancel-neutral:hover {
      background: var(--border-light);
      color: var(--text-dark);
      border-color: var(--border-main);
    }

    .input-label {
      font-weight: 700;
      color: var(--text-highest);
      margin-bottom: 8px;
    }

    .form-control,
    .form-select {
      min-height: 48px;
      border-radius: 14px !important;
      border: 1px solid var(--border-main) !important;
      color: var(--text-dark) !important;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: var(--color-primary-light) !important;
      box-shadow: 0 0 0 0.18rem rgba(168, 85, 247, 0.15) !important;
    }

    @media (max-width: 768px) {
      .form-page-title {
        font-size: 1.7rem;
      }
    }
  </style>
</head>
<body>
  <main class="form-page">
    <div class="form-shell">
      <div class="form-topbar">
        <div>
          <h1 class="form-page-title">Edit Student</h1>
          <div class="form-page-subtitle">Update college student information and keep the School ID unique.</div>
        </div>

        <div class="form-top-actions">
          <span class="admin-pill">
            <i class="bi bi-person-circle"></i>
            <?php echo e($adminName); ?>
          </span>
          <a href="manage_students.php" class="btn btn-back-students">
            <i class="bi bi-arrow-left"></i> Back to Students
          </a>
        </div>
      </div>

      <div class="card form-card">
        <div class="card-body p-4 p-lg-5">
          <h3 class="mb-2" style="font-weight:800; color:var(--text-highest);">Edit Student Record</h3>
          <div class="mb-4" style="color:var(--text-secondary);">Student ID #<?php echo (int)$id; ?></div>

          <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo e($error); ?></div>
          <?php endif; ?>

          <form method="post" class="row g-3" autocomplete="off">
            <div class="col-12 col-md-6">
              <label class="form-label input-label">School ID</label>
              <input
                type="text"
                name="student_no"
                class="form-control"
                value="<?php echo e($form['student_no']); ?>"
                maxlength="20"
                required
              >
            </div>

            <div class="col-12 col-md-6">
              <label class="form-label input-label">Year Level</label>
              <select name="year_level" class="form-select" required>
                <option value="">Select Year Level</option>
                <?php foreach ($allowedYearLevels as $level): ?>
                  <option value="<?php echo e($level); ?>" <?php echo $form['year_level'] === $level ? 'selected' : ''; ?>>
                    <?php echo e($level); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12 col-md-6">
              <label class="form-label input-label">First Name</label>
              <input
                type="text"
                name="first_name"
                class="form-control"
                value="<?php echo e($form['first_name']); ?>"
                maxlength="100"
                required
              >
            </div>

            <div class="col-12 col-md-6">
              <label class="form-label input-label">Last Name</label>
              <input
                type="text"
                name="last_name"
                class="form-control"
                value="<?php echo e($form['last_name']); ?>"
                maxlength="100"
                required
              >
            </div>

            <div class="col-12 d-flex gap-2 pt-3 flex-wrap">
              <button type="submit" class="btn btn-brand">
                <i class="bi bi-check2-square"></i> Update Student
              </button>
              <a href="manage_students.php" class="btn btn-cancel-neutral">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>
</body>
</html>