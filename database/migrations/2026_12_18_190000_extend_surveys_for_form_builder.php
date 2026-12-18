<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formulário no estilo do construtor: seções, opções, status e arquivos.
 * Não renomeia surveys* — o app, o PDF e o respondent_key já usam estes nomes.
 * Sem transação client-side: o pooler de produção não sustenta vários statements
 * numa transação (mesmo motivo de CreateSurveysTables).
 */
class ExtendSurveysForFormBuilder extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('surveys', function (Blueprint $table) {
            $table->string('status', 16)->default('published');
            $table->text('confirmation_message')->nullable();
            $table->boolean('collect_email')->default(false);
            $table->boolean('limit_one_response')->default(true);
            $table->boolean('shuffle_questions')->default(false);
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->index(['tenant_id', 'status']);
        });

        DB::table('surveys')->where('is_active', false)->update(['status' => 'closed']);

        Schema::create('survey_sections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('survey_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->foreign('survey_id')->references('id')->on('surveys')->onDelete('cascade');
            $table->index(['survey_id', 'position']);
        });

        Schema::table('survey_questions', function (Blueprint $table) {
            $table->unsignedBigInteger('section_id')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->json('config')->nullable();
            $table->foreign('section_id')->references('id')->on('survey_sections')->nullOnDelete();
            $table->index(['section_id', 'sort_order']);
        });

        Schema::create('survey_question_options', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('survey_question_id');
            $table->string('label');
            $table->string('image_path')->nullable();
            $table->boolean('is_other')->default(false);
            $table->string('axis', 16)->default('choice');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->foreign('survey_question_id')->references('id')->on('survey_questions')->onDelete('cascade');
            $table->index(['survey_question_id', 'axis', 'position'], 'survey_question_options_axis_index');
        });

        Schema::table('survey_answers', function (Blueprint $table) {
            $table->json('value_json')->nullable();
        });

        Schema::table('survey_responses', function (Blueprint $table) {
            $table->string('respondent_email')->nullable();
        });

        Schema::create('survey_response_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('survey_response_id');
            $table->unsignedBigInteger('survey_question_id');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 127)->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();

            $table->foreign('survey_response_id')->references('id')->on('survey_responses')->onDelete('cascade');
            $table->foreign('survey_question_id')->references('id')->on('survey_questions')->onDelete('cascade');
            $table->index(['survey_response_id', 'survey_question_id'], 'survey_response_files_response_question_index');
        });

        $this->backfillSectionsAndOptions();
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_response_files');

        Schema::table('survey_responses', function (Blueprint $table) {
            $table->dropColumn('respondent_email');
        });

        Schema::table('survey_answers', function (Blueprint $table) {
            $table->dropColumn('value_json');
        });

        Schema::dropIfExists('survey_question_options');

        Schema::table('survey_questions', function (Blueprint $table) {
            $table->dropForeign(['section_id']);
            $table->dropIndex(['section_id', 'sort_order']);
            $table->dropColumn(['section_id', 'description', 'image_path', 'config']);
        });

        Schema::dropIfExists('survey_sections');

        Schema::table('surveys', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'status']);
            $table->dropColumn([
                'status',
                'confirmation_message',
                'collect_email',
                'limit_one_response',
                'shuffle_questions',
                'opens_at',
                'closes_at',
            ]);
        });
    }

    private function backfillSectionsAndOptions(): void
    {
        $now = now();

        foreach (DB::table('surveys')->select('id')->orderBy('id')->get() as $survey) {
            $sectionId = DB::table('survey_sections')->insertGetId([
                'survey_id' => $survey->id,
                'title' => 'Perguntas',
                'position' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('survey_questions')
                ->where('survey_id', $survey->id)
                ->update(['section_id' => $sectionId]);
        }

        DB::table('survey_questions')
            ->whereNotNull('options')
            ->orderBy('id')
            ->select('id', 'options')
            ->get()
            ->each(function ($question) use ($now) {
                $options = json_decode($question->options, true);
                if (!is_array($options)) {
                    return;
                }

                foreach (array_values($options) as $position => $label) {
                    if (!is_string($label) || trim($label) === '') {
                        continue;
                    }

                    DB::table('survey_question_options')->insert([
                        'survey_question_id' => $question->id,
                        'label' => trim($label),
                        'is_other' => false,
                        'axis' => 'choice',
                        'position' => $position,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
    }
}
