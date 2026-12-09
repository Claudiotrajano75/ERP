@php
    $configuracaoSuperGlobal = \App\Models\ConfiguracaoSuper::first();
    $logoUrlGlobal = $configuracaoSuperGlobal ? $configuracaoSuperGlobal->logo_url : '/logo.jpg';
@endphp
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="shortcut icon" href="{{ $logoUrlGlobal }}">

    <!-- PWA Settings -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="ERP Web">
    <link rel="apple-touch-icon" href="/icons/icon.svg">
    <link href="/assets/vendor/fullcalendar/main.min.css" rel="stylesheet" type="text/css" />
    <link href="/assets/vendor/select2/css/select2.min.css" rel="stylesheet" type="text/css" />
    <link href="/assets/vendor/daterangepicker/daterangepicker.css" rel="stylesheet" type="text/css" />
    <link href="/assets/vendor/bootstrap-touchspin/jquery.bootstrap-touchspin.min.css" rel="stylesheet"
        type="text/css" />
    <link href="/assets/vendor/admin-resources/jquery.vectormap/jquery-jvectormap-1.2.2.css">
    <link href="/assets/vendor/flatpickr/flatpickr.min.css" rel="stylesheet" type="text/css" />

    <script rel="stylesheet" src="/assets/js/config.js"></script>
    <link href="/assets/css/app.css" rel="stylesheet" type="text/css" id="app-style" />
    <link href="/assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" type="text/css" href="/assets/css/toastr.min.css">
    <link rel="stylesheet" type="text/css" href="/css/style.css?v={{ time() }}">
    <link rel="stylesheet" type="text/css" href="/css/dashboard-skin.css?v={{ time() }}">

    {{-- <link href="/bs5-tour/css/bs5-intro-tour.css" rel="stylesheet" /> --}}

    <link rel='stylesheet' href='/css/bootstrap-duallistbox.min.css' />

    @yield('css')

    <style>
        /* Regras Críticas de Responsividade Mobile */
        @media (max-width: 991.98px) {
            html, body {
                overflow-x: hidden !important;
                max-width: 100vw !important;
                width: 100% !important;
            }
            .wrapper {
                overflow-x: hidden !important;
                max-width: 100vw !important;
                width: 100% !important;
            }
            .content-page {
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100vw !important;
                min-width: 0 !important;
                padding: 0 !important;
                overflow-x: hidden !important;
            }
            .content-page .content {
                padding: 0 10px 40px !important;
                max-width: 100vw !important;
                box-sizing: border-box !important;
            }
            .leftside-menu {
                position: fixed !important;
                top: 0 !important;
                bottom: 0 !important;
                left: 0 !important;
                width: 285px !important;
                max-width: 85vw !important;
                z-index: 1060 !important;
                transform: translateX(-105%) !important;
                margin-left: 0 !important;
                visibility: hidden !important;
                transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.28s !important;
                box-shadow: none !important;
                background: #ffffff !important;
            }
            html.sidebar-enable .leftside-menu,
            body.sidebar-enable .leftside-menu {
                transform: translateX(0) !important;
                visibility: visible !important;
                box-shadow: 0 0 50px rgba(15, 23, 42, 0.45) !important;
            }
            .button-close-fullsidebar {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                position: absolute !important;
                top: 16px !important;
                right: 14px !important;
                z-index: 1070 !important;
                width: 36px !important;
                height: 36px !important;
                border-radius: 50% !important;
                background: #f1f5f9 !important;
                color: #475569 !important;
                cursor: pointer !important;
                font-size: 20px !important;
            }
            .navbar-custom {
                left: 0 !important;
                margin-left: 0 !important;
                width: 100% !important;
                max-width: 100vw !important;
                padding: 0 8px !important;
            }
            .navbar-custom .logo-topbar a.logo-light,
            .navbar-custom .logo-topbar .logo-sm {
                display: none !important;
            }
            .navbar-custom .logo-topbar a.logo-dark {
                display: inline-flex !important;
                align-items: center !important;
            }
        }

        /* Ajuste do tamanho da logo no sidebar esquerdo */
        .leftside-menu .logo {
            height: 105px !important;
            line-height: normal !important;
            padding: 8px 14px !important;
            background: #fff !important;
            position: sticky !important;
            top: 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .leftside-menu .logo.logo-light {
            display: none !important;
        }
        html[data-menu-color=brand] .leftside-menu .logo.logo-light,
        html[data-menu-color=dark] .leftside-menu .logo.logo-light,
        html[data-bs-theme=dark] .leftside-menu .logo.logo-light {
            display: flex !important;
        }
        html[data-menu-color=brand] .leftside-menu .logo.logo-dark,
        html[data-menu-color=dark] .leftside-menu .logo.logo-dark,
        html[data-bs-theme=dark] .leftside-menu .logo.logo-dark {
            display: none !important;
        }

        .leftside-menu .logo span.logo-lg {
            width: 100% !important;
            height: 100% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .leftside-menu .logo img {
            height: auto !important;
            max-height: 88px !important;
            width: auto !important;
            max-width: 100% !important;
            object-fit: contain !important;
            position: static !important;
            transform: none !important;
        }

        html[data-sidenav-size=condensed] .leftside-menu .logo,
        html[data-sidenav-size=sm-hover] .leftside-menu:not(:hover) .logo {
            padding: 8px 6px !important;
        }
        html[data-sidenav-size=condensed] .leftside-menu .logo span.logo-lg,
        html[data-sidenav-size=sm-hover] .leftside-menu:not(:hover) .logo span.logo-lg {
            display: none !important;
        }
        html[data-sidenav-size=condensed] .leftside-menu .logo span.logo-sm,
        html[data-sidenav-size=sm-hover] .leftside-menu:not(:hover) .logo span.logo-sm {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        html[data-sidenav-size=condensed] .leftside-menu .logo img,
        html[data-sidenav-size=sm-hover] .leftside-menu:not(:hover) .logo img {
            max-height: 40px !important;
        }

        /* Ajuste do tamanho da logo no topbar (desktop vs mobile) */
        @media (min-width: 992px) {
            .navbar-custom .logo-topbar {
                display: none !important;
            }
        }
        @media (max-width: 991.98px) {
            .navbar-custom .logo-topbar {
                height: 54px !important;
                line-height: normal !important;
                padding: 0 6px !important;
                width: auto !important;
                max-width: 165px !important;
                background: transparent !important;
                position: relative !important;
                display: inline-flex !important;
                align-items: center !important;
            }

            .navbar-custom .logo-topbar img {
                height: auto !important;
                max-height: 46px !important;
                width: auto !important;
                max-width: 100% !important;
                object-fit: contain !important;
                position: static !important;
                transform: none !important;
            }
        }

        /* ─── Efeito Moderno & Deslocamento nos Sub-menus da Sidebar ─── */
        .side-nav .side-nav-second-level li a,
        .side-nav .side-nav-third-level li a,
        .side-nav .side-nav-forth-level li a {
            position: relative;
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 6px;
        }

        .side-nav .side-nav-second-level li a:hover,
        .side-nav .side-nav-third-level li a:hover,
        .side-nav .side-nav-forth-level li a:hover {
            transform: translateX(6px);
            color: #3b82f6 !important;
            background-color: rgba(59, 130, 246, 0.07) !important;
            font-weight: 600;
        }

        /* Animação suave para o marcador/dot do submenu */
        .side-nav .side-nav-second-level li a::before,
        .side-nav .side-nav-third-level li a::before,
        .side-nav .side-nav-forth-level li a::before {
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ─── Botão PDV Elegante e Moderno ─── */
        .btn-top-pdv-modern {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #2563eb 100%);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 10px;
            padding: 5px 14px 5px 7px;
            color: #ffffff !important;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none !important;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.32);
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
            position: relative;
            overflow: hidden;
        }

        .btn-top-pdv-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 60%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-top-pdv-modern:hover::before {
            left: 140%;
        }

        .btn-top-pdv-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 22px rgba(37, 99, 235, 0.45);
            color: #ffffff !important;
        }

        .btn-top-pdv-modern .pdv-icon-badge {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.22);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: #ffffff;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.2);
            transition: transform 0.22s ease;
            flex-shrink: 0;
        }

        .btn-top-pdv-modern:hover .pdv-icon-badge {
            transform: scale(1.1) rotate(-4deg);
            background: rgba(255, 255, 255, 0.32);
        }

        .btn-top-pdv-modern .pdv-text {
            letter-spacing: -0.2px;
            font-weight: 700;
        }

        .btn-top-pdv-modern .pdv-arrow {
            font-size: 15px;
            opacity: 0.7;
            margin-left: -2px;
            transition: transform 0.2s ease, opacity 0.2s ease;
        }

        .btn-top-pdv-modern:hover .pdv-arrow {
            transform: translateX(3px);
            opacity: 1;
        }

        /* ─── Botão Central de Ajuda Elegante no Topbar ─── */
        .btn-top-central-ajuda {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: linear-gradient(135deg, #4338ca 0%, #6366f1 50%, #4f46e5 100%);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 10px;
            padding: 5px 13px 5px 7px;
            color: #ffffff !important;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none !important;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.35);
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
            position: relative;
            overflow: hidden;
        }

        .btn-top-central-ajuda::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 60%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.5s ease;
        }

        .btn-top-central-ajuda:hover::before {
            left: 140%;
        }

        .btn-top-central-ajuda:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 22px rgba(79, 70, 229, 0.5);
            color: #ffffff !important;
        }

        .btn-top-central-ajuda .ajuda-icon-badge {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.22);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: #ffffff;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.2);
            transition: transform 0.22s ease;
            flex-shrink: 0;
        }

        .btn-top-central-ajuda:hover .ajuda-icon-badge {
            transform: scale(1.1) rotate(-4deg);
            background: rgba(255, 255, 255, 0.32);
        }

        .btn-top-central-ajuda .ajuda-text {
            letter-spacing: -0.2px;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .btn-top-central-ajuda .ajuda-text {
                display: none;
            }
            .btn-top-central-ajuda {
                padding: 5px 7px;
            }
        }
    </style>
</head>

<body>

    <div class="loader"></div>
    @if (isset(Auth::user()->empresa->empresa))
        <input type="hidden" value="{{ Auth::user()->empresa->empresa->id }}" id="empresa_id">
    @endif
    <input type="hidden" value="{{ Auth::user()->id }}" id="usuario_id">

    <div class="wrapper">
        <!-- ========== Topbar Start ========== -->
        <div class="navbar-custom">
            <div class="topbar container-fluid">
                <div class="d-flex align-items-center gap-lg-2 gap-1" id="step1">

                    <!-- Topbar Brand Logo -->
                    <div class="logo-topbar">
                        <!-- Logo light -->
                        <a href="/" class="logo-light">
                            <span class="logo-lg">
                                <img src="{{ $logoUrlGlobal }}" alt="logo">
                            </span>
                            <span class="logo-sm">
                                <img src="{{ $logoUrlGlobal }}" alt="small logo">
                            </span>
                        </a>

                        <!-- Logo Dark -->
                        <a href="/" class="logo-dark">
                            <span class="logo-lg">
                                <img src="{{ $logoUrlGlobal }}" alt="dark logo">
                            </span>
                            <span class="logo-sm">
                                <img src="{{ $logoUrlGlobal }}" alt="small logo">
                            </span>
                        </a>
                    </div>

                    <!-- Sidebar Menu Toggle Button -->
                    <button class="button-toggle-menu">
                        <i class="ri-menu-2-fill"></i>
                    </button>
                    <!-- Horizontal Menu Toggle Button -->
                    <button class="navbar-toggle" data-bs-toggle="collapse" data-bs-target="#topnav-menu-content">
                        <div class="lines">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </button>

                    <div class="d-flex align-items-center gap-2 ms-auto">
                        @if (Auth::user()->empresa && !__isContador())
                            @if(Auth::user()->empresa->empresa->ambiente == 2)
                                <span class="env-chip env-homolog d-none d-lg-inline-flex"><i class="ri-circle-fill"></i> HOMOLOGAÇÃO</span>
                            @else
                                <span class="env-chip env-prod d-none d-lg-inline-flex"><i class="ri-circle-fill"></i> PRODUÇÃO</span>
                            @endif
                        @endif

                        @if (Auth::user()->empresa && Auth::user()->empresa->empresa->plano)
                            <span class="plan-chip d-none d-lg-inline-flex">
                                <i class="ri-vip-crown-2-fill"></i>
                                <strong>{{ Auth::user()->empresa->empresa->plano->plano->nome }}</strong>
                                <small>(Expira: {{ __data_pt(Auth::user()->empresa->empresa->plano->data_expiracao, 0) }})</small>
                            </span>

                            <a href="{{ route('upgrade.index') }}" class="btn-top top-upgrade d-none d-lg-inline-flex"><i class="ri-arrow-up-circle-line"></i> Upgrade</a>

                            <button type="button" class="btn-top top-tour d-none" id="click-tour" style="display: none !important;"><i class="ri-compass-3-line"></i> Tour</button>

                            @if (!__isContador() && __isActivePlan(Auth::user()->empresa, 'PDV'))
                                @can('pdv_create')
                                    <a href="{{ route('frontbox.create') }}" class="btn-top-pdv-modern" title="Abrir Frente de Caixa PDV">
                                        <span class="pdv-icon-badge"><i class="ri-shopping-cart-2-fill"></i></span>
                                        <span class="pdv-text d-none d-lg-inline">PDV · Frente de Caixa</span>
                                        <i class="ri-arrow-right-s-line pdv-arrow d-none d-lg-inline"></i>
                                    </a>
                                @endcan
                            @endif
                        @endif

                        <!-- Botão Central de Ajuda Visível para Todas as Empresas -->
                        <a href="{{ route('central-ajuda.index') }}" class="btn-top-central-ajuda d-none d-lg-inline-flex" title="Central de Ajuda · Vídeos Tutoriais">
                            <span class="ajuda-icon-badge"><i class="ri-video-chat-line"></i></span>
                            <span class="ajuda-text">Central de Ajuda</span>
                        </a>
                    </div>

                </div><!-- /step1 -->


                <ul class="topbar-menu d-flex align-items-center gap-2">
                    <!-- inicio alertas -->
                    <li class="dropdown notification-list">
                        <a class="nav-link dropdown-toggle arrow-none" data-bs-toggle="dropdown" href="#" role="button"
                            aria-haspopup="false" aria-expanded="false">
                            <i class="ri-notification-3-fill fs-22"></i>
                            <div class="spinner-border spinner-border-sm text-danger" role="status">
                                <span class="visually-hidden"></span>
                            </div>
                            <span class="noti-icon-badge d-none"></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end dropdown-menu-animated dropdown-lg py-0" style="">
                            <div class="p-2 border-top-0 border-start-0 border-end-0 border-dashed border">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <h6 class="m-0 fs-16 fw-medium"> Notificações</h6>
                                    </div>
                                    <div class="col-auto">
                                        <a href="{{ route('notificacao.clear-all') }}"
                                            class="text-dark text-decoration-underline">
                                            <small>Limpar tudo</small>
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div style="max-height: 300px;" data-simplebar="init">
                                <div class="simplebar-wrapper" style="margin: 0px;">
                                    <div class="simplebar-height-auto-observer-wrapper">
                                        <div class="simplebar-height-auto-observer"></div>
                                    </div>
                                    <div class="simplebar-mask">
                                        <div class="simplebar-offset" style="right: 0px; bottom: 0px;">
                                            <div class="simplebar-content-wrapper" tabindex="0" role="region"
                                                aria-label="scrollable content"
                                                style="height: auto; overflow: hidden scroll;">
                                                <div class="simplebar-content alertas-main" style="padding: 0px;">


                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="simplebar-placeholder" style="width: auto; height: 432px;"></div>
                                </div>
                                <div class="simplebar-track simplebar-horizontal" style="visibility: hidden;">
                                    <div class="simplebar-scrollbar" style="width: 0px; display: none;"></div>
                                </div>
                                <div class="simplebar-track simplebar-vertical" style="visibility: visible;">
                                    <div class="simplebar-scrollbar"
                                        style="height: 208px; transform: translate3d(0px, 0px, 0px); display: block;">
                                    </div>
                                </div>
                            </div>


                        </div>
                    </li>

                    <li class="d-none d-sm-inline-block" id="step2">
                        <div class="nav-link" id="light-dark-mode">
                            <i class="ri-moon-fill fs-22"></i>
                        </div>
                    </li>

                    <li class="d-none d-md-inline-block">
                        <a class="nav-link" href="" data-toggle="fullscreen">
                            <i class="ri-fullscreen-line fs-22"></i>
                        </a>
                    </li>

                    <!-- Perfil do Usuário / Empresa -->
                    <li class="dropdown me-md-2" id="step3">
                        <a class="nav-link dropdown-toggle arrow-none nav-user custom-nav-user" data-bs-toggle="dropdown" href="#"
                            role="button" aria-haspopup="false" aria-expanded="false">
                            <span class="account-user-avatar">
                                @if (Auth::user()->imagem != null)
                                    <img src="{{ Auth::user()->img }}" class="rounded-circle user-avatar-img">
                                @else
                                    <img src="/assets/images/users/avatar-4.jpg" alt="user-image" class="rounded-circle user-avatar-img">
                                @endif
                            </span>
                            <div class="d-none d-lg-flex flex-column text-start">
                                <span class="user-name-text">{{ Auth::user()->name }}</span>
                                <span class="user-role-text">{{ Auth::user()->tipo ?? 'Usuário' }}</span>
                            </div>
                            <i class="ri-arrow-down-s-line d-none d-lg-inline-block user-chevron"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end dropdown-menu-animated profile-dropdown custom-profile-dropdown">
                            <!-- Cabeçalho do Perfil -->
                            <div class="profile-dropdown-header">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="account-user-avatar">
                                        @if (Auth::user()->imagem != null)
                                            <img src="{{ Auth::user()->img }}" width="38" height="38" class="rounded-circle">
                                        @else
                                            <img src="/assets/images/users/avatar-4.jpg" alt="user-image" width="38" height="38" class="rounded-circle">
                                        @endif
                                    </span>
                                    <div class="overflow-hidden">
                                        <h6 class="m-0 fw-bold text-dark text-truncate fs-13">{{ Auth::user()->name }}</h6>
                                        <small class="text-muted text-truncate d-block fs-11">{{ Auth::user()->email ?? Auth::user()->tipo }}</small>
                                    </div>
                                </div>
                            </div>

                            <div class="dropdown-divider my-1"></div>

                            @if (!__isContador())
                                <a href="{{ route('usuarios.profile', Auth::user()->id) }}" class="dropdown-item custom-dropdown-item">
                                    <div class="dropdown-icon-box icon-blue">
                                        <i class="ri-user-3-line"></i>
                                    </div>
                                    <div>
                                        <span class="d-block fw-semibold text-dark fs-13">Minha Conta</span>
                                        <small class="text-muted fs-11">Dados de perfil e senha</small>
                                    </div>
                                </a>

                                <a href="{{ route('config.index') }}" class="dropdown-item custom-dropdown-item">
                                    <div class="dropdown-icon-box icon-indigo">
                                        <i class="ri-settings-3-line"></i>
                                    </div>
                                    <div>
                                        <span class="d-block fw-semibold text-dark fs-13">Configuração</span>
                                        <small class="text-muted fs-11">Preferências do sistema</small>
                                    </div>
                                </a>

                                <a href="{{ route('ticket.index') }}" class="dropdown-item custom-dropdown-item">
                                    <div class="dropdown-icon-box icon-emerald">
                                        <i class="ri-customer-service-2-line"></i>
                                    </div>
                                    <div>
                                        <span class="d-block fw-semibold text-dark fs-13">Abrir chamado</span>
                                        <small class="text-muted fs-11">Suporte e atendimento</small>
                                    </div>
                                </a>
                            @endif

                            <div class="dropdown-divider my-1"></div>

                            <a class="dropdown-item custom-dropdown-item item-logout" href="{{ route('logout') }}"
                                onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                                <div class="dropdown-icon-box icon-rose">
                                    <i class="ri-logout-box-r-line"></i>
                                </div>
                                <div>
                                    <span class="d-block fw-bold text-danger fs-13">Sair</span>
                                    <small class="text-muted fs-11">Encerrar sessão com segurança</small>
                                </div>
                            </a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                @csrf
                            </form>
                        </div>
                    </li>

                </ul>
            </div>
        </div>
        <!-- ========== Topbar End ========== -->


        <div class="leftside-menu">

            <!-- Brand Logo Light -->
            <a href="/" class="logo logo-light">
                <span class="logo-lg">
                    <img class="logo-painel" src="{{ $logoUrlGlobal }}" alt="logo">
                </span>
                <span class="logo-sm">
                    <img src="{{ $logoUrlGlobal }}" alt="small logo">
                </span>
            </a>

            <!-- Brand Logo Dark -->
            <a href="/" class="logo logo-dark">
                <span class="logo-lg">
                    <img class="logo-painel" src="{{ $logoUrlGlobal }}" alt="dark logo">
                </span>
                <span class="logo-sm">
                    <img src="{{ $logoUrlGlobal }}" alt="small logo">
                </span>
            </a>

            <!-- Sidebar Hover Menu Toggle Button -->
            <div class="button-sm-hover" data-bs-toggle="tooltip" data-bs-placement="right" title="Show Full Sidebar">
                <i class="ri-checkbox-blank-circle-line align-middle"></i>
            </div>

            <!-- Full Sidebar Menu Close Button -->
            <div class="button-close-fullsidebar">
                <i class="ri-close-fill align-middle"></i>
            </div>

            <!-- Sidebar -left -->
            <div class="h-100" id="leftside-menu-container" data-simplebar>
                <!-- Leftbar User -->
                <div class="leftbar-user p-3 text-blue-50 bg-light" id="step5">
                    <a @if (!__isContador()) href="{{ route('usuarios.profile', Auth::user()->id) }}" @endif
                        class="d-flex align-items-center text-reset">
                        <div class="flex-shrink-0">
                            @if (Auth::user()->imagem != null)
                                <img src="{{ Auth::user()->img }}" height="42" class="rounded-circle shadow">
                            @else
                                <img src="/assets/images/users/avatar-4.jpg" height="42" class="rounded-circle shadow">
                            @endif
                        </div>
                        <div class="flex-grow-1 ms-2">
                            <span class="fw-semibold fs-15 d-block"> {{ Auth::user()->name }}</span>
                            <span class="fs-13">{{ Auth::user()->tipo }}</span>
                        </div>
                        <div class="ms-auto">
                            <i class="ri-arrow-right-s-fill fs-20"></i>
                        </div>
                    </a>
                </div>

                <!--- Sidemenu -->
                <ul class="side-nav" id="step4">

                    <li class="side-nav-title mt-1"> Menu</li>

                    <li class="side-nav-item">
                        <a href="{{ route('home') }}" class="side-nav-link">
                            <i class="ri-dashboard-2-fill"></i>
                            <span class="badge bg-success float-end"></span>
                            <span> Dashboard </span>
                        </a>
                    </li>

                    <li class="side-nav-item">
                        <a href="{{ route('central-ajuda.index') }}" class="side-nav-link">
                            <i class="ri-video-chat-line text-primary"></i>
                            <span class="badge bg-primary-subtle text-primary float-end">Tutoriais</span>
                            <span> Central de Ajuda </span>
                        </a>
                    </li>

                    @if (__isMaster())

                        <li class="side-nav-item">
                            <a data-bs-toggle="collapse" href="#sidebarPages2" aria-expanded="false"
                                aria-controls="sidebarPages" class="side-nav-link">
                                <i class="ri-stack-fill"></i>
                                <span> SuperAdmin </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarPages2">
                                <ul class="side-nav-second-level">

                                    <li>
                                        <a href="{{ route('empresas.index') }}">Empresas</a>
                                    </li>

                                    @if (env('CONTADOR') == 1)
                                        <li>
                                            <a href="{{ route('contadores.index') }}">Contadores</a>
                                        </li>
                                    @endif

                                    <li>
                                        <a href="{{ route('planos.index') }}">Planos</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('segmentos.index') }}">Segmentos</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('cidades.index') }}">Cidades</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('usuario-super.index') }}">Usuários</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('gerenciar-planos.index') }}">Gerenciar planos</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('financeiro-plano.index') }}">Financeiro planos</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('planos-pendentes.index') }}">Planos pendentes</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('ncm.index') }}">NCM</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('logs.index') }}">Logs</a>
                                    </li>

                                    <li>
                                        <a href="{{ route('ibpt.index') }}">IBPT</a>
                                    </li>

                                    <li>
                                        <a href="{{ route('ticket-super.index') }}">Ticket</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('solicitacoes-demo.index') }}">
                                            Demos Solicitadas
                                            @php $__countDemos = \App\Models\SolicitacaoDemonstracao::where('status','novo')->count(); @endphp
                                            @if($__countDemos > 0)
                                                <span style="background:#dc2626;color:#fff;border-radius:9999px;font-size:11px;font-weight:700;padding:1px 7px;margin-left:5px;">{{ $__countDemos }}</span>
                                            @endif
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('configuracao-super.index') }}">Configuração</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('config-geral-admin.index') }}">Configuração Geral</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('notificacao-super.index') }}">Notificações</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('padroes-etiqueta.index') }}">Padrões para etiqueta</a>
                                    </li>

                                    <li>
                                        <a href="{{ route('video-suporte.index') }}">Videos de suporte</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('relatorios-adm.index') }}">Relatórios</a>
                                    </li>

                                </ul>
                            </div>
                        </li>

                        <li class="side-nav-item">
                            <a data-bs-toggle="collapse" href="#sidebarPermissao" aria-expanded="false"
                                aria-controls="sidebarPages" class="side-nav-link">
                                <i class="ri-rotate-lock-line"></i>
                                <span> Controle de acesso </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarPermissao">
                                <ul class="side-nav-second-level">

                                    <li>
                                        <a href="{{ route('permissions.index') }}">Permissões</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('roles.index') }}">Atribuições</a>
                                    </li>

                                </ul>
                            </div>
                        </li>

                        <li class="side-nav-item">
                            <a data-bs-toggle="collapse" href="#sidebarPages1" aria-expanded="false"
                                aria-controls="sidebarPages" class="side-nav-link">
                                <i class="ri-file-mark-fill"></i>
                                <span> Emissões </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarPages1">
                                <ul class="side-nav-second-level">

                                    <li>
                                        <a href="{{ route('nfe-all') }}">NFe</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('nfce-all') }}">NFCe</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('cte-all') }}">CTe</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('mdfe-all') }}">MDFe</a>
                                    </li>
                                </ul>
                            </div>
                        </li>

                        @if (env('MARKETPLACE') == 1)
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarMarketPlace" aria-expanded="false"
                                    aria-controls="sidebarPages" class="side-nav-link">
                                    <i class="ri-store-2-line"></i>
                                    <span>Delivery </span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarMarketPlace">
                                    <ul class="side-nav-second-level">

                                        <li>
                                            <a href="{{ route('bairros-super.index') }}">Bairros</a>
                                        </li>

                                    </ul>
                                </div>
                            </li>
                        @endif

                        @if (env('APP_ENV') != 'demo')
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarAtualizacao" aria-expanded="false"
                                    aria-controls="sidebarPages" class="side-nav-link">
                                    <i class="ri-refresh-fill"></i>
                                    <span>Atualização </span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarAtualizacao">
                                    <ul class="side-nav-second-level">

                                        <li>
                                            <a href="{{ route('update-sql.index') }}">Banco de dados</a>
                                        </li>
                                        <li>
                                            <a href="{{ route('update-file.index') }}">Diretórios</a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        @endif
                    @endif

                    @if (!__isMaster())

                    @if (__isActivePlan(Auth::user()->empresa, 'Produtos'))
                        @canany(['produtos_view'])
                            <li class="side-nav-item" id="step7">
                                <a data-bs-toggle="collapse" href="#sidebarExtendedProd" aria-expanded="false"
                                    aria-controls="sidebarExtendedUI" class="side-nav-link">
                                    <i class="ri-product-hunt-fill"></i>
                                    <span> Produtos </span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarExtendedProd">
                                    <ul class="side-nav-second-level">

                                        @can('categoria_produtos_view')
                                            <li>
                                                <a href="{{ route('categoria-produtos.index') }}">Categorias</a>
                                            </li>
                                        @endcan

                                        @can('produtos_view')
                                            <li>
                                                <a href="{{ route('produtos.index') }}">Listar</a>
                                            </li>
                                        @endcan
                                        @can('produtos_create')
                                            <li>
                                                <a href="{{ route('produtos.create') }}">Novo Produto</a>
                                            </li>
                                        @endcan

                                        @can('estoque_view')
                                            <li>
                                                <a href="{{ route('estoque.index') }}">Estoque</a>
                                            </li>
                                        @endcan

                                        @can('variacao_view')
                                            <li>
                                                <a href="{{ route('variacoes.index') }}">Variações</a>
                                            </li>
                                        @endcan

                                        @can('lista_preco_view')
                                            <li>
                                                <a href="{{ route('lista-preco.index') }}">Lista de preços</a>
                                            </li>
                                        @endcan

                                        @if (__isPlanoFiscal())
                                            @can('config_produto_fiscal_view')
                                                <li>
                                                    <a href="{{ route('produtopadrao-tributacao.index') }}">Configuração
                                                        Padrão Fiscal</a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('produtopadrao-tributacao.conferencia') }}">Conferência
                                                        Fiscal</a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('apuracao-reforma.index') }}">Apuração IBS/CBS/IS
                                                        <span class="badge bg-warning text-dark float-end">2027</span></a>
                                                </li>
                                            @endcan
                                        @endif

                                        @can('marcas_view')
                                            <li>
                                                <a href="{{ route('marcas.index') }}">Marcas</a>
                                            </li>
                                        @endcan

                                        <li>
                                            <a href="{{ route('modelo-etiquetas.index') }}">Modelos de Etiqueta</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('produto-consulta-codigo.index') }}">Consulta código</a>
                                        </li>

                                        @can('transferencia_estoque_view')
                                            <li>
                                                <a href="{{ route('transferencia-estoque.index') }}">Transferência de
                                                    estoque</a>
                                            </li>
                                        @endcan

                                        @can('unidade_medida_view')
                                            <li>
                                                <a href="{{ route('unidades-medida.index') }}">Unidades de medida</a>
                                            </li>
                                        @endcan

                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Atendimento'))
                        @canany(['atendimentos_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarAtendimento" aria-expanded="false"
                                    aria-controls="sidebarAtendimento" class="side-nav-link">
                                    <i class="ri-store-2-line"></i>
                                    <span> Atendimento </span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarAtendimento">
                                    <ul class="side-nav-third-level">
                                        <li>
                                            <a href="{{ route('atendimentos.index') }}">Dias de Atendimento</a>
                                        </li>
                                        <li>
                                            <a href="{{ route('interrupcoes.index') }}">Interrupções</a>
                                        </li>
                                        <li>
                                            <a href="{{ route('funcionamentos.index') }}">Horário de Funcionamento</a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Serviços'))
                        @canany(['servico_view', 'categoria_servico_view', 'ordem_servico_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarExtendedServ" aria-expanded="false"
                                    aria-controls="sidebarExtendedSer" class="side-nav-link">
                                    <i class="ri-tools-fill"></i>
                                    <span> Serviços </span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarExtendedServ">
                                    <ul class="side-nav-second-level">

                                        @can('categoria_servico_view')
                                            <li>
                                                <a href="{{ route('categoria-servico.index') }}">Categorias</a>
                                            </li>
                                        @endcan

                                        @can('servico_view')
                                            <li>
                                                <a href="{{ route('servicos.index') }}">Listar</a>
                                            </li>
                                        @endcan

                                        @can('servico_create')
                                            <li>
                                                <a href="{{ route('servicos.create') }}">Novo serviço</a>
                                            </li>
                                        @endcan

                                        @can('ordem_servico_view')
                                            <li>
                                                <a data-bs-toggle="collapse" href="#ordemservico" aria-expanded="false"
                                                    aria-controls="ordemservico">
                                                    <span> Ordem Serviço</span>
                                                    <span class="menu-arrow"></span>
                                                </a>
                                                <div class="collapse" id="ordemservico">
                                                    <ul class="side-nav-third-level">
                                                        @can('ordem_servico_view')
                                                            <li>
                                                                <a href="{{ route('ordem-servico.index') }}">Listar</a>
                                                            </li>
                                                        @endcan

                                                        @can('ordem_servico_create')
                                                            <li>
                                                                <a href="{{ route('ordem-servico.create') }}">Nova OS</a>
                                                            </li>
                                                        @endcan

                                                    </ul>
                                                </div>
                                            </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Agendamentos'))
                        @canany(['agendamento_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarAgendamentos" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-calendar-event-fill"></i>

                                    <span>Agendamentos</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarAgendamentos">
                                    <ul class="side-nav-second-level">
                                        <li>
                                            <a href="{{ route('agendamentos.index') }}">Listar</a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Usuários'))
                        @canany(['usuarios_view', 'controle_acesso_view'])
                            <li class="side-nav-item" id="step6">
                                <a data-bs-toggle="collapse" href="#sidebarUsuarios" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-user-fill"></i>

                                    <span>Usuários</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarUsuarios">
                                    <ul class="side-nav-second-level">
                                        @can('usuarios_view')
                                            <li>
                                                <a href="{{ route('usuarios.index') }}">Listar</a>
                                            </li>
                                        @endcan
                                        @can('controle_acesso_view')
                                            <li>
                                                <a href="{{ route('controle-acesso.index') }}">Controle de acesso</a>
                                            </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Pessoas'))
                        @canany(['clientes_view', 'fornecedores_view', 'transportadoras_view'])
                            <li class="side-nav-item" id="step6">
                                <a data-bs-toggle="collapse" href="#sidebarPessoas" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-group-2-fill"></i>

                                    <span>Pessoas</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarPessoas">
                                    <ul class="side-nav-second-level">
                                        @can('clientes_view')
                                            <li>
                                                <a href="{{ route('clientes.index') }}">Clientes</a>
                                            </li>
                                        @endcan

                                        @can('fornecedores_view')
                                            <li>
                                                <a href="{{ route('fornecedores.index') }}">Fornecedores</a>
                                            </li>
                                        @endcan

                                        @can('transportadoras_view')
                                            <li>
                                                <a href="{{ route('transportadoras.index') }}">Transportadoras</a>
                                            </li>
                                        @endcan

                                    </ul>
                                </div>
                            </li>
                        @endcanany

                        @canany(['funcionario_view', 'apuracao_mensal_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarGestaoPessoal" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-folder-user-line"></i>

                                    <span>Gestão Pessoal</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarGestaoPessoal">
                                    <ul class="side-nav-second-level">
                                        @can('funcionario_view')
                                            <li>
                                                <a href="{{ route('funcionarios.index') }}">Funcionários</a>
                                            </li>
                                        @endcan

                                        @can('apuracao_mensal_view')
                                            <li>
                                                <a href="{{ route('evento-funcionarios.index') }}">Eventos</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('funcionario-eventos.index') }}">Funcionários x
                                                    Eventos</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('apuracao-mensal.index') }}">Apuração Mensal</a>
                                            </li>
                                        @endcan

                                        @can('comissao_margem_view')
                                            <li>
                                                <a href="{{ route('comissao-margem.index') }}">Comissão por margem</a>
                                            </li>
                                        @endcan

                                    </ul>
                                </div>
                            </li>
                        @endcanany

                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Compras'))
                        @canany(['compras_view', 'manifesto_view', 'cotacao_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarCompra" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-logout-box-line"></i>

                                    <span>Compras</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarCompra">
                                    <ul class="side-nav-second-level">
                                        @can('compras_view')
                                            <li>
                                                <a href="{{ route('compras.index') }}">Listar</a>
                                            </li>
                                        @endcan

                                        @can('compras_create')
                                            <li>
                                                <a href="{{ route('compras.create') }}" data-toggle="fullscreen"
                                                    class="dropdown-item">Nova
                                                </a>
                                            </li>
                                        @endcan

                                        <li>
                                            <a href="{{ route('compras.xml') }}" data-toggle="fullscreen" class="dropdown-item">
                                                Importar XML
                                            </a>
                                        </li>

                                        @can('manifesto_view')
                                            <li>
                                                <a href="{{ route('manifesto.index') }}" data-toggle="fullscreen"
                                                    class="dropdown-item">
                                                    Manifesto
                                                </a>
                                            </li>
                                        @endcan

                                        @can('cotacao_view')
                                            <li>
                                                <a href="{{ route('cotacoes.index') }}" data-toggle="fullscreen"
                                                    class="dropdown-item">
                                                    Cotação
                                                </a>
                                            </li>
                                        @endcan

                                        @if (__isPlanoFiscal())
                                            @can('arquivos_xml_view')
                                                <li>
                                                    <a href="{{ route('nfe-entrada-xml.index') }}">Arquivos XML</a>
                                                </li>
                                            @endcan
                                        @endif

                                        @can('relacao_dados_fornecedor_view')
                                            <li>
                                                <a href="{{ route('relacao-dados-fornecedor.index') }}" data-toggle="fullscreen"
                                                    class="dropdown-item">
                                                    Relação dados fornecedor
                                                </a>
                                            </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isPlanoFiscal())
                        @canany(['devolucao_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarDevolucao" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-arrow-go-back-fill"></i>

                                    <span>Devolução</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarDevolucao">
                                    <ul class="side-nav-second-level">

                                        @can('devolucao_view')
                                            <li>
                                                <a href="{{ route('devolucao.index') }}" data-toggle="fullscreen"
                                                    class="dropdown-item">
                                                    Lista
                                                </a>
                                            </li>
                                        @endcan

                                        @can('devolucao_create')
                                            <li>
                                                <a href="{{ route('devolucao.xml') }}" data-toggle="fullscreen"
                                                    class="dropdown-item">
                                                    Nova devolução
                                                </a>
                                            </li>
                                        @endcan

                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'PDV'))
                        @canany(['pdv_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarPDV" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-shopping-cart-fill"></i>

                                    <span>PDV</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarPDV">
                                    <ul class="side-nav-second-level">
                                        @can('pdv_view')
                                            <li>
                                                <a href="{{ route('frontbox.index') }}">Listar</a>
                                            </li>
                                        @endcan

                                        @can('pdv_create')
                                            <li class="d-none d-sm-inline-block">
                                                <a href="{{ route('frontbox.create') }}" data-toggle="fullscreen"
                                                    class="dropdown-item">PDV</a>
                                            </li>
                                        @endcan

                                        @can('troca_view')
                                            <li>
                                                <a href="{{ route('trocas.index') }}" data-toggle="fullscreen"
                                                    class="dropdown-item">Trocas</a>
                                            </li>
                                        @endcan

                                        <li>
                                            <a href="{{ route('creditos-cliente.index') }}">Créditos de Clientes</a>
                                        </li>

                                        @can('config_tef_view')
                                            <li>
                                                <a href="{{ route('tef-registros.index') }}">Registros de TEF</a>
                                            </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Vendas'))
                        @canany(['nfe_view', 'orcamento_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarNfe" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-file-list-fill"></i>

                                    <span>Vendas</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarNfe">
                                    <ul class="side-nav-second-level">
                                        @can('nfe_view')
                                            <li>
                                                <a href="{{ route('faturamento-nfe.index') }}">Faturamento (NF-e) <span class="badge bg-primary text-white rounded-pill ms-1" style="font-size: 9px;">NOVO</span></a>
                                            </li>
                                            <li>
                                                <a href="{{ route('nfe.index') }}">Listar</a>
                                            </li>
                                        @endcan
                                        @can('nfe_create')
                                            <li>
                                                <a href="{{ route('nfe.create') }}">Nova</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('faturamento-avulso.create') }}">Faturamento Avulso</a>
                                            </li>
                                        @endcan

                                        @if (__isPlanoFiscal())
                                            @can('nfe_inutiliza')
                                                <li>
                                                    <a href="{{ route('nfe.inutilizar') }}">Inutilizar NFe</a>
                                                </li>
                                            @endcan
                                        @endif

                                        @can('orcamento_view')
                                            <li>
                                                <a href="{{ route('orcamentos.index') }}">Orçamentos</a>
                                            </li>
                                        @endcan

                                        @if (__isPlanoFiscal())
                                            @can('arquivos_xml_view')
                                                <li>
                                                    <a href="{{ route('nfe-xml.index') }}">Arquivos XML</a>
                                                </li>
                                            @endcan
                                        @endif

                                        <li>
                                            <a href="{{ route('nfe.import-zip') }}">Importar XML</a>
                                        </li>
                                        <li>
                                            <a href="{{ route('crm.index') }}">
                                                <span class="badge bg-danger rounded-pill float-end">Novo</span>
                                                <span>CRM de Clientes</span>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Financeiro'))
                        @canany([
                                'conta_pagar_view',
                                'conta_receber_view',
                                'relatorio_view',
                                'caixa_view',
                                'contas_empresa_view',
                                'contas_boleto_view',
                                'boleto_view',
                                'taxa_pagamento_view'
                            ])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarPagar" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-money-dollar-box-fill"></i>
                                    <span>Financeiro</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarPagar">
                                    <ul class="side-nav-second-level">
                                        @can('caixa_view')
                                            <li>
                                                <a data-bs-toggle="collapse" href="#caixa" aria-expanded="false"
                                                    aria-controls="caixa">
                                                    <span> Caixa </span>
                                                    <span class="menu-arrow"></span>
                                                </a>
                                                <div class="collapse" id="caixa">
                                                    <ul class="side-nav-third-level">
                                                        <li>
                                                            <a href="{{ route('caixa.index') }}">Movimentação</a>
                                                        </li>

                                                        <li>
                                                            <a href="{{ route('caixa.create') }}">Abrir caixa</a>
                                                        </li>
                                                        <li>
                                                            <a href="{{ route('caixa.list') }}">Listar</a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </li>
                                        @endcan

                                        @canany(['conta_pagar_view', 'conta_pagar_create'])
                                            <li>
                                                <a data-bs-toggle="collapse" href="#pagar" aria-expanded="false"
                                                    aria-controls="pagar">
                                                    <span> Contas a pagar </span>
                                                    <span class="menu-arrow"></span>
                                                </a>
                                                <div class="collapse" id="pagar">
                                                    <ul class="side-nav-third-level">
                                                        @can('conta_pagar_view')
                                                            <li>
                                                                <a href="{{ route('conta-pagar.index') }}">Listar</a>
                                                            </li>
                                                        @endcan

                                                        @can('conta_pagar_create')
                                                            <li>
                                                                <a href="{{ route('conta-pagar.create') }}">Nova conta</a>
                                                            </li>
                                                        @endcan

                                                    </ul>
                                                </div>
                                            </li>
                                        @endcanany

                                        @canany(['conta_receber_view', 'conta_receber_create'])
                                            <li>
                                                <a data-bs-toggle="collapse" href="#receber" aria-expanded="false"
                                                    aria-controls="receber">
                                                    <span> Contas a receber </span>
                                                    <span class="menu-arrow"></span>
                                                </a>
                                                <div class="collapse" id="receber">
                                                    <ul class="side-nav-third-level">
                                                        @can('conta_receber_view')
                                                            <li>
                                                                <a href="{{ route('conta-receber.index') }}">Listar</a>
                                                            </li>
                                                        @endcan

                                                        @can('conta_receber_create')
                                                            <li>
                                                                <a href="{{ route('conta-receber.create') }}">Nova conta</a>
                                                            </li>
                                                        @endcan
                                                    </ul>
                                                </div>
                                            </li>
                                        @endcanany

                                        <li>
                                            <a href="{{ route('fluxo-caixa.index') }}">
                                                <span class="badge bg-danger rounded-pill float-end">Novo</span>
                                                <span>Fluxo de Caixa & DRE</span>
                                            </a>
                                        </li>

                                        @can('relatorio_view')
                                            <li>
                                                <a data-bs-toggle="collapse" href="#menuRelatorios" aria-expanded="false"
                                                    aria-controls="menuRelatorios">
                                                    <span> Relatórios </span>
                                                    <span class="menu-arrow"></span>
                                                </a>
                                                <div class="collapse" id="menuRelatorios">
                                                    <ul class="side-nav-third-level">
                                                        <li>
                                                            <a href="{{ route('relatorios.index') }}">Central de Relatórios</a>
                                                        </li>
                                                        @if (__isPlanoFiscal())
                                                            @can('config_produto_fiscal_view')
                                                                <li>
                                                                    <a href="{{ route('relatorios.conferencia-padrao-fiscal') }}">Conferência por Padrão Fiscal</a>
                                                                </li>
                                                            @endcan
                                                        @endif
                                                    </ul>
                                                </div>
                                            </li>
                                        @endcan

                                        @can('taxa_pagamento_view')
                                            <li>
                                                <a href="{{ route('taxa-cartao.index') }}">Taxas de pagamento</a>
                                            </li>
                                        @endcan

                                        <li>
                                            <a href="{{ route('plano-contas.index') }}">Plano de contas</a>
                                        </li>

                                        @can('contas_empresa_view')
                                            <li>
                                                <a href="{{ route('contas-empresa.index') }}">Contas da empresa</a>
                                            </li>
                                        @endcan

                                        @can('contas_boleto_view')
                                            <li>
                                                <a href="{{ route('contas-boleto.index') }}">Contas para boleto</a>
                                            </li>
                                        @endcan

                                        @can('boleto_view')
                                            <li>
                                                <a href="{{ route('boleto.index') }}">Boletos</a>
                                            </li>
                                        @endcan

                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'NFCe'))
                        @canany(['nfce_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarNfce" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-bill-line"></i>
                                    <span>NFCe</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarNfce">
                                    <ul class="side-nav-second-level">
                                        @can('nfce_view')
                                            <li>
                                                <a href="{{ route('nfce.index') }}">Listar</a>
                                            </li>
                                        @endcan

                                        @can('nfce_create')
                                            <li>
                                                <a href="{{ route('nfce.create') }}">Nova</a>
                                            </li>
                                        @endcan

                                        @if (__isPlanoFiscal())
                                            @can('nfce_inutiliza')
                                                <li>
                                                    <a href="{{ route('nfce.inutilizar') }}">Inutilizar</a>
                                                </li>
                                            @endcan

                                            @can('arquivos_xml_view')
                                                <li>
                                                    <a href="{{ route('nfce-xml.index') }}">Arquivos XML</a>
                                                </li>
                                            @endcan
                                        @endif

                                        <li>
                                            <a href="{{ route('nfce.import-zip') }}">Importar XML</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('nfce-contigencia.index') }}">Envio Contigência</a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Pré venda'))
                        @canany(['pre_venda_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarPreVenda" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class=" ri-list-ordered"></i>
                                    <span>Pré Venda</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarPreVenda">
                                    <ul class="side-nav-second-level">
                                        @can('pre_venda_view')
                                            <li>
                                                <a href="{{ route('pre-venda.index') }}">Listar</a>
                                            </li>
                                        @endcan

                                        @can('pre_venda_create')
                                            <li>
                                                <a href="{{ route('pre-venda.create') }}">Nova</a>
                                            </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'NFSe'))
                        @canany(['nfse_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarNfse" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-file-code-line"></i>

                                    <span>NFSe</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarNfse">
                                    <ul class="side-nav-second-level">
                                        @can('nfse_view')
                                            <li>
                                                <a href="{{ route('nota-servico.index') }}">Listar</a>
                                            </li>
                                        @endcan

                                        @can('nfse_create')
                                            <li>
                                                <a href="{{ route('nota-servico.create') }}">Nova</a>
                                            </li>
                                        @endcan

                                        <li>
                                            <a href="{{ route('nota-servico-config.index') }}">Emitente</a>
                                        </li>

                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Veiculos'))
                        @canany(['veiculos_view', 'veiculos_create'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarVeiculos" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-roadster-line"></i>
                                    <span> Veículos </span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarVeiculos">
                                    <ul class="side-nav-second-level">
                                        @can('veiculos_view')
                                            <li>
                                                <a href="{{ route('veiculos.index') }}">Listar</a>
                                            </li>
                                        @endcan
                                        @can('veiculos_create')
                                            <li>
                                                <a href="{{ route('veiculos.create') }}">Novo Veículo</a>
                                            </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Controle de Fretes'))
                    @canany(['tipo_despesa_frete_view', 'frete_view'])
                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#sidebarControleFrete" aria-expanded="false"
                            aria-controls="sidebarIcons" class="side-nav-link">
                            <i class="ri-road-map-line"></i>
                            <span>Controle de Fretes</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="sidebarControleFrete">
                            <ul class="side-nav-second-level">
                                @can('tipo_despesa_frete_view')
                                    <li>
                                        <a href="{{ route('tipo-despesa-frete.index') }}">Tipos de despesa de
                                            frete</a>
                                    </li>
                                @endcan
                                @can('frete_view')
                                    <li>
                                        <a href="{{ route('fretes.index') }}">Fretes</a>
                                    </li>
                                @endcan
                                @can('manutencao_veiculo_view')
                                    <li>
                                        <a href="{{ route('manutencao-veiculos.index') }}">Manuetenção de
                                            veículos</a>
                                    </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                    @endcan
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'CTe'))
                        @canany(['cte_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarCte" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-truck-fill"></i>
                                    <span>CTe</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarCte">
                                    <ul class="side-nav-second-level">
                                        @can('cte_view')
                                            <li>
                                                <a href="{{ route('cte.index') }}">Listar</a>
                                            </li>
                                        @endcan

                                        @can('cte_create')
                                            <li>
                                                <a href="{{ route('cte.create') }}">Nova</a>
                                            </li>
                                        @endcan

                                        @can('arquivos_xml_view')
                                            <li>
                                                <a href="{{ route('cte-xml.index') }}">Arquivos XML</a>
                                            </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                        @endcanany

                        @canany(['cte_os_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarCteOs" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-focus-3-line"></i>
                                    <span>CTe Os</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarCteOs">
                                    <ul class="side-nav-second-level">
                                        @can('cte_os_view')
                                            <li>
                                                <a href="{{ route('cte-os.index') }}">Listar</a>
                                            </li>
                                        @endcan

                                        @can('cte_os_create')
                                            <li>
                                                <a href="{{ route('cte-os.create') }}">Nova</a>
                                            </li>
                                        @endcan

                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'MDFe'))
                        @canany(['mdfe_view'])
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarMdfe" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-file-lock-line"></i>
                                    <span>MDFe</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarMdfe">
                                    <ul class="side-nav-second-level">
                                        @can('mdfe_view')
                                            <li>
                                                <a href="{{ route('mdfe.index') }}">Listar</a>
                                            </li>
                                        @endcan

                                        @can('mdfe_create')
                                            <li>
                                                <a href="{{ route('mdfe.create') }}">Nova</a>
                                            </li>
                                        @endcan

                                        @can('arquivos_xml_view')
                                            <li>
                                                <a href="{{ route('mdfe-xml.index') }}">Arquivos XML</a>
                                            </li>
                                        @endcan
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Cardapio'))
                        @can('cardapio_view')
                            <li class="side-nav-item">
                                <a data-bs-toggle="collapse" href="#sidebarCardapio" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-restaurant-2-line"></i>
                                    <span>Cardápio</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarCardapio">
                                    <ul class="side-nav-second-level">
                                        <li>
                                            <a href="{{ route('config-cardapio.index') }}">Configuração</a>
                                        </li>
                                        <li>
                                            <a href="{{ route('produtos-cardapio.categorias') }}">Categorias</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('produtos-cardapio.index') }}">Produtos</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('adicionais.index') }}">Adicionais</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('pedidos-cardapio.index') }}">Comandas</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('pedido-cozinha.index') }}">Controle de pedidos</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('carrossel.index') }}">Carrossel destaque</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('avaliacao-cardapio.index') }}">Avaliações</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('tamanhos-pizza.index') }}">Tamanhos de pizza</a>
                                        </li>

                                        <li>
                                            <a href="{{ route('atendimento-garcom.index') }}">Atendimentos garçom</a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        @endcan
                    @endif

                    @if (env('ECOMMERCE') == 1)
                        @if (__isActivePlan(Auth::user()->empresa, 'Ecommerce'))
                            @can('ecommerce_view')
                                <li class="side-nav-item">
                                    <a data-bs-toggle="collapse" href="#sidebarEcommerce" aria-expanded="false"
                                        aria-controls="sidebarPages" class="side-nav-link">
                                        <i class="ri-store-3-line"></i>
                                        <span> Ecommerce </span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <div class="collapse" id="sidebarEcommerce">
                                        <ul class="side-nav-second-level">
                                            <li>
                                                <a href="{{ route('config-ecommerce.index') }}">Configuração</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('produtos-ecommerce.categorias') }}">Categorias de
                                                    produtos</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('produtos-ecommerce.index') }}">Produtos</a>
                                            </li>

                                            <li>
                                                <a href="{{ route('pedidos-ecommerce.index') }}">Pedidos</a>
                                            </li>

                                            <li>
                                                <a target="_blank" href="{{ route('config-ecommerce.site') }}">Ver
                                                    site</a>
                                            </li>
                                        </ul>
                                    </div>
                                </li>
                            @endcan
                        @endif
                    @endif

                    @if (env('MERCADOLIVRE') == 1)
                        @if (__isActivePlan(Auth::user()->empresa, 'Mercado Livre'))
                            @can('mercado_livre_view')
                                <li class="side-nav-item">
                                    <a data-bs-toggle="collapse" href="#sidebarMercadoLivre" aria-expanded="false"
                                        aria-controls="sidebarPages" class="side-nav-link">
                                        <i class="ri-box-1-line"></i>
                                        <span> Mercado Livre </span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <div class="collapse" id="sidebarMercadoLivre">
                                        <ul class="side-nav-second-level">

                                            <li>
                                                <a href="{{ route('mercado-livre-config.index') }}">Configuração</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('mercado-livre.produtos-news') }}">Produtos</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('mercado-livre-perguntas.index') }}">Perguntas</a>
                                            </li>

                                            <li>
                                                <a href="{{ route('mercado-livre-pedidos.index') }}">Pedidos</a>
                                            </li>
                                        </ul>
                                    </div>
                                </li>
                            @endcan
                        @endif
                    @endif

                    @if (env('WOOCOMMERCE') == 1)
                        @if (__isActivePlan(Auth::user()->empresa, 'Woocommerce'))
                            @can('woocommerce_view')
                                <li class="side-nav-item">
                                    <a data-bs-toggle="collapse" href="#sidebarWoocommerce" aria-expanded="false"
                                        aria-controls="sidebarPages" class="side-nav-link">
                                        <i class="ri-wordpress-fill"></i>
                                        <span> Woocommerce </span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <div class="collapse" id="sidebarWoocommerce">
                                        <ul class="side-nav-second-level">

                                            <li>
                                                <a href="{{ route('woocommerce-config.index') }}">Configuração</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('woocommerce-categorias.index') }}">Categorias</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('woocommerce-produtos.index') }}">Produtos</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('woocommerce-pedidos.index') }}">Pedidos</a>
                                            </li>
                                        </ul>
                                    </div>
                                </li>
                            @endcan
                        @endif
                    @endif

                    @if (env('NUVEMSHOP') == 1)
                        @if (__isActivePlan(Auth::user()->empresa, 'Nuvem Shop'))
                            @can('nuvem_shop_view')
                                <li class="side-nav-item">
                                    <a data-bs-toggle="collapse" href="#sidebarNuvemShop" aria-expanded="false"
                                        aria-controls="sidebarPages" class="side-nav-link">
                                        <i class="ri-cloud-line"></i>
                                        <span> Nuvem Shop </span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <div class="collapse" id="sidebarNuvemShop">
                                        <ul class="side-nav-second-level">

                                            <li>
                                                <a href="{{ route('nuvem-shop-config.index') }}">Configuração</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('nuvem-shop-categorias.index') }}">Categorias</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('nuvem-shop-produtos.index') }}">Produtos</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('nuvem-shop-pedidos.index') }}">Pedidos</a>
                                            </li>
                                        </ul>
                                    </div>
                                </li>
                            @endcan
                        @endif
                    @endif

                    @if (env('MARKETPLACE') == 1)
                        @if (__isActivePlan(Auth::user()->empresa, 'Delivery'))
                            @can('delivery_view')
                                <li class="side-nav-item">
                                    <a data-bs-toggle="collapse" href="#sidebarMarketPlace" aria-expanded="false"
                                        aria-controls="sidebarPages" class="side-nav-link">
                                        <i class="ri-store-2-line"></i>
                                        <span>Delivery/Marketplace</span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <div class="collapse" id="sidebarMarketPlace">
                                        <ul class="side-nav-second-level">

                                            <li>
                                                <a href="{{ route('config-marketplace.index') }}">Configuração</a>
                                            </li>

                                            <li>
                                                <a href="{{ route('pedidos-delivery.index') }}">Pedidos</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('produtos-delivery.categorias') }}">Categorias de
                                                    produto</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('servico-marketplace.categorias') }}">Categorias de
                                                    serviço</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('produtos-delivery.index') }}">Produtos</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('servicos-marketplace.index') }}">Serviços</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('funcionamento-delivery.index') }}">Funcionamento</a>
                                            </li>

                                            <li>
                                                <a href="{{ route('bairros-empresa.index') }}">Bairros</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('adicionais.index') }}">Adicionais</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('destaque-marketplace.index') }}">Destaques</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('cupom-desconto.index') }}">Cupom de desconto</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('tamanhos-pizza.index') }}">Tamanhos de pizza</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('motoboys.index') }}">Motoboys</a>
                                            </li>

                                            <li>
                                                <a href="{{ route('pedido-cozinha.index') }}">Controle de pedidos</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('clientes-delivery.index') }}">Clientes</a>
                                            </li>
                                            <li>
                                                <a href="{{ route('config-agendamento.index') }}">Configuração de
                                                    agendamento</a>
                                            </li>
                                            <li>
                                                <a target="_blank" href="{{ route('config-marketplace.loja') }}">Ver
                                                    loja</a>
                                            </li>
                                        </ul>
                                    </div>
                                </li>
                            @endcan
                        @endif
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Localizações'))
                        @canany(['localizacao_view'])
                            <li class="side-nav-item" id="step5">
                                <a data-bs-toggle="collapse" href="#sidebarLocalizacao" aria-expanded="false"
                                    aria-controls="sidebarIcons" class="side-nav-link">
                                    <i class="ri-building-4-line"></i>
                                    <span>Localizações</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarLocalizacao">
                                    <ul class="side-nav-second-level">
                                        <li>
                                            <a href="{{ route('localizacao.index') }}">Listar</a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        @endcanany
                    @endif

                    @if (env('RESERVAS') == 1)
                    @if (__isActivePlan(Auth::user()->empresa, 'Reservas'))
                    @canany(['categoria_acomodacao_view', 'config_reserva_view', 'reserva_view'])
                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#sidebarReservas" aria-expanded="false"
                            aria-controls="sidebarPages" class="side-nav-link">
                            <i class="ri-hotel-line"></i>
                            <span> Reservas </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="sidebarReservas">
                            <ul class="side-nav-second-level">
                                @can('config_reserva_view')
                                    <li>
                                        <a href="{{ route('config-reserva.index') }}">Configuração</a>
                                    </li>
                                @endcan
                                @can('categoria_acomodacao_view')
                                    <li>
                                        <a href="{{ route('categoria-acomodacao.index') }}">Categorias de
                                            acomodação</a>
                                    </li>
                                @endcan
                                @can('acomodacao_view')
                                    <li>
                                        <a href="{{ route('acomodacao.index') }}">Acomodações</a>
                                    </li>
                                @endcan
                                @can('frigobar_view')
                                    <li>
                                        <a href="{{ route('frigobar.index') }}">Frigobares</a>
                                    </li>
                                @endcan
                                @can('reserva_view')
                                    <li>
                                        <a href="{{ route('reservas.index') }}">Reservas</a>
                                    </li>
                                @endcan
                                <li>
                                    <a href="{{ route('produtos-reserva.index') }}">Produtos</a>
                                </li>

                            </ul>
                        </div>
                    </li>
                    @endcan
                    @endif
                    @endif

                    @if (__isActivePlan(Auth::user()->empresa, 'Sped'))
                    @canany(['sped_config_view', 'sped_create'])
                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#sidebarSped" aria-expanded="false"
                            aria-controls="sidebarPages" class="side-nav-link">
                            <i class="ri-book-fill"></i>
                            <span> Sped </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="sidebarSped">
                            <ul class="side-nav-second-level">
                                @can('sped_config_view')
                                    <li>
                                        <a href="{{ route('sped-config.index') }}">Configuração</a>
                                    </li>
                                @endcan
                                @can('sped_create')
                                    <li>
                                        <a href="{{ route('sped.index') }}">Arquivo</a>
                                    </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                    @endcan
                    @endif

                    @canany(['natureza_operacao_view', 'emitente_view'])
                        <li class="side-nav-item" id="step5">
                            <a data-bs-toggle="collapse" href="#sidebarConfig" aria-expanded="false"
                                aria-controls="sidebarIcons" class="side-nav-link">
                                <i class="ri-settings-4-fill"></i>
                                <span>Configuração</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarConfig">
                                <ul class="side-nav-second-level">
                                    @can('emitente_view')
                                        <li>
                                            <a href="{{ route('config.index') }}">Emitente</a>
                                        </li>
                                    @endcan

                                    <!-- @can('localizacao_view')
                                                                <li>
                                                                                                                                                                                                        <a href="{{ route('localizacao.index') }}">Localizações</a>
                                                                                                                                                                                                    </li>
                                                            @endcan -->

                                    @can('natureza_operacao_view')
                                        <li>
                                            <a href="{{ route('natureza-operacao.index') }}">Natureza de Operação</a>
                                        </li>
                                    @endcan

                                    @can('email_config_view')
                                        <li>
                                            <a href="{{ route('email-config.index') }}">Configuração de Email</a>
                                        </li>
                                    @endcan

                                    @can('escritorio_contabil_view')
                                        <li>
                                            <a href="{{ route('escritorio-contabil.index') }}">Escritório Contábil</a>
                                        </li>
                                    @endcan

                                    @can('emitente_view')
                                        <li>
                                            <a href="{{ route('config-geral.create') }}">Geral</a>
                                        </li>
                                    @endcan

                                    @can('difal_view')
                                        <li>
                                            <a href="{{ route('difal.index') }}">Op. Interestadual - Difal</a>
                                        </li>
                                    @endcan

                                    @can('cashback_config_view')
                                        <li>
                                            <a href="{{ route('cash-back-config.index') }}">CashBack</a>
                                        </li>
                                    @endcan

                                    @can('contigencia_view')
                                        <li>
                                            <a href="{{ route('contigencia.index') }}">Contigência</a>
                                        </li>
                                    @endcan

                                    @can('config_tef_view')
                                        <li>
                                            <a href="{{ route('tef-config.index') }}">TEF</a>
                                        </li>
                                    @endcan

                                    @can('config_api')
                                        <li>
                                            <a href="{{ route('config-api.index') }}">API</a>
                                        </li>
                                    @endcan

                                    <li>
                                        <a href="{{ route('sintegra.index') }}">Sintegra</a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    @endcanany

                    @endif

                    @if (Auth::user()->empresa && __isContador())
                        <li class="side-nav-item">
                            <a data-bs-toggle="collapse" href="#sidebarCad" aria-expanded="false"
                                aria-controls="sidebarIcons" class="side-nav-link">
                                <i class="ri-draft-fill"></i>
                                <span>Cadastros</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarCad">
                                <ul class="side-nav-second-level">
                                    <li>
                                        <a href="{{ route('contador-empresa.produtos') }}">Produtos</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('contador-empresa.clientes') }}">Clientes</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('contador-empresa.fornecedores') }}">Fornecedores</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('contador-empresa.padrao-tributacao') }}">Padrão de Tributação</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('contador-reforma-vigencias.index') }}">
                                            <span class="badge bg-warning text-dark float-end">2027</span>
                                            <span>Vigências Reforma Trib.</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('contador-empresa.apuracao-reforma') }}">
                                            <span class="badge bg-info float-end">IBS/CBS</span>
                                            <span>Apuração Não Cumulativa</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                        <li class="side-nav-item">
                            <a data-bs-toggle="collapse" href="#sidebarDoc" aria-expanded="false"
                                aria-controls="sidebarIcons" class="side-nav-link">
                                <i class="ri-clipboard-fill"></i>
                                <span>Documentos</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarDoc">
                                <ul class="side-nav-second-level">
                                    <li>
                                        <a href="{{ route('contador-empresa.nfe') }}">NFe</a>
                                    </li>

                                    <li>
                                        <a href="{{ route('contador-empresa.nfce') }}">NFCe</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('contador-empresa.cte') }}">CTe</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('contador-empresa.mdfe') }}">MDFe</a>
                                    </li>
                                    <li>
                                        <a href="{{ route('contador-empresa.sped') }}">
                                            <span class="badge bg-primary float-end">EFD</span>
                                            <span>SPED Fiscal</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('contador-empresa.fechamento') }}">
                                            <span class="badge bg-success float-end">ZIP</span>
                                            <span>Fechamento Mensal</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    @endif
                </ul>
            </div>
        </div>

        <!-- Backdrop Mobile da Sidebar -->
        <div id="sidebar-backdrop"></div>

        <div class="content-page">
            <div class="content">
                <div class="container-fluid">
                    <!-- <button class="btn btn-dark">
                    <i class="ri-movie-fill"></i> Suporte
                </button> -->
                    @yield('content')

                </div>
            </div>
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-6">
                            <script>
                                document.write(new Date().getFullYear())
                            </script> {{ env('APP_NAME') }}
                        </div>
                    </div>
                </div>
            </footer>
        </div>

        @if (!isset($not_loading))
            <div class="control-loading">
                <div class="modal-loading loading-class"></div>
            </div>
        @endif

        <div class="modal fade" id="modal-dev" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="staticBackdropLabel">DADOS DO DESENVOLVEDOR</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <h4>Marcos Mello - Slym Software</h4>
                        <a href="https://wa.me/5543920004769">WhatsApp <strong>43920004769</strong></a>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Fechar</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modal-notificacao" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="staticBackdropLabel">Notificações</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Fechar</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modal-notificacao-delivery" data-bs-backdrop="static" data-bs-keyboard="false"
            tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="staticBackdropLabel">Notificações de Delivery</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Fechar</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modal-notificacao-ecommerce" data-bs-backdrop="static" data-bs-keyboard="false"
            tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="staticBackdropLabel">Notificações de Ecommerce</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Fechar</button>
                    </div>
                </div>
            </div>
        </div>

        <script type="text/javascript">
            let prot = window.location.protocol;
            let host = window.location.host;
            const path_url = prot + "//" + host + "/";
        </script>
        <script src="/assets/js/vendor.min.js"></script>
        <script src="/assets/vendor/select2/js/select2.min.js"></script>
        <script src="/assets/js/toastr.min.js"></script>
        <script src="/assets/vendor/dropzone/dropzone.js"></script>
        <script src="/assets/js/pages/component.fileupload.js"></script>
        <script src="/assets/vendor/daterangepicker/moment.min.js"></script>
        <script src="/assets/vendor/daterangepicker/daterangepicker.js"></script>
        <script src="/assets/vendor/jquery-mask-plugin/jquery.mask.min.js"></script>
        <script src="/assets/vendor/admin-resources/jquery.vectormap/jquery-jvectormap-1.2.2.min.js"></script>
        <script src="/assets/vendor/admin-resources/jquery.vectormap/maps/jquery-jvectormap-world-mill-en.js"></script>
        <script src="/assets/vendor/bootstrap-touchspin/jquery.bootstrap-touchspin.min.js"></script>
        <script src="/assets/vendor/bootstrap-maxlength/bootstrap-maxlength.min.js"></script>

        <script src='/js/jquery.bootstrap-duallistbox.min.js'></script>

        <script src="/js/uploadImagem.js"></script>
        <script type="text/javascript" src="/js/jquery.mask.min.js"></script>
        <script src='https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js'></script>
        <script src="/assets/js/app.js"></script>
        <script type="text/javascript" src="/js/main.js"></script>
        <script type="text/javascript" src="/js/busca-cep.js?v={{ time() }}"></script>
        <script type="text/javascript" src="/js/print_thermal.js?v={{ time() }}"></script>
        <script src="/assets/vendor/flatpickr/flatpickr.min.js"></script>
        <script src="/assets/js/pages/demo.flatpickr.js"></script>

        @if (__isNotificacao(Auth::user()->empresa) && Auth::user()->notificacao_cardapio)
            <script src="/js/notificacao.js"></script>
        @endif

        @if (__isNotificacaoMarketPlace(Auth::user()->empresa) && Auth::user()->notificacao_marketplace)
            <script src="/js/notificacao_marketplace.js"></script>
        @endif

        @if (__isNotificacaoEcommerce(Auth::user()->empresa) && Auth::user()->notificacao_ecommerce)
            <script src="/js/notificacao_ecommerce.js"></script>
        @endif

        @yield('js')

        <script type="text/javascript">
            toastr.options = {
                "progressBar": true,
                "onclick": null,
                "showDuration": "300",
                "hideDuration": "1000",
                "timeOut": "10000",
                "extendedTimeOut": "1000",
                "showEasing": "swing",
                "hideEasing": "linear",
                "showMethod": "fadeIn",
                "hideMethod": "fadeOut"
            }
            @if (session()->has('flash_success'))
                toastr.success('{{ session()->get('flash_success') }}');
            @endif

            @if (session()->has('flash_error'))
                toastr.error('{{ session()->get('flash_error') }}');
            @endif

            @if (session()->has('flash_warning'))
                toastr.warning('{{ session()->get('flash_warning') }}');
            @endif

            // Controle responsivo da sidebar para mobile vs desktop
            function applyResponsiveSidebar() {
                var isMobile = window.innerWidth <= 991.98;
                if (isMobile) {
                    $('html').attr('data-sidenav-size', 'full');
                } else {
                    @if (!Auth::user()->sidebar_active)
                        $('html').attr('data-sidenav-size', 'condensed');
                    @else
                        if ($('html').attr('data-sidenav-size') === 'full') {
                            $('html').attr('data-sidenav-size', 'default');
                        }
                    @endif
                }
            }
            applyResponsiveSidebar();
            $(window).on('resize', applyResponsiveSidebar);

            // Fechamento da sidebar mobile ao clicar no backdrop ou botão de fechar
            $(document).on('click', '#sidebar-backdrop, .button-close-fullsidebar', function() {
                $('html, body').removeClass('sidebar-enable');
                var customBackdrop = document.getElementById('custom-backdrop');
                if (customBackdrop) {
                    customBackdrop.remove();
                    document.body.style.overflow = null;
                }
            });

            // Toggle seguro no mobile ao clicar no botão hambúrguer
            $(document).on('click', '.button-toggle-menu', function(e) {
                if (window.innerWidth <= 991.98) {
                    $('html, body').toggleClass('sidebar-enable');
                }
            });

            function hideLoader() {
                setTimeout(() => {
                    const loader = document.querySelector(".loader");
                    if (loader) {
                        loader.classList.add("loader--hidden");
                    }
                }, 400);
            }
            if (document.readyState === "complete" || document.readyState === "interactive") {
                hideLoader();
            } else {
                document.addEventListener("DOMContentLoaded", hideLoader);
                window.addEventListener("load", hideLoader);
            }

            function audioError() {
                var audio = new Audio('/audio/error.mp3');
                audio.addEventListener('canplaythrough', function () {
                    audio.play();
                });
            }


            $('#click-modal-dev').click(() => {
                $('#modal-dev').modal('show')
            })
        </script>

        {{-- <script src="/bs5-tour/js/bs5-intro-tour.js"></script>
        <script src="/js/tour.js"></script> --}}

        <!-- PWA Service Worker Registration -->
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function() {
                    navigator.serviceWorker.register('/sw.js').catch(function(err) {
                        console.log('SW registration notice: ', err);
                    });
                });
            }
        </script>
</body>

</html>