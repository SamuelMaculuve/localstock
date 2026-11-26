<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\FileManager;
use App\Models\Language;
use App\Models\ProductType;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\TrustedBrand;
use App\Models\WhyUsPoint;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Prepara o website com o logótipo, as imagens da marca e as imagens das
 * secções públicas (cabeçalho, categorias, about, blog, equipa, testemunhos...).
 *
 * Execução (local ou produção):
 *   php artisan db:seed --class=SiteAssetsSeeder --force
 *
 * - É idempotente: pode ser corrido várias vezes sem duplicar registos.
 * - As imagens estão versionadas em database/seeders/assets/site/.
 *   Se uma foto faltar no disco, é descarregada do Unsplash (URL abaixo).
 * - Marca (logótipo, favicon, preloader, marca d'água) é SEMPRE aplicada.
 * - Imagens de conteúdo só são aplicadas se estiverem em falta, a menos que
 *   SITE_ASSETS_OVERWRITE=1 esteja definido no ambiente.
 *
 * Ver docs/SITE_ASSETS_SEEDER.md.
 */
class SiteAssetsSeeder extends Seeder
{
    private const ASSETS = 'database/seeders/assets/site';
    private const UNSPLASH = 'https://images.unsplash.com/photo-%s?w=1600&q=85&fm=jpg';

    /** Definições de marca — sempre aplicadas. */
    private array $brand = [
        'app_logo'       => 'brand/app_logo.png',
        'app_logo_white' => 'brand/app_logo_white.png',
        'app_preloader'  => 'brand/app_preloader.png',
        'app_fav_icon'   => 'brand/app_fav_icon.png',
        'water_mark_img' => 'brand/water_mark_img.png',
    ];

    /** Definições de conteúdo => [ficheiro, id da foto no Unsplash]. */
    private array $settingImages = [
        'banner_image'                     => ['photos/banner.jpg', '1506744038136-46273834b3fb'],
        'gallery_first_image'              => ['photos/gallery_1.jpg', '1469474968028-56623f02e42e'],
        'gallery_second_image'             => ['photos/gallery_2.jpg', '1493246507139-91e8fad9978e'],
        'gallery_third_image'              => ['photos/gallery_3.jpg', '1501854140801-50d01698950b'],
        'gallery_fourth_image'             => ['photos/gallery_4.jpg', '1513364776144-60967b0f800f'],
        'about_us_image'                   => ['photos/about_us.jpg', '1522202176988-66273c2fd55f'],
        'contributor_second_portion_image' => ['photos/contributor_2.jpg', '1542038784456-1ea8e935640e'],
        'contributor_third_portion_image'  => ['photos/contributor_3.jpg', '1452587925148-ce544e77e70d'],
        'contributor_fourth_portion_image' => ['photos/contributor_4.jpg', '1516035069371-29a1b244cc32'],
        'login_right_image'                => ['photos/login.jpg', '1441974231531-c6227db76b6e'],
    ];

    /** Ícones das categorias ("Assets By Category") por slug do tipo de produto. */
    private array $productTypeIcons = [
        'Digital-Image' => 'icons/product_type_1.svg',
        'Illustration'  => 'icons/product_type_2.svg',
        'Icon'          => 'icons/product_type_3.svg',
        'Video'         => 'icons/product_type_4.svg',
        'Sound'         => 'icons/product_type_5.svg',
    ];

    private array $blogImages = [
        ['photos/blog_1.jpg', '1519389950473-47ba0277781c'],
        ['photos/blog_2.jpg', '1460925895917-afdab827c52f'],
        ['photos/blog_3.jpg', '1517694712202-14dd9538aa97'],
    ];

    private array $teamImages = [
        ['photos/team_1.jpg', '1494790108377-be9c29b29330'],
        ['photos/team_2.jpg', '1507003211169-0a1dd7228f2d'],
    ];

    private array $testimonialImages = [
        ['photos/testimonial_1.jpg', '1500648767791-00dcc994a43e'],
        ['photos/testimonial_2.jpg', '1472099645785-5658abf4ff4e'],
        ['photos/testimonial_3.jpg', '1438761681033-6461ffad8d80'],
        ['photos/testimonial_4.jpg', '1534528741775-53994a69daeb'],
        ['photos/testimonial_5.jpg', '1494790108377-be9c29b29330'],
    ];

    private string $disk;
    private bool $overwrite;
    private array $stats = ['aplicadas' => 0, 'mantidas' => 0, 'falhas' => 0];

    public function run(): void
    {
        $this->disk = config('app.STORAGE_DRIVER', 'public');
        $this->overwrite = filter_var(env('SITE_ASSETS_OVERWRITE', false), FILTER_VALIDATE_BOOLEAN);

        $this->command->info("Disco: {$this->disk} | Sobrescrever conteúdo: " . ($this->overwrite ? 'sim' : 'não'));

        $this->command->info('» Marca (logótipo, favicon, preloader, marca d\'água)');
        foreach ($this->brand as $key => $file) {
            $this->seedSetting($key, $file, null, true);
        }

        $this->command->info('» Imagens das secções (cabeçalho, about, contribuidor, login)');
        foreach ($this->settingImages as $key => [$file, $unsplash]) {
            $this->seedSetting($key, $file, $unsplash, $this->overwrite);
        }

        $this->command->info('» Ícones das categorias (tipos de produto)');
        foreach ($this->productTypeIcons as $slug => $file) {
            $type = ProductType::where('slug', $slug)->first();
            $type
                ? $this->seedMorph($type, $file, null)
                : $this->command->warn("  - Tipo de produto '{$slug}' não existe, ignorado");
        }

        $this->command->info('» Porquê nós (ícones)');
        foreach (WhyUsPoint::orderBy('id')->get()->values() as $i => $point) {
            $this->seedMorph($point, 'icons/why_us_' . (($i % 7) + 1) . '.svg', null);
        }

        $this->command->info('» Blog, equipa e testemunhos');
        $this->seedList(Blog::orderBy('id')->get(), $this->blogImages);
        $this->seedList(TeamMember::orderBy('id')->get(), $this->teamImages);
        $this->seedList(Testimonial::orderBy('id')->get(), $this->testimonialImages);

        $this->command->info('» Bandeiras dos idiomas');
        foreach (Language::all() as $language) {
            $flag = 'icons/flag_' . strtolower($language->iso_code) . '.svg';
            is_file(base_path(self::ASSETS . '/' . $flag))
                ? $this->seedMorph($language, $flag, null)
                : $this->command->warn("  - Sem bandeira para '{$language->iso_code}', ignorado");
        }

        $this->command->info('» Marcas de confiança');
        foreach (TrustedBrand::orderBy('id')->get()->values() as $i => $brand) {
            if (!$this->overwrite && $brand->image && $this->fileExists(FileManager::find($brand->image))) {
                $this->stats['mantidas']++;
                continue;
            }
            $fm = $this->store('icons/brand_' . (($i % 5) + 1) . '.svg', null, 'TrustedBrand', "trusted_brand-{$brand->id}");
            if ($fm) {
                $fm->origin_type = TrustedBrand::class;
                $fm->origin_id = $brand->id;
                $fm->save();
                $brand->image = $fm->id;
                $brand->save();
                $this->stats['aplicadas']++;
            }
        }

        $this->command->info(sprintf(
            '✓ Concluído: %d aplicadas, %d mantidas, %d falhas',
            $this->stats['aplicadas'], $this->stats['mantidas'], $this->stats['falhas']
        ));
    }

    private function seedSetting(string $key, string $file, ?string $unsplash, bool $force): void
    {
        $setting = Setting::firstOrCreate(['option_key' => $key], ['option_value' => null]);

        if (!$force && $this->fileExists(FileManager::find($setting->option_value))) {
            $this->command->line("  = {$key} (já existe)");
            $this->stats['mantidas']++;
            return;
        }

        $fm = $this->store($file, $unsplash, 'Setting', $key);
        if (!$fm) {
            return;
        }
        $fm->origin_type = 'App\Models\Setting';
        $fm->origin_id = $setting->id;
        $fm->save();
        $setting->option_value = $fm->id;
        $setting->save();
        $this->command->line("  + {$key}");
        $this->stats['aplicadas']++;
    }

    private function seedList($models, array $images): void
    {
        foreach ($models->values() as $i => $model) {
            [$file, $unsplash] = $images[$i % count($images)];
            $this->seedMorph($model, $file, $unsplash);
        }
    }

    /** Liga uma imagem a um modelo com relação morphOne fileAttach (origin_type/origin_id). */
    private function seedMorph(Model $model, string $file, ?string $unsplash): void
    {
        $existing = FileManager::where('origin_type', get_class($model))->where('origin_id', $model->id)->get();

        if (!$this->overwrite && $existing->contains(fn ($f) => $this->fileExists($f))) {
            $this->stats['mantidas']++;
            return;
        }

        $name = strtolower(class_basename($model)) . "-{$model->id}";
        $fm = $this->store($file, $unsplash, class_basename($model), $name);
        if (!$fm) {
            return;
        }

        // Remove anexos antigos/quebrados para que o morphOne devolva a imagem nova.
        $existing->where('id', '!=', $fm->id)->each->delete();

        $fm->origin_type = get_class($model);
        $fm->origin_id = $model->id;
        $fm->save();
        $this->command->line("  + " . class_basename($model) . " #{$model->id}");
        $this->stats['aplicadas']++;
    }

    /**
     * Copia o ficheiro para o storage (uploads/{folder}/site-{name}.{ext}) e
     * cria/atualiza o registo FileManager correspondente.
     */
    private function store(string $relative, ?string $unsplash, string $folder, string $name): ?FileManager
    {
        $source = base_path(self::ASSETS . '/' . $relative);

        if (!is_file($source) && $unsplash) {
            $this->download(sprintf(self::UNSPLASH, $unsplash), $source);
        }
        if (!is_file($source)) {
            $this->command->error("  ✗ Ficheiro em falta: {$relative}");
            $this->stats['falhas']++;
            return null;
        }

        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        $fileName = "site-{$name}.{$extension}";
        $path = "uploads/{$folder}/{$fileName}";

        Storage::disk($this->disk)->put($path, file_get_contents($source));

        $fm = FileManager::withTrashed()->firstOrNew(['file_name' => $fileName]);
        if ($fm->trashed()) {
            $fm->restore();
        }
        $fm->fill([
            'file_type'     => $extension === 'svg' ? 'image/svg+xml' : (mime_content_type($source) ?: 'image/' . $extension),
            'storage_type'  => $this->disk,
            'original_name' => basename($relative),
            'path'          => $path,
            'extension'     => $extension,
            'size'          => filesize($source),
        ]);
        $fm->save();

        return $fm;
    }

    private function download(string $url, string $target): void
    {
        $this->command->line("  ↓ A descarregar {$url}");
        $context = stream_context_create(['http' => ['timeout' => 60, 'follow_location' => 1]]);
        $content = @file_get_contents($url, false, $context);
        if ($content !== false && strlen($content) > 1024) {
            @mkdir(dirname($target), 0755, true);
            file_put_contents($target, $content);
        }
    }

    private function fileExists(?FileManager $fm): bool
    {
        return $fm && Storage::disk($fm->storage_type)->exists($fm->path);
    }
}
