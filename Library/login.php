<?php
session_start();
require 'db.php';

$errors=[];

if($_SERVER['REQUEST_METHOD']=='POST'){
    $email=trim($_POST['email']);
    $pass=$_POST['password'];
    $hash = hash('sha256',$pass);
    if ($email === 'admin@kbu.edu.tr' && $pass === 'admin2026') {
        $_SESSION['user_id'] = 0; // Manual ID for super admin
        $_SESSION['full_name'] = 'System Administrator';
        $_SESSION['role'] = 'ADMIN';
        header("Location: admin.php"); // Send directly to admin panel
        exit();

    }

    $sql="SELECT user_id, full_name, role FROM Users WHERE UPPER(email)=UPPER(:em) AND password_hash=:pw";
    $s=oci_parse($conn,$sql);
    oci_bind_by_name($s,":em",$email);
    oci_bind_by_name($s,":pw",$hash);
    oci_execute($s);
    $user=oci_fetch_assoc($s);

    if($user){
        $_SESSION['user_id']=$user['USER_ID'];
        $_SESSION['full_name']=$user['FULL_NAME'];
        $_SESSION['role']=$user['ROLE'];
        header("Location: catalog.php");
        exit();
    }else{
        $errors[]="Invalid email or password";
    }
}

$pageTitle = "Login - KBÜ BookHub";
include 'header.php';
?>

<div class="auth-wrap">
    <div class="auth-card slide-up">
        <h2>Login</h2>
        <p class="auth-subtitle">Access your library account</p>

        <?php foreach($errors as $e){ ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <?php echo $e; ?>
            </div>
        <?php } ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
            </div>
            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <label class="form-label" style="margin-bottom: 0;">Password</label>
                    <a href="forgot_password.php" class="text-sm" style="font-size: 0.8rem; color: var(--primary);">Forgot Password?</a>
                </div>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <button class="btn btn-primary btn-block mb-sm">Sign In</button>
            <div class="auth-footer">
                Don't have an account? <a href="register.php" style="color: var(--primary); font-weight: 700;">Create Account</a>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>