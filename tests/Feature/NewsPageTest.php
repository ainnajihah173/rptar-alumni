<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NewsPageTest extends TestCase
{
    use RefreshDatabase;

    private function userWithProfile(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        Profile::forceCreate(['user_id' => $user->id, 'full_name' => 'Nama Penuh']);

        return $user;
    }

    private function article(string $content, ?User $author = null): News
    {
        return News::create([
            'title' => 'Berita',
            'slug' => fake()->unique()->slug(),
            'content' => $content,
            'user_id' => ($author ?? $this->userWithProfile('staff'))->id,
            'image' => 'news_images/x.png',
            'is_active' => 1,
            'views' => 0,
            'published_date' => now(),
        ]);
    }

    public static function unsafeContent(): array
    {
        return [
            'event handler' => ['<p>Teks</p><img src=x onerror="ujianSkrip()">', 'ujianSkrip'],
            'script tag' => ['<p>Teks</p><script>ujianSkrip()</script>', 'ujianSkrip'],
            'script link' => ['<p>Teks</p><a href="javascript:ujianSkrip()">klik</a>', 'ujianSkrip'],
            'covering the page' => ['<p>Teks</p><span style="position:fixed;color:red">x</span>', 'position:fixed;color'],
            'loading an outside image' => ['<p>Teks</p><span style="background-color:url(//luar.test/a)">x</span>', 'luar.test'],
            'layout classes' => ['<p>Teks</p><span class="ujian-kelas">x</span>', 'ujian-kelas'],
        ];
    }

    #[DataProvider('unsafeContent')]
    public function test_unsafe_article_content_is_removed(string $content, string $unsafe): void
    {
        $staff = $this->userWithProfile('staff');
        $article = $this->article($content, $staff);

        $this->actingAs($staff)->get("/news/{$article->id}")->assertOk()->assertSee('Teks')->assertDontSee($unsafe, false);
        $this->get("/news/{$article->id}/edit")->assertOk()->assertSee('Teks')->assertDontSee($unsafe, false);
        $this->get('/news')->assertOk()->assertSee('Teks')->assertDontSee($unsafe, false);
    }

    public function test_editor_formatting_is_kept(): void
    {
        $html = '<p>Biasa <strong>tebal</strong> <i>condong</i></p>'
            .'<p><span class="text-big" style="color:hsl(0, 75%, 60%);font-family:Arial, Helvetica, sans-serif">warna</span></p>'
            .'<p><span style="font-family:\'Courier New\', Courier, monospace;">mesin taip</span></p>';

        $this->actingAs($this->userWithProfile('user'))->get('/news/'.$this->article($html)->id)
            ->assertSee('<strong>tebal</strong>', false)
            ->assertSee('<i>condong</i>', false)
            ->assertSee('class="text-big"', false)
            ->assertSee('color:hsl(0, 75%, 60%);font-family:Arial, Helvetica, sans-serif', false)
            ->assertSee('font-family:&#039;Courier New&#039;, Courier, monospace', false);
    }

    public function test_plain_text_articles_keep_their_line_breaks(): void
    {
        $this->actingAs($this->userWithProfile('user'))->get('/news/'.$this->article("Baris satu\nBaris dua & tiga")->id)
            ->assertSee("Baris satu<br />\nBaris dua &amp; tiga", false);
    }

    public function test_long_articles_are_not_cut_off(): void
    {
        $content = '<p>'.str_repeat('Ayat panjang. ', 3000).'</p><p>Penghujung</p>';

        $this->actingAs($this->userWithProfile('user'))->get('/news/'.$this->article($content)->id)->assertSee('Penghujung');
    }

    public function test_previews_are_short_plain_text(): void
    {
        $staff = $this->userWithProfile('staff');
        foreach (range(1, 4) as $i) {
            $this->article('<p>Satu &amp; <strong>dua</strong></p><p>tiga '.str_repeat('panjang ', 40).'Penghujung</p>', $staff);
        }

        foreach ([$staff, $this->userWithProfile('user')] as $reader) {
            $this->actingAs($reader)->get('/news')->assertOk()
                ->assertSee('Satu &amp; dua tiga panjang', false)
                ->assertDontSee('&lt;p&gt;', false)
                ->assertDontSee('<strong>dua', false)
                ->assertDontSee('Penghujung');
        }
    }
}
