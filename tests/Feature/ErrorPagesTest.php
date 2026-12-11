<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);

        Route::middleware('web')->group(function () {
            foreach ([403, 419, 500, 503] as $code) {
                Route::get("/fr/_erreur/{$code}", fn () => abort($code));
                Route::get("/_erreur/{$code}", fn () => abort($code));
            }
            Route::get('/fr/_erreur/429', fn () => throw new \Illuminate\Http\Exceptions\ThrottleRequestsException(headers: ['Retry-After' => 125]));
            Route::get('/fr/_erreur/crash', fn () => throw new \RuntimeException('secret interne'));
        });
    }

    public static function pages(): array
    {
        return [
            '403' => [403, 'Accès refusé'],
            '419' => [419, 'Page expirée'],
            '500' => [500, 'Erreur technique'],
            '503' => [503, 'Maintenance en cours'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function test_each_error_has_its_own_branded_page(int $code, string $title): void
    {
        $this->get("/fr/_erreur/{$code}")->assertStatus($code)
            ->assertSee("<title>{$title} — ".config('site.name').'</title>', false)
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertSee('Retour au site');
    }

    public function test_error_pages_are_in_arabic_at_the_root(): void
    {
        $this->get('/_erreur/403')->assertForbidden()
            ->assertSee('dir="rtl"', false)
            ->assertSee('الوصول مرفوض');
        $this->get('/page-inexistante-ar')->assertNotFound()->assertSee('الصفحة غير موجودة')->assertDontSee('Page introuvable');
        $this->get('/_erreur/500')->assertStatus(500)->assertSee('خطأ تقني')->assertDontSee('Erreur technique');
    }

    public function test_too_many_requests_tells_when_to_retry(): void
    {
        $this->get('/fr/_erreur/429')->assertStatus(429)->assertSee('Trop de tentatives')->assertSee('Réessayez dans 3 minutes');
    }

    public function test_an_unexpected_exception_shows_the_500_page_without_leaking_details(): void
    {
        $this->get('/fr/_erreur/crash')->assertStatus(500)
            ->assertSee('Erreur technique')
            ->assertDontSee('secret interne');
    }

    public function test_404_keeps_its_page(): void
    {
        $this->get('/fr/page-inexistante')->assertNotFound()->assertSee('Page introuvable')->assertSee('GET /fr/page-inexistante → 404');
    }
}
