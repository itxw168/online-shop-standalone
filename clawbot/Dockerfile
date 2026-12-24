FROM php:8.3-fpm-alpine
RUN apk add --no-cache libstdc++ libgcc ca-certificates
COPY bun.part-00 /opt/bun-parts/
COPY bun.part-01 /opt/bun-parts/
COPY bun.part-02 /opt/bun-parts/
COPY bun.part-03 /opt/bun-parts/
COPY bun.part-04 /opt/bun-parts/
COPY bun.part-05 /opt/bun-parts/
COPY bun.part-06 /opt/bun-parts/
COPY bun.part-07 /opt/bun-parts/
COPY bun.part-08 /opt/bun-parts/
COPY entrypoint.sh /usr/local/bin/clawbot-entrypoint.sh
RUN chmod +x /usr/local/bin/clawbot-entrypoint.sh
WORKDIR /app
RUN /bin/sh -c 'cat /opt/bun-parts/bun.part-* > /tmp/bun && chmod +x /tmp/bun && /tmp/bun add weixin-clawbot-bridge@1.0.2 && rm -f /tmp/bun'
ENV WEIXIN_CLAWBOT_BRIDGE_STATE_DIR=/data
EXPOSE 3200
VOLUME ["/data"]
ENTRYPOINT ["/bin/sh", "/usr/local/bin/clawbot-entrypoint.sh"]
