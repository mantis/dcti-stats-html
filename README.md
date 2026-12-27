# distributed.net stats-html

PHP front end for [stats.distributed.net](http://stats.distributed.net/), backed by a PostgreSQL `stats` database.

Everyone works on a local copy of the tree. On the old dev servers, apache used virtual hosts pointing at each
developer's `~/stats-html/` (e.g. `http://bovine.statsdev.distributed.net/` served `~bovine/stats-html/`).
When you're happy with your changes and they're committed, `sudo webrootsync` updates
`/usr/local/htdocs/stats-html/` with the current tree.

Some pages (e.g. `rc5-72/index.html`) don't exist in the tree: they are regenerated every evening, and apache
falls back to `index.php` when they're missing.

## Running locally

You need PHP 8 with the `pgsql` extension, and a copy of the `stats` database.

```sh
cp etc/config.inc.default etc/config.inc    # gitignored
```

Edit `etc/config.inc`:

```php
$conn_string = 'host=localhost dbname=stats user=YOURUSER password=YOURPASS';
define('MAGIC_SECRET', 'any-long-random-string');   // participant login links
```

Then, from the repo root:

```sh
php -S localhost:8000
# if pgsql isn't enabled in php.ini:
php -d extension=pgsql -S localhost:8000
```

## Static analysis

GitHub Actions runs PHPStan at maximum level on pushes and pull requests.
To run the same check locally, enable the `gd` and `pgsql` extensions and
create `etc/config.inc` as described above. The example configuration works
without a running database.

```sh
composer install
vendor/bin/phpstan analyse --no-progress --memory-limit=1G
```

## CSS and chart JavaScript

Styling uses Tailwind. `css/default.css` is generated from `src/input.css`:

```sh
npm install
npm run build         # CSS and chart JavaScript
npm run build:css     # CSS only
npm run build:js      # uPlot and minified chart code
npm run watch:css     # rebuild on change
```

Tailwind imports uPlot's stylesheet. The JavaScript build copies the uPlot browser bundle
into `js/` and uses esbuild to minify `src/charts.js` into `js/charts.min.js`.
Chart pages include `templates/uplot.php` once and pass chart settings through HTML data
attributes. Run `npm run build` after changing chart code or upgrading uPlot and commit the
generated files with the source changes.

Rebuild and commit `css/default.css` after adding new Tailwind classes to a template.

`src/common.css` (palette, link style, sidebar `nav-*` classes) is shared with dnet-web, which keeps an identical copy
at `src/common.css`. Edit one and copy it over the other so the two sites stay in step.

## Icon sprites

The flag, CPU and OS icons (14x14) are packed into one PNG per set instead of one request per icon:

| Set   | Source icons             | Sprite                  | CSS class        |
|-------|--------------------------|-------------------------|------------------|
| flags | `images/icons/flags/*`   | `images/icons/flags.png`| `flag flag-us`   |
| CPUs  | `images/icons/cpu/*`     | `images/icons/cpu.png`  | `cpu cpu-AMD`    |
| OSes  | `images/icons/os/*`      | `images/icons/os.png`   | `os os-Linux`    |

The class suffix is the icon's filename without its extension. A bare class (`flag`, `cpu`, `os`) shows that set's
`unknown.gif`.

After adding or changing any source icon, regenerate the sprites and stylesheet (needs PHP's `gd` extension):

```sh
php misc/make_sprites.php
```

This rewrites the three sprite PNGs and `css/sprites.css`; commit all of them.

## Static pages

Some expensive pages are pre-rendered into `cache/` (gitignored) and included by the live pages:

| Cache file                        | Rendered from                                        |
|-----------------------------------|------------------------------------------------------|
| `cache/index_<project>.inc`       | `pc_index.php?project_id=<project>`                  |
| `cache/countries_o_<project>.inc` | `misc/pc_countries.php?project_id=<project>&source=o`|
| `cache/countries_y_<project>.inc` | `misc/pc_countries.php?project_id=<project>&source=y`|
| `cache/money_<project>.inc`       | `misc/pc_money.php?project_id=<project>&source=y` (not for projects 3, 5, 205) |

Rebuild them after the nightly stats run (and whenever you change one of those pages):

```sh
php static.php             # projects 5 8 24 25 26 27 28
php static.php 8 24        # specific projects
```

`static.php` runs the page scripts directly, so no web server is needed, but it does need database access (add
`-d extension=pgsql` if `pgsql` isn't in `php.ini`). If a page fails to render, the existing cache file is left
untouched and the script exits non-zero.

## To do

See `to-do.txt`. Decibel started it as a general scratchpad of items to do and items we're each planning on
tackling; the format could stand to get standardized a bit.

I like cows!
