<?php

declare(strict_types=1);

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Category\Models\Category;
use Modules\Conversation\App\Models\Conversation;
use Modules\Favorite\App\Models\FavoriteSearch;
use Modules\Kktc\Database\Seeders\KktcCategorySeeder;
use Modules\Kktc\Database\Seeders\KktcLocationSeeder;
use Modules\Kktc\Models\DeviceToken;
use Modules\Kktc\Support\ImageSanitizer;
use Modules\Listing\Models\Listing;
use Modules\Location\Models\City;
use Modules\Location\Models\District;
use Modules\Panel\App\Livewire\PanelQuickListingForm;
use Modules\Site\App\Settings\GeneralSettings;
use Modules\Site\App\Support\LocalMedia;
use Modules\Site\Filament\Admin\Pages\ManageGeneralSettings;
use Modules\User\App\Models\Profile;
use Modules\User\App\Models\User;
use Modules\Video\Models\Video;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WebMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(LocalMedia::disk());
        Queue::fake();
        $this->withoutVite();
        app()->setLocale('tr');
        $this->seed([KktcLocationSeeder::class, KktcCategorySeeder::class]);
    }

    #[Test]
    public function a_visitor_can_register_with_the_fields_the_form_shows(): void
    {
        $fields = $this->formFields(route('register'), route('register'));

        $this->assertEqualsCanonicalizing(
            ['_token', 'name', 'email', 'phone', 'password', 'password_confirmation', 'terms'],
            array_keys($fields),
        );

        $this->post(route('register'), [
            'name' => 'Ayşe Yılmaz',
            'email' => 'Ayse@Example.com',
            'phone' => '+90 533 811 22 33',
            'password' => 'gizli-sifre-123',
            'password_confirmation' => 'gizli-sifre-123',
            'terms' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'ayse@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('+90 533 811 22 33', Profile::phoneForUser($user));
    }

    #[Test]
    public function registration_needs_the_terms_and_a_matching_password(): void
    {
        $this->post(route('register'), [
            'name' => 'Ayşe',
            'email' => 'ayse@example.com',
            'password' => 'gizli-sifre-123',
            'password_confirmation' => 'baska-bir-sifre',
        ])->assertSessionHasErrors(['password' => 'Şifre doğrulaması eşleşmiyor.', 'terms' => 'Kullanım koşulları kabul edilmeli.']);

        $this->assertGuest();
    }

    #[Test]
    public function login_ignores_the_letter_case_of_the_email(): void
    {
        $user = User::factory()->create(['email' => 'ayse@example.com', 'password' => 'gizli-sifre-123']);

        $this->post(route('login'), ['email' => ' Ayse@Example.com', 'password' => 'gizli-sifre-123'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function mail_comes_from_the_server_address_until_an_admin_sets_another(): void
    {
        $this->artisan('migrate', ['--path' => 'database/settings'])->assertSuccessful();
        config(['mail.from.address' => 'noreply@pazarcik.test']);
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();
        $mail = Mail::mailer()->getSymfonyTransport()->messages()->sole();
        $this->assertSame('noreply@pazarcik.test', $mail->getEnvelope()->getSender()->getAddress());
        $this->assertSame($user->email, $mail->getEnvelope()->getRecipients()[0]->getAddress());
        $this->assertSame('Şifrenizi sıfırlayın', $mail->getOriginalMessage()->getSubject());
        $this->assertStringNotContainsString('password reset', $mail->getOriginalMessage()->getTextBody());

        $this->actingAs($user->assignRole(Role::findOrCreate('admin')));
        $page = Livewire::test(ManageGeneralSettings::class)->call('save')->assertHasNoFormErrors();
        $this->assertSame('', app(GeneralSettings::class)->refresh()->sender_email);

        $page->fillForm(['sender_email' => 'destek@pazarcik.test'])->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertOk();
        $this->assertSame('destek@pazarcik.test', config('mail.from.address'));
    }

    #[Test]
    public function the_profile_form_keeps_the_phone_number(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $fields = $this->formFields(route('panel.profile.edit'), route('profile.update'));

        $this->patch(route('profile.update'), [...$fields, 'phone' => '0533 811 22 33'])
            ->assertRedirect(route('panel.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('0533 811 22 33', $this->formFields(route('panel.profile.edit'), route('profile.update'))['phone']);
    }

    #[Test]
    public function a_wrong_password_is_reported_on_the_profile_page(): void
    {
        $this->actingAs(User::factory()->create(['password' => 'gizli-sifre-123']));

        $this->from(route('panel.profile.edit'))
            ->followingRedirects()
            ->delete(route('profile.destroy'), ['password' => 'yanlis'])
            ->assertOk()
            ->assertSee('Mevcut şifre hatalı.');
    }

    #[Test]
    public function closing_an_account_removes_its_listings_and_frees_the_email(): void
    {
        $user = User::factory()->create(['email' => 'ayse@example.com', 'password' => 'gizli-sifre-123']);
        $listing = $this->listingFor($user);
        DeviceToken::register((int) $user->getKey(), 'ExponentPushToken[abc]', 'android');

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'gizli-sifre-123'])->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted($user);
        $this->assertSoftDeleted($listing);
        $this->assertSame([], DeviceToken::tokensForUser((int) $user->getKey()));
        $this->assertFalse(User::query()->where('email', 'ayse@example.com')->exists());
    }

    #[Test]
    public function a_category_can_be_saved_as_a_search(): void
    {
        $user = User::factory()->create();
        $category = $this->leafCategory();
        $this->actingAs($user);
        $fields = $this->formFields(route('listings.index', ['category' => $category->getKey()]), route('favorites.searches.store'));

        $this->post(route('favorites.searches.store'), $fields)->assertSessionHas('success');

        $this->assertSame((int) $category->getKey(), (int) FavoriteSearch::query()->sole()->category_id);
    }

    #[Test]
    public function the_heart_button_reports_the_new_state(): void
    {
        $listing = $this->listingFor(User::factory()->create());
        $this->actingAs(User::factory()->create());

        $this->postJson(route('favorites.listings.toggle', $listing))->assertOk()->assertExactJson(['favorited' => true]);
        $this->postJson(route('favorites.listings.toggle', $listing))->assertOk()->assertExactJson(['favorited' => false]);
        $this->postJson(route('favorites.sellers.toggle', $listing->user_id))->assertOk()->assertExactJson(['favorited' => true]);
    }

    #[Test]
    public function a_message_sent_from_the_inbox_reaches_the_seller(): void
    {
        $seller = User::factory()->create();
        $listing = $this->listingFor($seller);
        $this->actingAs(User::factory()->create())->post(route('conversations.start', $listing))->assertRedirect();
        $conversation = Conversation::query()->sole();
        $action = route('conversations.messages.send', $conversation);

        $this->assertArrayHasKey('message', $this->formFields(route('panel.inbox.index', ['conversation' => $conversation->getKey()]), $action));

        $this->postJson($action, ['message' => 'Hâlâ satılık mı?'])
            ->assertOk()
            ->assertJsonPath('conversation.id', $conversation->getKey())
            ->assertJsonPath('message.body', 'Hâlâ satılık mı?')
            ->assertJsonPath('message.is_mine', true)
            ->assertJsonStructure(['message' => ['id', 'time'], 'counts' => ['unread_messages_total']]);

        $this->actingAs($seller)->get(route('panel.inbox.index'))->assertOk()->assertSee('Hâlâ satılık mı?');
    }

    #[Test]
    public function the_header_location_menu_filters_listings(): void
    {
        $listing = $this->listingFor(User::factory()->create());
        $lefke = City::query()->where('name', 'Lefke')->value('id');
        $girne = City::query()->where('name', 'Girne')->value('id');

        $this->get(route('listings.index'))->assertOk()
            ->assertSee(e(route('listings.index', ['city' => $lefke])), false)
            ->assertDontSee('id="filter-country"', false);
        $this->get(route('listings.index', ['city' => $lefke]))->assertOk()->assertSee($listing->title);
        $this->get(route('listings.index', ['city' => $girne]))->assertOk()->assertDontSee($listing->title);
    }

    #[Test]
    public function a_video_can_be_uploaded_and_renamed(): void
    {
        $user = User::factory()->create();
        $listing = $this->listingFor($user);
        $this->actingAs($user);
        $fields = $this->formFields(route('panel.videos.index'), route('panel.videos.store'));

        $this->assertSame((string) $listing->getKey(), $fields['listing_id']);
        $this->assertArrayHasKey('video_file', $fields);

        $this->post(route('panel.videos.store'), [
            ...$fields,
            'video_file' => UploadedFile::fake()->create('tur.mp4', 200, 'video/mp4'),
        ])->assertSessionHasNoErrors();

        $video = Video::query()->sole();
        $edit = $this->formFields(route('panel.videos.edit', $video), route('panel.videos.update', $video));

        $this->put(route('panel.videos.update', $video), [...$edit, 'title' => 'Ev turu'])->assertSessionHasNoErrors();

        $this->assertSame('Ev turu', $video->refresh()->title);
    }

    #[Test]
    public function the_listing_form_publishes_in_four_steps_without_photo_metadata(): void
    {
        $user = User::factory()->create();
        $village = $this->village('Lefke', 'Gemikonağı');
        $photo = $this->phonePhoto();

        Livewire::actingAs($user)->test(PanelQuickListingForm::class)
            ->assertSee('Fotoğraflar')
            ->set('photos', [$photo])
            ->call('goToCategoryStep')
            ->assertSet('currentStep', 2)
            ->assertSet('detectedError', null)
            ->call('goToDetailsStep')
            ->assertHasErrors('selectedCategoryId')
            ->assertSee('Bir kategori seçin.')
            ->call('selectCategory', $this->leafCategory()->getKey())
            ->call('goToDetailsStep')
            ->assertSet('currentStep', 3)
            ->set('listingTitle', 'Az kullanılmış bisiklet')
            ->set('description', 'Kampüse gidip gelmek için kullandım.')
            ->set('price', '2500')
            ->set('selectedCityId', $village->city_id)
            ->set('selectedDistrictId', $village->getKey())
            ->call('goToPreviewStep')
            ->assertSet('currentStep', 4)
            ->call('publishListing')
            ->assertHasNoErrors()
            ->assertRedirect();

        $listing = Listing::query()->sole();
        $this->assertSame('active', $listing->statusValue());
        $this->assertSame('Gemikonağı', $listing->district);
        $this->assertEqualsWithDelta(30, now()->diffInDays($listing->expires_at), 0.1);
        $this->assertStringNotContainsString('Exif', (string) file_get_contents($listing->getFirstMediaPath('listing-images')));
    }

    #[Test]
    public function sideways_phone_photos_are_turned_upright(): void
    {
        $path = ImageSanitizer::sanitize($this->phonePhoto());

        [$width, $height] = getimagesize($path);
        $contents = (string) file_get_contents($path);
        unlink($path);

        $this->assertSame([300, 400], [$width, $height]);
        $this->assertStringNotContainsString('Exif', $contents);
    }

    private function formFields(string $page, string $action): array
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8"?>'.$this->get($page)->assertOk()->getContent());
        $xpath = new DOMXPath($document);
        $form = $xpath->query("//form[@action='{$action}']")->item(0);
        $this->assertInstanceOf(DOMElement::class, $form, "No form posts to {$action}");
        $fields = [];

        foreach ($xpath->query('.//input[@name] | .//textarea[@name] | .//select[@name]', $form) as $field) {
            $selected = $field->nodeName === 'select'
                ? ($xpath->query('.//option[@selected]', $field)->item(0) ?? $xpath->query('.//option', $field)->item(0))
                : null;

            $fields[$field->getAttribute('name')] = match ($field->nodeName) {
                'select' => $selected?->getAttribute('value') ?? '',
                'textarea' => $field->textContent,
                default => $field->getAttribute('value'),
            };
        }

        unset($fields['_method']);

        return $fields;
    }

    private function phonePhoto(): UploadedFile
    {
        $image = imagecreatetruecolor(400, 300);
        ob_start();
        imagejpeg($image);
        $jpeg = (string) ob_get_clean();
        $tiff = 'II'.pack('vV', 42, 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, 6, 0).pack('V', 0);
        $exif = "Exif\0\0".$tiff;
        $segment = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;

        return UploadedFile::fake()->createWithContent('telefon.jpg', substr($jpeg, 0, 2).$segment.substr($jpeg, 2));
    }

    private function village(string $city, string $name): District
    {
        $cityId = City::query()->where('name', $city)->value('id');

        return District::query()->where('city_id', $cityId)->where('name', $name)->firstOrFail();
    }

    private function leafCategory(): Category
    {
        return Category::query()->active()->whereNotNull('parent_id')->orderBy('id')->firstOrFail();
    }

    private function listingFor(User $user): Listing
    {
        return Listing::createFromFrontend([
            'title' => 'Çalışma masası',
            'price' => 3000,
            'currency' => 'TRY',
            'category_id' => $this->leafCategory()->getKey(),
            'country' => 'KKTC',
            'city' => 'Lefke',
        ], $user->getKey());
    }
}
