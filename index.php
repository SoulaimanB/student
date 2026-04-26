<?php
// ─── DB CONNECTION ───────────────────────────────────────────────
$host   = "db";
$dbname = "testdb";
$user   = "root";
$pass   = "1234";

$conn = new mysqli($host, $user, $pass, $dbname);
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die("<div style='font-family:sans-serif;background:#450a0a;color:#fca5a5;padding:1rem;border-radius:8px;margin:2rem'>❌ Connection failed: " . $conn->connect_error . "</div>");
}

// ─── CREATE TABLE IF NOT EXISTS ──────────────────────────────────
$conn->query("CREATE TABLE IF NOT EXISTS students (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL UNIQUE,
    age        INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ─── HANDLE ACTIONS ──────────────────────────────────────────────
$message     = null;
$editStudent = null;

// ADD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'add') {
        $name  = htmlspecialchars(trim($_POST['name']));
        $email = htmlspecialchars(trim($_POST['email']));
        $age   = (int)$_POST['age'];

        $stmt = $conn->prepare("INSERT INTO students (name, email, age) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $name, $email, $age);

        if ($stmt->execute()) {
            $message = ['type' => 'success', 'text' => '✅ Student added successfully!'];
        } else {
            $message = ['type' => 'error', 'text' => '❌ Error: ' . $stmt->error];
        }
        $stmt->close();
    }

    // UPDATE
    if ($_POST['action'] === 'update') {
        $name  = htmlspecialchars(trim($_POST['name']));
        $email = htmlspecialchars(trim($_POST['email']));
        $age   = (int)$_POST['age'];
        $id    = (int)$_POST['id'];

        $stmt = $conn->prepare("UPDATE students SET name=?, email=?, age=? WHERE id=?");
        $stmt->bind_param("ssii", $name, $email, $age, $id);

        if ($stmt->execute()) {
            $message = ['type' => 'success', 'text' => '✏️ Student updated successfully!'];
        } else {
            $message = ['type' => 'error', 'text' => '❌ Error: ' . $stmt->error];
        }
        $stmt->close();
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $id   = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM students WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $message = ['type' => 'success', 'text' => '🗑️ Student deleted successfully!'];
}

// EDIT — load student data
if (isset($_GET['edit'])) {
    $id   = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM students WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editStudent = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// FETCH ALL
$result   = $conn->query("SELECT * FROM students ORDER BY id DESC");
$students = $result->fetch_all(MYSQLI_ASSOC);
$total    = count($students);
$avgAge   = $total ? round(array_sum(array_column($students, 'age')) / $total, 1) : 0;
$youngest = $total ? min(array_column($students, 'age')) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Students Manager</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'Segoe UI', system-ui, sans-serif;
    background: #0f172a;
    color: #e2e8f0;
    min-height: 100vh;
    padding: 2rem 1rem;
  }

  .container { max-width: 1000px; margin: 0 auto; }

  /* Header */
  .header { text-align: center; margin-bottom: 2.5rem; }
  .header h1 {
    font-size: 2.4rem;
    font-weight: 800;
    background: linear-gradient(135deg, #6366f1, #38bdf8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
  }
  .header p { color: #64748b; margin-top: 0.5rem; font-size: 0.95rem; }

  /* Stats */
  .stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-bottom: 2rem;
  }
  .stat-card {
    background: #1e293b;
    border: 1px solid #334155;
    border-radius: 14px;
    padding: 1.3rem;
    text-align: center;
    transition: transform 0.2s;
  }
  .stat-card:hover { transform: translateY(-2px); }
  .stat-card .value {
    font-size: 2.2rem;
    font-weight: 800;
    background: linear-gradient(135deg, #6366f1, #38bdf8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
  }
  .stat-card .label { font-size: 0.78rem; color: #64748b; margin-top: 0.3rem; text-transform: uppercase; letter-spacing: 0.05em; }

  /* Card */
  .card {
    background: #1e293b;
    border: 1px solid #334155;
    border-radius: 16px;
    padding: 1.8rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 4px 24px rgba(0,0,0,0.3);
  }
  .card-title {
    font-weight: 700;
    color: #94a3b8;
    margin-bottom: 1.3rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    font-size: 0.8rem;
  }

  /* Alert */
  .alert {
    padding: 0.85rem 1.2rem;
    border-radius: 10px;
    margin-bottom: 1.5rem;
    font-size: 0.9rem;
    font-weight: 500;
  }
  .alert.success { background: #064e3b; border: 1px solid #10b981; color: #6ee7b7; }
  .alert.error   { background: #450a0a; border: 1px solid #ef4444; color: #fca5a5; }

  /* Form */
  .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 120px auto;
    gap: 0.8rem;
    align-items: end;
  }
  .form-group label {
    display: block;
    font-size: 0.72rem;
    color: #64748b;
    margin-bottom: 0.4rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    font-weight: 600;
  }
  .form-group input {
    width: 100%;
    padding: 0.7rem 0.9rem;
    background: #0f172a;
    border: 1px solid #334155;
    border-radius: 8px;
    color: #e2e8f0;
    font-size: 0.9rem;
    transition: border-color 0.2s, box-shadow 0.2s;
    outline: none;
  }
  .form-group input:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99,102,241,0.2);
  }
  .form-group input::placeholder { color: #475569; }

  /* Buttons */
  .btn {
    padding: 0.7rem 1.2rem;
    border: none;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    text-decoration: none;
    white-space: nowrap;
  }
  .btn-primary { background: linear-gradient(135deg, #6366f1, #4f46e5); color: #fff; }
  .btn-primary:hover { opacity: 0.9; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(99,102,241,0.4); }
  .btn-success { background: linear-gradient(135deg, #10b981, #059669); color: #fff; }
  .btn-success:hover { opacity: 0.9; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(16,185,129,0.4); }
  .btn-warning { background: linear-gradient(135deg, #f59e0b, #d97706); color: #1e293b; }
  .btn-warning:hover { opacity: 0.9; transform: translateY(-1px); }
  .btn-danger  { background: linear-gradient(135deg, #ef4444, #dc2626); color: #fff; }
  .btn-danger:hover  { opacity: 0.9; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(239,68,68,0.4); }
  .btn-cancel  { background: #334155; color: #cbd5e1; }
  .btn-cancel:hover  { background: #475569; }
  .btn-sm { padding: 0.4rem 0.85rem; font-size: 0.78rem; }
  .btn-group { display: flex; gap: 0.5rem; }

  /* Table */
  .table-wrap { overflow-x: auto; border-radius: 10px; }
  table { width: 100%; border-collapse: collapse; }
  thead tr { background: #0f172a; }
  thead th {
    padding: 0.85rem 1rem;
    text-align: left;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #475569;
    font-weight: 700;
    border-bottom: 1px solid #1e293b;
  }
  tbody tr {
    border-bottom: 1px solid #1e293b;
    transition: background 0.15s;
  }
  tbody tr:hover { background: #263348; }
  tbody tr:last-child { border-bottom: none; }
  tbody td { padding: 0.95rem 1rem; font-size: 0.88rem; color: #cbd5e1; }

  .avatar {
    width: 34px; height: 34px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6366f1, #38bdf8);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.85rem;
    color: #fff;
    margin-right: 0.6rem;
    flex-shrink: 0;
  }
  .name-cell  { display: flex; align-items: center; }
  .badge      { padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.75rem; font-weight: 700; }
  .badge-age  { background: #1e3a5f; color: #38bdf8; }
  .badge-email{ background: #1e1b4b; color: #818cf8; font-size: 0.82rem; }
  .date-text  { color: #475569; font-size: 0.78rem; }

  /* Empty */
  .empty { text-align: center; padding: 3.5rem; color: #475569; }
  .empty .icon { font-size: 3.5rem; display: block; margin-bottom: 1rem; }

  @media (max-width: 720px) {
    .form-grid { grid-template-columns: 1fr; }
    .stats { grid-template-columns: 1fr; }
    .header h1 { font-size: 1.8rem; }
  }
</style>
</head>
<body>
<div class="container">

  <!-- Header -->
  <div class="header">
    <h1>🎓 Students Manager</h1>
    <p>Full CRUD — Connected to <strong style="color:#38bdf8">testdb</strong> MySQL database</p>
  </div>

  <!-- Alert -->
  <?php if ($message): ?>
    <div class="alert <?= $message['type'] ?>"><?= $message['text'] ?></div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="stats">
    <div class="stat-card">
      <div class="value"><?= $total ?></div>
      <div class="label">Total Students</div>
    </div>
    <div class="stat-card">
      <div class="value"><?= $avgAge ?></div>
      <div class="label">Average Age</div>
    </div>
    <div class="stat-card">
      <div class="value"><?= $youngest ?></div>
      <div class="label">Youngest Age</div>
    </div>
  </div>

  <!-- Add / Edit Form -->
  <div class="card">
    <?php if ($editStudent): ?>
      <div class="card-title">✏️ Edit Student</div>
      <form method="POST">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= $editStudent['id'] ?>">
        <div class="form-grid">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($editStudent['name']) ?>" required placeholder="John Doe">
          </div>
          <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" value="<?= htmlspecialchars($editStudent['email']) ?>" required placeholder="john@example.com">
          </div>
          <div class="form-group">
            <label>Age</label>
            <input type="number" name="age" value="<?= $editStudent['age'] ?>" required min="1" max="100">
          </div>
          <div class="btn-group">
            <button type="submit" class="btn btn-success">💾 Save</button>
            <a href="index.php" class="btn btn-cancel">✕</a>
          </div>
        </div>
      </form>
    <?php else: ?>
      <div class="card-title">➕ Add New Student</div>
      <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="name" required placeholder="John Doe">
          </div>
          <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" required placeholder="john@example.com">
          </div>
          <div class="form-group">
            <label>Age</label>
            <input type="number" name="age" required min="1" max="100" placeholder="20">
          </div>
          <div>
            <button type="submit" class="btn btn-primary">➕ Add</button>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </div>

  <!-- Table -->
  <div class="card">
    <div class="card-title">
      📋 Students List
      <span style="color:#334155;font-weight:400;margin-left:0.3rem">(<?= $total ?> record<?= $total !== 1 ? 's' : '' ?>)</span>
    </div>

    <?php if (empty($students)): ?>
      <div class="empty">
        <span class="icon">🎒</span>
        <p>No students yet. Add your first one above!</p>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Student</th>
            <th>Email</th>
            <th>Age</th>
            <th>Joined</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $s): ?>
          <tr>
            <td style="color:#334155;font-weight:700"><?= $s['id'] ?></td>
            <td>
              <div class="name-cell">
                <div class="avatar"><?= strtoupper(substr($s['name'], 0, 1)) ?></div>
                <strong><?= htmlspecialchars($s['name']) ?></strong>
              </div>
            </td>
            <td><span class="badge badge-email"><?= htmlspecialchars($s['email']) ?></span></td>
            <td><span class="badge badge-age"><?= $s['age'] ?> yrs</span></td>
            <td><span class="date-text"><?= date('d M Y', strtotime($s['created_at'])) ?></span></td>
            <td>
              <div class="btn-group">
                <a href="?edit=<?= $s['id'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                <a href="?delete=<?= $s['id'] ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Delete <?= htmlspecialchars($s['name']) ?>?')">🗑️ Delete</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

</div>
</body>
</html>