Projekti tööle panek:

git clone https://github.com/MikkMuuga/Filmifestival.git
cd Filmifestival
echo "DB_PASSWORD=$(openssl rand -hex 16)" > .env
docker compose up --build -d
docker compose exec web php app/update-db.php
docker compose exec web php app/import.php
docker compose exec web php app/create-user.php