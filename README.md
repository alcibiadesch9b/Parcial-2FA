# Parcial Práctico – Login con Autenticación de Dos Factores (2FA) en PHP

Login con **usuario/contraseña + Google Authenticator (TOTP)**, tokens **anti-CSRF** y **usuarios MySQL con privilegios mínimos**.

## Instalación (WampServer / XAMPP)
1. Copiar la carpeta `Parcial2FA` en `www` (Wamp) o `htdocs` (XAMPP).
2. phpMyAdmin (servidor **MySQL**) → **Importar** → `bd/parcial_2fa.sql`.
   Crea la base `parcial_2fa`, las tablas `usuarios_1` e `intentos_login` y los usuarios `usuario_2fa` y `consulta_2fa`.
3. La librería ya está en `vendor/` (`composer require sonata-project/google-authenticator`).
4. Abrir `http://localhost/Parcial2FA/login.php`.

Usuario de prueba: `prueba` / `Prueba123`.

## Flujo
1. **registro.php** → Nombre, Apellido, Usuario, Correo, Contraseña, Sexo. Se genera el `secret_2fa` (el correo queda vinculado a 2FA).
2. **login.php → index.php** → primer factor (usuario o correo + contraseña). Sesión *pendiente*.
3. **QR.php** → primera vez: QR para Google Authenticator.
4. **Verificacion_de_codigo.php** → código de 6 dígitos con `checkCode()`. Crea la sesión `2fa_verificado`.
5. **formularios/PanelControl.php** → solo con `autenticado = SI` y `2fa_verificado = true`.
6. **formularios/privilegios.php** → privilegios de los usuarios MySQL y el comando `SHOW GRANTS`.

## Rúbrica → dónde se cumple
| Criterio | Archivo |
|---|---|
| Usuarios con privilegios mínimos, sin root, privilegios en pantalla y comando | `bd/parcial_2fa.sql`, `formularios/privilegios.php` |
| Formulario de registro con validaciones | `registro.php` |
| Usuario y correo no duplicados, validación en el frontend (en vivo con fetch) | `registro.php`, `verificar_disponibilidad.php` |
| Clase del formulario de registro (métodos de una sola responsabilidad) | `clases/RegistroUsuario.php` |
| Clase con métodos estáticos para sanitizar (7 métodos) | `clases/SanitizarEntrada.php` |
| Genera el código QR | `QR.php` |
| Inicia sesión y pide el QR antes de entrar | `index.php` → `QR.php` → `Verificacion_de_codigo.php` |
| Otra sesión que confirma que el código fue exitoso | `$_SESSION['2fa_verificado']` |
| Interfaz para generar y validar el hash (POO) | `clases/IHash.php`, `clases/HashPassword.php` |
| Tokens anti-CSRF | `Utilidades/CSRFProtection.php` (login, registro, 2FA y fetch) |
| Tablas que registran datos | `usuarios_1`, `intentos_login` |
| CSS / valor agregado | `Estilos/auth.css` |

## Seguridad adicional
- Consultas preparadas (PDO) en todo el sistema.
- `session_regenerate_id()` después de cada factor.
- Bloqueo de 5 minutos después de 5 códigos incorrectos.
- El QR no se vuelve a mostrar cuando el 2FA ya está activo.
- Intentos de login exitosos y fallidos registrados con IP.
