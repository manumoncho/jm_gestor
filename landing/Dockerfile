# Etapa 1: Compilar frontend React + Vite
FROM node:22-alpine AS builder

WORKDIR /app

COPY package.json package-lock.json* ./
RUN npm ci

COPY index.html vite.config.js ./
COPY src ./src
RUN npm run build

# Etapa 2: Runtime mínimo con Express + bundle estático
FROM node:22-alpine AS runtime

WORKDIR /app

ENV NODE_ENV=production
ENV PORT=3000

COPY package.json package-lock.json* ./
RUN npm ci --omit=dev

COPY server ./server
COPY --from=builder /app/dist ./dist

USER node

EXPOSE 3000

CMD ["node", "server/index.js"]
