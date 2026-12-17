# =============================================================================
# Frontend Dockerfile — Hardened Multi-Stage Build (Pinned + Non-Root)
# Stage 1 : node:22.24.0-alpine3.25 → build Vite/Vue SPA
# Stage 2 : nginx:1.30.9-alpine     → serve static files as non-root user (nginx)
# =============================================================================

# ── Stage 1: Build ────────────────────────────────────────────────────────────
FROM node:22.24.0-alpine3.25 AS builder

WORKDIR /app

# Layer cache: copy lock files first so npm ci only re-runs on dependency changes
COPY package.json package-lock.json ./
RUN npm ci

# VITE_API_URL is embedded at build time by Vite (import.meta.env.VITE_API_URL)
ARG VITE_API_URL=/api
ENV VITE_API_URL=${VITE_API_URL}

# Copy source and build for production
COPY . .
RUN npm run build

# ── Stage 2: Hardened Non-Root Serve ──────────────────────────────────────────
FROM nginx:1.30.9-alpine AS runner

# Upgrade OS packages to patch known CVEs, then configure Nginx for non-root:
# - Move PID file to /tmp/nginx.pid (writable by non-root)
# - Remove "user nginx;" directive (only valid when master runs as root)
# - Transfer ownership of Nginx cache, logs, config, and webroot to nginx:nginx
RUN apk upgrade --no-cache \
    && rm -f /etc/nginx/conf.d/default.conf \
    && sed -i 's|^user  nginx;|# user nginx;|' /etc/nginx/nginx.conf \
    && sed -i 's|pid .*nginx.pid;|pid /tmp/nginx.pid;|g' /etc/nginx/nginx.conf \
    && chown -R nginx:nginx /var/cache/nginx /var/log/nginx /etc/nginx/conf.d /usr/share/nginx/html \
    && touch /tmp/nginx.pid \
    && chown nginx:nginx /tmp/nginx.pid

# Copy custom nginx config (listens on unprivileged port 8080) with nginx ownership
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

# Copy only compiled static files with nginx ownership — node_modules NOT included
COPY --chown=nginx:nginx --from=builder /app/dist /usr/share/nginx/html

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
