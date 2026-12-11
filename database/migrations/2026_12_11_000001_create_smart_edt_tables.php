<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_admin')->default(false));
        Schema::create('formateurs', function (Blueprint $table) {
            $table->id(); $table->string('nom'); $table->string('prenom');
            $table->string('matricule')->unique(); $table->string('telephone')->nullable();
            $table->string('email')->unique(); $table->string('specialite');
            $table->unsignedTinyInteger('max_heures_semaine')->default(40);
            $table->boolean('actif')->default(true); $table->timestamps();
        });
        Schema::create('salles', function (Blueprint $table) {
            $table->id(); $table->string('nom')->unique(); $table->unsignedSmallInteger('capacite');
            $table->enum('type', ['salle_info', 'atelier', 'amphi']); $table->timestamps();
        });
        Schema::create('classes', function (Blueprint $table) {
            $table->id(); $table->string('nom')->unique(); $table->string('niveau');
            $table->unsignedSmallInteger('effectif');
            $table->foreignId('salle_principale')->nullable()->constrained('salles')->nullOnDelete(); $table->timestamps();
        });
        Schema::create('matieres', function (Blueprint $table) {
            $table->id(); $table->string('nom')->unique(); $table->decimal('coefficient', 5, 2)->default(1);
            $table->string('couleur', 7)->default('#6366f1'); $table->timestamps();
        });
        Schema::create('creneaux', function (Blueprint $table) {
            $table->id(); $table->enum('jour', ['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi']);
            $table->time('heure_debut'); $table->time('heure_fin'); $table->timestamps();
            $table->unique(['jour','heure_debut','heure_fin']);
        });
        // Les besoins pédagogiques sont distincts des séances effectivement planifiées.
        Schema::create('besoins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formateur_id')->constrained('formateurs')->restrictOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->restrictOnDelete();
            $table->unsignedSmallInteger('seances')->default(1);
            $table->unsignedSmallInteger('duree_minutes')->default(120);
            $table->enum('type_salle', ['salle_info','atelier','amphi'])->nullable(); $table->timestamps();
        });
        Schema::create('cours', function (Blueprint $table) {
            $table->id();
            foreach (['formateur'=>'formateurs','classe'=>'classes','matiere'=>'matieres','salle'=>'salles','creneau'=>'creneaux'] as $name=>$target) {
                $table->foreignId($name.'_id')->constrained($target)->restrictOnDelete();
            }
            $table->date('semaine')->index(); $table->timestamps();
            foreach (['formateur_id','classe_id','salle_id'] as $field) {
                $table->unique(['semaine','creneau_id',$field]);
            }
        });
        Schema::create('contraintes', function (Blueprint $table) {
            $table->id(); $table->enum('type', ['preferer','eviter','interdire','obliger']);
            $table->foreignId('formateur_id')->nullable()->constrained('formateurs')->cascadeOnDelete();
            $table->foreignId('classe_id')->nullable()->constrained('classes')->cascadeOnDelete();
            $table->string('jour')->nullable();
            $table->foreignId('creneau')->nullable()->constrained('creneaux')->cascadeOnDelete();
            $table->text('description'); $table->unsignedTinyInteger('priorite')->default(5); $table->timestamps();
        });
        Schema::create('ai_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('cas', ['assistant','conflit','optimiseur','import','generateur','chatbot','notification']);
            $table->longText('prompt_envoye'); $table->json('reponse_ia')->nullable();
            $table->unsignedInteger('temps_reponse'); $table->string('statut')->default('succes');
            $table->text('erreur')->nullable(); $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('imports', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nom_fichier'); $table->string('chemin');
            $table->string('statut')->default('en_attente'); $table->unsignedInteger('nb_lignes')->default(0);
            $table->unsignedInteger('nb_erreurs')->default(0); $table->json('resultat')->nullable();
            $table->text('erreur')->nullable(); $table->timestamps();
        });
        Schema::create('ai_tasks', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('cas'); $table->string('statut')->default('en_attente');
            $table->json('entree'); $table->json('resultat')->nullable(); $table->text('erreur')->nullable(); $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary(); $table->string('type'); $table->morphs('notifiable');
            $table->text('data'); $table->timestamp('read_at')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications','ai_tasks','imports','ai_logs','contraintes','cours','besoins','creneaux','matieres','classes','salles','formateurs'] as $table) Schema::dropIfExists($table);
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
