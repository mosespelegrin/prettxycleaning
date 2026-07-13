<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="./css/style.css">
</head>
<body>
    <header><h1>Prettyz Cleaning Services - Admin Login</h1></header>
    <div class="booking-form">
        <form action="login.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" id="password" placeholder="Password" required>
            <label for="showpassword">
                show password<input type="checkbox" name="showpassword" id="showpassword" onclick="Toggle()">
            </label>
            <button type="submit">Login</button>
        </form>
        <p id="message"><?php echo isset($_GET['message']) ? $_GET['message'] : ''; ?></p>

    </div>
<script>
    function Toggle(){
        var password = document.getElementById('password');
        var showpassword = document.getElementById('showpassword');
        password.type = showpassword.checked ? "text" : "password";
    }
</script>
    
</body>
</html>