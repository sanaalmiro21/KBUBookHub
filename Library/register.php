<?php
session_start();
require 'db.php';

$errors = [];
$success = false;

if($_SERVER['REQUEST_METHOD']=='POST'){
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $role = "Student"; // Default role for new registrations

    if($name=='') $errors[]="Full name required";
    if($email=='') $errors[]="Email required";
    if($pass=='') $errors[]="Password required";
    if($pass!=$confirm) $errors[]="Passwords do not match";
    if(!in_array($role,['MEMBER','ADMIN'])) $role='MEMBER';

    if(empty($errors)){
        $sql="SELECT COUNT(*) CNT FROM Users WHERE UPPER(email)=UPPER(:em)";
        $s=oci_parse($conn,$sql);
        oci_bind_by_name($s,":em",$email);
        oci_execute($s);
        $row=oci_fetch_assoc($s);

        if($row['CNT']>0){
            $errors[]="Email already exists";
        }else{
            $hash = hash('sha256',$pass);
            $sql="INSERT INTO Users(full_name, email, password_hash, role) VALUES(:nm, :em2, :pw, :rl)";
            $i=oci_parse($conn,$sql);
            oci_bind_by_name($i,":nm",$name);
            oci_bind_by_name($i,":em2",$email);
            oci_bind_by_name($i,":pw",$hash);
            oci_bind_by_name($i,":rl",$role);
            oci_execute($i);
            $success=true;
        }
    }
}

$pageTitle = "Register - KBÜ BookHub";
include 'header.php';
?>

<div class="auth-wrap">
    <div class="auth-card slide-up">
        <h2>Create Account</h2>
        <p class="auth-subtitle">Join the KBÜ BookHub community</p>

        <?php if($success){ ?>
            <div class="alert alert-success">
                <span class="alert-icon">✅</span>
                Registration successful. <a href="login.php" style="color:inherit; text-decoration:underline;">Login here</a>.
            </div>
        <?php } ?>

        <?php foreach($errors as $e){ ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <?php echo $e; ?>
            </div>
        <?php } ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="John Doe" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="john@example.com" required>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Create a strong password" required>
            </div>
            <div class="form-group">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
            </div>
            <button class="btn btn-primary btn-block mb-sm">Create Account</button>
            <div class="auth-footer">
                Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 700;">Login</a>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
