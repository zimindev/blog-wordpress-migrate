rsync -avz --progress old-server:/var/www/site/ /var/www/site/
wp config set DB_NAME new_db
wp config set DB_USER new_user
wp config set DB_PASSWORD --prompt=value
wp db import site.sql
