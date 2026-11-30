<?php

namespace App\Http\Controllers;

use App\Enums\ContactChannel;
use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function __invoke(StoreContactMessageRequest $request): RedirectResponse
    {
        // Toujours dans cet ordre : enregistrer d'abord, prévenir ensuite.
        $message = ContactMessage::create([
            ...$request->safe()->except('campus'),
            'campus_id' => $request->campus()?->getKey(),
        ]);
        $message->notifySchool();

        return redirect()
            ->to(route('home').'#contact')
            ->with('contact_status', $message->channel === ContactChannel::WhatsApp ? 'whatsapp' : 'saved')
            ->with('whatsapp_url', $message->whatsAppUrl());
    }
}
