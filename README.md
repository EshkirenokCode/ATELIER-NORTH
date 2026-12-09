# Atelier North

Atelier North is a WordPress portfolio for a fictional architecture studio. Scroll to assemble a scale model of Courtyard House, compare project photos with floor plans, and manage the portfolio in Gutenberg.

[Open the live demo](https://atelier-north.212-109-194-115.sslip.io/)

![Atelier North home page with the completed Courtyard House model](docs/home.webp)

## What’s inside

- A block theme with templates for the project archive, individual projects, pages and journal posts.
- A companion plugin that registers Projects, project types, editable project details, and the blocks used on the site.
- A scroll-controlled model assembly on the home page. Scroll back to disassemble the model. The reduced-motion setting shows the completed model.
- Project views for the photo, the plan, both side by side, and a draggable reveal. The contact form is a demo that validates a brief and discards it.

## Install on WordPress

The site was tested on WordPress 7.1 with PHP 8.3. Build the two installer ZIPs with Python 3:

```sh
python3 package.py
```

1. In **Appearance → Themes**, upload `install/atelier-north.zip` and activate it.
2. In **Plugins**, upload `install/atelier-north-core.zip` and activate it.
3. Open **Settings → Atelier North** and select **Install demonstration content** to add the sample projects, pages, images and posts.
4. Edit the templates and navigation in **Appearance → Editor**. Add projects under **Projects**, set a featured image, and upload a floor plan in the project settings.

For a local Docker installation with Docker Compose, run:

```sh
bash deploy/deploy.sh http://localhost:18913 owner@example.org
```

Use your own email address. The script creates the database credentials and initial WordPress password locally in `private/`. It installs the theme, plugin and demo content.

## Credits and licenses

Ilya Gulevskii built the portfolio and drew the concept floor plans. The project images and model assembly sequence were generated for this fictional portfolio. The theme and plugin code use GPL-2.0-or-later, with license files in their respective directories. Newsreader and Manrope use the SIL Open Font License included with each font.
