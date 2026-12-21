FROM python:3.12-slim

RUN useradd --create-home --uid 10001 --shell /usr/sbin/nologin sandbox

WORKDIR /app
COPY docker/sandbox/server.py /app/server.py

RUN chown -R sandbox:sandbox /app

USER sandbox

EXPOSE 9090

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    SANDBOX_PORT=9090

CMD ["python", "/app/server.py"]
