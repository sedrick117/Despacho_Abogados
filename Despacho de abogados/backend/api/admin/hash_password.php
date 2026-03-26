<?php
/**
 * Herramienta de Administración - Generador de Hash de Contraseña
 * 
 * SOLO PARA USO ADMINISTRATIVO
 * Úsalo para:
 * - Crear usuarios de prueba manualmente
 * - Resetear contraseña de usuario
 * - Testing y desarrollo
 * 
 * Acceso: http://localhost/7A_Concurrente/Despacho%20de%20abogados/api/admin/hash_password.php
 */

header('Content-Type: application/json; charset=utf-8');

// Datos del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    
    if (empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => 'Contraseña es requerida']);
        exit;
    }
    
    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(['error' => 'La contraseña debe tener al menos 6 caracteres']);
        exit;
    }
    
    // Generar hash
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'password' => $password,
        'hash' => $hash,
        'message' => 'Copia el hash para usarlo en la BD'
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generador de Hash - Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-lock"></i> Generador de Hash de Contraseña
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning" role="alert">
                            <strong>⚠️ Herramienta Administrativa</strong><br>
                            Solo para crear/resetear contraseñas manualmente en la BD.
                        </div>

                        <form id="hashForm">
                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <input type="password" class="form-control" id="password" required>
                                <small class="text-muted">Mínimo 6 caracteres</small>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-cog"></i> Generar Hash
                            </button>
                        </form>

                        <div id="resultado" class="mt-4" style="display: none;">
                            <div class="alert alert-success">
                                <strong>✅ Hash Generado:</strong>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contraseña Original:</label>
                                <input type="text" class="form-control" id="passwordResult" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Hash (Copiar para BD):</label>
                                <textarea class="form-control" id="hashResult" readonly rows="4"></textarea>
                                <button class="btn btn-sm btn-secondary mt-2" onclick="copiarHash()">
                                    <i class="fas fa-copy"></i> Copiar al Portapapeles
                                </button>
                            </div>
                            <hr>
                            <h6>Uso en SQL:</h6>
                            <pre><code id="sqlExample" class="bg-light p-2 rounded" style="display: block;"></code></pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('hashForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const password = document.getElementById('password').value;
            const formData = new FormData();
            formData.append('password', password);
            
            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('passwordResult').value = data.password;
                    document.getElementById('hashResult').value = data.hash;
                    
                    // Generar ejemplo SQL
                    const email = `usuario_${Date.now()}@example.com`;
                    document.getElementById('sqlExample').textContent = 
`-- Insertar usuario con este hash:
INSERT INTO usuarios (nombre, email, password, rol)
VALUES ('Nombre Usuario', '${email}', '${data.hash}', 'cliente');

-- O actualizar usuario existente:
UPDATE usuarios 
SET password = '${data.hash}'
WHERE email = 'usuario@example.com';`;
                    
                    document.getElementById('resultado').style.display = 'block';
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        });
        
        function copiarHash() {
            const hash = document.getElementById('hashResult').value;
            navigator.clipboard.writeText(hash).then(() => {
                alert('✅ Hash copiado al portapapeles');
            });
        }
    </script>
</body>
</html>
