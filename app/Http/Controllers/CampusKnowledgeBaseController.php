<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * The page where a campus teaches its WhatsApp assistant.
 */
class CampusKnowledgeBaseController extends Controller
{
    public function edit(): View
    {
        $this->authorize('manage whatsapp knowledge base');

        return view('pages.whatsapp-knowledge-base.edit');
    }
}
