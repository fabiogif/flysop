@extends('site.layouts.app')

@section('title', 'CIOP: Central Inteligente de Ocorrências Públicas')

@section('content')
    {{-- Hero: uma composição, brand em primeiro plano --}}
    <section id="home" class="ciop-hero" aria-labelledby="hero-title">
        <div class="ciop-hero-media" aria-hidden="true">
            <img src="{{ asset('images/landing/geo-1.jpg') }}" alt="" class="ciop-hero-img" width="1920" height="1080" fetchpriority="high">
            <div class="ciop-hero-veil"></div>
        </div>
        <div class="container">
            <div class="ciop-hero-content">
            <h1 id="hero-title" class="ciop-hero-title">
                Operação pública com visão em tempo real
            </h1>
            <p class="ciop-hero-lead">
                Registre, despache e acompanhe ocorrências com mapa, protocolo e painel do agente em campo.
            </p>
            <div class="ciop-hero-cta">
                <a class="ciop-btn ciop-btn-solid" href="{{ route('login') }}">Acessar</a>
                <a class="ciop-btn ciop-btn-ghost" href="#recursos">Ver recursos</a>
            </div>
            </div>
        </div>
    </section>

    {{-- Paralaxe: obras / ocorrências públicas --}}
    @if ($announcements->isNotEmpty())
        <section id="informativos" class="ciop-section" aria-labelledby="informativos-title">
            <div class="container">
                <header class="ciop-section-head reveal">
                    <h2 id="informativos-title">Informativos</h2>
                    <p>Avisos publicados pelos órgãos da prefeitura.</p>
                </header>

                <div class="ciop-feature-grid">
                    @foreach ($announcements as $announcement)
                        <article class="ciop-feature reveal">
                            <h3>{{ $announcement->title }}</h3>
                            <p class="ciop-announcement-meta">
                                {{ $announcement->issuing->name ?? '' }}
                                @if ($announcement->published_at)
                                    · <time datetime="{{ $announcement->published_at->toDateString() }}">{{ $announcement->published_at->format('d/m/Y') }}</time>
                                @endif
                            </p>
                            @if (mb_strlen($announcement->body) > 280)
                                <p>{{ \Illuminate\Support\Str::limit($announcement->body, 280) }}</p>
                                <details>
                                    <summary>Ler informativo completo</summary>
                                    <p class="ciop-announcement-body">{{ $announcement->body }}</p>
                                </details>
                            @else
                                <p class="ciop-announcement-body">{{ $announcement->body }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section id="obras" class="ciop-obras" aria-labelledby="obras-title">
        <div class="ciop-obras-copy">
            <h2 id="obras-title">Buracos, alagamentos e demandas da prefeitura</h2>
            <p>
                Registre e acompanhe ocorrências típicas de órgãos públicos: vias danificadas,
                alagamentos, reparos e outras solicitações da população.
            </p>
        </div>
        <div class="ciop-obras-visual" role="img" aria-label="Ilustração de ocorrências urbanas em vias e bairros" style="background-image: url('{{ asset('images/landing/obras-ilustracao.png') }}')"></div>
    </section>

    <section id="recursos" class="ciop-section" aria-labelledby="recursos-title">
        <div class="container">
            <header class="ciop-section-head">
                <h2 id="recursos-title">Recursos da aplicação</h2>
                <p>O que a central usa para abrir, priorizar, despachar e concluir ocorrências.</p>
            </header>

            <div class="ciop-groups">
                <div class="ciop-group">
                    <h3>Registro</h3>
                    <ul>
                        <li>
                            <strong>Protocolo e prioridades</strong>
                            <span>Cada ocorrência recebe protocolo, classificação e prioridade para triagem objetiva.</span>
                        </li>
                        <li>
                            <strong>Mapa e geolocalização</strong>
                            <span>Endereço e coordenadas no mapa operacional para orientar o deslocamento das equipes.</span>
                        </li>
                        <li>
                            <strong>Histórico de status</strong>
                            <span>Linha do tempo com mudanças de status, responsável e contexto de cada etapa.</span>
                        </li>
                        <li>
                            <strong>Equipes e departamentos</strong>
                            <span>Organize órgãos, departamentos e equipes para distribuir o atendimento com clareza.</span>
                        </li>
                    </ul>
                </div>
                <div class="ciop-group">
                    <h3>Campo</h3>
                    <ul>
                        <li>
                            <strong>Painel do agente</strong>
                            <span>Aceite, rejeição, atualização de status e envio de posição GPS em tempo real.</span>
                        </li>
                        <li>
                            <strong>Notificações internas</strong>
                            <span>Alertas de atribuição, mudança de status e SLA para quem precisa agir agora.</span>
                        </li>
                        <li>
                            <strong>Convite de membros</strong>
                            <span>Inclua a equipe por e-mail, com cargo inicial e aceite seguro do convite.</span>
                        </li>
                    </ul>
                </div>
                <div class="ciop-group">
                    <h3>Controle</h3>
                    <ul>
                        <li>
                            <strong>Perfis e permissões</strong>
                            <span>Controle de acesso: administrador, supervisor, atendente e agente de campo.</span>
                        </li>
                        <li>
                            <strong>Dashboard operacional</strong>
                            <span>Indicadores, ocorrências recentes e visão consolidada para decisões rápidas.</span>
                        </li>
                        <li>
                            <strong>Auditoria</strong>
                            <span>Registro de logins, convites, mudanças de cargo e ações administrativas sensíveis.</span>
                        </li>
                        <li>
                            <strong>Multi-organização</strong>
                            <span>Cada organização gerencia usuários, identidade e configurações da própria central.</span>
                        </li>
                        <li>
                            <strong>API e canais</strong>
                            <span>Integração por API para consulta e operação conectada a sistemas externos.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section id="mapa" class="ciop-section ciop-scenes" aria-labelledby="mapa-title">
        <div class="container">
            <header class="ciop-section-head">
                <h2 id="mapa-title">Mapa no celular, bairros e cidades</h2>
                <p>A ocorrência no celular, no bairro e na cidade, com coordenada para a equipe.</p>
            </header>
            <div class="ciop-scene-grid">
                <figure class="ciop-scene">
                    <img src="{{ asset('images/landing/obras-1.jpg') }}" alt="Reparo de buraco em via pública com compactação de asfalto" width="960" height="640" loading="lazy">
                    <figcaption>Reparo de buraco em via pública</figcaption>
                </figure>
                <figure class="ciop-scene">
                    <img src="{{ asset('images/landing/geo-2.jpg') }}" alt="Mapa rodoviário de bairros e cidades" width="960" height="640" loading="lazy">
                    <figcaption>Mapa de bairros e cidades</figcaption>
                </figure>
                <figure class="ciop-scene">
                    <img src="{{ asset('images/landing/obras-2.jpg') }}" alt="Rua alagada com veículos e infraestrutura urbana" width="960" height="640" loading="lazy">
                    <figcaption>Alagamento em via urbana</figcaption>
                </figure>
                <figure class="ciop-scene">
                    <img src="{{ asset('images/landing/geo-3.jpg') }}" alt="Smartphone no painel do carro com rota no mapa" width="960" height="640" loading="lazy">
                    <figcaption>GPS móvel em deslocamento</figcaption>
                </figure>
                <figure class="ciop-scene">
                    <img src="{{ asset('images/landing/obras-3.jpg') }}" alt="Asfalto rachado e remendos em via pública" width="960" height="640" loading="lazy">
                    <figcaption>Via danificada, ocorrência de pavimento</figcaption>
                </figure>
                <figure class="ciop-scene">
                    <img src="{{ asset('images/landing/geo-1.jpg') }}" alt="Celular com mapa de navegação GPS" width="960" height="640" loading="lazy">
                    <figcaption>Mapa de navegação no celular</figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- Fluxo --}}
    <section id="fluxo" class="ciop-section ciop-section-alt" aria-labelledby="fluxo-title">
        <div class="container">
            <header class="ciop-section-head reveal">
                <h2 id="fluxo-title">Como funciona</h2>
                <p>Do registro ao fechamento, em um fluxo contínuo.</p>
            </header>
            <ol class="ciop-flow reveal">
                <li>
                    <strong>Abertura</strong>
                    <span>Cadastro com endereço, tipo e prioridade</span>
                </li>
                <li>
                    <strong>Triagem</strong>
                    <span>Classificação e definição de urgência</span>
                </li>
                <li>
                    <strong>Despacho</strong>
                    <span>Atribuição a equipe ou agente</span>
                </li>
                <li>
                    <strong>Campo</strong>
                    <span>GPS, status e evidências no deslocamento</span>
                </li>
                <li>
                    <strong>Conclusão</strong>
                    <span>Histórico, auditoria e indicadores</span>
                </li>
            </ol>
        </div>
    </section>

    {{-- Para quem --}}
    <section id="para-quem" class="ciop-section" aria-labelledby="para-quem-title">
        <div class="container">
            <header class="ciop-section-head reveal">
                <h2 id="para-quem-title">Para quem é o CIOP</h2>
                <p>Perfis alinhados à operação de ocorrências públicas.</p>
            </header>
            <div class="ciop-roles">
                <div class="ciop-role reveal">
                    <h3>Gestão e administração</h3>
                    <p>Configura usuários, prioridades, órgãos e acompanha a operação no dashboard.</p>
                </div>
                <div class="ciop-role reveal">
                    <h3>Central / supervisão</h3>
                    <p>Triagem, despacho, SLA e visão do mapa com equipes em campo.</p>
                </div>
                <div class="ciop-role reveal">
                    <h3>Agente de campo</h3>
                    <p>Recebe ocorrências, atualiza status e compartilha posição durante o atendimento.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- CTA final --}}
    <section class="ciop-cta-band" aria-labelledby="cta-title">
        <div class="container ciop-cta-inner reveal">
            <h2 id="cta-title">Pronto para operar com o CIOP?</h2>
            <p>Entre com sua conta e use o painel da central agora.</p>
            <a href="{{ route('login') }}" class="ciop-btn ciop-btn-solid">Acessar</a>
        </div>
    </section>
@endsection
