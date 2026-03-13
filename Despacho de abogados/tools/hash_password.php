<?php
/**
 * Generador de Hash de Contraseña
 * Uso: Abre este archivo en el navegador y usa para generar hashes seguros
 * URL: http://localhost/7A_Concurrente/Despacho%20de%20abogados/tools/hash_password.php
 */

// Verificar si se envió una contraseña
$password = isset($_POST['password']) ? $_POST['password'] : '';
$hash = '';
$error = '';

if ($_POST && !$password) {
    $error = 'Por favor ingresa una contraseña';
}

if ($password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generador de Hash de Contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-lock"></i> Generador de Hash de Contraseña
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    <i class="fas fa-key"></i> Contraseña:
                                </label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Ingresa la contraseña" value="<?php echo htmlspecialchars($password); ?>">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-shield-alt"></i> Generar Hash
                            </button>
                        </form>

                        <?php if ($hash): ?>
                        <hr>
                        <div class="alert alert-success">
                            <strong><i class="fas fa-check-circle"></i> Hash Generado:</strong>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Hash (SHA-2 con salt):</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="hashOutput" 
                                       value="<?php echo $hash; ?>" readonly>
                                <button class="btn btn-outline-secondary" type="button" onclick="copiarHash()">
                                    <i class="fas fa-copy"></i> Copiar
                                </button>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <strong><i class="fas fa-info-circle"></i> Instrucciones para usar este hash:</strong>
                            <ol class="mb-0">
                                <li>Copia el hash anterior</li>
                                <li>Ve a <a href="http://localhost/phpmyadmin" target="_blank">PHPMyAdmin</a></li>
                                <li>Abre la tabla <code>usuarios</code></li>
                                <li>En la columna <code>password</code>, pega el hash</li>
                                <li>Guarda los cambios</li>
                            </ol>
                        </div>

                        <div class="alert alert-warning">
                            <strong><i class="fas fa-warning"></i> Verificación:</strong>
                            <p class="mb-0">Para verificar que el hash funciona, prueba con:</p>
                            <code>password_verify('<?php echo htmlspecialchars($password); ?>', '<?php echo substr($hash, 0, 30); ?>...')</code>
                        </div>
                        <?php endif; ?>

                        <hr>
                        <div class="alert alert-secondary">
                            <h6><i class="fas fa-lightbulb"></i> Contraseñas de Prueba</h6>
                            <p class="mb-2">Aquí hay algunas contraseñas de prueba que puedes usar:</p>
                            <ul class="mb-0">
                                <li><code>password123</code></li>
                                <li><code>despacho2024</code></li>
                                <li><code>test1234</code></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function copiarHash() {
        const hashOutput = document.getElementById('hashOutput');
        hashOutput.select();
        document.execCommand('copy');
        
        // Mostrar feedback
        const btn = event.target.closest('button');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> ¡Copiado!';
        setTimeout(() => {
            btn.innerHTML = originalText;
        }, 2000);
    }
    </script>
</body>
</html>
