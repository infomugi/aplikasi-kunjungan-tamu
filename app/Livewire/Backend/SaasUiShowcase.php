<?php

namespace App\Livewire\Backend;

use Livewire\Component;

class SaasUiShowcase extends Component
{
    public $dbOrg = 'pixsellz';
    public $dbName = 'core-production-db';
    public $dbEngine = 'pgsql';
    public $dbStorage = 50;
    public $dbPlan = 'pro';

    public $searchQuery = '';
    public $selectedTab = 'All Members';

    public $dummyMembers = [
        [
            'id' => 1,
            'name' => 'John Brown',
            'email' => 'john@pixsellz.io',
            'role' => 'Owner',
            'status' => 'Active',
            'actions' => '1.2M',
            'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&auto=format&fit=crop&q=80',
        ],
        [
            'id' => 2,
            'name' => 'Robert Fox',
            'email' => 'robert@stripe.com',
            'role' => 'Editor',
            'status' => 'Active',
            'actions' => '420K',
            'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=100&auto=format&fit=crop&q=80',
        ],
        [
            'id' => 3,
            'name' => 'Esther Howard',
            'email' => 'esther@vercel.com',
            'role' => 'Viewer',
            'status' => 'Pending',
            'actions' => '12K',
            'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=100&auto=format&fit=crop&q=80',
        ],
        [
            'id' => 4,
            'name' => 'Cameron Williamson',
            'email' => 'cameron@aws.com',
            'role' => 'Admin',
            'status' => 'Archived',
            'actions' => '850K',
            'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=100&auto=format&fit=crop&q=80',
        ],
    ];

    public function render()
    {
        return view('livewire.backend.saas-ui-showcase')
            ->layout('components.layouts.admin', [
                'title' => 'SaaS Form & UI Kit Components',
            ]);
    }
}
