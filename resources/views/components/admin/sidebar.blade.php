<nav id="sidebar" aria-label="Main Navigation">
    <!-- Side Header -->
    <div class="content-header">
        <!-- Logo -->
        <a class="fw-bold text-dual d-flex align-items-center" href="/">
            <img src="{{ asset('lg-tracer.png') }}" alt="Tracer Study TI UHN" class="me-2"
                style="width: 142px; max-width: 100%; height: 36px; object-fit: contain; object-position: left center;">
        </a>
        <!-- END Logo -->

        <!-- Extra -->
        <div>
            <!-- Dark Mode -->
            <button type="button" class="btn btn-sm btn-alt-secondary" data-toggle="layout"
                data-action="dark_mode_toggle">
                <i class="far fa-moon"></i>
            </button>

            <!-- Close Sidebar (Mobile) -->
            <a class="d-lg-none btn btn-sm btn-alt-secondary ms-1" data-toggle="layout" data-action="sidebar_close"
                href="javascript:void(0)">
                <i class="fa fa-fw fa-times"></i>
            </a>
        </div>
        <!-- END Extra -->
    </div>
    <!-- END Side Header -->

    <!-- Sidebar Scrolling -->
    <div class="js-sidebar-scroll">
        <div class="content-side">
            <ul class="nav-main">

                <!-- DASHBOARD -->
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('admin.dashboard') || request()->is('/') ? 'active' : '' }}"
                        href="{{ route('admin.dashboard') }}">
                        <i class="nav-main-link-icon fa fa-tachometer-alt text-primary"></i>
                        <span class="nav-main-link-name">Dashboard</span>
                    </a>
                </li>

                <!-- KEMAHASISWAAN -->
                <li class="nav-main-heading text-uppercase text-muted fw-bold">Kemahasiswaan</li>

                <li
                    class="nav-main-item {{ request()->is('listalumni*') || request()->is('listmahasiswa*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="custom-submenu" aria-haspopup="true"
                        aria-expanded="false" href="javascript:void(0)">
                        <i class="nav-main-link-icon fa fa-users text-info"></i>
                        <span class="nav-main-link-name">Data Master</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('listalumni') ? 'active' : '' }}"
                                href="{{ route('listalumni') }}">
                                <i class="nav-main-link-icon fa fa-user-graduate"></i>
                                <span class="nav-main-link-name">Data Alumni</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('listmahasiswa') ? 'active' : '' }}"
                                href="{{ route('listmahasiswa') }}">
                                <i class="nav-main-link-icon fa fa-user"></i>
                                <span class="nav-main-link-name">Data Mahasiswa</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- TRACER STUDY -->
                <li class="nav-main-heading text-uppercase text-muted fw-bold">Tracer Study</li>

                <li
                    class="nav-main-item {{ request()->is('listtraceralumni*') || request()->routeIs('admin.supervisor-questionnaire.*') || request()->routeIs('tracer.rekap') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="custom-submenu" aria-haspopup="true"
                        aria-expanded="false" href="javascript:void(0)">
                        <i class="nav-main-link-icon fa fa-clipboard-list text-success"></i>
                        <span class="nav-main-link-name">Kelola Tracer</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->is('listtraceralumni*') ? 'active' : '' }}"
                                href="{{ route('listtraceralumni.index') }}">
                                <i class="nav-main-link-icon fa fa-user-check"></i>
                                <span class="nav-main-link-name">Alumni</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('admin.supervisor-questionnaire.dashboard') || request()->routeIs('admin.supervisor-questionnaire.index') ? 'active' : '' }}"
                                href="{{ route('admin.supervisor-questionnaire.index') }}">
                                <i class="nav-main-link-icon fa fa-briefcase"></i>
                                <span class="nav-main-link-name">Pengguna</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('tracer.rekap') ? 'active' : '' }}"
                                href="{{ route('tracer.rekap') }}">
                                <i class="nav-main-link-icon fa fa-chart-bar"></i>
                                <span class="nav-main-link-name">Hasil</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- PREDIKSI -->
                <li class="nav-main-heading text-uppercase text-muted fw-bold">Prediksi & AI</li>
                <li
                    class="nav-main-item {{ request()->is('admin/prediksi*') || request()->routeIs('admin.curriculum-analysis.*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="custom-submenu" aria-haspopup="true"
                        aria-expanded="false" href="javascript:void(0)">
                        <i class="nav-main-link-icon fa fa-brain text-warning"></i>
                        <span class="nav-main-link-name">Fitur AI</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->is('admin/prediksi/data') || request()->is('admin/prediksi') ? 'active' : '' }}"
                                href="{{ route('admin.prediksi.data') }}">
                                <i class="nav-main-link-icon fa fa-database"></i>
                                <span class="nav-main-link-name">Data Prediksi Karier</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('admin.prediksi.academic-risk.*') ? 'active' : '' }}"
                                href="{{ route('admin.prediksi.academic-risk.index') }}">
                                <i class="nav-main-link-icon fa fa-exclamation-triangle text-danger"></i>
                                <span class="nav-main-link-name">Peringatan Dini Akademik</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('admin.curriculum-analysis.index') ? 'active' : '' }}"
                                href="{{ route('admin.curriculum-analysis.index') }}">
                                <i class="nav-main-link-icon fa fa-chart-line text-success"></i>
                                <span class="nav-main-link-name">Analisis Kurikulum</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- BURSA KERJA -->
                <li class="nav-main-heading text-uppercase text-muted fw-bold">Bursa Kerja</li>
                <li class="nav-main-item {{ request()->is('admin/loker*') ? 'open' : '' }}">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="custom-submenu" aria-haspopup="true"
                        aria-expanded="false" href="javascript:void(0)">
                        <i class="nav-main-link-icon fa fa-briefcase text-info"></i>
                        <span class="nav-main-link-name">Bursa Kerja</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('admin.loker.index') || request()->routeIs('admin.loker.create') ? 'active' : '' }}"
                                href="{{ route('admin.loker.index') }}">
                                <i class="nav-main-link-icon fa fa-tasks"></i>
                                <span class="nav-main-link-name">Kelola Loker</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link {{ request()->routeIs('admin.loker.applications') ? 'active' : '' }}"
                                href="{{ route('admin.loker.applications') }}">
                                <i class="nav-main-link-icon fa fa-clipboard-list"></i>
                                <span class="nav-main-link-name">Lamaran Alumni</span>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
    <!-- END Sidebar Scrolling -->
</nav>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof jQuery !== 'undefined') {
            jQuery('[data-toggle="custom-submenu"]').on('click', function (e) {
                e.preventDefault();
                let parentLi = jQuery(this).parent('li');
                let submenu = parentLi.children('.nav-main-submenu');

                if (parentLi.hasClass('open')) {
                    parentLi.removeClass('open');
                    submenu.slideUp(200);
                } else {
                    parentLi.addClass('open');
                    submenu.hide().slideDown(200);
                }
            });
        }
    });
</script>