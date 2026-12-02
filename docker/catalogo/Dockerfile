# docker/catalogo/Dockerfile - Catalogo publico de IMPORTEK servido con nginx
FROM nginx:1.27-alpine
LABEL org.opencontainers.image.title="importek-catalogo" org.opencontainers.image.vendor="IMPORTEK Store"
COPY html/ /usr/share/nginx/html/
COPY nginx.conf /etc/nginx/conf.d/default.conf
HEALTHCHECK --interval=30s --timeout=3s CMD wget -qO- http://127.0.0.1/ >/dev/null || exit 1
