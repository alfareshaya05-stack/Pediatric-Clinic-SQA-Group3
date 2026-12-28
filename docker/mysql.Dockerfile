# Rebuild with --pull on a clean runner. Keep the official 8.4 entrypoint.
FROM mysql:8.4
USER root
RUN microdnf -y upgrade && microdnf clean all
USER mysql
