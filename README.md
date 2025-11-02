# test-dagster
docker compose exec dagster dagster job execute -f /opt/dagster/app/repo.py -j demo_job


docker compose exec dagster dagster job execute -f /opt/dagster/app/repo-by-steps.py -j demo_job


docker compose exec dagster bash
dagster job execute -f repo.py -j demo_job

curl -X POST http://localhost:3000/graphql \
  -H 'Content-Type: application/json' \
  -d '{"query": "{ runs { id status } }"}'# test-dagster
