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
