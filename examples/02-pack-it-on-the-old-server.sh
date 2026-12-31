wp db export site.sql
tar --exclude='wp-content/cache' -czf site.tar.gz .
