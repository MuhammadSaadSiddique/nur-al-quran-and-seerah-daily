<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicReadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_quran_duas_seerah_prayer_and_kids_stay_public(): void
    {
        $this->get(route('lens.landing'))->assertOk();
        $this->get(route('welcome'))->assertOk();
        $this->get(route('duas.index'))->assertOk();
        $this->get(route('daily.dua'))->assertRedirect(route('duas.index'));
        $this->get(route('prayer'))->assertOk();
        $this->get(route('seerah', ['difficulty' => 'Easy']))->assertOk();
        $this->get(route('kids.index'))->assertOk();
        $this->get(route('kids.play', 'balloon-pop'))->assertOk();

        $this->get(route('duas.create'))->assertOk();
    }

    public function test_saving_quizzing_books_and_circles_still_require_login(): void
    {
        $this->post(route('duas.store'), [])->assertRedirect(route('login'));
        $this->post(route('quiz.para'), [])->assertRedirect(route('login'));
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('books.index'))->assertRedirect(route('login'));
        $this->get(route('circles.index'))->assertRedirect(route('login'));
        $this->get(route('profile'))->assertRedirect(route('login'));
    }
}
