<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cambia la marca "TableTrack" por "Gastro Cloud" en los textos ya guardados en la base de datos
 * (nombre de la aplicación y textos de la página pública que se sembraron con la marca anterior).
 *
 * - Solo se reemplaza la palabra exacta "TableTrack"/"Tabletrack"; el resto del texto no se toca.
 * - Solo afecta a tablas de configuración global y de la página pública, nunca a datos de restaurantes.
 * - Los textos editados a mano por el superadmin se conservan: solo cambia donde aparece la marca vieja.
 */
return new class extends Migration
{
    private const OLD = ['TableTrack', 'Tabletrack'];
    private const NEW = 'Gastro Cloud';

    /** tabla => columnas de texto que pueden contener la marca */
    private const TARGETS = [
        'global_settings' => ['name'],
        'front_details' => [
            'header_title', 'header_description', 'feature_with_image_heading', 'feature_with_icon_heading',
            'review_heading', 'price_heading', 'price_description', 'faq_heading', 'faq_description',
            'contact_heading', 'footer_copyright_text',
        ],
        'front_faq_settings' => ['question', 'answer'],
        'front_features' => ['title', 'description'],
        'front_review_settings' => ['reviewer_name', 'reviewer_designation', 'reviews'],
    ];

    public function up(): void
    {
        foreach (self::TARGETS as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    continue;
                }

                foreach (self::OLD as $old) {
                    DB::table($table)
                        ->where($column, 'like', '%' . $old . '%')
                        ->update([$column => DB::raw("REPLACE(`{$column}`, '{$old}', '" . self::NEW . "')")]);
                }
            }
        }
    }

    public function down(): void
    {
        // No se revierte: no se puede saber qué textos tenían la marca anterior.
    }
};
