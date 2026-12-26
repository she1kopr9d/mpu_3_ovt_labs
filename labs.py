"""Generate one Compose model for the selected labs and their gateway."""
import argparse
import json
import os
from pathlib import Path
import shutil
import subprocess
import time
from urllib.error import URLError
from urllib.request import urlopen

ROOT = Path(__file__).resolve().parent
os.chdir(ROOT)
TYPES = ("static", "php", "php-mysql")
parser = argparse.ArgumentParser()
parser.add_argument("action", choices=("new", "up", "down", "config"))
parser.add_argument("number", nargs="?", type=int)
parser.add_argument("kind", nargs="?", choices=TYPES)
args = parser.parse_args()
number = args.number
if number is not None and number < 1:
    parser.error("Номер должен быть положительным")
if args.action == "new":
    if not number or not args.kind:
        parser.error("new НОМЕР ТИП")
    folder = Path(f"projects/project{number}")
    if folder.exists():
        parser.error(f"{folder} уже существует")
    template = Path("templates") / args.kind
    public = folder / "public"
    public.mkdir(parents=True)
    entry = "index.html" if args.kind == "static" else "index.php"
    shutil.copy(template / entry, public)
    if args.kind == "php-mysql":
        (folder / "database").mkdir()
        (folder / "database/.gitkeep").touch()
        example = (template / ".env.example").read_text()
        (folder / ".env.example").write_text(example.replace("_N_", f"_{number}_"))
    (folder / "type").write_text(args.kind + "\n")
    raise SystemExit
if args.kind:
    parser.error("Тип нужен только при создании проекта")

numbers = [number] if number else sorted(
    int(p.parent.name[7:]) for p in Path("projects").glob("project[0-9]*/type")
)
name = f"ovt-lab{number}" if number else "ovt-labs"
runtime = (ROOT / ".runtime" / name).resolve()
runtime.mkdir(parents=True, exist_ok=True)
compose_file = (ROOT / ".runtime" / f"{name}.compose.json").resolve()
port = int(os.getenv("LABS_PORT", 8000 + number if number else 8080))
services = {"gateway": {"image": "docker.io/library/nginx:1.28-alpine", "networks": ["edge"],
            "ports": [f"127.0.0.1:{port}:80"],
            "volumes": [f"{runtime}:/etc/nginx/conf.d:ro"]}}
model = {"services": services, "networks": {"edge": {}}, "volumes": {}}
links, routes = [], []
compose_engine = os.getenv("LABS_COMPOSE_ENGINE")
if compose_engine == "podman":
    command = ["podman-compose", "-p", name, "-f", str(compose_file)]
elif compose_engine == "docker":
    command = ["docker", "compose", "-p", name, "-f", str(compose_file)]
elif shutil.which("docker"):
    command = ["docker", "compose", "-p", name, "-f", str(compose_file)]
elif shutil.which("podman-compose"):
    command = ["podman-compose", "-p", name, "-f", str(compose_file)]
else:
    parser.error("Нужен Docker Compose или podman-compose")
env_dir = Path(os.getenv("LABS_ENV_DIR", "projects"))
for n in numbers:
    project = Path(f"projects/project{n}")
    if not (project / "type").is_file():
        parser.error(f"Нет проекта {n}")
    kind = (project / "type").read_text().strip()
    if kind not in TYPES:
        parser.error(f"{project}: неизвестный тип {kind}")
    lab = f"lab{n}"
    links.append(f'<p><a href="/{n}/">ЛР {n}</a></p>')
    routes.append(f"""
    location = /{n} {{ return 301 /{n}/$is_args$args; }}
    location /{n}/ {{
        set $backend {lab};
        rewrite ^/{n}/(.*)$ /$1 break;
        proxy_set_header Host $http_host;
        proxy_set_header X-Forwarded-Prefix /{n};
        proxy_pass http://$backend;
    }}""")
    config = "static" if kind == "static" else "php"
    files = f"{(ROOT / project / 'public').resolve()}:/srv/public:ro"
    web = services[lab] = {"image": "docker.io/library/nginx:1.28-alpine", "networks": ["edge"],
        "volumes": [files, f"{(ROOT / 'infrastructure' / (config + '.conf')).resolve()}:/etc/nginx/conf.d/default.conf:ro"]}
    if kind == "static":
        continue
    model["networks"][lab] = {}
    web["networks"].append(lab)
    web["depends_on"] = [lab + "-php"]
    php = services[lab + "-php"] = {"build": str((ROOT / "infrastructure/php").resolve()),
        "volumes": [files], "networks": {lab: {"aliases": ["php"]}}}
    if kind == "php":
        continue
    env = env_dir / project.name / ".env"
    if env.is_file():
        command.extend(["--env-file", str(env)])
    def secret(key):
        if args.action == "down":
            return "unused"
        return "${LAB_" + str(n) + "_" + key + ":?Required for " + lab + "}"
    password = secret("DB_PASSWORD")
    php["environment"] = dict(DB_HOST=lab + "-db", DB_USER=lab, DB_NAME=lab, DB_PASSWORD=password)
    php["depends_on"] = {lab + "-db": {"condition": "service_healthy"}}
    model["volumes"].update({lab + "-data": {}, lab + "-images": {}})
    images = f"{lab}-images:/srv/public/images/terms"
    web["volumes"].append(images + ":ro")
    php["volumes"].append(images)
    seed_images = ROOT / project / "public/images/terms"
    if seed_images.is_dir():
        php["volumes"].append(f"{seed_images.resolve()}:/seed/terms:ro")
    php["command"] = [
        "sh", "-ec",
        "mkdir -p /srv/public/images/terms; "
        "if [ -d /seed/terms ]; then "
        "for seed in /seed/terms/*; do "
        "[ -f \"$$seed\" ] || continue; "
        "target=\"/srv/public/images/terms/$${seed##*/}\"; "
        "[ -e \"$$target\" ] || cp \"$$seed\" \"$$target\"; "
        "done; fi; "
        "chown www-data:www-data /srv/public/images/terms && exec php-fpm",
    ]
    services[lab + "-db"] = {"image": "docker.io/library/mysql:8.0", "networks": [lab],
        "environment": dict(MYSQL_DATABASE=lab, MYSQL_USER=lab, MYSQL_PASSWORD=password,
                            MYSQL_ROOT_PASSWORD=secret("ROOT_PASSWORD")),
        "volumes": [f"{lab}-data:/var/lib/mysql", f"{(ROOT / project / 'database').resolve()}:/docker-entrypoint-initdb.d:ro"],
        "healthcheck": {"test": ["CMD-SHELL", 'MYSQL_PWD="$$MYSQL_PASSWORD" mysql -h127.0.0.1 -u"$$MYSQL_USER" "$$MYSQL_DATABASE" -e "SELECT 1"'],
                        "interval": "5s", "timeout": "4s", "retries": 30}}

for service in services.values():
    service["restart"] = "unless-stopped"
gateway = Path("infrastructure/gateway.conf").read_text()
if args.action == "up":
    resolver_address = "10.89.0.1" if (compose_engine == "podman" or (compose_engine is None and not shutil.which("docker"))) else "127.0.0.11"
    (runtime / "default.conf").write_text(
        gateway.replace("RESOLVER_ADDRESS", resolver_address)
        .replace("LINKS", "".join(links))
        .replace("# ROUTES", "".join(routes))
    )
actions = {"config": ["config", "--quiet"], "up": ["up", "-d", "--build", "--force-recreate", "--remove-orphans"],
           "down": ["down", "--remove-orphans"]}
if compose_engine == "podman" or (compose_engine is None and not shutil.which("docker")):
    actions["config"] = ["config"]
compose_file.write_text(json.dumps(model, indent=2))
compose_file.chmod(0o600)
if args.action == "up":
    result = subprocess.run(command + actions[args.action], text=True,
                            stdout=subprocess.PIPE, stderr=subprocess.STDOUT, check=False)
    if result.returncode:
        raise SystemExit("Compose up failed; output suppressed to protect environment secrets")
else:
    subprocess.run(command + actions[args.action], text=True, check=True)
if args.action == "up":
    paths = [f"/{number}/"] if number else [f"/{n}/" for n in numbers]
    deadline = time.monotonic() + 30
    last_error = "no response"
    while time.monotonic() < deadline:
        try:
            for path in paths or ["/"]:
                with urlopen(f"http://127.0.0.1:{port}{path}", timeout=3) as response:
                    if response.status != 200:
                        raise RuntimeError(f"{path}: HTTP {response.status}")
            break
        except (URLError, RuntimeError) as error:
            last_error = str(error)
            time.sleep(1)
    else:
        raise SystemExit(f"HTTP smoke check failed: {last_error}")
    print(f"http://localhost:{port}/" + (f"{number}/" if number else ""))
