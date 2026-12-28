# The entrypoint starts as mysql. It needs neither a root handoff nor MySQL Shell.
# Keep the standard client and dump tool for health checks and logical backups.
FROM mysql:8.4
USER root
RUN microdnf -y upgrade \
 && microdnf -y remove mysql-shell \
 && microdnf clean all \
 && unlink /usr/local/bin/gosu \
 && ! command -v mysqlsh \
 && ! command -v gosu \
 && mysql --version && mysqld --version && mysqldump --version
USER mysql
