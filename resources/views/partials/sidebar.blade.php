<nav class="sidebar sidebar-offcanvas" id="sidebar">
    <ul class="nav">
        {{-- @auth
        <li class="nav-item nav-profile">
            <a href="#" class="nav-link">
                <div class="nav-profile-image">
                    <img src="{{ asset('assets/images/faces/face1.jpg') }}" alt="profile">
                    <span class="login-status online"></span>
                </div>
                <div class="nav-profile-text d-flex flex-column">
                    <span class="font-weight-bold mb-2 text-white">{{ Auth::user()->name }}</span>
                    <span class="text-secondary text-small">
                        @if(Auth::user()->isSuperAdmin())
                        Super Administrator
                        @elseif(Auth::user()->isAdmin())
                        Administrator
                        @elseif(Auth::user()->isAgent())
                        Agent
                        @else
                        User
                        @endif
                    </span>
                    @if(Auth::user()->isInactive())
                    <span class="text-danger text-small">
                        <i class="mdi mdi-alert-circle me-1"></i>Account Inactive
                    </span>
                    @endif
                </div>
                <i class="mdi mdi-bookmark-check text-success nav-profile-badge"></i>
            </a>
        </li>
        @endauth --}}


@can('view dashboard')
        <li class="nav-item @if(request()->routeIs('dashboard')) active @endif">
            <a class="nav-link" href="{{ route('dashboard') }}">
                <span class="menu-title">Dashboard</span>
                <i class="mdi mdi-home menu-icon"></i>
            </a>
        </li>
@endcan

        <li class="nav-item @if(request()->routeIs('conversations.*')) active @endif">
            <a class="nav-link" href="{{ route('conversations.chat') }}">
                <span class="menu-title">Conversations</span>
                <i class="mdi mdi-message-text menu-icon"></i>
            </a>
        </li>

        <!-- <li class="nav-item @if(request()->routeIs('whatsapp.*')) active @endif">
            <a class="nav-link" href="{{ route('whatsapp.chat') }}">
                <span class="menu-title">WhatsApp Direct</span>
                <i class="mdi mdi-whatsapp menu-icon"></i>
            </a>
        </li> -->

        <!-- <li class="nav-item @if(request()->routeIs('notifications.*')) active @endif">
            <a class="nav-link" href="{{ route('notifications.index') }}">
                <span class="menu-title">Notifications</span>
                <i class="mdi mdi-bell menu-icon"></i>
            </a>
        </li> -->

        {{-- <li class="nav-item">
            <a class="nav-link" href="{{ route('crm.clients.index') }}">
                <span class="menu-title">Clients</span>
                <i class="mdi mdi-account-multiple menu-icon"></i>
            </a>
        </li> --}}

        @can('view dashboard')
            <li
                class="nav-item @if(request()->routeIs('crm.clients.*') || request()->routeIs('crm.meetings.*')) active @endif">
                <a class="nav-link" data-bs-toggle="collapse" href="#crm"
                    aria-expanded="@if(request()->routeIs('crm.clients.*') || request()->routeIs('crm.meetings.*')) true @else false @endif"
                    aria-controls="crm">
                    <span class="menu-title">CRM</span>
                    <i class="menu-arrow"></i>
                    <i class="mdi mdi-account-multiple menu-icon"></i>
                </a>
                <div class="collapse @if(request()->routeIs('crm.clients.*') || request()->routeIs('crm.meetings.*')) show @endif"
                    id="crm">
                    <ul class="nav flex-column sub-menu">
                        {{-- <li class="nav-item"> <a class="nav-link" href="{{ route('crm') }}">Dashboard</a></li> --}}
                        @can('view clients')
                            <li class="nav-item"> <a
                                    class="nav-link  @if(request()->routeIs('crm.clients.*') || request()->routeIs('crm.clients.index')) active @endif"
                                    href="{{ route('crm.clients.index') }}">Clients</a></li>
                        @endcan
                        {{-- @can('view leads')
                        <li class="nav-item"> <a class="nav-link" href="{{ route('crm.leads.index') }}">Leads</a></li>
                        @endcan --}}
                        @can('view meetings')
                            <li class="nav-item"> <a
                                    class="nav-link @if(request()->routeIs('crm.meetings.*') || request()->routeIs('crm.meetings.index')) active @endif"
                                    href="{{ route('crm.meetings.index') }}">Meetings</a></li>
                        @endcan
                        {{-- @can('view sources')
                        <li class="nav-item"> <a class="nav-link" href="{{ route('crm.sources.index') }}">Sources</a></li>
                        @endcan --}}
                        {{-- @can('view follow-ups')
                        <li class="nav-item "> <a class="nav-link" href="{{ route('crm.follow-ups.index') }}">Follow-ups</a>
                        </li>
                        @endcan
                        @can('view business-hours')
                        <li class="nav-item"> <a class="nav-link" href="{{ route('crm.business-hours.index') }}">Business
                                Hours</a></li>
                        @endcan --}}
                    </ul>
                </div>
            </li>
        @endcan

        @canany([
            'view crm contacts',
            'view crm companies',
            'view crm deals',
            'view crm tickets',
            'view crm calls',
            'view crm tasks',
            'view crm notes',
            'view crm mail',
            'manage crm settings'
        ])
            <li
                class="nav-item @if(request()->routeIs('crm.hubspot.*')) active @endif">
                <a class="nav-link" data-bs-toggle="collapse" href="#crm-hubspot"
                    aria-expanded="@if(request()->routeIs('crm.hubspot.*')) true @else false @endif"
                    aria-controls="crm-hubspot">
                    <span class="menu-title">CRM HubSpot</span>
                    <i class="menu-arrow"></i>
                    <i class="mdi mdi-briefcase-account menu-icon"></i>
                </a>
                <div class="collapse @if(request()->routeIs('crm.hubspot.*')) show @endif"
                    id="crm-hubspot">
                    <ul class="nav flex-column sub-menu">
                        <li class="nav-item">
                            <a class="nav-link @if(request()->routeIs('crm.hubspot.index')) active @endif"
                                href="{{ route('crm.hubspot.index') }}">Overview</a>
                        </li>
                        @can('view crm contacts')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.hubspot.contacts.*')) active @endif"
                                    href="{{ route('crm.hubspot.contacts.index') }}">Contacts</a>
                            </li>
                        @endcan
                        @can('view crm companies')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.hubspot.companies.*')) active @endif"
                                    href="{{ route('crm.hubspot.companies.index') }}">Companies</a>
                            </li>
                        @endcan
                        @can('view crm deals')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.hubspot.deals.*')) active @endif"
                                    href="{{ route('crm.hubspot.deals.index') }}">Deals</a>
                            </li>
                        @endcan
                        @can('view crm tickets')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.hubspot.tickets.*')) active @endif"
                                    href="{{ route('crm.hubspot.tickets.index') }}">Tickets</a>
                            </li>
                        @endcan
                        @can('view crm calls')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.hubspot.calls.*')) active @endif"
                                    href="{{ route('crm.hubspot.calls.index') }}">Calls</a>
                            </li>
                        @endcan
                        @can('view crm tasks')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.hubspot.tasks.*')) active @endif"
                                    href="{{ route('crm.hubspot.tasks.index') }}">Tasks</a>
                            </li>
                        @endcan
                        @can('view crm notes')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.hubspot.notes.*')) active @endif"
                                    href="{{ route('crm.hubspot.notes.index') }}">Notes</a>
                            </li>
                        @endcan
                        @can('view crm mail')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.hubspot.mail.*')) active @endif"
                                    href="{{ route('crm.hubspot.mail.index') }}">Mail Inbox</a>
                            </li>
                        @endcan
                        @can('manage crm settings')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.hubspot.settings.*')) active @endif"
                                    href="{{ route('crm.hubspot.settings.index') }}">Settings</a>
                            </li>
                        @endcan
                    </ul>
                </div>
            </li>
        @endcanany

        <!-- Follow-up System Section -->
        @canany(['view follow-ups', 'view business-hours', 'view follow-up-times'])
            <li
                class="nav-item @if(request()->routeIs('crm.automated-followups.*') || request()->routeIs('crm.follow-ups.*') || request()->routeIs('crm.follow-up-times.*') || request()->routeIs('crm.custom-followup-templates.*') || request()->routeIs('crm.whatsapp-templates.*') || request()->routeIs('crm.follow-up-history.*')) active @endif">
                <a class="nav-link" data-bs-toggle="collapse" href="#follow-up-system"
                    aria-expanded="@if(request()->routeIs('crm.automated-followups.*') || request()->routeIs('crm.follow-ups.*') || request()->routeIs('crm.follow-up-times.*') || request()->routeIs('crm.custom-followup-templates.*') || request()->routeIs('crm.whatsapp-templates.*') || request()->routeIs('crm.follow-up-history.*')) true @else false @endif"
                    aria-controls="follow-up-system">
                    <span class="menu-title">Follow-up</span>
                    <i class="menu-arrow"></i>
                    <i class="mdi mdi-clock-outline menu-icon"></i>
                </a>
                <div class="collapse @if(request()->routeIs('crm.automated-followups.*') || request()->routeIs('crm.follow-ups.*') || request()->routeIs('crm.follow-up-times.*') || request()->routeIs('crm.custom-followup-templates.*') || request()->routeIs('crm.whatsapp-templates.*') || request()->routeIs('crm.follow-up-history.*')) show @endif"
                    id="follow-up-system">
                    <ul class="nav flex-column sub-menu">
                        @can('view follow-ups')
                            <!-- <li class="nav-item">
                                        <a class="nav-link @if(request()->routeIs('crm.automated-followups.*')) active @endif" href="{{ route('crm.automated-followups.dashboard') }}">
                                            <i class="mdi mdi-play-circle me-2"></i>Automated Follow-ups
                                        </a>
                                    </li> -->
                        @endcan
                        {{-- @can('view follow-ups')
                        <li class="nav-item @if(request()->routeIs('crm.follow-up-history.*')) active @endif">
                            <a class="nav-link" href="{{ route('crm.follow-up-history.index') }}">
                                <i class="mdi mdi-history me-2"></i>Follow-up History
                            </a>
                        </li>
                        @endcan --}}
                        @can('view follow-ups')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.follow-ups.*') || request()->routeIs('crm.follow-ups.index')) active @endif"
                                    href="{{ route('crm.follow-ups.index') }}">
                                    <i class="mdi mdi-message-reply-text me-2"></i>Follow-ups
                                </a>
                            </li>
                        @endcan
                        @can('view follow-up-times')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.follow-up-times.*') || request()->routeIs('crm.follow-up-times.index')) active @endif"
                                    href="{{ route('crm.follow-up-times.index') }}">
                                    <i class="mdi mdi-timer-outline me-2"></i>Follow-up Times
                                </a>
                            </li>
                        @endcan
                        {{-- @can('view business-hours')
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('crm.business-hours.index') }}">
                                <i class="mdi mdi-clock-time-four me-2"></i>Business Hours
                            </a>
                        </li> --}}
                        {{-- @endcan --}}
                        @can('view follow-ups')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.custom-followup-templates.*') || request()->routeIs('crm.custom-followup-templates.index')) active @endif"
                                    href="{{ route('crm.custom-followup-templates.index') }}">
                                    <i class="mdi mdi-message-text me-2"></i>Custom Templates
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('crm.whatsapp-templates.*') || request()->routeIs('crm.whatsapp-templates.index')) active @endif"
                                    href="{{ route('crm.whatsapp-templates.index') }}">
                                    <i class="mdi mdi-whatsapp me-2"></i>WhatsApp Templates
                                </a>
                            </li>
                            {{-- <li class="nav-item">
                                <a class="nav-link" href="{{ route('crm.whatsapp-templates.assign-followups') }}">
                                    <i class="mdi mdi-cog me-2"></i>Assign Follow-ups
                                </a>
                            </li> --}}
                        @endcan
                    </ul>
                </div>
            </li>
        @endcanany

        
        @can('view tags')
        {{-- Tags Menu Item (Available for all authenticated users) --}}
        <li class="nav-item @if(request()->routeIs('crm.tags.*')) active @endif">
            <a class="nav-link" href="{{ route('crm.tags.index') }}">
                <span class="menu-title">Tags</span>
                <i class="mdi mdi-tag-multiple menu-icon"></i>
            </a>
        </li>
        @endcan

        @can('view labels')
        {{-- Labels Menu Item (Available for all authenticated users) --}}
        <li class="nav-item @if(request()->routeIs('crm.labels.*')) active @endif">
            <a class="nav-link" href="{{ route('crm.labels.index') }}">
                <span class="menu-title">Labels</span>
                <i class="mdi mdi-label-multiple menu-icon"></i>
            </a>
        </li>
        @endcan

        
        @role('super_admin')
        <li class="nav-item @if(request()->routeIs('super-admin.dashboard')) active @endif">
            <a class="nav-link" href="{{ route('super-admin.dashboard') }}">
                <span class="menu-title">Super Admin Dashboard</span>
                <i class="mdi mdi-crown menu-icon"></i>
            </a>
        </li>
        <!-- <li class="nav-item @if(request()->routeIs('super-admin.users.*')) active @endif">
            <a class="nav-link" data-bs-toggle="collapse" href="#super-admin-users"
                aria-expanded="@if(request()->routeIs('super-admin.users.*')) true @else false @endif"
                aria-controls="super-admin-users">
                <span class="menu-title">Admin Management</span>
                <i class="menu-arrow"></i>
                <i class="mdi mdi-account-group menu-icon"></i>
            </a>
            <div class="collapse @if(request()->routeIs('super-admin.users.*')) show @endif" id="super-admin-users">
                <ul class="nav flex-column sub-menu">
                    <li class="nav-item"><a
                            class="nav-link @if(request()->routeIs('super-admin.users.*') || request()->routeIs('super-admin.users.index')) active @endif"
                            href="{{ route('super-admin.users.index') }}">All Users</a></li>
                    {{-- <li class="nav-item"><a class="nav-link"
                            href="{{ route('super-admin.users.create-admin') }}">Create Admin</a></li> --}}
                </ul>
            </div>
        </li> -->
        <li class="nav-item @if(request()->routeIs('super-admin.channels.*')) active @endif">
            <a class="nav-link" data-bs-toggle="collapse" href="#super-admin-channels"
                aria-expanded="@if(request()->routeIs('super-admin.channels.*')) true @else false @endif"
                aria-controls="super-admin-channels">
                <span class="menu-title">Channel Management</span>
                <i class="menu-arrow"></i>
                <i class="mdi mdi-forum menu-icon"></i>
            </a>
            <div class="collapse @if(request()->routeIs('super-admin.channels.*')) show @endif"
                id="super-admin-channels">
                <ul class="nav flex-column sub-menu">
                    <li class="nav-item "><a
                            class="nav-link @if(request()->routeIs('super-admin.channels.*') || request()->routeIs('super-admin.channels.index')) active @endif"
                            href="{{ route('super-admin.channels.index') }}">All Channels</a></li>
                    <li class="nav-item "><a
                            class="nav-link @if(request()->routeIs('super-admin.periskope-accounts.*')) active @endif"
                            href="{{ route('super-admin.periskope-accounts.index') }}">Periskope Accounts</a></li>
                </ul>
            </div>
        </li>
        <!-- <li class="nav-item">
            <a class="nav-link" href="{{ route('super-admin.chatwoot-config.index') }}">
                <span class="menu-title">Chatwoot Config</span>
                <i class="mdi mdi-cog menu-icon"></i>
            </a>
        </li> -->
        <li class="nav-item @if(request()->routeIs('super-admin.top-management.*')) active @endif">
            <a class="nav-link" href="{{ route('super-admin.top-management.index') }}">
                <span class="menu-title">Top Management</span>
                <i class="mdi mdi-account-star menu-icon"></i>
            </a>
        </li>
        <li class="nav-item @if(request()->routeIs('super-admin.companies.*')) active @endif">
            <a class="nav-link" href="{{ route('super-admin.companies.index') }}">
                <span class="menu-title">Company Management</span>
                <i class="mdi mdi-office-building menu-icon"></i>
            </a>
        </li>
        <li class="nav-item @if(request()->routeIs('super-admin.departments.*')) active @endif">
            <a class="nav-link" href="{{ route('super-admin.departments.index') }}">
                <span class="menu-title">Department Management</span>
                <i class="mdi mdi-domain menu-icon"></i>
            </a>
        </li>
        @endrole

        {{-- Permission-based Management Menu Items (for non-super_admin users with appropriate permissions) --}}
        @if(!auth()->user()->hasRole('super_admin'))
            @can('view departments')
                <li class="nav-item @if(request()->routeIs('manage.departments.*')) active @endif">
                    <a class="nav-link" href="{{ route('manage.departments.index') }}">
                        <span class="menu-title">Department Management</span>
                        <i class="mdi mdi-domain menu-icon"></i>
                    </a>
                </li>
            @endcan

            @can('view companies')
                <li class="nav-item @if(request()->routeIs('manage.companies.*')) active @endif">
                    <a class="nav-link" href="{{ route('manage.companies.index') }}">
                        <span class="menu-title">Company Management</span>
                        <i class="mdi mdi-office-building menu-icon"></i>
                    </a>
                </li>
            @endcan

            @can('view channels')
                <li class="nav-item @if(request()->routeIs('manage.channels.*')) active @endif">
                    <a class="nav-link" href="{{ route('manage.channels.index') }}">
                        <span class="menu-title">Channel Management</span>
                        <i class="mdi mdi-forum menu-icon"></i>
                    </a>
                </li>
            @endcan
        @endif

        @can('view ai logs')
            <li class="nav-item @if(request()->routeIs('super-admin.ai-logs.*')) active @endif">
                <a class="nav-link" href="{{ route('super-admin.ai-logs.index') }}">
                    <span class="menu-title">AI Log Management</span>
                    <i class="mdi mdi-history menu-icon"></i>
                </a>
            </li>
        @endcan

        {{-- Activity Logs Dropdown - Permission-based visibility --}}
        @canany([
            'view user activity logs',
            'view department activity logs',
            'view company activity logs',
            'view tag activity logs',
            'view label activity logs',
            'view role activity logs',
            'view client activity logs',
            'view meeting activity logs',
            'view channel activity logs',
            'view conversation activity logs'
        ])
            <li class="nav-item @if(request()->routeIs('activity-logs.*')) active @endif">
                <a class="nav-link" data-bs-toggle="collapse" href="#activity-logs-menu"
                    aria-expanded="@if(request()->routeIs('activity-logs.*')) true @else false @endif"
                    aria-controls="activity-logs-menu">
                    <span class="menu-title">Activity Logs</span>
                    <i class="menu-arrow"></i>
                    <i class="mdi mdi-clipboard-text-clock menu-icon"></i>
                </a>
                <div class="collapse @if(request()->routeIs('activity-logs.*')) show @endif" id="activity-logs-menu">
                    <ul class="nav flex-column sub-menu">
                        @can('view user activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.users.*')) active @endif"
                                   href="{{ route('activity-logs.users.index') }}">User Management</a>
                            </li>
                        @endcan
                        @can('view department activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.departments.*')) active @endif"
                                   href="{{ route('activity-logs.departments.index') }}">Department</a>
                            </li>
                        @endcan
                        @can('view company activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.companies.*')) active @endif"
                                   href="{{ route('activity-logs.companies.index') }}">Company</a>
                            </li>
                        @endcan
                        @can('view tag activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.tags.*')) active @endif"
                                   href="{{ route('activity-logs.tags.index') }}">Tags</a>
                            </li>
                        @endcan
                        @can('view label activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.labels.*')) active @endif"
                                   href="{{ route('activity-logs.labels.index') }}">Labels</a>
                            </li>
                        @endcan
                        @can('view role activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.roles.*')) active @endif"
                                   href="{{ route('activity-logs.roles.index') }}">Roles</a>
                            </li>
                        @endcan
                        @can('view client activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.clients.*')) active @endif"
                                   href="{{ route('activity-logs.clients.index') }}">Client</a>
                            </li>
                        @endcan
                        @can('view meeting activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.meetings.*')) active @endif"
                                   href="{{ route('activity-logs.meetings.index') }}">Meeting</a>
                            </li>
                        @endcan
                        @can('view channel activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.channels.*')) active @endif"
                                   href="{{ route('activity-logs.channels.index') }}">Channels</a>
                            </li>
                        @endcan
                        @can('view conversation activity logs')
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs('activity-logs.conversations.*')) active @endif"
                                   href="{{ route('activity-logs.conversations.index') }}">Conversation</a>
                            </li>
                        @endcan
                    </ul>
                </div>
            </li>
        @endcanany

        @canany(['view roles', 'view permissions', 'assign roles'])
            <li
                class="nav-item @if(request()->routeIs('admin.roles.*') || request()->routeIs('admin.permissions.*')) active @endif">
                <a class="nav-link" data-bs-toggle="collapse" href="#admin-management"
                    aria-expanded="@if(request()->routeIs('admin.roles.*') || request()->routeIs('admin.permissions.*')) true @else false @endif"
                    aria-controls="admin-management">
                    <span class="menu-title">Roles management </span>
                    <i class="menu-arrow"></i>
                    <i class="mdi mdi-shield-account menu-icon"></i>
                </a>
                <div class="collapse @if(request()->routeIs('admin.roles.*') || request()->routeIs('admin.permissions.*')) show @endif"
                    id="admin-management">
                    <ul class="nav flex-column sub-menu">
                        @can('view roles')
                            <li class="nav-item"> <a
                                    class="nav-link @if(request()->routeIs('admin.roles.*') || request()->routeIs('admin.roles.index')) active @endif"
                                    href="{{ route('admin.roles.index') }}">Roles</a></li>
                        @endcan
                        @can('view roles')
                            <li class="nav-item"> <a
                                    class="nav-link @if((request()->routeIs('admin.permissions.*') || request()->routeIs('admin.permissions.index')) && !request()->routeIs('admin.permissions.assignments')) active @endif"
                                    href="{{ route('admin.permissions.index') }}">Permissions</a></li>
                        @endcan
                        @can('assign roles')
                            <li class="nav-item"> <a
                                    class="nav-link @if(request()->routeIs('admin.permissions.assignments')) active @endif"
                                    href="{{ route('admin.permissions.assignments') }}">Role Assignments</a></li>
                        @endcan
                    </ul>
                </div>
            </li>
        @endcanany

        <!-- @role('admin')
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#settings" aria-expanded="false" aria-controls="settings">
                <span class="menu-title">Settings</span>
                <i class="menu-arrow"></i>
                <i class="mdi mdi-cog menu-icon"></i>
            </a>
            <div class="collapse" id="settings">
                <ul class="nav flex-column sub-menu">
                    <li class="nav-item"> <a class="nav-link" href="{{ route('admin.webhooks.index') }}">Webhooks</a></li>
                </ul>
            </div>
        </li>
        @endrole -->

        @can('view users')
        <!-- User Management - Permission-based visibility -->
        <li class="nav-item @if(request()->routeIs('crm.users.*')) active @endif">
            <a class="nav-link" data-bs-toggle="collapse" href="#user-management"
                aria-expanded="@if(request()->routeIs('crm.users.*')) true @else false @endif"
                aria-controls="user-management">
                <span class="menu-title">Users Management</span>
                <i class="menu-arrow"></i>
                <i class="mdi mdi-account-multiple-plus menu-icon"></i>
            </a>
            <div class="collapse @if(request()->routeIs('crm.users.*')) show @endif" id="user-management">
                <ul class="nav flex-column sub-menu">
                    <li class="nav-item"> <a
                            class="nav-link @if(request()->routeIs('crm.users.*') || request()->routeIs('crm.users.index')) active @endif"
                            href="{{ route('crm.users.index') }}">Users</a></li>
                </ul>
            </div>
        </li>
        @endcan

        @if(env('TELESCOPE_ENABLED') == 'true')
            @role('super_admin')
            <li class="nav-item">
                <a class="nav-link" href="{{ route('telescope') }}">
                    <span class="menu-title">Admin Console</span>
                    <i class="mdi mdi-flask menu-icon"></i>
                </a>
            </li>
            @endrole
        @endif
        @role('agent|admin|super_admin')
        <!-- Profile for Agents Only -->
        <!-- <li class="nav-item">
            <a class="nav-link" href="{{ route('crm.users.profile') }}">
                <span class="menu-title">My Profile</span>
                <i class="mdi mdi-account menu-icon"></i>
            </a>
        </li> -->
        @endrole
    </ul>
</nav>
