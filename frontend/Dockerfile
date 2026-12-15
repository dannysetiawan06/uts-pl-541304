# Stage 1: Build SPA assets (pinned Node 20 Alpine)
FROM node:20.19.0-alpine AS builder

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

# Stage 2: Hardened Unprivileged Nginx Runtime (non-root user 'nginx', port 8080)
FROM nginxinc/nginx-unprivileged:1.27.4-alpine AS runner

COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
