FROM node:22-alpine

WORKDIR /app

# Instalar pnpm
RUN --network=host corepack enable && corepack prepare pnpm@9.7.0 --activate

# Copiar manifiestos del monorepo primero (cache de capas)
COPY package.json pnpm-workspace.yaml pnpm-lock.yaml ./
COPY packages/ts-config/ ./packages/ts-config/
COPY apps/frontend/package.json ./apps/frontend/

# Instalar dependencias usando el lockfile
RUN --network=host pnpm install --frozen-lockfile

# Copiar el resto del frontend (incluyendo .env)
COPY apps/frontend/ ./apps/frontend/

WORKDIR /app/apps/frontend

EXPOSE 5173

CMD ["pnpm", "dev", "--host"]
