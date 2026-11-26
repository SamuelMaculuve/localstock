<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Coloca o website em português por defeito:
 *  - cria o idioma "Português" (pt) e define-o como idioma por defeito;
 *  - traduz o conteúdo de demonstração (posts do blog, categorias, metas,
 *    textos das secções, testemunhos, equipa, políticas...).
 *
 * Execução (local ou produção):
 *   php artisan db:seed --class=PortugueseContentSeeder --force
 *
 * É idempotente e seguro: cada texto só é substituído se ainda tiver o valor
 * original em inglês do demo.sql (ou estiver vazio). Conteúdo já editado no
 * painel de administração é mantido. Para forçar a substituição, definir
 * PT_CONTENT_OVERWRITE=1 no ambiente.
 *
 * As traduções da interface (botões, menus, etc.) estão em resources/lang/pt.json.
 */
class PortugueseContentSeeder extends Seeder
{
    private bool $overwrite;
    private array $stats = ['traduzidos' => 0, 'mantidos' => 0];

    public function run(): void
    {
        $this->overwrite = filter_var(env('PT_CONTENT_OVERWRITE', false), FILTER_VALIDATE_BOOLEAN);

        $this->command->info('» Idioma por defeito: Português (pt)');
        $this->seedLanguage();

        $this->command->info('» Blog (posts e categorias)');
        $this->seedBlog();

        $this->command->info('» Textos das secções do website');
        $this->seedSettings();

        $this->command->info('» Categorias, tipos de produto e tópicos de contacto');
        $this->seedCatalog();

        $this->command->info('» Equipa, testemunhos, porquê nós e marcas');
        $this->seedPeople();

        $this->command->info('» Páginas legais (termos, privacidade, cookies)');
        $this->seedPolicies();

        $this->command->info(sprintf(
            '✓ Concluído: %d textos traduzidos, %d mantidos (já editados)',
            $this->stats['traduzidos'], $this->stats['mantidos']
        ));
    }

    // ------------------------------------------------------------------ idioma

    private function seedLanguage(): void
    {
        $now = now();
        $pt = DB::table('languages')->where('iso_code', 'pt')->first();

        if ($pt) {
            DB::table('languages')->where('id', $pt->id)->update([
                'status' => ACTIVE, 'default_language' => ACTIVE, 'rtl' => 0, 'updated_at' => $now,
            ]);
            $ptId = $pt->id;
        } else {
            $ptId = DB::table('languages')->insertGetId([
                'language' => 'Português', 'iso_code' => 'pt', 'rtl' => 0,
                'status' => ACTIVE, 'default_language' => ACTIVE,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Só pode existir um idioma por defeito; o inglês continua disponível no seletor.
        DB::table('languages')->where('id', '!=', $ptId)->update(['default_language' => DISABLE]);
        DB::table('settings')->updateOrInsert(['option_key' => 'language_id'], ['option_value' => (string) $ptId]);

        $this->command->line("  + Português (id {$ptId}) definido como idioma por defeito");
    }

    // -------------------------------------------------------------------- blog

    private function seedBlog(): void
    {
        $categories = [
            1 => ['Image', 'image', 'Imagem', 'imagem'],
            2 => ['Illustration', 'illustration', 'Ilustração', 'ilustracao'],
            3 => ['Video', 'video', 'Vídeo', 'video'],
            4 => ['Sound', 'sound', 'Som', 'som'],
            5 => ['Templates', 'templates', 'Modelos', 'modelos'],
            6 => ['AI Image', 'ai-image', 'Imagem com IA', 'imagem-com-ia'],
        ];
        foreach ($categories as $id => [$enName, $enSlug, $ptName, $ptSlug]) {
            $this->translateRow('blog_categories', $id, 'name', $enName, ['name' => $ptName, 'slug' => $ptSlug]);
        }

        $posts = [
            1 => [
                'en'    => '10 Ways Zaistock Simplifies Creative Projects.',
                'title' => '10 formas como o Stocklocal simplifica os seus projetos criativos',
                'slug'  => '10-formas-como-o-stocklocal-simplifica-os-seus-projetos-criativos',
                'details' => '<p>Encontrar a imagem, o vídeo ou o som certo pode consumir horas de um projeto. O Stocklocal reúne num só lugar recursos de alta qualidade, prontos a usar, para que se possa concentrar naquilo que realmente importa: criar.</p>'
                    . '<h4>1. Uma biblioteca variada</h4><p>Fotografias, vídeos, ilustrações, ícones e áudio, com opções gratuitas e premium para todos os orçamentos.</p>'
                    . '<h4>2. Pesquisa rápida e precisa</h4><p>Filtre por tipo, categoria, cor e etiquetas e encontre o recurso certo em segundos.</p>'
                    . '<h4>3. Conteúdo com identidade local</h4><p>Imagens que refletem pessoas, paisagens e o quotidiano da nossa realidade, difíceis de encontrar noutros bancos de imagens.</p>'
                    . '<h4>4. Licenças claras</h4><p>Cada recurso indica como pode ser utilizado, para trabalhar sem dúvidas nem surpresas.</p>'
                    . '<h4>5. Coleções organizadas</h4><p>Guarde os seus favoritos em quadros e tenha sempre à mão os recursos de cada projeto.</p>'
                    . '<h4>6. Planos flexíveis</h4><p>Pague por recurso ou subscreva um plano com descargas incluídas, conforme a sua necessidade.</p>'
                    . '<h4>7. Pagamentos simples</h4><p>Utilize os métodos de pagamento a que já está habituado e carregue a sua carteira para compras mais rápidas.</p>'
                    . '<h4>8. Novidades todas as semanas</h4><p>A comunidade de contribuidores acrescenta novos conteúdos regularmente.</p>'
                    . '<h4>9. Escolhas do editor</h4><p>Seleções feitas à mão para inspirar o seu próximo trabalho.</p>'
                    . '<h4>10. Apoio a criadores</h4><p>Ao comprar no Stocklocal, está a apoiar diretamente fotógrafos, designers e artistas.</p>',
                'meta' => [
                    'meta_title'       => '10 formas como o Stocklocal simplifica os seus projetos criativos',
                    'meta_description' => 'Descubra como o Stocklocal agiliza os seus projetos criativos com recursos variados, pesquisa rápida e licenças claras. Conheça 10 formas de trabalhar melhor e mais depressa.',
                    'meta_keyword'     => 'Stocklocal, projetos criativos, banco de imagens, fotografias, vídeos, ilustrações, ícones, recursos criativos',
                ],
            ],
            2 => [
                'en'    => 'Why Creators Love Zaistock for Social Media Content.',
                'title' => 'Porque é que os criadores escolhem o Stocklocal para as redes sociais',
                'slug'  => 'porque-e-que-os-criadores-escolhem-o-stocklocal-para-as-redes-sociais',
                'details' => '<p>As redes sociais pedem conteúdo novo todos os dias. Para marcas, empreendedores e criadores de conteúdo, ter acesso rápido a imagens e vídeos de qualidade faz toda a diferença.</p>'
                    . '<p><strong>Conteúdo que se identifica com o seu público.</strong> Imagens autênticas, com pessoas e lugares reais, geram mais ligação e envolvimento do que fotografias genéricas.</p>'
                    . '<p><strong>Formatos prontos a usar.</strong> Vídeos curtos, ilustrações e ícones que se adaptam a publicações, histórias e anúncios.</p>'
                    . '<p><strong>Rapidez.</strong> Com a pesquisa por categoria e etiquetas, passa menos tempo à procura e mais tempo a publicar.</p>'
                    . '<p><strong>Tranquilidade.</strong> Cada recurso tem a licença indicada, para que possa publicar com confiança.</p>',
            ],
            3 => [
                'en'    => 'Technical Information',
                'title' => 'Guia rápido: formatos e resoluções dos ficheiros',
                'slug'  => 'guia-rapido-formatos-e-resolucoes-dos-ficheiros',
                'details' => '<p>Antes de descarregar um recurso, vale a pena confirmar se o formato é o mais adequado ao seu projeto.</p>'
                    . '<ul><li><strong>Imagens (JPG, PNG):</strong> ideais para web, redes sociais e impressão. Prefira PNG quando precisar de fundo transparente.</li>'
                    . '<li><strong>Ilustrações e ícones (SVG, EPS, AI):</strong> formatos vetoriais que podem ser ampliados sem perder qualidade.</li>'
                    . '<li><strong>Vídeo (MP4, MOV):</strong> verifique a resolução (HD, Full HD ou 4K) e a duração indicadas na página do recurso.</li>'
                    . '<li><strong>Som (MP3, WAV):</strong> WAV oferece maior qualidade para edição; MP3 é mais leve para publicação.</li></ul>'
                    . '<p>Em caso de dúvida, consulte a página de detalhes de cada recurso ou contacte a nossa equipa de apoio.</p>',
            ],
        ];

        foreach ($posts as $id => $post) {
            $done = $this->translateRow('blogs', $id, 'title', $post['en'], [
                'title' => $post['title'], 'slug' => $post['slug'], 'details' => $post['details'],
            ]);

            if ($done && isset($post['meta'])) {
                DB::table('metas')->where('page_name', $post['en'])
                    ->update(array_merge(['page_name' => $post['title']], $post['meta']));
            }
        }

        $this->translateRow('metas', 2, 'page_name', 'Image', [
            'page_name' => 'Imagem', 'meta_title' => 'Imagens', 'meta_description' => 'Imagens', 'meta_keyword' => 'imagem, fotografia, png',
        ]);
    }

    // -------------------------------------------------------------- definições

    private function seedSettings(): void
    {
        $earn = 'Monetize your creativity by earning a commission every time your work is downloaded.';
        $earnPt = 'Rentabilize a sua criatividade e ganhe uma comissão sempre que o seu trabalho for descarregado.';
        $lorem = 'Meridian sun strikes the upper surface of the impenetrable foliage of my trees, and but a few stray gleams steal into the inner meridian sun strikes the upper surface of the impenetrable foliage of my trees, and but a few stray gleams steal into the inne';
        $agency = 'As a zaistock Contributor, you always have agency and a voice within the business. Get involved through resolutions, voting, and annual general meetings.';
        $agencyPt = 'Como contribuidor do Stocklocal, tem sempre voz ativa na plataforma e acompanhamento próximo da nossa equipa.';
        $crowded = 'In the crowded space of stock media platforms, Zaistock has carved a unique niche for itself, redefining the way creators access and utilize high-quality assets.';

        // option_key => [valor original em inglês, tradução]
        $settings = [
            'app_name' => ['Zaistock - Free and Premium Stock (Photos, illustration, Video, Audio, icon) Script', 'Stocklocal - Fotografias, Ilustrações, Vídeos, Áudio e Ícones Gratuitos e Premium'],
            'app_copyright' => ['Copyright © 2022-2023 Zaistock | Zainiktheme All Right Reserved.', 'Copyright © ' . date('Y') . ' Stocklocal. Todos os direitos reservados.'],
            'banner_title' => ['Unleash Creativity with  Free & Premium Stock Assets!', 'Liberte a sua criatividade com recursos gratuitos e premium!'],
            'featured_gallery_title' => ['Zaistock Exclusive', 'Exclusivos Stocklocal'],
            'featured_gallery_subtitle' => ['Featured Gallery', 'Galeria em destaque'],
            'most_download_title' => ['Zaistock Contest', 'Mais descarregados'],
            'most_download_subtitle' => ['Todays Most Downloading Items', 'Os recursos mais descarregados de hoje'],
            'most_favourite_title' => ['Top Favourite Items', 'Os mais favoritos'],
            'most_favourite_subtitle' => ['Todays Most Favourite Items', 'Os recursos favoritos de hoje'],
            'newsletter_title' => ['Subscribe Newsletter', 'Subscreva a nossa newsletter'],
            'newsletter_subtitle' => ['labore atque expedita error sit enim officiis adipi similique esse hic inventore vel quam, ducimus optio sam exercitationem tempora', 'Receba novidades, coleções em destaque e ofertas exclusivas no seu e-mail.'],
            'sign_up_left_text_title' => ['Welcome to Zaistock!', 'Bem-vindo ao Stocklocal!'],
            'sign_up_left_text_subtitle' => ['Add a few clicks and move the world', 'Com poucos cliques, dê vida às suas ideias'],
            'forgot_title' => ['Forgot Password?hhbnmb', 'Esqueceu-se da palavra-passe?'],
            'forgot_subtitle' => ['Add a few clicks and move the world', 'Indique o seu e-mail e enviaremos as instruções para a redefinir'],
            'forgot_btn_name' => ['Send Reset Instructions', 'Enviar instruções'],
            'why_us_title' => ['Why Choose Us?', 'Porquê escolher-nos?'],
            'why_us_subtitle' => ['Experience unmatched quality, variety, and creativity all in one platform.', 'Qualidade, variedade e criatividade, tudo numa só plataforma.'],
            'testimonial_title' => ['People’s Observation', 'O que dizem de nós'],
            'testimonial_subtitle' => ['See what creators love about Zaistock through their own words.', 'Veja, nas palavras dos próprios criadores, o que mais gostam no Stocklocal.'],
            'blog_title' => ['Creative Blog', 'Blog criativo'],
            'blog_subtitle' => ['Our Latest Posts', 'As nossas publicações mais recentes'],
            'contributor_first_portion_title' => ['Get Paid Properly by Cooperative Community', 'Seja bem remunerado pelo seu trabalho'],
            'contributor_first_portion_subtitle' => ['As the original stock content site created by creatives for creatives, we get you. You need unique images and videos that connect with your audienc', 'Uma plataforma criada por criativos, para criativos. Partilhe imagens e vídeos únicos que se ligam ao seu público.'],
            'contributor_first_portion_icon_title' => ['Get Paid Properly by Cooperative Community.', 'Seja bem remunerado pelo seu trabalho.'],
            'contributor_first_portion_first_para_title' => ['Earn Revenue', 'Gere rendimento'],
            'contributor_first_portion_first_para_subtitle' => [$earn, $earnPt],
            'contributor_first_portion_second_para_title' => ['Earn Revenue', 'Alcance mais clientes'],
            'contributor_first_portion_second_para_subtitle' => [$earn, 'Mostre o seu portefólio a milhares de pessoas e empresas à procura de conteúdo.'],
            'contributor_second_portion_title' => ['Earn Revenue', 'Gere rendimento'],
            'contributor_second_portion_subtitle' => [$earn, $earnPt],
            'contributor_second_portion_icon_title' => ['Get paid Properly', 'Remuneração justa'],
            'contributor_second_portion_first_para_title' => ['Loyality', 'Fidelidade'],
            'contributor_second_portion_first_para_subtitle' => [$lorem, 'Valorizamos quem cresce connosco: os contribuidores mais ativos ganham mais visibilidade na plataforma.'],
            'contributor_second_portion_second_para_title' => ['Fair pay', 'Pagamento justo'],
            'contributor_second_portion_second_para_subtitle' => [$lorem . 'r', 'Comissões transparentes em cada venda, com levantamentos simples a partir da sua carteira.'],
            'contributor_third_portion_title' => ['Cooperative & Skillfull Coummunity.', 'Uma comunidade colaborativa e talentosa.'],
            'contributor_third_portion_subtitle' => [$agency, $agencyPt],
            'contributor_fourth_portion_title' => ['Dedicated Support & Ditermination.', 'Apoio dedicado.'],
            'contributor_fourth_portion_subtitle' => [$agency, 'A nossa equipa está disponível para o ajudar a publicar, vender e crescer na plataforma.'],
            'team_member_title' => ['Team Members', 'A nossa equipa'],
            'team_member_subtitle' => ['Experience unmatched quality, variety, and creativity all in one platform.', 'As pessoas por trás do Stocklocal.'],
            'gallery_area_title' => ['Authentic stock Items and footage with no filler', 'Imagens e vídeos autênticos, sem enchimento'],
            'gallery_area_footer' => ['Zaistock is an art-forward, royalty-free stock photo + video agency that makes discovering unique, beautifully authentic imagery effortless. Founded as a cooperative, everything we do is a bold celebration of art.', 'O Stocklocal é um banco de fotografias e vídeos livres de royalties que torna fácil descobrir imagens únicas e autênticas. Tudo o que fazemos é uma celebração da criatividade.'],
            'contact_us_description' => ['Strikes the upper surface of the impenetrable foliage of my trees, and but a few stray gleams steal about the human', 'Tem alguma dúvida ou sugestão? Envie-nos uma mensagem e responderemos o mais breve possível.'],
            'product_use_option' => [
                '[{"id":1,"name":"Free for commercial use"},{"id":2,"name":"Free for personal use"},{"id":3,"name":"Editor use only"},{"id":4,"name":"Use only on websites"}]',
                json_encode([
                    ['id' => 1, 'name' => 'Gratuito para uso comercial'],
                    ['id' => 2, 'name' => 'Gratuito para uso pessoal'],
                    ['id' => 3, 'name' => 'Apenas uso editorial'],
                    ['id' => 4, 'name' => 'Apenas para uso em websites'],
                ], JSON_UNESCAPED_UNICODE),
            ],
            'editor_choice_title' => ['Editor’s Choice', 'Escolhas do editor'],
            'editor_choice_description' => ['Handpicked premium assets, curated to inspire your next project.', 'Recursos premium selecionados à mão para inspirar o seu próximo projeto.'],
            'trending_collection_title' => ['Trending Collections This Week', 'Coleções em tendência esta semana'],
            'trending_collection_description' => ['Discover the most popular images captivating creators this week.', 'Descubra as imagens mais populares entre os criadores esta semana.'],
            'latest_collections_title' => ['Latest Collections', 'Coleções mais recentes'],
            'latest_collections_description' => ['Freshly added images to keep your designs ahead of the curve.', 'Imagens acabadas de chegar para manter os seus designs sempre atuais.'],
            'contributor_title' => ['Empower Creators Worldwide, Join  Zaistock as a Contributor.', 'Torne-se contribuidor do Stocklocal e dê valor ao seu talento.'],
            'contributor_description' => ['Turn your talent into income by sharing your work with millions of creators globally.', 'Transforme o seu talento em rendimento partilhando o seu trabalho com criadores e empresas.'],
            'plan_title' => ['Affordable Plans,  Infinite Creativity.', 'Planos acessíveis, criatividade sem limites.'],
            'plan_subtitle' => [$crowded . ' From its diverse collection to its user-friendly features', 'Escolha o plano que melhor se adapta a si e tenha acesso a recursos de alta qualidade para todos os seus projetos.'],
            'top_area_title' => ['Discover the  Zaistock Difference.', 'Descubra a diferença Stocklocal.'],
            'top_area_subtitle' => [$crowded . ' From its diverse collection to its user-friendly features, Zaistock is setting new benchmarks.', 'O Stocklocal reúne fotografias, vídeos, ilustrações, ícones e sons de alta qualidade, com conteúdo autêntico e local, numa plataforma simples de usar.'],
            'about_us_description' => ['Zaistock is where creativity meets opportunity, empowering creators with unparalleled access to premium-quality assets for every vision and project.', 'O Stocklocal é onde a criatividade encontra oportunidade: damos aos criadores acesso a recursos de qualidade para cada ideia e cada projeto.'],
            'about_us_point1_title' => ['Unlimited Creative Potential', 'Potencial criativo ilimitado'],
            'about_us_point1_description' => ['Gain Access to Thousands of Premium-Quality Assets, Providing You with the Tools and Inspiration Needed to Bring Your Ideas to Life and Elevate Every Project You Work On.', 'Aceda a milhares de recursos de qualidade, com as ferramentas e a inspiração de que precisa para dar vida às suas ideias e elevar cada projeto.'],
            'about_us_point2_title' => ['Empowering Your Projects', 'Força para os seus projetos'],
            'about_us_point2_description' => ['Fuel Your Creativity with an Extensive Collection of High-Quality Resources Designed to Bring Every Vision to Life, No Matter the Project or Style.', 'Alimente a sua criatividade com uma vasta coleção de recursos de alta qualidade, seja qual for o projeto ou o estilo.'],
            'trusted_section_title' => ['Trusted by the industry', 'A confiança de quem cria'],
            'assets_type_title' => ['Assets By Category', 'Recursos por categoria'],
            'footer_news_letter_title' => ['Subscribe Newsletter', 'Subscreva a nossa newsletter'],
            'footer_news_letter_description' => ['Stay updated with the latest trends and exclusive offers—subscribe now!', 'Fique a par das últimas tendências e ofertas exclusivas. Subscreva já!'],
            'cookie_consent_text' => ['Accept Cookie', 'Este website utiliza cookies para melhorar a sua experiência. Ao continuar, aceita a nossa política de cookies.'],
            'MAIL_FROM_NAME' => ['Laravel', 'Stocklocal'],
        ];

        foreach ($settings as $key => [$en, $pt]) {
            $current = DB::table('settings')->where('option_key', $key)->value('option_value');
            $stillEnglish = $key === 'app_copyright' && $current && preg_match('/all rights? reserved/i', $current);
            if ($stillEnglish || $this->shouldTranslate($current, $en)) {
                DB::table('settings')->updateOrInsert(['option_key' => $key], ['option_value' => $pt, 'updated_at' => now()]);
                $this->stats['traduzidos']++;
            } else {
                $this->stats['mantidos']++;
            }
        }
    }

    // ---------------------------------------------------------------- catálogo

    private function seedCatalog(): void
    {
        // Só o nome é traduzido; os slugs dos produtos mantêm-se (usados em URLs e no SiteAssetsSeeder).
        $types = [1 => ['Images', 'Imagens'], 2 => ['Illustration', 'Ilustrações'], 3 => ['Icon', 'Ícones'], 4 => ['Video', 'Vídeos'], 5 => ['Sound', 'Sons']];
        foreach ($types as $id => [$en, $pt]) {
            $this->translateRow('product_types', $id, 'name', $en, ['name' => $pt]);
        }

        $categories = [
            1 => ['Image', 'Imagem'], 2 => ['Illustration', 'Ilustração'], 3 => ['Icon', 'Ícone'],
            4 => ['Social Icon', 'Ícones sociais'], 5 => ['Digital Marketing', 'Marketing digital'],
            6 => ['Art', 'Arte'], 7 => ['Nature', 'Natureza'], 8 => ['Health & Wellness', 'Saúde e bem-estar'],
            9 => ['Natural Sound', 'Sons da natureza'], 10 => ['Animation', 'Animação'],
        ];
        foreach ($categories as $id => [$en, $pt]) {
            $this->translateRow('product_categories', $id, 'name', $en, ['name' => $pt]);
        }

        $this->translateRow('contact_us_topics', 1, 'name', 'Product Information', ['name' => 'Informações sobre produtos']);
        $this->translateRow('contact_us_topics', 2, 'name', 'Pricing Rate', ['name' => 'Preços e planos']);

        $sources = [1 => ['Facebook', 'Facebook'], 2 => ['Google', 'Google'], 3 => ['Online', 'Internet'], 4 => ['Other', 'Outro']];
        foreach ($sources as $id => [$en, $pt]) {
            if ($en !== $pt) {
                $this->translateRow('sources', $id, 'name', $en, ['name' => $pt]);
            }
        }
    }

    // ------------------------------------------- equipa, testemunhos, porquê nós

    private function seedPeople(): void
    {
        $this->translateRow('team_members', 2, 'designation', 'Founder', ['designation' => 'Fundador(a)']);
        $this->translateRow('team_members', 3, 'designation', 'CEO', ['designation' => 'Diretor(a) Executivo(a)']);

        foreach (range(1, 5) as $id) {
            $this->translateRow('testimonials', $id, 'quote', '"Amazing variety and time-saving collections!"', [
                'designation' => 'Empresário(a)',
                'quote'       => '"Uma variedade incrível e coleções que me poupam imenso tempo!"',
            ]);
        }

        $points = [
            1 => ['Powerful Search', 'Pesquisa poderosa'],
            2 => ['Affordable Price', 'Preços acessíveis'],
            3 => ['Worry Free License', 'Licenças sem complicações'],
            4 => ['$56.000 Transaction', '56.000 $ em transações'],
            5 => ['1.6K Total Users', '1,6 mil utilizadores'],
            6 => ['10K+ Total Product', '+10 mil produtos'],
            7 => ['6K Downloads', '6 mil descargas'],
        ];
        foreach ($points as $id => [$en, $pt]) {
            $this->translateRow('why_us_points', $id, 'title', $en, ['title' => $pt]);
        }

        foreach (range(1, 5) as $id) {
            $this->translateRow('trusted_brands', $id, 'title', 'Company', ['title' => 'Empresa']);
        }
    }

    // ---------------------------------------------------------------- políticas

    /**
     * NOTA: textos-base genéricos para substituir o "lorem ipsum" do demo.
     * Devem ser revistos por um jurista antes de o website entrar em produção.
     */
    private function seedPolicies(): void
    {
        $policies = [
            TERMS_AND_CONDITION => '<h3>Termos e Condições</h3>'
                . '<p>Ao aceder e utilizar o Stocklocal, aceita os presentes Termos e Condições. Se não concordar com algum dos termos, não deverá utilizar a plataforma.</p>'
                . '<h4>1. Conta de utilizador</h4><p>É responsável pela confidencialidade dos dados de acesso à sua conta e por toda a atividade realizada através dela.</p>'
                . '<h4>2. Licenças de utilização</h4><p>Cada recurso é disponibilizado com a licença indicada na respetiva página. A compra ou descarga concede-lhe o direito de utilização nos termos dessa licença, não a propriedade do conteúdo.</p>'
                . '<h4>3. Contribuidores</h4><p>Os contribuidores garantem que detêm os direitos sobre o conteúdo que publicam e autorizam o Stocklocal a comercializá-lo nos termos acordados.</p>'
                . '<h4>4. Pagamentos</h4><p>Os preços, planos e comissões em vigor são os apresentados na plataforma no momento da compra.</p>'
                . '<h4>5. Alterações aos termos</h4><p>O Stocklocal pode atualizar estes termos a qualquer momento. As alterações entram em vigor a partir da sua publicação nesta página.</p>',
            PRIVACY_POLICY => '<h3>Política de Privacidade</h3>'
                . '<p>O Stocklocal respeita a sua privacidade. Esta política explica que dados recolhemos e como os utilizamos.</p>'
                . '<h4>1. Dados recolhidos</h4><p>Recolhemos os dados que nos fornece ao criar conta, comprar ou contactar-nos (nome, e-mail, contacto telefónico) e dados técnicos de utilização da plataforma.</p>'
                . '<h4>2. Finalidade</h4><p>Utilizamos os seus dados para gerir a sua conta, processar pagamentos, prestar apoio e, com o seu consentimento, enviar comunicações.</p>'
                . '<h4>3. Partilha</h4><p>Os seus dados só são partilhados com prestadores de serviços necessários ao funcionamento da plataforma, como os processadores de pagamento.</p>'
                . '<h4>4. Os seus direitos</h4><p>Pode pedir acesso, retificação ou eliminação dos seus dados através dos nossos contactos.</p>',
            COOKIE_POLICY => '<h3>Política de Cookies</h3>'
                . '<p>O Stocklocal utiliza cookies para garantir o bom funcionamento do website, memorizar as suas preferências e analisar a utilização da plataforma.</p>'
                . '<h4>Tipos de cookies</h4><ul><li><strong>Essenciais:</strong> necessários para iniciar sessão e efetuar compras.</li>'
                . '<li><strong>Preferências:</strong> guardam opções como o idioma.</li>'
                . '<li><strong>Análise:</strong> ajudam-nos a perceber como o website é utilizado.</li></ul>'
                . '<p>Pode gerir ou desativar os cookies nas definições do seu navegador.</p>',
        ];

        foreach ($policies as $type => $html) {
            $current = DB::table('policies')->where('type', $type)->value('description');
            if ($this->overwrite || $current === null || trim(strip_tags($current)) === '' || str_contains($current, 'Quisque velit nisi')) {
                DB::table('policies')->updateOrInsert(['type' => $type], ['description' => $html, 'updated_at' => now()]);
                $this->stats['traduzidos']++;
            } else {
                $this->stats['mantidos']++;
            }
        }
    }

    // ------------------------------------------------------------------ helpers

    private function shouldTranslate(?string $current, string $english): bool
    {
        return $this->overwrite || $current === null || trim($current) === ''
            || $this->normalize($current) === $this->normalize($english);
    }

    /** Ignora a troca de marca Zaistock → Stocklocal (e Zainiktheme) e diferenças de maiúsculas/espaços. */
    private function normalize(string $text): string
    {
        $text = str_ireplace(['zaistock', 'zainiktheme'], 'stocklocal', $text);
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($text)));
    }

    /** Atualiza uma linha se o campo de controlo ainda tiver o valor original em inglês. */
    private function translateRow(string $table, int $id, string $column, string $english, array $values): bool
    {
        if (!Schema::hasTable($table)) {
            return false;
        }
        $current = DB::table($table)->where('id', $id)->value($column);
        if ($current === null) {
            return false; // linha não existe
        }
        if (!$this->shouldTranslate($current, $english)) {
            $this->stats['mantidos']++;
            return false;
        }
        DB::table($table)->where('id', $id)->update($values + ['updated_at' => now()]);
        $this->stats['traduzidos']++;
        return true;
    }
}
