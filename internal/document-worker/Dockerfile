FROM php:8.4-cli-alpine
RUN addgroup -g 10001 app && adduser -D -u 10001 -G app app
WORKDIR /srv
COPY --chown=app:app app/Services/Documents/InvoicePdf.php app/Services/Documents/InvoicePdf.php
COPY --chown=app:app internal/document-worker/router.php internal/document-worker/router.php
USER app
EXPOSE 8090
CMD ["php","-d","display_errors=0","-d","expose_php=0","-d","allow_url_fopen=0","-d","allow_url_include=0","-d","memory_limit=32M","-d","max_execution_time=5","-S","0.0.0.0:8090","-t","internal/document-worker","internal/document-worker/router.php"]
