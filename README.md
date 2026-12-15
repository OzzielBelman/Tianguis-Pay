# Pey CoDi — cobros con Laravel 11

Integración con la API de Pey (`https://api.pey.mx`), hecha a partir de `pey-openapi.json` (versión 2026-10-20):

| Módulo | Endpoints de Pey | Modelo |
|---|---|---|
| QR CoDi (cobro rápido) | `POST /codi/qr`, `GET /transaction/codi/qr/{id}` | `CodiQr` |
| Push CoDi | `POST /codi/pn`, `GET /transaction/{id}` | `CodiPushNotification` |
| Cuentas bancarias | `POST /bank-account`, `GET /bank-account/{id}`, `GET /transaction/bank-account/{id}` | `BankAccount` |
| Ligas de pago | `POST /payment-link/create`, `POST /payment-link/update`, `GET /payment-link/{id}` | `PaymentLink` |
| Transacciones | `GET /transaction/{id}`, `GET /transaction/api-key` | `PeyTransaction` |

## Puesta en marcha

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # solo si no existe .env
# Edita .env y pon PEY_API_KEY=...
php artisan migrate
php artisan serve          # http://127.0.0.1:8000
php artisan schedule:work  # (otra terminal) sincroniza estatus cada 5 min
```

Variables de entorno:

```dotenv
PEY_BASE_URL=https://api.pey.mx
PEY_API_KEY=            # Bearer token; solo vive en el backend
PEY_CONNECT_TIMEOUT=5
PEY_TIMEOUT=20
```

> Pey no tiene sandbox todavía: su documentación recomienda probar en producción con montos pequeños, como $0.01 MXN.

## Arquitectura

```
app/
├── Console/Commands/PeySync.php          pey:sync → consulta en Pey lo que sigue abierto
├── Enums/                                Estatus (con label + badge), tipos de entidad y de origen
├── Http/
│   ├── Controllers/                      Un controlador delgado por módulo
│   └── Requests/                         Reglas del contrato (+ Concerns/HasPeyMetadata)
├── Models/                               Eloquent con ULID (+ Concerns/TracksPeyErrors)
├── Rules/Clabe.php                       Valida el dígito verificador de la CLABE
└── Services/Pey/
    ├── PeyClient.php                     HTTP: token, timeouts, reintentos solo en GET, errores tipados
    ├── Exceptions/PeyApiException.php    Todos los `error.type` del spec → mensaje en español
    ├── Data/                             DTOs de las respuestas
    ├── Concerns/HandlesPeyCalls.php      Registra el error en el modelo, escribe log y relanza
    ├── CodiQrService / CodiPushService / BankAccountService / PaymentLinkService
    └── TransactionSyncService.php        Upsert por pey_id y enlace polimórfico con su origen
```

Flujo de cada operación que crea algo en Pey:

1. Se inserta el registro local en un estado inicial (`PENDING`, `SENDING`, `REGISTERING` o `CREATING`). Así queda rastro aunque la llamada falle.
2. Se llama a Pey **sin reintentos**: ningún POST es idempotente.
3. Si sale bien, se guarda la respuesta y se limpian los campos `last_*`.
4. Si falla, el estado pasa a `FAILED`, se guardan `last_error_type`, `last_request_id` y `last_http_status`, se escribe un log sin la API Key ni la metadata, y la UI muestra el mensaje con su `requestId`.

## Decisiones tomadas a partir del spec

- **No hay webhooks** en el spec (`webhooks: []`). Por eso los estatus se actualizan consultando la API: con los botones "Consultar…" o con `pey:sync` cada 5 minutos. Si Pey responde 429, el comando se detiene para no gastar más cuota.
- **Un QR CoDi puede pagarse varias veces** mientras no expire. Por eso `PAID` significa "tiene al menos un pago" y `paid_at` guarda la fecha del primero.
- El `201` de `/codi/qr` no devuelve la fecha de expiración, así que `expires_at` se calcula localmente. Si `qrImage` llega `null`, el QR se dibuja en el navegador a partir de `qrString`.
- Si hay timeout de red al crear (`CONNECTION_ERROR`), el resultado es incierto: el registro queda `FAILED`, pero el QR, push o liga pudo haberse creado en Pey.
- `metadata` vacía nunca se envía, porque PHP serializa `[]` como arreglo JSON y no como objeto.
- El spec no fija longitud máxima para el concepto de un push. Aquí se limita a 255 caracteres; en QR son 40.
- La CLABE y el teléfono se muestran enmascarados en los listados.

## Pruebas

```bash
php artisan test
```

Usan `Http::fake()` con `preventStrayRequests()`, así que nunca llaman a la API real. Cubren las reglas del contrato, los errores tipados, que los POST no se reintenten y los GET sí ante 503, la sincronización, el enlace de transacciones con su origen y el corte por 429.

## Pendiente antes de producción

- **Autenticación.** Las rutas no tienen `auth`. Instala Laravel Breeze (`composer require laravel/breeze --dev && php artisan breeze:install blade`) y envuelve `routes/web.php` en `Route::middleware('auth')`. Las columnas `user_id` ya existen.
- Políticas (`Gate` o `Policy`) para que cada usuario vea solo sus registros.
- Un cron de `php artisan schedule:run` cada minuto.
