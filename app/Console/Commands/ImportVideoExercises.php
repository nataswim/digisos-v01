<?php

namespace App\Console\Commands;

use App\Services\VideoExerciseImporter;
use Illuminate\Console\Command;

/**
 * Importe la bibliothèque vidéo depuis storage/app/public/videos-exercices.
 * Traduction : storage/app/private/exercices-videos-fr.json (ou le chemin --traduction).
 */
class ImportVideoExercises extends Command
{
    protected $signature = 'cnbb:import-videos
        {--dossier=* : n\'importer que ces dossiers (ex. --dossier=bodyweight)}
        {--traduction= : fichier JSON de traduction (par défaut storage/app/private/exercices-videos-fr.json)}
        {--racine=videos-exercices : dossier dans storage/app/public}';

    protected $description = 'Importe (ou met à jour) la bibliothèque vidéos d\'exercices et sa traduction française';

    public function handle(VideoExerciseImporter $importer): int
    {
        $file = $this->option('traduction') ?: storage_path('app/private/exercices-videos-fr.json');
        if (! is_file($file)) {
            $alt = storage_path('app/public/' . $this->option('racine') . '/exercices-videos-fr.json');
            $file = is_file($alt) ? $alt : $file;
        }
        if ($importer->loadDictionary($file)) {
            $this->info("Traduction : {$file}");
        } else {
            $this->warn("Traduction introuvable ({$file}) : les textes restent en anglais. Relancez la commande après avoir déposé le fichier.");
        }

        $r = $importer->run($this->option('racine'), (array) $this->option('dossier'));
        foreach ($r['folders'] as $folder => $n) {
            $this->line("  {$folder} : {$n}");
        }
        $this->info("{$r['created']} vidéo(s) ajoutée(s), {$r['updated']} mise(s) à jour, {$r['without_video']} fiche(s) sans fichier .mp4, {$r['untranslated']} texte(s) non traduit(s).");

        return self::SUCCESS;
    }
}
