<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_back_goes_one_level_up(): void
    {
        $career = DB::table('careers')->insertGetId(['name' => 'Informática']);
        $course = DB::table('courses')->insertGetId(['career_id' => $career]);
        $test = DB::table('tests')->insertGetId(['course_id' => $course]);
        $question = DB::table('questions')->insertGetId(['title' => 't', 'statement' => 's', 'score' => 10, 'test_id' => $test]);
        $admin = User::find(DB::table('users')->insertGetId(['email' => 'admin@test.cl', 'password' => 'x', 'tipo' => 'admin']));
        $submission = DB::table('submissions')->insertGetId(['code' => 'print(1)', 'user_id' => $admin->id, 'question_id' => $question, 'score' => 50]);

        $back = fn (string $url) => 'href="'.$url.'" class="btn btn-secondary">← Volver';
        $this->actingAs($admin);

        $this->get('/landing')->assertOk()->assertDontSee('← Volver');
        $this->get("/tests/$test")->assertOk()->assertSee($back(route('landing')), false);
        $this->get("/test/$test/questions/create")->assertOk()->assertSee($back(route('tests.show', $test)), false);
        $this->get("/test/$test/question/$question")->assertOk()->assertSee($back(route('tests.show', $test)), false);
        $this->get("/tests/$test/seb-config")->assertOk()->assertSee($back(route('tests.show', $test)), false);
        $this->get("/question/$question/submissions")->assertOk()->assertSee($back(route('tests.show', $test)), false);
        $this->get("/question/$question/submissions/$submission")->assertOk()->assertSee($back(route('submissions.index', $question)), false);
    }
}
