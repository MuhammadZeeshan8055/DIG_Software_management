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
                ['key' => 'issue-ticket', 'label' => 'Issue Ticket', 'route' => null],
                ['key' => 'import-ticket-details', 'label' => 'Import Ticket Details', 'route' => null],
                ['key' => 'ticket-history', 'label' => 'Ticket History', 'route' => null],
                ['key' => 'pnr-search', 'label' => 'PNR Search', 'route' => null],
                ['key' => 'reports', 'label' => 'Sales Report', 'route' => null],
            ],
        ],
        [
            'key' => 'hotel-vouchers',
            'title' => 'Umrah & Hajj Management',
            'description' => 'Create vouchers and manage hotel allotments.',
            'icon' => 'building',
            'status' => 'active',
            'children' => [
                ['key' => 'management', 'label' => 'Management', 'route' => null],
                ['key' => 'quotations', 'label' => 'Quotations', 'route' => null],
                ['key' => 'hotel-vouchers', 'label' => 'Hotel Vouchers', 'route' => null],
                ['key' => 'hotel-allotement-system', 'label' => 'Hotel Allotement System', 'route' => null],
                ['key' => 'umrah-package', 'label' => 'Umrah Package', 'route' => null],
                ['key' => 'umrah-documents', 'label' => 'Umrah Documents', 'route' => null],
                ['key' => 'monthly-hotel-bookings-rates', 'label' => 'Voucher Records', 'route' => null],
                ['key' => 'insurance', 'label' => 'Insurance', 'route' => null],
                ['key' => 'haj-packages', 'label' => 'Haj Packages', 'route' => null],
                ['key' => 'umrah-sales-report', 'label' => 'Umrah Sale Report', 'route' => null],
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
            'icon' => 'chart',
            'status' => 'active',
            'children' => [
                ['key' => 'visit-visa', 'label' => 'Visit Visa', 'route' => null],
                ['key' => 'packages', 'label' => 'Packages', 'route' => null],
            ],
        ],
        [
            'key' => 'study-visit-visa',
            'title' => 'Study & Visit Visa',
            'description' => 'Visit visa, Group Tour, Student Consultancy, Client Details, Visit Visa, Study Visa',
            'icon' => 'chart',
            'status' => 'active',
            'children' => [
                ['key' => 'visit-visa-consultancy', 'label' => 'Visit Visa Consultancy', 'route' => null],
                ['key' => 'group-tour-consultancy', 'label' => 'Group Tour Consultancy', 'route' => null],
                ['key' => 'student-consultancy', 'label' => 'Student Consultancy', 'route' => null],
                ['key' => 'client-details', 'label' => 'Client Details', 'route' => null],
                ['key' => 'visa-sales-report', 'label' => 'Visit Visa', 'route' => null],
                ['key' => 'study-visa-sales-report', 'label' => 'Study Visa', 'route' => null],
            ],
        ],
        [
            'key' => 'accounts',
            'title' => 'Accounts',
            'description' => 'Invoices, payments, and financial reports.',
            'icon' => 'receipt',
            'status' => 'active',
            'children' => [
                ['key' => 'invoices', 'label' => 'Invoices', 'route' => null],
                ['key' => 'bank-accounts', 'label' => 'Bank Accounts', 'route' => null],
                ['key' => 'payments', 'label' => 'Payments', 'route' => null],
                ['key' => 'reports', 'label' => 'Sales Report', 'route' => null],
                ['key' => 'umrah-sales-report', 'label' => 'Umrah Sale Report', 'route' => null],
                ['key' => 'visa-sales-report', 'label' => 'Visit Visa', 'route' => null],
                ['key' => 'study-visa-sales-report', 'label' => 'Study Visa', 'route' => null],
            ],
        ],
        [
            'key' => 'promotion',
            'title' => 'Promotion & Advertisements',
            'description' => 'Campaigns, ads, and performance tracking.',
            'icon' => 'chart',
            'status' => 'active',
            'children' => [
                ['key' => 'campaigns', 'label' => 'Campaigns', 'route' => null],
                ['key' => 'create-ad', 'label' => 'Create Advertisement', 'route' => null],
                ['key' => 'performance', 'label' => 'Performance', 'route' => null],
            ],
        ],
        [
            'key' => 'daily-visitors',
            'title' => 'Daily Visitors',
            'description' => 'Reception: register walk-in visitors and send them to a desk.',
            'icon' => 'grid',
            'status' => 'active',
            'children' => [
                ['key' => 'register', 'label' => 'Register Visitor', 'route' => null],
                // Admin / super_admin only
                ['key' => 'list', 'label' => 'All Visitors', 'route' => null, 'admin_only' => true],
                ['key' => 'reminders-list', 'label' => 'Reminders', 'route' => null, 'admin_only' => true],
            ],
        ],
        [
            // Desk staff only (hidden from admin / super_admin)
            'key' => 'my-visitors',
            'title' => 'My Visitors',
            'description' => 'Visitors sent to meet you — wait, send now, or complete. Optional reminders.',
            'icon' => 'grid',
            'status' => 'active',
            'staff_always' => true,
            'children' => [
                ['key' => 'my-queue', 'label' => 'My Visitors', 'route' => null],
                ['key' => 'reminders-list', 'label' => 'Reminders', 'route' => null],
            ],
        ],
        [
            'key' => 'attendance',
            'title' => 'Attendance',
            'description' => 'My attendance, leave, office hours, and holidays.',
            'icon' => 'chart',
            'status' => 'active',
            'children' => [
                // Staff + admin
                ['key' => 'my-daily-attendance', 'label' => 'My Daily Attendance', 'route' => null],
                ['key' => 'apply-leave', 'label' => 'Apply Leave', 'route' => null],
                // Admin / super_admin only (hidden from staff nav + staff permissions)
                ['key' => 'staff-daily-attendance', 'label' => 'Staff Attendance', 'route' => null, 'admin_only' => true],
                ['key' => 'leave-approvals', 'label' => 'Leave Approvals', 'route' => null, 'admin_only' => true],
                ['key' => 'salary-slips', 'label' => 'Salary Slips', 'route' => null, 'admin_only' => true],
                ['key' => 'office-settings', 'label' => 'Office Settings', 'route' => null, 'admin_only' => true],
                ['key' => 'holidays', 'label' => 'Holidays', 'route' => null, 'admin_only' => true],
            ],
        ],
        [
            'key' => 'settings',
            'title' => 'Settings',
            'description' => 'Users, roles, and access control.',
            'icon' => 'grid',
            'status' => 'active',
            'children' => [
                ['key' => 'users', 'label' => 'Manage Users', 'route' => null],
                ['key' => 'desks', 'label' => 'Manage Desks', 'route' => null],
            ],
        ],
    ],

    'quick_actions' => [],

];
