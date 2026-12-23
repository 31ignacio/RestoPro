<?php

namespace Tests\Feature;

use App\BusinessDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class BusinessDayTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_date_rolls_over_at_six_am_in_the_application_timezone(): void
    {
        $this->assertSame(
            '2026-12-18',
            BusinessDay::dateFor('2026-12-19 05:59:59')->toDateString()
        );
        $this->assertSame(
            '2026-12-19',
            BusinessDay::dateFor('2026-12-19 06:00:00')->toDateString()
        );
    }

    public function test_business_day_range_includes_until_but_not_after_six_am_next_day(): void
    {
        Schema::create('business_day_test_entries', function (Blueprint $table) {
            $table->id();
            $table->dateTime('created_at');
        });

        DB::table('business_day_test_entries')->insert([
            ['id' => 1, 'created_at' => '2026-12-18 05:59:59'],
            ['id' => 2, 'created_at' => '2026-12-18 06:00:00'],
            ['id' => 3, 'created_at' => '2026-12-19 05:59:59'],
            ['id' => 4, 'created_at' => '2026-12-19 06:00:00'],
        ]);

        $ids = BusinessDay::constrain(
            DB::table('business_day_test_entries'),
            'created_at',
            '2026-12-18'
        )->orderBy('id')->pluck('id')->all();

        Schema::drop('business_day_test_entries');

        $this->assertSame([2, 3], $ids);
    }

    public function test_default_validation_messages_are_in_french(): void
    {
        $validator = Validator::make([], ['nom' => 'required']);

        $this->assertSame('Le champ nom est obligatoire.', $validator->errors()->first('nom'));
        $this->assertSame('Les données fournies sont invalides.', __('The given data was invalid.'));
    }
}
