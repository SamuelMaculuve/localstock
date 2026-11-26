# Preparar o site em produção — `SiteAssetsSeeder`

Este seeder aplica o logótipo, a identidade visual e todas as imagens das páginas públicas, para que o site fique pronto depois de um deploy.

## O que o seeder faz

| Secção | Definição / modelo | Origem da imagem |
|---|---|---|
| Logótipo, logótipo branco, preloader, favicon, marca d'água | `app_logo`, `app_logo_white`, `app_preloader`, `app_fav_icon`, `water_mark_img` | Ficheiros carregados no admin (Stock›local) |
| Cabeçalho (hero) da página inicial | `banner_image` | Unsplash, escurecida para o título ficar legível |
| Categorias ("Assets By Category") | ícone de cada `ProductType` (Images, Illustration, Icon, Video, Sound) | Ícones SVG do template |
| Porquê nós | ícone de cada `WhyUsPoint` | Ícones SVG do template |
| Página About: galeria (4), imagem principal | `gallery_*_image`, `about_us_image` | Unsplash |
| Página "Be a contributor" | `contributor_second/third/fourth_portion_image` | Unsplash |
| Login | `login_right_image` | Unsplash |
| Blog, equipa, testemunhos | imagem de cada `Blog`, `TeamMember`, `Testimonial` | Unsplash |
| Marcas de confiança | `TrustedBrand.image` | Logótipos SVG do template |
| Seletor de idioma | bandeira de cada `Language` (en, fr, ar, pt) | Template / flagcdn.com |

As imagens estão guardadas no repositório em `database/seeders/assets/site/` (cerca de 1,8 MB), por isso **o servidor não precisa de acesso à internet**. Se faltar uma foto, o seeder descarrega-a do Unsplash.

### Regras

- **Idempotente.** Pode correr várias vezes. Os ficheiros ficam em `uploads/<Pasta>/site-*.{jpg,png,svg}` e os registos em `file_managers` são reaproveitados, sem duplicar.
- **A marca é sempre aplicada.** Os logótipos, o favicon, o preloader e a marca d'água são substituídos em todas as execuções.
- **O conteúdo só é preenchido se estiver em falta.** Se uma imagem já existir (por exemplo, carregada no admin), o seeder mantém-na. Para forçar a substituição use `SITE_ASSETS_OVERWRITE=1` (ver abaixo).

## Correr em produção

```bash
cd /caminho/do/site
git pull

# 1. Garantir o link público do storage (só é preciso uma vez)
php artisan storage:link

# 2. Aplicar o logótipo e as imagens
php artisan db:seed --class=SiteAssetsSeeder --force

# 3. Limpar caches
php artisan optimize:clear
```

O resultado esperado termina com:

```
✓ Concluído: N aplicadas, N mantidas, 0 falhas
```

### Forçar a substituição de todas as imagens

```bash
SITE_ASSETS_OVERWRITE=1 php artisan db:seed --class=SiteAssetsSeeder --force
```

> ⚠️ **Não corra `php artisan db:seed` sem `--class`.** O `DatabaseSeeder` importa o `app/demo.sql` e **apaga a base de dados**.

## Ficheiros dos produtos (não estão no git)

Os ficheiros dos produtos carregados pelos contribuidores (fotos e ZIPs em `storage/app/public/uploads/Product`, cerca de 482 MB) não vão para o git, porque `/storage/app` está no `.gitignore`. Para os levar para produção, copie-os diretamente:

```bash
rsync -avz storage/app/public/uploads/Product/ utilizador@servidor:/caminho/do/site/storage/app/public/uploads/Product/
```

Os registos destes ficheiros (`file_managers`, `products`, `product_variations`) têm de vir com a base de dados.

## Personalizar

- **Trocar uma imagem.** Substitua o ficheiro em `database/seeders/assets/site/` (mantenha o nome) e corra o seeder com `SITE_ASSETS_OVERWRITE=1`. Também pode trocar a imagem diretamente no admin.
- **Trocar o logótipo.** Substitua os ficheiros em `database/seeders/assets/site/brand/` e volte a correr o seeder.
- **Novo idioma.** Adicione `icons/flag_<iso>.svg`, por exemplo `flag_pt.svg`, que já existe.
- **Mapeamentos.** Estão nos arrays do topo de `database/seeders/SiteAssetsSeeder.php`.

## Reverter

Os registos criados têm `file_name LIKE 'site-%'`. Para voltar atrás, restaure o backup da base de dados feito antes do deploy, ou carregue novas imagens no admin.

## Créditos e licenças

As fotos vêm do [Unsplash](https://unsplash.com/license) (uso comercial gratuito, sem atribuição obrigatória). Os IDs de cada foto estão em `SiteAssetsSeeder.php`. Os ícones e os logótipos de marcas são do template da aplicação. A bandeira de Portugal vem de [flagcdn.com](https://flagcdn.com) (domínio público).

Pendente: `pwa_logo` (o ícone PWA precisa de 512×512 px) ainda não está definido. Carregue-o no admin quando houver um ícone quadrado da marca.
