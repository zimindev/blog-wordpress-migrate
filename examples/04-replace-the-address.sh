wp search-replace 'http://old.example' 'https://new.example' --all-tables-with-prefix --skip-columns=guid --dry-run
wp search-replace 'http://old.example' 'https://new.example' --all-tables-with-prefix --skip-columns=guid
wp search-replace 'old.example' 'new.example' --all-tables-with-prefix --skip-columns=guid
wp cache flush && wp rewrite flush
