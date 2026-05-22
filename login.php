<?php
/**
 * College Event Management System (CEMS)
 * Student Login Portal
 */
require_once 'config/db.php';
session_start();

// If already authenticated, redirect to Profile
if (isset($_SESSION['student_id'])) {
    header("Location: profile.php");
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error_message = 'Please provide both email and password.';
    } else {
        try {
            // Find student by email
            $stmt = $conn->prepare("SELECT * FROM students WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $student = $stmt->fetch();
            
            // Validate student matching and password verification
            if ($student && password_verify($password, $student['password'])) {
                // Populate session
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['name'];
                $_SESSION['student_usn'] = $student['usn'];
                $_SESSION['student_email'] = $student['email'];
                $_SESSION['student_dept'] = $student['department'];
                $_SESSION['student_sem'] = $student['semester'];
                
                header("Location: profile.php");
                exit;
            } else {
                $error_message = 'Invalid email address or password combination.';
            }
        } catch (PDOException $e) {
            $error_message = 'An unexpected system error occurred: ' . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<main class="container" style="padding-top: 60px; padding-bottom: 120px;">
    <div class="glass-card form-container">
        <div class="form-header">
            <h2 class="text-gradient">Student Login</h2>
            <p style="color: var(--text-muted);">Access your CEMS profile to manage events, tickets, and certificates</p>
        </div>
        
        <!-- Error Alerts -->
        <?php if (!empty($error_message)): ?>
            <div class="alert-message alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Login Form -->
        <form method="POST" action="login.php" id="loginForm">
            <!-- Email -->
            <div class="form-group">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" name="email" id="email" class="form-input" placeholder="e.g. abhishek@cems.edu" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            
            <!-- Password -->
            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" name="password" id="password" class="form-input" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="btn btn-primary btn-full" style="margin-top: 15px;">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
            
            <div style="text-align: center; margin-top: 25px; font-size: 0.9rem; display: flex; flex-direction: column; gap: 8px;">
                <p style="color: var(--text-muted);">
                    New to CEMS? <a href="register.php" style="color: var(--primary); font-weight: 600;">Register Account Here</a>
                </p>
                <p style="border-top: 1px solid var(--border-color); padding-top: 15px; font-size: 0.8rem; color: var(--text-muted);">
                    College Coordinator? <a href="admin/login.php" style="color: var(--secondary); font-weight: 600;">Faculty Admin Desk</a>
                </p>
            </div>
        </form>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
