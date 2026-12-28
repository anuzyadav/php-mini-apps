# Six small PHP apps

Plain PHP 8.3 that draws animated pictures. There is no framework, no JavaScript, no image library and no runtime dependency. Every picture on this page was written by the code in this repository.

![A girl's eyes that look around, blink and then wink](docs/blink.svg)

**Blink.** Each upper eyelid is a Bézier curve that morphs into the lower one. The lashes are planted along that curve, so they stay attached as the eye closes.

![A red rhododendron blooming in front of hills](docs/gurans.svg)

**Lali Gurans.** Nepal's national flower, grown from a seed number. The same seed always grows the same flower.

![The name ANUZ on a contribution graph, turning into the Game of Life](docs/life.svg)

**Contribution Life.** A name on a contribution graph plays Conway's Game of Life. Only cells beside a living one are checked, and only changes are written to the file.

![A maze that fills with colour and then shows its solution](docs/maze.svg)

**Maze Runner.** Carved by a random depth-first walk, then solved by breadth-first search. The colour shows distance from the start.

<img src="docs/qr.svg" width="260" alt="A QR code that links to github.com/dark-cipher-26jan">

**QR Maker.** A QR encoder from scratch: data packing, Reed-Solomon error correction, masking and penalty scoring. Scan it.

![A demo login code beside a QR code](docs/authenticator.svg)

**Authenticator.** Two-factor login codes as defined by RFC 6238. Run it, scan the code with an authenticator app, and the digits match. It uses the public test key from the RFC, so never protect a real account with it.

## Run it

You need PHP 8.3 or newer with the mbstring extension.

```sh
git clone https://github.com/dark-cipher-26jan/php-mini-apps.git
cd php-mini-apps
php -S localhost:8000 -t public public/index.php
```

Open <http://localhost:8000> to change the settings of each app. The command line works too:

```sh
php bin/mini blink --iris=green > eyes.svg
php bin/mini life --name=NEPAL > nepal.svg
php bin/mini help
```

## How it is put together

| Folder | What it holds |
| --- | --- |
| `src/Core` | The algorithms. They know nothing about drawing or the web, apart from the small SVG number formatter in `Curve`. |
| `src/Apps` | One class per app. Each turns checked settings into a picture. |
| `src` | Settings, validation, the SVG writer and request handling. |
| `public`, `bin` | Thin entry points for the web and the command line. |

Some decisions behind it:

- **Settings are declared once.** Each app lists its options, and the web form, the command line and the validation all come from that list.
- **Apps never see raw input.** They receive an `Input` object that only exists if every value passed validation. Bad requests get a 422 with a reason.
- **Escaping is the default.** The SVG writer escapes every attribute and text. Only `css()` does not, and it is only given fixed strings and numbers.
- **Pictures are repeatable.** Randomness comes from a seed and the clock can be replaced, so the tests compare the pictures above byte for byte.

## Tests

```sh
composer install
composer check
```

This runs PHPStan at its strictest level, then PHPUnit. The tests use the published vectors for RFC 6238 and RFC 4648, a worked Reed-Solomon example, and hostile input.

## Add your own app

Write a class that implements `MiniApp`, add it to `Studio::default()`, and run `composer build` to draw its gallery picture.

## License

[MIT](LICENSE). Made in Nepal by [Anuz Yadav](https://github.com/dark-cipher-26jan).
