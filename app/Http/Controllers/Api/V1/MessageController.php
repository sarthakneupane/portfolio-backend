<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Public "leave a message" endpoint used by the contact form. */
class MessageController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'website' => ['nullable', 'string'],
        ]);

        // Honeypot: real visitors never see or fill this field. Pretend success so bots learn nothing.
        if (filled($data['website'] ?? null)) {
            return response()->json(['message' => 'Thanks! Your message has been sent.'], 201);
        }

        ContactMessage::create(collect($data)->only(['name', 'email', 'subject', 'message'])->all());

        return response()->json(['message' => 'Thanks! Your message has been sent.'], 201);
    }
}
