<?php
require_once '../includes/config.php';
require_once '../includes/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $errors[] = "Both email and password are required";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['is_admin'] = (bool)$user['is_admin'];
                
                header('Location: ../index.php');
                exit;
            } else {
                $errors[] = "Invalid email or password";
            }
        } catch (PDOException $e) {
            $errors[] = "Login failed: " . $e->getMessage();
        }
    }
}
?>
<?php $page_title = 'Login'; ?>
<?php include '../includes/header.php'; ?>

<div class="auth-container">
	<div class="auth-card">
		<h2>Welcome Back</h2>
		<p>Sign in to your SportRent account</p>

		<?php if (!empty($errors)): ?>
			<div class="alert alert-error">
				<?php foreach ($errors as $error): ?>
					<p><?php echo htmlspecialchars($error); ?></p>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<form method="POST">
			<div class="form-group">
				<label for="email">Email Address</label>
				<input type="email" id="email" name="email" required>
			</div>

			<div class="form-group">
				<label for="password">Password</label>
				<input type="password" id="password" name="password" required>
			</div>

			<button type="submit" class="btn btn-primary btn-full">Sign In</button>
		</form>

		<div class="auth-links">
			<p>Don't have an account? <a href="register.php">Create one here</a></p>
		</div>
	</div>
</div>

<?php include '../includes/footer.php'; ?>