# Despliegue en Vercel con Docker

Este backend usa `Dockerfile.vercel` y FrankenPHP. Vercel construye la imagen desde la carpeta del proyecto y enruta las solicitudes al servidor HTTP del contenedor.

## Antes de desplegar

1. Importa el repositorio en Vercel y configura **Root Directory** como la carpeta que contiene `Dockerfile.vercel` (usa `.` si esa carpeta es la raíz del repositorio).
2. Añade las variables de entorno de la tabla de abajo en Vercel. Configúralas para Production y Preview según corresponda.
3. Confirma que TiDB tiene habilitado el endpoint público y que su firewall permite el origen de las conexiones.
4. Despliega desde Git o ejecuta `vercel deploy --prod` desde esta carpeta.

Vercel sirve `/health` para comprobar que el contenedor responde. Los endpoints son `/register` (también `/register.php`) y `/sendSMS` (también `/sendSMS.php`).

## Variables de entorno necesarias

| Variable | Valor |
| --- | --- |
| `DB_SERVER_NAME` | Host del endpoint TiDB |
| `DB_PORT` | Puerto TiDB, normalmente `4000` |
| `DB_NAME` | Nombre de la base, por ejemplo `db_proysmsgateway` |
| `DB_USERNAME` | Usuario TiDB completo, incluido su prefijo |
| `DB_PASSWORD` | Contraseña actual de TiDB |
| `SMS_ADMIN_DB_SERVER_NAME` | Host TiDB donde está la tabla `usuario` |
| `SMS_ADMIN_DB_PORT` | Puerto de esa conexión, normalmente `4000` |
| `SMS_ADMIN_DB_NAME` | Base de datos que contiene `usuario` |
| `SMS_ADMIN_DB_USERNAME` / `SMS_ADMIN_DB_PASSWORD` | Credenciales de solo lectura para consultar `usuario` |
| `SMS_ADMIN_DB_SSL_CA` | CA para verificar el certificado de esa conexión; por defecto usa `DB_SSL_CA` |
| `REQ_APP_USERNAME` / `REQ_APP_PASSWORD` | Credenciales Basic Auth que usa `/register` |
| `REQ_CUSTOMER_USERNAME` / `REQ_CUSTOMER_PASSWORD` | Credenciales Basic Auth que usa `/sendSMS` |
| `FIREBASE_SERVICE_ACCOUNT_JSON` | Contenido JSON completo de la cuenta de servicio Firebase |
| `CORS_ALLOWED_ORIGIN` | Origen del frontend, por ejemplo `https://mi-app.example` |

El contenedor Debian incluye el almacén de certificados del sistema; `DB_SSL_CA` por defecto apunta a `/etc/ssl/certs/ca-certificates.crt`. Solo define `DB_SSL_CA` si necesitas indicar otra ruta.

`/register` consulta `usuario` mediante la conexión `SMS_ADMIN_DB_*` y guarda el dispositivo en la base `DB_*` del gateway. Configura la segunda conexión con credenciales de solo lectura y limita su acceso de red. No agregues credenciales ni archivos `.env` al repositorio.

No agregues credenciales, archivos `.env` ni el JSON de Firebase al repositorio. El Dockerfile solo copia los archivos PHP y `public/`, por lo que no empaqueta el JSON local ignorado por Git.

## Rutas

- `GET /health` responde `{"status":"ok"}`.
- `POST /register` recibe `SMS_CODE` y `FCM_TOKEN`, valida el administrador y vincula el dispositivo.
- `POST /sendSMS` recibe `PHONE` y `MESSAGE`, además de `SMS_CODE` o `ADMIN_ID`, y envía al dispositivo vinculado. El mensaje FCM incluye `sms_number`; la app Android debe leer esa clave para elegir el número de salida.

Ambas rutas POST requieren `Authorization: Basic ...` y esperan los campos de formulario que ya consume la aplicación.

## Límite de red a tener en cuenta

La documentación actual de Vercel indica que las imágenes de contenedor todavía no admiten Static IPs ni Secure Compute. Si el firewall de TiDB está restringido a IPs específicas, estas funciones Docker podrían no conectarse. No abras el acceso de TiDB sin evaluar esa exposición; considera alojar este backend en un servicio con egreso fijo si necesitas mantener una lista IP cerrada.
