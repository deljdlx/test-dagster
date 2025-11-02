<?php
// init-silver-db.php (version avec diagnostics)
$baseDir = realpath(__DIR__ . '/..');           // /opt/dagster/app
$dataDir = $baseDir . '/data';                  // /opt/dagster/app/data
$dbFile  = $dataDir . '/pokemon_silver.db';

try {
    // --- Diagnostics droits ---
    echo "Base dir: $baseDir\n";
    echo "Data dir: $dataDir\n";

    if (!is_dir($dataDir)) {
        echo "↪️  Création du dossier data...\n";
        if (!mkdir($dataDir, 0777, true) && !is_dir($dataDir)) {
            throw new RuntimeException("Impossible de créer $dataDir");
        }
    }

    // Important : SQLite a besoin d'écrire *dans le dossier* pour journal/temp
    if (!is_writable($dataDir)) {
        // Essayons d'assouplir
        @chmod($dataDir, 0777);
    }
    if (!is_writable($dataDir)) {
        throw new RuntimeException("Le dossier $dataDir n'est pas writable. Fix permissions.");
    }

    // Si un ancien DB existe, on le supprime (optionnel)
    if (file_exists($dbFile)) {
        echo "↪️  Suppression ancienne base...\n";
        if (!unlink($dbFile)) {
            throw new RuntimeException("Impossible de supprimer $dbFile");
        }
    }

    // Test d'écriture simple (aide à diagnostiquer avant PDO)
    $probe = $dataDir . '/._write_test';
    if (false === @file_put_contents($probe, "ok")) {
        throw new RuntimeException("Impossible d'écrire un fichier test dans $dataDir");
    }
    @unlink($probe);

    // --- Connexion SQLite ---
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Optionnel : modes conseillés
    $pdo->exec("PRAGMA journal_mode=WAL;");
    $pdo->exec("PRAGMA synchronous=NORMAL;");

    // --- Schéma ---
    $pdo->exec("
        CREATE TABLE pokemons (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL,
            pokemon_number INTEGER UNIQUE NOT NULL,
            height INTEGER,
            weight INTEGER,
            base_experience INTEGER,
            fetched_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
    ");
    $pdo->exec("
        CREATE TABLE types (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT UNIQUE NOT NULL
        );
    ");
    $pdo->exec("
        CREATE TABLE pokemon_type (
            pokemon_id INTEGER NOT NULL,
            type_id INTEGER NOT NULL,
            slot INTEGER NOT NULL DEFAULT 1,
            PRIMARY KEY (pokemon_id, type_id),
            FOREIGN KEY (pokemon_id) REFERENCES pokemons(id),
            FOREIGN KEY (type_id) REFERENCES types(id)
        );
    ");
    $pdo->exec("CREATE INDEX idx_pokemon_type_pokemon ON pokemon_type(pokemon_id);");
    $pdo->exec("CREATE INDEX idx_pokemon_type_type ON pokemon_type(type_id);");

    echo "✅ Base de données créée : $dbFile\n";
    echo "Tables : pokemons, types, pokemon_type\n";
    exit(0);
} catch (Throwable $e) {
    // Affiche l’erreur + code de retour ≠ 0 (Dagster marquera le step en échec)
    file_put_contents('php://stderr', "❌ " . $e->getMessage() . "\n");
    exit(1);
}
