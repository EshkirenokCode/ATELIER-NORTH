from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile


def main():
    root = Path(__file__).resolve().parent
    install = root / "install"
    install.mkdir(exist_ok=True)
    for folder, name in (("theme", "atelier-north"), ("plugin", "atelier-north-core")):
        base = root / folder
        with ZipFile(install / f"{name}.zip", "w", ZIP_DEFLATED) as archive:
            for file in sorted((base / name).rglob("*")):
                if file.is_file() and not file.name.startswith("."):
                    archive.write(file, file.relative_to(base))


if __name__ == "__main__":
    main()
