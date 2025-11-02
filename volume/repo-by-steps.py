from dagster import op, job, resource, Definitions, Out, In, Nothing
import subprocess
from typing import List


@resource
def php_runner(_):
    def run(args: list[str]) -> str:
        r = subprocess.run(["php"] + args, capture_output=True, text=True, check=True)
        return r.stdout
    return run


@op(required_resource_keys={"php_runner"}, out=Out(List[str]))
def fetchList(context) -> List[str]:
    out = context.resources.php_runner(["/opt/dagster/app/scripts/fetch-list.php"])
    context.log.info(f"Fetched list:\n{out}")
    return [l for l in out.splitlines() if l.strip()]


@op(required_resource_keys={"php_runner"}, out=Out(List[str]))
def fetchDetails(context, pokemonList: List[str]) -> List[str]:
    context.log.info(f"Processing {len(pokemonList)} Pokémon...")
    results = []
    for url in pokemonList:
        context.log.debug(f"Fetching {url}")
        out = context.resources.php_runner(["/opt/dagster/app/scripts/fetch-details.php", url])
        results.append(out)
    context.log.info("All Pokémon processed.")

    return results


@op(required_resource_keys={"php_runner"}, ins={"after": In(Nothing)}, out=Out(Nothing))
def createDatabase(context):
    context.log.info("Creating database...")
    out = context.resources.php_runner(["/opt/dagster/app/scripts/create-database.php"])
    context.log.info(f"Database creation output:\n{out}")


@op(required_resource_keys={"php_runner"}, ins={"detailsFiles": In(List[str]), "after": In(Nothing)}, out=Out(List[str]))
def populateDatabase(context, detailsFiles: List[str]):
    context.log.info(f"Populating database with {len(detailsFiles)} entries...")

    results = []
    for file in detailsFiles:
        context.log.debug(f"Importing {file}")
        out = context.resources.php_runner(["/opt/dagster/app/scripts/populate-database.php", file])
        results.append(out)


    context.log.info("All Pokémon imported.")

    return results





    # On imagine un script PHP qui lit les JSON et fait les INSERT
    # out = context.resources.php_runner([
    #     "/opt/dagster/app/scripts/populate-database.php",
    #     str(len(detailsFiles))
    # ])
    # context.log.info(f"Database population output:\n{out}")


@job
def demo_job():
    pokemonList = fetchList()
    detailsFiles = fetchDetails(pokemonList)
    db_ready = createDatabase(detailsFiles)  # dépendance explicite (Nothing = juste pour l'ordre)

    databasePopulated = populateDatabase(detailsFiles=detailsFiles, after=db_ready)



defs = Definitions(
    resources={"php_runner": php_runner},
    jobs=[demo_job],
)
