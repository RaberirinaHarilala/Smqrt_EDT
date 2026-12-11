<?php
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('smart-edt:admin', function () {
    $name=$this->ask('Nom de l’administrateur');
    $email=$this->ask('Adresse e-mail');
    $password=$this->secret('Mot de passe (12 caractères minimum)');
    $validator=Validator::make(compact('name','email','password'),[
        'name'=>'required|string|max:255','email'=>'required|email|unique:users,email',
        'password'=>['required',Password::min(12)->letters()->numbers()],
    ]);
    if ($validator->fails()) { foreach ($validator->errors()->all() as $error) $this->error($error); return 1; }
    $user=new User(compact('name','email','password')); $user->is_admin=true; $user->save();
    $this->info('Administrateur créé. Connexion : /admin/login'); return 0;
})->purpose('Créer un administrateur Smart EDT sans identifiants par défaut');
