<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    public function send(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please check your information.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $data = $validator->validated();

            Mail::raw(
                "Name: {$data['name']}\n" .
                "Email: {$data['email']}\n\n" .
                "Message:\n{$data['message']}",
                function ($mail) use ($data) {
                    $mail->to('careerconnectmm.ucs@gmail.com')
                        ->subject('NextStep Contact: ' . $data['subject'])
                        ->replyTo($data['email'], $data['name']);
                }
            );

            return response()->json([
                'success' => true,
                'message' => 'Your message has been sent successfully.',
            ]);

        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to send your message. Please try again.',
            ], 500);
        }
    }
}
