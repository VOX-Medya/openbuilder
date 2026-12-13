# Parity check

1. Fresh WordPress with Elementor, the premium add-on and OpenBuilder installed,
   and the `ob-hello` / `ob-classic` fixture themes from `tests/fixtures/themes`.
2. `php boot.php setup.php ob-hello elementor,elementor-pro` then
   `php boot.php fixtures.php` (creates content and templates with the add-on).
3. Serve the site on localhost:8080 and run `./render.sh out/pro`.
4. `php boot.php setup.php ob-hello elementor,openbuilder`, then `./render.sh out/ob`.
5. `python3 normalize.py out/pro norm/pro` and the same for `out/ob`, then diff
   the `.body`, `.css` and `.links` files.

`boot.php` loads `/srv/wp/wp-load.php`; change the path for your setup.
