# Pediatric Clinic Appointment Management System

Course 603490, Group 3. This training copy derives from the group’s Phase 2 native PHP application and Haya’s PHPUnit, Docker and CI configuration. The group keeps the original authorship and commit chain in its local reference repository. The public candidate starts with a separate history to exclude unverified data. Required CI checks cover both images, integration, PHPUnit, dependency review and the Cloud gate. Configure SONAR_PROJECT_KEY and SONAR_ORGANIZATION as repository variables and SONAR_TOKEN only as an Actions secret.

## Local demo

Use only synthetic data. The schema seeds two fictional families and six clinicians. Account passwords start locked. PHP 8.4 CLI can prepare a private directory outside this checkout. Choose a new path on a private drive outside web roots. Do not add that directory to version control or screenshots.

~~~powershell
php tools/prepare-demo.php D:/ClinicGroup3-PrivateDemo
docker compose --env-file D:/ClinicGroup3-PrivateDemo/demo.env -f compose.yaml -f compose.demo.yaml config --quiet
docker compose --env-file D:/ClinicGroup3-PrivateDemo/demo.env -f compose.yaml -f compose.demo.yaml up -d --build app
~~~

Use a fresh isolated Compose project with unused volumes. The database initializes the schema and then applies per-account hashes at first startup only. A pre-existing data volume will not be reseeded. Do not delete or reuse other projects’ volumes. Keep the generated directory private. It contains a local sign-in list, initialization SQL and database environment settings. Never reuse these passwords elsewhere. The optional external chat key stays unset.

Open the application at http://localhost:8080/pediatric-clinic/ after MySQL and Apache start. The legacy installer is excluded from the Docker image. Never expose the repository root or local bootstrap files as a web server. Do not submit personal information, API keys or raw logs.
