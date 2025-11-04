<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$errors = [];
$success = false;

// Initialize form fields
$form_data = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'address' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    // Store form data for repopulation
    $form_data = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'address' => $address
    ];

    // Validation
    if (empty($name)) {
        $errors[] = "Name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    
    if (empty($address)) {
        $errors[] = "Address is required";
    }

    // Check if email already exists (only if no errors so far)
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Email already registered";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error. Please try again.";
            error_log("Registration email check error: " . $e->getMessage());
        }
    }

    // Register user if no errors
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password, phone, address, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            $result = $stmt->execute([$name, $email, $hashed_password, $phone, $address]);
            
            if ($result) {
                // Get the new user ID
                $user_id = $pdo->lastInsertId();
                
                // Auto-login after registration
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['is_admin'] = false;
                
                // Redirect to home page
                header('Location: ../index.php?registration=success');
                exit;
            } else {
                $errors[] = "Registration failed. Please try again.";
            }
            
        } catch (PDOException $e) {
            $errors[] = "Registration failed. Please try again.";
            error_log("Registration error: " . $e->getMessage());
        }
    }
}
?>

<?php $page_title = 'Create Account'; ?>
<?php include '../includes/header.php'; ?>

<div class="auth-container">
    <div class="auth-card">
        <div class="logo" style="text-align:center; margin-bottom: 1rem;">
            <i class="fas fa-dumbbell" style="font-size: 2rem; color: var(--primary-blue);"></i>
            <h1 style="font-size: 1.5rem; color: var(--primary-blue);"><?php echo SITE_NAME; ?></h1>
        </div>

        <h2>Create Your Account</h2>
        <p>Join SportRent to start renting and buying sports equipment</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="registrationForm">
            <div class="form-group">
                <label for="name">Full Name *</label>
                <input type="text" id="name" name="name" required 
                       value="<?php echo htmlspecialchars($form_data['name']); ?>"
                       placeholder="Enter your full name">
            </div>

            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($form_data['email']); ?>"
                       placeholder="Enter your email address">
            </div>

            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="tel" id="phone" name="phone" required
                       value="<?php echo htmlspecialchars($form_data['phone']); ?>"
                       placeholder="Enter your phone number">
            </div>

            <div class="form-group">
                <label for="address">Address *</label>
                <textarea id="address" name="address" required rows="3"
                          placeholder="Enter your complete address"><?php echo htmlspecialchars($form_data['address']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required
                       placeholder="Create a password (min. 6 characters)"
                       minlength="6">
                <div id="passwordStrength" class="password-strength"></div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" required
                       placeholder="Confirm your password">
                <div id="passwordMatch" class="password-strength"></div>
            </div>

            <button type="submit" class="btn btn-primary btn-full" id="submitBtn">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>

        <div class="auth-links">
            <p>Already have an account? <a href="login.php">Sign in here</a></p>
        </div>
    </div>
</div>

<script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const passwordStrength = document.getElementById('passwordStrength');
            const passwordMatch = document.getElementById('passwordMatch');
            const form = document.getElementById('registrationForm');
            const submitBtn = document.getElementById('submitBtn');

            // Password strength checker
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 'Weak';
                let strengthClass = 'weak';

                if (password.length >= 10) {
                    strength = 'Strong';
                    strengthClass = 'strong';
                } else if (password.length >= 6) {
                    strength = 'Medium';
                    strengthClass = 'medium';
                }

                if (password.length > 0) {
                    passwordStrength.textContent = `Password strength: ${strength}`;
                    passwordStrength.className = `password-strength ${strengthClass}`;
                } else {
                    passwordStrength.textContent = '';
                }
            });

            // Password match checker
            confirmPasswordInput.addEventListener('input', function() {
                const password = passwordInput.value;
                const confirmPassword = this.value;

                if (confirmPassword.length > 0) {
                    if (password === confirmPassword) {
                        passwordMatch.textContent = 'Passwords match';
                        passwordMatch.style.color = '#10B981';
                    } else {
                        passwordMatch.textContent = 'Passwords do not match';
                        passwordMatch.style.color = '#EF4444';
                    }
                } else {
                    passwordMatch.textContent = '';
                }
            });

            // Form validation
            form.addEventListener('submit', function(e) {
                let valid = true;
                const inputs = form.querySelectorAll('input[required], textarea[required]');

                // Clear previous errors
                inputs.forEach(input => {
                    input.classList.remove('error');
                });

                // Check required fields
                inputs.forEach(input => {
                    if (!input.value.trim()) {
                        input.classList.add('error');
                        valid = false;
                    }
                });

                // Check password match
                if (passwordInput.value !== confirmPasswordInput.value) {
                    passwordInput.classList.add('error');
                    confirmPasswordInput.classList.add('error');
                    valid = false;
                }

                // Check password length
                if (passwordInput.value.length < 6) {
                    passwordInput.classList.add('error');
                    valid = false;
                }

                if (!valid) {
                    e.preventDefault();
                    alert('Please fill in all required fields correctly.');
                } else {
                    // Disable button to prevent double submission
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
                }
            });

            // Real-time validation
            form.querySelectorAll('input, textarea').forEach(input => {
                input.addEventListener('input', function() {
                    if (this.value.trim()) {
                        this.classList.remove('error');
                    }
                });
            });
        });
    </script>

<?php include '../includes/footer.php'; ?>