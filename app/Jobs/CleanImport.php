<?php
namespace App\Jobs;

use App\Models\Import;
use App\Services\AIService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class CleanImport implements ShouldQueue
{
    use Queueable;
    public int $tries=1;
    public int $timeout=180;
    public function __construct(public int $importId) {}
    public function handle(AIService $ai): void
    {
        $import=Import::findOrFail($this->importId);
        if ($import->statut!=='en_attente') return;
        $import->update(['statut'=>'en_cours']);
        try {
            $sheets=Excel::toArray(new \App\Services\TrainerSheet, $import->chemin, 'local');
            $rows=$sheets[0] ?? [];
            if (!$rows || count($rows)>200) throw new \RuntimeException('Le fichier doit contenir entre 1 et 200 lignes.');
            $result=$ai->nettoyerImport($rows,$import->user_id);
            if (($result['possible'] ?? true)===false) throw new \RuntimeException($result['raison']);
            $import->update(['statut'=>'a_confirmer','nb_lignes'=>count($rows),'nb_erreurs'=>count($result['erreurs_detectees']),'resultat'=>$result]);
        } catch (Throwable $exception) {
            report($exception);
            $import->update(['statut'=>'erreur','erreur'=>'Nettoyage impossible : contrôlez le format (1–200 lignes) et la configuration OpenAI.']);
        }
    }
    public function failed(?Throwable $exception): void
    {
        Import::whereKey($this->importId)->update(['statut'=>'erreur','erreur'=>'Traitement interrompu ou délai dépassé.']);
    }
}
