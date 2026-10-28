# Marketplace Amazonia — paquete offline portable

Carpeta autocontenida (`C:\Amazonia-Offline`) con XAMPP portable + WordPress que se copia a cualquier PC con Windows y funciona **sin internet**: crear tiendas, cargar productos y recibir pedidos con **transferencia bancaria directa** y **recogida local**.

Es un sitio **independiente**: lo que se haga offline no se sincroniza con producción.

## Contenido del paquete

```
C:\Amazonia-Offline\
├── Iniciar-Amazonia.bat     ← enciende Apache + MySQL y abre http://localhost
├── Detener-Amazonia.bat     ← apaga solo los servicios de este paquete
├── LEEME.txt                ← instrucciones para quien lo use
└── xampp\                   ← XAMPP 8.2 portable (Apache, MariaDB, PHP, phpMyAdmin)
    └── htdocs\wordpress\    ← el sitio (DocumentRoot)
```

- MySQL usa el **puerto 3307** para no chocar con otro XAMPP instalado; Apache usa el 80.
- `Iniciar-Amazonia.bat` ejecuta la reubicación de XAMPP en cada arranque, así que la carpeta funciona desde cualquier unidad o ruta (también desde una USB).
- Base del paquete: `C:\Amazonia-Demo-Portable` (demo de agosto), sin Tomcat, Perl, Mercury ni Webalizer.

## Qué cambia en modo offline

| Función | En línea | Offline |
|---|---|---|
| Pagos | Mercado Pago | Solo transferencia bancaria |
| Envíos | Envia (cotización en vivo) | Solo recogida local |
| Mapas (tienda, checkout, lista de tiendas) | Leaflet + tiles en internet | Ocultos |
| Descripciones con IA (WCFM AI) | Activas | Desactivadas |
| Videos de comunidad (YouTube/Vimeo) | Se muestran | Ocultos |
| Imágenes del carrusel y portadas | Cloudinary | Copias locales en `assets/img/offline/` |
| Avatares, emojis, actualizaciones, sugerencias de WooCommerce | Activos | Desactivados |

Lo controlan la constante `AMAZONIA_OFFLINE` (en `wp-config.php` del paquete) y `wp-content/mu-plugins/amazonia-offline.php`. El sitio en línea no cambia.

## Actualizar los datos del paquete (con internet)

### 1. Volcado de la base de producción

La base `wooecomerce` está en el contenedor `mysql_global` del servidor; la contraseña se lee del `.env` del contenedor de WordPress:

```bash
ssh root@2.24.97.209 'P=$(docker exec amazoniamarket-wordpressapp-q42vew-wordpress-1 sh -c "grep ^WORDPRESS_DB_PASSWORD= /var/www/html/.env | cut -d= -f2-"); docker exec -e MYSQL_PWD="$P" mysql_global mysqldump -u wp_amazonia --single-transaction --quick --no-tablespaces --routines --triggers --default-character-set=utf8mb4 wooecomerce | gzip' > /c/xampp/amazonia.sql.gz
```

```bash
gzip -df /c/xampp/amazonia.sql.gz
```

El archivo debe terminar en `-- Dump completed`. Contiene datos personales: no lo subas a git ni lo compartas.

### 2. Imágenes subidas

```bash
ssh root@2.24.97.209 "docker exec amazoniamarket-wordpressapp-q42vew-wordpress-1 tar -C /var/www/html/wp-content -czf - uploads" > /c/xampp/uploads.tar.gz
```

### 3. Cargar todo en el paquete

```bash
powershell -ExecutionPolicy Bypass -File importar-datos.ps1 -SqlDump C:\xampp\amazonia.sql -UploadsTar C:\xampp\uploads.tar.gz
```

El script:

1. Enciende el MySQL del paquete si está apagado.
2. Adapta el volcado de MySQL 8 a MariaDB (colaciones `utf8mb4_0900_*`).
3. Reemplaza la base `wooecomerce` del paquete por el volcado.
4. Extrae las imágenes en `wp-content/uploads`.
5. Ejecuta `prepare-db.php`, que:
   - cambia las URLs a `http://localhost` (respetando datos serializados);
   - desactiva Envia, amazonia-vendor-shipping, Mercado Pago (los dos) y los plugins de IA;
   - **borra tokens y API keys** de Mercado Pago, Envia e IA;
   - activa transferencia bancaria y agrega "Recogida local".
6. Corrige el `.htaccess` para servir el sitio en la raíz.

Con `-PurgeOrders` además borra pedidos y clientes de producción.

### 4. Actualizar el código del theme

Copia `wp-content/themes/amazonia-theme` (sin `.git`, `node_modules` ni `offline`) sobre `C:\Amazonia-Offline\xampp\htdocs\wordpress\wp-content\themes\amazonia-theme`. No toques `wp-config.php` ni `.env` del paquete.

### 5. Ajustes en el admin

En `http://localhost/wp-admin`:

1. **WooCommerce → Ajustes → Pagos → Transferencia bancaria:** cuenta bancaria de la comunidad e instrucciones.
2. **WooCommerce → Ajustes → Envío:** título de "Recogida local" (p. ej. "Recoger en la casa comunal").

## Verificación (sin internet)

1. Desconecta el PC de internet y ejecuta `Iniciar-Amazonia.bat`.
2. Con las herramientas de desarrollo → **Red**, recorre: inicio, comunidades, una comunidad, una tienda, carrito, checkout, mi cuenta, panel de vendedor (WCFM), crear tienda desde el panel de comunidad y crear un producto con foto.
3. No debe haber peticiones a dominios distintos de `localhost` ni esperas largas al guardar.
4. Pedido con productos de dos vendedores: queda **En espera**, con "Transferencia bancaria" y "Recogida local", visible en el panel de cada vendedor.

## Problemas comunes

- **"El puerto 80 ya está en uso":** cierra el otro programa (otro XAMPP, IIS, Skype) antes de iniciar.
- **"Error estableciendo conexión con la base de datos":** la ventana "MySQL" se cerró; vuelve a ejecutar `Iniciar-Amazonia.bat`.
- **Imágenes de productos rotas:** faltaron los uploads (paso 2).
- **Correos:** sin internet no se envían. Las credenciales de las tiendas nuevas se copian desde el panel de comunidad (botón "Copiar contraseña").
- **Antivirus/SmartScreen:** al copiar el paquete a otro PC puede pedir permiso para `httpd.exe` y `mysqld.exe`; hay que permitirlos (solo red local).
