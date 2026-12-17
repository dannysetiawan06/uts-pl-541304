# Stage 1: Build SPA assets (pinned Node 20 Alpine)
FROM node:20.19.0-alpine AS builder

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

# Stage 2: Hardened Unprivileged Nginx Runtime (non-root user 'nginx', port 8080)
FROM nginx/nginx-unprivileged:1.30.9-alpine3.24 AS runner

COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
