<?php

namespace App\Http\Controllers\API\V1;

use Exception;
use App\Models\Contact;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ContactNotification;
use App\Http\Requests\API\V1\ContactFeedBackRequest;

class ContactController extends Controller
{
    /**
     * Handle the incoming request.
     *
     * @param  \App\Http\Requests\API\V1\ContactFeedBackRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function __invoke(ContactFeedBackRequest $request)
    {
        try {
            $contact = Contact::create($request->validated());

            // Отправляем уведомление на почту, кто оставил данные в форме обратной связи.
            Notification::route('mail', config('mail.contact_address'))
                ->notify(new ContactNotification($contact));

            return response()->json(['status' => 201, 'created' => 'success', 'data' => $contact], 201);
        } catch (Exception $e) {
            return response()->json(['status' => 422, 'errors' => $e->getMessage()], 422);
        }
    }
}
