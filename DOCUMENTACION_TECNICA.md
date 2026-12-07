# Documentación Técnica — Alertas Valles

> Proyecto: Alertas Valles  
> Fecha: 2026-12-06  
> Repositorio: `alertas-valles`

---

## 1. Portada
- **Nombre del proyecto:** Alertas Valles
- **Tipo:** Sistema de monitoreo y alertas ambientales (MVP)
- **Componentes:** API Backend + App Android + Flujo n8n/Telegram + Web
- **Autor(es):** <!-- Agregar nombres -->
- **Materia/Curso:** <!-- Agregar -->
- **Profesor:** <!-- Agregar -->
- **Institución:** <!-- Agregar -->

**[CAPTURA 01 - Portada / logo del proyecto]**  
`![Portada](docs/img/01-portada.png)`

---

## 2. Índice
1. Portada
2. Índice
3. Descripción general
4. Objetivos
5. Alcance y limitaciones
6. Arquitectura del sistema
7. Tecnologías utilizadas
8. Estructura del repositorio
9. Backend (API Laravel)
10. Base de datos
11. Simulación de datos
12. Despliegue en Render (API pública)
13. Flujo n8n + Telegram
14. Aplicación Android
15. Página web
16. Pruebas y evidencias
17. Seguridad y configuración
18. Manual de ejecución
19. Problemas encontrados y soluciones
20. Trabajo futuro
21. Conclusiones
22. Anexos (capturas)

---

## 3. Descripción general
Alertas Valles es un MVP para monitoreo ambiental de la Región Valles. El sistema centraliza lecturas de sensores, alertas y avisos en una API, y permite consultarlos desde distintos clientes: app Android, flujo de automatización en n8n (Telegram) y una página web.

La fuente de datos real (BD de la escuela) solo es accesible dentro de la red institucional, por lo que para la demo se utiliza un simulador que genera lecturas/alertas/avisos de forma periódica.

**[CAPTURA 02 - Vista general del sistema en funcionamiento]**  
`![Vista general](docs/img/02-vista-general.png)`

---

## 4. Objetivos
### Objetivo general
- Implementar un sistema funcional que publique y consulte información ambiental (lecturas, alertas y avisos) mediante una API pública.

### Objetivos específicos
- Desarrollar una API REST en Laravel para gestionar lecturas, alertas, mensajes y autenticación.
- Publicar la API en una URL pública para su consumo por clientes externos.
- Conectar un flujo n8n que consulte la API y responda por Telegram.
- Consumir la API desde una aplicación Android.
- Mostrar datos en una página web.
- Simular la generación de datos cuando no hay acceso a la BD real.

---

## 5. Alcance y limitaciones
### Alcance (lo que sí incluye)
- API REST funcional con endpoints públicos y protegidos.
- Base de datos PostgreSQL persistente (Render).
- Simulador de lecturas/alertas/avisos.
- Flujo n8n con agente de IA y herramientas HTTP para consultar la API.
- Bot de Telegram que responde consultas.
- Web estática que consume la API.
- App Android que consume la API.

### Limitaciones
- La BD real de sensores está en la red de la escuela (no accesible desde internet).
- El simulador sustituye a la fuente real para la demo.
- En plan free de Render, el servicio web entra en reposo tras ~15 min sin actividad (cold start de 30–60 s).
- La BD Postgres free de Render tiene límite de almacenamiento (1 GB) y expiración según plan free.
- Sin simulación continua 24/7 garantizada en free tier (se ejecuta mientras el servicio está despierto).

**[CAPTURA 03 - Diagrama de alcance / límites]**  
`![Alcance](docs/img/03-alcance.png)`

---

## 6. Arquitectura del sistema
### Diagrama lógico
```text
[Simulador demo:simulate] --(inserta)--> [PostgreSQL]
                                              |
                                              v
                                      [API Laravel / Render]
                                   https://alertas-valles-api.onrender.com
                                      /        |         \
                                     /         |          \
                          [App Android]     [n8n local]    [Web]
                                                  \
                                               [Telegram Bot]
```

### Flujo de datos
1. El simulador genera lecturas/alertas/avisos en la BD.
2. La API Laravel expone los datos por endpoints REST.
3. Los clientes (Android, n8n, web) consultan la misma URL pública.
4. n8n usa un agente de IA + herramientas HTTP para consultar la API y responder en Telegram.

### Decisión de diseño
- Se usó **una sola fuente de verdad**: la API + BD.
- Los clientes no se conectan entre sí; todos consumen la API.

**[CAPTURA 04 - Diagrama de arquitectura]**  
`![Arquitectura](docs/img/04-arquitectura.png)`

---

## 7. Tecnologías utilizadas
### Backend
- PHP 8.4 (compatible con dependencias del proyecto)
- Laravel 13
- Laravel Sanctum (tokens de autenticación)
- PostgreSQL (producción/Render)
- SQLite (desarrollo local, opcional)
- Composer

### Automatización / Bot
- n8n (Docker/local)
- Telegram Bot API
- Google Gemini (modelo de chat para el agente en n8n / endpoint de chat en API)
- ngrok (túnel para exponer n8n local a Telegram)

### Frontend / clientes
- Android (Kotlin, Retrofit, DataStore)
- Web: HTML + CSS + JavaScript (fetch API)

### Infraestructura
- Render (Web Service + PostgreSQL)
- Docker (Dockerfile para despliegue)
- Git/GitHub

**[CAPTURA 05 - Stack tecnológico]**  
`![Stack](docs/img/05-stack.png)`

---

## 8. Estructura del repositorio
```text
alertas-valles/
├── backend/                  # API Laravel
│   ├── app/
│   │   ├── Console/Commands/ # Importador CSV y simulador
│   │   ├── Http/Controllers/Api/
│   │   ├── Models/
│   │   └── Services/         # GeminiService
│   ├── config/
│   ├── database/
│   │   ├── data/datos.csv
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/api.php
│   ├── Dockerfile
│   └── .env.example
├── android/                  # App Android (Kotlin)
├── web/                      # Página web estática
├── docs/                     # Carpeta para GitHub Pages / capturas
├── postman/                  # Colecciones/entornos
├── render.yaml               # Blueprint de despliegue Render
├── iniciar-demo.ps1          # Arranque local API + simulador
└── README.md
```

**[CAPTURA 06 - Estructura del repositorio]**  
`![Estructura](docs/img/06-estructura.png)`

---

## 9. Backend (API Laravel)
### 9.1 Descripción
API REST que centraliza la información del sistema: usuarios, lecturas de sensores, alertas y mensajes. También incluye un endpoint de chat con Gemini.

### 9.2 URL base
- Local: `http://localhost:8000`
- Producción: `https://alertas-valles-api.onrender.com`

### 9.3 Endpoints

| Método | Endpoint | Auth | Descripción |
|---|---|---:|---|
| POST | `/api/register` | No | Registro de usuario (`name`, `email`, `password`) y suscripción a Región Valles |
| POST | `/api/login` | No | Login, devuelve token |
| GET | `/api/me` | Sí (Bearer) | Datos del usuario autenticado |
| POST | `/api/logout` | Sí (Bearer) | Cierra sesión (revoca token) |
| GET | `/api/readings/latest?estacion=Estacion_02` | No | Última lectura por sensor |
| GET | `/api/readings?estacion=Estacion_02&sensor_name=Temperatura&limit=100` | No | Historial de lecturas |
| GET | `/api/alerts` | No | Lista de alertas activas |
| POST | `/api/alerts` | Sí (Bearer) | Crear alerta |
| GET | `/api/messages` | No | Lista de avisos/mensajes |
| POST | `/api/chat` | No | Chat con IA (`message`, opcional `history[]`) |

### 9.4 Ejemplo de respuesta (lecturas latest)
```json
{
  "estacion": "Estacion_02",
  "fecha": "2026-12-06 17:40:46",
  "readings": [
    { "sensor_name": "Temperatura", "sensor_dato": "17.9", "fecha": "2026-12-06T17:40:46.000000Z" }
  ]
}
```

### 9.5 Autenticación
- Se usa **Laravel Sanctum** con Bearer Token.
- Endpoints protegidos: `/api/me`, `/api/logout`, `/api/alerts` (POST).

**[CAPTURA 07 - Prueba de endpoint /api/alerts en navegador]**  
`![Endpoint alerts](docs/img/07-endpoint-alerts.png)`

**[CAPTURA 08 - Prueba de endpoint /api/readings/latest]**  
`![Endpoint readings](docs/img/08-endpoint-readings.png)`

---

## 10. Base de datos
### 10.1 Motor
- **Producción:** PostgreSQL (Render) — persistente.
- **Local:** SQLite (opcional, para desarrollo).

### 10.2 Tablas principales
- `users` — usuarios
- `personal_access_tokens` — tokens Sanctum
- `zones` — zonas (Región Valles)
- `zone_user` — relación usuario-zona
- `sensor_readings` — lecturas de sensores
- `alerts` — alertas
- `messages` — avisos/comunicados
- `cache`, `jobs` — tablas de soporte Laravel

### 10.3 Modelos (Laravel)
- `User`
- `Zone`
- `SensorReading`
- `Alert`
- `Message`

### 10.4 Campos relevantes
**sensor_readings**: `estacion`, `sensor_name`, `sensor_dato`, `fecha`  
**alerts**: `zone_id`, `title`, `description`, `level`, `source`, `active`, `starts_at`, `ends_at`  
**messages**: `zone_id`, `title`, `body`, `source`, `published_at`

**[CAPTURA 09 - Migraciones / esquema de BD]**  
`![BD](docs/img/09-bd.png)`

---

## 11. Simulación de datos
### 11.1 Motivo
No se cuenta con acceso continuo a la BD real (solo red de la escuela), por lo que se simulan datos para la demo.

### 11.2 Comando
```bash
php artisan demo:simulate --loop --minutes=15
```
- Genera lecturas para la estación `Estacion_02`.
- Genera una alerta y un aviso por ciclo.
- `--loop` mantiene la ejecución continua.
- `--minutes` define el intervalo.

### 11.3 Importación de CSV
```bash
php artisan sensor:import --truncate
```
Importa lecturas desde `backend/database/data/datos.csv`.

### 11.4 Comportamiento en Render
- Al iniciar el contenedor se ejecutan migraciones y seed.
- El simulador se ejecuta en segundo plano (según Dockerfile).
- En plan free, el servicio duerme tras inactividad: el simulador corre mientras el servicio está despierto.

**[CAPTURA 10 - Salida del simulador en consola]**  
`![Simulador](docs/img/10-simulador.png)`

---

## 12. Despliegue en Render (API pública)
### 12.1 Componentes
- **Web Service** (Docker): `alertas-valles-api`
- **PostgreSQL**: `alertas-valles-db`

### 12.2 Archivos de despliegue
- `render.yaml` — blueprint (servicio + BD + variables)
- `backend/Dockerfile` — imagen PHP 8.4 + extensiones + composer + arranque
- `backend/.dockerignore`

### 12.3 Variables de entorno (Render)
- `APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`
- `APP_KEY` (generada)
- `APP_URL` (URL pública)
- `DB_CONNECTION=pgsql`
- `DB_URL` (connectionString de Render Postgres)
- `DB_SSLMODE=require`
- `GEMINI_API_KEY`, `GEMINI_MODEL`

### 12.4 Arranque del contenedor
```sh
php artisan migrate --force && php artisan db:seed --force && php artisan demo:simulate --loop --minutes=15 & exec php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
```

### 12.5 URL pública
- `https://alertas-valles-api.onrender.com`

**[CAPTURA 11 - Dashboard de Render (servicio live)]**  
`![Render](docs/img/11-render.png)`

**[CAPTURA 12 - Variables de entorno en Render]**  
`![Render env](docs/img/12-render-env.png)`

---

## 13. Flujo n8n + Telegram
### 13.1 Objetivo
Permitir consultar la API mediante Telegram usando un agente de IA.

### 13.2 Arquitectura del flujo
```text
Telegram Trigger -> AI Agent -> Telegram Send Message
                     |-- Google Gemini Chat Model
                     |-- HTTP Request Tool (ObtenerAlertas)
                     |-- HTTP Request Tool (ObtenerAvisos)
                     |-- HTTP Request Tool (ObtenerLecturas)
```

### 13.3 Configuración
- **Telegram Trigger**: recibe mensajes del bot.
- **AI Agent**:
  - Input: `{{ $json.message.text }}`
  - System message: asistente de Alertas Valles que consulta herramientas.
- **Google Gemini Chat Model**: credencial Gemini.
- **HTTP Request Tools**:
  - `GET https://alertas-valles-api.onrender.com/api/alerts`
  - `GET https://alertas-valles-api.onrender.com/api/messages`
  - `GET https://alertas-valles-api.onrender.com/api/readings/latest?estacion=Estacion_02`
- **Telegram Send Message**:
  - Chat ID: `{{ $('Telegram Trigger').item.json.message.chat.id }}`
  - Text: `{{ $json.output }}`
  - Parse Mode: ninguno (para evitar errores de entidades).

### 13.4 Túnel (ngrok)
Como n8n corre local en Docker, se usa ngrok para exponer n8n a Telegram:
```bash
ngrok http 5678 --url https://discount-outreach-ideally.ngrok-free.dev
```

**[CAPTURA 13 - Flujo de n8n completo]**  
`![n8n flujo](docs/img/13-n8n-flujo.png)`

**[CAPTURA 14 - Configuración del AI Agent / tools]**  
`![n8n agent](docs/img/14-n8n-agent.png)`

**[CAPTURA 15 - Respuesta del bot en Telegram]**  
`![Telegram](docs/img/15-telegram.png)`

---

## 14. Aplicación Android
### 14.1 Descripción
App Android (Kotlin) que consume la API para mostrar alertas, lecturas, avisos y chat.

### 14.2 Configuración de conexión
- `ApiConfig.kt` define `DEFAULT_BASE_URL`.
- La URL del servidor se puede configurar desde la app (ServerConfig) y se guarda en DataStore.
- Para producción se apunta a: `https://alertas-valles-api.onrender.com/`

### 14.3 Módulos/pantallas (según proyecto)
- Login / Registro
- Home
- Lecturas
- Alertas
- Mensajes/Avisos
- Chat

**[CAPTURA 16 - Pantalla de configuración de URL en Android]**  
`![Android config](docs/img/16-android-config.png)`

**[CAPTURA 17 - Pantalla de alertas en Android]**  
`![Android alertas](docs/img/17-android-alertas.png)`

**[CAPTURA 18 - Pantalla de lecturas en Android]**  
`![Android lecturas](docs/img/18-android-lecturas.png)`

---

## 15. Página web
### 15.1 Descripción
Página web estática que consulta la API pública y muestra alertas y últimas lecturas.

### 15.2 Archivo principal
- `web/index.html`

### 15.3 Funcionamiento
- `fetch()` a `GET /api/alerts`
- `fetch()` a `GET /api/readings/latest?estacion=Estacion_02`
- Actualización automática cada 60 segundos.

### 15.4 Hosting
- Opción: Firebase Hosting
- Opción: GitHub Pages (carpeta `/docs`)

**[CAPTURA 19 - Web mostrando datos]**  
`![Web](docs/img/19-web.png)`

---

## 16. Pruebas y evidencias
### 16.1 Pruebas realizadas
- Verificación de API pública en navegador (`/api/alerts`, `/api/readings/latest`).
- Prueba de flujo n8n consultando API y respondiendo en Telegram.
- Prueba de web local consumiendo la API.
- Validación de despliegue en Render.

### 16.2 Resultados
- API pública operativa.
- BD con datos persistentes y lecturas generadas.
- Bot responde consultas de alertas y lecturas.

**[CAPTURA 20 - Respuesta JSON de la API]**  
`![Prueba API](docs/img/20-prueba-api.png)`

**[CAPTURA 21 - Ejecución local / Docker n8n]**  
`![Prueba n8n](docs/img/21-prueba-n8n.png)`

---

## 17. Seguridad y configuración
- No subir `.env` al repositorio (contiene secretos).
- `GEMINI_API_KEY` se configura como variable de entorno en Render/local.
- Tokens de API con Sanctum (Bearer).
- `APP_DEBUG=false` en producción.
- CORS por defecto de Laravel permite consumo desde clientes web (API `api/*`).
- Recomendación: proteger endpoints de ingesta futuros con token.

**[CAPTURA 22 - .env.example / configuración]**  
`![Seguridad](docs/img/22-seguridad.png)`

---

## 18. Manual de ejecución
### 18.1 Local (Windows/PowerShell)
```powershell
cd backend
copy .env.example .env
composer install
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan sensor:import --truncate
php artisan serve
```
Simulador (otra terminal):
```powershell
cd backend
php artisan demo:simulate --loop --minutes=15
```

### 18.2 Producción (Render)
- Push a GitHub.
- Render Blueprint (`render.yaml`).
- Verificar `https://<url>/api/alerts`.

---

## 19. Problemas encontrados y soluciones
| Problema | Causa | Solución |
|---|---|---|
| Fallo de build en Render (composer) | Dockerfile usaba PHP 8.3 y el lock requería PHP 8.4 | Cambiar imagen a `php:8.4-cli` |
| Error de migración en Postgres (`zones` no existe) | Orden de migraciones: `alerts/messages` antes que `zones` | Renombrar migración de `zones` para ejecutarse antes |
| Error Telegram “can't parse entities” | Texto con Markdown inválido | Poner Parse Mode en None en nodo Telegram |
| Web no mostraba lecturas | API `latest` devuelve `readings` y la web leía `data` | Ajustar `web/index.html` |
| Web no cargaba datos localmente | URL placeholder / Render dormido | Poner URL real y despertar servicio |

**[CAPTURA 23 - Error de Render y solución]**  
`![Errores](docs/img/23-errores.png)`

---

## 20. Trabajo futuro
- Endpoint de ingesta `POST /api/readings` (con token) para recibir datos reales.
- Script/agente en red escolar que lea BD real y haga POST a la API pública.
- Histórico/gráficas en web.
- Notificaciones push en Android.
- Reducir tiempo de cold start (plan pago / keep-alive).
- Roles y permisos de usuario.
- Pruebas automatizadas (Feature tests de endpoints).

---

## 21. Conclusiones
<!-- Redactar conclusiones personales/del equipo -->
- Se logró integrar una API pública con múltiples clientes (Android, n8n/Telegram, web).
- La arquitectura basada en una sola API simplificó la integración.
- El uso de simulación permitió demostrar el flujo sin acceso a la BD real.

---

## 22. Anexos (capturas)
Lista sugerida de capturas a incluir:
- [ ] 01 Portada
- [ ] 02 Vista general
- [ ] 03 Alcance
- [ ] 04 Arquitectura
- [ ] 05 Stack
- [ ] 06 Estructura repo
- [ ] 07 Endpoint alerts
- [ ] 08 Endpoint readings
- [ ] 09 BD/migraciones
- [ ] 10 Simulador
- [ ] 11 Render servicio
- [ ] 12 Render env vars
- [ ] 13 Flujo n8n
- [ ] 14 Config AI Agent
- [ ] 15 Telegram respuesta
- [ ] 16 Android config URL
- [ ] 17 Android alertas
- [ ] 18 Android lecturas
- [ ] 19 Web
- [ ] 20 Prueba API
- [ ] 21 Docker/n8n local
- [ ] 22 Config/seguridad
- [ ] 23 Errores y soluciones

> Guarda las imágenes en `docs/img/` con los nombres sugeridos para que los enlaces funcionen.
