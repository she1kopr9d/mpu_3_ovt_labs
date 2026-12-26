"""Initialize missing private environment secrets for deployed projects."""
import os
import re
import secrets
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
ENV_ROOT = Path(os.environ.get("LABS_ENV_DIR", Path.home() / "ovt" / "env"))
ASSIGNMENT = re.compile(r"^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$")
SECRET_SUFFIXES = ("_PASSWORD", "_SECRET", "_TOKEN")


def is_empty(value: str) -> bool:
    return not value.strip().strip(chr(34) + chr(39)).strip()


def read_assignments(path: Path) -> dict[str, str]:
    values = {}
    if path.exists():
        for line in path.read_text().splitlines():
            match = ASSIGNMENT.match(line.strip())
            if match:
                values[match.group(1)] = match.group(2).strip()
    return values


def update_assignment(path: Path, key: str, value: str) -> None:
    lines = path.read_text().splitlines()
    for index, line in enumerate(lines):
        match = ASSIGNMENT.match(line.strip())
        if match and match.group(1) == key:
            lines[index] = f"{key}={value}"
            break
    else:
        lines.append(f"{key}={value}")
    path.write_text("\n".join(lines) + "\n")
    path.chmod(0o600)


def sql_string(value: str) -> str:
    return "'" + value.replace("\\", "\\\\").replace("'", "\\'") + "'"


rotate_db_secrets = "--rotate-db-secrets" in sys.argv
if rotate_db_secrets:
    sys.argv.remove("--rotate-db-secrets")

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

if rotate_db_secrets:
    env_file = ENV_ROOT / "project5" / ".env"
    values = read_assignments(env_file)
    old_db = values.get("LAB_5_DB_PASSWORD", "")
    old_root = values.get("LAB_5_ROOT_PASSWORD", "")
    container = "ovt-labs_lab5-db_1"
    exists = subprocess.run(
        ["podman", "container", "exists", container],
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
        check=False,
    ).returncode == 0
    if exists:
        running = subprocess.run(
            ["podman", "inspect", "--format", "{{.State.Running}}", container],
            capture_output=True,
            text=True,
            check=False,
        )
        if running.returncode or running.stdout.strip() != "true" or not old_root:
            raise SystemExit("Cannot safely rotate lab5 credentials: MySQL is not running")
        new_db = secrets.token_urlsafe(32)
        new_root = secrets.token_urlsafe(32)
        sql = (
            f"ALTER USER 'root'@'localhost' IDENTIFIED BY {sql_string(new_root)};\n"
            f"ALTER USER 'lab5'@'%' IDENTIFIED BY {sql_string(new_db)};\n"
        )
        result = subprocess.run(
            ["podman", "exec", "-i", "-e", f"MYSQL_PWD={old_root}", container, "mysql", "-uroot"],
            input=sql,
            capture_output=True,
            text=True,
            check=False,
        )
        if result.returncode:
            raise SystemExit("Could not rotate lab5 MySQL credentials; database output suppressed")
        update_assignment(env_file, "LAB_5_DB_PASSWORD", new_db)
        update_assignment(env_file, "LAB_5_ROOT_PASSWORD", new_root)
