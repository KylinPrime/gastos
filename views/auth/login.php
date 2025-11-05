<?php
$appConfig = require __DIR__ . '/../../config/app.php';
$lang = require __DIR__ . '/../../languages/' . Session::get('user_language', $appConfig['default_language']) . '.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang['login_title']; ?> - <?php echo $appConfig['app_name']; ?></title>
    <?php echo CSRF::metaTag(); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #FF512F 0%, #F09819 50%, #FF6B35 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 450px;
            padding: 50px 40px;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo h1 {
            color: #FF512F;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .logo p {
            color: #666;
            font-size: 14px;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-danger {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-control:focus {
            border-color: #FF512F;
            box-shadow: 0 0 0 3px rgba(255,81,47,0.1);
        }

        .form-check {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .form-check input {
            width: 18px;
            height: 18px;
            margin-right: 8px;
            cursor: pointer;
        }

        .form-check label {
            font-size: 14px;
            color: #666;
            cursor: pointer;
        }

        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #FF512F 0%, #F09819 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255,81,47,0.3);
        }

        .btn:active {
            transform: translateY(0);
        }

        .forgot-password {
            text-align: center;
            margin-top: 20px;
        }

        .forgot-password a {
            color: #FF512F;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        .forgot-password a:hover {
            text-decoration: underline;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            color: #999;
            font-size: 13px;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 40px 30px;
            }

            .logo h1 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <h1>🦁 Kylin Prime</h1>
            <p><?php echo $lang['login_subtitle']; ?></p>
        </div>

        <?php if (Session::has('error')): ?>
            <div class="alert alert-danger">
                <?php 
                echo Session::get('error'); 
                Session::remove('error');
                ?>
            </div>
        <?php endif; ?>

        <?php if (Session::has('success')): ?>
            <div class="alert alert-success">
                <?php 
                echo Session::get('success'); 
                Session::remove('success');
                ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo Router::url('/login'); ?>">
            <?php echo CSRF::field(); ?>
            
            <div class="form-group">
                <label for="email"><?php echo $lang['email_or_username']; ?></label>
                <input 
                    type="text" 
                    id="email" 
                    name="email" 
                    class="form-control" 
                    placeholder="admin@kylinprime.com.br"
                    required 
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password"><?php echo $lang['password']; ?></label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-control" 
                    placeholder="••••••••"
                    required
                >
            </div>

            <div class="form-check">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember"><?php echo $lang['remember_me']; ?></label>
            </div>

            <button type="submit" class="btn">
                <?php echo $lang['login']; ?>
            </button>
        </form>

        <div class="footer">
            <p><?php echo $appConfig['app_name']; ?> v<?php echo $appConfig['app_version']; ?></p>
            <p>&copy; <?php echo date('Y'); ?> - Todos os direitos reservados</p>
        </div>
    </div>

    <script>
        // Adiciona animação ao submeter formulário
        document.querySelector('form').addEventListener('submit', function(e) {
            const btn = this.querySelector('.btn');
            btn.textContent = '<?php echo $lang['loading']; ?>';
            btn.disabled = true;
        });
    </script>
</body>
</html>