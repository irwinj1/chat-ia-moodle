# Stack independiente Ollama + LiteLLM Proxy

Gateway local de modelos de IA desacoplado de `chat-innovacion`.

## Arquitectura

- **`ollama` (`ia_ollama`)**: motor de inferencia local. **No expone puertos al host** ni a la red de `chat-innovacion`; solo es accesible desde `litellm` por la red interna `ia_ollama_internal`.
- **`litellm_db` (`ia_litellm_db`)**: PostgreSQL dedicado y aislado en `ia_litellm_db_internal` para almacenar Virtual Keys, presupuestos, límites de tasa y modelos.
- **`searxng` (`ia_searxng`)**: metabuscador web self-hosted en `ia_gateway_net` sin puertos al host. Provee acceso a internet actualizado tanto a LiteLLM (`search_tools` / `/v1/search`) como al backend de `chat-innovacion`.
- **`litellm` (`ia_litellm`)**: gateway compatible con OpenAI (`/v1/models`, `/v1/chat/completions`, `/v1/search`) con gobernanza de Virtual Keys (`Authorization: Bearer <sk-...>`), límites y presupuestos.
  - Expone su panel web (`/ui`) y API **únicamente en loopback** (`http://127.0.0.1:4000`).
  - Crea la red compartida `ia_gateway_net` a la que se conecta `chat-innovacion` usando `docker-compose.gateway.yml`.

## Inicio rápido

1. Crea `.env` a partir de la plantilla y genera los secretos:
   ```bash
   cp .env.example .env
   echo "LITELLM_MASTER_KEY=sk-$(openssl rand -hex 24)"
   echo "LITELLM_SALT_KEY=sk-salt-$(openssl rand -hex 24)"
   echo "LITELLM_DB_PASSWORD=$(openssl rand -hex 16)"
   echo "LITELLM_UI_PASSWORD=$(openssl rand -hex 16)"
   echo "SEARXNG_SECRET=$(openssl rand -hex 32)"
   ```
   Coloca los valores generados en `.env`.

2. Levanta el stack (CPU o GPU NVIDIA):
   ```bash
   # Solo CPU
   docker compose up -d

   # Con GPU NVIDIA (requiere NVIDIA Container Toolkit)
   docker compose -f docker-compose.yml -f docker-compose.gpu.yml up -d
   ```

3. Descarga al menos un modelo aprobado dentro de Ollama (debe coincidir con `config/litellm/config.yaml`):
   ```bash
   docker compose exec ollama ollama pull qwen2.5:7b
   ```

4. Abre `http://127.0.0.1:4000/ui` (o usa `POST /key/generate` con `LITELLM_MASTER_KEY`) para crear:
   - Una **Virtual Key de catálogo** restringida a los modelos aprobados (`ollama/<modelo>`) → colócala en `AI_PROXY_API_KEY` dentro de `chat-innovacion/apps/backend/.env`.
   - Una **Virtual Key individual por docente** con presupuesto (`max_budget`), límites (`rpm_limit` / `tpm_limit`) y `models` permitidos → asígnala vía `PUT /api/usuarios/{id}/litellm-virtual-key`.
   - **Nunca** uses `LITELLM_MASTER_KEY` como `AI_PROXY_API_KEY` ni como clave de un docente.

5. Para el manual completo de conexión con `chat-innovacion`, consulta `../MANUAL_DESPLIEGUE_STACK.md`.
