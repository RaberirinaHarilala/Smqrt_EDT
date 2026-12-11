<div class="schedule-wrapper panel">
@if($courses->isEmpty())
    <div class="empty-state schedule-empty"><span class="empty-calendar">▦</span><h3>{{ $classes->isEmpty() ? 'Votre prochain emploi du temps commence ici.' : 'Aucun cours pour cette sélection.' }}</h3><p>Renseignez vos formateurs, classes, salles, créneaux et besoins pédagogiques,<br>puis lancez votre première génération.</p><div class="empty-actions"><a class="button secondary" href="/admin/besoins">Configurer les besoins →</a><a class="text-link" href="/admin/creneaux">Gérer les créneaux</a></div></div>
@else
<div class="table-scroll"><table class="schedule"><thead><tr><th class="hour-heading">HEURES</th>@foreach($days as $day)<th>{{ $day }}<small>{{ \Carbon\CarbonImmutable::parse($week)->addDays($loop->index)->format('d/m') }}</small></th>@endforeach</tr></thead><tbody>
@foreach($timeRows as $slot)
<tr><th class="time-cell">{{ substr($slot->heure_debut,0,5) }}<small>{{ substr($slot->heure_fin,0,5) }}</small></th>@foreach($days as $day)<td>@foreach($courses->filter(fn($course)=>$course->creneau->jour===$day && $course->creneau->heure_debut===$slot->heure_debut && $course->creneau->heure_fin===$slot->heure_fin) as $course)<article class="course-card" style="--course-color:{{ preg_match('/^#[0-9a-fA-F]{6}$/',$course->matiere->couleur) ? $course->matiere->couleur : '#6366f1' }}"><div class="course-class">{{ $course->classe->nom }} <span>•</span></div><strong>{{ $course->matiere->nom }}</strong><span>{{ $course->formateur->nom }} {{ $course->formateur->prenom }}</span><small>▣ {{ $course->salle->nom }}</small></article>@endforeach</td>@endforeach</tr>
@endforeach
</tbody></table></div>
<div class="schedule-legend"><span><i></i> Couleurs par matière</span><span>{{ $courses->count() }} cours affiché(s) <span>·</span> Lundi — Samedi</span></div>
@endif
</div>
