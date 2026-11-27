# Primer arranque de vmsOpenAcars: login por usuario/contraseña

Estado: **implementado en phpVMS** (`POST /api/auth/login`). Lo que sigue es el
flujo que debe implementar el cliente.

## Por qué

Hoy el piloto tiene que copiar su `api_key` del perfil de phpVMS y pegarla en la
configuración del cliente. Para una instalación nueva eso es fricción y una
fuente de errores (clave mal copiada, caducada, regenerada). El login permite
que el cliente obtenga la clave solo, con las credenciales que el piloto ya usa
en la web.

## Flujo

1. **Primer arranque** (no hay `api_key` guardada): mostrar pantalla de login con
   **usuario** (email o pilot_id, también `VHR017`) y **contraseña**.
2. `POST /api/auth/login` con `{"login": "...", "password": "..."}`.
3. Si responde `200`: guardar `api_key` en el almacenamiento seguro del cliente
   (DPAPI en Windows) y usar `X-API-KEY` en todas las peticiones. **No guardar la
   contraseña.**
4. Si responde `401`: credenciales incorrectas, reintentar. `403`: cuenta no
   activa (mostrar el mensaje). `429`: demasiados intentos, esperar.
5. **Arranques siguientes**: usar la `api_key` guardada. Si la API responde
   `401`, la clave ya no es válida (el piloto la regeneró): volver al login.
6. La respuesta trae `created: true|false` por si queréis informar («se ha creado
   tu clave de acceso») o registrar el evento.

## Ejemplo

```http
POST https://vholar.co/api/auth/login
Content-Type: application/json

{"login": "piloto@ejemplo.com", "password": "********"}
```

```json
{
  "api_key": "9f2c1e...40 hex...",
  "created": false,
  "user": {"id": "…", "pilot_id": "17", "ident": "VHR017", "name": "…",
           "email": "…", "airline_id": "…", "rank": "Captain", "state": 1}
}
```

## Notas de seguridad y convivencia

- **HTTPS obligatorio**: la respuesta entrega una credencial de larga vida.
- La clave **no se rota** en el login: si el piloto ya tenía una, se devuelve la
  misma. Rotarla dejaría fuera a sus otros dispositivos.
- Si el piloto regenera la clave en su perfil de phpVMS, el cliente deja de
  conectar hasta que vuelva a hacer login (el `401` lo detecta).
- Límites: 10 intentos fallidos por cuenta en 15 minutos y `throttle:10,1` por
  IP. El cliente debe mostrar el error, no reintentar en bucle.
- El endpoint es público (sin `X-API-KEY`); no enviar la contraseña en la URL.

## Compatibilidad

- El login **no sustituye** a la `api_key`: solo la entrega.
- El resto de la API sigue igual (`X-API-KEY: <api_key>` sin `Bearer`).
- El perfil del piloto ya muestra/regenera la clave; no hay cambio en la web.
