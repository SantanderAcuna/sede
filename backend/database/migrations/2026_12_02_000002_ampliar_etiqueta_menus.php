<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Las etiquetas del índice de transparencia (matriz ITA, columna C) superan los
 * 120 caracteres heredados. Se amplía a 255, que es el límite del contrato del
 * panel; no se recorta el texto normativo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table): void {
            $table->string('etiqueta', 255)->change();
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table): void {
            $table->string('etiqueta', 120)->change();
        });
    }
};
