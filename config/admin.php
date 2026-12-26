<?php

return [

    'navigation' => [
        [
            'label' => 'Workspace',
            'items' => [
                [
                    'label' => 'Operations Overview',
                    'route' => 'dashboard',
                    'icon' => 'grid',
                    'badge' => null,
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Business modules
    |--------------------------------------------------------------------------
    | key      → Alpine / data lookup id
    | children → sidebar options (use stable key for tables & future routes)
    */
    'modules' => [
        [
            'key' => 'ticketing',
            'title' => 'Ticketing & Reservation',
            'description' => 'Issue tickets, import details, and manage PNRs.',
            'icon' => 'ticket',
            'status' => 'active',
            'children' => [
                ['key' => 'issue-ticket', 'label' => 'Issue Ticket', 'route' => null, 'icon' => 'ticket'],
                ['key' => 'import-ticket-details', 'label' => 'Import Ticket Details', 'route' => null, 'icon' => 'upload'],
                ['key' => 'ticket-history', 'label' => 'Ticket History', 'route' => null, 'icon' => 'clock'],
                ['key' => 'pnr-search', 'label' => 'PNR Search', 'route' => null, 'icon' => 'search'],
                ['key' => 'reports', 'label' => 'Sales Report', 'route' => null, 'icon' => 'chart'],
            ],
        ],
        [
            'key' => 'hotel-vouchers',
            'title' => 'Umrah & Hajj Management',
            'description' => 'Create vouchers and manage hotel allotments.',
            'icon' => 'building',
            'status' => 'active',
            'children' => [
                ['key' => 'management', 'label' => 'Management', 'route' => null, 'icon' => 'building'],
                ['key' => 'quotations', 'label' => 'Quotations', 'route' => null, 'icon' => 'file-text'],
                ['key' => 'hotel-vouchers', 'label' => 'Hotel Vouchers', 'route' => null, 'icon' => 'receipt'],
                ['key' => 'hotel-allotement-system', 'label' => 'Hotel Allotement System', 'route' => null, 'icon' => 'bed'],
                ['key' => 'umrah-package', 'label' => 'Umrah Package', 'route' => null, 'icon' => 'package'],
                ['key' => 'umrah-documents', 'label' => 'Umrah Documents', 'route' => null, 'icon' => 'file-text'],
                ['key' => 'monthly-hotel-bookings-rates', 'label' => 'Voucher Records', 'route' => null, 'icon' => 'calendar'],
                ['key' => 'insurance', 'label' => 'Insurance', 'route' => null, 'icon' => 'shield'],
                ['key' => 'haj-packages', 'label' => 'Haj Packages', 'route' => null, 'icon' => 'package'],
                ['key' => 'umrah-sales-report', 'label' => 'Umrah Sale Report', 'route' => null, 'icon' => 'chart'],
            ],
        ],
        // [
        //     'key' => 'study-visa',
        //     'title' => 'Study & Visa Consultation',
        //     'description' => 'Handle consultations, cases, and student records.',
        //     'icon' => 'globe',
        //     'status' => 'active',
        //     'children' => [
        //         ['key' => 'new-consultation', 'label' => 'New Consultation', 'route' => null],
        //         ['key' => 'visa-cases', 'label' => 'Visa Cases', 'route' => null],
        //         ['key' => 'student-records', 'label' => 'Student Records', 'route' => null],
        //     ],
        // ],
        [
            'key' => 'travel-tourism',
            'title' => 'Travel & Tourism',
            'description' => 'Visit Visa, Packages',
            'icon' => 'globe',
            'status' => 'active',
            'children' => [
                ['key' => 'visit-visa', 'label' => 'Visit Visa', 'route' => null, 'icon' => 'globe'],
                ['key' => 'packages', 'label' => 'Packages', 'route' => null, 'icon' => 'package'],
            ],
        ],
        [
            'key' => 'study-visit-visa',
            'title' => 'Study & Visit Visa',
            'description' => 'Visit visa, Group Tour, Student Consultancy, Client Details, Visit Visa, Study Visa',
            'icon' => 'globe',
            'status' => 'active',
            'children' => [
                ['key' => 'visit-visa-consultancy', 'label' => 'Visit Visa Consultancy', 'route' => null, 'icon' => 'globe'],
                ['key' => 'group-tour-consultancy', 'label' => 'Group Tour Consultancy', 'route' => null, 'icon' => 'users'],
                ['key' => 'student-consultancy', 'label' => 'Student Consultancy', 'route' => null, 'icon' => 'graduation-cap'],
                ['key' => 'client-details', 'label' => 'Client Details', 'route' => null, 'icon' => 'users'],
                ['key' => 'visa-sales-report', 'label' => 'Visit Visa', 'route' => null, 'icon' => 'map-pin'],
                ['key' => 'study-visa-sales-report', 'label' => 'Study Visa', 'route' => null, 'icon' => 'graduation-cap'],
            ],
        ],
        [
            'key' => 'accounts',
            'title' => 'Accounts',
            'description' => 'Invoices, payments, and financial reports.',
            'icon' => 'receipt',
            'status' => 'active',
            'children' => [
                ['key' => 'invoices', 'label' => 'Invoices', 'route' => null, 'icon' => 'receipt'],
                ['key' => 'bank-accounts', 'label' => 'Bank Accounts', 'route' => null, 'icon' => 'landmark'],
                ['key' => 'payments', 'label' => 'Payments', 'route' => null, 'icon' => 'credit-card'],
                ['key' => 'reports', 'label' => 'Sales Report', 'route' => null, 'icon' => 'chart'],
                ['key' => 'umrah-sales-report', 'label' => 'Umrah Sale Report', 'route' => null, 'icon' => 'building'],
                ['key' => 'visa-sales-report', 'label' => 'Visit Visa', 'route' => null, 'icon' => 'globe'],
                ['key' => 'study-visa-sales-report', 'label' => 'Study Visa', 'route' => null, 'icon' => 'graduation-cap'],
            ],
        ],
        [
            'key' => 'promotion',
            'title' => 'Promotion & Advertisements',
            'description' => 'Campaigns, ads, and performance tracking.',
            'icon' => 'megaphone',
            'status' => 'active',
            'children' => [
                ['key' => 'campaigns', 'label' => 'Campaigns', 'route' => null, 'icon' => 'megaphone'],
                ['key' => 'create-ad', 'label' => 'Create Advertisement', 'route' => null, 'icon' => 'file-text'],
                ['key' => 'performance', 'label' => 'Performance', 'route' => null, 'icon' => 'chart'],
            ],
        ],
        [
            'key' => 'daily-visitors',
            'title' => 'Daily Visitors',
            'description' => 'Reception: register walk-in visitors and send them to a desk.',
            'icon' => 'users',
            'status' => 'active',
            'children' => [
                ['key' => 'register', 'label' => 'Register Visitor', 'route' => null, 'icon' => 'user-plus'],
                // Admin / super_admin only
                ['key' => 'list', 'label' => 'All Visitors', 'route' => null, 'admin_only' => true, 'icon' => 'users'],
                ['key' => 'reminders-list', 'label' => 'Reminders', 'route' => null, 'admin_only' => true, 'icon' => 'bell'],
            ],
        ],
        [
            // Desk staff only (hidden from admin / super_admin)
            'key' => 'my-visitors',
            'title' => 'My Visitors',
            'description' => 'Visitors sent to meet you — wait, send now, or complete. Optional reminders.',
            'icon' => 'users',
            'status' => 'active',
            'staff_always' => true,
            'children' => [
                ['key' => 'my-queue', 'label' => 'My Visitors', 'route' => null, 'icon' => 'users'],
                ['key' => 'reminders-list', 'label' => 'Reminders', 'route' => null, 'icon' => 'bell'],
            ],
        ],
        [
            'key' => 'attendance',
            'title' => 'Attendance',
            'description' => 'My attendance, leave, office hours, and holidays.',
            'icon' => 'clock',
            'status' => 'active',
            'children' => [
                // Staff + admin
                ['key' => 'my-daily-attendance', 'label' => 'My Daily Attendance', 'route' => null, 'icon' => 'clock'],
                ['key' => 'apply-leave', 'label' => 'Apply Leave', 'route' => null, 'icon' => 'calendar'],
                // Admin / super_admin only (hidden from staff nav + staff permissions)
                ['key' => 'staff-daily-attendance', 'label' => 'Staff Attendance', 'route' => null, 'admin_only' => true, 'icon' => 'users'],
                ['key' => 'leave-approvals', 'label' => 'Leave Approvals', 'route' => null, 'admin_only' => true, 'icon' => 'check-circle'],
                ['key' => 'salary-slips', 'label' => 'Salary Slips', 'route' => null, 'admin_only' => true, 'icon' => 'receipt'],
                ['key' => 'office-settings', 'label' => 'Office Settings', 'route' => null, 'admin_only' => true, 'icon' => 'settings'],
                ['key' => 'holidays', 'label' => 'Holidays', 'route' => null, 'admin_only' => true, 'icon' => 'calendar'],
            ],
        ],
        [
            'key' => 'settings',
            'title' => 'Settings',
            'description' => 'Users, roles, and access control.',
            'icon' => 'settings',
            'status' => 'active',
            'children' => [
                ['key' => 'users', 'label' => 'Manage Users', 'route' => null, 'icon' => 'users'],
                ['key' => 'desks', 'label' => 'Manage Desks', 'route' => null, 'icon' => 'building'],
            ],
        ],
    ],

    'quick_actions' => [],

];
