from dagster import op, job, resource, Definitions, DynamicOut, DynamicOutput
import subprocess
from typing import List

import re  # ✅ important !


@resource
def php_runner(_):
    def run(args: list[str]) -> str:
        r = subprocess.run(["php"] + args, capture_output=True, text=True, check=True)
        return r.stdout
    return run

@op(required_resource_keys={"php_runner"}, out=DynamicOut(str))
def fetchList(context):
    """Émet dynamiquement 1 URL par Pokémon (fan-out)"""
    out = context.resources.php_runner(["/opt/dagster/app/scripts/fetch-list.php"])
    urls = [l.strip() for l in out.splitlines() if l.strip()]

    seen = set()
    for i, url in enumerate(urls):
        # 🔒 mapping_key = uniquement alphanumérique
        match = re.search(r'/pokemon/(\d+)/', url)
        key = match.group(1) if match else f"id{i}"
        key = re.sub(r'[^a-zA-Z0-9_-]', '_', key)
        if key in seen:  # éviter doublon
            key = f"{key}_{i}"
        seen.add(key)

        context.log.info(f"URL [{key}]: {url}")
        yield DynamicOutput(url, mapping_key=key)




@op(required_resource_keys={"php_runner"})
def fetchDetail(context, pokemon_url: str) -> str:
    """Step par Pokémon (parallélisable)"""
    out = context.resources.php_runner(
        ["/opt/dagster/app/scripts/fetch-details.php", pokemon_url]
    )
    context.log.info(f"Détails récupérés pour {pokemon_url}")
    return out.strip()  # JSON (string)

@op
def combine(context, details_json_list: List[str]) -> int:
    """Fan-in : agrège/écrit si tu veux, et retourne un compteur"""
    with open("/opt/dagster/app/output.txt", "w") as f:
        for js in details_json_list:
            f.write(js + "\n")
    n = len(details_json_list)
    context.log.info(f"✅ Écrit {n} lignes dans output.txt")
    return n

@job
def demo_job():
    details = fetchList().map(fetchDetail)  # fan-out parallèle
    combine(details.collect())              # fan-in
    # (tu peux retirer combine() si tu n'en as pas besoin)

defs = Definitions(resources={"php_runner": php_runner}, jobs=[demo_job])

