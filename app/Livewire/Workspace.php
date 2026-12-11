<?php
namespace App\Livewire;

use App\Jobs\{RunAiTask,CleanImport};
use App\Models\{AiTask,Import,Formateur,Classe,Cours,Creneau,Salle};
use App\Services\{DashboardService,ScheduleService,ImportService,AssistantActionService};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{Gate,RateLimiter};
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Workspace extends Component
{
    use WithFileUploads;
    #[Locked] public string $page='dashboard';
    public string $week='';
    public string $message='';
    public string $classId='';
    public string $trainerId='';
    public $file;
    #[Locked] public ?int $modalTaskId=null;
    public bool $showNotifications=false;

    public function mount(string $page='dashboard'): void
    {
        Gate::authorize('manage-edt');
        abort_unless(in_array($page,['dashboard','edt','assistant','imports','conflits']),404);
        $this->page=$page;
        $this->week=CarbonImmutable::now()->startOfWeek()->toDateString();
    }
    public function updatedWeek(): void
    {
        $this->validate(['week'=>'required|date_format:Y-m-d']);
        $this->week=CarbonImmutable::parse($this->week)->startOfWeek()->toDateString();
    }
    private function guard(): void
    {
        Gate::authorize('manage-edt');
        $this->validate(['week'=>'required|date_format:Y-m-d']);
        if (!CarbonImmutable::parse($this->week)->isMonday()) throw ValidationException::withMessages(['week'=>'La semaine doit commencer un lundi.']);
    }
    public function startTask(string $case, ?int $index=null): void
    {
        $this->guard();
        abort_unless(in_array($case,['generation','assistant','optimiseur','generateur','conflit','chatbot']),422);
        $this->validate(['message'=>in_array($case,['assistant','chatbot']) ? 'required|string|max:3000' : 'nullable|string|max:3000']);
        if ($case==='chatbot') $this->validate(['trainerId'=>'required|integer|exists:formateurs,id']);
        if ($case==='conflit') abort_unless($index!==null && $index>=0 && $index<count(app(ScheduleService::class)->conflicts($this->week)),422);
        $key='ai:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key,15) || AiTask::where('user_id',auth()->id())->whereIn('statut',['en_attente','en_cours'])->count()>=3) {
            $this->addError('task','Trop de demandes. Attendez la fin des traitements en cours.'); return;
        }
        RateLimiter::hit($key,60);
        $task=AiTask::create(['user_id'=>auth()->id(),'cas'=>$case,'entree'=>[
            'semaine'=>$this->week,'message'=>$this->message,'index'=>$index,'formateur_id'=>(int)$this->trainerId,
        ]]);
        RunAiTask::dispatch($task->id);
        if (in_array($case,['conflit','optimiseur'])) $this->modalTaskId=$task->id;
        $this->message='';
        session()->flash('status','Traitement ajouté à la file. Les résultats apparaîtront automatiquement.');
    }
    public function detectConflicts(): void
    {
        $this->guard();
        session()->flash('status',count(app(ScheduleService::class)->conflicts($this->week)).' cours en conflit détecté(s).');
    }
    public function applyTask(int $id): void
    {
        $this->guard();
        app(AssistantActionService::class)->apply($id,auth()->id());
        session()->flash('status','Proposition validée et appliquée sans conflit.');
    }
    public function upload(): void
    {
        $this->guard();
        $this->validate(['file'=>'required|file|mimes:xlsx,xls,csv|max:2048']);
        if (Import::where('user_id',auth()->id())->whereIn('statut',['en_attente','en_cours'])->count()>=2) {
            $this->addError('file','Deux imports sont déjà en cours.'); return;
        }
        $path=$this->file->store('imports','local');
        $import=Import::create(['user_id'=>auth()->id(),'nom_fichier'=>basename($this->file->getClientOriginalName()),'chemin'=>$path]);
        CleanImport::dispatch($import->id); $this->reset('file');
        session()->flash('status','Fichier reçu. Nettoyage IA en cours, puis confirmation manuelle.');
    }
    public function confirmImport(int $id): void
    {
        $this->guard(); app(ImportService::class)->confirm($id,auth()->id());
        session()->flash('status','Formateurs importés.');
    }
    public function readNotifications(): void
    {
        $this->guard(); auth()->user()->unreadNotifications->markAsRead(); $this->showNotifications=!$this->showNotifications;
    }
    public function closeModal(): void { $this->modalTaskId=null; }
    public function render()
    {
        $this->guard();
        $courses=Cours::with(['formateur','classe','matiere','salle','creneau'])->whereDate('semaine',$this->week)
            ->when($this->classId,fn($query)=>$query->where('classe_id',$this->classId))
            ->when($this->trainerId,fn($query)=>$query->where('formateur_id',$this->trainerId))->get();
        $tasks=AiTask::where('user_id',auth()->id())->where('entree->semaine',$this->week)->latest()->limit(20)->get();
        return view('livewire.workspace',[
            'stats'=>app(DashboardService::class)->stats($this->week),
            'courses'=>$courses,'days'=>config('smart-edt.days'),
            'timeRows'=>Creneau::orderBy('heure_debut')->get()->unique(fn($slot)=>$slot->heure_debut.'-'.$slot->heure_fin),
            'classes'=>Classe::orderBy('nom')->get(),'trainers'=>Formateur::where('actif',true)->orderBy('nom')->get(),
            'conflicts'=>$this->page==='conflits' ? app(ScheduleService::class)->conflicts($this->week) : [],
            'tasks'=>$tasks,'imports'=>$this->page==='imports' ? Import::where('user_id',auth()->id())->latest()->limit(15)->get() : collect(),
            'modalTask'=>$this->modalTaskId ? AiTask::where('user_id',auth()->id())->find($this->modalTaskId) : null,
            'notifications'=>auth()->user()->notifications()->latest()->limit(10)->get(),
        ])->layout('components.layout',['page'=>$this->page]);
    }
}
