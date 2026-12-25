<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about:school', function () {
    $this->comment('Gestio Pédagogique · Laravel · base MySQL existante');
})->purpose('Afficher les informations de l’application.');
