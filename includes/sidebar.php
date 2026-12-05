
<?php require_once __DIR__ . "/base_url.php"; ?>
<div class="sidebar">

    <!-- SIDEBAR BRAND -->
    <div class="sidebar-brand">
        <h4>📚 CSU Library</h4>
        <small>Monitoring System</small>
    </div>

    <hr>

    <!-- DASHBOARD -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/dashboard.php">
        🏠 Dashboard
    </a>

    <!-- STUDENTS -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/students/index.php">
        👨‍🎓 Students
    </a>

    <!-- BOOKS -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/books/index.php">
        📚 Books
    </a>

    <!-- QR SCANNER -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/scanner/entry.php">
        📷 QR Scanner
    </a>

    <!-- TRANSACTIONS -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/transactions/index.php">
        📋 Transactions
    </a>

    <!-- REPORTS -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/reports/index.php">
        📊 Reports
    </a>

    <!-- USERS -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/users/index.php">
        👤 Users
    </a>

    <hr>

    <!-- SETTINGS -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/settings/index.php">
        ⚙️ Settings
    </a>

    <!-- DATABASE BACKUP -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/settings/backup.php">
        💾 Database Backup
    </a>

    <hr>

    <!-- LOGOUT -->
    <a href="<?php echo htmlspecialchars($base_url); ?>/logout.php"
       class="logout-link">
        🚪 Logout
    </a>

</div>
