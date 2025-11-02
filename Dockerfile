FROM python:3.12-slim

ENV DEBIAN_FRONTEND=noninteractive     PYTHONDONTWRITEBYTECODE=1     PYTHONUNBUFFERED=1     DAGSTER_HOME=/opt/dagster/dagster_home


RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    tini \
    php-cli \
    php-sqlite3 \
    && rm -rf /var/lib/apt/lists/*





ARG UID=1000
ARG GID=1000

# Crée un groupe et un user identiques à l'hôte
RUN addgroup --gid $GID dagster && \
    adduser --disabled-password --gecos "" --uid $UID --gid $GID dagster



WORKDIR /opt/dagster/app
RUN pip install --no-cache-dir dagster dagster-webserver
RUN mkdir -p "$DAGSTER_HOME" && printf "telemetry:\n  enabled: false\n" > "$DAGSTER_HOME/dagster.yaml"

COPY . /opt/dagster/app

EXPOSE 3000
ENTRYPOINT ["/usr/bin/tini","--"]
CMD ["dagster","dev","-h","0.0.0.0","-p","3000","-w","/opt/dagster/app/workspace.yaml"]
