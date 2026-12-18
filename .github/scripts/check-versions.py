#!/usr/bin/env python3
"""Verify that version metadata is identical across plugin header, constants and readme."""

import re
import sys
from pathlib import Path


def header_field(text: str, name: str) -> str:
    match = re.search(r"^\s*\*?\s*" + re.escape(name) + r":\s*(.+?)\s*$", text, re.MULTILINE)
    return match.group(1) if match else ""


def constant(text: str, name: str) -> str:
    match = re.search(r"define\(\s*'" + re.escape(name) + r"'\s*,\s*'([^']+)'\s*\)", text)
    return match.group(1) if match else ""


def readme_field(text: str, name: str) -> str:
    match = re.search(r"^" + re.escape(name) + r":\s*(.+?)\s*$", text, re.MULTILINE)
    return match.group(1) if match else ""


def main() -> int:
    main_php = Path("wp-servicemessage.php").read_text(encoding="utf-8")
    readme = Path("readme.txt").read_text(encoding="utf-8")

    checks = {
        "Version": (
            header_field(main_php, "Version"),
            constant(main_php, "WPSM_VERSION"),
            readme_field(readme, "Stable tag"),
        ),
        "Requires at least": (
            header_field(main_php, "Requires at least"),
            constant(main_php, "WPSM_REQUIRES_WP"),
            readme_field(readme, "Requires at least"),
        ),
        "Requires PHP": (
            header_field(main_php, "Requires PHP"),
            constant(main_php, "WPSM_REQUIRES_PHP"),
            readme_field(readme, "Requires PHP"),
        ),
        "Tested up to": (
            constant(main_php, "WPSM_TESTED_WP"),
            readme_field(readme, "Tested up to"),
        ),
    }

    failed = False
    for label, values in checks.items():
        if any(not value for value in values) or len(set(values)) > 1:
            print(f"::error::{label} mismatch: {values}")
            failed = True
        else:
            print(f"{label}: {values[0]}")

    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
