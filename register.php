<?php
/**
 * College Event Management System (CEMS)
 * Student Signup / Registration Portal
 */
require_once 'config/db.php';
session_start();

// If already authenticated, redirect to Profile
if (isset($_SESSION['student_id'])) {
    header("Location: profile.php");
    exit;
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize inputs
    $usn = strtoupper(trim($_POST['usn']));
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $department = $_POST['department'];
    $semester = $_POST['semester'];
    
    // Server-side strict checks
    if (empty($usn) || empty($name) || empty($email) || empty($phone) || empty($password) || empty($department) || empty($semester)) {
        $error_message = 'Please complete all required fields.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error_message = 'Password must be at least 6 characters.';
    } else {
        try {
            // Check if USN already exists
            $stmt = $conn->prepare("SELECT id FROM students WHERE usn = :usn OR email = :email");
            $stmt->execute(['usn' => $usn, 'email' => $email]);
            if ($stmt->rowCount() > 0) {
                $error_message = 'A student with this USN or Email already exists.';
            } else {
                // Securely hash the password using modern BCrypt
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                // Insert new student record
                $insert_stmt = $conn->prepare("INSERT INTO students (usn, name, email, phone, password, department, semester) VALUES (:usn, :name, :email, :phone, :password, :department, :semester)");
                $insert_stmt->execute([
                    'usn' => $usn,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'password' => $hashed_password,
                    'department' => $department,
                    'semester' => $semester
                ]);
                
                $success_message = 'Registration successful! Redirecting you to login...';
                // Trigger auto redirect after 2 seconds
                header("Refresh:2; url=login.php");
            }
        } catch (PDOException $e) {
            $error_message = 'An unexpected system error occurred: ' . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<main class="container" style="padding-top: 40px; padding-bottom: 80px;">
    <div class="glass-card form-container">
        <div class="form-header">
            <h2 class="text-gradient">Create Account</h2>
            <p style="color: var(--text-muted);">Sign up to register for college symposiums, workshops, and culturals</p>
        </div>
        
        <!-- Action Status Alerts -->
        <?php if (!empty($error_message)): ?>
            <div class="alert-message alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert-message alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Registration Form -->
        <form method="POST" action="register.php" id="registerForm" novalidate>
            <!-- Name -->
            <div class="form-group">
                <label for="name" class="form-label">Full Name *</label>
                <input type="text" name="name" id="name" class="form-input" placeholder="e.g. Abhishek Sharma" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                <div class="form-error" id="name_error"></div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <!-- USN (Register Number) -->
                <div class="form-group">
                    <label for="usn" class="form-label">USN / Register No *</label>
                    <input type="text" name="usn" id="usn" class="form-input" placeholder="e.g. 1RV23MC001" style="text-transform: uppercase;" required value="<?php echo isset($_POST['usn']) ? htmlspecialchars($_POST['usn']) : ''; ?>">
                    <div class="form-error" id="usn_error"></div>
                </div>
                <!-- Phone -->
                <div class="form-group">
                    <label for="phone" class="form-label">Mobile Number *</label>
                    <input type="tel" name="phone" id="phone" class="form-input" placeholder="10-digit number" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    <div class="form-error" id="phone_error"></div>
                </div>
            </div>
            
            <!-- Email -->
            <div class="form-group">
                <label for="email" class="form-label">Email Address *</label>
                <input type="email" name="email" id="email" class="form-input" placeholder="e.g. abhishek@cems.edu" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                <div class="form-error" id="email_error"></div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <!-- Department -->
                <div class="form-group">
                    <label for="department" class="form-label">Department *</label>
                    <select name="department" id="department" class="form-input" required style="cursor: pointer;">
                        <option value="MCA" <?php echo (isset($_POST['department']) && $_POST['department'] == 'MCA') ? 'selected' : ''; ?>>MCA</option>
                        <option value="CSE" <?php echo (isset($_POST['department']) && $_POST['department'] == 'CSE') ? 'selected' : ''; ?>>CSE</option>
                        <option value="ISE" <?php echo (isset($_POST['department']) && $_POST['department'] == 'ISE') ? 'selected' : ''; ?>>ISE</option>
                        <option value="ECE" <?php echo (isset($_POST['department']) && $_POST['department'] == 'ECE') ? 'selected' : ''; ?>>ECE</option>
                        <option value="MBA" <?php echo (isset($_POST['department']) && $_POST['department'] == 'MBA') ? 'selected' : ''; ?>>MBA</option>
                    </select>
                </div>
                <!-- Semester -->
                <div class="form-group">
                    <label for="semester" class="form-label">Semester *</label>
                    <select name="semester" id="semester" class="form-input" required style="cursor: pointer;">
                        <option value="I Semester" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'I Semester') ? 'selected' : ''; ?>>I Sem</option>
                        <option value="II Semester" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'II Semester') ? 'selected' : ''; ?>>II Sem</option>
                        <option value="III Semester" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'III Semester') ? 'selected' : ''; ?>>III Sem</option>
                        <option value="IV Semester" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'IV Semester') ? 'selected' : ''; ?>>IV Sem</option>
                        <option value="V Semester" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'V Semester') ? 'selected' : ''; ?>>V Sem</option>
                        <option value="VI Semester" <?php echo (isset($_POST['semester']) && $_POST['semester'] == 'VI Semester') ? 'selected' : ''; ?>>VI Sem</option>
                    </select>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <!-- Password -->
                <div class="form-group">
                    <label for="password" class="form-label">Password *</label>
                    <input type="password" name="password" id="password" class="form-input" placeholder="Min 6 characters" required>
                    <div class="form-error" id="password_error"></div>
                </div>
                <!-- Confirm Password -->
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-input" placeholder="Repeat password" required>
                    <div class="form-error" id="confirm_password_error"></div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-full" style="margin-top: 15px;">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
            
            <p style="text-align: center; margin-top: 20px; font-size: 0.9rem; color: var(--text-muted);">
                Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 600;">Sign In Here</a>
            </p>
        </form>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
