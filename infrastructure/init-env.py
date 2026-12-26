"""Initialize missing private environment secrets for deployed projects."""
import os
import re
import secrets
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
ENV_ROOT = Path(os.environ.get("LABS_ENV_DIR", Path.home() / "ovt" / "env"))
ASSIGNMENT = re.compile(r"^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$")
SECRET_SUFFIXES = ("_PASSWORD", "_SECRET", "_TOKEN")


def is_empty(value: str) -> bool:
    return not value.strip().strip(chr(34) + chr(39)).strip()


for example in sorted((ROOT / "projects").glob("project*/.env.example")):
    keys = []
    for line in example.read_text().splitlines():
        match = ASSIGNMENT.match(line.strip())
        if match and match.group(1).endswith(SECRET_SUFFIXES):
            keys.append(match.group(1))
    if not keys:
        continue

    env_file = ENV_ROOT / example.parent.name / ".env"
    env_file.parent.mkdir(parents=True, exist_ok=True, mode=0o700)
    env_file.parent.chmod(0o700)
    lines = env_file.read_text().splitlines() if env_file.exists() else []
    indexes = {}
    for index, line in enumerate(lines):
        match = ASSIGNMENT.match(line.strip())
        if match:
            indexes[match.group(1)] = index

    for key in keys:
        index = indexes.get(key)
        value = lines[index].split("=", 1)[1] if index is not None else ""
        if not is_empty(value):
            continue
        entry = f"{key}={secrets.token_urlsafe(32)}"
        if index is None:
            indexes[key] = len(lines)
            lines.append(entry)
        else:
            lines[index] = entry

    env_file.write_text("\n".join(lines) + "\n")
    env_file.chmod(0o600)
