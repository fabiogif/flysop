<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropRespondentNameFromSurveyResponses extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('survey_responses', function (Blueprint $table) {
            $table->dropColumn('respondent_name');
        });
    }

    public function down(): void
    {
        Schema::table('survey_responses', function (Blueprint $table) {
            $table->string('respondent_name')->nullable()->after('survey_id');
        });
    }
}
