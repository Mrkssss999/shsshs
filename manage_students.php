<?php
declare(strict_types=1);

require __DIR__ . '/config/auth.php';
require __DIR__ . '/config/db.php';
require __DIR__ . '/helpers/functions.php';

$adminName = $_SESSION['admin_name'] ?? 'Admin';
$flash = getFlash('students');

function bindKeywordParams(PDOStatement $stmt, string $value): void
{
    $stmt->bindValue(':kw1', $value, PDO::PARAM_STR);
    $stmt->bindValue(':kw2', $value, PDO::PARAM_STR);
    $stmt->bindValue(':kw3', $value, PDO::PARAM_STR);
    $stmt->bindValue(':kw4', $value, PDO::PARAM_STR);
    $stmt->bindValue(':kw5', $value, PDO::PARAM_STR);
}

function buildPageUrl(int $pageNumber): string
{
    $params = [
        'keyword' => $_GET['keyword'] ?? '',
        'sort_by' => $_GET['sort_by'] ?? 'created_at',
        'sort_order' => $_GET['sort_order'] ?? 'DESC',
        'page' => $pageNumber,
    ];

    foreach ($params as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        }
    }

    return 'manage_students.php?' . http_build_query($params);
}

$keyword = trim((string)($_GET['keyword'] ?? ''));
$sortBy = trim((string)($_GET['sort_by'] ?? 'created_at'));
$sortOrder = strtoupper(trim((string)($_GET['sort_order'] ?? 'DESC')));
$page = (int)($_GET['page'] ?? 1);

if ($page < 1) {
    $page = 1;
}

$allowedSort = [
    'id' => 'id',
    'student_no' => 'student_no',
    'first_name' => 'first_name',
    'last_name' => 'last_name',
    'year_level' => 'year_level',
    'created_at' => 'created_at',
];

if (!array_key_exists($sortBy, $allowedSort)) {
    $sortBy = 'created_at';
}

if (!in_array($sortOrder, ['ASC', 'DESC'], true)) {
    $sortOrder = 'DESC';
}

$limit = 5;
$offset = ($page - 1) * $limit;

/* DELETE */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        try {
            $stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('students', 'Student record deleted successfully.', 'success');
        } catch (PDOException $e) {
            setFlash('students', 'Unable to delete the student record.', 'danger');
        }
    } else {
        setFlash('students', 'Invalid student ID.', 'danger');
    }

    header('Location: ' . buildPageUrl($page));
    exit;
}

/* TOTAL COUNT */
try {
    $stmtTotal = $pdo->query('SELECT COUNT(*) AS total FROM students');
    $totalStudents = (int)($stmtTotal->fetch()['total'] ?? 0);
} catch (PDOException $e) {
    $totalStudents = 0;
}

/* SEARCH FILTER */
$whereSql = '';
$searchValue = '';

if ($keyword !== '') {
    $searchValue = '%' . strtolower($keyword) . '%';
    $whereSql = "WHERE
        LOWER(CAST(student_no AS CHAR)) LIKE :kw1
        OR LOWER(COALESCE(first_name, '')) LIKE :kw2
        OR LOWER(COALESCE(last_name, '')) LIKE :kw3
        OR LOWER(CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, ''))) LIKE :kw4
        OR LOWER(COALESCE(year_level, '')) LIKE :kw5";
}

/* FILTERED COUNT */
try {
    $countSql = "SELECT COUNT(*) AS total FROM students $whereSql";
    $stmtCount = $pdo->prepare($countSql);

    if ($keyword !== '') {
        bindKeywordParams($stmtCount, $searchValue);
    }

    $stmtCount->execute();
    $filteredCount = (int)($stmtCount->fetch()['total'] ?? 0);
} catch (PDOException $e) {
    $filteredCount = 0;
}

$totalPages = max(1, (int)ceil($filteredCount / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

/* LIST QUERY */
$orderBy = $allowedSort[$sortBy] . ' ' . $sortOrder;

try {
    $sql = "
        SELECT id, student_no, first_name, last_name, year_level, created_at
        FROM students
        $whereSql
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);

    if ($keyword !== '') {
        bindKeywordParams($stmt, $searchValue);
    }

    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    $students = [];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Students</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/styles.css?v=6" rel="stylesheet">
  <style>
    .student-controls {
      display: grid;
      grid-template-columns: minmax(0, 1fr) auto;
      gap: 16px;
      align-items: stretch;
      margin-bottom: 24px;
    }

    .student-search-form {
      min-width: 0;
    }

    .student-search-group {
      display: flex;
      width: 100%;
      min-width: 0;
    }

    .student-search-input {
      min-width: 0;
      height: 56px;
      border-top-right-radius: 0 !important;
      border-bottom-right-radius: 0 !important;
    }

    .student-search-btn,
    .student-clear-btn {
      width: 60px;
      min-width: 60px;
      height: 56px;
      display: inline-flex !important;
      align-items: center;
      justify-content: center;
      padding: 0 !important;
      font-size: 1.15rem;
      border-radius: 0 !important;
    }

    .student-clear-btn {
      border-top-right-radius: 14px !important;
      border-bottom-right-radius: 14px !important;
    }

    .student-sort-form {
      display: flex;
      align-items: stretch;
      gap: 12px;
      flex-wrap: nowrap;
    }

    .student-sort-form .form-select,
    .student-sort-form .btn {
      height: 56px;
    }

    .student-sort-field {
      width: 220px;
      min-width: 220px;
    }

    .student-sort-order {
      width: 210px;
      min-width: 210px;
    }

    .student-sort-button {
      width: 130px;
      min-width: 130px;
    }

    .student-card-title {
      margin: 0;
      font-weight: 800;
      color: var(--text-highest);
    }

    .student-table thead th {
      color: var(--text-dark);
      font-weight: 700;
      border-bottom: 1px solid var(--border-main);
      padding-top: 14px;
      padding-bottom: 14px;
    }

    .student-table tbody td {
      vertical-align: middle;
      padding-top: 14px;
      padding-bottom: 14px;
      border-bottom: 1px solid var(--border-light);
    }

    .student-table tbody tr:last-child td {
      border-bottom: none;
    }

    .student-name {
      font-weight: 600;
      color: var(--text-highest);
    }

    .year-pill {
      display: inline-block;
      padding: 6px 12px;
      border-radius: 999px;
      background: var(--color-primary-bg-subtle);
      color: var(--color-primary-dark);
      border: 1px solid var(--color-primary-lightest);
      font-size: 0.85rem;
      font-weight: 600;
    }

    .action-wrap {
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      flex-wrap: wrap;
    }

    .delete-modal-content {
      border: 1px solid var(--border-main) !important;
      border-radius: 24px !important;
      overflow: hidden;
      box-shadow: 0 20px 50px rgba(15, 23, 42, 0.14);
    }

    .delete-modal-header {
      display: flex;
      align-items: center;
      gap: 14px;
      border-bottom: none !important;
      padding: 22px 22px 10px !important;
    }

    .delete-modal-icon {
      width: 52px;
      height: 52px;
      border-radius: 16px;
      background: var(--status-rejected-bg);
      color: var(--status-rejected-main);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1.4rem;
      flex-shrink: 0;
    }

    .delete-modal-subtext {
      color: var(--text-secondary);
      font-size: 0.95rem;
    }

    .delete-cancel-btn {
      min-width: 110px;
      border-radius: 14px !important;
    }

    .delete-confirm-btn {
      min-width: 130px;
      border-radius: 14px !important;
      background: var(--status-found-main) !important;
      border-color: var(--status-found-main) !important;
      color: #fff !important;
    }

    .delete-confirm-btn:hover {
      background: var(--status-found-border) !important;
      border-color: var(--status-found-border) !important;
      color: #fff !important;
    }

    @media (max-width: 1200px) {
      .student-controls {
        grid-template-columns: 1fr;
      }

      .student-sort-form {
        width: 100%;
        flex-wrap: wrap;
      }

      .student-sort-field,
      .student-sort-order,
      .student-sort-button {
        width: 100%;
        min-width: 100%;
      }
    }

    @media (max-width: 768px) {
      .student-search-btn,
      .student-clear-btn {
        width: 54px;
        min-width: 54px;
      }
    }
  </style>
</head>
<body>
  <aside class="sidebar">
    <div class="brand d-flex align-items-center gap-2">
      <div class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:rgba(255,255,255,.12);">
        <i class="bi bi-speedometer2 fs-4"></i>
      </div>
      <div>
        <div class="fw-semibold">School Admin</div>
        <div class="small text-white-50">Dashboard</div>
      </div>
    </div>

    <nav class="pt-3">
      <a class="nav-link" href="admin_dashboard.php"><i class="bi bi-grid-1x2"></i> Overview</a>
      <a class="nav-link active" href="manage_students.php"><i class="bi bi-people"></i> Students</a>
      <a class="nav-link" href="#"><i class="bi bi-person-badge"></i> Teachers</a>
      <a class="nav-link" href="attendance.php"><i class="bi bi-calendar2-check"></i> Attendance</a>
      <a class="nav-link" href="#"><i class="bi bi-gear"></i> Settings</a>

      <hr class="border-light opacity-25 my-3 mx-3">
      <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </nav>
  </aside>

  <main class="main">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div>
        <h3 class="mb-1">Student Data Manager</h3>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge text-bg-light border rounded-pill px-3 py-2">
          <i class="bi bi-person-circle me-1"></i><?php echo e($adminName); ?>
        </span>
        <span class="badge rounded-pill text-bg-primary px-3 py-2">
          <i class="bi bi-calendar-event me-1"></i><?php echo date('F d, Y'); ?>
        </span>
      </div>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body d-flex justify-content-between align-items-center">
            <div>
              <div class="text-muted mb-2">Total Students</div>
              <h2 class="mb-0"><?php echo (int)$totalStudents; ?></h2>
              <small class="text-muted">All encoded students</small>
            </div>
            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:72px;height:72px;background:var(--color-primary-bg-subtle);">
              <i class="bi bi-mortarboard fs-1" style="color:var(--color-primary-main);"></i>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body d-flex justify-content-between align-items-center">
            <div>
              <div class="text-muted mb-2">Filtered Results</div>
              <h2 class="mb-0"><?php echo (int)$filteredCount; ?></h2>
              <small class="text-muted">Matches current search</small>
            </div>
            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:72px;height:72px;background:var(--status-returned-bg);">
              <i class="bi bi-search fs-1" style="color:var(--status-returned-icon);"></i>
            </div>
          </div>
        </div>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show" role="alert">
        <?php echo e($flash['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
          <div>
            <h4 class="student-card-title">Student Records</h4>
          </div>
          <a href="add_student.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Add Student
          </a>
        </div>

        <div class="student-controls">
          <form method="get" class="student-search-form">
            <input type="hidden" name="sort_by" value="<?php echo e($sortBy); ?>">
            <input type="hidden" name="sort_order" value="<?php echo e($sortOrder); ?>">
            <input type="hidden" name="page" value="1">

            <div class="input-group student-search-group">
              <input
                type="text"
                name="keyword"
                class="form-control student-search-input"
                placeholder="Search"
                value="<?php echo e($keyword); ?>"
              >
              <button type="submit" class="btn btn-outline-primary student-search-btn" aria-label="Search">
                <i class="bi bi-search"></i>
              </button>
              <a href="manage_students.php?sort_by=<?php echo e($sortBy); ?>&sort_order=<?php echo e($sortOrder); ?>" class="btn btn-outline-secondary student-clear-btn" aria-label="Clear search">
                <i class="bi bi-x-lg"></i>
              </a>
            </div>
          </form>

          <form method="get" class="student-sort-form">
            <input type="hidden" name="keyword" value="<?php echo e($keyword); ?>">
            <input type="hidden" name="page" value="1">

            <div class="select-wrap student-sort-field">
                <select name="sort_by" class="form-select custom-arrow-select">
                  <option value="created_at" <?php echo $sortBy === 'created_at' ? 'selected' : ''; ?>>Date Added</option>
                  <option value="student_no" <?php echo $sortBy === 'student_no' ? 'selected' : ''; ?>>School ID</option>
                  <option value="first_name" <?php echo $sortBy === 'first_name' ? 'selected' : ''; ?>>First Name</option>
                  <option value="last_name" <?php echo $sortBy === 'last_name' ? 'selected' : ''; ?>>Last Name</option>
                  <option value="year_level" <?php echo $sortBy === 'year_level' ? 'selected' : ''; ?>>Year Level</option>
                  <option value="id" <?php echo $sortBy === 'id' ? 'selected' : ''; ?>>ID</option>
                </select>
                <i class="bi bi-chevron-down select-arrow"></i>
              </div>

              <div class="select-wrap student-sort-order">
                <select name="sort_order" class="form-select custom-arrow-select">
                  <option value="ASC" <?php echo $sortOrder === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                  <option value="DESC" <?php echo $sortOrder === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                </select>
                <i class="bi bi-chevron-down select-arrow"></i>
              </div>

            <button type="submit" class="btn btn-outline-dark student-sort-button">Sort</button>
          </form>
        </div>

        <div class="table-responsive">
          <table class="table student-table align-middle">
            <thead>
              <tr>
                <th>Student</th>
                <th>School ID</th>
                <th>Year Level</th>
                <th>Date Added</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$students): ?>
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">No student records found.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($students as $student): ?>
                  <tr>
                    <td class="student-name"><?php echo e(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')); ?></td>
                    <td><?php echo e($student['student_no'] ?? ''); ?></td>
                    <td><span class="year-pill"><?php echo e($student['year_level'] ?? ''); ?></span></td>
                    <td>
                      <?php
                      $createdAt = $student['created_at'] ?? '';
                      echo $createdAt ? e(date('M d, Y', strtotime($createdAt))) : '-';
                      ?>
                    </td>
                    <td class="text-end">
                      <div class="action-wrap">
                        <a href="edit_student.php?id=<?php echo (int)$student['id']; ?>" class="btn btn-sm btn-outline-primary">
                          <i class="bi bi-pencil-square"></i> Edit
                        </a>

                        <form method="post" class="delete-student-form">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?php echo (int)$student['id']; ?>">
                          <input type="hidden" name="student_name" value="<?php echo e(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')); ?>">
                          <button
                            type="button"
                            class="btn btn-sm btn-outline-danger btn-delete-trigger"
                            data-student-id="<?php echo (int)$student['id']; ?>"
                            data-student-name="<?php echo e(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')); ?>"
                          >
                            <i class="bi bi-trash"></i> Delete
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="d-flex justify-content-end align-items-center mt-4">
          <nav>
            <ul class="pagination mb-0">
              <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="<?php echo e(buildPageUrl($page - 1)); ?>">Previous</a>
              </li>

              <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                  <a class="page-link" href="<?php echo e(buildPageUrl($i)); ?>"><?php echo (int)$i; ?></a>
                </li>
              <?php endfor; ?>

              <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                <a class="page-link" href="<?php echo e(buildPageUrl($page + 1)); ?>">Next</a>
              </li>
            </ul>
          </nav>
        </div>
      </div>
    </div>
  </main>

  <div class="modal fade" id="deleteStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content delete-modal-content">
        <div class="modal-header delete-modal-header">
          <div class="delete-modal-icon">
            <i class="bi bi-exclamation-triangle"></i>
          </div>
          <div>
            <h5 class="modal-title mb-1">Delete Student Record</h5>
            <div class="delete-modal-subtext">This action cannot be undone.</div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <p class="mb-0">
            Are you sure you want to delete
            <strong id="deleteStudentName">this student</strong>?
          </p>
        </div>

        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-outline-secondary delete-cancel-btn" data-bs-dismiss="modal">
            Cancel
          </button>
          <button type="button" class="btn btn-danger delete-confirm-btn" id="confirmDeleteStudentBtn">
            <i class="bi bi-trash me-1"></i> Delete
          </button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const deleteModalElement = document.getElementById('deleteStudentModal');
      const deleteModal = new bootstrap.Modal(deleteModalElement);
      const deleteButtons = document.querySelectorAll('.btn-delete-trigger');
      const confirmDeleteBtn = document.getElementById('confirmDeleteStudentBtn');
      const deleteStudentName = document.getElementById('deleteStudentName');

      let activeDeleteForm = null;

      deleteButtons.forEach(button => {
        button.addEventListener('click', function () {
          activeDeleteForm = this.closest('.delete-student-form');

          const studentName = this.getAttribute('data-student-name') || 'this student';
          deleteStudentName.textContent = studentName;

          deleteModal.show();
        });
      });

      confirmDeleteBtn.addEventListener('click', function () {
        if (activeDeleteForm) {
          activeDeleteForm.submit();
        }
      });

      deleteModalElement.addEventListener('hidden.bs.modal', function () {
        activeDeleteForm = null;
        deleteStudentName.textContent = 'this student';
      });
    });
  </script>
</body>
</html>