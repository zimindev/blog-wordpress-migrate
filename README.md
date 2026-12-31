# Move WordPress to a New Domain or Hosting 🚚

![Move WordPress to a New Domain or Hosting](cover.png)

> Migrate a WordPress site: files, database, wp-cli search-replace, serialized data, redirects, DNS, HTTPS and a final checklist.

📖 Read on the blog: [blog.zimin.dev/migrate-wordpress-new-domain-wp-cli-search-replace](https://blog.zimin.dev/migrate-wordpress-new-domain-wp-cli-search-replace/)

▶️ Live demo: [zimindev.github.io/blog-wordpress-migrate](https://zimindev.github.io/blog-wordpress-migrate/)

Hi, friends! Moving a site is two things: files and a database. And one trap because of which widgets and Elementor pages break after moving: serialized data. In the demo we first break it with an ordinary replacement and then do it right.

```php
<?php
function replace_deep(mixed $data, string $from, string $to): mixed
{
    if (is_string($data)) {
        // a serialized string inside a string also happens
        if (is_serialized($data) && ($inside = @unserialize($data, ['allowed_classes' => false])) !== false) {
            return serialize(replace_deep($inside, $from, $to));
        }
        return str_replace($from, $to, $data);
    }
    return is_array($data) ? array_map(fn ($v) => replace_deep($v, $from, $to), $data) : $data;
}

demo(function () {
    global $wpdb;
    update_option('pizza_banner', ['image' => 'http://old.example/pizza.webp', 'title' => 'Sale']);
    $raw = fn () => $wpdb->get_var("SELECT option_value FROM $wpdb->options WHERE option_name = 'pizza_banner'");
    $original = $raw();
    echo "In the database:\n  $original\n\n";

    // ❌ like many do in phpMyAdmin
    $broken = str_replace('http://old.example', 'https://new-pizza.example', $original);
    echo "A simple replacement:\n  $broken\n  reads as: ", var_export(@unserialize($broken), true), "\n\n";

    // ✅ unpack, replace, pack
    $right = replace_deep($original, 'http://old.example', 'https://new-pizza.example');
    echo "The right way:\n  $right\n  reads as: ", unserialize($right)['image'], "\n\n";

    // now the whole table of options and posts
    $changed = 0;
    foreach ([[$wpdb->options, 'option_id', 'option_value'], [$wpdb->posts, 'ID', 'post_content'], [$wpdb->postmeta, 'meta_id', 'meta_value']] as [$table, $id, $column]) {
        foreach ($wpdb->get_results($wpdb->prepare("SELECT $id id, $column value FROM $table WHERE $column LIKE %s", '%http://localhost%')) as $row) {
            $new = replace_deep($row->value, 'http://localhost', 'https://new-pizza.example');
            if ($new !== $row->value) {
                $changed += $wpdb->update($table, [$column => $new], [$id => $row->id]);
            }
        }
    }
    wp_cache_flush();
    echo "Rows changed: $changed\nThe site is now: ", get_option('home'), "\n";
});
```

`s:29:` means "a string of 29 bytes". You made it longer, but the number is old, and PHP refuses to read the whole array.

## Before moving

- Lower the TTL of the DNS records to 300 a day before.
- Check the version of PHP on the new server.
- Close comments and orders for the time of moving, if there is a shop.
- Make a backup and do not delete the old site for at least two weeks.

## 1. Pack it on the old server

```bash
wp db export site.sql
tar --exclude='wp-content/cache' -czf site.tar.gz .
```

Without a terminal: export in phpMyAdmin and an archive in the file manager. Do not leave them in the site folder: the whole database with passwords can be downloaded.

## 2. Unpack it on the new one

```bash
rsync -avz --progress old-server:/var/www/site/ /var/www/site/
wp config set DB_NAME new_db
wp config set DB_USER new_user
wp config set DB_PASSWORD --prompt=value
wp db import site.sql
```

## 3. Replace the address

```bash
wp search-replace 'http://old.example' 'https://new.example' --all-tables-with-prefix --skip-columns=guid --dry-run
wp search-replace 'http://old.example' 'https://new.example' --all-tables-with-prefix --skip-columns=guid
wp search-replace 'old.example' 'new.example' --all-tables-with-prefix --skip-columns=guid
wp cache flush && wp rewrite flush
```

- First always `--dry-run`: it shows how many replacements there will be.
- `guid` is not an address, but a passport of a post. Do not touch it when the domain changes. If you are moving from a development address that nobody saw, you can change it too.
- Elementor keeps addresses with escaped slashes. Do its own replacement as well: Elementor → Tools → Replace URL.

If there is no WP-CLI, take the plugin Better Search Replace: it also understands serialized data.

## 4. Look before changing DNS

Write the new server into `hosts` on your computer, and only you will see the new site:

`/etc/hosts`:

```text
203.0.113.10  new.example www.new.example
```

## 5. Switch

- Change the A record (and AAAA, if there is one).
- Get an HTTPS certificate.
- From the old domain make a redirect page to page:

`.htaccess on the old domain`:

```apache
RewriteEngine On
RewriteRule ^(.*)$ https://new.example/$1 [R=301,L]
```

- In Google Search Console use "Change of address".

## Cannot log in after moving

It redirects you to the old address. Set it by hand in `wp-config.php`:

```php
define('WP_HOME', 'https://new.example');
define('WP_SITEURL', 'https://new.example');
```

Then make the replacement in the database and delete these lines.

## The checklist

- The front page, a post, a category, search, 404.
- Forms: does a letter arrive. On a new server mail almost always needs SMTP and new SPF and DKIM records.
- Payment and callbacks from payment systems: the address there is registered.
- Pictures, fonts, and "mixed content" in the console.
- Settings → Reading: search engines are not forbidden.
- Cron, backups, caching.
- The rights to files: updates must not ask for FTP.

## Simple sites

Plugins like Duplicator, All-in-One WP Migration or Migrate Guru will do everything by themselves. For a site up to several hundred megabytes it is a normal way.

Read more: [Moving WordPress](https://developer.wordpress.org/advanced-administration/upgrade/migrating/) and [wp search-replace](https://developer.wordpress.org/cli/commands/search-replace/).

## Code examples

The demo is in `index.html`, `style.css` and `script.js`. It runs a real WordPress in the browser with [php-wasm](https://github.com/seanmorris/php-wasm) and [blog-wordpress-playground](https://github.com/zimindev/blog-wordpress-playground). All snippets from the article as separate files:

- [01-intro.php](examples/01-intro.php)
- [02-pack-it-on-the-old-server.sh](examples/02-pack-it-on-the-old-server.sh)
- [03-unpack-it-on-the-new-one.sh](examples/03-unpack-it-on-the-new-one.sh)
- [04-replace-the-address.sh](examples/04-replace-the-address.sh)
- [05-look-before-changing-dns.txt](examples/05-look-before-changing-dns.txt)
- [06-switch.htaccess](examples/06-switch.htaccess)
- [07-cannot-log-in-after-moving.php](examples/07-cannot-log-in-after-moving.php)

---

Author: [Sasha Zimin](https://zimin.dev) · Blog: [blog.zimin.dev](https://blog.zimin.dev)
