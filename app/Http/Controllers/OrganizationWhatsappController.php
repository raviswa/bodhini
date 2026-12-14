<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Contracts\View\View;

class OrganizationWhatsappController extends Controller
{
    public function __invoke(Organization $organization): View
    {
        $this->authorize('view', $organization);

        return view('pages.organization.whatsapp', compact('organization'));
    }
}
